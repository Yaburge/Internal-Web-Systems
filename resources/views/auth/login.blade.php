{{-- resources/views/auth/login.blade.php --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover"/>
    <meta name="csrf-token" content="{{ csrf_token() }}"/>
    <title>PRO 8 - Sign In</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <style>
        body { background: linear-gradient(135deg, #e8f0fe 0%, #f0f4fa 50%, #e8f0fe 100%); }
        .modal-enter { opacity: 0; transform: scale(0.95); }
        .modal-enter-active { opacity: 1; transform: scale(1); transition: all 0.22s ease-out; }
        .modal-leave-active { opacity: 0; transform: scale(0.95); transition: all 0.15s ease-in; }

        /* iOS safe area support */
        .safe-bottom { padding-bottom: env(safe-area-inset-bottom); }
        .safe-top { padding-top: env(safe-area-inset-top); }

        /* Prevent zoom on input focus (iOS) */
        input, select, textarea { font-size: 16px !important; }
        @media (min-width: 640px) {
            input, select, textarea { font-size: 14px !important; }
        }

        /* Touch-friendly tap targets */
        button, a { -webkit-tap-highlight-color: transparent; }
        button { touch-action: manipulation; }

        /* Smooth scrolling */
        html { scroll-behavior: smooth; -webkit-text-size-adjust: 100%; }

        /* Fix modal on mobile */
        .modal-scroll { overflow-y: auto; -webkit-overflow-scrolling: touch; }
    </style>
</head>
<body class="text-gray-800 min-h-screen min-h-[100dvh] font-sans antialiased flex items-center justify-center safe-top safe-bottom px-4 py-8">

<div class="flex flex-col items-center w-full max-w-md">

    <div class="w-full bg-white border border-gray-200 rounded-2xl shadow-xl shadow-blue-100/60 pt-20 pb-8 sm:pb-10 px-6 sm:px-8 lg:px-10 relative mt-14">

        <!-- Logo -->
        <div class="absolute -top-12 left-1/2 -translate-x-1/2">
            <div class="w-24 h-24 rounded-full bg-white shadow-xl shadow-blue-100/80 ring-4 ring-white overflow-hidden">
                <img src="{{ asset('images/logo.png') }}" alt="PRO 8 Logo" class="w-full h-full object-cover"/>
            </div>
        </div>

        <p class="text-gray-500 font-semibold text-center mb-2 text-sm sm:text-base">Tracking & Assistant Monitoring System</p>

        {{-- Success Messages --}}
        @if(session('success'))
            <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 sm:px-5 sm:py-4 rounded-xl text-sm text-center mb-6">
                {{ session('success') }}
            </div>
        @endif

        {{-- Error Messages --}}
        @if($errors->any())
            <div class="bg-red-50 border border-red-200 text-red-600 px-4 py-3 sm:px-5 sm:py-4 rounded-xl text-sm text-center mb-6">
                @foreach($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('login.submit') }}" class="space-y-4 sm:space-y-5">
            @csrf

            <div>
                <label class="block text-sm font-medium text-gray-600 mb-2">Username</label>
                <input name="username" type="text" value="{{ old('username') }}" placeholder="Enter username"
                       autocomplete="username" required maxlength="100" autocorrect="off" autocapitalize="none" spellcheck="false"
                       class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 sm:px-5 py-3 sm:py-3.5 text-gray-900 placeholder-gray-400 focus:border-blue-400 focus:ring-2 focus:ring-blue-400/20 outline-none transition-all"/>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-600 mb-2">Password</label>
                <div class="relative">
                    <input id="loginPassword" name="password" type="password" placeholder="••••••••"
                           autocomplete="current-password" required maxlength="255"
                           class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 sm:px-5 py-3 sm:py-3.5 pr-12 text-gray-900 placeholder-gray-400 focus:border-blue-400 focus:ring-2 focus:ring-blue-400/20 outline-none transition-all"/>
                    <button type="button" onclick="togglePassword('loginPassword','eyeLogin')"
                            class="absolute right-3.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 transition-colors p-1">
                        <i id="eyeLogin" class="fas fa-eye text-sm"></i>
                    </button>
                </div>
            </div>

            <div class="text-right">
                <button type="button" id="forgotBtn" class="text-blue-500 hover:text-blue-600 text-sm transition-colors font-medium py-1 px-1 -mr-1">
                    Forgot password?
                </button>
            </div>

            <button type="submit"
                    class="w-full py-3 sm:py-3.5 bg-blue-600 hover:bg-blue-500 active:bg-blue-700 rounded-xl font-semibold text-base text-white transition-all shadow-lg shadow-blue-200 min-h-[48px]">
                Login
            </button>

        </form>
    </div>

    <!-- Developed By -->
    <div class="mt-5 flex flex-col items-center gap-1">
        <!-- Speech bubble -->
        <div class="relative inline-flex items-center bg-yellow-400 text-yellow-900 text-xs font-bold px-3 py-1.5 rounded-full shadow-md animate-bounce">
            Click me!
            <!-- Arrow pointing down -->
            <span class="absolute -bottom-2 left-1/2 -translate-x-1/2 w-0 h-0 border-l-[6px] border-l-transparent border-r-[6px] border-r-transparent border-t-[8px] border-t-yellow-400"></span>
        </div>
        <button onclick="document.getElementById('devsModal').classList.remove('hidden'); document.getElementById('devsModal').classList.add('flex');"
                class="group inline-flex items-center gap-2.5 px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-500 active:bg-blue-700 shadow-lg shadow-blue-200 text-white text-xs font-semibold transition-all cursor-pointer select-none">
            <i class="fas fa-users text-white/80 group-hover:text-white transition-colors"></i>
            Meet the Developers
            <i class="fas fa-arrow-up-right-from-square text-[10px] text-white/70 group-hover:text-white transition-colors"></i>
        </button>
    </div>
</div>

{{-- Developers Modal --}}
<div id="devsModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/20 backdrop-blur-sm px-4">
    <div class="bg-white border border-gray-200 rounded-2xl shadow-2xl w-full max-w-sm p-6 sm:p-8 animate-[fadeUp_0.25s_ease_both]">
        <div class="flex justify-center mb-5">
            <div class="w-14 h-14 rounded-full overflow-hidden shadow-md ring-2 ring-gray-100">
                <img src="{{ asset('images/logo.png') }}" alt="PRO 8" class="w-full h-full object-cover"/>
            </div>
        </div>
        <h2 class="text-lg font-bold text-center text-gray-900 mb-0.5">Meet the Team</h2>
        <p class="text-xs text-center text-gray-400 mb-6">PRO 8 ITMS — Developers</p>

        <ul class="space-y-3">
            @foreach([
                ['PLT. Jackeron T. Canuday',   'Project Manager',    'bg-blue-500'],
                [' Harold A. Egrubay',   'Intern', 'bg-violet-500'],
                [' 𝑮𝑨𝑩𝑹𝑰𝑬𝑳 𝑴𝑰𝑳𝑬𝑺 𝑭. 𝑪𝑨Ñ𝑬𝑻𝑬','Intern', 'bg-rose-500'],
                [' Chrisvie Ivor C. Batan', 'Intern','bg-amber-500'],
                [' Christopher Dave T. Cupta','Intern', 'bg-emerald-500'],
            ] as [$name, $role, $color])
            <li class="flex items-center gap-3 p-3 rounded-xl bg-gray-50 border border-gray-100">
                <div class="w-9 h-9 rounded-xl {{ $color }} flex items-center justify-center text-white text-xs font-bold shrink-0">
                    {{ strtoupper(substr($name, 0, 2)) }}
                </div>
                <div>
                    <p class="text-sm font-semibold text-gray-800 leading-none">{{ $name }}</p>
                    <p class="text-[11px] text-gray-400 mt-0.5">{{ $role }}</p>
                </div>
            </li>
            @endforeach
        </ul>

        <button onclick="document.getElementById('devsModal').classList.add('hidden'); document.getElementById('devsModal').classList.remove('flex');"
                class="mt-6 w-full py-2.5 rounded-xl bg-gray-100 hover:bg-gray-200 text-sm font-medium text-gray-600 transition-all">
            Close
        </button>
    </div>
</div>

{{-- Forgot Password Modal --}}
<div id="forgotModal" class="fixed inset-0 z-50 hidden items-end sm:items-center justify-center bg-black/20 backdrop-blur-sm">
    <div class="bg-white border border-gray-200 rounded-t-2xl sm:rounded-2xl shadow-2xl shadow-gray-200/80 w-full sm:max-w-md sm:mx-4 p-6 sm:p-8 transform transition-all duration-200 modal-enter safe-bottom relative">
        <button id="closeForgot" type="button"
                class="absolute top-4 right-4 z-10 text-gray-400 hover:text-gray-600 text-2xl font-light transition-colors focus:outline-none leading-none">
            ×
        </button>
        <div class="w-12 h-1 bg-gray-300 rounded-full mx-auto mb-5 sm:hidden"></div>
        <div class="px-0 sm:px-2 pt-0 sm:pt-2 pb-4 sm:pb-6">
            <div class="flex justify-center mb-5 sm:mb-6">
                <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-full overflow-hidden shadow-lg ring-2 ring-gray-100">
                    <img src="{{ asset('images/logo.png') }}" alt="PRO 8 Logo" class="w-full h-full object-cover"/>
                </div>
            </div>
            <h2 class="text-xl sm:text-2xl font-bold text-center text-gray-900 mb-2">Forgot Password?</h2>

            {{-- Section 1: Contact message --}}
            <div id="forgotContactSection">
                <div class="flex flex-col items-center gap-3 py-4 sm:py-6">
                    <div class="w-14 h-14 rounded-2xl bg-blue-50 border border-blue-100 flex items-center justify-center">
                        <i class="fas fa-headset text-blue-500 text-xl"></i>
                    </div>
                    <p class="text-gray-600 text-center text-sm leading-relaxed">
                        Password resets are managed by your system administrator.<br>
                        Please contact the <span class="font-semibold text-blue-700">SuperAdmin from PRO 8 ITMS</span> to have your password reset.
                    </p>
                </div>
                <div class="border-t border-gray-100 pt-4 flex flex-col items-center gap-3">
                    <button type="button" id="backToLogin" class="text-blue-500 hover:text-blue-600 text-sm font-medium transition-colors py-1">
                        Back to sign in
                    </button>
                    <button type="button" onclick="showPinSection()"
                        class="text-xs text-slate-400 hover:text-slate-600 transition-colors py-1">
                        Are you the SuperAdmin?
                    </button>
                </div>
            </div>

            {{-- Section 2: SuperAdmin PIN recovery --}}
            <div id="forgotPinSection" class="hidden">
                <p class="text-gray-500 text-center text-sm mb-5">Enter your username, 6-digit PIN, and your new password.</p>
                @if($errors->has('pin') || $errors->has('new_password'))
                <div class="bg-red-50 border border-red-200 rounded-xl px-4 py-3 mb-4">
                    <div class="flex items-center gap-2 mb-1">
                        <i class="fas fa-circle-exclamation text-red-500 text-sm"></i>
                        <p class="text-sm font-semibold text-red-700">Something went wrong:</p>
                    </div>
                    <ul class="space-y-0.5">
                        @foreach($errors->get('pin') as $e)<li class="text-xs text-red-600 flex items-center gap-1.5"><i class="fas fa-xmark text-[10px]"></i> {{ $e }}</li>@endforeach
                        @foreach($errors->get('new_password') as $e)<li class="text-xs text-red-600 flex items-center gap-1.5"><i class="fas fa-xmark text-[10px]"></i> {{ $e }}</li>@endforeach
                    </ul>
                </div>
                @endif
                <form method="POST" action="{{ route('emergency.reset') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-sm font-medium text-gray-600 mb-2">Username</label>
                        <input name="username" type="text" value="{{ old('username') }}" required maxlength="100"
                            autocomplete="off" autocorrect="off" autocapitalize="none" spellcheck="false"
                            class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-3 text-gray-900 placeholder-gray-400 focus:border-blue-400 focus:ring-2 focus:ring-blue-400/20 outline-none transition-all"
                            placeholder="Your SuperAdmin username">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-600 mb-2">Emergency PIN</label>
                        <input name="pin" type="password" required maxlength="6" inputmode="numeric" pattern="\d{6}"
                            autocomplete="off"
                            class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-3 text-gray-900 placeholder-gray-400 focus:border-blue-400 focus:ring-2 focus:ring-blue-400/20 outline-none transition-all tracking-[0.5em] text-center"
                            placeholder="••••••">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-600 mb-2">New Password</label>
                        <input name="new_password" type="password" required maxlength="255"
                            autocomplete="new-password"
                            class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-3 text-gray-900 placeholder-gray-400 focus:border-blue-400 focus:ring-2 focus:ring-blue-400/20 outline-none transition-all"
                            placeholder="New password">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-600 mb-2">Confirm New Password</label>
                        <input name="new_password_confirmation" type="password" required maxlength="255"
                            autocomplete="new-password"
                            class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-3 text-gray-900 placeholder-gray-400 focus:border-blue-400 focus:ring-2 focus:ring-blue-400/20 outline-none transition-all"
                            placeholder="Confirm new password">
                    </div>
                    <button type="submit"
                        class="w-full py-3 bg-red-600 hover:bg-red-500 active:bg-red-700 rounded-xl font-semibold text-base text-white transition-all shadow-lg shadow-red-200 min-h-[48px]">
                        <i class="fas fa-shield-halved text-sm mr-1"></i> Reset Password
                    </button>
                </form>
                <div class="text-center mt-4">
                    <button type="button" onclick="hidePinSection()" class="text-blue-500 hover:text-blue-600 text-sm font-medium transition-colors py-1">
                        Back
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function togglePassword(inputId, iconId) {
        const input = document.getElementById(inputId);
        const icon  = document.getElementById(iconId);
        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.replace('fa-eye', 'fa-eye-slash');
        } else {
            input.type = 'password';
            icon.classList.replace('fa-eye-slash', 'fa-eye');
        }
    }

    function openModal(modal) {
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        setTimeout(() => {
            const inner = modal.querySelector('.transform');
            if (inner) { inner.classList.remove('modal-enter'); inner.classList.add('modal-enter-active'); }
        }, 10);
    }

    function closeModal(modal) {
        const inner = modal.querySelector('.transform');
        if (inner) { inner.classList.remove('modal-enter-active'); inner.classList.add('modal-leave-active'); }
        setTimeout(() => {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            if (inner) { inner.classList.remove('modal-leave-active'); inner.classList.add('modal-enter'); }
        }, 220);
    }

    const forgotModal = document.getElementById('forgotModal');

    function showPinSection() {
        document.getElementById('forgotContactSection').classList.add('hidden');
        document.getElementById('forgotPinSection').classList.remove('hidden');
    }
    function hidePinSection() {
        document.getElementById('forgotPinSection').classList.add('hidden');
        document.getElementById('forgotContactSection').classList.remove('hidden');
    }

    document.getElementById('forgotBtn')?.addEventListener('click', () => openModal(forgotModal));
    document.getElementById('closeForgot')?.addEventListener('click', () => { hidePinSection(); closeModal(forgotModal); });
    document.getElementById('backToLogin')?.addEventListener('click', () => { hidePinSection(); closeModal(forgotModal); });
    forgotModal?.addEventListener('click', e => { if (e.target === forgotModal) { hidePinSection(); closeModal(forgotModal); } });

    @if($errors->has('pin') || $errors->has('new_password'))
        openModal(forgotModal);
        showPinSection();
    @endif

    document.getElementById('devsModal')?.addEventListener('click', function(e) {
        if (e.target === this) { this.classList.add('hidden'); this.classList.remove('flex'); }
    });
</script>

</body>
</html>
