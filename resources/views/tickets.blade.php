<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>PRO 8 ITMS - My Tickets</title>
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

  <main class="pt-24 pb-16 px-4 sm:px-6 lg:px-8 max-w-4xl mx-auto">

    @if(session('success'))
    <div class="mb-6 bg-emerald-50 border border-emerald-200 rounded-xl px-4 py-3 flex items-center gap-3 animate-fade-up">
      <i class="fas fa-circle-check text-emerald-500"></i>
      <p class="text-sm text-emerald-700">{{ session('success') }}</p>
    </div>
    @endif
    @if(session('error'))
    <div class="mb-6 bg-red-50 border border-red-200 rounded-xl px-4 py-3 flex items-center gap-3 animate-fade-up">
      <i class="fas fa-circle-exclamation text-red-500"></i>
      <p class="text-sm text-red-700">{{ session('error') }}</p>
    </div>
    @endif

    <!-- Page Header -->
    <div class="mb-10 animate-fade-up">
      <p class="text-xs font-mono text-blue-500 tracking-widest uppercase mb-1">Support</p>
      <h1 class="text-3xl sm:text-4xl font-display font-bold text-blue-900">My Tickets</h1>
      <p class="text-slate-400 mt-1 text-sm">Manage your department's submitted IT support requests.</p>
    </div>

    {{-- Search & Filter --}}
    <div class="mb-4 sm:mb-6 bg-white border border-slate-200 rounded-2xl p-3 sm:p-4 flex flex-col sm:flex-row sm:items-center gap-3 animate-fade-up shadow-sm" style="animation-delay:0.05s">
      <div class="relative flex-1">
        <i class="fas fa-search absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
        <input type="text" id="ticketSearch" placeholder="Search by subject or ticket #..." oninput="filterTickets()"
          class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-9 pr-4 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:border-blue-400 focus:ring-1 focus:ring-blue-400/30 transition-all" />
      </div>
      <select id="ticketFilter" onchange="filterTickets()" class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-sm text-slate-600 focus:outline-none focus:border-blue-400 transition-all w-full sm:w-auto">
        <option value="all">All Tickets</option>
        <option value="1">Pending</option>
        <option value="2">Resolved</option>
        <option value="3">Archived</option>
      </select>
    </div>

    <!-- Ticket List -->
    <div class="bg-white border border-blue-100 rounded-2xl p-4 sm:p-6 shadow-sm animate-fade-up">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between mb-6 gap-3">
        <div class="flex items-center gap-3">
          <span class="text-xs font-mono text-slate-400 bg-slate-100 border border-slate-200 px-2.5 py-1 rounded-lg">
            {{ $tickets->total() }} total submitted
          </span>
          <span class="inline-flex items-center gap-1.5 text-xs text-emerald-600 font-mono bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-full">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> LIVE
          </span>
        </div>
        <button onclick="toggleModal('newTicketModal')"
          class="flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 rounded-xl font-semibold text-sm text-white shadow transition-all w-full sm:w-auto justify-center">
          <i class="fas fa-plus text-xs"></i> Submit New Ticket
        </button>
      </div>

      <div id="ticketsList" class="space-y-3">
        @forelse($tickets as $ticket)
        @php
          $attachments = $ticket->image_filename ?? [];
          $isPending   = $ticket->status === 1;
          $dept        = $user->profile?->department ?? 'IT Department';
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
      </div>

      @if($tickets->hasPages())
      <div class="flex justify-center items-center gap-2 mt-8 flex-wrap">
        @if($tickets->onFirstPage())
          <span class="px-3 sm:px-4 py-2 bg-slate-100 border border-slate-200 rounded-xl text-sm font-medium text-slate-400 opacity-50 cursor-not-allowed">
            <i class="fas fa-chevron-left text-xs mr-1"></i> Prev
          </span>
        @else
          <a href="{{ $tickets->previousPageUrl() }}" class="px-3 sm:px-4 py-2 bg-white border border-slate-200 rounded-xl text-sm font-medium text-slate-500 hover:text-blue-600 hover:border-blue-300 transition-all">
            <i class="fas fa-chevron-left text-xs mr-1"></i> Prev
          </a>
        @endif
        @foreach($tickets->getUrlRange(1, $tickets->lastPage()) as $page => $url)
          @if($page == $tickets->currentPage())
            <span class="w-9 h-9 flex items-center justify-center rounded-xl text-sm font-mono font-semibold bg-blue-600 text-white shadow">{{ $page }}</span>
          @else
            <a href="{{ $url }}" class="w-9 h-9 flex items-center justify-center rounded-xl text-sm font-mono font-medium bg-white border border-slate-200 text-slate-500 hover:text-blue-600 hover:border-blue-300 transition-all">{{ $page }}</a>
          @endif
        @endforeach
        @if($tickets->hasMorePages())
          <a href="{{ $tickets->nextPageUrl() }}" class="px-3 sm:px-4 py-2 bg-white border border-slate-200 rounded-xl text-sm font-medium text-slate-500 hover:text-blue-600 hover:border-blue-300 transition-all">
            Next <i class="fas fa-chevron-right text-xs ml-1"></i>
          </a>
        @else
          <span class="px-3 sm:px-4 py-2 bg-slate-100 border border-slate-200 rounded-xl text-sm font-medium text-slate-400 opacity-50 cursor-not-allowed">
            Next <i class="fas fa-chevron-right text-xs ml-1"></i>
          </span>
        @endif
      </div>
      @endif
    </div>
  </main>

  <!-- New Ticket Modal -->
  <div id="newTicketModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/40 backdrop-blur-sm">
    <div class="bg-white border border-slate-200 rounded-2xl shadow-2xl w-[92%] max-w-lg mx-4 max-h-[92vh] flex flex-col animate-slide-in overflow-hidden">
      <div class="shrink-0 border-b border-slate-100">
        <div class="h-1 w-full bg-blue-600 rounded-t-2xl"></div>
        <div class="px-6 pt-5 pb-4 flex items-center justify-between">
          <div>
            <h2 class="text-base font-display font-bold text-blue-900">Submit a New Ticket</h2>
            <p class="text-xs text-slate-400 mt-0.5">Department: <strong>{{ $user->profile?->department ?? 'N/A' }}</strong></p>
          </div>
          <button onclick="toggleModal('newTicketModal')" class="w-8 h-8 rounded-lg bg-slate-100 hover:bg-slate-200 flex items-center justify-center text-slate-500 transition-all text-lg leading-none">×</button>
        </div>
      </div>
      <div class="flex-1 overflow-y-auto modal-scroll">
        <form method="POST" action="{{ route('tickets.store') }}" enctype="multipart/form-data" class="px-6 py-5 space-y-4">
          @csrf
          <input type="hidden" name="_form" value="new_ticket">
          @if($errors->any() && old('_form') === 'new_ticket')
          <div class="bg-red-50 border border-red-200 rounded-xl px-4 py-3">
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
          <div>
            <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Ticket Subject <span class="text-red-500">*</span></label>
            <input type="text" name="subject" required maxlength="255" value="{{ old('subject') }}"
              class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-slate-800 placeholder-slate-400 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500/30 transition-all text-sm"
              placeholder="Brief summary of the issue">
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Ticket Type <span class="text-red-500">*</span></label>
            <select name="ticket_type_id" required
              class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-slate-700 focus:outline-none focus:border-blue-500 transition-all text-sm">
              <option value="">— Select a ticket type —</option>
              @foreach($ticketTypes as $type)
                <option value="{{ $type->id }}" {{ old('ticket_type_id') == $type->id ? 'selected' : '' }}>{{ $type->name }}</option>
              @endforeach
            </select>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Description <span class="text-red-500">*</span></label>
            <textarea name="description" required maxlength="5000" rows="4"
              class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-slate-800 placeholder-slate-400 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500/30 transition-all text-sm resize-none"
              placeholder="Describe the issue in detail…">{{ old('description') }}</textarea>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Attachments <span class="text-slate-400 normal-case font-normal">(optional, max 5 files)</span></label>
            <input type="file" name="attachments[]" multiple accept=".jpg,.jpeg,.png,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx"
              class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-slate-500 text-sm file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-600 hover:file:bg-blue-100 transition-all cursor-pointer">
            <p class="text-[10px] text-slate-400 font-mono mt-1">Accepted formats: JPG, PNG, PDF, DOC, XLS, PPT · Max 10MB each</p>
          </div>
          <button type="submit"
            class="w-full flex items-center justify-center gap-2 bg-blue-600 hover:bg-blue-700 py-2.5 rounded-xl font-semibold text-sm text-white shadow transition-all">
            <i class="fas fa-paper-plane text-xs"></i> Submit Ticket
          </button>
        </form>
      </div>
    </div>
  </div>

  <!-- View Ticket Modal -->
  <div id="viewModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/40 backdrop-blur-sm">
    <div class="bg-white border border-slate-200 rounded-2xl shadow-2xl w-[92%] max-w-lg mx-4 max-h-[92vh] flex flex-col animate-slide-in overflow-hidden">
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
      <div class="flex-1 overflow-y-auto modal-scroll px-6 py-5 space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div class="bg-slate-50 border border-slate-200 rounded-xl p-4">
            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1.5">Date Submitted</p>
            <p id="viewDate" class="text-sm text-slate-700 font-medium"></p>
            <p id="viewTime" class="text-xs font-mono text-slate-400 mt-0.5"></p>
          </div>
          <div class="bg-slate-50 border border-slate-200 rounded-xl p-4">
            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1.5">Department</p>
            <p id="viewDepartment" class="text-sm text-slate-700 font-medium"></p>
          </div>
        </div>
        <div class="bg-slate-50 border border-slate-200 rounded-xl p-4">
          <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1.5">Assigned IT Personnel</p>
          <p id="viewAssignedText" class="text-sm text-slate-700"></p>
          <p id="viewAssignedAt" class="text-xs font-mono text-slate-400 mt-1"></p>
        </div>
        <div id="viewResolvedSection" class="hidden bg-emerald-50 border border-emerald-200 rounded-xl p-4">
          <p class="text-xs font-semibold text-emerald-600 uppercase tracking-wider mb-1.5">Resolved At</p>
          <p id="viewResolvedAt" class="text-sm text-emerald-700 font-mono"></p>
        </div>
        <div class="bg-slate-50 border border-slate-200 rounded-xl p-4">
          <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1.5">Description</p>
          <p id="viewDescription" class="text-sm text-slate-600 whitespace-pre-wrap leading-relaxed"></p>
        </div>
        <div id="viewAttachmentsSection" class="hidden bg-slate-50 border border-slate-200 rounded-xl p-4">
          <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Attachments</p>
          <div id="viewAttachmentsList" class="flex flex-wrap gap-2"></div>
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

  <!-- Edit Ticket Modal -->
  <div id="editModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/40 backdrop-blur-sm">
    <div class="bg-white border border-slate-200 rounded-2xl shadow-2xl w-[92%] max-w-lg mx-4 max-h-[92vh] flex flex-col animate-slide-in overflow-hidden">
      <div class="shrink-0 border-b border-slate-100">
        <div class="h-1 w-full bg-amber-400 rounded-t-2xl"></div>
        <div class="px-6 pt-5 pb-4 flex items-center justify-between">
          <div>
            <h2 class="text-base font-display font-bold text-blue-900">Edit Ticket</h2>
            <p class="text-xs text-slate-400 mt-0.5">Update your pending ticket details.</p>
          </div>
          <button onclick="toggleModal('editModal')" class="w-8 h-8 rounded-lg bg-slate-100 hover:bg-slate-200 flex items-center justify-center text-slate-500 transition-all text-lg leading-none">×</button>
        </div>
      </div>
      <div class="flex-1 overflow-y-auto modal-scroll">
        <form method="POST" action="" id="editForm" enctype="multipart/form-data" class="px-6 py-5 space-y-4">
          @csrf @method('PUT')
          <input type="hidden" name="_form" value="edit_ticket">
          <input type="hidden" name="_target_id" id="editTicketTargetId" value="">
          @if($errors->any() && old('_form') === 'edit_ticket')
          <div class="bg-red-50 border border-red-200 rounded-xl px-4 py-3">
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
          <div>
            <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Ticket Subject <span class="text-red-500">*</span></label>
            <input type="text" name="subject" id="editSubject" required maxlength="255"
              class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-slate-800 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500/30 transition-all text-sm">
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Ticket Type <span class="text-red-500">*</span></label>
            <select name="ticket_type_id" id="editType" required
              class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-slate-700 focus:outline-none focus:border-blue-500 transition-all text-sm">
              <option value="">— Select a ticket type —</option>
              @foreach($ticketTypes as $type)
                <option value="{{ $type->id }}">{{ $type->name }}</option>
              @endforeach
            </select>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Description <span class="text-red-500">*</span></label>
            <textarea name="description" id="editDescription" required maxlength="5000" rows="4"
              class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-slate-800 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500/30 transition-all text-sm resize-none"></textarea>
          </div>
          <div id="editExistingFiles" class="hidden">
            <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Current Attachments</label>
            <div id="editFilesList" class="flex flex-wrap gap-2"></div>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Add More Attachments</label>
            <input type="file" name="attachments[]" multiple accept=".jpg,.jpeg,.png,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx"
              class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-slate-500 text-sm file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-600 hover:file:bg-blue-100 transition-all cursor-pointer">
            <p class="text-[10px] text-slate-400 font-mono mt-1">Accepted formats: JPG, PNG, PDF, DOC, XLS, PPT · Max 10MB each</p>
          </div>
          <button type="submit"
            class="w-full flex items-center justify-center gap-2 bg-amber-500 hover:bg-amber-600 py-2.5 rounded-xl font-semibold text-sm text-white shadow transition-all">
            <i class="fas fa-floppy-disk text-xs"></i> Save Changes
          </button>
        </form>
      </div>
    </div>
  </div>

  <!-- Delete Ticket Modal -->
  <div id="deleteModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/40 backdrop-blur-sm">
    <div class="bg-white border border-slate-200 rounded-2xl shadow-2xl max-w-sm w-full mx-4 p-8 animate-slide-in">
      <div class="w-14 h-14 rounded-2xl bg-red-50 border border-red-200 flex items-center justify-center mx-auto mb-4">
        <i class="fas fa-trash text-red-500 text-xl"></i>
      </div>
      <h2 class="text-xl font-display font-bold text-center text-slate-800 mb-2">Delete Ticket?</h2>
      <p class="text-slate-400 text-center mb-1 text-sm">This action cannot be undone. You are about to delete:</p>
      <p id="deleteSubjectLabel" class="text-slate-800 text-center text-sm font-semibold mb-6 truncate px-2"></p>
      <div class="flex flex-col sm:flex-row gap-3">
        <button onclick="toggleModal('deleteModal')" class="flex-1 py-2.5 bg-slate-100 hover:bg-slate-200 border border-slate-200 rounded-xl font-medium text-sm text-slate-600 transition-all">Cancel</button>
        <form method="POST" action="" id="deleteForm" class="flex-1">
          @csrf @method('DELETE')
          <button type="submit" class="w-full py-2.5 bg-red-600 hover:bg-red-500 rounded-xl font-medium text-sm text-white shadow transition-all">Delete Ticket</button>
        </form>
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

    function openViewModal(id, number, subject, type, description, status, date, time, attachments, assignedName, assignedAt, resolvedAt, department) {
      document.getElementById('viewTicketNumber').textContent  = 'Ticket #' + number;
      document.getElementById('viewSubject').textContent       = subject;
      document.getElementById('viewTypeBadge').textContent     = 'Type: ' + type;
      document.getElementById('viewDescription').textContent   = description;
      document.getElementById('viewDate').textContent          = date;
      document.getElementById('viewTime').textContent          = time;
      document.getElementById('viewDepartment').textContent    = department;
      document.getElementById('viewAssignedText').textContent  = assignedName || 'Not yet assigned';
      document.getElementById('viewAssignedAt').textContent    = assignedAt ? 'Assigned on ' + assignedAt : '';

      const statusMap = {
        1: { label:'Pending',  cls:'bg-amber-50 text-amber-600 border border-amber-200' },
        2: { label:'Resolved', cls:'bg-emerald-50 text-emerald-600 border border-emerald-200' },
        3: { label:'Archived', cls:'bg-slate-100 text-slate-500 border border-slate-200' },
      };
      const s = statusMap[status] ?? statusMap[1];
      const badge = document.getElementById('viewStatusBadge');
      badge.textContent = s.label;
      badge.className   = 'px-2.5 py-0.5 rounded-md text-xs font-mono font-semibold ml-auto ' + s.cls;

      const resolvedSection = document.getElementById('viewResolvedSection');
      if (resolvedAt) {
        resolvedSection.classList.remove('hidden');
        document.getElementById('viewResolvedAt').textContent = resolvedAt;
      } else {
        resolvedSection.classList.add('hidden');
      }

      const section = document.getElementById('viewAttachmentsSection');
      const list    = document.getElementById('viewAttachmentsList');
      list.innerHTML = '';
      if (attachments && attachments.length > 0) {
        section.classList.remove('hidden');
        attachments.forEach(path => {
          const filename = path.split('/').pop();
          const ext      = filename.split('.').pop().toLowerCase();
          const isImg    = ['jpg','jpeg','png'].includes(ext);
          const icon     = isImg ? 'fa-image text-blue-500' : 'fa-file-pdf text-red-500';
          const url      = '{{ url("/tickets/attachments") }}/' + filename;
          list.innerHTML += `<a href="${url}" target="_blank" class="inline-flex items-center gap-1.5 text-xs bg-white hover:bg-slate-50 border border-slate-200 rounded-lg px-2 py-1 transition-all text-slate-600"><i class="fas ${icon} text-[10px]"></i><span class="max-w-[140px] truncate">${filename}</span></a>`;
        });
      } else { section.classList.add('hidden'); }

      toggleModal('viewModal');
    }

    function openEditModal(id, subject, typeId, description, attachments) {
      document.getElementById('editForm').action          = '{{ url("/tickets") }}/' + id;
      document.getElementById('editTicketTargetId').value = id;
      document.getElementById('editSubject').value        = subject;
      document.getElementById('editType').value        = typeId;
      document.getElementById('editDescription').value = description;

      const filesSection = document.getElementById('editExistingFiles');
      const filesList    = document.getElementById('editFilesList');
      filesList.innerHTML = '';
      document.querySelectorAll('#editForm input[name="remove_files[]"]').forEach(el => el.remove());

      if (attachments && attachments.length > 0) {
        filesSection.classList.remove('hidden');
        attachments.forEach(path => {
          const filename = path.split('/').pop();
          const ext      = filename.split('.').pop().toLowerCase();
          const isImg    = ['jpg','jpeg','png'].includes(ext);
          const icon     = isImg ? 'fa-image text-blue-500' : 'fa-file-pdf text-red-500';
          const wrapper  = document.createElement('div');
          wrapper.className = 'inline-flex items-center gap-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg px-2 py-1';
          wrapper.innerHTML = `<i class="fas ${icon} text-[10px]"></i><span class="text-slate-600 max-w-[120px] truncate">${filename}</span><button type="button" onclick="removeEditFile(this,'${path}')" class="text-red-400 hover:text-red-500 ml-1 leading-none">×</button>`;
          filesList.appendChild(wrapper);
        });
      } else { filesSection.classList.add('hidden'); }

      toggleModal('editModal');
    }

    function removeEditFile(btn, path) {
      const hidden = document.createElement('input');
      hidden.type  = 'hidden';
      hidden.name  = 'remove_files[]';
      hidden.value = path;
      document.getElementById('editForm').appendChild(hidden);
      btn.closest('div').remove();
    }

    function openDeleteModal(id, subject) {
      document.getElementById('deleteForm').action              = '{{ url("/tickets") }}/' + id;
      document.getElementById('deleteSubjectLabel').textContent = subject;
      toggleModal('deleteModal');
    }

    ['viewModal','editModal','deleteModal','newTicketModal','logoutModal'].forEach(id => {
      document.getElementById(id)?.addEventListener('click', e => {
        if (e.target === document.getElementById(id)) toggleModal(id);
      });
    });

    // Long polling
    let lastTicketHash = '{{ md5($tickets->toJson()) }}';
    async function pollTickets() {
      try {
        const res  = await fetch('{{ route("tickets.poll") }}');
        const data = await res.json();
        if (data.hash !== lastTicketHash) {
          lastTicketHash = data.hash;
          const r = await fetch('{{ route("tickets.poll") }}?render=1');
          const d = await r.json();
          if (d.html) {
            document.getElementById('ticketsList').innerHTML = d.html;
            filterTickets();
          }
        }
      } catch(e) { console.error(e); }
      setTimeout(pollTickets, 8000);
    }
    pollTickets();

    document.addEventListener('DOMContentLoaded', function() {
      @if(old('_form') === 'new_ticket' && $errors->any())
        toggleModal('newTicketModal');
      @elseif(old('_form') === 'edit_ticket' && $errors->any())
        document.getElementById('editForm').action          = '{{ url("/tickets") }}/{{ old("_target_id") }}';
        document.getElementById('editTicketTargetId').value = '{{ old("_target_id") }}';
        document.getElementById('editSubject').value        = @json(old('subject', ''));
        document.getElementById('editType').value           = '{{ old("ticket_type_id", "") }}';
        document.getElementById('editDescription').value    = @json(old('description', ''));
        toggleModal('editModal');
      @endif
    });

    // ========== CLIENT-SIDE SEARCH + FILTER ==========
    function filterTickets() {
      const q      = (document.getElementById('ticketSearch')?.value || '').toLowerCase().trim();
      const filter = (document.getElementById('ticketFilter')?.value || 'all');
      const rows   = document.querySelectorAll('.ticket-item');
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