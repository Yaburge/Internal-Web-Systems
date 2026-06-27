<?php

namespace App\Http\Controllers;

use App\Models\Log;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
use App\Services\PwnedPasswordService;

class ProfileController extends Controller
{
    public function index()
    {
        $user = Auth::user()->load(['profile', 'usertype']);
        return view('profile', compact('user'));
    }

    public function update(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'fullname'   => ['required', 'string', 'max:150', 'regex:/^[\pL\s\.\-\,\']+$/u'],
            'position'   => ['required', 'string', 'max:100', 'regex:/^[\pL\s\.\-\/\(\)]+$/u'],
            'department' => ['required', 'string', 'max:100', 'regex:/^[\pL\s\.\-\/\(\)&]+$/u'],
        ], [
            'fullname.required'   => 'Full name is required.',
            'fullname.max'        => 'Full name must not exceed 150 characters.',
            'fullname.regex'      => 'Full name may only contain letters, spaces, periods, hyphens, commas, and apostrophes.',
            'position.required'   => 'Position is required.',
            'position.max'        => 'Position must not exceed 100 characters.',
            'position.regex'      => 'Position contains invalid characters.',
            'department.required' => 'Department is required.',
            'department.max'      => 'Department must not exceed 100 characters.',
            'department.regex'    => 'Department contains invalid characters.',
        ]);

        $old = $user->profile;
        $changes = [];
        if ($old->fullname   !== $request->fullname)   $changes[] = 'fullname: "' . $old->fullname . '" → "' . $request->fullname . '"';
        if ($old->position   !== $request->position)   $changes[] = 'position: "' . $old->position . '" → "' . $request->position . '"';
        if ($old->department !== $request->department) $changes[] = 'department: "' . $old->department . '" → "' . $request->department . '"';

        $user->profile->update([
            'fullname'   => $request->fullname,
            'position'   => $request->position,
            'department' => $request->department,
        ]);

        if ($changes) {
            Log::record('[PROFILE] Updated profile info — ' . implode(', ', $changes));
        }

        return redirect()->route('profile.index')->with('success', 'Profile updated successfully.');
    }

    public function changePassword(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'current_password' => 'required',
            'new_password'     => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()->symbols()],
        ], [
            'current_password.required' => 'Please enter your current password.',
            'new_password.required'     => 'Please enter a new password.',
            'new_password.confirmed'    => 'Password confirmation does not match.',
        ]);

        if (!Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Current password is incorrect.']);
        }

        if (PwnedPasswordService::isPwned($request->new_password)) {
            return back()->withErrors(['new_password' => 'This password has appeared in a known data breach. Please choose a different password.']);
        }

        $user->update([
            'password' => Hash::make($request->new_password),
        ]);

        Log::record('[PROFILE] Changed own account password');

        return redirect()->route('profile.index')->with('success', 'Password changed successfully.');
    }

    /**
     * Receive a base64-encoded JPEG from the face-detection liveness capture,
     * validate it server-side with GD, then store it in private storage.
     * Avatars are never accessible without authentication (served via serveAvatar).
     */
    public function uploadAvatar(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'avatar' => 'required|string|max:700000',
        ]);

        $data = $request->avatar;

        // Only accept JPEG data URIs produced by the face-detection capture
        if (!preg_match('/^data:image\/jpeg;base64,/', $data)) {
            return response()->json(['error' => 'Invalid image format.'], 422);
        }

        $b64      = substr($data, strpos($data, ',') + 1);
        $stripped = preg_replace('/\s/', '', $b64);

        $imageData = base64_decode($stripped, true);
        if ($imageData === false || strlen($imageData) < 100) {
            return response()->json(['error' => 'Invalid image data.'], 422);
        }

        // Re-encode through GD to strip any embedded payloads or metadata
        $img = @imagecreatefromstring($imageData);
        if (!$img) {
            return response()->json(['error' => 'Invalid image.'], 422);
        }

        ob_start();
        imagejpeg($img, null, 85);
        $cleanData = ob_get_clean();
        imagedestroy($img);

        // Store in private disk (storage/app/private/avatars/{id}.jpg)
        Storage::disk('local')->put('avatars/' . $user->id . '.jpg', $cleanData);

        Log::record('[PROFILE] Uploaded profile avatar');

        return response()->json([
            'url' => route('profile.avatar.serve', ['userId' => $user->id]),
        ]);
    }

    /**
     * Serve a user avatar from private storage.
     * Requires authentication — avatars are never publicly accessible.
     */
    public function serveAvatar(int $userId)
    {
        $path = 'avatars/' . $userId . '.jpg';

        if (!Storage::disk('local')->exists($path)) {
            abort(404);
        }

        return response(Storage::disk('local')->get($path), 200, [
            'Content-Type'        => 'image/jpeg',
            'Cache-Control'       => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function setEmergencyPin(Request $request)
    {
        $user = Auth::user();

        if (!$user->isSuperAdmin()) {
            abort(403, 'Unauthorized.');
        }

        $request->validate([
            'current_password' => 'required',
            'pin'              => ['required', 'digits:6', 'confirmed'],
        ], [
            'current_password.required' => 'Please enter your current password.',
            'pin.required'              => 'Please enter a 6-digit PIN.',
            'pin.digits'                => 'PIN must be exactly 6 digits.',
            'pin.confirmed'             => 'PIN confirmation does not match.',
        ]);

        if (!Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['pin_current_password' => 'Current password is incorrect.']);
        }

        $user->update(['emergency_pin' => Hash::make($request->pin)]);

        Log::record('[PROFILE] Set SuperAdmin emergency PIN');

        return redirect()->route('profile.index')->with('success', 'Emergency PIN set successfully.');
    }
}
