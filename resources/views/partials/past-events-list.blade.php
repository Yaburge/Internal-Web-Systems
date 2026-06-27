@if($pastEvents->isEmpty())
  <div class="flex flex-col items-center justify-center py-10 text-center">
    <div class="w-12 h-12 rounded-2xl bg-slate-100 border border-slate-200 flex items-center justify-center mb-3">
      <i class="fas fa-calendar-check text-slate-400 text-lg"></i>
    </div>
    <p class="text-slate-400 text-sm">No past events yet.</p>
  </div>
@else
  <div class="space-y-2 text-sm">
    @foreach($pastEvents->groupBy(fn($e) => $e->event_date->format('Y-m-d')) as $date => $dayEvents)
    <div class="rounded-xl overflow-hidden border border-slate-200">
      <div class="bg-slate-100 border-b border-slate-200 px-4 py-2 flex items-center gap-2">
        <i class="fas fa-calendar-check text-slate-400 text-xs"></i>
        <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">
          {{ \Carbon\Carbon::parse($date)->format('D, M j, Y') }}
        </span>
      </div>
      <div class="divide-y divide-slate-100">
        @foreach($dayEvents as $event)
        <div class="bg-white px-4 py-3 flex flex-col sm:flex-row sm:items-start justify-between gap-3 hover:bg-slate-50/50 transition-colors opacity-80">
          <div class="flex-1 min-w-0">
            <div class="flex items-center gap-2 mb-1 flex-wrap">
              <p class="text-sm font-semibold text-slate-500 truncate">{{ $event->title }}</p>
              <span class="inline-flex items-center gap-1 text-[10px] font-mono text-slate-400 bg-slate-100 border border-slate-200 px-2 py-0.5 rounded-full">
                <i class="fas fa-check text-[8px]"></i> Done
              </span>
            </div>
            @if($event->description)
              <p class="text-xs text-slate-400 mt-0.5 line-clamp-1">{{ $event->description }}</p>
            @endif
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 mt-1.5">
              <p class="text-xs font-mono text-slate-400 flex items-center gap-1.5">
                <i class="fas fa-clock text-[10px]"></i>
                Time: {{ \Carbon\Carbon::parse($event->event_time)->format('g:i A') }}
              </p>
              <p class="text-xs font-mono text-slate-400 flex items-center gap-1.5">
                <i class="fas fa-user text-[10px]"></i>
                Added by: {{ $event->creator?->profile?->department ?? 'Unknown Department' }}
              </p>
            </div>
            @if($event->documents && count($event->documents))
              <div class="flex flex-wrap gap-1.5 mt-2">
                @foreach($event->documents as $doc)
                @php
                  $filename  = basename($doc);
                  $ext       = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                  $iconClass = match($ext) {
                    'pdf'        => 'fa-file-pdf text-red-400',
                    'doc','docx' => 'fa-file-word text-blue-400',
                    'xls','xlsx' => 'fa-file-excel text-emerald-400',
                    'ppt','pptx' => 'fa-file-powerpoint text-orange-400',
                    default      => 'fa-file text-slate-400',
                  };
                @endphp
                <a href="{{ route('events.document', ['filename' => $filename]) }}" target="_blank"
                  class="inline-flex items-center gap-1.5 text-xs bg-slate-50 hover:bg-slate-100 border border-slate-200 rounded-lg px-2 py-1 transition-all text-slate-500">
                  <i class="fas {{ $iconClass }} text-[10px]"></i>
                  <span class="max-w-[120px] truncate">{{ $filename }}</span>
                </a>
                @endforeach
              </div>
            @endif
          </div>
          <div class="flex items-center gap-1.5 shrink-0 ml-auto sm:ml-0">
            <button onclick="openViewModal({{ $event->id }},{{ Js::from($event->title) }},{{ Js::from($event->description ?? '') }},'{{ \Carbon\Carbon::parse($event->event_date)->format('l, F j, Y') }}','{{ \Carbon\Carbon::parse($event->event_time)->format('g:i A') }}',{{ Js::from($event->creator?->profile?->department ?? 'Unknown Department') }},{{ json_encode($event->documents ?? []) }},'{{ $event->end_date ? $event->end_date->format('M j, Y') : '' }}','{{ $event->end_time ? \Carbon\Carbon::parse($event->end_time)->format('g:i A') : '' }}')"
              class="w-8 h-8 rounded-lg bg-slate-100 hover:bg-slate-200 border border-slate-200 flex items-center justify-center text-slate-500 transition-all"
              title="View Event Details">
              <i class="fas fa-eye text-xs"></i>
            </button>
            @if($isAdmin)
            <button onclick="openDeleteModal({{ $event->id }},{{ Js::from($event->title) }})"
              class="w-8 h-8 rounded-lg bg-red-50 hover:bg-red-100 border border-red-200 flex items-center justify-center text-red-400 transition-all"
              title="Delete Event">
              <i class="fas fa-trash text-xs"></i>
            </button>
            @endif
          </div>
        </div>
        @endforeach
      </div>
    </div>
    @endforeach
  </div>
@endif