<?php

namespace App\Http\Controllers;

use App\Models\Log;
use App\Models\Notification;
use App\Models\Ticket;
use App\Models\TicketType;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class TicketController extends Controller
{
    public function index(Request $request)
    {
        $user    = Auth::user()->load(['profile', 'usertype']);
        $isAdmin = $user->isSuperAdmin();

        if ($isAdmin) {
            $tickets     = Ticket::with(['user.profile', 'ticketType', 'assignedTo.profile'])->orderByDesc('created_at')->limit(500)->get();
            $technicians = User::where('usertype_id', User::ROLE_IT_PERSONNEL)->with('profile')->get();
            $ticketTypes = TicketType::orderBy('name')->get();
            $pendingCount    = $tickets->where('status', Ticket::STATUS_PENDING)->count();
            $resolvedCount   = $tickets->where('status', Ticket::STATUS_RESOLVED)->count();
            $unassignedCount = $tickets->whereNull('assigned_id')->count();
            return view('admin.admintickets', compact('user', 'tickets', 'technicians', 'ticketTypes', 'pendingCount', 'resolvedCount', 'unassignedCount'));
        }

        if ($user->isAdmin()) {
            $tickets     = Ticket::where('user_id', $user->id)->with(['ticketType', 'assignedTo.profile'])->orderByDesc('created_at')->paginate(10);
            $ticketTypes = TicketType::orderBy('name')->get();
            return view('tickets', compact('user', 'tickets', 'ticketTypes'));
        }

        abort(403);
    }

    public function store(Request $request)
    {
        if (!Auth::user()->isAdmin()) abort(403);

        $request->validate([
            'subject'        => 'required|string|max:255',
            'ticket_type_id' => 'required|exists:ticket_type,id',
            'description'    => 'required|string|max:5000',
            'attachments'    => 'nullable|array|max:5',
            'attachments.*'  => 'file|mimes:jpg,jpeg,png,pdf,doc,docx,xls,xlsx,ppt,pptx|max:10240',
        ], [
            'subject.required'        => 'Ticket subject is required.',
            'subject.max'             => 'Subject must not exceed 255 characters.',
            'ticket_type_id.required' => 'Please select a ticket type.',
            'ticket_type_id.exists'   => 'Selected ticket type is invalid.',
            'description.required'    => 'Description is required.',
            'description.max'         => 'Description must not exceed 5000 characters.',
            'attachments.max'         => 'You can upload a maximum of 5 attachments.',
            'attachments.*.mimes'     => 'Only JPG, PNG, PDF, Word, Excel, and PowerPoint files are allowed.',
            'attachments.*.max'       => 'Each attachment must not exceed 10MB.',
        ]);

        $filenames = [];
        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                $filenames[] = $file->store('ticket-attachments', 'local');
            }
        }

        $ticket = Ticket::create([
            'subject'        => $request->subject,
            'ticket_type_id' => $request->ticket_type_id,
            'description'    => $request->description,
            'image_filename' => $filenames ?: null,
            'ticket_number'  => 'TCK-' . strtoupper(Str::random(8)),
            'status'         => Ticket::STATUS_PENDING,
            'user_id'        => Auth::id(),
        ]);

        Notification::notifyByRole(
            [User::ROLE_SUPER_ADMIN],
            'ticket',
            'New Ticket Submitted',
            Auth::user()->displayName . ' submitted ticket: ' . $ticket->subject,
            route('tickets.index')
        );

        Log::record('[TICKET] Submitted ticket #' . $ticket->ticket_number . ': "' . $ticket->subject . '"');

        return redirect()->route('tickets.index')->with('success', 'Ticket submitted successfully.');
    }

    public function update(Request $request, Ticket $ticket)
    {
        if ($ticket->user_id !== Auth::id()) abort(403);
        if ($ticket->status !== Ticket::STATUS_PENDING) return redirect()->route('tickets.index')->with('error', 'Only pending tickets can be edited.');

        $request->validate([
            'subject'        => 'required|string|max:255',
            'ticket_type_id' => 'required|exists:ticket_type,id',
            'description'    => 'required|string|max:5000',
            'attachments'    => 'nullable|array|max:5',
            'attachments.*'  => 'file|mimes:jpg,jpeg,png,pdf,doc,docx,xls,xlsx,ppt,pptx|max:10240',
            'remove_files'   => 'nullable|array',
            'remove_files.*' => 'string',
        ], [
            'subject.required'        => 'Ticket subject is required.',
            'subject.max'             => 'Subject must not exceed 255 characters.',
            'ticket_type_id.required' => 'Please select a ticket type.',
            'ticket_type_id.exists'   => 'Selected ticket type is invalid.',
            'description.required'    => 'Description is required.',
            'description.max'         => 'Description must not exceed 5000 characters.',
            'attachments.max'         => 'You can upload a maximum of 5 attachments.',
            'attachments.*.mimes'     => 'Only JPG, PNG, PDF, Word, Excel, and PowerPoint files are allowed.',
            'attachments.*.max'       => 'Each attachment must not exceed 10MB.',
        ]);

        $existing = $ticket->image_filename ?? [];

        if ($request->has('remove_files')) {
            foreach ($request->remove_files as $path) {
                $safe = 'ticket-attachments/' . basename($path);
                if (in_array($safe, $existing) || in_array($path, $existing)) {
                    Storage::disk('local')->delete($safe);
                    $existing = array_values(array_filter($existing, fn($f) => $f !== $safe && $f !== $path));
                }
            }
        }

        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                $existing[] = $file->store('ticket-attachments', 'local');
            }
        }

        $ticket->update([
            'subject'        => $request->subject,
            'ticket_type_id' => $request->ticket_type_id,
            'description'    => $request->description,
            'image_filename' => $existing ?: null,
        ]);

        Log::record('[TICKET] Updated ticket #' . $ticket->ticket_number . ': "' . $ticket->subject . '"');

        return redirect()->route('tickets.index')->with('success', 'Ticket updated successfully.');
    }

    public function destroy(Ticket $ticket)
    {
        if ($ticket->user_id !== Auth::id()) abort(403);
        if ($ticket->status !== Ticket::STATUS_PENDING) return redirect()->route('tickets.index')->with('error', 'Only pending tickets can be deleted.');

        if ($ticket->image_filename) {
            foreach ($ticket->image_filename as $path) {
                Storage::disk('local')->delete($path);
            }
        }

        $number  = $ticket->ticket_number;
        $subject = $ticket->subject;
        $ticket->delete();

        Log::record('[TICKET] Deleted ticket #' . $number . ': "' . $subject . '"');

        return redirect()->route('tickets.index')->with('success', 'Ticket deleted successfully.');
    }

    public function assign(Request $request, Ticket $ticket)
    {
        if (!Auth::user()->isSuperAdmin()) abort(403);

        $request->validate([
            'assigned_id' => 'required|exists:users,id',
        ], [
            'assigned_id.required' => 'Please select an IT personnel to assign.',
            'assigned_id.exists'   => 'Selected IT personnel is invalid.',
        ]);

        $assignee = User::find($request->assigned_id);
        if (!$assignee || $assignee->usertype_id !== User::ROLE_IT_PERSONNEL) {
            return back()->withErrors(['assigned_id' => 'Only IT Personnel can be assigned to tickets.']);
        }

        $ticket->update([
            'assigned_id' => $request->assigned_id,
            'assigned_at' => now(),
        ]);

        Notification::notifyUsers(
            [$request->assigned_id],
            'ticket',
            'Ticket Assigned to You',
            'You have been assigned ticket: ' . $ticket->subject . ' (' . $ticket->ticket_number . ')',
            route('tasks.index')
        );

        Log::record('[TICKET] Assigned ticket #' . $ticket->ticket_number . ': "' . $ticket->subject . '" to IT Personnel: ' . ($assignee->profile->fullname ?? $assignee->username));

        return redirect()->route('tickets.index')->with('success', 'Ticket assigned successfully.');
    }

    public function updateStatus(Request $request, Ticket $ticket)
    {
        if (!Auth::user()->isSuperAdmin()) abort(403);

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

        Log::record('[TICKET] Changed ticket #' . $ticket->ticket_number . ' status to: ' . $statusText);

        return redirect()->route('tickets.index')->with('success', 'Ticket status updated successfully.');
    }

    public function downloadAttachment(string $filename)
    {
        $user = Auth::user();
        if (!$user->isSuperAdmin() && !$user->isAdmin() && !$user->isITPersonnel()) {
            abort(403);
        }

        $filename = basename($filename);
        $path     = 'ticket-attachments/' . $filename;
        if (!Storage::disk('local')->exists($path)) abort(404);

        $allowedMimes = [
            'image/jpeg',
            'image/png',
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/vnd.ms-powerpoint',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        ];
        if (!in_array(Storage::disk('local')->mimeType($path), $allowedMimes)) {
            abort(403, 'File type not permitted.');
        }

        Log::record('[TICKET] Downloaded attachment: ' . $filename);

        return Storage::disk('local')->download($path);
    }

    public function poll(Request $request)
    {
        $user    = Auth::user();
        $isSuper = $user->isSuperAdmin();

        if ($isSuper) {
            $hash = md5(Ticket::max('updated_at') . '-' . Ticket::count());
        } else {
            $hash = md5(
                Ticket::where('user_id', $user->id)->max('updated_at') . '-' .
                Ticket::where('user_id', $user->id)->count()
            );
        }

        if ($request->query('render') !== '1') {
            return response()->json(['hash' => $hash]);
        }

        if ($isSuper) {
            $query = Ticket::with(['user.profile', 'ticketType', 'assignedTo.profile'])->orderByDesc('created_at');
            if ($request->filled('search')) {
                $s = Str::escapeLike(substr($request->search, 0, 100));
                $query->where(fn($q) => $q->where('subject','like',"%$s%")->orWhere('ticket_number','like',"%$s%"));
            }
            if ($request->filled('status') && in_array($request->status, ['1', '2', '3'], true)) {
                $query->where('status', $request->status);
            }
            $tickets     = $query->limit(500)->get();
            $technicians = User::where('usertype_id', User::ROLE_IT_PERSONNEL)->with('profile')->get();
            return response()->json([
                'hash' => $hash,
                'html' => view('partials.admin-tickets-list', compact('tickets', 'technicians'))->render(),
            ]);
        }

        $tickets = Ticket::where('user_id', $user->id)->with(['ticketType','assignedTo.profile'])->orderByDesc('created_at')->get();
        return response()->json([
            'hash' => $hash,
            'html' => view('partials.tickets-list', compact('tickets'))->render(),
        ]);
    }
}
