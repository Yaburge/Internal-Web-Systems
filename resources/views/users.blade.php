<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover"/>
  <title>PRO 8 ITMS - Users</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
  <link href="https://fonts.googleapis.com/css2?family=Roboto+Mono:wght@400;500&family=Nunito:wght@600;700;800&family=Open+Sans:wght@300;400;500&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="{{ asset('css/app.css') }}">
  <style>
    input, select, textarea { font-size: 16px !important; }
    @media (min-width: 640px) { input, select, textarea { font-size: 14px !important; } }
    button, a { -webkit-tap-highlight-color: transparent; touch-action: manipulation; }
  </style>
</head>
<body class="bg-surface text-slate-800 min-h-screen min-h-[100dvh] font-body antialiased">

  @include('partials.nav')

  <main class="pt-16 sm:pt-24 pb-24 md:pb-16 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto">

    @if(session('success'))
    <div class="mb-4 bg-emerald-50 border border-emerald-200 rounded-xl px-4 py-3 flex items-center gap-3 animate-fade-up">
      <i class="fas fa-circle-check text-emerald-500"></i>
      <p class="text-sm text-emerald-700">{{ session('success') }}</p>
    </div>
    @endif


    <!-- Page Header -->
    <div class="mb-6 sm:mb-10 mt-4 sm:mt-0 animate-fade-up">
      <p class="text-xs font-mono text-blue-500 tracking-widest uppercase mb-1">Administration</p>
      <h1 class="text-2xl sm:text-3xl lg:text-4xl font-display font-bold text-blue-900">Users</h1>
      <p class="text-slate-400 mt-1 text-sm font-mono">{{ now()->format('l, F j, Y') }}</p>
    </div>

    <!-- Search & Filter -->
    <div class="mb-4 sm:mb-6 bg-white border border-slate-200 rounded-2xl p-3 sm:p-4 flex flex-col sm:flex-row sm:items-center gap-3 animate-fade-up shadow-sm" style="animation-delay:0.05s">
      <div class="relative flex-1">
        <i class="fas fa-search absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
        <input type="text" id="searchInput" placeholder="Search by name, username or role..." oninput="filterUsers()"
               class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-9 pr-4 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:border-blue-400 focus:ring-1 focus:ring-blue-400/30 transition-all" />
      </div>
      <select id="roleFilter" onchange="filterUsers()" class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-sm text-slate-600 focus:outline-none focus:border-blue-400 transition-all w-full sm:w-auto">
        <option value="all">All Roles</option>
        @foreach($usertypes as $type)
          <option value="{{ $type->id }}">{{ $type->name }}</option>
        @endforeach
      </select>
      <select id="statusFilter" onchange="filterUsers()" class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-sm text-slate-600 focus:outline-none focus:border-blue-400 transition-all w-full sm:w-auto">
        <option value="all">All Status</option>
        <option value="active">Active</option>
        <option value="blocked">Blocked</option>
      </select>
    </div>

    <!-- Users Table -->
    <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden animate-fade-up" style="animation-delay:0.1s">
      <div class="flex items-center gap-2 px-4 sm:px-6 py-4 border-b border-slate-200">
        <div class="w-8 h-8 rounded-lg bg-blue-50 border border-blue-100 flex items-center justify-center">
          <i class="fas fa-users text-blue-600 text-sm"></i>
        </div>
        <h2 class="font-display font-bold text-blue-900">All Users</h2>
        <span class="text-xs font-mono text-slate-400">{{ $users->count() }} user{{ $users->count() !== 1 ? 's' : '' }}</span>
        <div class="ml-auto">
          <button onclick="toggleModal('addUserModal')"
            class="flex items-center gap-1.5 px-3 py-1.5 bg-blue-600 hover:bg-blue-700 rounded-lg text-xs font-semibold text-white transition-all shadow">
            <i class="fas fa-user-plus text-[10px]"></i> Add User
          </button>
        </div>
      </div>

      <!-- Desktop Table -->
      <div class="hidden sm:block overflow-x-auto">
        <table class="w-full text-sm">
          <thead>
            <tr class="border-b border-slate-200 bg-slate-50">
              <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">User</th>
              <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Username</th>
              <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Role</th>
              <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Department</th>
              <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Status</th>
              <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Joined</th>
              <th class="px-6 py-3 text-right text-xs font-semibold text-slate-500 uppercase tracking-wider">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            @foreach($users as $u)
            @php
              $isBlocked = $u->isBlocked();
              $isSelf    = $u->id === Auth::id();
              $initials  = strtoupper(collect(explode(' ', $u->profile->fullname ?? $u->username))->map(fn($w) => substr($w, 0, 1))->take(2)->join(''));
              $colors    = ['from-blue-500 to-indigo-600','from-violet-500 to-purple-600','from-emerald-500 to-teal-600','from-rose-500 to-pink-600','from-amber-500 to-orange-600','from-cyan-500 to-sky-600'];
              $color     = $colors[$u->id % count($colors)];
              $roleCls   = match($u->usertype_id) {
                1 => 'bg-red-50 text-red-600 border-red-200',
                2 => 'bg-blue-50 text-blue-600 border-blue-200',
                4 => 'bg-purple-50 text-purple-600 border-purple-200',
                5 => 'bg-violet-50 text-violet-600 border-violet-200',
                default => 'bg-slate-100 text-slate-600 border-slate-200',
              };
            @endphp
            <tr class="user-row hover:bg-slate-50 transition-colors {{ $isBlocked ? 'opacity-60' : '' }}"
                data-name="{{ strtolower($u->profile->fullname ?? '') }}"
                data-username="{{ strtolower($u->username) }}"
                data-role="{{ $u->usertype_id }}"
                data-status="{{ $isBlocked ? 'blocked' : 'active' }}">
              <td class="px-6 py-4">
                <div class="flex items-center gap-3">
                  <div class="w-8 h-8 rounded-full bg-gradient-to-br {{ $color }} flex items-center justify-center text-white text-xs font-bold shrink-0">{{ $initials }}</div>
                  <div>
                    <p class="text-sm font-semibold text-slate-800">{{ $u->profile->fullname ?? '—' }}</p>
                    @if($isSelf)<span class="text-[10px] font-mono text-blue-500">You</span>
                    @elseif($isBlocked)<span class="text-[10px] font-mono text-red-500">Blocked</span>
                    @endif
                  </div>
                </div>
              </td>
              <td class="px-6 py-4 text-sm text-slate-500 font-mono">{{ $u->username }}</td>
              <td class="px-6 py-4">
                <span class="text-xs px-2.5 py-1 rounded-lg font-mono border {{ $roleCls }}">{{ $u->usertype->name ?? '—' }}</span>
              </td>
              <td class="px-6 py-4 text-xs font-mono text-slate-400">{{ $u->profile->department ?? '—' }}</td>
              <td class="px-6 py-4">
                <span class="flex items-center gap-1.5 text-xs font-mono {{ $isBlocked ? 'text-red-500' : 'text-emerald-600' }}">
                  <span class="w-1.5 h-1.5 rounded-full {{ $isBlocked ? 'bg-red-400' : 'bg-emerald-400' }}"></span>
                  {{ $isBlocked ? 'Blocked' : 'Active' }}
                </span>
              </td>
              <td class="px-6 py-4 text-xs font-mono text-slate-400">{{ $u->created_at->format('M j, Y') }}</td>
              <td class="px-6 py-4">
                <div class="flex items-center justify-end gap-1.5">
                  @if($isSelf)
                  <span class="text-[10px] font-mono text-slate-400 italic">Your account</span>
                  @elseif($isSuperAdmin)
                  <button onclick="openRoleModal({{ $u->id }},{{ Js::from($u->profile->fullname ?? $u->username) }},{{ $u->usertype_id }})"
                    class="w-8 h-8 rounded-lg bg-blue-50 border border-blue-200 flex items-center justify-center text-blue-600 hover:bg-blue-100 transition-all" title="Change Role">
                    <i class="fas fa-user-shield text-xs"></i>
                  </button>
                  <button onclick="openPasswordModal({{ $u->id }},{{ Js::from($u->profile->fullname ?? $u->username) }})"
                    class="w-8 h-8 rounded-lg bg-amber-50 border border-amber-200 flex items-center justify-center text-amber-500 hover:bg-amber-100 transition-all" title="Change Password">
                    <i class="fas fa-key text-xs"></i>
                  </button>
                  <button onclick="openBlockModal({{ $u->id }},{{ Js::from($u->profile->fullname ?? $u->username) }},{{ $isBlocked ? 'true' : 'false' }})"
                    class="w-8 h-8 rounded-lg flex items-center justify-center border transition-all {{ $isBlocked ? 'bg-emerald-50 text-emerald-600 border-emerald-200 hover:bg-emerald-100' : 'bg-red-50 text-red-500 border-red-200 hover:bg-red-100' }}" title="{{ $isBlocked ? 'Unblock' : 'Block' }}">
                    <i class="fas fa-{{ $isBlocked ? 'lock-open' : 'ban' }} text-xs"></i>
                  </button>
                  @endif
                </div>
              </td>
            </tr>
            @endforeach
          </tbody>
        </table>
      </div>

      <!-- Mobile Card List -->
      <div class="sm:hidden divide-y divide-slate-100">
        @foreach($users as $u)
        @php
          $isBlocked = $u->isBlocked();
          $isSelf    = $u->id === Auth::id();
          $initials  = strtoupper(collect(explode(' ', $u->profile->fullname ?? $u->username))->map(fn($w) => substr($w, 0, 1))->take(2)->join(''));
          $colors    = ['from-blue-500 to-indigo-600','from-violet-500 to-purple-600','from-emerald-500 to-teal-600','from-rose-500 to-pink-600','from-amber-500 to-orange-600','from-cyan-500 to-sky-600'];
          $color     = $colors[$u->id % count($colors)];
          $roleCls   = match($u->usertype_id) {
            1 => 'bg-red-50 text-red-600 border-red-200',
            2 => 'bg-blue-50 text-blue-600 border-blue-200',
            4 => 'bg-purple-50 text-purple-600 border-purple-200',
            5 => 'bg-violet-50 text-violet-600 border-violet-200',
            default => 'bg-slate-100 text-slate-600 border-slate-200',
          };
        @endphp
        <div class="user-row px-4 py-4 flex items-center justify-between gap-3 {{ $isBlocked ? 'opacity-60' : '' }}"
             data-name="{{ strtolower($u->profile->fullname ?? '') }}"
             data-username="{{ strtolower($u->username) }}"
             data-role="{{ $u->usertype_id }}"
             data-status="{{ $isBlocked ? 'blocked' : 'active' }}">
          <div class="flex items-center gap-3 flex-1 min-w-0">
            <div class="w-10 h-10 rounded-full bg-gradient-to-br {{ $color }} flex items-center justify-center text-white text-xs font-bold shrink-0">{{ $initials }}</div>
            <div class="flex-1 min-w-0">
              <p class="text-sm font-semibold text-slate-800 truncate">
                {{ $u->profile->fullname ?? $u->username }}
                @if($isSelf)<span class="text-[10px] font-mono text-blue-500 ml-1">(You)</span>@endif
              </p>
              <p class="text-xs text-slate-400 font-mono truncate">{{ '@' . $u->username }}</p>
              <div class="flex items-center gap-2 mt-1 flex-wrap">
                <span class="text-xs px-2 py-0.5 rounded-lg font-mono border {{ $roleCls }}">{{ $u->usertype->name ?? '—' }}</span>
                <span class="text-xs font-mono {{ $isBlocked ? 'text-red-500' : 'text-emerald-600' }}">{{ $isBlocked ? 'Blocked' : 'Active' }}</span>
                @if($u->profile->department)
                <span class="text-xs font-mono text-slate-400">{{ $u->profile->department }}</span>
                @endif
              </div>
            </div>
          </div>
          @if(!$isSelf && $isSuperAdmin)
          <div class="flex items-center gap-1.5 shrink-0">
            <button onclick="openRoleModal({{ $u->id }},{{ Js::from($u->profile->fullname ?? $u->username) }},{{ $u->usertype_id }})"
              class="w-10 h-10 rounded-lg bg-blue-50 border border-blue-200 flex items-center justify-center text-blue-600 hover:bg-blue-100" title="Change Role">
              <i class="fas fa-user-shield text-sm"></i>
            </button>
            <button onclick="openPasswordModal({{ $u->id }},{{ Js::from($u->profile->fullname ?? $u->username) }})"
              class="w-10 h-10 rounded-lg bg-amber-50 border border-amber-200 flex items-center justify-center text-amber-500 hover:bg-amber-100" title="Change Password">
              <i class="fas fa-key text-sm"></i>
            </button>
            <button onclick="openBlockModal({{ $u->id }},{{ Js::from($u->profile->fullname ?? $u->username) }},{{ $isBlocked ? 'true' : 'false' }})"
              class="w-10 h-10 rounded-lg border flex items-center justify-center {{ $isBlocked ? 'bg-emerald-50 border-emerald-200 text-emerald-600' : 'bg-red-50 border-red-200 text-red-500' }}" title="{{ $isBlocked ? 'Unblock' : 'Block' }}">
              <i class="fas fa-{{ $isBlocked ? 'lock-open' : 'ban' }} text-sm"></i>
            </button>
          </div>
          @endif
        </div>
        @endforeach
      </div>

      <!-- Empty State (shown via JS filter) -->
      <div id="emptyState" class="hidden flex-col items-center justify-center py-12 sm:py-16 text-center">
        <div class="w-12 h-12 rounded-2xl bg-slate-100 border border-slate-200 flex items-center justify-center mb-3">
          <i class="fas fa-users text-slate-400 text-lg"></i>
        </div>
        <p class="text-slate-400 text-sm">No users found matching your search.</p>
      </div>
    </div>
  </main>

  <!-- Add User Modal -->
  <div id="addUserModal" class="fixed inset-0 z-50 hidden items-end sm:items-center justify-center bg-slate-900/40 backdrop-blur-sm">
    <div class="bg-white border border-slate-200 rounded-t-2xl sm:rounded-2xl shadow-2xl w-full sm:max-w-md flex flex-col animate-slide-in" style="padding-bottom: env(safe-area-inset-bottom)">
      <div class="flex items-center justify-between px-4 sm:px-6 py-4 sm:py-5 border-b border-slate-100">
        <div class="w-10 h-1 bg-slate-300 rounded-full absolute left-1/2 -translate-x-1/2 top-3 sm:hidden"></div>
        <div class="flex items-center gap-2 sm:gap-3 mt-3 sm:mt-0">
          <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-blue-50 border border-blue-200 flex items-center justify-center">
            <i class="fas fa-user-plus text-blue-600 text-sm"></i>
          </div>
          <div>
            <h3 class="text-sm sm:text-base font-display font-bold text-slate-900">Add New User</h3>
            <p class="text-xs text-slate-400 mt-0.5">
              @if($isSuperAdmin) Can assign: Admin, IT Personnel, Event Manager, User @else Can assign: User only @endif
            </p>
          </div>
        </div>
        <button onclick="toggleModal('addUserModal')" class="w-8 h-8 rounded-lg bg-slate-100 hover:bg-slate-200 flex items-center justify-center text-slate-500 text-xl leading-none">&times;</button>
      </div>
      <form method="POST" action="{{ route('users.store') }}">
        @csrf
        <input type="hidden" name="_form" value="add_user">
        @if($errors->any() && old('_form') === 'add_user')
        <div class="mx-4 sm:mx-6 mt-4 bg-red-50 border border-red-200 rounded-xl px-4 py-3">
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
        <div class="px-4 sm:px-6 py-4 sm:py-5 space-y-4">
          <div>
            <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Full Name <span class="text-red-400">*</span></label>
            <div class="relative">
              <i class="fas fa-user absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none"></i>
              <input type="text" name="fullname" value="{{ old('fullname') }}" required maxlength="150"
                placeholder="Enter full name"
                class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-9 pr-4 py-3 text-slate-900 placeholder-slate-400 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500/30 transition-all text-sm">
            </div>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Username <span class="text-red-400">*</span></label>
            <div class="relative">
              <i class="fas fa-at absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none"></i>
              <input type="text" name="username" value="{{ old('username') }}" required maxlength="100"
                placeholder="Letters, numbers, underscores only"
                autocorrect="off" autocapitalize="none" spellcheck="false"
                class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-9 pr-4 py-3 text-slate-900 placeholder-slate-400 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500/30 transition-all text-sm">
            </div>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Role <span class="text-red-400">*</span></label>
            <select name="usertype_id" required
              class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-slate-900 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500/30 transition-all text-sm">
              <option value="">Select role...</option>
              @foreach($addableRoles as $role)
                <option value="{{ $role->id }}" {{ old('usertype_id') == $role->id ? 'selected' : '' }}>{{ $role->name }}</option>
              @endforeach
            </select>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Password <span class="text-red-400">*</span></label>
            <div class="relative">
              <i class="fas fa-lock absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none"></i>
              <input type="password" name="password" id="addUserPassword" required
                placeholder="Min 8 chars, upper+lower+number+symbol"
                autocomplete="new-password"
                class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-9 pr-10 py-3 text-slate-900 placeholder-slate-400 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500/30 transition-all text-sm">
              <button type="button" onclick="togglePw('addUserPassword',this)" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 transition-colors w-8 h-8 flex items-center justify-center"><i class="fas fa-eye text-xs"></i></button>
            </div>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Confirm Password <span class="text-red-400">*</span></label>
            <div class="relative">
              <i class="fas fa-lock absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none"></i>
              <input type="password" name="password_confirmation" id="addUserConfirm" required
                placeholder="Confirm password"
                autocomplete="new-password"
                class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-9 pr-10 py-3 text-slate-900 placeholder-slate-400 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500/30 transition-all text-sm">
              <button type="button" onclick="togglePw('addUserConfirm',this)" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 transition-colors w-8 h-8 flex items-center justify-center"><i class="fas fa-eye text-xs"></i></button>
            </div>
          </div>
        </div>
        <div class="px-4 sm:px-6 py-3 sm:py-4 border-t border-slate-100 bg-slate-50 rounded-b-none sm:rounded-b-2xl flex gap-3">
          <button type="submit" class="flex-1 bg-blue-600 hover:bg-blue-700 active:bg-blue-800 py-3 rounded-xl font-semibold text-sm text-white shadow transition-all min-h-[48px]">
            <i class="fas fa-user-plus text-xs mr-1.5"></i> Create User
          </button>
          <button type="button" onclick="toggleModal('addUserModal')" class="flex-1 bg-slate-100 hover:bg-slate-200 border border-slate-200 py-3 rounded-xl text-sm text-slate-600 transition-all min-h-[48px]">Cancel</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Change Password Modal -->
  <div id="passwordModal" class="fixed inset-0 z-50 hidden items-end sm:items-center justify-center bg-slate-900/40 backdrop-blur-sm">
    <div class="bg-white border border-slate-200 rounded-t-2xl sm:rounded-2xl shadow-2xl w-full sm:max-w-sm flex flex-col animate-slide-in" style="padding-bottom: env(safe-area-inset-bottom)">
      <div class="flex items-center justify-between px-4 sm:px-6 py-4 sm:py-5 border-b border-slate-100">
        <div class="w-10 h-1 bg-slate-300 rounded-full absolute left-1/2 -translate-x-1/2 top-3 sm:hidden"></div>
        <div class="flex items-center gap-2 sm:gap-3 mt-3 sm:mt-0">
          <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-amber-50 border border-amber-200 flex items-center justify-center">
            <i class="fas fa-key text-amber-500 text-sm"></i>
          </div>
          <div>
            <h3 class="text-sm sm:text-base font-display font-bold text-slate-900">Change Password</h3>
            <p id="pwModalSubtitle" class="text-xs text-slate-400 mt-0.5"></p>
          </div>
        </div>
        <button onclick="toggleModal('passwordModal')" class="w-8 h-8 rounded-lg bg-slate-100 hover:bg-slate-200 flex items-center justify-center text-slate-500 text-xl leading-none">&times;</button>
      </div>
      <form method="POST" action="" id="passwordForm">
        @csrf @method('PUT')
        <input type="hidden" name="_form" value="change_password">
        <input type="hidden" name="_target_user_id" id="pwTargetUserId" value="">
        @if($errors->any() && old('_form') === 'change_password')
        <div class="mx-4 sm:mx-6 mt-4 bg-red-50 border border-red-200 rounded-xl px-4 py-3">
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
        <div class="px-4 sm:px-6 py-4 sm:py-5 space-y-4">
          <div>
            <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">New Password <span class="text-red-400">*</span></label>
            <div class="relative">
              <i class="fas fa-key absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none"></i>
              <input type="password" name="new_password" id="newPassword"
                class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-9 pr-10 py-3 text-slate-900 placeholder-slate-400 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500/30 transition-all text-sm" placeholder="Enter new password" oninput="updateStrength()">
              <button type="button" onclick="togglePw('newPassword',this)" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 transition-colors w-8 h-8 flex items-center justify-center"><i class="fas fa-eye text-xs"></i></button>
            </div>
            <div class="mt-2">
              <div class="flex items-center justify-between mb-1">
                <span class="text-[10px] text-slate-500 font-mono uppercase tracking-wider">Strength</span>
                <span id="strengthLabel" class="text-[10px] font-mono text-slate-400">—</span>
              </div>
              <div class="flex gap-1">
                <div id="s1" class="h-1 flex-1 rounded-full bg-slate-200 transition-colors"></div>
                <div id="s2" class="h-1 flex-1 rounded-full bg-slate-200 transition-colors"></div>
                <div id="s3" class="h-1 flex-1 rounded-full bg-slate-200 transition-colors"></div>
                <div id="s4" class="h-1 flex-1 rounded-full bg-slate-200 transition-colors"></div>
              </div>
            </div>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Confirm Password <span class="text-red-400">*</span></label>
            <div class="relative">
              <i class="fas fa-key absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none"></i>
              <input type="password" name="new_password_confirmation" id="confirmPassword"
                class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-9 pr-10 py-3 text-slate-900 placeholder-slate-400 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500/30 transition-all text-sm" placeholder="Confirm new password">
              <button type="button" onclick="togglePw('confirmPassword',this)" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 transition-colors w-8 h-8 flex items-center justify-center"><i class="fas fa-eye text-xs"></i></button>
            </div>
          </div>
        </div>
        <div class="px-4 sm:px-6 py-3 sm:py-4 border-t border-slate-100 bg-slate-50 rounded-b-none sm:rounded-b-2xl flex gap-3">
          <button type="submit" class="flex-1 bg-amber-500 hover:bg-amber-600 active:bg-amber-700 py-3 rounded-xl font-semibold text-sm text-white shadow transition-all min-h-[48px]">
            <i class="fas fa-key text-xs mr-1.5"></i> Update Password
          </button>
          <button type="button" onclick="toggleModal('passwordModal')" class="flex-1 bg-slate-100 hover:bg-slate-200 border border-slate-200 py-3 rounded-xl text-sm text-slate-600 transition-all min-h-[48px]">Cancel</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Block/Unblock Modal -->
  <div id="blockModal" class="fixed inset-0 z-50 hidden items-end sm:items-center justify-center bg-slate-900/40 backdrop-blur-sm">
    <div class="bg-white border border-slate-200 rounded-t-2xl sm:rounded-2xl shadow-2xl w-full sm:max-w-sm sm:mx-4 p-6 sm:p-8 animate-slide-in" style="padding-bottom: max(1.5rem, env(safe-area-inset-bottom))">
      <div class="w-10 h-1 bg-slate-300 rounded-full mx-auto mb-4 sm:hidden"></div>
      <div id="blockIcon" class="w-14 h-14 rounded-2xl flex items-center justify-center mx-auto mb-4"></div>
      <h2 id="blockTitle" class="text-xl font-display font-bold text-center text-slate-900 mb-2"></h2>
      <p id="blockDesc" class="text-slate-400 text-center mb-2 text-sm"></p>
      <p id="blockUserName" class="text-slate-900 text-center font-semibold mb-4 text-sm"></p>
      @if($errors->has('block') && old('_form') === 'toggle_block')
      <div class="mb-4 bg-red-50 border border-red-200 rounded-xl px-4 py-3">
        <div class="flex items-center gap-2 mb-1">
          <i class="fas fa-circle-exclamation text-red-500 text-sm"></i>
          <p class="text-sm font-semibold text-red-700">Something went wrong:</p>
        </div>
        <p class="text-xs text-red-600">{{ $errors->first('block') }}</p>
      </div>
      @endif
      <div class="flex gap-3">
        <button onclick="toggleModal('blockModal')" class="flex-1 py-3 bg-slate-100 hover:bg-slate-200 border border-slate-200 rounded-xl font-medium text-sm text-slate-700 transition-all min-h-[48px]">Cancel</button>
        <form method="POST" action="" id="blockForm" class="flex-1">
          @csrf @method('PUT')
          <input type="hidden" name="_form" value="toggle_block">
          <input type="hidden" name="_target_user_id" id="blockTargetUserId" value="">
          <button type="submit" id="blockConfirmBtn" class="w-full py-3 rounded-xl font-medium text-sm text-white shadow-lg transition-all min-h-[48px]"></button>
        </form>
      </div>
    </div>
  </div>

  <!-- Change Role Modal -->
  <div id="roleModal" class="fixed inset-0 z-50 hidden items-end sm:items-center justify-center bg-slate-900/40 backdrop-blur-sm">
    <div class="bg-white border border-slate-200 rounded-t-2xl sm:rounded-2xl shadow-2xl w-full sm:max-w-sm flex flex-col animate-slide-in" style="padding-bottom: env(safe-area-inset-bottom)">
      <div class="flex items-center justify-between px-4 sm:px-6 py-4 sm:py-5 border-b border-slate-100">
        <div class="w-10 h-1 bg-slate-300 rounded-full absolute left-1/2 -translate-x-1/2 top-3 sm:hidden"></div>
        <div class="flex items-center gap-2 sm:gap-3 mt-3 sm:mt-0">
          <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-blue-50 border border-blue-200 flex items-center justify-center">
            <i class="fas fa-user-shield text-blue-600 text-sm"></i>
          </div>
          <div>
            <h3 class="text-sm sm:text-base font-display font-bold text-slate-900">Change Role</h3>
            <p id="roleModalSubtitle" class="text-xs text-slate-400 mt-0.5"></p>
          </div>
        </div>
        <button onclick="toggleModal('roleModal')" class="w-8 h-8 rounded-lg bg-slate-100 hover:bg-slate-200 flex items-center justify-center text-slate-500 text-xl leading-none">&times;</button>
      </div>
      <form method="POST" action="" id="roleForm">
        @csrf @method('PUT')
        <input type="hidden" name="_form" value="change_role">
        <input type="hidden" name="_target_user_id" id="roleTargetUserId" value="">
        @if($errors->any() && old('_form') === 'change_role')
        <div class="mx-4 sm:mx-6 mt-4 bg-red-50 border border-red-200 rounded-xl px-4 py-3">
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
        <div class="px-4 sm:px-6 py-4 sm:py-5">
          <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Select Role <span class="text-red-400">*</span></label>
          <select name="usertype_id" id="roleSelect"
            class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-slate-900 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500/30 transition-all text-sm">
            @foreach($usertypes as $type)
              <option value="{{ $type->id }}">{{ $type->name }}</option>
            @endforeach
          </select>
        </div>
        <div class="px-4 sm:px-6 py-3 sm:py-4 border-t border-slate-100 bg-slate-50 rounded-b-none sm:rounded-b-2xl flex gap-3">
          <button type="submit" class="flex-1 bg-blue-600 hover:bg-blue-700 active:bg-blue-800 py-3 rounded-xl font-semibold text-sm text-white shadow transition-all min-h-[48px]">
            <i class="fas fa-check text-xs mr-1.5"></i> Update Role
          </button>
          <button type="button" onclick="toggleModal('roleModal')" class="flex-1 bg-slate-100 hover:bg-slate-200 border border-slate-200 py-3 rounded-xl text-sm text-slate-600 transition-all min-h-[48px]">Cancel</button>
        </div>
      </form>
    </div>
  </div>

  @include('partials.nav-logout-script')

  <script>
    function toggleModal(id) {
      const el = document.getElementById(id);
      el.classList.toggle('hidden');
      el.classList.toggle('flex');
    }

    function togglePw(inputId, btn) {
      const input = document.getElementById(inputId);
      const isHidden = input.type === 'password';
      input.type = isHidden ? 'text' : 'password';
      btn.innerHTML = `<i class="fas fa-${isHidden ? 'eye-slash' : 'eye'} text-xs"></i>`;
    }

    // ========== PASSWORD MODAL ==========
    function openPasswordModal(id, name) {
      document.getElementById('pwModalSubtitle').textContent = 'For: ' + name;
      document.getElementById('passwordForm').action = '{{ url("/users") }}/' + id + '/password';
      document.getElementById('pwTargetUserId').value = id;
      document.getElementById('newPassword').value = '';
      document.getElementById('confirmPassword').value = '';
      resetStrength();
      toggleModal('passwordModal');
    }

    function updateStrength() {
      const pw = document.getElementById('newPassword').value;
      let score = 0;
      if (pw.length >= 8) score++;
      if (/[A-Z]/.test(pw)) score++;
      if (/[0-9]/.test(pw)) score++;
      if (/[^A-Za-z0-9]/.test(pw)) score++;
      const colors = ['bg-red-500','bg-orange-400','bg-yellow-400','bg-emerald-500'];
      const labels = ['Weak','Fair','Good','Strong'];
      const lblClr = ['text-red-500','text-orange-500','text-yellow-500','text-emerald-600'];
      for (let i = 1; i <= 4; i++) {
        document.getElementById('s'+i).className = `h-1 flex-1 rounded-full transition-colors ${i <= score ? colors[score-1] : 'bg-slate-200'}`;
      }
      const lbl = document.getElementById('strengthLabel');
      if (!pw.length) { lbl.textContent = '—'; lbl.className = 'text-[10px] font-mono text-slate-400'; }
      else { lbl.textContent = labels[score-1] || 'Weak'; lbl.className = `text-[10px] font-mono ${lblClr[score-1] || lblClr[0]}`; }
    }

    function resetStrength() {
      for (let i = 1; i <= 4; i++) document.getElementById('s'+i).className = 'h-1 flex-1 rounded-full bg-slate-200 transition-colors';
      const lbl = document.getElementById('strengthLabel');
      lbl.textContent = '—';
      lbl.className = 'text-[10px] font-mono text-slate-400';
    }

    // ========== BLOCK MODAL ==========
    function openBlockModal(id, name, isBlocked) {
      document.getElementById('blockForm').action = '{{ url("/users") }}/' + id + '/toggle-block';
      document.getElementById('blockTargetUserId').value = id;
      document.getElementById('blockIcon').className = `w-14 h-14 rounded-2xl ${isBlocked ? 'bg-emerald-50 border border-emerald-200' : 'bg-red-50 border border-red-200'} flex items-center justify-center mx-auto mb-4`;
      document.getElementById('blockIcon').innerHTML = `<i class="fas fa-${isBlocked ? 'lock-open' : 'ban'} text-${isBlocked ? 'emerald-600' : 'red-500'} text-xl"></i>`;
      document.getElementById('blockTitle').textContent = isBlocked ? 'Unblock User?' : 'Block User?';
      document.getElementById('blockDesc').textContent = isBlocked ? 'This will restore access for:' : 'This will revoke access for:';
      document.getElementById('blockUserName').textContent = name;
      const btn = document.getElementById('blockConfirmBtn');
      btn.textContent = isBlocked ? 'Yes, Unblock' : 'Yes, Block';
      btn.className = `w-full py-3 rounded-xl font-medium text-sm text-white shadow-lg transition-all min-h-[48px] ${isBlocked ? 'bg-emerald-500 hover:bg-emerald-600 shadow-emerald-100' : 'bg-red-500 hover:bg-red-600 shadow-red-100'}`;
      toggleModal('blockModal');
    }

    // ========== ROLE MODAL ==========
    function openRoleModal(id, name, currentRoleId) {
      document.getElementById('roleModalSubtitle').textContent = 'For: ' + name;
      document.getElementById('roleForm').action = '{{ url("/users") }}/' + id + '/role';
      document.getElementById('roleTargetUserId').value = id;
      document.getElementById('roleSelect').value = currentRoleId;
      toggleModal('roleModal');
    }

    // ========== CLIENT-SIDE SEARCH FILTER ==========
    function filterUsers() {
      const q      = document.getElementById('searchInput').value.toLowerCase();
      const role   = document.getElementById('roleFilter').value;
      const status = document.getElementById('statusFilter').value;
      const rows   = document.querySelectorAll('.user-row');
      let visible  = 0;

      rows.forEach(row => {
        const name     = row.dataset.name || '';
        const username = row.dataset.username || '';
        const rRole    = row.dataset.role;
        const rStatus  = row.dataset.status;

        const matchQ = !q || name.includes(q) || username.includes(q);
        const matchR = role === 'all' || rRole === role;
        const matchS = status === 'all' || rStatus === status;

        if (matchQ && matchR && matchS) {
          row.style.display = '';
          visible++;
        } else {
          row.style.display = 'none';
        }
      });

      const empty = document.getElementById('emptyState');
      if (visible === 0) { empty.classList.remove('hidden'); empty.classList.add('flex'); }
      else { empty.classList.add('hidden'); empty.classList.remove('flex'); }
    }

    // Close modals on backdrop click
    ['addUserModal','passwordModal','blockModal','roleModal','logoutModal'].forEach(id => {
      document.getElementById(id)?.addEventListener('click', e => {
        if (e.target === document.getElementById(id)) toggleModal(id);
      });
    });

    // Re-open the correct modal when a form submission had errors
    @if(old('_form') === 'add_user' && $errors->any())
      toggleModal('addUserModal');
    @elseif(old('_form') === 'change_password' && $errors->any())
      document.getElementById('passwordForm').action = '{{ url("/users") }}/{{ old('_target_user_id') }}/password';
      document.getElementById('pwTargetUserId').value = '{{ old('_target_user_id') }}';
      toggleModal('passwordModal');
    @elseif(old('_form') === 'change_role' && $errors->any())
      document.getElementById('roleForm').action = '{{ url("/users") }}/{{ old('_target_user_id') }}/role';
      document.getElementById('roleTargetUserId').value = '{{ old('_target_user_id') }}';
      document.getElementById('roleSelect').value = '{{ old('usertype_id') }}';
      toggleModal('roleModal');
    @elseif(old('_form') === 'toggle_block' && $errors->has('block'))
      document.getElementById('blockForm').action = '{{ url("/users") }}/{{ old('_target_user_id') }}/toggle-block';
      toggleModal('blockModal');
    @endif
  </script>
</body>
</html>