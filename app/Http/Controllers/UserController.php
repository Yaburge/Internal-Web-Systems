<?php

namespace App\Http\Controllers;

use App\Models\Log;
use App\Models\User;
use App\Models\Profile;
use App\Models\UserType;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use App\Services\PwnedPasswordService;

class UserController extends Controller
{
    /**
     * Display the users list. Superadmin only.
     */
    public function index()
    {
        if (!Auth::user()->canManage()) {
            abort(403, 'Unauthorized.');
        }

        $user         = Auth::user()->load(['profile', 'usertype']);
        $isSuperAdmin = $user->isSuperAdmin();
        $usertypes    = UserType::all();
        $users = $isSuperAdmin
            ? User::with(['profile', 'usertype'])->orderByDesc('created_at')->get()
            : User::with(['profile', 'usertype'])->where('created_by', $user->id)->orderByDesc('created_at')->get();

        // Roles this user can assign when creating a new account
        $addableRoles = $isSuperAdmin
            ? $usertypes->whereIn('id', [User::ROLE_ADMIN, User::ROLE_USER, User::ROLE_IT_PERSONNEL, User::ROLE_EVENT_MANAGER])
            : $usertypes->where('id', User::ROLE_USER);

        return view('users', compact('user', 'users', 'usertypes', 'isSuperAdmin', 'addableRoles'));
    }

    /**
     * Create a new user. SuperAdmin can create any role except SuperAdmin.
     * Admin can create regular Users only.
     */
    public function store(Request $request)
    {
        $authUser = Auth::user();

        if (!$authUser->canManage()) {
            abort(403, 'Unauthorized.');
        }

        $allowedRoles = $authUser->isSuperAdmin()
            ? [User::ROLE_ADMIN, User::ROLE_USER, User::ROLE_IT_PERSONNEL, User::ROLE_EVENT_MANAGER]
            : [User::ROLE_USER];

        $request->merge([
            'username' => strip_tags(trim($request->username ?? '')),
            'fullname' => strip_tags(trim($request->fullname ?? '')),
        ]);

        $request->validate([
            'username'    => ['required', 'string', 'min:3', 'max:100', 'regex:/^[a-zA-Z0-9_]+$/', 'unique:users,username'],
            'fullname'    => ['required', 'string', 'max:150', 'regex:/^[a-zA-Z\s\.\-]+$/'],
            'usertype_id' => ['required', 'integer', 'in:' . implode(',', $allowedRoles)],
            'password'    => ['required', 'string', Password::min(8)->mixedCase()->numbers()->symbols(), 'confirmed'],
        ], [
            'username.required'    => 'Please enter a username.',
            'username.min'         => 'Username must be at least 3 characters.',
            'username.unique'      => 'This username is already taken.',
            'username.regex'       => 'Username may only contain letters, numbers, and underscores.',
            'fullname.required'    => 'Please enter a full name.',
            'fullname.regex'       => 'Full name may only contain letters, spaces, periods, and hyphens.',
            'usertype_id.required' => 'Please select a role.',
            'usertype_id.in'       => 'You are not allowed to assign that role.',
            'password.required'    => 'Please enter a password.',
            'password.confirmed'   => 'Password confirmation does not match.',
        ]);

        if (PwnedPasswordService::isPwned($request->password)) {
            return back()
                ->withErrors(['password' => 'This password has appeared in a known data breach. Please choose a different password.'])
                ->withInput($request->except('password', 'password_confirmation'));
        }

        DB::transaction(function () use ($request) {
            $newUser = User::create([
                'username'    => $request->username,
                'password'    => Hash::make($request->password),
                'usertype_id' => $request->usertype_id,
                'status'      => User::STATUS_ACTIVE,
                'created_by'  => Auth::id(),
            ]);

            Profile::create([
                'fullname' => $request->fullname,
                'user_id'  => $newUser->id,
            ]);
        });

        $roleName = UserType::find($request->usertype_id)?->name ?? 'unknown';
        Log::record('[USERS] Created new user: ' . $request->username . ' — role: ' . $roleName);

        return redirect()->route('users.index')
            ->with('success', 'User \'' . $request->username . '\' has been created successfully.');
    }

