@forelse($tickets as $ticket)
@php
    $attachments = $ticket->image_filename ?? [];
    $isPending   = $ticket->status === 1;
    $dept        = auth()->user()->profile?->department ?? 'IT Department';
    $submittedBy = $ticket->user?->profile?->department ?? 'Unknown Department';
@endphp

<div class="ticket-item bg-slate-50 border border-slate-200 rounded-xl p-4 sm:p-5 hover:border-blue-300 hover:bg-blue-50/30 transition-all duration-150"
  data-status="{{ $ticket->status }}"
  data-text="{{ strtolower($ticket->subject . ' ' . $ticket->ticket_number . ' ' . ($ticket->ticketType?->name ?? '')) }}">
  <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
    <div class="flex-1 min-w-0">
      <div class="flex items-center gap-2 mb-1.5 flex-wrap">
        <span class="text-xs font-mono text-slate-400">Ticket #{{ $ticket->ticket_number }}</span>
        @if($ticket->ticketType)
          <span class="px-2 py-0.5 rounded-md text-xs font-semibold bg-blue-50 text-blue-600 border border-blue-200">
            Type: {{ $ticket->ticketType->name }}
          </span>
        @endif
        @if($isPending)
          <span class="px-2 py-0.5 rounded-md text-xs font-mono bg-amber-50 text-amber-600 border border-amber-200">Pending</span>
        @elseif($ticket->status === 2)
          <span class="px-2 py-0.5 rounded-md text-xs font-mono bg-emerald-50 text-emerald-600 border border-emerald-200">Resolved</span>
        @else
          <span class="px-2 py-0.5 rounded-md text-xs font-mono bg-slate-100 text-slate-500 border border-slate-200">Archived</span>
        @endif
      </div>
      <h3 class="font-display font-bold text-slate-800 text-sm mb-1 truncate">{{ $ticket->subject }}</h3>
      <p class="text-xs text-slate-400 line-clamp-2">{{ $ticket->description }}</p>
      <div class="flex flex-wrap items-center gap-x-3 gap-y-1 mt-2">
        <p class="text-xs font-mono text-slate-400 flex items-center gap-1.5">
          <i class="fas fa-building text-[10px]"></i> Department: {{ $dept }}
        </p>
        <p class="text-xs font-mono text-slate-400 flex items-center gap-1.5">
          <i class="fas fa-clock text-[10px]"></i>
          Submitted: {{ $ticket->created_at ? \Carbon\Carbon::parse($ticket->created_at)->format('M j, Y · g:i A') : 'N/A' }}
        </p>
        @if($ticket->assigned_id)
          <p class="text-xs font-mono text-blue-500 flex items-center gap-1.5">
            <i class="fas fa-user-check text-[10px]"></i>
            Assigned to: {{ $ticket->assignedTo?->profile?->department ?? 'Unknown Department' }}
          </p>
        @else
          <p class="text-xs font-mono text-slate-300 flex items-center gap-1.5">
            <i class="fas fa-user-clock text-[10px]"></i>
            Not yet assigned
          </p>
        @endif
        @if($ticket->assigned_at)
          <p class="text-xs font-mono text-emerald-600 flex items-center gap-1.5">
            <i class="fas fa-calendar-check text-[10px]"></i>
            Assigned {{ \Carbon\Carbon::parse($ticket->assigned_at)->diffForHumans() }}
          </p>
        @endif
        @if($ticket->resolved_at)
          <p class="text-xs font-mono text-blue-500 flex items-center gap-1.5">
            <i class="fas fa-circle-check text-[10px]"></i>
            Resolved on {{ \Carbon\Carbon::parse($ticket->resolved_at)->format('M j, Y') }}
          </p>
        @endif
      </div>
    </div>

    <div class="flex flex-row sm:flex-col items-center sm:items-end gap-2 shrink-0">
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
          {{ $ticket->assigned_id ? Js::from($ticket->assignedTo?->profile?->department ?? 'Unknown Department') : Js::from('Not assigned yet') }},
          '{{ $ticket->assigned_at ? \Carbon\Carbon::parse($ticket->assigned_at)->format('M j, Y · g:i A') : '' }}',
          '{{ $ticket->resolved_at ? \Carbon\Carbon::parse($ticket->resolved_at)->format('M j, Y · g:i A') : '' }}',
          {{ Js::from($dept) }}
        )"
        class="flex items-center gap-1.5 px-3 py-1.5 bg-blue-600 hover:bg-blue-700 rounded-lg text-xs font-semibold text-white transition-all shadow">
        <i class="fas fa-eye text-[10px]"></i> View
      </button>

      @if($isPending)
      <button onclick="openEditModal(
          {{ $ticket->id }},
          {{ Js::from($ticket->subject) }},
          {{ $ticket->ticket_type_id }},
          {{ Js::from($ticket->description) }},
          {{ json_encode($attachments) }}
        )"
        class="flex items-center gap-1.5 px-3 py-1.5 bg-slate-100 hover:bg-slate-200 border border-slate-200 rounded-lg text-xs font-semibold text-slate-600 hover:text-slate-800 transition-all">
        <i class="fas fa-pen text-[10px]"></i> Edit
      </button>

      <button onclick="openDeleteModal({{ $ticket->id }}, {{ Js::from($ticket->subject) }})"
        class="flex items-center gap-1.5 px-3 py-1.5 bg-red-50 hover:bg-red-100 border border-red-200 rounded-lg text-xs font-semibold text-red-500 transition-all">
        <i class="fas fa-trash text-[10px]"></i> Delete
      </button>
      @endif
    </div>
  </div>
</div>
@empty
<div class="py-14 flex flex-col items-center justify-center text-center">
  <div class="w-14 h-14 rounded-2xl bg-slate-100 border border-slate-200 flex items-center justify-center mb-4">
    <i class="fas fa-ticket text-slate-400 text-2xl"></i>
  </div>
  <p class="text-sm font-semibold text-slate-500">No tickets submitted yet.</p>
  <p class="text-xs text-slate-400 font-mono mt-1">Your department's submitted tickets will appear here.</p>
</div>
@endforelse