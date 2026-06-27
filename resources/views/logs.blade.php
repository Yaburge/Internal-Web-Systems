<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover"/>
  <title>PRO 8 ITMS - Audit Logs</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
  <link href="https://fonts.googleapis.com/css2?family=Roboto+Mono:wght@400;500&family=Nunito:wght@600;700;800&family=Open+Sans:wght@300;400;500&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="{{ asset('css/app.css') }}">
  <style>
    input, select { font-size: 16px !important; }
    @media (min-width: 640px) { input, select { font-size: 14px !important; } }
    button, a { -webkit-tap-highlight-color: transparent; }
    .log-row:hover { background: #f8fafc; }
    .logs-desktop { display: none; }
    .logs-mobile  { display: block; }
    @media (min-width: 768px) {
      .logs-desktop { display: block; }
      .logs-mobile  { display: none; }
    }
  </style>
</head>
<body class="bg-surface text-slate-800 min-h-screen font-body antialiased">

  @include('partials.nav')

  <main class="pt-16 sm:pt-24 pb-24 md:pb-16 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto">

    <!-- Page Header -->
    <div class="mb-6 mt-4 sm:mt-0 animate-fade-up">
      <p class="text-xs font-mono text-blue-500 tracking-widest uppercase mb-1">SuperAdmin</p>
      <h1 class="text-2xl sm:text-3xl lg:text-4xl font-display font-bold text-blue-900">Audit Logs</h1>
      <p class="text-slate-400 mt-1 text-sm font-mono">{{ now()->format('l, F j, Y') }} · {{ number_format($total) }} total entries</p>
    </div>

    <!-- Stats Row -->
    @php
      $authCount    = \App\Models\Log::where('action','like','[AUTH]%')->count();
      $profileCount = \App\Models\Log::where('action','like','[PROFILE]%')->count();
      $eventCount   = \App\Models\Log::where('action','like','[EVENT]%')->count();
      $ticketCount  = \App\Models\Log::where('action','like','[TICKET]%')->count();
      $taskCount    = \App\Models\Log::where('action','like','[TASK]%')->count();
      $chatCount    = \App\Models\Log::where('action','like','[CHAT]%')->count();
      $usersCount   = \App\Models\Log::where('action','like','[USERS]%')->count();
    @endphp
    <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-2 sm:gap-3 mb-6 animate-fade-up" style="animation-delay:.05s">
      <div class="bg-white border border-blue-100 rounded-2xl p-3 shadow-sm text-center">
        <p class="text-[10px] font-mono text-slate-400 uppercase mb-1">Auth</p>
        <p class="text-xl font-display font-bold text-blue-700">{{ number_format($authCount) }}</p>
      </div>
      <div class="bg-white border border-purple-100 rounded-2xl p-3 shadow-sm text-center">
        <p class="text-[10px] font-mono text-slate-400 uppercase mb-1">Profile</p>
        <p class="text-xl font-display font-bold text-purple-600">{{ number_format($profileCount) }}</p>
      </div>
      <div class="bg-white border border-emerald-100 rounded-2xl p-3 shadow-sm text-center">
        <p class="text-[10px] font-mono text-slate-400 uppercase mb-1">Events</p>
        <p class="text-xl font-display font-bold text-emerald-600">{{ number_format($eventCount) }}</p>
      </div>
      <div class="bg-white border border-orange-100 rounded-2xl p-3 shadow-sm text-center">
        <p class="text-[10px] font-mono text-slate-400 uppercase mb-1">Tickets</p>
        <p class="text-xl font-display font-bold text-orange-500">{{ number_format($ticketCount) }}</p>
      </div>
      <div class="bg-white border border-cyan-100 rounded-2xl p-3 shadow-sm text-center">
        <p class="text-[10px] font-mono text-slate-400 uppercase mb-1">Tasks</p>
        <p class="text-xl font-display font-bold text-cyan-600">{{ number_format($taskCount) }}</p>
      </div>
      <div class="bg-white border border-pink-100 rounded-2xl p-3 shadow-sm text-center">
        <p class="text-[10px] font-mono text-slate-400 uppercase mb-1">Chat</p>
        <p class="text-xl font-display font-bold text-pink-500">{{ number_format($chatCount) }}</p>
      </div>
      <div class="bg-white border border-slate-100 rounded-2xl p-3 shadow-sm text-center">
        <p class="text-[10px] font-mono text-slate-400 uppercase mb-1">Users</p>
        <p class="text-xl font-display font-bold text-slate-600">{{ number_format($usersCount) }}</p>
      </div>
    </div>

    <!-- Filter Bar -->
    <form method="GET" action="{{ route('logs.index') }}" class="mb-4 bg-white border border-slate-200 rounded-2xl p-3 sm:p-4 flex flex-col sm:flex-row sm:items-center gap-3 animate-fade-up shadow-sm" style="animation-delay:.08s">
      <div class="relative flex-1">
        <i class="fas fa-search absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search logs…"
               class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-9 pr-4 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:border-blue-400 focus:ring-1 focus:ring-blue-400/30 transition-all"/>
      </div>
      <select name="module" class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-sm text-slate-600 focus:outline-none focus:border-blue-400 transition-all w-full sm:w-auto">
        <option value="all" @selected(request('module','all')==='all')>All Modules</option>
        <option value="auth"    @selected(request('module')==='auth')>Auth</option>
        <option value="profile" @selected(request('module')==='profile')>Profile</option>
        <option value="event"   @selected(request('module')==='event')>Events</option>
        <option value="ticket"  @selected(request('module')==='ticket')>Tickets</option>
        <option value="task"    @selected(request('module')==='task')>Tasks</option>
        <option value="chat"    @selected(request('module')==='chat')>Chat</option>
        <option value="users"   @selected(request('module')==='users')>Users</option>
      </select>
      <input type="date" name="date_from" value="{{ request('date_from') }}"
             class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-sm text-slate-600 focus:outline-none focus:border-blue-400 transition-all w-full sm:w-auto"/>
      <input type="date" name="date_to" value="{{ request('date_to') }}"
             class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-sm text-slate-600 focus:outline-none focus:border-blue-400 transition-all w-full sm:w-auto"/>
      <button type="submit" class="flex items-center justify-center gap-1.5 px-4 py-2.5 bg-blue-600 hover:bg-blue-700 rounded-xl text-sm font-semibold text-white transition-all shadow w-full sm:w-auto">
        <i class="fas fa-filter text-xs"></i> Filter
      </button>
      @if(request()->hasAny(['search','module','date_from','date_to']))
      <a href="{{ route('logs.index') }}" class="flex items-center justify-center gap-1.5 px-4 py-2.5 bg-slate-100 hover:bg-slate-200 border border-slate-200 rounded-xl text-sm font-semibold text-slate-600 transition-all w-full sm:w-auto">
        <i class="fas fa-xmark text-xs"></i> Clear
      </a>
      @endif
    </form>

    <!-- Logs Table -->
    <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden animate-fade-up" style="animation-delay:.1s">
      <div class="flex items-center gap-2 px-4 sm:px-6 py-4 border-b border-slate-200">
        <div class="w-8 h-8 rounded-lg bg-blue-50 border border-blue-100 flex items-center justify-center">
          <i class="fas fa-scroll text-blue-600 text-sm"></i>
        </div>
        <h2 class="font-display font-bold text-blue-900">Activity Log</h2>
        <span class="text-xs font-mono text-slate-400">{{ number_format($logs->total()) }} record{{ $logs->total() !== 1 ? 's' : '' }}</span>
        @if(request()->hasAny(['search','module','date_from','date_to']))
        <span class="text-[10px] font-mono text-blue-500 bg-blue-50 border border-blue-200 px-2 py-0.5 rounded-full">filtered</span>
        @endif
      </div>

      @if($logs->isEmpty())
      <div class="flex flex-col items-center justify-center py-16 text-center">
        <div class="w-12 h-12 rounded-2xl bg-slate-100 border border-slate-200 flex items-center justify-center mb-3">
          <i class="fas fa-scroll text-slate-300 text-lg"></i>
        </div>
        <p class="text-sm font-medium text-slate-400">No log entries found</p>
        <p class="text-xs text-slate-300 mt-0.5">Try adjusting your filters</p>
      </div>
      @else

      <!-- Desktop Table -->
      <div class="logs-desktop overflow-x-auto">
        <table class="w-full text-sm">
          <thead>
            <tr class="border-b border-slate-100 bg-slate-50/60">
              <th class="px-5 py-3 text-left text-[11px] font-semibold text-slate-400 uppercase tracking-wider w-40">Timestamp</th>
              <th class="px-5 py-3 text-left text-[11px] font-semibold text-slate-400 uppercase tracking-wider w-44">User</th>
              <th class="px-5 py-3 text-left text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Action</th>
              <th class="px-5 py-3 text-left text-[11px] font-semibold text-slate-400 uppercase tracking-wider w-28">IP Address</th>
              <th class="px-5 py-3 text-left text-[11px] font-semibold text-slate-400 uppercase tracking-wider w-28">Browser</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            @foreach($logs as $log)
            @php
              preg_match('/^\[([A-Z]+)\]/', $log->action, $m);
              $mod    = $m[1] ?? '';
              $detail = preg_replace('/^\[[A-Z]+\]\s*/', '', $log->action);
              $modCfg = [
                'AUTH'    => ['bg-blue-50 text-blue-600 border-blue-200',    'fa-shield-halved'],
                'PROFILE' => ['bg-purple-50 text-purple-600 border-purple-200', 'fa-user-pen'],
                'EVENT'   => ['bg-emerald-50 text-emerald-600 border-emerald-200', 'fa-calendar-days'],
                'TICKET'  => ['bg-orange-50 text-orange-600 border-orange-200', 'fa-ticket'],
                'TASK'    => ['bg-cyan-50 text-cyan-600 border-cyan-200',     'fa-list-check'],
                'CHAT'    => ['bg-pink-50 text-pink-600 border-pink-200',     'fa-comments'],
                'USERS'   => ['bg-slate-100 text-slate-600 border-slate-200', 'fa-users'],
              ];
              $cfg = $modCfg[$mod] ?? ['bg-slate-100 text-slate-500 border-slate-200', 'fa-circle-dot'];
              // Parse browser from user agent
              $ua = $log->user_agent ?? '';
              if (str_contains($ua, 'Edg/'))         $browser = 'Edge';
              elseif (str_contains($ua, 'OPR/'))     $browser = 'Opera';
              elseif (str_contains($ua, 'Firefox/')) $browser = 'Firefox';
              elseif (str_contains($ua, 'Chrome/'))  $browser = 'Chrome';
              elseif (str_contains($ua, 'Safari/'))  $browser = 'Safari';
              else                                    $browser = 'Unknown';
            @endphp
            <tr class="log-row transition-colors">
              <td class="px-5 py-3.5 align-top">
                <p class="text-xs font-mono text-slate-600 whitespace-nowrap">{{ $log->created_at->format('M j, Y') }}</p>
                <p class="text-[10px] font-mono text-slate-400 mt-0.5">{{ $log->created_at->format('g:i:s A') }}</p>
              </td>
              <td class="px-5 py-3.5 align-top">
                @if($log->user)
                <p class="text-xs font-semibold text-slate-700 leading-tight">{{ $log->user->profile->fullname ?? $log->user->username }}</p>
                <p class="text-[10px] font-mono text-slate-400 mt-0.5 uppercase">{{ $log->user->usertype->name ?? '' }}</p>
                @else
                <span class="text-xs text-slate-400 italic">System</span>
                @endif
              </td>
              <td class="px-5 py-3.5 align-top">
                <div class="flex items-start gap-2">
                  @if($mod)
                  <span class="mt-0.5 inline-flex items-center gap-1 text-[10px] font-bold border px-1.5 py-0.5 rounded-md shrink-0 {{ $cfg[0] }}">
                    <i class="fas {{ $cfg[1] }} text-[9px]"></i>{{ $mod }}
                  </span>
                  @endif
                  <span class="text-xs text-slate-700 leading-relaxed">{{ $detail ?: $log->action }}</span>
                </div>
              </td>
              <td class="px-5 py-3.5 align-top">
                <span class="text-xs font-mono text-slate-500">{{ $log->ip_address ?? '—' }}</span>
              </td>
              <td class="px-5 py-3.5 align-top">
                <span class="text-xs text-slate-500">{{ $browser }}</span>
              </td>
            </tr>
            @endforeach
          </tbody>
        </table>
      </div>

      <!-- Mobile Cards -->
      <div class="logs-mobile divide-y divide-slate-100">
        @foreach($logs as $log)
        @php
          preg_match('/^\[([A-Z]+)\]/', $log->action, $m);
          $mod    = $m[1] ?? '';
          $detail = preg_replace('/^\[[A-Z]+\]\s*/', '', $log->action);
          $modCfg = [
            'AUTH'    => ['bg-blue-50 text-blue-600 border-blue-200',    'fa-shield-halved'],
            'PROFILE' => ['bg-purple-50 text-purple-600 border-purple-200', 'fa-user-pen'],
            'EVENT'   => ['bg-emerald-50 text-emerald-600 border-emerald-200', 'fa-calendar-days'],
            'TICKET'  => ['bg-orange-50 text-orange-600 border-orange-200', 'fa-ticket'],
            'TASK'    => ['bg-cyan-50 text-cyan-600 border-cyan-200',     'fa-list-check'],
            'CHAT'    => ['bg-pink-50 text-pink-600 border-pink-200',     'fa-comments'],
            'USERS'   => ['bg-slate-100 text-slate-600 border-slate-200', 'fa-users'],
          ];
          $cfg = $modCfg[$mod] ?? ['bg-slate-100 text-slate-500 border-slate-200', 'fa-circle-dot'];
        @endphp
        <div class="px-4 py-3">
          <div class="flex items-center justify-between mb-1.5">
            <div class="flex items-center gap-2">
              @if($mod)
              <span class="inline-flex items-center gap-1 text-[10px] font-bold border px-1.5 py-0.5 rounded-md {{ $cfg[0] }}">
                <i class="fas {{ $cfg[1] }} text-[9px]"></i>{{ $mod }}
              </span>
              @endif
              @if($log->user)
              <span class="text-xs font-semibold text-slate-700">{{ $log->user->profile->fullname ?? $log->user->username }}</span>
              <span class="text-[10px] font-mono text-slate-400 uppercase">{{ $log->user->usertype->name ?? '' }}</span>
              @endif
            </div>
            <span class="text-[10px] font-mono text-slate-400">{{ $log->created_at->format('M j, g:i A') }}</span>
          </div>
          <p class="text-xs text-slate-700">{{ $detail ?: $log->action }}</p>
          @if($log->ip_address)
          <p class="text-[10px] font-mono text-slate-400 mt-1">{{ $log->ip_address }}</p>
          @endif
        </div>
        @endforeach
      </div>

      @endif

      <!-- Pagination -->
      @if($logs->hasPages())
      <div class="px-4 sm:px-6 py-4 border-t border-slate-100 bg-slate-50/50">
        <div class="flex items-center justify-between gap-4">
          <p class="text-xs font-mono text-slate-400">
            Showing {{ $logs->firstItem() }}–{{ $logs->lastItem() }} of {{ number_format($logs->total()) }}
          </p>
          <div class="flex items-center gap-1">
            @if($logs->onFirstPage())
            <span class="px-3 py-1.5 text-xs font-medium text-slate-300 bg-slate-50 border border-slate-200 rounded-lg cursor-not-allowed">← Prev</span>
            @else
            <a href="{{ $logs->previousPageUrl() }}" class="px-3 py-1.5 text-xs font-medium text-slate-600 bg-white hover:bg-slate-50 border border-slate-200 rounded-lg transition-all">← Prev</a>
            @endif

            @foreach($logs->getUrlRange(max(1,$logs->currentPage()-2), min($logs->lastPage(),$logs->currentPage()+2)) as $page => $url)
            @if($page == $logs->currentPage())
            <span class="px-3 py-1.5 text-xs font-bold text-white bg-blue-600 border border-blue-600 rounded-lg">{{ $page }}</span>
            @else
            <a href="{{ $url }}" class="px-3 py-1.5 text-xs font-medium text-slate-600 bg-white hover:bg-slate-50 border border-slate-200 rounded-lg transition-all">{{ $page }}</a>
            @endif
            @endforeach

            @if($logs->hasMorePages())
            <a href="{{ $logs->nextPageUrl() }}" class="px-3 py-1.5 text-xs font-medium text-slate-600 bg-white hover:bg-slate-50 border border-slate-200 rounded-lg transition-all">Next →</a>
            @else
            <span class="px-3 py-1.5 text-xs font-medium text-slate-300 bg-slate-50 border border-slate-200 rounded-lg cursor-not-allowed">Next →</span>
            @endif
          </div>
        </div>
      </div>
      @endif

    </div>

  </main>

  @include('partials.nav-logout-script')
</body>
</html>
