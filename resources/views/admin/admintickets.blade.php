<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>PRO 8 ITMS - Manage Tickets</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
  <link href="https://fonts.googleapis.com/css2?family=Roboto+Mono:wght@400;500&family=Nunito:wght@600;700;800&family=Open+Sans:wght@300;400;500&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="{{ asset('css/app.css') }}">
  <style>
    .modal-scroll::-webkit-scrollbar{width:4px}
    .modal-scroll::-webkit-scrollbar-thumb{background:#dbe5f0;border-radius:4px}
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

    {{-- Page Header --}}
    <div class="mb-8 animate-fade-up">
      <p class="text-xs font-mono text-blue-500 tracking-widest uppercase mb-1">IT Management</p>
      <h1 class="text-3xl sm:text-4xl font-display font-bold text-blue-900">Manage All Tickets</h1>
      <p class="text-slate-400 mt-1 text-sm">Review, assign, and resolve department IT support requests.</p>
    </div>

    {{-- Summary Cards --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4 mb-6 animate-fade-up">
      <div class="bg-white border border-blue-100 rounded-2xl p-4 shadow-sm">
        <p class="text-xs font-mono text-slate-400 mb-1">Total Tickets</p>
        <p class="text-2xl font-display font-bold text-blue-900">{{ $tickets->count() }}</p>
        <p class="text-xs text-slate-400 mt-0.5">All departments</p>
      </div>
      <div class="bg-white border border-blue-100 rounded-2xl p-4 shadow-sm">
        <p class="text-xs font-mono text-slate-400 mb-1">Pending Tickets</p>
        <p class="text-2xl font-display font-bold text-amber-500">{{ $pendingCount }}</p>
        <p class="text-xs text-slate-400 mt-0.5">Awaiting resolution</p>
      </div>
      <div class="bg-white border border-blue-100 rounded-2xl p-4 shadow-sm">
        <p class="text-xs font-mono text-slate-400 mb-1">Resolved Tickets</p>
        <p class="text-2xl font-display font-bold text-emerald-600">{{ $resolvedCount }}</p>
        <p class="text-xs text-slate-400 mt-0.5">Successfully closed</p>
      </div>
      <div class="bg-white border border-blue-100 rounded-2xl p-4 shadow-sm">
        <p class="text-xs font-mono text-slate-400 mb-1">Unassigned</p>
        <p class="text-2xl font-display font-bold text-red-500">{{ $unassignedCount }}</p>
        <p class="text-xs text-slate-400 mt-0.5">Needs IT personnel</p>
      </div>
    </div>

    {{-- Search & Filter --}}
    <div class="mb-4 sm:mb-6 bg-white border border-slate-200 rounded-2xl p-3 sm:p-4 flex flex-col sm:flex-row sm:items-center gap-3 animate-fade-up shadow-sm" style="animation-delay:0.05s">
      <div class="relative flex-1">
        <i class="fas fa-search absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
        <input type="text" id="adminTicketSearch" placeholder="Search by subject, ticket number, submitter or department…" oninput="filterAdminTickets()"
          class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-9 pr-4 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:border-blue-400 focus:ring-1 focus:ring-blue-400/30 transition-all" />
      </div>
      <select id="adminTicketFilter" onchange="filterAdminTickets()" class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-sm text-slate-600 focus:outline-none focus:border-blue-400 transition-all w-full sm:w-auto">
        <option value="all">All Status</option>
        <option value="1">Pending</option>
        <option value="2">Resolved</option>
        <option value="3">Archived</option>
      </select>
    </div>

    {{-- Ticket List --}}
    <div class="bg-white border border-blue-100 rounded-2xl p-4 sm:p-6 shadow-sm animate-fade-up">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between mb-5 gap-3">
        <div class="flex items-center gap-3">
          <div class="w-8 h-8 rounded-lg bg-blue-50 border border-blue-100 flex items-center justify-center">
            <i class="fas fa-ticket text-blue-600 text-sm"></i>
          </div>
          <h2 class="font-display font-bold text-blue-900">All Department Tickets</h2>
          <span class="text-xs font-mono text-slate-400 bg-slate-100 border border-slate-200 px-2.5 py-1 rounded-lg">
            {{ $tickets->count() }} total
          </span>
        </div>
        <span class="inline-flex items-center gap-1.5 text-xs text-emerald-600 font-mono bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-full">
          <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> LIVE
        </span>
      </div>

      <div id="adminTicketsList" class="space-y-4">
        @include('partials.admin-tickets-list', ['tickets' => $tickets, 'technicians' => $technicians])
      </div>

    </div>
  </main>

  {{-- View Ticket Modal with assign + status inside --}}
  <div id="viewModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/40 backdrop-blur-sm">
    <div class="bg-white border border-slate-200 rounded-2xl shadow-2xl w-[92%] max-w-2xl mx-4 max-h-[92vh] flex flex-col animate-slide-in overflow-hidden">
      <div class="shrink-0 border-b border-slate-100">
        <div class="h-1 w-full bg-blue-600 rounded-t-2xl"></div>
        <div class="px-6 pt-5 pb-4 flex items-start justify-between gap-3">
          <div class="flex-1 min-w-0">
            <div class="flex items-center gap-2 flex-wrap mb-2">
              <span id="viewTicketNumber" class="text-xs font-mono text-slate-400 bg-slate-100 px-2 py-0.5 rounded-md border border-slate-200"></span>
              <span id="viewTypeBadge" class="px-2 py-0.5 rounded-md text-xs font-semibold bg-blue-50 text-blue-600 border border-blue-200"></span>
              <span id="viewStatusBadge" class="px-2.5 py-0.5 rounded-md text-xs font-mono font-semibold ml-auto"></span>
            </div>
            <h2 id="viewSubject" class="text-base font-display font-bold text-blue-900 leading-snug"></h2>
          </div>
          <button onclick="toggleModal('viewModal')" class="w-8 h-8 rounded-lg bg-slate-100 hover:bg-slate-200 flex items-center justify-center text-slate-500 transition-all text-lg leading-none shrink-0">×</button>
        </div>
      </div>
      <div class="flex-1 overflow-y-auto modal-scroll">

        {{-- Submitter Info --}}
        <div class="px-6 py-4 flex flex-col sm:flex-row sm:items-center gap-3 bg-blue-50 border-b border-blue-100">
          <div class="flex items-center gap-3 flex-1 min-w-0">
            <div id="viewAvatar" class="w-10 h-10 rounded-xl bg-blue-600 flex items-center justify-center text-xs font-display font-bold text-white shrink-0"></div>
            <div class="flex-1 min-w-0">
              <p class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider">Submitted by</p>
              <p id="viewSubmitter" class="text-sm font-semibold text-blue-900 leading-tight"></p>
              <p class="text-xs text-blue-500 mt-0.5 flex items-center gap-1">
                <i class="fas fa-building text-[9px]"></i>
                <span>Department: </span>
                <span id="viewDepartment" class="font-semibold"></span>
              </p>
            </div>
          </div>
          <div class="text-left sm:text-right shrink-0">
            <p class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider">Date Submitted</p>
            <p id="viewDate" class="text-xs font-semibold text-slate-600"></p>
            <p id="viewTime" class="text-xs font-mono text-slate-400 mt-0.5"></p>
          </div>
        </div>

        <div class="px-6 py-5 space-y-4">

          {{-- Status & Assigned --}}
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="bg-slate-50 border border-slate-200 rounded-xl p-4">
              <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1.5">Current Status</p>
              <p id="viewStatusText" class="text-sm font-semibold"></p>
            </div>
            <div class="bg-slate-50 border border-slate-200 rounded-xl p-4">
              <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1.5">Assigned IT Personnel</p>
              <p id="viewAssignedText" class="text-sm text-slate-700"></p>
              <p id="viewAssignedAt" class="text-xs font-mono text-slate-400 mt-1"></p>
            </div>
          </div>

          <div id="viewResolvedSection" class="hidden bg-emerald-50 border border-emerald-200 rounded-xl p-4">
            <p class="text-xs font-semibold text-emerald-600 uppercase tracking-wider mb-1.5">Resolved At</p>
            <p id="viewResolvedAt" class="text-sm text-emerald-700 font-mono"></p>
          </div>

          {{-- Description --}}
          <div class="bg-slate-50 border border-slate-200 rounded-xl p-4">
            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1.5">Full Description</p>
            <p id="viewDescription" class="text-sm text-slate-600 whitespace-pre-wrap leading-relaxed"></p>
          </div>

          {{-- Attachments --}}
          <div id="viewAttachmentsSection" class="hidden bg-slate-50 border border-slate-200 rounded-xl p-4">
            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Attachments</p>
            <div id="viewAttachmentsList" class="flex flex-wrap gap-2"></div>
          </div>

          {{-- Assign IT Personnel --}}
          <div class="bg-blue-50 border border-blue-200 rounded-xl p-4">
            <p class="text-xs font-semibold text-blue-700 uppercase tracking-wider mb-3 flex items-center gap-1.5">
              <i class="fas fa-user-plus text-[10px]"></i> Assign IT Personnel
            </p>
            @if($errors->any() && old('_form') === 'assign_ticket')
            <div class="mb-3 bg-red-50 border border-red-200 rounded-xl px-4 py-3">
              <div class="flex items-center gap-2 mb-1">
                <i class="fas fa-circle-exclamation text-red-500 text-sm"></i>
                <p class="text-sm font-semibold text-red-700">Something went wrong:</p>
              </div>
              <ul class="space-y-0.5">
                @foreach($errors->all() as $error)
                  <li class="text-xs text-red-600 flex items-center gap-1.5"><i class="fas fa-xmark text-[10px]"></i> {{ $error }}</li>
                @endforeach
              </ul>
            </div>
            @endif
            <form method="POST" action="" id="assignForm" class="flex flex-col sm:flex-row gap-2">
              @csrf
              <input type="hidden" name="_form" value="assign_ticket">
              <input type="hidden" name="_target_id" id="assignTargetId" value="">
              <select name="assigned_id" id="technicianSelect" required
                class="flex-1 bg-white border border-blue-200 rounded-xl px-4 py-2.5 text-slate-700 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500/30 transition-all text-sm">
                <option value="">— Choose IT Personnel —</option>
                @foreach($technicians as $tech)
                  <option value="{{ $tech->id }}">{{ $tech->profile?->department ?? $tech->username }}</option>
                @endforeach
              </select>
              <button type="submit"
                class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 rounded-xl font-semibold text-sm text-white shadow transition-all shrink-0 w-full sm:w-auto">
                <i class="fas fa-user-check text-xs mr-1"></i> Assign
              </button>
            </form>
          </div>

          {{-- Update Status --}}
          <div class="bg-slate-50 border border-slate-200 rounded-xl p-4">
            <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-3 flex items-center gap-1.5">
              <i class="fas fa-circle-dot text-[10px] text-emerald-500"></i> Update Ticket Status
            </p>
            @if($errors->any() && old('_form') === 'update_status')
            <div class="mb-3 bg-red-50 border border-red-200 rounded-xl px-4 py-3">
              <div class="flex items-center gap-2 mb-1">
                <i class="fas fa-circle-exclamation text-red-500 text-sm"></i>
                <p class="text-sm font-semibold text-red-700">Something went wrong:</p>
              </div>
              <ul class="space-y-0.5">
                @foreach($errors->all() as $error)
                  <li class="text-xs text-red-600 flex items-center gap-1.5"><i class="fas fa-xmark text-[10px]"></i> {{ $error }}</li>
                @endforeach
              </ul>
            </div>
            @endif
            <form method="POST" action="" id="statusForm" class="flex flex-col sm:flex-row gap-2">
              @csrf
              <input type="hidden" name="_form" value="update_status">
              <input type="hidden" name="_target_id" id="statusTargetId" value="">
              <select name="status" id="statusSelect" required
                class="flex-1 bg-white border border-slate-200 rounded-xl px-4 py-2.5 text-slate-700 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500/30 transition-all text-sm">
                <option value="1">Pending</option>
                <option value="2">Resolved</option>
                <option value="3">Archived</option>
              </select>
              <button type="submit"
                class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 rounded-xl font-semibold text-sm text-white shadow transition-all shrink-0 w-full sm:w-auto">
                <i class="fas fa-circle-check text-xs mr-1"></i> Update Status
              </button>
            </form>
          </div>

        </div>
      </div>
      <div class="shrink-0 px-6 py-4 border-t border-slate-100 bg-slate-50">
        <button onclick="toggleModal('viewModal')"
          class="w-full bg-slate-200 hover:bg-slate-300 border border-slate-300 py-2.5 rounded-xl text-sm font-medium text-slate-600 transition-all">
          Close
        </button>
      </div>
    </div>
  </div>

  @include('partials.nav-logout-script')

  @php
    $reopenTicket = null;
    if ($errors->any() && in_array(old('_form'), ['assign_ticket', 'update_status']) && old('_target_id')) {
      $reopenTicket = $tickets->firstWhere('id', (int) old('_target_id'));
    }
  @endphp

  <script>
    function toggleModal(id) {
      const el = document.getElementById(id);
      el.classList.toggle('hidden');
      el.classList.toggle('flex');
    }

    function openViewModal(id, number, subject, type, description, status, date, time, attachments, submitter, dept, assignedId, assignedName, assignedAt, resolvedAt) {
      document.getElementById('viewTicketNumber').textContent = 'Ticket #' + number;
      document.getElementById('viewSubject').textContent      = subject;
      document.getElementById('viewTypeBadge').textContent    = 'Type: ' + type;
      document.getElementById('viewDescription').textContent  = description;
      document.getElementById('viewSubmitter').textContent    = submitter;
      document.getElementById('viewDepartment').textContent   = dept;
      document.getElementById('viewDate').textContent         = date;
      document.getElementById('viewTime').textContent         = time;

      const initials = submitter.split(' ').map(n => n[0]).join('').toUpperCase().slice(0, 2);
      document.getElementById('viewAvatar').textContent = initials;

      const statusMap = {
        1: { label:'Pending',  badgeCls:'bg-amber-50 text-amber-600 border border-amber-200',      textCls:'text-amber-600' },
        2: { label:'Resolved', badgeCls:'bg-emerald-50 text-emerald-600 border border-emerald-200', textCls:'text-emerald-600' },
        3: { label:'Archived', badgeCls:'bg-slate-100 text-slate-500 border border-slate-200',      textCls:'text-slate-500' },
      };
      const s = statusMap[status] ?? statusMap[1];
      const statusBadge = document.getElementById('viewStatusBadge');
      statusBadge.textContent = s.label;
      statusBadge.className   = 'px-2.5 py-0.5 rounded-md text-xs font-mono font-semibold ml-auto ' + s.badgeCls;
      const statusText = document.getElementById('viewStatusText');
      statusText.textContent = s.label;
      statusText.className   = 'text-sm font-semibold ' + s.textCls;

      document.getElementById('viewAssignedText').textContent = assignedName || 'Not yet assigned';
      document.getElementById('viewAssignedAt').textContent   = assignedAt ? 'Assigned on ' + assignedAt : '';

      const resolvedSection = document.getElementById('viewResolvedSection');
      if (resolvedAt) {
        resolvedSection.classList.remove('hidden');
        document.getElementById('viewResolvedAt').textContent = resolvedAt;
      } else { resolvedSection.classList.add('hidden'); }

      document.getElementById('assignForm').action     = '{{ url("/tickets") }}/' + id + '/assign';
      document.getElementById('statusForm').action      = '{{ url("/tickets") }}/' + id + '/status';
      document.getElementById('assignTargetId').value   = id;
      document.getElementById('statusTargetId').value   = id;
      document.getElementById('technicianSelect').value = assignedId || '';
      document.getElementById('statusSelect').value     = status;

      const section = document.getElementById('viewAttachmentsSection');
      const list    = document.getElementById('viewAttachmentsList');
      list.innerHTML = '';
      if (attachments && attachments.length > 0) {
        section.classList.remove('hidden');
        attachments.forEach(path => {
          const filename = path.split('/').pop();
          const ext      = filename.split('.').pop().toLowerCase();
          const iconMap  = {
            jpg: 'fa-image text-blue-500', jpeg: 'fa-image text-blue-500', png: 'fa-image text-blue-500',
            pdf: 'fa-file-pdf text-red-500',
            doc: 'fa-file-word text-blue-700', docx: 'fa-file-word text-blue-700',
            xls: 'fa-file-excel text-green-600', xlsx: 'fa-file-excel text-green-600',
            ppt: 'fa-file-powerpoint text-orange-500', pptx: 'fa-file-powerpoint text-orange-500',
          };
          const icon = iconMap[ext] || 'fa-file text-slate-400';
          const url  = '{{ url("/tickets/attachments") }}/' + filename;
          list.innerHTML += `<a href="${url}" target="_blank" class="inline-flex items-center gap-1.5 text-xs bg-white hover:bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 transition-all text-slate-600"><i class="fas ${icon} text-[10px]"></i><span class="max-w-[140px] truncate">${filename}</span></a>`;
        });
      } else { section.classList.add('hidden'); }

      toggleModal('viewModal');
    }

    document.addEventListener('DOMContentLoaded', function() {
      @if($reopenTicket)
      @php
        $rt      = $reopenTicket;
        $rtDept  = $rt->user?->profile?->department ?? 'Unknown Department';
        $rtAsgn  = $rt->assignedTo?->profile?->department ?? '';
      @endphp
      openViewModal(
        {{ $rt->id }},
        '{{ $rt->ticket_number }}',
        {{ Js::from($rt->subject) }},
        {{ Js::from($rt->ticketType?->name ?? 'N/A') }},
        {{ Js::from($rt->description) }},
        {{ $rt->status }},
        '{{ $rt->created_at ? \Carbon\Carbon::parse($rt->created_at)->format('M j, Y') : '' }}',
        '{{ $rt->created_at ? \Carbon\Carbon::parse($rt->created_at)->format('g:i A') : '' }}',
        {{ json_encode($rt->image_filename ?? []) }},
        {{ Js::from($rtDept) }},
        {{ Js::from($rtDept) }},
        '{{ $rt->assigned_id ?? '' }}',
        {{ Js::from($rtAsgn) }},
        '{{ $rt->assigned_at ? \Carbon\Carbon::parse($rt->assigned_at)->format('M j, Y · g:i A') : '' }}',
        '{{ $rt->resolved_at ? \Carbon\Carbon::parse($rt->resolved_at)->format('M j, Y · g:i A') : '' }}'
      );
      @if(old('_form') === 'update_status')
      document.getElementById('statusSelect').value = '{{ old("status") }}';
      @elseif(old('_form') === 'assign_ticket')
      document.getElementById('technicianSelect').value = '{{ old("assigned_id") }}';
      @endif
      @endif
    });

    ['viewModal','logoutModal'].forEach(id => {
      document.getElementById(id)?.addEventListener('click', e => {
        if (e.target === document.getElementById(id)) toggleModal(id);
      });
    });

    // Long polling
    @php $initialHash = md5($tickets->toJson()); @endphp
    let lastAdminTicketHash = '{{ $initialHash }}';
    async function pollAdminTickets() {
      try {
        const res  = await fetch('{{ route("tickets.poll") }}');
        const data = await res.json();
        if (data.hash !== lastAdminTicketHash) {
          lastAdminTicketHash = data.hash;
          const r = await fetch('{{ route("tickets.poll") }}?render=1');
          const d = await r.json();
          if (d.html) {
            document.getElementById('adminTicketsList').innerHTML = d.html;
            filterAdminTickets();
          }
        }
      } catch(e) { console.error(e); }
      setTimeout(pollAdminTickets, 8000);
    }
    pollAdminTickets();

    // ========== CLIENT-SIDE SEARCH + FILTER ==========
    function filterAdminTickets() {
      const q      = (document.getElementById('adminTicketSearch')?.value || '').toLowerCase().trim();
      const filter = (document.getElementById('adminTicketFilter')?.value || 'all');
      const rows   = document.querySelectorAll('.admin-ticket-item');
      rows.forEach(row => {
        const text   = (row.dataset.text   || '').toLowerCase();
        const status = (row.dataset.status || '');

        const matchSearch = !q || text.includes(q);
        const matchFilter = filter === 'all' || status === filter;

        row.style.display = matchSearch && matchFilter ? '' : 'none';
      });
    }
  </script>
</body>
</html>