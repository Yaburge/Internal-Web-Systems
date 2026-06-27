@forelse($tasks as $task)
@php
  $statusMap = [
    1 => ['label'=>'Pending',     'cls'=>'bg-amber-50 text-amber-600 border border-amber-200',       'dot'=>'bg-amber-400'],
    2 => ['label'=>'In Progress', 'cls'=>'bg-blue-50 text-blue-600 border border-blue-200',           'dot'=>'bg-blue-500'],
    3 => ['label'=>'Done',        'cls'=>'bg-emerald-50 text-emerald-600 border border-emerald-200',  'dot'=>'bg-emerald-500'],
    4 => ['label'=>'Archived',    'cls'=>'bg-slate-100 text-slate-500 border border-slate-200',       'dot'=>'bg-slate-400'],
  ];
  $s = $statusMap[$task->status] ?? $statusMap[1];
@endphp
<div class="task-item px-4 sm:px-6 py-4 flex flex-col sm:flex-row sm:items-start justify-between gap-3 hover:bg-slate-50 transition-colors"
  data-type="task" data-status="{{ $task->status }}"
  data-text="{{ strtolower($task->description . ' ' . ($task->assignedTo?->profile?->department ?? '') . ' ' . ($task->assignedBy?->profile?->department ?? '')) }}">
  <div class="flex items-start gap-3 flex-1 min-w-0">
    <div class="w-1.5 h-1.5 rounded-full mt-2 shrink-0 {{ $s['dot'] }}"></div>
    <div class="flex-1 min-w-0">
      <div class="flex items-center gap-1.5 mb-0.5 flex-wrap">
        <span class="text-[9px] font-mono text-slate-400 bg-slate-100 px-1.5 py-0.5 rounded border border-slate-200">TASK</span>
        <span class="text-xs px-2.5 py-1 rounded-lg font-mono {{ $s['cls'] }}">{{ $s['label'] }}</span>
      </div>
      <p class="text-sm font-semibold text-slate-800 leading-snug line-clamp-2 mt-1">{{ $task->description }}</p>
      <div class="flex flex-wrap items-center gap-x-3 gap-y-1 mt-2">
        @if($task->due_date)
          <span class="text-xs font-mono text-slate-400 flex items-center gap-1.5">
            <i class="fas fa-clock text-[10px]"></i>
            Due: {{ \Carbon\Carbon::parse($task->due_date)->format('M j, Y') }}
            @if($task->due_time) at {{ \Carbon\Carbon::parse($task->due_time)->format('g:i A') }} @endif
          </span>
        @endif
        @if($isSuper)
          <span class="text-xs font-mono text-slate-400 flex items-center gap-1.5">
            <i class="fas fa-user text-[10px]"></i>
            Assigned to: {{ $task->assignedTo?->profile?->department ?? 'Unknown Department' }}
          </span>
        @else
          <span class="text-xs font-mono text-slate-400 flex items-center gap-1.5">
            <i class="fas fa-user-tie text-[10px]"></i>
            Assigned by: {{ $task->assignedBy?->profile?->department ?? 'Unknown Department' }}
          </span>
        @endif
        @if($task->created_at)
          <span class="text-xs font-mono text-slate-300 flex items-center gap-1.5">
            <i class="fas fa-calendar text-[10px]"></i>
            Created {{ \Carbon\Carbon::parse($task->created_at)->diffForHumans() }}
          </span>
        @endif
      </div>

      {{-- IT Personnel: Status Update --}}
      @if(!$isSuper && $task->status !== 4)
      <form method="POST" action="{{ route('tasks.updateStatus', $task->id) }}" class="mt-3 flex items-center gap-2 flex-wrap">
        @csrf @method('PATCH')
        <label class="text-xs font-semibold text-slate-500">Update Status:</label>
        <select name="status"
          class="text-xs bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 text-slate-700 focus:outline-none focus:border-blue-500 transition-all">
          <option value="1" {{ $task->status == 1 ? 'selected' : '' }}>Pending</option>
          <option value="2" {{ $task->status == 2 ? 'selected' : '' }}>In Progress</option>
          <option value="3" {{ $task->status == 3 ? 'selected' : '' }}>Done</option>
        </select>
        <button type="submit"
          class="text-xs px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-semibold transition-all shadow-sm">
          <i class="fas fa-check text-[10px] mr-1"></i> Save
        </button>
      </form>
      @endif
    </div>
  </div>

  <div class="flex items-center gap-1.5 shrink-0 ml-auto sm:ml-0">
    {{-- View Details --}}
    <button onclick="openViewTaskModal(
        {{ $task->id }},
        {{ Js::from($task->description) }},
        {{ $task->status }},
        '{{ $task->due_date ? \Carbon\Carbon::parse($task->due_date)->format('M j, Y') : 'Not set' }}',
        '{{ $task->due_time ? \Carbon\Carbon::parse($task->due_time)->format('g:i A') : 'Not set' }}',
        {{ Js::from($task->assignedTo?->profile?->department ?? 'Unknown Department') }},
        {{ Js::from($task->assignedBy?->profile?->department ?? 'Unknown Department') }},
        '{{ $task->created_at ? \Carbon\Carbon::parse($task->created_at)->format('M j, Y · g:i A') : '' }}'
      )"
      class="w-8 h-8 rounded-lg bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 flex items-center justify-center text-emerald-600 transition-all"
      title="View Task Details">
      <i class="fas fa-eye text-xs"></i>
    </button>
    @if($isSuper)
    <button onclick="openEditModal(
        {{ $task->id }},
        {{ Js::from($task->description) }},
        {{ $task->status }},
        '{{ $task->due_date ?? '' }}',
        '{{ $task->due_time ? \Carbon\Carbon::parse($task->due_time)->format('H:i') : '' }}',
        {{ $task->assigned_to }}
      )"
      class="w-8 h-8 rounded-lg bg-blue-50 hover:bg-blue-100 border border-blue-200 flex items-center justify-center text-blue-600 transition-all"
      title="Edit Task">
      <i class="fas fa-pen text-xs"></i>
    </button>
    <button onclick="openDeleteModal({{ $task->id }}, {{ Js::from(Str::limit($task->description, 50)) }})"
      class="w-8 h-8 rounded-lg bg-red-50 hover:bg-red-100 border border-red-200 flex items-center justify-center text-red-500 transition-all"
      title="Delete Task">
      <i class="fas fa-trash text-xs"></i>
    </button>
    @endif
  </div>
