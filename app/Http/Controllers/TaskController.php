<?php

namespace App\Http\Controllers;

use App\Models\Log;
use App\Models\Notification;
use App\Models\Task;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TaskController extends Controller
{
    public function index()
    {
        $user    = Auth::user()->load(['profile', 'usertype']);
        $isSuper = $user->isSuperAdmin();

        if (!$isSuper && !$user->isITPersonnel()) abort(403);

        $technicians = User::where('usertype_id', User::ROLE_IT_PERSONNEL)->with('profile')->get();

        if ($isSuper) {
            $tasks           = Task::with(['assignedTo.profile','assignedBy.profile'])->orderByDesc('created_at')->limit(500)->get();
            $assignedTickets = collect(); // SuperAdmin sees tickets in the Tickets view
        } else {
            $tasks           = Task::with(['assignedTo.profile','assignedBy.profile'])->where('assigned_to', $user->id)->orderByDesc('created_at')->limit(500)->get();
            $assignedTickets = Ticket::with(['user.profile','ticketType'])->where('assigned_id', $user->id)->orderByDesc('assigned_at')->limit(500)->get();
        }

        return view('tasks', compact('user', 'isSuper', 'tasks', 'assignedTickets', 'technicians'));
    }

    public function store(Request $request)
    {
        if (!Auth::user()->isSuperAdmin()) abort(403);

        $request->validate([
            'description' => 'required|string|max:5000',
            'status'      => 'required|in:1,2,3,4',
            'due_date'    => 'required|date',
            'due_time'    => 'required|date_format:H:i',
            'assigned_to' => 'required|exists:users,id',
        ], [
            'due_time.date_format' => 'Due time must be in HH:MM format.',
            'assigned_to.exists'   => 'Selected user does not exist.',
        ]);

        $assignee = User::find($request->assigned_to);
        if (!$assignee || $assignee->usertype_id !== User::ROLE_IT_PERSONNEL) {
            return back()->withErrors(['assigned_to' => 'Tasks can only be assigned to IT Personnel.']);
        }

        $task = Task::create([
            'description' => $request->description,
            'status'      => $request->status,
            'due_date'    => $request->due_date,
            'due_time'    => $request->due_time,
            'assigned_by' => Auth::id(),
            'assigned_to' => $request->assigned_to,
        ]);

        $desc = \Illuminate\Support\Str::limit($task->description, 50);
        Notification::notifyUsers(
            [$request->assigned_to],
            'task',
            'New Task Assigned',
            'You have a new task: ' . $desc,
            route('tasks.index')
        );

        Log::record('[TASK] Created task #' . $task->id . ' assigned to ' . ($assignee->profile->fullname ?? $assignee->username) . ': "' . $desc . '"');

        return redirect()->route('tasks.index')->with('success', 'Task created successfully.');
    }

    public function update(Request $request, Task $task)
    {
        if (!Auth::user()->isSuperAdmin()) abort(403);

        $request->validate([
            'description' => 'required|string|max:5000',
            'status'      => 'required|in:1,2,3,4',
            'due_date'    => 'required|date',
            'due_time'    => 'required|date_format:H:i',
            'assigned_to' => 'required|exists:users,id',
        ], [
            'due_time.date_format' => 'Due time must be in HH:MM format.',
        ]);

        $assignee = User::find($request->assigned_to);
        if (!$assignee || $assignee->usertype_id !== User::ROLE_IT_PERSONNEL) {
            return back()->withErrors(['assigned_to' => 'Tasks can only be assigned to IT Personnel.']);
        }

        $task->update($request->only(['description','status','due_date','due_time','assigned_to']));

        Log::record('[TASK] Updated task #' . $task->id . ' assigned to ' . ($assignee->profile->fullname ?? $assignee->username));

        return redirect()->route('tasks.index')->with('success', 'Task updated.');
    }

    public function updateStatus(Request $request, Task $task)
    {
        $user = Auth::user();

        if (!$user->isSuperAdmin() && !($user->isITPersonnel() && $task->assigned_to === $user->id)) {
            abort(403, 'Unauthorized.');
        }

        $request->validate([
            'status' => 'required|in:1,2,3',
        ], [
            'status.required' => 'Please select a status.',
            'status.in'       => 'Invalid status selected.',
        ]);

        $task->update(['status' => $request->status]);

        $statusText = Task::statusLabel((int) $request->status);
        $desc       = \Illuminate\Support\Str::limit($task->description, 50);

        if ($user->isITPersonnel()) {
            $superadmins = User::where('usertype_id', User::ROLE_SUPER_ADMIN)->where('status', User::STATUS_ACTIVE)->pluck('id')->toArray();
            Notification::notifyUsers(
                $superadmins,
                'task',
                'Task Status Updated',
                $user->displayName . ' marked task "' . $desc . '" as ' . $statusText,
                route('tasks.index')
            );
        }

        Log::record('[TASK] Updated task #' . $task->id . ' status to: ' . $statusText . ' — "' . $desc . '"');

        return redirect()->route('tasks.index')->with('success', 'Task status updated successfully.');
    }

    public function updateTicketStatus(Request $request, Ticket $ticket)
    {
        $user = Auth::user();

        if (!$user->isSuperAdmin() && !($user->isITPersonnel() && $ticket->assigned_id === $user->id)) {
            abort(403, 'Unauthorized.');
        }

        $request->validate([
            'status' => 'required|in:1,2,3',
        ], [
            'status.required' => 'Please select a status.',
            'status.in'       => 'Invalid status selected.',
        ]);

        $ticket->update([
            'status'      => $request->status,
            'resolved_at' => (int) $request->status === Ticket::STATUS_RESOLVED ? now() : null,
        ]);

        $statusText = Ticket::statusLabel((int) $request->status);

        Notification::notifyUsers(
            [$ticket->user_id],
            'ticket',
            'Ticket ' . $statusText,
            'Your ticket "' . $ticket->subject . '" has been marked as ' . $statusText,
            route('tickets.index')
        );

        Log::record('[TASK] Updated ticket #' . $ticket->ticket_number . ' status to: ' . $statusText . ' (by IT Personnel)');

        return redirect()->route('tasks.index')->with('success', 'Ticket status updated successfully.');
    }

    public function destroy(Task $task)
    {
        if (!Auth::user()->isSuperAdmin()) abort(403);

        $taskId   = $task->id;
        $taskDesc = \Illuminate\Support\Str::limit($task->description, 50);
        $task->delete();

        Log::record('[TASK] Deleted task #' . $taskId . ': "' . $taskDesc . '"');

        return redirect()->route('tasks.index')->with('success', 'Task deleted.');
    }

    public function poll(Request $request)
    {
        $user    = Auth::user();
        $isSuper = $user->isSuperAdmin();

        if ($isSuper) {
            $hash = md5(Task::max('updated_at') . '-' . Task::count());
        } else {
            $hash = md5(
                Task::where('assigned_to', $user->id)->max('updated_at') . '-' .
                Task::where('assigned_to', $user->id)->count() . '-' .
                Ticket::where('assigned_id', $user->id)->max('updated_at') . '-' .
                Ticket::where('assigned_id', $user->id)->count()
            );
        }

        if ($request->query('render') !== '1') {
            return response()->json(['hash' => $hash]);
        }

        if ($isSuper) {
            $tasks           = Task::with(['assignedTo.profile','assignedBy.profile'])->orderByDesc('created_at')->limit(500)->get();
            $assignedTickets = collect();
        } else {
            $tasks           = Task::with(['assignedTo.profile','assignedBy.profile'])->where('assigned_to', $user->id)->orderByDesc('created_at')->limit(500)->get();
            $assignedTickets = Ticket::with(['user.profile','ticketType'])->where('assigned_id', $user->id)->orderByDesc('assigned_at')->limit(500)->get();
        }

        return response()->json([
            'hash' => $hash,
            'html' => view('partials.tasks-list', compact('tasks','assignedTickets','isSuper'))->render(),
        ]);
    }
}
