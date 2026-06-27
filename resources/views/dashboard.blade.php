<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>PRO 8 ITMS - Dashboard</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
  <link href="https://fonts.googleapis.com/css2?family=Roboto+Mono:wght@400;500&family=Nunito:wght@600;700;800&family=Open+Sans:wght@300;400;500&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="{{ asset('css/app.css') }}">
  <style>
    .modal-scroll::-webkit-scrollbar{width:4px}
    .modal-scroll::-webkit-scrollbar-thumb{background:#dbe5f0;border-radius:4px}
    .input-error{border-color:#f87171!important}
  </style>
</head>
<body class="bg-surface text-slate-800 min-h-screen font-body antialiased">

  @include('partials.nav')

  <main class="pt-24 pb-16 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto">

    @if(session('success'))
    <div class="mb-6 bg-emerald-50 border border-emerald-200 rounded-xl px-4 py-3 flex items-center gap-3 animate-fade-up">
      <i class="fas fa-circle-check text-emerald-500"></i>
      <p class="text-sm text-emerald-700">{{ session('success') }}</p>
    </div>
    @endif

    <!-- Page Header -->
    <div class="mb-10 animate-fade-up">
      <p class="text-xs font-mono text-blue-500 tracking-widest uppercase mb-1">Dashboard</p>
      <h1 class="text-3xl sm:text-4xl font-display font-bold text-blue-900">
        Welcome, <span class="text-blue-600">{{ $user->profile->fullname ?? $user->username }}</span>
      </h1>
      <p class="text-slate-400 mt-1 text-sm font-mono">{{ now()->format('l, F j, Y') }}</p>
    </div>

    <!-- Upcoming Events + Happening Now -->
    <div class="mb-5 bg-white border border-blue-100 rounded-2xl p-6 shadow-sm animate-fade-up">
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div class="flex items-center gap-3">
          <div class="w-8 h-8 rounded-lg bg-blue-600 flex items-center justify-center">
            <i class="fas fa-calendar-days text-white text-sm"></i>
          </div>
          <div>
            <h2 class="text-base font-display font-bold text-blue-900">Upcoming Events</h2>
            <p class="text-xs text-slate-400 mt-0.5">Announcements and scheduled activities</p>
          </div>
          <span id="liveIndicator" class="inline-flex items-center gap-1.5 text-xs text-emerald-600 font-mono bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-full">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> LIVE
          </span>
        </div>
      </div>
      <div id="eventsList">
        @include('partials.events-list', ['events' => $events, 'isAdmin' => false])
      </div>
    </div>

    <!-- Past Events -->
    <div class="mb-8 bg-white border border-slate-200 rounded-2xl p-6 shadow-sm animate-fade-up">
      <div class="flex items-center gap-3 mb-5">
        <div class="w-8 h-8 rounded-lg bg-slate-200 flex items-center justify-center">
          <i class="fas fa-calendar-check text-slate-500 text-sm"></i>
        </div>
        <div>
          <h2 class="text-base font-display font-bold text-slate-600">Past Events</h2>
          <p class="text-xs text-slate-400 mt-0.5">Completed events</p>
        </div>
        <span class="text-xs font-mono text-slate-400 bg-slate-100 border border-slate-200 px-2.5 py-1 rounded-lg">
          {{ $pastEvents->count() }} event(s)
        </span>
      </div>
      <div id="pastEventsList">
        @include('partials.past-events-list', ['pastEvents' => $pastEvents, 'isAdmin' => false])
      </div>
    </div>

    <!-- Stats Grid -->
    @if($showStats || $showTasks || $showTickets)
    @php $colCount = ($showStats?1:0) + ($showTasks?1:0) + ($showTickets?1:0); @endphp
    <div class="grid grid-cols-1 {{ $colCount === 3 ? 'md:grid-cols-3' : ($colCount === 2 ? 'md:grid-cols-2' : 'md:grid-cols-1') }} gap-5">

      @if($showStats)
      <div class="bg-white border border-blue-100 rounded-2xl p-6 shadow-sm animate-fade-up" style="animation-delay:0.1s">
        <div class="flex items-center gap-2 mb-5">
          <div class="w-8 h-8 rounded-lg bg-blue-50 border border-blue-100 flex items-center justify-center">
            <i class="fas fa-chart-bar text-blue-600 text-sm"></i>
          </div>
          <h3 class="font-display font-bold text-blue-900">Quick Stats</h3>
        </div>
        <div class="space-y-1">
          @if($showTasks)
          <div class="flex items-center justify-between py-2.5 border-b border-slate-100">
            <span class="text-slate-500 text-sm">Pending Tasks</span>
            <span class="font-mono font-semibold text-slate-700 bg-slate-100 px-2.5 py-0.5 rounded-lg text-sm">{{ $stats['pending_tasks'] ?? 0 }}</span>
          </div>
          <div class="flex items-center justify-between py-2.5 border-b border-slate-100">
            <span class="text-slate-500 text-sm">In Progress</span>
            <span class="font-mono font-semibold text-blue-600 bg-blue-50 px-2.5 py-0.5 rounded-lg text-sm">{{ $stats['inprogress_tasks'] ?? 0 }}</span>
          </div>
          @endif
          @if($showTickets)
          <div class="flex items-center justify-between py-2.5 border-b border-slate-100">
            <span class="text-slate-500 text-sm">Open Tickets</span>
            <span class="font-mono font-semibold text-amber-600 bg-amber-50 px-2.5 py-0.5 rounded-lg text-sm">{{ $stats['open_tickets'] ?? 0 }}</span>
          </div>
          <div class="flex items-center justify-between py-2.5">
            <span class="text-slate-500 text-sm">Total Submitted</span>
            <span class="font-mono font-semibold text-slate-600 bg-slate-100 px-2.5 py-0.5 rounded-lg text-sm">{{ $stats['total_tickets'] ?? 0 }}</span>
          </div>
          @endif
        </div>
      </div>
      @endif

      @if($showTasks)
      <div class="bg-white border border-blue-100 rounded-2xl p-6 shadow-sm animate-fade-up" style="animation-delay:0.15s">
        <div class="flex items-center gap-2 mb-5">
          <div class="w-8 h-8 rounded-lg bg-purple-50 border border-purple-100 flex items-center justify-center">
            <i class="fas fa-list-check text-purple-600 text-sm"></i>
          </div>
          <h3 class="font-display font-bold text-blue-900">Recent Tasks</h3>
        </div>
        <ul class="space-y-2">
          @forelse($recentTasks as $task)
          <li class="flex items-start gap-3 py-2 border-b border-slate-100 last:border-0">
            <div class="w-1.5 h-1.5 rounded-full mt-1.5 shrink-0 {{ $task->status === 1 ? 'bg-amber-400' : 'bg-blue-500' }}"></div>
            <div class="flex-1 min-w-0">
              <span class="text-[9px] font-mono text-slate-400 bg-slate-100 px-1 py-0.5 rounded border border-slate-200">TASK</span>
              <p class="text-sm text-slate-700 leading-snug line-clamp-1 mt-0.5">{{ $task->description }}</p>
              <p class="text-xs text-slate-400 mt-0.5 font-mono">{{ $task->created_at?->diffForHumans() }}</p>
            </div>
          </li>
          @empty @endforelse
          @forelse($recentAssignedTickets as $ticket)
          <li class="flex items-start gap-3 py-2 border-b border-slate-100 last:border-0">
            <div class="w-1.5 h-1.5 rounded-full mt-1.5 shrink-0 bg-blue-500"></div>
            <div class="flex-1 min-w-0">
              <span class="text-[9px] font-mono text-blue-600 bg-blue-50 px-1 py-0.5 rounded border border-blue-200">TICKET</span>
              <p class="text-sm text-slate-700 leading-snug line-clamp-1 mt-0.5">{{ $ticket->subject }}</p>
              <p class="text-xs text-slate-400 mt-0.5 font-mono">{{ $ticket->assigned_at ? \Carbon\Carbon::parse($ticket->assigned_at)->diffForHumans() : '' }}</p>
            </div>
          </li>
          @empty @endforelse
          @if($recentTasks->isEmpty() && $recentAssignedTickets->isEmpty())
          <li class="text-slate-400 text-sm py-4 text-center">No tasks assigned yet.</li>
          @endif
        </ul>
        <a href="{{ route('tasks.index') }}" class="mt-4 flex items-center justify-center gap-1.5 text-xs font-mono text-blue-500 hover:text-blue-700 transition-colors">
          View all tasks <i class="fas fa-arrow-right text-[10px]"></i>
        </a>
      </div>
      @endif

      @if($showTickets)
      <div class="bg-white border border-blue-100 rounded-2xl p-6 shadow-sm animate-fade-up" style="animation-delay:0.2s">
        <div class="flex items-center gap-2 mb-5">
          <div class="w-8 h-8 rounded-lg bg-emerald-50 border border-emerald-100 flex items-center justify-center">
            <i class="fas fa-ticket text-emerald-600 text-sm"></i>
          </div>
          <h3 class="font-display font-bold text-blue-900">Recent Submitted Tickets</h3>
        </div>
        <div class="space-y-1">
          @forelse($recentSubmittedTickets as $ticket)
          <div class="flex items-center justify-between py-2 border-b border-slate-100 last:border-0">
            <div class="flex-1 min-w-0">
              <p class="text-sm text-slate-700 truncate">{{ $ticket->subject }}</p>
              <p class="text-xs font-mono text-slate-400 mt-0.5">#{{ $ticket->ticket_number }} · {{ $ticket->created_at?->diffForHumans() }}</p>
            </div>
            <span class="ml-2 text-xs px-2 py-0.5 rounded-lg font-mono shrink-0
              {{ $ticket->status === 1 ? 'bg-amber-50 text-amber-600 border border-amber-200' : ($ticket->status === 2 ? 'bg-emerald-50 text-emerald-600 border border-emerald-200' : 'bg-slate-100 text-slate-500 border border-slate-200') }}">
              {{ $ticket->status === 1 ? 'Pending' : ($ticket->status === 2 ? 'Resolved' : 'Archived') }}
            </span>
          </div>
          @empty
          <div class="text-slate-400 text-sm py-4 text-center">No tickets submitted yet.</div>
          @endforelse
        </div>
        <a href="{{ route('tickets.index') }}" class="mt-4 flex items-center justify-center gap-1.5 text-xs font-mono text-blue-500 hover:text-blue-700 transition-colors">
          View all tickets <i class="fas fa-arrow-right text-[10px]"></i>
        </a>
      </div>
      @endif

    </div>
    @endif
  </main>

  {{-- ==================== MODALS ==================== --}}

  <!-- View Event Modal (all roles) -->
  <div id="viewModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/40 backdrop-blur-sm">
    <div class="bg-white border border-slate-200 rounded-2xl shadow-2xl max-w-lg w-full mx-4 p-6 max-h-[90vh] overflow-y-auto modal-scroll animate-slide-in">
      <div class="flex items-center justify-between mb-6">
        <h3 class="text-lg font-display font-bold text-blue-900">Event Details</h3>
        <button onclick="toggleModal('viewModal')" class="w-8 h-8 rounded-lg bg-slate-100 hover:bg-slate-200 flex items-center justify-center text-slate-500 transition-all text-lg leading-none">×</button>
      </div>
      <div class="space-y-4">
        <div class="bg-slate-50 rounded-xl p-4 border border-slate-200">
          <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1.5">Title</p>
          <p id="viewTitle" class="text-base font-semibold text-slate-800"></p>
        </div>
        <div class="bg-slate-50 rounded-xl p-4 border border-slate-200">
          <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1.5">Description</p>
          <p id="viewDesc" class="text-sm text-slate-600 whitespace-pre-wrap leading-relaxed"></p>
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div class="bg-slate-50 rounded-xl p-4 border border-slate-200">
            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1.5">Start Date</p>
            <p id="viewDate" class="text-sm text-slate-700 font-medium"></p>
          </div>
          <div class="bg-slate-50 rounded-xl p-4 border border-slate-200">
            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1.5">Start Time</p>
            <p id="viewTime" class="text-sm text-slate-700 font-mono font-medium"></p>
          </div>
        </div>
        <div id="viewEndSection" class="hidden grid grid-cols-2 gap-3">
          <div class="bg-slate-50 rounded-xl p-4 border border-slate-200">
            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1.5">End Date</p>
            <p id="viewEndDate" class="text-sm text-slate-700 font-medium"></p>
          </div>
          <div class="bg-slate-50 rounded-xl p-4 border border-slate-200">
            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1.5">End Time</p>
            <p id="viewEndTime" class="text-sm text-slate-700 font-mono font-medium"></p>
          </div>
        </div>
        <div class="bg-slate-50 rounded-xl p-4 border border-slate-200">
          <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1.5">Added by</p>
          <p id="viewCreator" class="text-sm text-slate-700"></p>
        </div>
        <div id="viewDocsSection" class="hidden bg-slate-50 rounded-xl p-4 border border-slate-200">
          <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Documents</p>
          <div id="viewDocsList" class="flex flex-wrap gap-1.5"></div>
        </div>
      </div>
      <div class="mt-5">
        <button onclick="toggleModal('viewModal')" class="w-full bg-slate-100 hover:bg-slate-200 border border-slate-200 py-2.5 rounded-xl text-sm text-slate-600 transition-all">Close</button>
      </div>
    </div>
  </div>

  @include('partials.nav-logout-script')

  <script>
    function toggleModal(id) {
      const el = document.getElementById(id);
      el.classList.toggle('hidden');
      el.classList.toggle('flex');
    }

    function getDocIcon(ext) {
      const map = { pdf:'fa-file-pdf text-red-500', doc:'fa-file-word text-blue-500', docx:'fa-file-word text-blue-500', xls:'fa-file-excel text-emerald-500', xlsx:'fa-file-excel text-emerald-500', ppt:'fa-file-powerpoint text-orange-500', pptx:'fa-file-powerpoint text-orange-500' };
      return map[ext] || 'fa-file text-slate-400';
    }

    // ========== VIEW EVENT ==========
    function openViewModal(id, title, desc, date, time, creator, docs, endDate, endTime) {
      document.getElementById('viewTitle').textContent   = title;
      document.getElementById('viewDesc').textContent    = desc || 'No description provided.';
      document.getElementById('viewDate').textContent    = date;
      document.getElementById('viewTime').textContent    = time;
      const creatorEl = document.getElementById('viewCreator');
      if (creatorEl) creatorEl.textContent = creator;

      const endSection = document.getElementById('viewEndSection');
      if (endDate || endTime) {
        document.getElementById('viewEndDate').textContent = endDate || '—';
        document.getElementById('viewEndTime').textContent = endTime || '—';
        endSection.classList.remove('hidden');
        endSection.classList.add('grid');
      } else {
        endSection.classList.add('hidden');
        endSection.classList.remove('grid');
      }

      const docsSection = document.getElementById('viewDocsSection');
      const docsList    = document.getElementById('viewDocsList');
      docsList.innerHTML = '';
      if (docs && docs.length > 0) {
        docsSection.classList.remove('hidden');
        docs.forEach(path => {
          const fn  = path.split('/').pop();
          const ext = fn.split('.').pop().toLowerCase();
          docsList.innerHTML += `<a href="{{ url('/events/documents') }}/${fn}" target="_blank" class="inline-flex items-center gap-1.5 text-xs bg-white hover:bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 transition-all text-slate-600"><i class="fas ${getDocIcon(ext)} text-[10px]"></i><span class="max-w-[120px] truncate">${fn}</span></a>`;
        });
      } else { docsSection.classList.add('hidden'); }
      toggleModal('viewModal');
    }

    // Close modals on backdrop click
    ['viewModal','logoutModal'].forEach(id => {
      document.getElementById(id)?.addEventListener('click', e => {
        if (e.target === document.getElementById(id)) toggleModal(id);
      });
    });

    // ========== LONG POLLING (Upcoming + Past Events) ==========
    let lastHash = '{{ md5($events->toJson() . $pastEvents->toJson()) }}';
    async function pollEvents() {
      try {
        const res  = await fetch('{{ route("dashboard.pollEvents") }}', { headers:{'Accept':'application/json'} });
        const data = await res.json();
        if (data.hash !== lastHash) {
          lastHash = data.hash;
          document.getElementById('eventsList').innerHTML     = data.html;
          document.getElementById('pastEventsList').innerHTML = data.pastHtml;
        }
      } catch(e) { console.error(e); }
      setTimeout(pollEvents, 8000);
    }
    pollEvents();
  </script>
</body>
</html>