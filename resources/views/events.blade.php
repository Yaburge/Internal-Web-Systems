<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>PRO 8 ITMS - Events</title>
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

    @if(session('error'))
    <div class="mb-6 bg-red-50 border border-red-200 rounded-xl px-4 py-3 flex items-center gap-3 animate-fade-up">
      <i class="fas fa-circle-exclamation text-red-500"></i>
      <p class="text-sm text-red-700">{{ session('error') }}</p>
    </div>
    @endif

    <!-- Page Header -->
    <div class="mb-8 animate-fade-up flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
      <div>
        <p class="text-xs font-mono text-blue-500 tracking-widest uppercase mb-1">Events</p>
        <h1 class="text-3xl sm:text-4xl font-display font-bold text-blue-900">Events Management</h1>
        <p class="text-slate-400 mt-1 text-sm font-mono">
          @if($isEventManager) Review and approve submitted events @else Submit and track your events @endif
        </p>
      </div>
      @if(!$isEventManager)
      <button onclick="openAddModal()"
        class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 px-4 py-2.5 rounded-xl text-sm font-semibold text-white shadow transition-all w-full sm:w-auto justify-center">
        <i class="fas fa-plus text-xs"></i> Add Event
      </button>
      @endif
    </div>

    <!-- Search + Filter Bar -->
    <div class="mb-5 bg-white border border-slate-200 rounded-2xl p-4 shadow-sm animate-fade-up flex flex-col sm:flex-row gap-3">
      <div class="relative flex-1">
        <i class="fas fa-search absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
        <input
          type="text"
          id="eventSearch"
          oninput="filterEvents()"
          placeholder="Search by title or creator..."
          class="w-full pl-9 pr-4 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl text-slate-700 placeholder-slate-400 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500/30 transition-all"
        />
      </div>
      <select id="eventFilter" onchange="filterEvents()" class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-sm text-slate-600 focus:outline-none focus:border-blue-400 transition-all w-full sm:w-auto">
        <option value="all">All Events</option>
        <option value="pending">Pending Approval</option>
        <option value="upcoming">Upcoming</option>
        <option value="past">Past</option>
        <option value="declined">Declined</option>
      </select>
    </div>

    <!-- Events List -->
    <div class="bg-white border border-slate-200 rounded-2xl shadow-sm animate-fade-up overflow-hidden">
      <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
        <h2 class="text-sm font-display font-bold text-slate-700">{{ $isEventManager ? 'All Events' : 'Your Submitted Events' }}</h2>
        <span id="eventCount" class="text-xs font-mono text-slate-400 bg-slate-100 border border-slate-200 px-2.5 py-1 rounded-lg">
          {{ $events->count() }} event(s)
        </span>
      </div>

      <div id="eventRows" class="divide-y divide-slate-100">
        @include('partials.events-admin-rows', ['events' => $events, 'user' => $user, 'isEventManager' => $isEventManager])
      </div>

      <!-- No results from filter -->
      <div id="noFilterResults" class="hidden py-14 flex flex-col items-center justify-center text-center">
        <div class="w-12 h-12 rounded-2xl bg-slate-100 border border-slate-200 flex items-center justify-center mb-3">
          <i class="fas fa-magnifying-glass text-slate-400"></i>
        </div>
        <p class="text-slate-400 text-sm">No events match your search.</p>
      </div>
    </div>

  </main>

  {{-- ==================== MODALS ==================== --}}

  <!-- Add Event Modal -->
  <div id="addModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/40 backdrop-blur-sm">
    <div class="bg-white border border-slate-200 rounded-2xl shadow-2xl max-w-lg w-full mx-4 p-6 max-h-[90vh] overflow-y-auto modal-scroll animate-slide-in">
      <div class="flex items-center justify-between mb-5">
        <div>
          <h3 class="text-lg font-display font-bold text-blue-900">Add New Event</h3>
          <p class="text-xs text-slate-400 mt-0.5">
            @if($isEventManager) Event will be published immediately. @else Event will be submitted for approval. @endif
          </p>
        </div>
        <button onclick="toggleModal('addModal')" class="w-8 h-8 rounded-lg bg-slate-100 hover:bg-slate-200 flex items-center justify-center text-slate-500 transition-all text-lg leading-none">×</button>
      </div>
      @if($errors->any() && !session('editing_id'))
      <div class="mb-4 bg-red-50 border border-red-200 rounded-xl px-4 py-3">
        <div class="flex items-center gap-2 mb-1.5"><i class="fas fa-circle-exclamation text-red-500 text-sm"></i><p class="text-sm font-semibold text-red-700">Please fix the following errors:</p></div>
        <ul class="space-y-0.5">@foreach($errors->all() as $error)<li class="text-xs text-red-600 flex items-center gap-1.5"><i class="fas fa-xmark text-[10px]"></i> {{ $error }}</li>@endforeach</ul>
      </div>
      @endif
      <form method="POST" action="{{ route('events.store') }}" enctype="multipart/form-data">
        @csrf
        <div class="space-y-4">
          <div>
            <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Event Title <span class="text-red-500">*</span></label>
            <input type="text" name="title" value="{{ old('title') }}"
              class="w-full bg-slate-50 border rounded-xl px-4 py-2.5 text-slate-800 placeholder-slate-400 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500/30 transition-all text-sm {{ $errors->has('title') && !session('editing_id') ? 'border-red-400 bg-red-50' : 'border-slate-200' }}"
              placeholder="Emergency Response Drill">
            @if($errors->has('title') && !session('editing_id'))<p class="mt-1 text-xs text-red-500 flex items-center gap-1"><i class="fas fa-xmark text-[10px]"></i> {{ $errors->first('title') }}</p>@endif
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Description</label>
            <textarea name="description" rows="3"
              class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-slate-800 placeholder-slate-400 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500/30 transition-all resize-y text-sm"
              placeholder="Details about this event...">{{ old('description') }}</textarea>
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Start Date <span class="text-red-500">*</span></label>
              <input type="date" name="event_date" value="{{ old('event_date') }}"
                class="w-full bg-slate-50 border rounded-xl px-4 py-2.5 text-slate-800 focus:outline-none focus:border-blue-500 transition-all text-sm {{ $errors->has('event_date') && !session('editing_id') ? 'border-red-400 bg-red-50' : 'border-slate-200' }}">
              @if($errors->has('event_date') && !session('editing_id'))<p class="mt-1 text-xs text-red-500 flex items-center gap-1"><i class="fas fa-xmark text-[10px]"></i> {{ $errors->first('event_date') }}</p>@endif
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Start Time <span class="text-red-500">*</span></label>
              <input type="time" name="event_time" value="{{ old('event_time') }}"
                class="w-full bg-slate-50 border rounded-xl px-4 py-2.5 text-slate-800 focus:outline-none focus:border-blue-500 transition-all text-sm {{ $errors->has('event_time') && !session('editing_id') ? 'border-red-400 bg-red-50' : 'border-slate-200' }}">
              @if($errors->has('event_time') && !session('editing_id'))<p class="mt-1 text-xs text-red-500 flex items-center gap-1"><i class="fas fa-xmark text-[10px]"></i> {{ $errors->first('event_time') }}</p>@endif
            </div>
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">End Date <span class="text-red-500">*</span></label>
              <input type="date" name="end_date" value="{{ old('end_date') }}"
                class="w-full bg-slate-50 border rounded-xl px-4 py-2.5 text-slate-800 focus:outline-none focus:border-blue-500 transition-all text-sm {{ $errors->has('end_date') && !session('editing_id') ? 'border-red-400 bg-red-50' : 'border-slate-200' }}">
              @if($errors->has('end_date') && !session('editing_id'))<p class="mt-1 text-xs text-red-500 flex items-center gap-1"><i class="fas fa-xmark text-[10px]"></i> {{ $errors->first('end_date') }}</p>@endif
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">End Time <span class="text-red-500">*</span></label>
              <input type="time" name="end_time" value="{{ old('end_time') }}"
                class="w-full bg-slate-50 border rounded-xl px-4 py-2.5 text-slate-800 focus:outline-none focus:border-blue-500 transition-all text-sm {{ $errors->has('end_time') && !session('editing_id') ? 'border-red-400 bg-red-50' : 'border-slate-200' }}">
              @if($errors->has('end_time') && !session('editing_id'))<p class="mt-1 text-xs text-red-500 flex items-center gap-1"><i class="fas fa-xmark text-[10px]"></i> {{ $errors->first('end_time') }}</p>@endif
            </div>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Documents <span class="text-slate-400 normal-case font-normal">(optional)</span></label>
            <div id="addDropZone" class="flex flex-col items-center justify-center w-full h-24 border-2 border-slate-200 border-dashed rounded-xl cursor-pointer bg-slate-50 hover:border-blue-400 hover:bg-blue-50/50 transition-all"
              onclick="document.getElementById('addFileInput').click()"
              ondragover="handleDragOver(event,'addDropZone')"
              ondragleave="handleDragLeave(event,'addDropZone')"
              ondrop="handleDrop(event,'addDropZone','addFileInput','addFileList')">
              <i class="fas fa-cloud-arrow-up text-slate-400 text-xl pointer-events-none"></i>
              <p class="text-xs text-slate-400 pointer-events-none mt-1">Click or drag & drop</p>
              <p class="text-[10px] text-slate-300 font-mono pointer-events-none">PDF, DOC, XLS, PPT, JPG, PNG · max 10MB each</p>
            </div>
            <input type="file" id="addFileInput" name="documents[]" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png" class="hidden" onchange="previewFiles(this,'addFileList')">
            <div id="addFileList" class="mt-2 space-y-1"></div>
          </div>
        </div>
        <div class="mt-5 flex gap-3">
          <button type="submit" class="flex-1 bg-blue-600 hover:bg-blue-700 py-2.5 rounded-xl font-semibold text-sm text-white shadow transition-all">
            <i class="fas fa-check text-xs mr-1"></i> Save Event
          </button>
          <button type="button" onclick="toggleModal('addModal')" class="flex-1 bg-slate-100 hover:bg-slate-200 border border-slate-200 py-2.5 rounded-xl text-sm text-slate-600 transition-all">Cancel</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Edit Event Modal -->
  <div id="editModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/40 backdrop-blur-sm">
    <div class="bg-white border border-slate-200 rounded-2xl shadow-2xl max-w-lg w-full mx-4 p-6 max-h-[90vh] overflow-y-auto modal-scroll animate-slide-in">
      <div class="flex items-center justify-between mb-5">
        <h3 class="text-lg font-display font-bold text-blue-900">Edit Event</h3>
        <button onclick="toggleModal('editModal')" class="w-8 h-8 rounded-lg bg-slate-100 hover:bg-slate-200 flex items-center justify-center text-slate-500 transition-all text-lg leading-none">×</button>
      </div>
      @if($errors->any() && session('editing_id'))
      <div class="mb-4 bg-red-50 border border-red-200 rounded-xl px-4 py-3">
        <div class="flex items-center gap-2 mb-1.5"><i class="fas fa-circle-exclamation text-red-500 text-sm"></i><p class="text-sm font-semibold text-red-700">Please fix the following errors:</p></div>
        <ul class="space-y-0.5">@foreach($errors->all() as $error)<li class="text-xs text-red-600 flex items-center gap-1.5"><i class="fas fa-xmark text-[10px]"></i> {{ $error }}</li>@endforeach</ul>
      </div>
      @endif
      <form method="POST" action="" id="editForm" enctype="multipart/form-data">
        @csrf @method('PUT')
        <div class="space-y-4">
          <div>
            <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Title <span class="text-red-500">*</span></label>
            <input type="text" name="title" id="editTitle"
              class="w-full bg-slate-50 border rounded-xl px-4 py-2.5 text-slate-800 focus:outline-none focus:border-blue-500 transition-all text-sm {{ $errors->has('title') && session('editing_id') ? 'border-red-400 bg-red-50' : 'border-slate-200' }}">
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Description</label>
            <textarea name="description" id="editDesc" rows="3"
              class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-slate-800 focus:outline-none focus:border-blue-500 transition-all resize-y text-sm"></textarea>
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Start Date</label>
              <input type="date" name="event_date" id="editDate"
                class="w-full bg-slate-50 border rounded-xl px-4 py-2.5 text-slate-800 focus:outline-none focus:border-blue-500 transition-all text-sm {{ $errors->has('event_date') && session('editing_id') ? 'border-red-400 bg-red-50' : 'border-slate-200' }}">
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Start Time</label>
              <input type="time" name="event_time" id="editTime"
                class="w-full bg-slate-50 border rounded-xl px-4 py-2.5 text-slate-800 focus:outline-none focus:border-blue-500 transition-all text-sm {{ $errors->has('event_time') && session('editing_id') ? 'border-red-400 bg-red-50' : 'border-slate-200' }}">
            </div>
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">End Date <span class="text-red-500">*</span></label>
              <input type="date" name="end_date" id="editEndDate"
                class="w-full bg-slate-50 border rounded-xl px-4 py-2.5 text-slate-800 focus:outline-none focus:border-blue-500 transition-all text-sm {{ $errors->has('end_date') && session('editing_id') ? 'border-red-400 bg-red-50' : 'border-slate-200' }}">
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">End Time <span class="text-red-500">*</span></label>
              <input type="time" name="end_time" id="editEndTime"
                class="w-full bg-slate-50 border rounded-xl px-4 py-2.5 text-slate-800 focus:outline-none focus:border-blue-500 transition-all text-sm {{ $errors->has('end_time') && session('editing_id') ? 'border-red-400 bg-red-50' : 'border-slate-200' }}">
            </div>
          </div>
          <div id="existingDocsSection" class="hidden">
            <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Existing Documents</label>
            <div id="existingDocsList" class="space-y-1.5"></div>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Add More Documents</label>
            <div id="editDropZone" class="flex flex-col items-center justify-center w-full h-20 border-2 border-slate-200 border-dashed rounded-xl cursor-pointer bg-slate-50 hover:border-blue-400 hover:bg-blue-50/50 transition-all"
              onclick="document.getElementById('editFileInput').click()"
              ondragover="handleDragOver(event,'editDropZone')"
              ondragleave="handleDragLeave(event,'editDropZone')"
              ondrop="handleDrop(event,'editDropZone','editFileInput','editFileList')">
              <i class="fas fa-cloud-arrow-up text-slate-400 pointer-events-none"></i>
              <p class="text-xs text-slate-400 pointer-events-none">Click or drag & drop</p>
            </div>
            <input type="file" id="editFileInput" name="documents[]" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png" class="hidden" onchange="previewFiles(this,'editFileList')">
            <div id="editFileList" class="mt-2 space-y-1"></div>
          </div>
        </div>
        <div class="mt-5 flex gap-3">
          <button type="submit" class="flex-1 bg-blue-600 hover:bg-blue-700 py-2.5 rounded-xl font-semibold text-sm text-white shadow transition-all">Update Event</button>
          <button type="button" onclick="toggleModal('editModal')" class="flex-1 bg-slate-100 hover:bg-slate-200 border border-slate-200 py-2.5 rounded-xl text-sm text-slate-600 transition-all">Cancel</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Delete Event Modal -->
  <div id="deleteModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/40 backdrop-blur-sm">
    <div class="bg-white border border-slate-200 rounded-2xl shadow-2xl max-w-sm w-full mx-4 p-8 animate-slide-in">
      <div class="w-14 h-14 rounded-2xl bg-red-50 border border-red-200 flex items-center justify-center mx-auto mb-4">
        <i class="fas fa-trash text-red-500 text-xl"></i>
      </div>
      <h2 class="text-xl font-display font-bold text-center text-slate-800 mb-2">Delete Event?</h2>
      <p class="text-slate-500 text-center mb-2 text-sm">This will permanently delete:</p>
      <p id="deleteEventTitle" class="text-slate-800 text-center font-semibold mb-6 text-sm"></p>
      <div class="flex gap-3">
        <button onclick="toggleModal('deleteModal')" class="flex-1 py-2.5 bg-slate-100 hover:bg-slate-200 border border-slate-200 rounded-xl font-medium text-sm text-slate-600 transition-all">Cancel</button>
        <form method="POST" id="deleteForm" class="flex-1">
          @csrf @method('DELETE')
          <button type="submit" class="w-full py-2.5 bg-red-600 hover:bg-red-500 rounded-xl font-medium text-sm text-white shadow transition-all">Delete</button>
        </form>
      </div>
    </div>
  </div>

  <!-- View Event Modal -->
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
    // ========== MODAL UTILS ==========
    function toggleModal(id) {
      const el = document.getElementById(id);
      el.classList.toggle('hidden');
      el.classList.toggle('flex');
    }

    function getDocIcon(ext) {
      const map = { pdf:'fa-file-pdf text-red-500', doc:'fa-file-word text-blue-500', docx:'fa-file-word text-blue-500', xls:'fa-file-excel text-emerald-500', xlsx:'fa-file-excel text-emerald-500', ppt:'fa-file-powerpoint text-orange-500', pptx:'fa-file-powerpoint text-orange-500' };
      return map[ext] || 'fa-file text-slate-400';
    }

    // ========== ADD EVENT ==========
    function openAddModal() { toggleModal('addModal'); }

    // ========== VIEW EVENT ==========
    function openViewModal(title, desc, date, time, creator, docs, endDate, endTime) {
      document.getElementById('viewTitle').textContent   = title;
      document.getElementById('viewDesc').textContent    = desc || 'No description provided.';
      document.getElementById('viewDate').textContent    = date;
      document.getElementById('viewTime').textContent    = time;
      document.getElementById('viewCreator').textContent = creator;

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

    // ========== EDIT EVENT ==========
    function openEditModal(id, title, desc, date, time, docs, endDate, endTime) {
      document.getElementById('editForm').action   = '{{ url("/events") }}/' + id;
      document.getElementById('editTitle').value   = title;
      document.getElementById('editDesc').value    = desc;
      document.getElementById('editDate').value    = date;
      document.getElementById('editTime').value    = time;
      document.getElementById('editEndDate').value = endDate || '';
      document.getElementById('editEndTime').value = endTime || '';

      const section = document.getElementById('existingDocsSection');
      const list    = document.getElementById('existingDocsList');
      list.innerHTML = '';
      if (docs && docs.length > 0) {
        section.classList.remove('hidden');
        docs.forEach(path => {
          const fn  = path.split('/').pop();
          const ext = fn.split('.').pop().toLowerCase();
          list.innerHTML += `<div class="flex items-center justify-between bg-slate-50 border border-slate-200 rounded-lg px-3 py-1.5"><div class="flex items-center gap-2 min-w-0"><i class="fas ${getDocIcon(ext)} text-xs"></i><span class="text-xs text-slate-700 truncate max-w-[200px]">${fn}</span></div><label class="flex items-center gap-1 text-xs text-red-500 cursor-pointer shrink-0"><input type="checkbox" name="remove_docs[]" value="${path}" class="rounded border-slate-300 text-red-500 w-3 h-3">Remove</label></div>`;
        });
      } else { section.classList.add('hidden'); }

      document.getElementById('editFileList').innerHTML = '';
      toggleModal('editModal');
    }

    // ========== DELETE EVENT ==========
    function openDeleteModal(id, title) {
      document.getElementById('deleteForm').action            = '{{ url("/events") }}/' + id;
      document.getElementById('deleteEventTitle').textContent = title;
      toggleModal('deleteModal');
    }

    // ========== FILE HANDLING ==========
    function previewFiles(input, listId) {
      const list = document.getElementById(listId);
      list.innerHTML = '';
      Array.from(input.files).forEach(f => {
        const ext = f.name.split('.').pop().toLowerCase();
        list.innerHTML += `<div class="flex items-center gap-2 bg-slate-50 border border-slate-200 rounded-lg px-3 py-1.5"><i class="fas ${getDocIcon(ext)} text-xs"></i><span class="text-xs text-slate-700 truncate flex-1">${f.name}</span><span class="text-[10px] font-mono text-slate-400">${(f.size/1024/1024).toFixed(1)}MB</span></div>`;
      });
    }
    function handleDragOver(e, zoneId)  { e.preventDefault(); document.getElementById(zoneId).classList.add('border-blue-400','bg-blue-50/50'); }
    function handleDragLeave(e, zoneId) { e.preventDefault(); document.getElementById(zoneId).classList.remove('border-blue-400','bg-blue-50/50'); }
    function handleDrop(e, zoneId, inputId, listId) {
      e.preventDefault();
      document.getElementById(zoneId).classList.remove('border-blue-400','bg-blue-50/50');
      const input = document.getElementById(inputId);
      input.files = e.dataTransfer.files;
      previewFiles(input, listId);
    }

    // ========== CLIENT-SIDE FILTER ==========
    function filterEvents() {
      const q       = document.getElementById('eventSearch').value.toLowerCase().trim();
      const filter  = (document.getElementById('eventFilter')?.value || 'all');
      const rows    = document.querySelectorAll('.event-item');
      let   visible = 0;

      rows.forEach(row => {
        const title   = row.dataset.title   || '';
        const creator = row.dataset.creator || '';
        const status  = row.dataset.status  || '';

        const matchSearch = !q || title.includes(q) || creator.includes(q);
        const matchFilter = filter === 'all' || status === filter;

        if (matchSearch && matchFilter) {
          row.style.display = '';
          visible++;
        } else {
          row.style.display = 'none';
        }
      });

      document.getElementById('noFilterResults').style.display = visible === 0 && rows.length > 0 ? 'flex' : 'none';
      document.getElementById('eventCount').textContent = visible + ' event(s)';
    }

    // Auto-open modals on validation errors
    @if($errors->any() && !session('editing_id'))
    document.addEventListener('DOMContentLoaded', () => toggleModal('addModal'));
    @endif
    @if($errors->any() && session('editing_id'))
    document.addEventListener('DOMContentLoaded', () => {
      @php $eid = session('editing_id'); $ev = \App\Models\Event::find($eid); @endphp
      @if($ev)
      openEditModal({{ $ev->id }}, {!! json_encode($ev->title) !!}, {!! json_encode($ev->description ?? '') !!}, {!! json_encode($ev->event_date->format('Y-m-d')) !!}, {!! json_encode(\Carbon\Carbon::parse($ev->event_time)->format('H:i')) !!}, {!! json_encode($ev->documents ?? []) !!}, {!! json_encode($ev->end_date ? $ev->end_date->format('Y-m-d') : '') !!}, {!! json_encode($ev->end_time ? \Carbon\Carbon::parse($ev->end_time)->format('H:i') : '') !!});
      @endif
    });
    @endif

    // Close modals on backdrop click
    ['addModal','editModal','deleteModal','viewModal','logoutModal'].forEach(id => {
      document.getElementById(id)?.addEventListener('click', e => {
        if (e.target === document.getElementById(id)) toggleModal(id);
      });
    });

    // ========== LONG POLLING (Events List) ==========
    let lastEventsHash = '{{ md5($events->max("updated_at") . "-" . $events->count()) }}';
    async function pollAdminEvents() {
      try {
        const res  = await fetch('{{ route("events.poll") }}', { headers: { 'Accept': 'application/json' } });
        const data = await res.json();
        if (data.hash !== lastEventsHash) {
          lastEventsHash = data.hash;
          document.getElementById('eventRows').innerHTML = data.html;
          document.getElementById('eventCount').textContent = data.count + ' event(s)';
          filterEvents();
        }
      } catch (e) { console.error(e); }
      setTimeout(pollAdminEvents, 5000);
    }
    setTimeout(pollAdminEvents, 5000);
  </script>
</body>
</html>
