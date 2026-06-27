<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>PRO 8 ITMS - Tasks</title>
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

    <div class="mb-10 animate-fade-up">
      <p class="text-xs font-mono text-blue-500 tracking-widest uppercase mb-1">Management</p>
      <h1 class="text-3xl sm:text-4xl font-display font-bold text-blue-900">
        {{ $isSuper ? 'All Tasks' : 'My Tasks & Tickets' }}
      </h1>
      <p class="text-slate-400 mt-1 text-sm">{{ now()->format('l, F j, Y') }}</p>
    </div>

    {{-- Summary Cards --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4 mb-6 animate-fade-up">
      @php
        $pendingTasks = $tasks->where('status', 1)->count();
        $inProgTasks  = $tasks->where('status', 2)->count();
        $doneTasks    = $tasks->where('status', 3)->count();
        $totalWork    = $tasks->count() + $assignedTickets->count();
      @endphp
      <div class="bg-white border border-blue-100 rounded-2xl p-4 shadow-sm">
        <p class="text-xs font-mono text-slate-400 mb-1">{{ $isSuper ? 'Total Tasks' : 'Total Work Items' }}</p>
        <p class="text-2xl font-display font-bold text-blue-900">{{ $totalWork }}</p>
        <p class="text-xs text-slate-400 mt-0.5">{{ $isSuper ? 'All assigned tasks' : 'Tasks + Tickets' }}</p>
      </div>
      <div class="bg-white border border-blue-100 rounded-2xl p-4 shadow-sm">
        <p class="text-xs font-mono text-slate-400 mb-1">Pending Tasks</p>
        <p class="text-2xl font-display font-bold text-amber-500">{{ $pendingTasks }}</p>
        <p class="text-xs text-slate-400 mt-0.5">Awaiting action</p>
      </div>
      <div class="bg-white border border-blue-100 rounded-2xl p-4 shadow-sm">
        <p class="text-xs font-mono text-slate-400 mb-1">In Progress</p>
        <p class="text-2xl font-display font-bold text-blue-600">{{ $inProgTasks }}</p>
        <p class="text-xs text-slate-400 mt-0.5">Currently working</p>
      </div>
      <div class="bg-white border border-blue-100 rounded-2xl p-4 shadow-sm">
        <p class="text-xs font-mono text-slate-400 mb-1">{{ $isSuper ? 'Done Tasks' : 'Assigned Tickets' }}</p>
        <p class="text-2xl font-display font-bold {{ $isSuper ? 'text-emerald-600' : 'text-purple-600' }}">{{ $isSuper ? $doneTasks : $assignedTickets->count() }}</p>
        <p class="text-xs text-slate-400 mt-0.5">{{ $isSuper ? 'Completed tasks' : 'From departments' }}</p>
      </div>
    </div>

    {{-- Search & Filter --}}
    <div class="mb-4 sm:mb-6 bg-white border border-slate-200 rounded-2xl p-3 sm:p-4 flex flex-col sm:flex-row sm:items-center gap-3 animate-fade-up shadow-sm" style="animation-delay:0.07s">
      <div class="relative flex-1">
        <i class="fas fa-search absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
        <input type="text" id="taskSearch" placeholder="{{ $isSuper ? 'Search tasks...' : 'Search tasks or tickets...' }}" oninput="filterTasks()"
          class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-9 pr-4 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:border-blue-400 focus:ring-1 focus:ring-blue-400/30 transition-all" />
      </div>
      <select id="taskFilter" onchange="filterTasks()" class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-sm text-slate-600 focus:outline-none focus:border-blue-400 transition-all w-full sm:w-auto">
        <option value="all">All Items</option>
        <option value="pending">Pending</option>
        <option value="inprogress">In Progress</option>
        <option value="done">Done</option>
        @if(!$isSuper)
        <option value="ticket">Tickets Only</option>
        @endif
      </select>
    </div>

    {{-- Tasks Card --}}
    <div class="bg-white border border-blue-100 rounded-2xl shadow-sm animate-fade-up">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between px-4 sm:px-6 py-4 border-b border-slate-100 gap-3">
        <div class="flex items-center gap-3">
          <div class="w-8 h-8 rounded-lg bg-purple-50 border border-purple-100 flex items-center justify-center">
            <i class="fas fa-list-check text-purple-600 text-sm"></i>
          </div>
          <h2 class="font-display font-bold text-blue-900">
            {{ $isSuper ? 'All Tasks' : 'My Assigned Work' }}
          </h2>
          <span class="inline-flex items-center gap-1.5 text-xs text-emerald-600 font-mono bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-full">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> LIVE
          </span>
        </div>
        @if($isSuper)
        <button onclick="toggleModal('newTaskModal')"
          class="flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 rounded-xl font-semibold text-sm text-white transition-all shadow w-full sm:w-auto justify-center">
          <i class="fas fa-plus text-xs"></i> New Task
        </button>
        @endif
      </div>

      <div id="tasksList" class="divide-y divide-slate-100">
        @include('partials.tasks-list', ['tasks' => $tasks, 'assignedTickets' => $assignedTickets, 'isSuper' => $isSuper])
      </div>
    </div>
  </main>

  {{-- ==================== VIEW TASK DETAILS MODAL ==================== --}}
  <div id="viewTaskModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/40 backdrop-blur-sm">
    <div class="bg-white border border-slate-200 rounded-2xl shadow-2xl w-[92%] max-w-lg mx-4 max-h-[92vh] flex flex-col animate-slide-in overflow-hidden">
      <div class="shrink-0 border-b border-slate-100">
        <div class="h-1 w-full bg-purple-500 rounded-t-2xl"></div>
        <div class="px-6 pt-5 pb-4 flex items-center justify-between">
          <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl bg-purple-50 border border-purple-200 flex items-center justify-center">
              <i class="fas fa-clipboard-list text-purple-600 text-sm"></i>
            </div>
            <div>
              <h2 class="text-base font-display font-bold text-blue-900">Task Details</h2>
              <p id="vtCreatedAt" class="text-xs text-slate-400 mt-0.5"></p>
            </div>
          </div>
          <button onclick="toggleModal('viewTaskModal')" class="w-8 h-8 rounded-lg bg-slate-100 hover:bg-slate-200 flex items-center justify-center text-slate-500 transition-all text-lg leading-none">×</button>
        </div>
      </div>
      <div class="flex-1 overflow-y-auto modal-scroll px-6 py-5 space-y-4">
        <div class="bg-slate-50 border border-slate-200 rounded-xl p-4">
          <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1.5">Task Description</p>
          <p id="vtDescription" class="text-sm text-slate-700 whitespace-pre-wrap leading-relaxed"></p>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div class="bg-slate-50 border border-slate-200 rounded-xl p-4">
            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1.5">Current Status</p>
            <p id="vtStatus" class="text-sm font-semibold"></p>
          </div>
          <div class="bg-slate-50 border border-slate-200 rounded-xl p-4">
            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1.5">Due Date & Time</p>
            <p id="vtDueDate" class="text-sm text-slate-700 font-medium"></p>
            <p id="vtDueTime" class="text-xs font-mono text-slate-400 mt-0.5"></p>
          </div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div class="bg-slate-50 border border-slate-200 rounded-xl p-4">
            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1.5">Assigned To</p>
            <p id="vtAssignedTo" class="text-sm text-slate-700"></p>
          </div>
          <div class="bg-slate-50 border border-slate-200 rounded-xl p-4">
            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1.5">Assigned By</p>
            <p id="vtAssignedBy" class="text-sm text-slate-700"></p>
          </div>
        </div>
      </div>
      <div class="shrink-0 px-6 py-4 border-t border-slate-100 bg-slate-50">
        <button onclick="toggleModal('viewTaskModal')" class="w-full bg-slate-200 hover:bg-slate-300 border border-slate-300 py-2.5 rounded-xl text-sm font-medium text-slate-600 transition-all">Close</button>
      </div>
    </div>
  </div>

  {{-- ==================== VIEW TICKET DETAILS MODAL ==================== --}}
  <div id="viewTicketModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/40 backdrop-blur-sm">
    <div class="bg-white border border-slate-200 rounded-2xl shadow-2xl w-[92%] max-w-lg mx-4 max-h-[92vh] flex flex-col animate-slide-in overflow-hidden">
      <div class="shrink-0 border-b border-slate-100">
        <div class="h-1 w-full bg-blue-600 rounded-t-2xl"></div>
        <div class="px-6 pt-5 pb-4 flex items-start justify-between gap-3">
          <div class="flex-1 min-w-0">
            <div class="flex items-center gap-2 flex-wrap mb-2">
              <span id="vtkTicketNumber" class="text-xs font-mono text-slate-400 bg-slate-100 px-2 py-0.5 rounded-md border border-slate-200"></span>
              <span id="vtkTypeBadge" class="px-2 py-0.5 rounded-md text-xs font-semibold bg-blue-50 text-blue-600 border border-blue-200"></span>
              <span id="vtkStatusBadge" class="px-2.5 py-0.5 rounded-md text-xs font-mono font-semibold ml-auto"></span>
            </div>
            <h2 id="vtkSubject" class="text-base font-display font-bold text-blue-900 leading-snug"></h2>
          </div>
          <button onclick="toggleModal('viewTicketModal')" class="w-8 h-8 rounded-lg bg-slate-100 hover:bg-slate-200 flex items-center justify-center text-slate-500 transition-all text-lg leading-none shrink-0">×</button>
        </div>
      </div>
      <div class="flex-1 overflow-y-auto modal-scroll px-6 py-5 space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div class="bg-slate-50 border border-slate-200 rounded-xl p-4">
            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1.5">Date Submitted</p>
            <p id="vtkDate" class="text-sm text-slate-700 font-medium"></p>
            <p id="vtkTime" class="text-xs font-mono text-slate-400 mt-0.5"></p>
          </div>
          <div class="bg-slate-50 border border-slate-200 rounded-xl p-4">
            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1.5">Department</p>
            <p id="vtkDepartment" class="text-sm text-slate-700 font-medium"></p>
          </div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div class="bg-slate-50 border border-slate-200 rounded-xl p-4">
            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1.5">Submitted By</p>
            <p id="vtkSubmitter" class="text-sm text-slate-700"></p>
          </div>
          <div class="bg-slate-50 border border-slate-200 rounded-xl p-4">
            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1.5">Assigned IT Personnel</p>
            <p id="vtkAssigned" class="text-sm text-slate-700"></p>
            <p id="vtkAssignedAt" class="text-xs font-mono text-slate-400 mt-1"></p>
          </div>
        </div>
        <div id="vtkResolvedSection" class="hidden bg-emerald-50 border border-emerald-200 rounded-xl p-4">
          <p class="text-xs font-semibold text-emerald-600 uppercase tracking-wider mb-1.5">Resolved At</p>
          <p id="vtkResolvedAt" class="text-sm text-emerald-700 font-mono"></p>
        </div>
        <div class="bg-slate-50 border border-slate-200 rounded-xl p-4">
          <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1.5">Full Description</p>
          <p id="vtkDescription" class="text-sm text-slate-600 whitespace-pre-wrap leading-relaxed"></p>
        </div>
        <div id="vtkAttachmentsSection" class="hidden bg-slate-50 border border-slate-200 rounded-xl p-4">
          <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Attachments</p>
          <div id="vtkAttachmentsList" class="flex flex-wrap gap-2"></div>
        </div>
      </div>
      <div class="shrink-0 px-6 py-4 border-t border-slate-100 bg-slate-50">
        <button onclick="toggleModal('viewTicketModal')" class="w-full bg-slate-200 hover:bg-slate-300 border border-slate-300 py-2.5 rounded-xl text-sm font-medium text-slate-600 transition-all">Close</button>
      </div>
    </div>
  </div>

  {{-- ==================== SUPERADMIN MODALS ==================== --}}
  @if($isSuper)
  {{-- New Task Modal --}}
  <div id="newTaskModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/40 backdrop-blur-sm">
    <div class="bg-white border border-slate-200 rounded-2xl shadow-2xl w-[92%] max-w-xl mx-4 max-h-[92vh] flex flex-col animate-slide-in overflow-hidden">
      <div class="shrink-0 border-b border-slate-100">
        <div class="h-1 w-full bg-blue-600 rounded-t-2xl"></div>
        <div class="px-6 pt-5 pb-4 flex items-center justify-between">
          <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl bg-blue-50 border border-blue-200 flex items-center justify-center">
              <i class="fas fa-plus text-blue-600 text-sm"></i>
            </div>
            <div>
              <h2 class="text-base font-display font-bold text-blue-900">Create New Task</h2>
              <p class="text-xs text-slate-400 mt-0.5">Assign a task to IT Personnel</p>
            </div>
          </div>
          <button onclick="toggleModal('newTaskModal')" class="w-8 h-8 rounded-lg bg-slate-100 hover:bg-slate-200 flex items-center justify-center text-slate-500 transition-all text-lg leading-none">×</button>
        </div>
      </div>
      <div class="flex-1 overflow-y-auto modal-scroll">
        <form method="POST" action="{{ route('tasks.store') }}" class="px-6 py-5 space-y-5">
          @csrf
          <input type="hidden" name="_form" value="new_task">
          @if($errors->any() && old('_form') === 'new_task')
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
            <p class="text-xs font-mono text-blue-500 uppercase tracking-widest font-semibold mb-3 flex items-center gap-2">
              <span class="w-5 h-5 rounded-full bg-blue-600 text-white text-[10px] font-bold flex items-center justify-center">1</span>
              Task Details
            </p>
            <div class="space-y-3">
              <div>
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Task Description <span class="text-red-500">*</span></label>
                <textarea name="description" required maxlength="5000" rows="3" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-slate-800 placeholder-slate-400 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500/30 transition-all text-sm resize-none" placeholder="Describe what needs to be done…">{{ old('description') }}</textarea>
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Initial Status</label>
                <select name="status" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-slate-700 focus:outline-none focus:border-blue-500 transition-all text-sm">
                  <option value="1" {{ old('status', '1') == '1' ? 'selected' : '' }}>Pending</option>
                  <option value="2" {{ old('status') == '2' ? 'selected' : '' }}>In Progress</option>
                  <option value="3" {{ old('status') == '3' ? 'selected' : '' }}>Done</option>
                </select>
              </div>
            </div>
          </div>
          <div class="border-t border-slate-100"></div>
          <div>
            <p class="text-xs font-mono text-blue-500 uppercase tracking-widest font-semibold mb-3 flex items-center gap-2">
              <span class="w-5 h-5 rounded-full bg-blue-600 text-white text-[10px] font-bold flex items-center justify-center">2</span>
              Due Date & Time
            </p>
            <div class="grid grid-cols-2 gap-3">
              <div>
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Due Date <span class="text-red-500">*</span></label>
                <input type="date" name="due_date" required value="{{ old('due_date') }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-slate-800 focus:outline-none focus:border-blue-500 transition-all text-sm">
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Due Time <span class="text-red-500">*</span></label>
                <input type="time" name="due_time" required value="{{ old('due_time') }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-slate-800 focus:outline-none focus:border-blue-500 transition-all text-sm">
              </div>
            </div>
          </div>
          <div class="border-t border-slate-100"></div>
          <div>
            <p class="text-xs font-mono text-blue-500 uppercase tracking-widest font-semibold mb-3 flex items-center gap-2">
              <span class="w-5 h-5 rounded-full bg-blue-600 text-white text-[10px] font-bold flex items-center justify-center">3</span>
              Assign to IT Personnel
            </p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
              @foreach($technicians as $tech)
              @php
                $name     = $tech->profile?->department ?? $tech->username;
                $initials = strtoupper(substr($name, 0, 1) . (strpos($name, ' ') !== false ? substr($name, strpos($name, ' ') + 1, 1) : ''));
                $colors   = ['bg-blue-100 text-blue-700 border-blue-200','bg-violet-100 text-violet-700 border-violet-200','bg-emerald-100 text-emerald-700 border-emerald-200','bg-orange-100 text-orange-700 border-orange-200'];
                $color    = $colors[$tech->id % count($colors)];
              @endphp
              <label class="flex items-center gap-2.5 p-3 rounded-xl border border-slate-200 bg-slate-50 cursor-pointer hover:border-blue-400 hover:bg-blue-50 transition-all has-[:checked]:border-blue-500 has-[:checked]:bg-blue-50">
                <input type="radio" name="assigned_to" value="{{ $tech->id }}" required class="hidden" {{ old('assigned_to') == $tech->id ? 'checked' : '' }}>
                <div class="w-8 h-8 rounded-full {{ $color }} border flex items-center justify-center text-xs font-bold shrink-0">{{ $initials }}</div>
                <div class="flex-1 min-w-0"><p class="text-xs font-semibold text-slate-700 truncate">{{ $name }}</p><p class="text-[10px] font-mono text-slate-400">IT Personnel</p></div>
              </label>
              @endforeach
            </div>
          </div>
          <div class="border-t border-slate-100 pt-2 flex flex-col sm:flex-row gap-3">
            <button type="submit" class="flex-1 flex items-center justify-center gap-2 bg-blue-600 hover:bg-blue-700 py-2.5 rounded-xl font-semibold text-sm text-white shadow transition-all"><i class="fas fa-check text-xs"></i> Create Task</button>
            <button type="button" onclick="toggleModal('newTaskModal')" class="sm:px-6 bg-slate-100 hover:bg-slate-200 border border-slate-200 py-2.5 rounded-xl text-sm font-medium text-slate-600 transition-all">Cancel</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  {{-- Edit Task Modal --}}
  <div id="editTaskModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/40 backdrop-blur-sm">
    <div class="bg-white border border-slate-200 rounded-2xl shadow-2xl w-[92%] max-w-xl mx-4 max-h-[92vh] flex flex-col animate-slide-in overflow-hidden">
      <div class="shrink-0 border-b border-slate-100">
        <div class="h-1 w-full bg-amber-400 rounded-t-2xl"></div>
        <div class="px-6 pt-5 pb-4 flex items-center justify-between">
          <h2 class="text-base font-display font-bold text-blue-900">Edit Task</h2>
          <button onclick="toggleModal('editTaskModal')" class="w-8 h-8 rounded-lg bg-slate-100 hover:bg-slate-200 flex items-center justify-center text-slate-500 transition-all text-lg leading-none">×</button>
        </div>
      </div>
      <div class="flex-1 overflow-y-auto modal-scroll">
        <form method="POST" action="" id="editTaskForm" class="px-6 py-5 space-y-4">
          @csrf @method('PUT')
          <input type="hidden" name="_form" value="edit_task">
          <input type="hidden" name="_target_id" id="editTaskTargetId" value="">
          @if($errors->any() && old('_form') === 'edit_task')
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
          <div><label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Task Description <span class="text-red-500">*</span></label><textarea name="description" id="editDescription" required maxlength="5000" rows="3" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-slate-800 focus:outline-none focus:border-blue-500 transition-all text-sm resize-none"></textarea></div>
          <div><label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Status</label><select name="status" id="editStatus" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-slate-700 focus:outline-none focus:border-blue-500 transition-all text-sm"><option value="1">Pending</option><option value="2">In Progress</option><option value="3">Done</option><option value="4">Archived</option></select></div>
          <div class="grid grid-cols-2 gap-3">
            <div><label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Due Date</label><input type="date" name="due_date" id="editDueDate" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-slate-800 focus:outline-none focus:border-blue-500 transition-all text-sm"></div>
            <div><label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Due Time</label><input type="time" name="due_time" id="editDueTime" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-slate-800 focus:outline-none focus:border-blue-500 transition-all text-sm"></div>
          </div>
          <div><label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Assigned IT Personnel</label><select name="assigned_to" id="editAssignedTo" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-slate-700 focus:outline-none focus:border-blue-500 transition-all text-sm">@foreach($technicians as $tech)<option value="{{ $tech->id }}">{{ $tech->profile?->fullname ?? $tech->username }}</option>@endforeach</select></div>
          <div class="flex flex-col sm:flex-row gap-3 pt-2 border-t border-slate-100">
            <button type="submit" class="flex-1 flex items-center justify-center gap-2 bg-amber-500 hover:bg-amber-600 py-2.5 rounded-xl font-semibold text-sm text-white transition-all"><i class="fas fa-floppy-disk text-xs"></i> Save Changes</button>
            <button type="button" onclick="toggleModal('editTaskModal')" class="sm:px-6 bg-slate-100 hover:bg-slate-200 border border-slate-200 py-2.5 rounded-xl text-sm font-medium text-slate-600 transition-all">Cancel</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  {{-- Delete Task Modal --}}
  <div id="deleteTaskModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/40 backdrop-blur-sm">
    <div class="bg-white border border-slate-200 rounded-2xl shadow-2xl max-w-sm w-full mx-4 p-8 animate-slide-in">
      <div class="w-14 h-14 rounded-2xl bg-red-50 border border-red-200 flex items-center justify-center mx-auto mb-4"><i class="fas fa-trash text-red-500 text-xl"></i></div>
      <h2 class="text-xl font-display font-bold text-center text-slate-800 mb-2">Delete Task?</h2>
      <p class="text-slate-400 text-center mb-2 text-sm">This action cannot be undone:</p>
      <p id="deleteTaskLabel" class="text-slate-700 text-center text-sm font-semibold mb-6 px-2 line-clamp-2"></p>
      <div class="flex flex-col sm:flex-row gap-3">
        <button onclick="toggleModal('deleteTaskModal')" class="flex-1 py-2.5 bg-slate-100 hover:bg-slate-200 border border-slate-200 rounded-xl font-medium text-sm text-slate-600 transition-all">Cancel</button>
        <form method="POST" action="" id="deleteTaskForm" class="flex-1">@csrf @method('DELETE')<button type="submit" class="w-full py-2.5 bg-red-600 hover:bg-red-500 rounded-xl font-medium text-sm text-white shadow transition-all">Delete Task</button></form>
      </div>
    </div>
  </div>
  @endif

  @include('partials.nav-logout-script')
  <script>
    function toggleModal(id) {
      const el = document.getElementById(id);
      el.classList.toggle('hidden');
      el.classList.toggle('flex');
    }

    // ========== VIEW TASK DETAILS ==========
    function openViewTaskModal(id, description, status, dueDate, dueTime, assignedTo, assignedBy, createdAt) {
      document.getElementById('vtDescription').textContent = description;
      document.getElementById('vtDueDate').textContent     = dueDate;
      document.getElementById('vtDueTime').textContent     = dueTime;
      document.getElementById('vtAssignedTo').textContent  = assignedTo;
      document.getElementById('vtAssignedBy').textContent  = assignedBy;
      document.getElementById('vtCreatedAt').textContent   = createdAt ? 'Created on ' + createdAt : '';

      const statusMap = {
        1: { label:'Pending',     cls:'text-amber-600' },
        2: { label:'In Progress', cls:'text-blue-600' },
        3: { label:'Done',        cls:'text-emerald-600' },
        4: { label:'Archived',    cls:'text-slate-500' },
      };
      const s = statusMap[status] ?? statusMap[1];
      const el = document.getElementById('vtStatus');
      el.textContent = s.label;
      el.className   = 'text-sm font-semibold ' + s.cls;

      toggleModal('viewTaskModal');
    }

    // ========== VIEW TICKET DETAILS (with attachments) ==========
    function openViewTicketModal(id, number, subject, type, description, status, date, time, attachments, submitter, dept, assignedName, assignedAt, resolvedAt) {
      document.getElementById('vtkTicketNumber').textContent = 'Ticket #' + number;
      document.getElementById('vtkSubject').textContent      = subject;
      document.getElementById('vtkTypeBadge').textContent    = 'Type: ' + type;
      document.getElementById('vtkDescription').textContent  = description;
      document.getElementById('vtkDate').textContent         = date;
      document.getElementById('vtkTime').textContent         = time;
      document.getElementById('vtkSubmitter').textContent    = submitter;
      document.getElementById('vtkDepartment').textContent   = dept;
      document.getElementById('vtkAssigned').textContent     = assignedName || 'Not yet assigned';
      document.getElementById('vtkAssignedAt').textContent   = assignedAt ? 'Assigned on ' + assignedAt : '';

      const statusMap = {
        1: { label:'Pending',  cls:'bg-amber-50 text-amber-600 border border-amber-200' },
        2: { label:'Resolved', cls:'bg-emerald-50 text-emerald-600 border border-emerald-200' },
        3: { label:'Archived', cls:'bg-slate-100 text-slate-500 border border-slate-200' },
      };
      const s = statusMap[status] ?? statusMap[1];
      const badge = document.getElementById('vtkStatusBadge');
      badge.textContent = s.label;
      badge.className   = 'px-2.5 py-0.5 rounded-md text-xs font-mono font-semibold ml-auto ' + s.cls;

      const resolvedSection = document.getElementById('vtkResolvedSection');
      if (resolvedAt) { resolvedSection.classList.remove('hidden'); document.getElementById('vtkResolvedAt').textContent = resolvedAt; }
      else { resolvedSection.classList.add('hidden'); }

      const section = document.getElementById('vtkAttachmentsSection');
      const list    = document.getElementById('vtkAttachmentsList');
      list.innerHTML = '';
      if (attachments && attachments.length > 0) {
        section.classList.remove('hidden');
        attachments.forEach(path => {
          const filename = path.split('/').pop();
          const ext      = filename.split('.').pop().toLowerCase();
          const isImg    = ['jpg','jpeg','png'].includes(ext);
          const icon     = isImg ? 'fa-image text-blue-500' : 'fa-file-pdf text-red-500';
          const url      = '{{ url("/tickets/attachments") }}/' + filename;
          list.innerHTML += `<a href="${url}" target="_blank" class="inline-flex items-center gap-1.5 text-xs bg-white hover:bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 transition-all text-slate-600"><i class="fas ${icon} text-[10px]"></i><span class="max-w-[140px] truncate">${filename}</span></a>`;
        });
      } else { section.classList.add('hidden'); }

      toggleModal('viewTicketModal');
    }

    @if($isSuper)
    // ========== SUPERADMIN: EDIT / DELETE ==========
    function openEditModal(id, description, status, dueDate, dueTime, assignedTo) {
      document.getElementById('editTaskForm').action       = '{{ url("/tasks") }}/' + id;
      document.getElementById('editTaskTargetId').value   = id;
      document.getElementById('editDescription').value = description;
      document.getElementById('editStatus').value      = status;
      document.getElementById('editDueDate').value     = dueDate;
      document.getElementById('editDueTime').value     = dueTime;
      document.getElementById('editAssignedTo').value  = assignedTo;
      toggleModal('editTaskModal');
    }
    function openDeleteModal(id, description) {
      document.getElementById('deleteTaskForm').action       = '{{ url("/tasks") }}/' + id;
      document.getElementById('deleteTaskLabel').textContent = description;
      toggleModal('deleteTaskModal');
    }
    @endif

    // Close on backdrop
    ['viewTaskModal','viewTicketModal','newTaskModal','editTaskModal','deleteTaskModal','logoutModal'].forEach(id => {
      document.getElementById(id)?.addEventListener('click', e => {
        if (e.target === document.getElementById(id)) toggleModal(id);
      });
    });

    // Long polling
    @php $initialHash = md5($tasks->toJson() . $assignedTickets->toJson()); @endphp
    let lastTaskHash = '{{ $initialHash }}';
    async function pollTasks() {
      try {
        const res  = await fetch('{{ route("tasks.poll") }}');
        const data = await res.json();
        if (data.hash !== lastTaskHash) {
          lastTaskHash = data.hash;
          const r = await fetch('{{ route("tasks.poll") }}?render=1');
          const d = await r.json();
          if (d.html) {
            document.getElementById('tasksList').innerHTML = d.html;
            filterTasks();
          }
        }
      } catch(e) { console.error(e); }
      setTimeout(pollTasks, 8000);
    }
    pollTasks();

    document.addEventListener('DOMContentLoaded', function() {
      @if(old('_form') === 'new_task' && $errors->any())
        toggleModal('newTaskModal');
      @elseif(old('_form') === 'edit_task' && $errors->any())
        document.getElementById('editTaskForm').action      = '{{ url("/tasks") }}/{{ old("_target_id") }}';
        document.getElementById('editTaskTargetId').value   = '{{ old("_target_id") }}';
        document.getElementById('editDescription').value   = @json(old('description', ''));
        document.getElementById('editStatus').value        = '{{ old("status", "1") }}';
        document.getElementById('editDueDate').value       = '{{ old("due_date", "") }}';
        document.getElementById('editDueTime').value       = '{{ old("due_time", "") }}';
        document.getElementById('editAssignedTo').value    = '{{ old("assigned_to", "") }}';
        toggleModal('editTaskModal');
      @endif
    });

    // ========== CLIENT-SIDE SEARCH + FILTER ==========
    function filterTasks() {
      const q      = (document.getElementById('taskSearch')?.value || '').toLowerCase().trim();
      const filter = (document.getElementById('taskFilter')?.value || 'all');
      const rows   = document.querySelectorAll('.task-item');
      rows.forEach(row => {
        const text   = (row.dataset.text   || '').toLowerCase();
        const type   = (row.dataset.type   || '');
        const status = (row.dataset.status || '');

        const matchSearch = !q || text.includes(q);
        let   matchFilter = filter === 'all';
        if (!matchFilter) {
          if (filter === 'ticket')         matchFilter = type === 'ticket';
          else if (filter === 'pending')    matchFilter = type === 'task' && status === '1';
          else if (filter === 'inprogress') matchFilter = type === 'task' && status === '2';
          else if (filter === 'done')       matchFilter = type === 'task' && status === '3';
        }

        row.style.display = matchSearch && matchFilter ? '' : 'none';
      });
    }
  </script>
</body>
</html>