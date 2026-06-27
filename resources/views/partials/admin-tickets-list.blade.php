@forelse($tickets as $ticket)
@php
  $attachments = $ticket->image_filename ?? [];
  $dept        = $ticket->user?->profile?->department ?? 'Unknown Department';
  $submitter   = $ticket->user?->profile?->department ?? 'Unknown Department';
  $assigned    = $ticket->assignedTo?->profile?->department ?? null;
  $statusMap   = [
    1 => ['label'=>'Pending',  'cls'=>'bg-amber-50 text-amber-600 border border-amber-200'],
    2 => ['label'=>'Resolved', 'cls'=>'bg-emerald-50 text-emerald-600 border border-emerald-200'],
    3 => ['label'=>'Archived', 'cls'=>'bg-slate-100 text-slate-500 border border-slate-200'],
  ];
  $s = $statusMap[$ticket->status] ?? $statusMap[1];
@endphp

<div class="admin-ticket-item bg-slate-50 border border-slate-200 rounded-xl p-4 sm:p-5 hover:border-blue-300 hover:bg-blue-50/30 transition-all duration-150"
  data-status="{{ $ticket->status }}"
  data-text="{{ strtolower($ticket->subject . ' ' . $ticket->ticket_number . ' ' . $submitter . ' ' . $dept) }}">
  <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
    <div class="flex-1 min-w-0">
      {{-- Badges --}}
      <div class="flex items-center gap-2 mb-1.5 flex-wrap">
        <span class="text-xs font-mono text-slate-400">Ticket #{{ $ticket->ticket_number }}</span>
        @if($ticket->ticketType)
          <span class="px-2 py-0.5 rounded-md text-xs font-semibold bg-blue-50 text-blue-600 border border-blue-200">
            Type: {{ $ticket->ticketType->name }}
          </span>
        @endif
        <span class="text-xs px-2 py-0.5 rounded-md font-mono {{ $s['cls'] }}">{{ $s['label'] }}</span>
      </div>

      {{-- Subject + Description --}}
      <h3 class="font-display font-bold text-slate-800 text-sm mb-1 truncate">{{ $ticket->subject }}</h3>
      <p class="text-xs text-slate-400 line-clamp-2 mb-2">{{ $ticket->description }}</p>

      {{-- Meta --}}
      <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
        <p class="text-xs font-mono text-slate-500 flex items-center gap-1.5">
          <i class="fas fa-user text-[10px]"></i>
          Submitted by: {{ $submitter }}
        </p>
        <p class="text-xs font-mono text-blue-600 flex items-center gap-1.5 font-semibold">
          <i class="fas fa-building text-[10px]"></i>
          Department: {{ $dept }}
        </p>
        @if($assigned)
          <p class="text-xs font-mono text-emerald-600 flex items-center gap-1.5">
            <i class="fas fa-user-check text-[10px]"></i>
            Assigned to: {{ $assigned }}
          </p>
        @else
          <p class="text-xs font-mono text-slate-400 flex items-center gap-1.5">
            <i class="fas fa-user-clock text-[10px]"></i>
            Not yet assigned
          </p>
        @endif
        @if($ticket->assigned_at)
          <p class="text-xs font-mono text-slate-400 flex items-center gap-1.5">
            <i class="fas fa-calendar-check text-[10px]"></i>
            Assigned {{ \Carbon\Carbon::parse($ticket->assigned_at)->diffForHumans() }}
          </p>
        @endif
        @if($ticket->resolved_at)
          <p class="text-xs font-mono text-emerald-600 flex items-center gap-1.5">
            <i class="fas fa-circle-check text-[10px]"></i>
            Resolved on {{ \Carbon\Carbon::parse($ticket->resolved_at)->format('M j, Y · g:i A') }}
          </p>
        @endif
        <p class="text-xs font-mono text-slate-400 flex items-center gap-1.5">
          <i class="fas fa-clock text-[10px]"></i>
          Created: {{ $ticket->created_at ? \Carbon\Carbon::parse($ticket->created_at)->format('M j, Y · g:i A') : 'N/A' }}
        </p>
      </div>
    </div>

    {{-- View button only --}}
    <button onclick="openViewModal(
        {{ $ticket->id }},
        '{{ $ticket->ticket_number }}',
        {{ Js::from($ticket->subject) }},
        {{ Js::from($ticket->ticketType?->name ?? 'N/A') }},
        {{ Js::from($ticket->description) }},
        {{ $ticket->status }},
        '{{ $ticket->created_at ? \Carbon\Carbon::parse($ticket->created_at)->format('M j, Y') : '' }}',
        '{{ $ticket->created_at ? \Carbon\Carbon::parse($ticket->created_at)->format('g:i A') : '' }}',
        {{ json_encode($attachments) }},
        {{ Js::from($submitter) }},
        {{ Js::from($dept) }},
        '{{ $ticket->assigned_id ?? '' }}',
        {{ Js::from($assigned ?? '') }},
        '{{ $ticket->assigned_at ? \Carbon\Carbon::parse($ticket->assigned_at)->format('M j, Y · g:i A') : '' }}',
        '{{ $ticket->resolved_at ? \Carbon\Carbon::parse($ticket->resolved_at)->format('M j, Y · g:i A') : '' }}'
      )"
      class="flex items-center gap-1.5 px-4 py-2 bg-blue-600 hover:bg-blue-700 rounded-lg text-xs font-semibold text-white transition-all shadow-sm shrink-0">
      <i class="fas fa-eye text-[10px]"></i> View Details
    </button>
  </div>
</div>
@empty
<div class="py-14 flex flex-col items-center justify-center text-center">
  <div class="w-14 h-14 rounded-2xl bg-slate-100 border border-slate-200 flex items-center justify-center mb-4">
    <i class="fas fa-ticket text-slate-400 text-2xl"></i>
  </div>
  <p class="text-sm font-semibold text-slate-500">No tickets found.</p>
  <p class="text-xs text-slate-400 font-mono mt-1">Try adjusting your search or filters.</p>
</div>
@endforelse