    /**
     * Change a user's password. Superadmin only.
     */
    public function changePassword(Request $request, User $targetUser)
    {
        if (!Auth::user()->isSuperAdmin()) {
            abort(403, 'Unauthorized.');
        }

        // Prevent changing own password here (use profile page instead)
        if ($targetUser->id === Auth::id()) {
            return back()->withErrors(['password' => 'Use the Profile page to change your own password.']);
        }

        $request->validate([
            'new_password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()->symbols()],
        ], [
            'new_password.required'  => 'Please enter a new password.',
            'new_password.confirmed' => 'Password confirmation does not match.',
        ]);

        if (PwnedPasswordService::isPwned($request->new_password)) {
            return back()->withErrors(['new_password' => 'This password has appeared in a known data breach. Please choose a different password.']);
        }

        $targetUser->update([
            'password' => Hash::make($request->new_password),
        ]);

        Log::record('[USERS] Changed password for user: ' . $targetUser->displayName . ' (ID: ' . $targetUser->id . ')');

        Notification::notifyUsers(
            [$targetUser->id],
            'user',
            'Password Changed',
            'Your password has been changed by the administrator.',
            route('profile.index')
        );

        return redirect()->route('users.index')->with('success', 'Password updated for ' . $targetUser->displayName . '.');
    }

    /**
     * Block or unblock a user. Superadmin only.
     */
    public function toggleBlock(User $targetUser)
    {
        if (!Auth::user()->isSuperAdmin()) {
            abort(403, 'Unauthorized.');
        }

        // Cannot block yourself
        if ($targetUser->id === Auth::id()) {
            return back()->withErrors(['block' => 'You cannot block your own account.']);
        }

        $wasBlocked = $targetUser->isBlocked();

        $targetUser->update([
            'status' => $wasBlocked ? User::STATUS_ACTIVE : User::STATUS_BLOCKED,
        ]);

        $action = $wasBlocked ? 'unblocked' : 'blocked';

        Log::record('[USERS] ' . ucfirst($action) . ' user: ' . $targetUser->displayName . ' (ID: ' . $targetUser->id . ')');

        Notification::notifyUsers(
            [$targetUser->id],
            'user',
            'Account ' . ucfirst($action),
            'Your account has been ' . $action . ' by the administrator.',
            null
        );

        return redirect()->route('users.index')->with('success', $targetUser->displayName . ' has been ' . $action . '.');
    }

    /**
     * Change a user's role. Superadmin only.
     */
    public function changeRole(Request $request, User $targetUser)
    {
        if (!Auth::user()->isSuperAdmin()) {
            abort(403, 'Unauthorized.');
        }

        // Cannot change own role
        if ($targetUser->id === Auth::id()) {
            return back()->withErrors(['role' => 'You cannot change your own role.']);
        }

        $request->validate([
            'usertype_id' => 'required|exists:usertype,id',
        ], [
            'usertype_id.required' => 'Please select a role.',
            'usertype_id.exists'   => 'Invalid role selected.',
        ]);

        // Prevent demoting the only active SuperAdmin
        if ($targetUser->usertype_id === User::ROLE_SUPER_ADMIN && (int) $request->usertype_id !== User::ROLE_SUPER_ADMIN) {
            $activeSuperAdmins = User::where('usertype_id', User::ROLE_SUPER_ADMIN)->where('status', User::STATUS_ACTIVE)->count();
            if ($activeSuperAdmins <= 1) {
                return back()->withErrors(['usertype_id' => 'Cannot demote the only active SuperAdmin. Promote another user to SuperAdmin first.']);
            }
        }

        $targetUser->update([
            'usertype_id' => $request->usertype_id,
        ]);

        $newRole = UserType::find($request->usertype_id)?->name ?? 'unknown';
        Log::record('[USERS] Changed role for: ' . $targetUser->displayName . ' (ID: ' . $targetUser->id . ') → ' . $newRole);

        Notification::notifyUsers(
            [$targetUser->id],
            'user',
            'Role Updated',
            'Your account role has been updated by the administrator.',
            route('profile.index')
        );

        return redirect()->route('users.index')->with('success', 'Role updated for ' . $targetUser->displayName . '.');
    }
}