</div>
@empty
@endforelse

@forelse($assignedTickets as $ticket)
@php
  $statusMap = [
    1 => ['label'=>'Pending',  'cls'=>'bg-amber-50 text-amber-600 border border-amber-200',       'dot'=>'bg-amber-400'],
    2 => ['label'=>'Resolved', 'cls'=>'bg-emerald-50 text-emerald-600 border border-emerald-200', 'dot'=>'bg-emerald-500'],
    3 => ['label'=>'Archived', 'cls'=>'bg-slate-100 text-slate-500 border border-slate-200',      'dot'=>'bg-slate-400'],
  ];
  $s    = $statusMap[$ticket->status] ?? $statusMap[1];
  $dept = $ticket->user?->profile?->department ?? 'Unknown Department';
  $submittedBy = $ticket->user?->profile?->department ?? 'Unknown Department';
  $attachments = $ticket->image_filename ?? [];
@endphp
<div class="task-item px-4 sm:px-6 py-4 flex flex-col sm:flex-row sm:items-start justify-between gap-3 hover:bg-slate-50 transition-colors"
  data-type="ticket" data-status="{{ $ticket->status }}"
  data-text="{{ strtolower($ticket->subject . ' ' . $ticket->ticket_number . ' ' . $submittedBy . ' ' . $dept) }}">
  <div class="flex items-start gap-3 flex-1 min-w-0">
    <div class="w-1.5 h-1.5 rounded-full mt-2 shrink-0 {{ $s['dot'] }}"></div>
    <div class="flex-1 min-w-0">
      <div class="flex items-center gap-2 mb-0.5 flex-wrap">
        <span class="text-[9px] font-mono text-blue-600 bg-blue-50 px-1.5 py-0.5 rounded border border-blue-200">TICKET</span>
        <span class="text-[9px] font-mono text-slate-400">Ticket #{{ $ticket->ticket_number }}</span>
        @if($ticket->ticketType)
          <span class="text-[9px] font-mono text-slate-400 bg-slate-100 px-1.5 py-0.5 rounded border border-slate-200">{{ $ticket->ticketType->name }}</span>
        @endif
        <span class="text-xs px-2.5 py-1 rounded-lg font-mono {{ $s['cls'] }}">{{ $s['label'] }}</span>
      </div>
      <p class="text-sm font-semibold text-slate-800 leading-snug mt-1">{{ $ticket->subject }}</p>
      <p class="text-xs text-slate-400 mt-0.5 line-clamp-1">{{ $ticket->description }}</p>
      <div class="flex flex-wrap items-center gap-x-3 gap-y-1 mt-2">
        <span class="text-xs font-mono text-slate-400 flex items-center gap-1.5">
          <i class="fas fa-user text-[10px]"></i>
          Submitted by: {{ $submittedBy }}
        </span>
        <span class="text-xs font-mono text-blue-600 flex items-center gap-1.5 font-semibold">
          <i class="fas fa-building text-[10px]"></i> Department: {{ $dept }}
        </span>
        @if($isSuper && $ticket->assignedTo)
          <span class="text-xs font-mono text-emerald-600 flex items-center gap-1.5">
            <i class="fas fa-user-check text-[10px]"></i>
            Assigned to: {{ $ticket->assignedTo?->profile?->department ?? 'Unknown Department' }}
          </span>
        @endif
        @if($ticket->assigned_at)
          <span class="text-xs font-mono text-slate-400 flex items-center gap-1.5">
            <i class="fas fa-clock text-[10px]"></i>
            Assigned {{ \Carbon\Carbon::parse($ticket->assigned_at)->diffForHumans() }}
          </span>
        @endif
        @if($ticket->resolved_at)
          <span class="text-xs font-mono text-emerald-600 flex items-center gap-1.5">
            <i class="fas fa-circle-check text-[10px]"></i>
            Resolved on {{ \Carbon\Carbon::parse($ticket->resolved_at)->format('M j, Y') }}
          </span>
        @endif
        @if(!empty($attachments))
          <span class="text-xs font-mono text-slate-400 flex items-center gap-1.5">
            <i class="fas fa-paperclip text-[10px]"></i>
            {{ count($attachments) }} attachment(s)
          </span>
        @endif
      </div>

      {{-- IT Personnel: Ticket Status Update --}}
      @if(!$isSuper && $ticket->status !== 3)
      <form method="POST" action="{{ route('tasks.updateTicketStatus', $ticket->id) }}" class="mt-3 flex items-center gap-2 flex-wrap">
        @csrf @method('PATCH')
        <label class="text-xs font-semibold text-slate-500">Update Status:</label>
        <select name="status"
          class="text-xs bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 text-slate-700 focus:outline-none focus:border-blue-500 transition-all">
          <option value="1" {{ $ticket->status == 1 ? 'selected' : '' }}>Pending</option>
          <option value="2" {{ $ticket->status == 2 ? 'selected' : '' }}>Resolved</option>
        </select>
        <button type="submit"
          class="text-xs px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-semibold transition-all shadow-sm">
          <i class="fas fa-check text-[10px] mr-1"></i> Save
        </button>
      </form>
      @endif
    </div>
  </div>

  {{-- View Details button --}}
  <div class="flex items-center gap-1.5 shrink-0 ml-auto sm:ml-0">
    <button onclick="openViewTicketModal(
        {{ $ticket->id }},
        '{{ $ticket->ticket_number }}',
        {{ Js::from($ticket->subject) }},
        {{ Js::from($ticket->ticketType?->name ?? 'N/A') }},
        {{ Js::from($ticket->description) }},
        {{ $ticket->status }},
        '{{ $ticket->created_at ? \Carbon\Carbon::parse($ticket->created_at)->format('M j, Y') : '' }}',
        '{{ $ticket->created_at ? \Carbon\Carbon::parse($ticket->created_at)->format('g:i A') : '' }}',
        {{ json_encode($attachments) }},
        {{ Js::from($submittedBy) }},
        {{ Js::from($dept) }},
        {{ $ticket->assignedTo ? Js::from($ticket->assignedTo->profile?->department ?? 'Unknown Department') : Js::from('') }},
        '{{ $ticket->assigned_at ? \Carbon\Carbon::parse($ticket->assigned_at)->format('M j, Y · g:i A') : '' }}',
        '{{ $ticket->resolved_at ? \Carbon\Carbon::parse($ticket->resolved_at)->format('M j, Y · g:i A') : '' }}'
      )"
      class="w-8 h-8 rounded-lg bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 flex items-center justify-center text-emerald-600 transition-all"
      title="View Ticket Details">
      <i class="fas fa-eye text-xs"></i>
    </button>
  </div>
</div>
@empty
@endforelse

@if($tasks->isEmpty() && $assignedTickets->isEmpty())
<div class="flex flex-col items-center justify-center py-16 text-center">
  <div class="w-12 h-12 rounded-2xl bg-slate-100 border border-slate-200 flex items-center justify-center mb-3">
    <i class="fas fa-list-check text-slate-400 text-lg"></i>
  </div>
  <p class="text-slate-400 text-sm">{{ $isSuper ? 'No tasks assigned yet.' : 'No tasks or tickets assigned yet.' }}</p>
</div>
@endif