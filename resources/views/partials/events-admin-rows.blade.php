@forelse($events as $event)
@php
  if ($event->isDeclined()) {
      $statusLabel  = 'Declined';
      $statusCls    = 'bg-red-50 text-red-600 border-red-200';
      $filterStatus = 'declined';
  } elseif ($event->isPending()) {
      $statusLabel  = 'Pending Approval';
      $statusCls    = 'bg-amber-50 text-amber-600 border-amber-200';
      $filterStatus = 'pending';
  } elseif ($event->status === \App\Models\Event::STATUS_DONE) {
      $statusLabel  = 'Past';
      $statusCls    = 'bg-slate-100 text-slate-500 border-slate-200';
      $filterStatus = 'past';
  } elseif ($event->status === \App\Models\Event::STATUS_HAPPENING_NOW) {
      $statusLabel  = 'Happening Now';
      $statusCls    = 'bg-emerald-50 text-emerald-600 border-emerald-200';
      $filterStatus = 'upcoming';
  } else {
      $statusLabel  = 'Upcoming';
      $statusCls    = 'bg-blue-50 text-blue-600 border-blue-200';
      $filterStatus = 'upcoming';
  }
  $creatorName   = $event->creator?->profile?->department ?? 'Unknown Department';
  $isOwner       = $event->created_by === $user->id;
  $canEditDelete = $isOwner && $event->isPending();
