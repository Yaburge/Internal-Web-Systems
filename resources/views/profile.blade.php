<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <meta name="csrf-token" content="{{ csrf_token() }}"/>
  <title>PRO 8 ITMS - My Profile</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
  <link href="https://fonts.googleapis.com/css2?family=Roboto+Mono:wght@400;500&family=Nunito:wght@600;700;800&family=Open+Sans:wght@300;400;500&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="bg-surface text-slate-800 min-h-screen font-body antialiased">

  @include('partials.nav')

  <main class="pt-24 pb-16 px-4 sm:px-6 lg:px-8 max-w-3xl mx-auto">

    {{-- Warning: Incomplete Profile --}}
    @php $isComplete = $user->profile && $user->profile->isComplete(); @endphp
    @if(!$isComplete)
    <div class="mb-6 bg-amber-50 border border-amber-200 rounded-xl px-5 py-4 flex items-start gap-3 animate-fade-up">
      <div class="w-10 h-10 rounded-xl bg-amber-100 border border-amber-200 flex items-center justify-center shrink-0 mt-0.5">
        <i class="fas fa-triangle-exclamation text-amber-500 text-lg"></i>
      </div>
      <div>
        <p class="text-sm font-semibold text-amber-800">Profile Incomplete</p>
        <p class="text-xs text-amber-600 mt-0.5">Please fill in all required fields below before you can access other features of the system.</p>
      </div>
    </div>
    @endif

    @if(session('warning'))
    <div class="mb-6 bg-amber-50 border border-amber-200 rounded-xl px-4 py-3 flex items-center gap-3 animate-fade-up">
      <i class="fas fa-triangle-exclamation text-amber-500"></i>
      <p class="text-sm text-amber-700">{{ session('warning') }}</p>
    </div>
    @endif

    @if(session('success'))
    <div class="mb-6 bg-emerald-50 border border-emerald-200 rounded-xl px-4 py-3 flex items-center gap-3 animate-fade-up">
      <i class="fas fa-circle-check text-emerald-500"></i>
      <p class="text-sm text-emerald-700">{{ session('success') }}</p>
    </div>
    @endif

    {{-- Page Header --}}
    <div class="mb-8 animate-fade-up">
      <p class="text-xs font-mono text-blue-500 tracking-widest uppercase mb-1">Account</p>
      <h1 class="text-3xl sm:text-4xl font-display font-bold text-blue-900">My Profile</h1>
      <p class="text-slate-400 mt-1 text-sm font-mono">{{ now()->format('l, F j, Y') }}</p>
    </div>

    {{-- Profile Banner --}}
    @php
      $initials    = strtoupper(collect(explode(' ', $user->profile->fullname ?? $user->username))->map(fn($w) => substr($w, 0, 1))->take(2)->join(''));
      $hasAvatar   = \Illuminate\Support\Facades\Storage::disk('local')->exists('avatars/' . $user->id . '.jpg');
      $avatarUrl   = $hasAvatar ? route('profile.avatar.serve', ['userId' => $user->id]) : '';
      $roleLabel = match($user->usertype_id) {
        1 => 'Super Administrator',
        2 => 'Department Admin',
        3 => 'User',
        4 => 'IT Personnel',
        5 => 'Event Manager',
        default => 'User',
      };
      $roleBadgeCls = match($user->usertype_id) {
        1 => 'bg-red-50 text-red-600 border-red-200',
        2 => 'bg-blue-50 text-blue-600 border-blue-200',
        3 => 'bg-slate-100 text-slate-500 border-slate-200',
        4 => 'bg-emerald-50 text-emerald-600 border-emerald-200',
        5 => 'bg-violet-50 text-violet-600 border-violet-200',
        default => 'bg-slate-100 text-slate-500 border-slate-200',
      };
    @endphp
    <div class="bg-white border border-blue-100 rounded-2xl shadow-sm overflow-hidden mb-6 animate-fade-up" style="animation-delay:0.04s">
      <div class="h-1.5 w-full bg-gradient-to-r from-blue-600 to-indigo-500"></div>
      <div class="flex flex-col sm:flex-row items-center gap-5 p-6">
        <div class="relative shrink-0 group cursor-pointer" onclick="openCamera()" title="Update profile photo">
          <img id="profileAvatarImg" src="{{ $avatarUrl }}" alt="Profile photo"
            class="w-20 h-20 rounded-2xl object-cover shadow-lg border border-slate-200 profile-avatar-img {{ $hasAvatar ? '' : 'hidden' }}">
          <div id="profileAvatarInitials"
            class="w-20 h-20 rounded-2xl bg-gradient-to-br from-blue-600 to-indigo-700 flex items-center justify-center text-3xl font-display font-bold text-white shadow-lg shadow-blue-900/20 profile-avatar-initials {{ $hasAvatar ? 'hidden' : '' }}">
            {{ $initials }}
          </div>
          <div class="absolute inset-0 rounded-2xl bg-black/50 opacity-0 group-hover:opacity-100 transition-opacity flex flex-col items-center justify-center gap-1 pointer-events-none">
            <i class="fas fa-camera text-white text-sm"></i>
            <span class="text-white text-[10px] font-bold">Update</span>
          </div>
        </div>
        <div class="flex-1 text-center sm:text-left">
          <h2 class="text-lg font-display font-bold text-blue-900">{{ $user->profile->fullname ?? $user->username }}</h2>
          <p class="text-xs font-mono text-slate-400 mt-0.5">{{ '@' . $user->username }}</p>
          <div class="flex flex-wrap items-center gap-2 mt-2 justify-center sm:justify-start">
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-mono border {{ $roleBadgeCls }}">
              <i class="fas fa-shield-halved text-[10px]"></i> {{ $roleLabel }}
            </span>
            @if($user->profile->department)
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-mono bg-slate-100 text-slate-500 border border-slate-200">
              <i class="fas fa-building text-[10px]"></i> {{ $user->profile->department }}
            </span>
            @endif
            @if($user->profile->position)
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-mono bg-slate-100 text-slate-500 border border-slate-200">
              <i class="fas fa-briefcase text-[10px]"></i> {{ $user->profile->position }}
            </span>
            @endif
          </div>
        </div>
        <div class="text-center sm:text-right shrink-0">
          <p class="text-[10px] font-mono text-slate-400 uppercase tracking-wider">Member Since</p>
          <p class="text-xs font-semibold text-slate-600 mt-0.5">{{ $user->created_at->format('F Y') }}</p>
        </div>
      </div>
    </div>

    {{-- Personal Information --}}
    <div class="bg-white border border-blue-100 rounded-2xl shadow-sm mb-6 animate-fade-up" style="animation-delay:0.08s">
      <div class="flex items-center gap-2.5 px-6 py-4 border-b border-slate-100">
        <div class="w-8 h-8 rounded-lg bg-blue-50 border border-blue-100 flex items-center justify-center shrink-0">
          <i class="fas fa-user text-blue-600 text-sm"></i>
        </div>
        <div>
          <h3 class="font-display font-bold text-blue-900 text-sm leading-tight">Personal Information</h3>
          <p class="text-xs text-slate-400">Update your name, position, and department</p>
        </div>
        @if(!$isComplete)
        <span class="ml-auto inline-flex items-center gap-1 text-[10px] font-bold text-amber-600 bg-amber-50 border border-amber-200 px-2 py-0.5 rounded-full uppercase tracking-wider">
          <i class="fas fa-exclamation text-[8px]"></i> Required
        </span>
        @endif
      </div>

      @if($errors->has('fullname') || $errors->has('position') || $errors->has('department'))
      <div class="mx-6 mt-5 bg-red-50 border border-red-200 rounded-xl px-4 py-3">
        <div class="flex items-center gap-2 mb-1"><i class="fas fa-circle-exclamation text-red-500 text-sm"></i><p class="text-sm font-semibold text-red-700">Please fix the following:</p></div>
        <ul class="space-y-0.5">
          @foreach($errors->get('fullname') as $e)<li class="text-xs text-red-600 flex items-center gap-1.5"><i class="fas fa-xmark text-[10px]"></i> {{ $e }}</li>@endforeach
          @foreach($errors->get('position') as $e)<li class="text-xs text-red-600 flex items-center gap-1.5"><i class="fas fa-xmark text-[10px]"></i> {{ $e }}</li>@endforeach
          @foreach($errors->get('department') as $e)<li class="text-xs text-red-600 flex items-center gap-1.5"><i class="fas fa-xmark text-[10px]"></i> {{ $e }}</li>@endforeach
        </ul>
      </div>
      @endif

      <form method="POST" action="{{ route('profile.update') }}">
        @csrf @method('PUT')
        <div class="px-6 py-5 space-y-4">
          <div>
            <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Full Name <span class="text-red-500">*</span></label>
            <div class="relative">
              <i class="fas fa-user absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none"></i>
              <input type="text" name="fullname" value="{{ old('fullname', $user->profile->fullname ?? '') }}"
                class="w-full bg-slate-50 border rounded-xl pl-9 pr-4 py-2.5 text-slate-800 placeholder-slate-400 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500/30 transition-all text-sm {{ $errors->has('fullname') ? 'border-red-400 bg-red-50' : 'border-slate-200' }}"
                placeholder="Enter your full name">
            </div>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Position <span class="text-red-500">*</span></label>
              <div class="relative">
                <i class="fas fa-briefcase absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none"></i>
                <input type="text" name="position" value="{{ old('position', $user->profile->position ?? '') }}"
                  class="w-full bg-slate-50 border rounded-xl pl-9 pr-4 py-2.5 text-slate-800 placeholder-slate-400 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500/30 transition-all text-sm {{ $errors->has('position') ? 'border-red-400 bg-red-50' : 'border-slate-200' }}"
                  placeholder="e.g. IT Specialist, Admin Officer">
              </div>
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Department <span class="text-red-500">*</span></label>
              <div class="relative">
                <i class="fas fa-building absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none"></i>
                <input type="text" name="department" value="{{ old('department', $user->profile->department ?? '') }}"
                  class="w-full bg-slate-50 border rounded-xl pl-9 pr-4 py-2.5 text-slate-800 placeholder-slate-400 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500/30 transition-all text-sm {{ $errors->has('department') ? 'border-red-400 bg-red-50' : 'border-slate-200' }}"
                  placeholder="e.g. Infrastructure, Finance">
              </div>
            </div>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Username</label>
            <div class="relative">
              <i class="fas fa-at absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none"></i>
              <input type="text" value="{{ $user->username }}" disabled
                class="w-full bg-slate-100 border border-slate-200 rounded-xl pl-9 pr-4 py-2.5 text-slate-500 text-sm cursor-not-allowed">
            </div>
            <p class="text-[10px] text-slate-400 mt-1">Username cannot be changed.</p>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Account Type</label>
            <div class="relative">
              <i class="fas fa-shield-halved absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none"></i>
              <input type="text" value="{{ $roleLabel }}" disabled
                class="w-full bg-slate-100 border border-slate-200 rounded-xl pl-9 pr-4 py-2.5 text-slate-500 text-sm cursor-not-allowed">
            </div>
            <p class="text-[10px] text-slate-400 mt-1">Managed by system administrator.</p>
          </div>
        </div>
        <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/50 rounded-b-2xl flex flex-col sm:flex-row justify-end gap-2">
          <a href="{{ $isComplete ? route('dashboard') : '#' }}"
            class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 border border-slate-200 rounded-xl text-sm font-medium text-slate-600 transition-all text-center {{ !$isComplete ? 'opacity-50 pointer-events-none' : '' }}">
            Cancel
          </a>
          <button type="submit"
            class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 rounded-xl font-semibold text-sm text-white shadow transition-all">
            <i class="fas fa-check text-xs mr-1"></i> Save Changes
          </button>
        </div>
      </form>
    </div>

    {{-- Change Password --}}
    <div class="bg-white border border-blue-100 rounded-2xl shadow-sm animate-fade-up" style="animation-delay:0.12s">
      <div class="flex items-center gap-2.5 px-6 py-4 border-b border-slate-100">
        <div class="w-8 h-8 rounded-lg bg-amber-50 border border-amber-100 flex items-center justify-center shrink-0">
          <i class="fas fa-key text-amber-500 text-sm"></i>
        </div>
        <div>
          <h3 class="font-display font-bold text-blue-900 text-sm leading-tight">Change Password</h3>
          <p class="text-xs text-slate-400">Use a strong, unique password to keep your account secure</p>
        </div>
      </div>

      @if($errors->has('current_password') || $errors->has('new_password'))
      <div class="mx-6 mt-5 bg-red-50 border border-red-200 rounded-xl px-4 py-3">
        <div class="flex items-center gap-2 mb-1"><i class="fas fa-circle-exclamation text-red-500 text-sm"></i><p class="text-sm font-semibold text-red-700">Please fix the following:</p></div>
        <ul class="space-y-0.5">
          @foreach($errors->get('current_password') as $e)<li class="text-xs text-red-600 flex items-center gap-1.5"><i class="fas fa-xmark text-[10px]"></i> {{ $e }}</li>@endforeach
          @foreach($errors->get('new_password') as $e)<li class="text-xs text-red-600 flex items-center gap-1.5"><i class="fas fa-xmark text-[10px]"></i> {{ $e }}</li>@endforeach
        </ul>
      </div>
      @endif

      <form method="POST" action="{{ route('profile.password') }}">
        @csrf @method('PUT')
        <div class="px-6 py-5 space-y-4">
          <div>
            <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Current Password <span class="text-red-500">*</span></label>
            <div class="relative">
              <i class="fas fa-lock absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none"></i>
              <input type="password" name="current_password" id="currentPw"
                class="w-full bg-slate-50 border rounded-xl pl-9 pr-10 py-2.5 text-slate-800 placeholder-slate-400 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500/30 transition-all text-sm {{ $errors->has('current_password') ? 'border-red-400 bg-red-50' : 'border-slate-200' }}"
                placeholder="Enter your current password">
              <button type="button" onclick="togglePw('currentPw',this)" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 transition-colors"><i class="fas fa-eye text-xs"></i></button>
            </div>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">New Password <span class="text-red-500">*</span></label>
              <div class="relative">
                <i class="fas fa-key absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none"></i>
                <input type="password" name="new_password" id="newPw"
                  class="w-full bg-slate-50 border rounded-xl pl-9 pr-10 py-2.5 text-slate-800 placeholder-slate-400 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500/30 transition-all text-sm {{ $errors->has('new_password') ? 'border-red-400 bg-red-50' : 'border-slate-200' }}"
                  placeholder="Minimum 8 characters">
                <button type="button" onclick="togglePw('newPw',this)" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 transition-colors"><i class="fas fa-eye text-xs"></i></button>
              </div>
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Confirm New Password <span class="text-red-500">*</span></label>
              <div class="relative">
                <i class="fas fa-key absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none"></i>
                <input type="password" name="new_password_confirmation" id="confirmPw"
                  class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-9 pr-10 py-2.5 text-slate-800 placeholder-slate-400 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500/30 transition-all text-sm"
                  placeholder="Re-enter new password">
                <button type="button" onclick="togglePw('confirmPw',this)" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 transition-colors"><i class="fas fa-eye text-xs"></i></button>
              </div>
            </div>
          </div>
          <div class="bg-slate-50 border border-slate-200 rounded-xl p-4">
            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Password Requirements</p>
            <ul class="grid grid-cols-1 sm:grid-cols-2 gap-1">
              <li class="flex items-center gap-1.5 text-[11px] text-slate-400"><i class="fas fa-circle text-[6px]"></i> Minimum 8 characters</li>
              <li class="flex items-center gap-1.5 text-[11px] text-slate-400"><i class="fas fa-circle text-[6px]"></i> Must match confirmation</li>
            </ul>
          </div>
        </div>
        <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/50 rounded-b-2xl flex flex-col sm:flex-row justify-end gap-2">
          <button type="submit"
            class="px-5 py-2.5 bg-amber-500 hover:bg-amber-600 rounded-xl font-semibold text-sm text-white shadow transition-all">
            <i class="fas fa-key text-xs mr-1"></i> Update Password
          </button>
        </div>
      </form>
    </div>

  @if($user->isSuperAdmin())
  {{-- Emergency PIN Section --}}
  <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden animate-fade-up mt-6">
    <div class="px-6 py-4 border-b border-slate-100 flex items-center gap-3">
      <div class="w-8 h-8 rounded-lg bg-red-50 border border-red-100 flex items-center justify-center">
        <i class="fas fa-shield-halved text-red-500 text-sm"></i>
      </div>
      <div>
        <h3 class="font-display font-bold text-blue-900 text-sm leading-tight">Emergency Recovery PIN</h3>
        <p class="text-xs text-slate-400">Used to reset your password if you are locked out</p>
      </div>
      <span class="ml-auto text-xs font-mono px-2.5 py-1 rounded-full {{ $user->emergency_pin ? 'bg-emerald-50 text-emerald-600 border border-emerald-200' : 'bg-amber-50 text-amber-600 border border-amber-200' }}">
        {{ $user->emergency_pin ? 'PIN is set' : 'Not set' }}
      </span>
    </div>
    @if($errors->has('pin') || $errors->has('pin_current_password'))
    <div class="mx-6 mt-4 bg-red-50 border border-red-200 rounded-xl px-4 py-3">
      <div class="flex items-center gap-2 mb-1">
        <i class="fas fa-circle-exclamation text-red-500 text-sm"></i>
        <p class="text-sm font-semibold text-red-700">Something went wrong:</p>
      </div>
      <ul class="space-y-0.5">
        @foreach($errors->get('pin') as $e)<li class="text-xs text-red-600 flex items-center gap-1.5"><i class="fas fa-xmark text-[10px]"></i> {{ $e }}</li>@endforeach
        @foreach($errors->get('pin_current_password') as $e)<li class="text-xs text-red-600 flex items-center gap-1.5"><i class="fas fa-xmark text-[10px]"></i> {{ $e }}</li>@endforeach
      </ul>
    </div>
    @endif
    <form method="POST" action="{{ route('profile.emergencyPin') }}">
      @csrf @method('PUT')
      <div class="px-6 py-5 space-y-4">
        <div>
          <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Current Password <span class="text-red-500">*</span></label>
          <div class="relative">
            <i class="fas fa-lock absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
            <input type="password" name="current_password" id="pinCurrentPw" required
              class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-9 pr-10 py-2.5 text-slate-800 placeholder-slate-400 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500/30 transition-all text-sm {{ $errors->has('pin_current_password') ? 'border-red-400 bg-red-50' : '' }}"
              placeholder="Confirm your current password">
            <button type="button" onclick="togglePw('pinCurrentPw', this)" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 transition-colors">
              <i class="fas fa-eye text-xs"></i>
            </button>
          </div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">New 6-Digit PIN <span class="text-red-500">*</span></label>
            <div class="relative">
              <i class="fas fa-hashtag absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
              <input type="password" name="pin" id="pinInput" required maxlength="6" inputmode="numeric" pattern="\d{6}"
                class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-9 pr-10 py-2.5 text-slate-800 placeholder-slate-400 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500/30 transition-all text-sm {{ $errors->has('pin') ? 'border-red-400 bg-red-50' : '' }}"
                placeholder="6 digits">
              <button type="button" onclick="togglePw('pinInput', this)" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 transition-colors">
                <i class="fas fa-eye text-xs"></i>
              </button>
            </div>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Confirm PIN <span class="text-red-500">*</span></label>
            <div class="relative">
              <i class="fas fa-hashtag absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
              <input type="password" name="pin_confirmation" id="pinConfirm" required maxlength="6" inputmode="numeric" pattern="\d{6}"
                class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-9 pr-10 py-2.5 text-slate-800 placeholder-slate-400 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500/30 transition-all text-sm"
                placeholder="6 digits">
              <button type="button" onclick="togglePw('pinConfirm', this)" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 transition-colors">
                <i class="fas fa-eye text-xs"></i>
              </button>
            </div>
          </div>
        </div>
        <p class="text-xs text-slate-400 font-mono"><i class="fas fa-circle-info text-[10px] mr-1"></i> Keep this PIN written down somewhere safe. It is the only way to recover your account if you forget your password.</p>
      </div>
      <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/50 rounded-b-2xl flex justify-end">
        <button type="submit"
          class="px-5 py-2.5 bg-red-600 hover:bg-red-500 rounded-xl font-semibold text-sm text-white shadow transition-all">
          <i class="fas fa-shield-halved text-xs mr-1"></i> {{ $user->emergency_pin ? 'Update PIN' : 'Set PIN' }}
        </button>
      </div>
    </form>
  </div>
  @endif

  </main>

  {{-- Camera / Liveness Modal --}}
  <div id="cameraModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 backdrop-blur-sm">
    <div class="bg-white rounded-2xl shadow-2xl w-[92%] max-w-md mx-4 overflow-hidden animate-slide-in">
      <div class="h-1 w-full bg-blue-600"></div>
      <div class="px-6 pt-5 pb-3 flex items-center justify-between border-b border-slate-100">
        <div>
          <h2 class="text-base font-display font-bold text-blue-900">Take Profile Photo</h2>
          <p class="text-xs text-slate-400 mt-0.5">Live face capture required — printed photos won't work</p>
        </div>
        <button onclick="closeCamera()" class="w-8 h-8 rounded-lg bg-slate-100 hover:bg-slate-200 flex items-center justify-center text-slate-500 transition-all text-lg leading-none">×</button>
      </div>

      {{-- Camera feed --}}
      <div id="cameraView" class="relative bg-black" style="min-height:280px">
        <video id="cameraFeed" autoplay muted playsinline class="w-full block" style="transform:scaleX(-1);max-height:360px;object-fit:cover"></video>
        <canvas id="overlayCanvas" class="absolute top-0 left-0 w-full h-full pointer-events-none" style="transform:scaleX(-1)"></canvas>
        <div class="absolute inset-0 flex items-center justify-center pointer-events-none">
          <div id="faceGuide" class="w-40 h-52 rounded-full border-4 border-dashed border-white/40 transition-all duration-300"></div>
        </div>
        <div class="absolute bottom-3 left-0 right-0 flex justify-center">
          <div id="statusBadge" class="bg-black/60 text-white text-xs font-semibold px-4 py-2 rounded-full backdrop-blur-sm">Starting camera…</div>
        </div>
      </div>

      {{-- Preview after capture --}}
      <div id="previewView" class="hidden relative">
        <img id="capturedPreview" src="" alt="Captured photo" class="w-full block">
        <div class="absolute bottom-3 left-0 right-0 flex justify-center">
          <span class="bg-emerald-500/90 backdrop-blur-sm text-white text-xs font-bold px-4 py-1.5 rounded-full">
            <i class="fas fa-circle-check mr-1"></i> Face detected
          </span>
        </div>
      </div>

      <div class="px-6 py-4 border-t border-slate-100 bg-slate-50">
        <div id="footerLoading" class="text-center text-xs text-slate-400">Starting camera…</div>
        <div id="footerPreview" class="hidden flex gap-3">
          <button onclick="retakePhoto()" class="flex-1 py-2.5 bg-slate-100 hover:bg-slate-200 border border-slate-200 rounded-xl text-sm font-medium text-slate-600 transition-all">
            <i class="fas fa-redo text-xs mr-1"></i> Retake
          </button>
          <button onclick="uploadPhoto()" id="usePhotoBtn"
            class="flex-1 py-2.5 bg-blue-600 hover:bg-blue-700 rounded-xl text-sm font-semibold text-white shadow transition-all">
            <i class="fas fa-check text-xs mr-1"></i> Use This Photo
          </button>
        </div>
      </div>
    </div>
  </div>

  @include('partials.nav-logout-script')

  <script src="{{ asset('vendor/face-api.js') }}"></script>
  <script>
    // JS only for UI: toggle password visibility
    function togglePw(id, btn) {
      const el = document.getElementById(id);
      const hide = el.type === 'password';
      el.type = hide ? 'text' : 'password';
      btn.innerHTML = '<i class="fas fa-' + (hide ? 'eye-slash' : 'eye') + ' text-xs"></i>';
    }

    // Close modals on backdrop click
    ['logoutModal','cameraModal'].forEach(function(id) {
      var el = document.getElementById(id);
      if (el) {
        el.addEventListener('click', function(e) {
          if (e.target === el) {
            if (id === 'cameraModal') closeCamera();
            else { el.classList.add('hidden'); el.classList.remove('flex'); }
          }
        });
      }
    });

    // ============================================================
    // CAMERA — FACE DETECTION ONLY
    // ============================================================
    const MODEL_URL      = '{{ asset("models") }}';
    const STABLE_FRAMES  = 15; // frames of stable face before auto-capture

    let cameraStream     = null;
    let detectionLoop    = null;
    let capturedBlob     = null;
    let modelsLoaded     = false;
    let faceStableFrames = 0;

    async function loadModels() {
      if (modelsLoaded) return;
      setStatus('Loading face detection…');
      await faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL);
      modelsLoaded = true;
    }

    async function openCamera() {
      capturedBlob     = null;
      faceStableFrames = 0;
      clearInterval(undefined);

      document.getElementById('cameraModal').classList.remove('hidden');
      document.getElementById('cameraModal').classList.add('flex');
      document.getElementById('cameraView').classList.remove('hidden');
      document.getElementById('previewView').classList.add('hidden');
      document.getElementById('footerLoading').classList.remove('hidden');
      document.getElementById('footerLoading').textContent = 'Starting camera…';
      document.getElementById('footerPreview').classList.add('hidden');
      setStatus('Starting camera…');

      if (!window.isSecureContext) {
        setStatus('HTTPS required');
        document.getElementById('footerLoading').innerHTML =
          '<span class="text-red-500 font-semibold">Camera blocked by browser security.</span><br><br>' +
          'Browsers only allow camera on:<br>' +
          '&bull; <strong>localhost / 127.0.0.1</strong> — same machine as the server only<br>' +
          '&bull; <strong>https://</strong> — any device on the network<br><br>' +
          'Your phone is connecting via a LAN IP (e.g. 192.168.x.x) which browsers treat as insecure. ' +
          'To use camera from your phone, enable SSL in Laragon and access via <strong>https://pro8.test</strong>.';
        return;
      }

      if (!navigator.mediaDevices?.getUserMedia) {
        setStatus('Camera not supported');
        document.getElementById('footerLoading').textContent = 'Camera is not supported in this browser.';
        return;
      }

      try {
        cameraStream = await navigator.mediaDevices.getUserMedia({
          video: { width: { ideal: 640 }, height: { ideal: 480 }, facingMode: 'user' },
          audio: false,
        });
        const video = document.getElementById('cameraFeed');
        video.srcObject = cameraStream;
        await video.play();

        await loadModels();
        document.getElementById('footerLoading').textContent = 'Position your face in the frame';
        setStatus('Position your face in the frame');
        startDetection();
      } catch (e) {
        console.error(e);
        let msg = 'Camera error. Please try again.';
        if (e.name === 'NotAllowedError' || e.name === 'PermissionDeniedError') {
          msg = 'Permission denied. Click the camera icon in your browser address bar and allow access, then try again.';
        } else if (e.name === 'NotFoundError') {
          msg = 'No camera found on this device.';
        } else if (e.name === 'NotReadableError') {
          msg = 'Camera is being used by another app. Close it and try again.';
        } else {
          msg = 'Camera error: ' + e.message;
        }
        setStatus('Camera unavailable');
        document.getElementById('footerLoading').textContent = msg;
      }
    }

    function startDetection() {
      const video  = document.getElementById('cameraFeed');
      const canvas = document.getElementById('overlayCanvas');
      const guide  = document.getElementById('faceGuide');

      async function detect() {
        if (!cameraStream) return;

        canvas.width  = video.videoWidth  || 640;
        canvas.height = video.videoHeight || 480;

        const det = await faceapi
          .detectSingleFace(video, new faceapi.TinyFaceDetectorOptions({ scoreThreshold: 0.5 }));

        if (!det) {
          faceStableFrames = 0;
          guide.style.borderColor = 'rgba(255,255,255,0.4)';
          guide.style.borderStyle = 'dashed';
          setStatus('Position your face in the frame');
          detectionLoop = requestAnimationFrame(detect);
          return;
        }

        guide.style.borderColor = '#3b82f6';
        guide.style.borderStyle = 'solid';
        faceStableFrames++;

        const remaining = STABLE_FRAMES - faceStableFrames;
        if (remaining > 0) {
          setStatus('Hold still… ' + remaining);
          detectionLoop = requestAnimationFrame(detect);
          return;
        }

        // Enough stable frames — capture
        capturePhoto(); return;
      }

      detectionLoop = requestAnimationFrame(detect);
    }

    function capturePhoto() {
      if (detectionLoop) { cancelAnimationFrame(detectionLoop); detectionLoop = null; }

      const video  = document.getElementById('cameraFeed');
      const canvas = document.createElement('canvas');
      canvas.width  = video.videoWidth;
      canvas.height = video.videoHeight;
      const ctx = canvas.getContext('2d');
      // Un-mirror the captured frame (CSS mirrors the video, so flip back)
      ctx.translate(canvas.width, 0);
      ctx.scale(-1, 1);
      ctx.drawImage(video, 0, 0);

      canvas.toBlob(blob => {
        capturedBlob = blob;
        document.getElementById('capturedPreview').src = URL.createObjectURL(blob);
        document.getElementById('cameraView').classList.add('hidden');
        document.getElementById('previewView').classList.remove('hidden');
        document.getElementById('footerLoading').classList.add('hidden');
        document.getElementById('footerPreview').classList.remove('hidden');
        stopStream();
      }, 'image/jpeg', 0.88);
    }

    function retakePhoto() {
      capturedBlob = null;
      openCamera();
    }

    async function uploadPhoto() {
      if (!capturedBlob) return;
      const btn = document.getElementById('usePhotoBtn');
      btn.disabled     = true;
      btn.innerHTML    = '<i class="fas fa-spinner fa-spin text-xs mr-1"></i> Saving…';

      const reader = new FileReader();
      reader.onloadend = async function () {
        try {
          const resp = await fetch('{{ route("profile.avatar") }}', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
            body: JSON.stringify({ avatar: reader.result }),
          });
          const data = await resp.json();
          if (data.url) {
            const stamped = data.url + '?v=' + Date.now();
            document.querySelectorAll('.profile-avatar-img').forEach(img => {
              img.src = stamped;
              img.classList.remove('hidden');
            });
            document.querySelectorAll('.profile-avatar-initials').forEach(el => el.classList.add('hidden'));
            closeCamera();
          } else {
            btn.disabled  = false;
            btn.innerHTML = '<i class="fas fa-check text-xs mr-1"></i> Use This Photo';
            alert(data.error || 'Upload failed. Please try again.');
          }
        } catch (e) {
          console.error(e);
          btn.disabled  = false;
          btn.innerHTML = '<i class="fas fa-check text-xs mr-1"></i> Use This Photo';
        }
      };
      reader.readAsDataURL(capturedBlob);
    }

    function stopStream() {
      if (cameraStream) { cameraStream.getTracks().forEach(t => t.stop()); cameraStream = null; }
    }

    function closeCamera() {
      if (detectionLoop) { cancelAnimationFrame(detectionLoop); detectionLoop = null; }
      stopStream();
      capturedBlob     = null;
      faceStableFrames = 0;
      document.getElementById('cameraModal').classList.add('hidden');
      document.getElementById('cameraModal').classList.remove('flex');
    }

    function setStatus(msg) {
      document.getElementById('statusBadge').textContent = msg;
    }
  </script>
</body>
</html>