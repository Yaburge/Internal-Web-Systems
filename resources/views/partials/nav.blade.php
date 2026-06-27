<header class="fixed top-0 left-0 right-0 z-50 bg-white border-b border-blue-100 shadow-sm">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex items-center justify-between h-16">

      <!-- Logo -->
      <div class="flex items-center gap-3">
        <div class="w-9 h-9 rounded-full overflow-hidden shadow">
          <img src="{{ asset('images/logo.png') }}" alt="PRO 8" class="w-full h-full object-cover"/>
        </div>
        <div>
          <span class="text-base font-display font-bold text-blue-900 tracking-tight leading-none">PRO 8</span>
          <p class="text-[10px] font-mono text-blue-400 leading-none mt-0.5">ITMS</p>
        </div>
      </div>

      <!-- Desktop Nav -->
      <nav class="hidden md:flex items-center gap-0.5 text-sm font-medium">
        <a href="{{ route('dashboard') }}"
          class="px-4 py-2 rounded-lg transition-all duration-150 {{ request()->routeIs('dashboard') ? 'text-blue-700 font-semibold bg-blue-50 border border-blue-200' : 'text-slate-500 hover:text-blue-700 hover:bg-blue-50' }}">
          Dashboard
        </a>
        @if(Auth::user()->isSuperAdmin() || Auth::user()->isAdmin() || Auth::user()->isEventManager())
        <a href="{{ route('events.index') }}"
          class="px-4 py-2 rounded-lg transition-all duration-150 {{ request()->routeIs('events.*') ? 'text-blue-700 font-semibold bg-blue-50 border border-blue-200' : 'text-slate-500 hover:text-blue-700 hover:bg-blue-50' }}">
          Events
        </a>
        @endif
        @if(Auth::user()->isSuperAdmin() || Auth::user()->isITPersonnel())
        <a href="{{ route('tasks.index') }}"
          class="px-4 py-2 rounded-lg transition-all duration-150 {{ request()->routeIs('tasks.*') ? 'text-blue-700 font-semibold bg-blue-50 border border-blue-200' : 'text-slate-500 hover:text-blue-700 hover:bg-blue-50' }}">
          Tasks
        </a>
        @endif
        @if(Auth::user()->isSuperAdmin() || Auth::user()->isAdmin())
        <a href="{{ route('tickets.index') }}"
          class="px-4 py-2 rounded-lg transition-all duration-150 {{ request()->routeIs('tickets.*') ? 'text-blue-700 font-semibold bg-blue-50 border border-blue-200' : 'text-slate-500 hover:text-blue-700 hover:bg-blue-50' }}">
          Tickets
        </a>
        @endif
        @if(Auth::user()->canManage())
        <a href="{{ route('users.index') }}"
          class="px-4 py-2 rounded-lg transition-all duration-150 {{ request()->routeIs('users.*') ? 'text-blue-700 font-semibold bg-blue-50 border border-blue-200' : 'text-slate-500 hover:text-blue-700 hover:bg-blue-50' }}">
          Users
        </a>
        @endif
        @if(Auth::user()->isSuperAdmin())
        <a href="{{ route('logs.index') }}"
          class="px-4 py-2 rounded-lg transition-all duration-150 {{ request()->routeIs('logs.*') ? 'text-blue-700 font-semibold bg-blue-50 border border-blue-200' : 'text-slate-500 hover:text-blue-700 hover:bg-blue-50' }}">
          Logs
        </a>
        @endif
        @if(!Auth::user()->isUser())
        <a href="{{ route('chat.index') }}"
          class="px-4 py-2 rounded-lg transition-all duration-150 {{ request()->routeIs('chat.*') ? 'text-blue-700 font-semibold bg-blue-50 border border-blue-200' : 'text-slate-500 hover:text-blue-700 hover:bg-blue-50' }}">
          Messages
        </a>
        @endif
        <a href="{{ route('profile.index') }}"
          class="px-4 py-2 rounded-lg transition-all duration-150 {{ request()->routeIs('profile.*') ? 'text-blue-700 font-semibold bg-blue-50 border border-blue-200' : 'text-slate-500 hover:text-blue-700 hover:bg-blue-50' }}">
          Profile
        </a>
      </nav>

      <!-- Right side: Bell + User + Hamburger -->
      <div class="flex items-center gap-2">

        <!-- Notification Bell -->
        <div class="relative" id="notifWrapper">
          <button onclick="toggleNotifPanel()" class="relative w-9 h-9 rounded-xl bg-slate-100 hover:bg-slate-200 border border-slate-200 flex items-center justify-center text-slate-500 hover:text-blue-600 transition-all" title="Notifications">
            <i class="fas fa-bell text-sm"></i>
            <span id="notifBadge" class="hidden absolute -top-1.5 -right-1.5 min-w-[18px] h-[18px] px-1 items-center justify-center rounded-full bg-red-500 text-white text-[10px] font-bold leading-none shadow-sm animate-pulse"></span>
          </button>

          <!-- Notification Dropdown - responsive -->
          <div id="notifPanel" class="hidden fixed inset-x-0 top-16 mx-2 sm:mx-0 sm:absolute sm:inset-x-auto sm:top-12 sm:right-0 sm:w-96 bg-white border border-slate-200 rounded-2xl shadow-2xl overflow-hidden z-[60]">
            <!-- Header -->
            <div class="flex items-center justify-between px-4 py-3 border-b border-slate-100 bg-slate-50/80">
              <div class="flex items-center gap-2">
                <div class="w-7 h-7 rounded-lg bg-blue-50 border border-blue-100 flex items-center justify-center">
                  <i class="fas fa-bell text-blue-500 text-xs"></i>
                </div>
                <h3 class="text-sm font-display font-bold text-slate-700">Notifications</h3>
                <span id="notifCount" class="hidden text-[10px] font-mono font-bold text-blue-600 bg-blue-50 border border-blue-200 px-1.5 py-0.5 rounded-full"></span>
              </div>
              <button onclick="markAllRead()" id="markReadBtn" class="hidden text-[11px] font-semibold text-blue-500 hover:text-blue-700 bg-blue-50 hover:bg-blue-100 border border-blue-200 px-2.5 py-1 rounded-lg transition-all">
                <i class="fas fa-check-double text-[9px] mr-1"></i>Read all
              </button>
            </div>

            <!-- Notification list - max 5 items visible, rest scrollable -->
            <div id="notifList" class="overflow-y-auto" style="max-height: 340px;">
              <div class="flex flex-col items-center justify-center py-10 text-center">
                <div class="w-11 h-11 rounded-2xl bg-slate-100 border border-slate-200 flex items-center justify-center mb-2.5">
                  <i class="fas fa-bell-slash text-slate-300 text-lg"></i>
                </div>
                <p class="text-sm font-medium text-slate-400">No notifications yet</p>
                <p class="text-[11px] text-slate-300 mt-0.5">You're all caught up</p>
              </div>
            </div>
          </div>
        </div>

        <!-- Username + logout (desktop) -->
        <div class="hidden sm:flex items-center gap-2">
          @if(\Illuminate\Support\Facades\Storage::disk('local')->exists('avatars/' . Auth::id() . '.jpg'))
          <img src="{{ route('profile.avatar.serve', ['userId' => Auth::id()]) }}"
            alt="" class="w-8 h-8 rounded-lg object-cover border border-slate-200 shrink-0 profile-avatar-img">
          @endif
          <div class="flex flex-col items-end">
            <span class="text-sm font-semibold text-slate-700 leading-none">
              {{ Auth::user()->profile->fullname ?? Auth::user()->username }}
            </span>
            <span class="text-[10px] text-slate-400 font-mono mt-0.5 uppercase">{{ Auth::user()->usertype->name ?? '' }}</span>
          </div>
          <button onclick="toggleModal('logoutModal')"
                  class="w-9 h-9 rounded-xl bg-red-50 hover:bg-red-100 border border-red-200 flex items-center justify-center text-red-500 hover:text-red-600 transition-all" title="Log out">
            <i class="fas fa-right-from-bracket text-sm"></i>
          </button>
        </div>

        <!-- Mobile hamburger -->
        <button onclick="toggleMobileNav()" class="md:hidden w-9 h-9 rounded-lg bg-slate-100 hover:bg-slate-200 border border-slate-200 flex items-center justify-center text-slate-600 transition-all" id="mobileMenuBtn">
          <i class="fas fa-bars text-sm" id="mobileMenuIcon"></i>
        </button>
      </div>

    </div>
  </div>

  <!-- Mobile Nav Dropdown -->
  <div id="mobileNav" class="hidden md:hidden border-t border-blue-100 bg-white shadow-lg">
    <div class="px-4 py-3 space-y-1">
      <a href="{{ route('dashboard') }}"
        class="flex items-center px-4 py-2.5 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('dashboard') ? 'text-blue-700 font-semibold bg-blue-50 border border-blue-200' : 'text-slate-600 hover:bg-slate-50' }}">
        <i class="fas fa-home text-xs mr-2 opacity-60"></i> Dashboard
      </a>
      @if(Auth::user()->isSuperAdmin() || Auth::user()->isAdmin() || Auth::user()->isEventManager())
      <a href="{{ route('events.index') }}"
        class="flex items-center px-4 py-2.5 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('events.*') ? 'text-blue-700 font-semibold bg-blue-50 border border-blue-200' : 'text-slate-600 hover:bg-slate-50' }}">
        <i class="fas fa-calendar-days text-xs mr-2 opacity-60"></i> Events
      </a>
      @endif
      @if(Auth::user()->isSuperAdmin() || Auth::user()->isITPersonnel())
      <a href="{{ route('tasks.index') }}"
        class="flex items-center px-4 py-2.5 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('tasks.*') ? 'text-blue-700 font-semibold bg-blue-50 border border-blue-200' : 'text-slate-600 hover:bg-slate-50' }}">
        <i class="fas fa-list-check text-xs mr-2 opacity-60"></i> Tasks
      </a>
      @endif
      @if(Auth::user()->isSuperAdmin() || Auth::user()->isAdmin())
      <a href="{{ route('tickets.index') }}"
        class="flex items-center px-4 py-2.5 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('tickets.*') ? 'text-blue-700 font-semibold bg-blue-50 border border-blue-200' : 'text-slate-600 hover:bg-slate-50' }}">
        <i class="fas fa-ticket text-xs mr-2 opacity-60"></i> Tickets
      </a>
      @endif
      @if(Auth::user()->isSuperAdmin())
      <a href="{{ route('users.index') }}"
        class="flex items-center px-4 py-2.5 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('users.*') ? 'text-blue-700 font-semibold bg-blue-50 border border-blue-200' : 'text-slate-600 hover:bg-slate-50' }}">
        <i class="fas fa-users text-xs mr-2 opacity-60"></i> Users
      </a>
      <a href="{{ route('logs.index') }}"
        class="flex items-center px-4 py-2.5 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('logs.*') ? 'text-blue-700 font-semibold bg-blue-50 border border-blue-200' : 'text-slate-600 hover:bg-slate-50' }}">
        <i class="fas fa-scroll text-xs mr-2 opacity-60"></i> Logs
      </a>
      @endif
      @if(!Auth::user()->isUser())
      <a href="{{ route('chat.index') }}"
        class="flex items-center px-4 py-2.5 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('chat.*') ? 'text-blue-700 font-semibold bg-blue-50 border border-blue-200' : 'text-slate-600 hover:bg-slate-50' }}">
        <i class="fas fa-comments text-xs mr-2 opacity-60"></i> Messages
      </a>
      @endif
      <a href="{{ route('profile.index') }}"
        class="flex items-center px-4 py-2.5 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('profile.*') ? 'text-blue-700 font-semibold bg-blue-50 border border-blue-200' : 'text-slate-600 hover:bg-slate-50' }}">
        <i class="fas fa-user text-xs mr-2 opacity-60"></i> Profile
      </a>
      <div class="border-t border-slate-100 pt-2 mt-2">
        <div class="flex items-center justify-between px-4 py-2 mb-2">
          <div>
            <p class="text-sm font-semibold text-slate-700 leading-none">{{ Auth::user()->profile->fullname ?? Auth::user()->username }}</p>
            <p class="text-[10px] text-slate-400 font-mono mt-0.5 uppercase">{{ Auth::user()->usertype->name ?? '' }}</p>
          </div>
          <button onclick="toggleModal('logoutModal')"
            class="w-9 h-9 rounded-xl bg-red-50 hover:bg-red-100 border border-red-200 flex items-center justify-center text-red-500 hover:text-red-600 transition-all" title="Log out">
            <i class="fas fa-right-from-bracket text-sm"></i>
          </button>
        </div>
      </div>
    </div>
  </div>
</header>

<!-- Logout Modal -->
<div id="logoutModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm">
  <div class="bg-white border border-slate-200 rounded-2xl shadow-2xl max-w-sm w-full mx-4 p-8 animate-slide-in">
    <div class="w-14 h-14 rounded-2xl bg-red-50 border border-red-200 flex items-center justify-center mx-auto mb-4">
      <i class="fas fa-right-from-bracket text-red-500 text-xl"></i>
    </div>
    <h2 class="text-xl font-display font-bold text-center text-slate-800 mb-2">Log out?</h2>
    <p class="text-slate-500 text-center mb-8 text-sm">You will be signed out of PRO 8 ITMS.</p>
    <div class="flex gap-3">
      <button onclick="toggleModal('logoutModal')" class="flex-1 py-2.5 bg-slate-100 hover:bg-slate-200 border border-slate-200 rounded-xl font-medium text-sm text-slate-600 transition-all">Cancel</button>
      <form method="POST" action="{{ route('logout') }}" class="flex-1">
        @csrf
        <button type="submit" class="w-full py-2.5 bg-red-600 hover:bg-red-500 rounded-xl font-medium text-sm text-white shadow transition-all">Log Out</button>
      </form>
    </div>
  </div>
</div>