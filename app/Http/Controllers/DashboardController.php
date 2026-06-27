<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Task;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $this->updateEventStatuses();

        $user = Auth::user()->load(['profile', 'usertype']);

        $isSuperAdmin  = $user->isSuperAdmin();
        $isAdminUser   = $user->isAdmin();
        $isITPersonnel = $user->isITPersonnel();

        $showStats   = $isSuperAdmin || $isAdminUser || $isITPersonnel;
        $showTasks   = $isSuperAdmin || $isITPersonnel;
        $showTickets = $isSuperAdmin || $isAdminUser;

        $stats = [];
        if ($showStats) {
            $taskCounts   = $showTasks   ? Task::where('assigned_to', $user->id)->selectRaw('status, COUNT(*) as cnt')->groupBy('status')->pluck('cnt', 'status')   : collect();
            $ticketCounts = $showTickets ? Ticket::where('user_id', $user->id)->selectRaw('status, COUNT(*) as cnt')->groupBy('status')->pluck('cnt', 'status') : collect();
            $stats = [
                'pending_tasks'    => (int) $taskCounts->get(Task::STATUS_PENDING, 0),
                'inprogress_tasks' => (int) $taskCounts->get(Task::STATUS_IN_PROGRESS, 0),
                'open_tickets'     => (int) $ticketCounts->get(Ticket::STATUS_PENDING, 0),
                'total_tickets'    => (int) $ticketCounts->sum(),
            ];
        }

        $recentTasks            = collect();
        $recentAssignedTickets  = collect();
        $recentSubmittedTickets = collect();

        if ($showTasks) {
            $recentTasks = Task::where('assigned_to', $user->id)
                ->whereIn('status', [Task::STATUS_PENDING, Task::STATUS_IN_PROGRESS])
                ->orderByDesc('created_at')
                ->limit(3)
                ->get();

            $recentAssignedTickets = Ticket::where('assigned_id', $user->id)
                ->where('status', Ticket::STATUS_PENDING)
                ->orderByDesc('assigned_at')
                ->limit(3)
                ->get();
        }

        if ($showTickets) {
            $recentSubmittedTickets = Ticket::where('user_id', $user->id)
                ->orderByDesc('created_at')
                ->limit(5)
                ->get();
        }

        // Active events (upcoming + happening now) — capped at 50
        $events = Event::active()->with('creator.profile')->limit(50)->get();

        // Past / done events
        $pastEvents = Event::past()->with('creator.profile')->limit(20)->get();

        return view('dashboard', compact(
            'user', 'stats', 'recentTasks', 'recentAssignedTickets',
            'recentSubmittedTickets', 'events', 'pastEvents',
            'showStats', 'showTasks', 'showTickets'
        ));
    }

    public function pollEvents()
    {
        $this->updateEventStatuses();

        $events     = Event::active()->with('creator.profile')->limit(50)->get();
        $pastEvents = Event::past()->with('creator.profile')->limit(20)->get();
        $isAdmin    = false; // Event management is on the /events page

        return response()->json([
            'hash'     => md5($events->max('updated_at') . '-' . $events->count() . '-' . $pastEvents->max('updated_at') . '-' . $pastEvents->count()),
            'html'     => view('partials.events-list', compact('events', 'isAdmin'))->render(),
            'pastHtml' => view('partials.past-events-list', compact('pastEvents', 'isAdmin'))->render(),
        ]);
    }

    /**
     * Update event statuses based on current time:
     *
     * - Upcoming → Happening Now: when event date+time has arrived
     * - Happening Now → Done: after 1 day (24 hours) past the event date+time
     */
    private function updateEventStatuses(): void
    {
        $now = Carbon::now(config('app.timezone'));

        // Get all non-done events
        $events = Event::whereIn('status', [Event::STATUS_UPCOMING, Event::STATUS_HAPPENING_NOW])->get();

        $doneIds      = [];
        $happeningIds = [];

        foreach ($events as $event) {
            $startDateTime = Carbon::parse(
                $event->event_date->format('Y-m-d') . ' ' . $event->event_time,
                config('app.timezone')
            );

            // Use explicit end_date/end_time if set, otherwise end of start day
            if ($event->end_date && $event->end_time) {
                $endDateTime = Carbon::parse(
                    $event->end_date->format('Y-m-d') . ' ' . $event->end_time,
                    config('app.timezone')
                );
            } else {
                $endDateTime = $startDateTime->copy()->endOfDay();
            }

            // Past the end → Done
            if ($now->greaterThan($endDateTime)) {
                $doneIds[] = $event->id;
            }
            // Start has arrived but not yet ended → Happening Now
            elseif ($now->greaterThanOrEqualTo($startDateTime) && $event->status !== Event::STATUS_HAPPENING_NOW) {
                $happeningIds[] = $event->id;
            }
        }

        // Bulk UPDATE wrapped in transaction to prevent race conditions
        if (!empty($doneIds) || !empty($happeningIds)) {
            DB::transaction(function () use ($doneIds, $happeningIds) {
                if (!empty($doneIds))      Event::whereIn('id', $doneIds)->update(['status' => Event::STATUS_DONE]);
                if (!empty($happeningIds)) Event::whereIn('id', $happeningIds)->update(['status' => Event::STATUS_HAPPENING_NOW]);
            });
        }
    }
}