@endphp
<div class="event-item px-5 py-4 hover:bg-slate-50 transition-colors"
  data-title="{{ strtolower($event->title) }}"
  data-creator="{{ strtolower($creatorName) }}"
  data-status="{{ $filterStatus }}">
  <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
    <div class="flex-1 min-w-0">
      <div class="flex items-center gap-2 flex-wrap mb-1">
        <span class="text-xs font-mono px-2 py-0.5 rounded-md border {{ $statusCls }}">{{ $statusLabel }}</span>
        @if($event->documents && count($event->documents) > 0)
          <span class="text-xs font-mono text-slate-400 flex items-center gap-1">
            <i class="fas fa-paperclip text-[10px]"></i> {{ count($event->documents) }} doc(s)
          </span>
        @endif
      </div>
      <p class="text-sm font-semibold text-slate-800">{{ $event->title }}</p>
      @if($event->description)
        <p class="text-xs text-slate-400 mt-0.5 line-clamp-1">{{ $event->description }}</p>
      @endif
      <div class="flex flex-wrap items-center gap-x-4 gap-y-1 mt-1.5">
        <span class="text-xs font-mono text-slate-500 flex items-center gap-1.5">
          <i class="fas fa-calendar-play text-[10px]"></i>
          {{ $event->event_date->format('M j, Y') }} · {{ \Carbon\Carbon::parse($event->event_time)->format('g:i A') }}
        </span>
        @if($event->end_date || $event->end_time)
        <span class="text-xs font-mono text-slate-500 flex items-center gap-1.5">
          <i class="fas fa-calendar-check text-[10px]"></i>
          {{ $event->end_date ? $event->end_date->format('M j, Y') : $event->event_date->format('M j, Y') }}{{ $event->end_time ? ' · ' . \Carbon\Carbon::parse($event->end_time)->format('g:i A') : '' }}
        </span>
        @endif
        <span class="text-xs font-mono text-slate-400 flex items-center gap-1.5">
          <i class="fas fa-user text-[10px]"></i>
          Created by: {{ $creatorName }}
        </span>
        @if($event->is_approved && $event->approvedBy)
          <span class="text-xs font-mono text-emerald-600 flex items-center gap-1.5">
            <i class="fas fa-circle-check text-[10px]"></i>
            Approved by: {{ $event->approvedBy?->profile?->department ?? 'Unknown Department' }}
          </span>
        @elseif($event->isDeclined() && $event->approvedBy)
          <span class="text-xs font-mono text-red-500 flex items-center gap-1.5">
            <i class="fas fa-circle-xmark text-[10px]"></i>
            Declined by: {{ $event->approvedBy?->profile?->department ?? 'Unknown Department' }}
          </span>
        @endif
      </div>
    </div>

    <div class="flex items-center gap-1.5 shrink-0">
      {{-- Approve — event_manager only, for pending OR declined events (not past) --}}
      @if($isEventManager && !$event->is_approved && !$event->isDone())
      <form method="POST" action="{{ route('events.approve', $event->id) }}">
        @csrf
        <button type="submit"
          class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-semibold transition-all shadow-sm">
          <i class="fas fa-circle-check text-[10px]"></i> Approve
        </button>
      </form>
      @endif
      {{-- Decline — event_manager only, pending OR approved events (not past) --}}
      @if($isEventManager && !$event->isDeclined() && !$event->isDone())
      <form method="POST" action="{{ route('events.decline', $event->id) }}">
        @csrf
        <button type="submit"
          class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-red-500 hover:bg-red-600 text-white rounded-lg text-xs font-semibold transition-all shadow-sm">
          <i class="fas fa-xmark text-[10px]"></i> Decline
        </button>
      </form>
      @endif

      {{-- View --}}
      <button onclick="openViewModal(
          {{ Js::from($event->title) }},
          {{ Js::from($event->description ?? '') }},
          '{{ $event->event_date->format('M j, Y') }}',
          '{{ \Carbon\Carbon::parse($event->event_time)->format('g:i A') }}',
          {{ Js::from($creatorName) }},
          {{ json_encode($event->documents ?? []) }},
          '{{ $event->end_date ? $event->end_date->format('M j, Y') : '' }}',
          '{{ $event->end_time ? \Carbon\Carbon::parse($event->end_time)->format('g:i A') : '' }}'
        )"
        class="w-8 h-8 rounded-lg bg-slate-100 hover:bg-slate-200 border border-slate-200 flex items-center justify-center text-slate-600 transition-all"
        title="View Details">
        <i class="fas fa-eye text-xs"></i>
      </button>

      {{-- Edit + Delete — creator only, pending only --}}
      @if($canEditDelete)
      <button onclick="openEditModal(
          {{ $event->id }},
          {{ Js::from($event->title) }},
          {{ Js::from($event->description ?? '') }},
          '{{ $event->event_date->format('Y-m-d') }}',
          '{{ \Carbon\Carbon::parse($event->event_time)->format('H:i') }}',
          {{ json_encode($event->documents ?? []) }},
          '{{ $event->end_date ? $event->end_date->format('Y-m-d') : '' }}',
          '{{ $event->end_time ? \Carbon\Carbon::parse($event->end_time)->format('H:i') : '' }}'
        )"
        class="w-8 h-8 rounded-lg bg-blue-50 hover:bg-blue-100 border border-blue-200 flex items-center justify-center text-blue-600 transition-all"
        title="Edit Event">
        <i class="fas fa-pen text-xs"></i>
      </button>
      <button onclick="openDeleteModal({{ $event->id }}, {{ Js::from($event->title) }})"
        class="w-8 h-8 rounded-lg bg-red-50 hover:bg-red-100 border border-red-200 flex items-center justify-center text-red-500 transition-all"
        title="Delete Event">
        <i class="fas fa-trash text-xs"></i>
      </button>
      @endif
    </div>
  </div>
</div>
@empty
<div class="py-16 flex flex-col items-center justify-center text-center">
  <div class="w-14 h-14 rounded-2xl bg-slate-100 border border-slate-200 flex items-center justify-center mb-4">
    <i class="fas fa-calendar-days text-slate-400 text-2xl"></i>
  </div>
  <p class="text-sm font-semibold text-slate-500">No events yet.</p>
  <p class="text-xs text-slate-400 font-mono mt-1">Events will appear here once created.</p>
</div>
@endforelse
