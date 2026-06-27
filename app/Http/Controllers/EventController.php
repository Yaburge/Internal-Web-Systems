<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Log;
use App\Models\Notification;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class EventController extends Controller
{
    use AuthorizesRequests;

    /**
     * Events management page — superadmin + event_manager only.
     */
    public function index()
    {
        $user = Auth::user()->load(['profile', 'usertype']);

        if (!$user->isSuperAdmin() && !$user->isAdmin() && !$user->isEventManager()) {
            abort(403);
        }

        $isEventManager = $user->isEventManager();

        // Event Manager sees all events; creators (SuperAdmin/Admin) only see their own
        if ($isEventManager) {
            $events = Event::with(['creator.profile', 'approvedBy.profile'])->orderByDesc('created_at')->get();
        } else {
            $events = Event::with(['creator.profile', 'approvedBy.profile'])->where('created_by', $user->id)->orderByDesc('created_at')->get();
        }

        $isSuperAdmin = $user->isSuperAdmin();

        return view('events', compact('user', 'events', 'isSuperAdmin', 'isEventManager'));
    }

    /**
     * Approve an event — event_manager only.
     */
    public function approve(Event $event)
    {
        if (!Auth::user()->isEventManager()) abort(403);

        $event->update([
            'is_approved' => true,
            'approved_by' => Auth::id(),
        ]);

        Notification::notifyAll(
            'event',
            'New Event',
            'New event: ' . $event->title . ' on ' . $event->event_date->format('M j, Y'),
            route('dashboard')
        );

        Log::record('[EVENT] Approved event: "' . $event->title . '" (ID: ' . $event->id . ') created by ' . ($event->creator->profile->fullname ?? $event->creator->username));

        return redirect()->route('events.index')->with('success', 'Event "' . $event->title . '" approved and is now visible on the dashboard.');
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        if (!$user->isSuperAdmin() && !$user->isAdmin()) abort(403);

        $request->validate([
            'title'       => 'required|string|max:255',
            'description' => 'nullable|string|max:2000',
            'event_date'  => 'required|date|after_or_equal:today',
            'event_time'  => 'required|date_format:H:i',
            'end_date'    => 'required|date|after_or_equal:event_date',
            'end_time'    => ['required', 'date_format:H:i', function ($attribute, $value, $fail) use ($request) {
                if ($request->event_date && $request->end_date && $request->event_time
                    && $request->event_date === $request->end_date
                    && strtotime($value) <= strtotime($request->event_time)) {
                    $fail('End time must be after start time when the event ends on the same day.');
                }
            }],
            'documents'   => 'nullable|array|max:10',
            'documents.*' => 'file|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png|max:10240',
        ], [
            'title.required'            => 'Event title is required.',
            'title.max'                 => 'Title must not exceed 255 characters.',
            'event_date.required'       => 'Event start date is required.',
            'event_date.after_or_equal' => 'Event start date must be today or a future date.',
            'event_time.required'       => 'Event start time is required.',
            'event_time.date_format'    => 'Invalid start time format.',
            'end_date.required'         => 'Event end date is required.',
            'end_date.after_or_equal'   => 'End date must be the same as or after the start date.',
            'end_time.required'         => 'Event end time is required.',
            'end_time.date_format'      => 'Invalid end time format.',
            'documents.*.mimes'         => 'Only PDF, Word, Excel, PowerPoint, JPG, and PNG files are allowed.',
            'documents.*.max'           => 'Each document must not exceed 10MB.',
        ]);

        $paths = [];
        if ($request->hasFile('documents')) {
            foreach ($request->file('documents') as $file) {
                $paths[] = $file->store('event-documents', 'local');
            }
        }

        $event = Event::create([
            'title'       => $request->title,
            'description' => $request->description,
            'documents'   => $paths ?: null,
            'event_date'  => $request->event_date,
            'event_time'  => $request->event_time,
            'end_date'    => $request->end_date,
            'end_time'    => $request->end_time,
            'status'      => Event::STATUS_UPCOMING,
            'created_by'  => Auth::id(),
            'is_approved' => false,
            'approved_by' => null,
        ]);

        Log::record('[EVENT] Created event: "' . $event->title . '" scheduled on ' . $event->event_date->format('M j, Y') . ' (ID: ' . $event->id . ')');

        return redirect()->route('events.index')->with('success', 'Event created and is pending approval by the Event Manager.');
    }

    public function update(Request $request, Event $event)
    {
        $user = Auth::user();

        // Only the event creator can edit, and only while it's still pending review
        if ($event->created_by !== $user->id) {
            return redirect()->route('events.index')->with('error', 'You can only edit events you created.');
        }
        if ($event->approved_by !== null) {
            return redirect()->route('events.index')->with('error', 'This event has already been reviewed and can no longer be edited.');
        }

        $request->validate([
            'title'         => 'required|string|max:255',
            'description'   => 'nullable|string|max:2000',
            'event_date'    => 'required|date|after_or_equal:today',
            'event_time'    => 'required|date_format:H:i',
            'end_date'      => 'required|date|after_or_equal:event_date',
            'end_time'      => ['required', 'date_format:H:i', function ($attribute, $value, $fail) use ($request) {
                if ($request->event_date && $request->end_date && $request->event_time
                    && $request->event_date === $request->end_date
                    && strtotime($value) <= strtotime($request->event_time)) {
                    $fail('End time must be after start time when the event ends on the same day.');
                }
            }],
            'documents'     => 'nullable|array|max:10',
            'documents.*'   => 'file|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png|max:10240',
            'remove_docs'   => 'nullable|array',
            'remove_docs.*' => 'string',
        ], [
            'title.required'            => 'Event title is required.',
            'title.max'                 => 'Title must not exceed 255 characters.',
            'event_date.required'       => 'Event start date is required.',
            'event_date.after_or_equal' => 'Event start date must be today or a future date.',
            'event_time.required'       => 'Event start time is required.',
            'event_time.date_format'    => 'Invalid start time format.',
            'end_date.required'         => 'Event end date is required.',
            'end_date.after_or_equal'   => 'End date must be the same as or after the start date.',
            'end_time.required'         => 'Event end time is required.',
            'end_time.date_format'      => 'Invalid end time format.',
            'documents.*.mimes'         => 'Only PDF, Word, Excel, PowerPoint, JPG, and PNG files are allowed.',
            'documents.*.max'           => 'Each document must not exceed 10MB.',
        ]);

        $existing = $event->documents ?? [];

        if ($request->has('remove_docs')) {
            foreach ($request->remove_docs as $path) {
                $path = 'event-documents/' . basename($path);
                // Only delete if this file actually belongs to this event
                if (in_array($path, $existing)) {
                    Storage::disk('local')->delete($path);
                    $existing = array_values(array_filter($existing, fn($d) => $d !== $path));
                }
            }
        }

        if ($request->hasFile('documents')) {
            foreach ($request->file('documents') as $file) {
                $existing[] = $file->store('event-documents', 'local');
            }
        }

        $event->update([
            'title'       => $request->title,
            'description' => $request->description,
            'documents'   => $existing ?: null,
            'event_date'  => $request->event_date,
            'event_time'  => $request->event_time,
            'end_date'    => $request->end_date ?: null,
            'end_time'    => $request->end_time ?: null,
        ]);

        Log::record('[EVENT] Updated event: "' . $event->title . '" (ID: ' . $event->id . ')');

        session(['editing_id' => $event->id]);

        return redirect()->route('events.index')->with('success', 'Event updated successfully.');
    }

    /**
     * Decline an event — event_manager only.
     */
    public function decline(Event $event)
    {
        if (!Auth::user()->isEventManager()) abort(403);

        $event->update([
            'is_approved' => false,
            'approved_by' => Auth::id(),
        ]);

        Log::record('[EVENT] Declined event: "' . $event->title . '" (ID: ' . $event->id . ') created by ' . ($event->creator->profile->fullname ?? $event->creator->username));

        return redirect()->route('events.index')->with('success', 'Event "' . $event->title . '" has been declined.');
    }

    public function destroy(Event $event)
    {
        $user = Auth::user();

        // Only the event creator can delete, and only while it's still pending review
        if ($event->created_by !== $user->id) {
            return redirect()->route('events.index')->with('error', 'You can only delete events you created.');
        }
        if ($event->approved_by !== null) {
            return redirect()->route('events.index')->with('error', 'This event has already been reviewed and can no longer be deleted.');
        }

        if ($event->documents) {
            foreach ($event->documents as $path) {
                Storage::disk('local')->delete($path);
            }
        }

        $title = $event->title;
        $id    = $event->id;
        $event->delete();

        Log::record('[EVENT] Deleted event: "' . $title . '" (ID: ' . $id . ')');

        return redirect()->route('events.index')->with('success', 'Event deleted.');
    }

    public function poll(Request $request)
    {
        $user = Auth::user()->load(['profile', 'usertype']);
        if (!$user->isSuperAdmin() && !$user->isAdmin() && !$user->isEventManager()) abort(403);

        $isEventManager = $user->isEventManager();

        // Event Manager sees all events; creators only see their own
        if ($isEventManager) {
            $events = Event::with(['creator.profile', 'approvedBy.profile'])->orderByDesc('created_at')->get();
        } else {
            $events = Event::with(['creator.profile', 'approvedBy.profile'])->where('created_by', $user->id)->orderByDesc('created_at')->get();
        }

        $hash = md5($events->max('updated_at') . '-' . $events->count());

        return response()->json([
            'hash'  => $hash,
            'html'  => view('partials.events-admin-rows', compact('events', 'user', 'isEventManager'))->render(),
            'count' => $events->count(),
        ]);
    }

    public function downloadDocument(string $filename)
    {
        // Any authenticated user with a complete profile may download approved event documents.
        // Access is already gated by the auth + EnsureProfileComplete middleware on this route.
        $filename = basename($filename);
        $path     = 'event-documents/' . $filename;

        if (!Storage::disk('local')->exists($path)) abort(404);

        $allowedMimes = [
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/vnd.ms-powerpoint',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'image/jpeg',
            'image/png',
        ];
        if (!in_array(Storage::disk('local')->mimeType($path), $allowedMimes)) {
            abort(403, 'File type not permitted.');
        }

        Log::record('[EVENT] Downloaded event document: ' . $filename);

        return Storage::disk('local')->download($path);
    }
}