<x-guest-layout :title="'LapangIn'">
    @php
        $isRegister = ($initialTab ?? null) === 'register'
            || request()->routeIs('register')
            || request()->is('*register*')
            || (request()->filled('tab') && request('tab') === 'register')
            || request()->filled('no_hp')
            || old('name') !== null
            || old('no_hp') !== null
            || $errors->hasAny(['name', 'no_hp', 'password_confirmation']);
        $activeTab = $isRegister ? 'register' : 'login';
        $prefilledNoHp = old('no_hp', preg_replace('/^(\+62|62|0)/', '', request('no_hp', '')));
        $prefilledName = old('name', request('name', ''));

        $backUrl = route('home');
        $backLabelDesktop = 'Kembali ke Beranda';
        $backLabelMobile = 'Beranda';

        $intendedUrl = session('url.intended');
        $resolvedFromIntended = false;
        if (is_string($intendedUrl) && $intendedUrl !== '') {
            $parsedIntended = parse_url($intendedUrl);
            $intendedPath = $parsedIntended['path'] ?? '';
            if (str_contains($intendedPath, 'checkout') && !empty($parsedIntended['query'])) {
                parse_str($parsedIntended['query'], $intendedQuery);
                if (!empty($intendedQuery['lapangan_id']) && \Illuminate\Support\Str::isUuid((string) $intendedQuery['lapangan_id'])) {
                    $params = ['id' => (string) $intendedQuery['lapangan_id']];
                    if (!empty($intendedQuery['tanggal']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $intendedQuery['tanggal'])) {
                        $params['tanggal'] = (string) $intendedQuery['tanggal'];
                    }
                    $intendedJam = $intendedQuery['jam_mulai'] ?? ($intendedQuery['jam'] ?? null);
                    if (is_string($intendedJam) && preg_match('/^\d{2}:\d{2}/', $intendedJam)) {
                        $params['jam'] = substr($intendedJam, 0, 5);
                    }
                    if (!empty($intendedQuery['durasi']) && is_numeric($intendedQuery['durasi'])) {
                        $params['durasi'] = max(1, min(4, (int) $intendedQuery['durasi']));
                    }
                    if (!empty($intendedQuery['tipe_bayar']) && in_array((string) $intendedQuery['tipe_bayar'], ['dp', 'full'], true)) {
                        $params['tipe_bayar'] = (string) $intendedQuery['tipe_bayar'];
                    }
                    $backUrl = route('katalog.show', $params);
                    $backLabelDesktop = 'Kembali ke Lapangan';
                    $backLabelMobile = 'Lapangan';
                    $resolvedFromIntended = true;
                }
            }
        }

        if (!$resolvedFromIntended) {
            $prevUrl = url()->previous();
            if (is_string($prevUrl) && $prevUrl !== '' && $prevUrl !== url()->current()) {
                $parsedPrev = parse_url($prevUrl);
                $prevHost = $parsedPrev['host'] ?? '';
                $prevPath = rtrim($parsedPrev['path'] ?? '/', '/') ?: '/';
                $excludedPrefixes = ['/login', '/register', '/forgot-password', '/reset-password', '/checkout', '/auth/google'];
                $isExcluded = false;
                foreach ($excludedPrefixes as $prefix) {
                    if ($prevPath === $prefix || str_starts_with($prevPath, $prefix . '/')) {
                        $isExcluded = true;
                        break;
                    }
                }
                if ($prevHost === request()->getHost() && !$isExcluded && $prevPath !== '/') {
                    $backUrl = $prevUrl;
                    $backLabelDesktop = 'Kembali ke Halaman Sebelumnya';
                    $backLabelMobile = 'Kembali';
                }
            }
        }
    @endphp

    <div class="min-h-screen py-4 sm:py-8 px-3.5 sm:px-6 lg:px-8 flex flex-col justify-between"
         x-data="{
             tab: '{{ $activeTab }}',
             showPassword: false,
             showPasswordConfirm: false,
             switchTab(target) {
                 this.tab = target;
                 const url = target === 'register' ? '{{ route('register') }}' : '{{ route('login') }}';
                 if (window.location.pathname !== new URL(url).pathname) {
                     window.history.pushState({ tab: target }, '', url);
                 }
             },
             init() {
                 window.addEventListener('popstate', (e) => {
                     if (window.location.pathname.includes('register')) {
                         this.tab = 'register';
                     } else {
                         this.tab = 'login';
                     }
                 });
             }
         }">

        {{-- Top Minimalist Navigation Bar --}}
        <div class="max-w-7xl mx-auto w-full flex items-center justify-between mb-4 sm:mb-10">
            <a href="{{ $backUrl }}"
               class="inline-flex items-center gap-1.5 sm:gap-2 px-2.5 sm:px-3 py-1.5 sm:py-2 rounded-xl text-xs sm:text-sm font-bold text-gray-600 hover:text-[#1a146b] hover:bg-white/80 transition shadow-xs">
                <x-lucide-arrow-left class="w-4 h-4 shrink-0" />
                <span class="sm:hidden">{{ $backLabelMobile }}</span>
                <span class="hidden sm:inline">{{ $backLabelDesktop }}</span>
            </a>

            <div class="lg:hidden scale-90 sm:scale-100 origin-right">
                <x-application-logo />
            </div>
        </div>

        {{-- Main Content Grid: 2 Columns on Desktop, Centered on Mobile --}}
        <main class="max-w-7xl mx-auto w-full grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-14 items-center flex-1 my-auto">

            {{-- Left Column: Brand Hero & Arena Showcase --}}
            <div class="hidden lg:flex lg:col-span-6 flex-col justify-center pr-4">
                <div class="mb-6">
                    <x-application-logo />
                </div>

                <h1 class="text-4xl xl:text-5xl font-headline font-black tracking-tight text-[#0b1c30] leading-[1.18]">
                    Akses Lapangan &amp; Kendali Jadwal Tanpa Batas.
                </h1>

                <p class="mt-4 text-base text-gray-600 leading-relaxed max-w-lg">
                    Satu portal untuk reservasi futsal, basket, badminton, mini soccer, dan padel di arena terverifikasi.
                </p>

                {{-- Showcase Media Card --}}
                <div class="mt-8 rounded-3xl overflow-hidden bg-white border border-gray-100 shadow-md group">
                    <div class="relative h-64 overflow-hidden bg-gray-900">
                        <img
                            src="https://images.unsplash.com/photo-1574629810360-7efbbe195018?auto=format&fit=crop&w=1200&q=80"
                            alt="Arena Olahraga Terkoneksi LapangIn"
                            class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105"
                        >
                        <div class="absolute inset-0 bg-gradient-to-t from-black/60 via-transparent to-transparent"></div>
                    </div>

                    <div class="p-4 bg-white flex items-center justify-end">
                        {{-- Social Proof / Venue Stack Circles --}}
                        <div class="flex items-center -space-x-2">
                            <span class="w-7 h-7 rounded-full bg-[#eff4ff] border-2 border-white flex items-center justify-center text-[#1a146b] shadow-xs" title="Futsal & Sepakbola">
                                <svg class="w-3.5 h-3.5 stroke-current fill-none" viewBox="0 0 24 24" stroke-width="1.8">
                                    <circle cx="12" cy="12" r="9" />
                                    <polygon points="12,7 16,10 14.5,15 9.5,15 8,10" fill="currentColor" fill-opacity="0.15" />
                                    <line x1="12" y1="7" x2="12" y2="3" />
                                    <line x1="16" y1="10" x2="20.5" y2="8.5" />
                                    <line x1="14.5" y1="15" x2="17.5" y2="19.5" />
                                    <line x1="9.5" y1="15" x2="6.5" y2="19.5" />
                                    <line x1="8" y1="10" x2="3.5" y2="8.5" />
                                </svg>
                            </span>
                            <span class="w-7 h-7 rounded-full bg-[#eff4ff] border-2 border-white flex items-center justify-center text-[#1a146b] shadow-xs" title="Badminton">
                                <svg class="w-3.5 h-3.5 stroke-current fill-none" viewBox="0 0 24 24" stroke-width="1.8">
                                    <circle cx="12" cy="9" r="6" />
                                    <line x1="12" y1="15" x2="12" y2="21" />
                                    <line x1="10" y1="18" x2="14" y2="18" />
                                    <path d="M8 9h8M12 5v8" stroke-dasharray="1 1" />
                                </svg>
                            </span>
                            <span class="w-7 h-7 rounded-full bg-[#acf847] border-2 border-white flex items-center justify-center text-[#102000] shadow-xs" title="Basket &amp; Padel">
                                <svg class="w-3.5 h-3.5 stroke-current fill-none" viewBox="0 0 24 24" stroke-width="1.8">
                                    <circle cx="12" cy="12" r="9" />
                                    <path d="M12 3a9 9 0 010 18M12 3a9 9 0 000 18" />
                                </svg>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right Column: Interactive Auth Card (Single Unified Container) --}}
            <div class="lg:col-span-6 flex justify-center w-full">
                <div class="w-full max-w-lg bg-white rounded-2xl sm:rounded-3xl p-5 sm:p-10 shadow-xl border border-[#e5eeff] transition-all">

                    {{-- Top Tabs Segmented Control (1 baris rapi di HP & Desktop) --}}
                    <div class="bg-[#eff4ff] p-1 sm:p-1.5 rounded-2xl flex items-center gap-1 mb-5 sm:mb-6 border border-[#dce9ff]">
                        <a
                            id="btn-tab-login"
                            href="{{ route('login') }}"
                            onclick="window.switchAuthTab && window.switchAuthTab('login', event)"
                            class="flex-1 py-2.5 px-2.5 sm:px-3 rounded-xl font-headline text-xs sm:text-sm flex items-center justify-center gap-1.5 sm:gap-2 text-center whitespace-nowrap transition cursor-pointer {{ $activeTab === 'login' ? 'bg-white text-[#1a146b] font-bold shadow-xs active-tab' : 'text-gray-600 hover:text-[#1a146b] font-semibold' }}"
                        >
                            <span class="hidden sm:inline-flex items-center"><span id="dot-tab-login" class="w-2 h-2 rounded-full bg-[#416900] {{ $activeTab === 'login' ? '' : 'hidden' }}"></span></span>
                            <x-lucide-log-in class="w-4 h-4 shrink-0" />
                            <span class="sm:hidden">Masuk</span>
                            <span class="hidden sm:inline">Masuk ke Akun</span>
                        </a>

                        <a
                            id="btn-tab-register"
                            href="{{ route('register') }}"
                            onclick="window.switchAuthTab && window.switchAuthTab('register', event)"
                            class="flex-1 py-2.5 px-2.5 sm:px-3 rounded-xl font-headline text-xs sm:text-sm flex items-center justify-center gap-1.5 sm:gap-2 text-center whitespace-nowrap transition cursor-pointer {{ $activeTab === 'register' ? 'bg-white text-[#1a146b] font-bold shadow-xs active-tab' : 'text-gray-600 hover:text-[#1a146b] font-semibold' }}"
                        >
                            <span class="hidden sm:inline-flex items-center"><span id="dot-tab-register" class="w-2 h-2 rounded-full bg-[#416900] {{ $activeTab === 'register' ? '' : 'hidden' }}"></span></span>
                            <x-lucide-user-plus class="w-4 h-4 shrink-0" />
                            <span class="sm:hidden">Daftar</span>
                            <span class="hidden sm:inline">Daftar Akun Baru</span>
                        </a>
                    </div>

                    {{-- ======================================================== --}}
                    {{-- TAB 1: FORM LOGIN --}}
                    {{-- ======================================================== --}}
                    <div id="pane-tab-login"
                         class="{{ $activeTab === 'login' ? '' : 'hidden' }}"
                         @if($activeTab !== 'login') style="display: none;" @endif>

                        <div class="mb-4 sm:mb-5">
                            <h2 class="text-xl sm:text-2xl font-headline font-black text-[#0b1c30] tracking-tight">
                                Masuk ke LapangIn
                            </h2>
                            <p class="text-xs sm:text-sm text-gray-600 mt-1">
                                Masuk untuk memesan lapangan dan mengelola jadwal bermain Anda.
                            </p>
                        </div>

                        {{-- Session Status --}}
                        @if (session('status'))
                            <div class="mb-5 p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-xs font-semibold text-emerald-800 flex items-center gap-2">
                                <x-lucide-circle-check class="w-4 h-4 shrink-0" />
                                <span>{{ session('status') }}</span>
                            </div>
                        @endif

                        {{-- Google SSO Button --}}
                        <div class="mb-5">
                            <a href="{{ route('auth.google') }}"
                               class="w-full py-3 px-4 rounded-xl border border-gray-200 bg-white hover:bg-gray-50 hover:border-gray-300 text-gray-700 font-headline font-bold text-xs sm:text-sm shadow-xs hover:shadow transition flex items-center justify-center gap-3 group">
                                <svg class="w-5 h-5 flex-shrink-0" viewBox="0 0 24 24">
                                    <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                                    <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                                    <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
                                    <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
                                </svg>
                                <span>Lanjutkan dengan Google</span>
                            </a>

                            <div class="relative flex items-center justify-center mt-5">
                                <div class="border-t border-gray-200 w-full"></div>
                                <span class="bg-white px-3 text-[11px] font-bold text-gray-600 uppercase tracking-wider absolute">atau masuk dengan email</span>
                            </div>
                        </div>

                        {{-- Login Form --}}
                        <form method="POST" action="{{ route('login') }}" class="space-y-4">
                            @csrf

                            {{-- Email / WhatsApp Input --}}
                            <div>
                                <label for="login_email" class="text-[11px] font-bold uppercase tracking-wider text-gray-700 block mb-1.5">
                                    EMAIL ATAU NOMOR WHATSAPP
                                </label>

                                <div class="relative rounded-xl bg-[#eff4ff] border border-transparent focus-within:border-[#1a146b] focus-within:bg-white focus-within:ring-2 focus-within:ring-[#1a146b]/15 transition">
                                    <x-lucide-badge-check class="text-gray-400 absolute left-3.5 top-1/2 -translate-y-1/2 w-5 h-5 pointer-events-none shrink-0" />
                                    <input
                                        id="login_email"
                                        type="text"
                                        name="email"
                                        value="{{ old('email') }}"
                                        required
                                        autofocus
                                        autocomplete="username"
                                        placeholder="nama@email.com atau 0812xxxx"
                                        class="w-full pl-11 pr-4 py-3 bg-transparent text-sm text-gray-900 font-medium placeholder-gray-400 outline-none border-none focus:ring-0"
                                    >
                                </div>

                                @if ($activeTab === 'login' && $errors->has('email'))
                                    <p class="text-xs text-red-700 font-medium mt-1.5 flex items-center gap-1">
                                        <x-lucide-circle-alert class="w-4 h-4 shrink-0" />
                                        <span>{{ $errors->first('email') }}</span>
                                    </p>
                                @endif
                            </div>

                            {{-- Password Input --}}
                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <label for="login_password" class="text-[11px] font-bold uppercase tracking-wider text-gray-700">
                                        KATA SANDI
                                    </label>

                                    @if (Route::has('password.request'))
                                        <a href="{{ route('password.request') }}"
                                           class="text-xs font-bold text-[#1a146b] hover:text-[#312e81] hover:underline transition">
                                            Lupa Kata Sandi?
                                        </a>
                                    @endif
                                </div>

                                <div class="relative rounded-xl bg-[#eff4ff] border border-transparent focus-within:border-[#1a146b] focus-within:bg-white focus-within:ring-2 focus-within:ring-[#1a146b]/15 transition">
                                    <x-lucide-lock class="text-gray-400 absolute left-3.5 top-1/2 -translate-y-1/2 w-5 h-5 pointer-events-none shrink-0" />
                                    <input
                                        id="login_password"
                                        type="password"
                                        :type="showPassword ? 'text' : 'password'"
                                        name="password"
                                        required
                                        autocomplete="current-password"
                                        placeholder="Masukkan kata sandi"
                                        class="w-full pl-11 pr-11 py-3 bg-transparent text-sm text-gray-900 font-medium placeholder-gray-400 outline-none border-none focus:ring-0"
                                    >
                                    <button
                                        type="button"
                                        @click="showPassword = !showPassword"
                                        class="absolute right-3.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-700 transition"
                                        tabindex="-1"
                                    >
                                        <x-lucide-eye x-show="!showPassword" class="w-5 h-5 shrink-0" />
                                        <x-lucide-eye-off x-show="showPassword" style="display: none;" class="w-5 h-5 shrink-0" />
                                    </button>
                                </div>

                                @if ($activeTab === 'login' && $errors->has('password'))
                                    <p class="text-xs text-red-700 font-medium mt-1.5 flex items-center gap-1">
                                        <x-lucide-circle-alert class="w-4 h-4 shrink-0" />
                                        <span>{{ $errors->first('password') }}</span>
                                    </p>
                                @endif
                            </div>

                            {{-- Remember Me --}}
                            <div class="flex items-center pt-1">
                                <label for="remember_me" class="inline-flex items-center gap-2.5 cursor-pointer">
                                    <input
                                        id="remember_me"
                                        type="checkbox"
                                        name="remember"
                                        class="w-4 h-4 rounded border-gray-300 text-[#1a146b] shadow-xs focus:ring-[#acf847]"
                                    >
                                    <span class="text-xs font-semibold text-gray-600">
                                        Ingat Saya di Perangkat Ini
                                    </span>
                                </label>
                            </div>

                            {{-- Submit Button --}}
                            <button
                                type="submit"
                                class="w-full mt-5 sm:mt-6 py-3.5 px-6 rounded-xl bg-[#161358] hover:bg-[#25207c] text-white font-headline font-bold text-sm shadow-md hover:shadow-lg transition flex items-center justify-center gap-2 group cursor-pointer"
                            >
                                <span>Masuk Sekarang</span>
                                <span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-[#acf847] text-[#102000] transition group-hover:translate-x-0.5">
                                    <x-lucide-arrow-right class="w-3.5 h-3.5 shrink-0" />
                                </span>
                            </button>
                        </form>

                        {{-- Switch Prompt to Register --}}
                        <div class="mt-6 pt-5 border-t border-gray-100 text-center">
                            <p class="text-xs text-gray-600">
                                Belum punya akun LapangIn?
                                <a
                                    href="{{ route('register') }}"
                                    onclick="window.switchAuthTab && window.switchAuthTab('register', event)"
                                    class="inline-flex items-center gap-0.5 font-extrabold text-[#1a146b] hover:underline ml-1 cursor-pointer">
                                    <span>Daftar Sekarang</span>
                                    <x-lucide-arrow-up-right class="w-3.5 h-3.5 shrink-0" />
                                </a>
                            </p>
                        </div>
                    </div>

                    {{-- ======================================================== --}}
                    {{-- TAB 2: FORM REGISTER --}}
                    {{-- ======================================================== --}}
                    <div id="pane-tab-register"
                         class="{{ $activeTab === 'register' ? '' : 'hidden' }}"
                         @if($activeTab !== 'register') style="display: none;" @endif>

                        <div class="mb-4 sm:mb-5">
                            <h2 class="text-xl sm:text-2xl font-headline font-black text-[#0b1c30] tracking-tight">
                                Daftar Akun Baru
                            </h2>
                            <p class="text-xs sm:text-sm text-gray-600 mt-1">
                                Buat akun untuk simpan riwayat booking dan kemudahan klaim pesanan.
                            </p>
                        </div>

                        {{-- Session Status --}}
                        @if (session('status'))
                            <div class="mb-5 p-3.5 rounded-xl bg-indigo-50 border border-indigo-200 text-xs font-semibold text-[#1a146b] flex items-center gap-2">
                                <x-lucide-info class="w-4 h-4 shrink-0" />
                                <span>{{ session('status') }}</span>
                            </div>
                        @endif

                        <div class="mb-5">
                            <a href="{{ route('auth.google') }}"
                               class="w-full py-3 px-4 rounded-xl border border-gray-200 bg-white hover:bg-gray-50 hover:border-gray-300 text-gray-700 font-headline font-bold text-xs sm:text-sm shadow-xs hover:shadow transition flex items-center justify-center gap-3 group">
                                <svg class="w-5 h-5 flex-shrink-0" viewBox="0 0 24 24">
                                    <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                                    <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                                    <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
                                    <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
                                </svg>
                                <span>Lanjutkan dengan Google</span>
                            </a>

                            <div class="relative flex items-center justify-center mt-5">
                                <div class="border-t border-gray-200 w-full"></div>
                                <span class="bg-white px-3 text-[11px] font-bold text-gray-600 uppercase tracking-wider absolute">atau daftar manual</span>
                            </div>
                        </div>

                        {{-- Registration Form --}}
                        <form method="POST" action="{{ route('register') }}" class="space-y-4"
                              x-data="{
                                  submitting: false,
                                  regEmail: '{{ old('name') ? old('email') : '' }}',
                                  emailError: '',
                                  isCheckingEmail: false,
                                  emailAvailable: true,
                                  regPassword: '',
                                  regPasswordConfirm: '',
                                  get passwordTooShort() {
                                      return this.regPassword.length > 0 && this.regPassword.length < 8;
                                  },
                                  get passwordMismatch() {
                                      return this.regPasswordConfirm.length > 0 && this.regPassword !== this.regPasswordConfirm;
                                  },
                                  async checkEmailAvailability() {
                                      const email = this.regEmail.trim();
                                      if (!email || !email.includes('@')) {
                                          this.emailError = '';
                                          this.emailAvailable = true;
                                          return;
                                      }
                                      this.isCheckingEmail = true;
                                      try {
                                          const response = await fetch('{{ route('register.check-email') }}', {
                                              method: 'POST',
                                              headers: {
                                                  'Content-Type': 'application/json',
                                                  'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').getAttribute('content'),
                                                  'Accept': 'application/json'
                                              },
                                              body: JSON.stringify({ email: email })
                                          });
                                          if (response.status === 429) {
                                              this.emailAvailable = true;
                                              this.emailError = 'Terlalu banyak pengecekan email. Silakan tunggu sebentar.';
                                              return;
                                          }
                                          if (!response.ok) {
                                              this.emailAvailable = true;
                                              this.emailError = '';
                                              return;
                                          }
                                          const data = await response.json();
                                          this.emailAvailable = data.available;
                                          this.emailError = data.available ? '' : data.message;
                                      } catch (err) {
                                          console.error('Gagal mengecek email:', err);
                                      } finally {
                                          this.isCheckingEmail = false;
                                      }
                                  }
                              }"
                              @submit="if(passwordTooShort || passwordMismatch || !emailAvailable) { $event.preventDefault(); return false; } submitting = true">
                            @csrf

                            {{-- 1. Nama Lengkap --}}
                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <label for="register_name" class="text-[11px] font-bold uppercase tracking-wider text-gray-700">
                                        NAMA LENGKAP
                                    </label>
                                    <span class="text-[11px] text-gray-600">Sesuai KTP/Identitas</span>
                                </div>

                                <div class="relative rounded-xl bg-[#eff4ff] border border-transparent focus-within:border-[#1a146b] focus-within:bg-white focus-within:ring-2 focus-within:ring-[#1a146b]/15 transition">
                                    <x-lucide-badge-check class="text-gray-400 absolute left-3.5 top-1/2 -translate-y-1/2 w-5 h-5 pointer-events-none shrink-0" />
                                    <input
                                        id="register_name"
                                        type="text"
                                        name="name"
                                        value="{{ $prefilledName }}"
                                        required
                                        autocomplete="name"
                                        placeholder="contoh: Budi Santoso"
                                        class="w-full pl-11 pr-4 py-3 bg-transparent text-sm text-gray-900 font-medium placeholder-gray-400 outline-none border-none focus:ring-0"
                                    >
                                </div>

                                @if ($activeTab === 'register' && $errors->has('name'))
                                    <p class="text-xs text-red-700 font-medium mt-1.5 flex items-center gap-1">
                                        <x-lucide-circle-alert class="w-4 h-4 shrink-0" />
                                        <span>{{ $errors->first('name') }}</span>
                                    </p>
                                @endif
                            </div>

                            {{-- 2. Email Akun --}}
                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <label for="register_email" class="text-[11px] font-bold uppercase tracking-wider text-gray-700">
                                        EMAIL AKUN
                                    </label>
                                    <span class="text-[11px] text-gray-600">Untuk E-Tiket &amp; Notifikasi</span>
                                </div>

                                <div class="relative rounded-xl bg-[#eff4ff] border border-transparent focus-within:border-[#1a146b] focus-within:bg-white focus-within:ring-2 focus-within:ring-[#1a146b]/15 transition"
                                     :class="emailError ? '!border-red-500 !bg-red-50/30' : ''">
                                    <x-lucide-mail class="text-gray-400 absolute left-3.5 top-1/2 -translate-y-1/2 w-5 h-5 pointer-events-none shrink-0" />
                                    <input
                                        id="register_email"
                                        type="email"
                                        name="email"
                                        x-model="regEmail"
                                        @blur="checkEmailAvailability()"
                                        @input="emailError = ''; emailAvailable = true;"
                                        value="{{ old('name') ? old('email') : '' }}"
                                        required
                                        autocomplete="username"
                                        placeholder="contoh: budi@email.com"
                                        class="w-full pl-11 pr-10 py-3 bg-transparent text-sm text-gray-900 font-medium placeholder-gray-400 outline-none border-none focus:ring-0"
                                    >
                                    <div class="absolute right-3.5 top-1/2 -translate-y-1/2 flex items-center" x-show="isCheckingEmail">
                                        <svg class="animate-spin h-4 w-4 text-[#1a146b]" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                        </svg>
                                    </div>
                                </div>

                                {{-- Real-time Email Availability Warning --}}
                                <template x-if="emailError">
                                    <p class="text-xs text-red-700 font-medium mt-1.5 flex items-center gap-1">
                                        <x-lucide-circle-alert class="w-4 h-4 shrink-0" />
                                        <span x-text="emailError"></span>
                                    </p>
                                </template>

                                @if ($activeTab === 'register' && $errors->has('email'))
                                    <p class="text-xs text-red-700 font-medium mt-1.5 flex items-center gap-1" x-show="!emailError">
                                        <x-lucide-circle-alert class="w-4 h-4 shrink-0" />
                                        <span>{{ $errors->first('email') }}</span>
                                    </p>
                                @endif
                            </div>

                            {{-- 3. Nomor WhatsApp / HP --}}
                            <div>
                                <label for="register_no_hp" class="text-[11px] font-bold uppercase tracking-wider text-gray-700 block mb-1.5">
                                    NOMOR WHATSAPP / HP
                                </label>

                                <div class="flex items-center rounded-xl bg-[#eff4ff] border border-transparent focus-within:border-[#1a146b] focus-within:bg-white focus-within:ring-2 focus-within:ring-[#1a146b]/15 transition overflow-hidden">
                                    <span class="inline-flex items-center gap-1 px-3.5 py-3 bg-[#e2edff] text-xs font-bold text-[#1a146b] shrink-0 border-r border-[#dce9ff]">
                                        <x-lucide-message-circle class="w-4 h-4 shrink-0" />
                                        <span>+62</span>
                                    </span>
                                    <input
                                        id="register_no_hp"
                                        type="tel"
                                        inputmode="numeric"
                                        name="no_hp"
                                        value="{{ $prefilledNoHp }}"
                                        required
                                        maxlength="15"
                                        pattern="[0-9]{9,15}"
                                        autocomplete="tel-national"
                                        oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 15)"
                                        placeholder="81234567890"
                                        class="w-full px-3.5 py-3 bg-transparent text-sm text-gray-900 font-medium placeholder-gray-400 outline-none border-none focus:ring-0"
                                    >
                                </div>

                                @if ($activeTab === 'register' && $errors->has('no_hp'))
                                    <p class="text-xs text-red-700 font-medium mt-1.5 flex items-center gap-1">
                                        <x-lucide-circle-alert class="w-4 h-4 shrink-0" />
                                        <span>{{ $errors->first('no_hp') }}</span>
                                    </p>
                                @endif
                            </div>

                            {{-- 4. Kata Sandi --}}
                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <label for="register_password" class="text-[11px] font-bold uppercase tracking-wider text-gray-700">
                                        KATA SANDI
                                    </label>
                                    <span class="text-[11px] text-gray-600">Min. 8 karakter</span>
                                </div>

                                <div class="relative rounded-xl bg-[#eff4ff] border border-transparent focus-within:border-[#1a146b] focus-within:bg-white focus-within:ring-2 focus-within:ring-[#1a146b]/15 transition">
                                    <x-lucide-lock class="text-gray-400 absolute left-3.5 top-1/2 -translate-y-1/2 w-5 h-5 pointer-events-none shrink-0" />
                                    <input
                                        id="register_password"
                                        type="password"
                                        :type="showPassword ? 'text' : 'password'"
                                        name="password"
                                        x-model="regPassword"
                                        minlength="8"
                                        required
                                        autocomplete="new-password"
                                        placeholder="Minimal 8 karakter"
                                        class="w-full pl-11 pr-11 py-3 bg-transparent text-sm text-gray-900 font-medium placeholder-gray-400 outline-none border-none focus:ring-0"
                                    >
                                    <button
                                        type="button"
                                        @click="showPassword = !showPassword"
                                        class="absolute right-3.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-700 transition"
                                        tabindex="-1"
                                    >
                                        <x-lucide-eye x-show="!showPassword" class="w-5 h-5 shrink-0" />
                                        <x-lucide-eye-off x-show="showPassword" style="display: none;" class="w-5 h-5 shrink-0" />
                                    </button>
                                </div>

                                <template x-if="passwordTooShort">
                                    <p class="text-xs text-red-700 font-medium mt-1.5 flex items-center gap-1">
                                        <x-lucide-circle-alert class="w-4 h-4 shrink-0" />
                                        <span>Kata sandi minimal harus 8 karakter.</span>
                                    </p>
                                </template>

                                @if ($activeTab === 'register' && $errors->has('password'))
                                    <p class="text-xs text-red-700 font-medium mt-1.5 flex items-center gap-1" x-show="!passwordTooShort">
                                        <x-lucide-circle-alert class="w-4 h-4 shrink-0" />
                                        <span>{{ $errors->first('password') }}</span>
                                    </p>
                                @endif
                            </div>

                            {{-- 5. Konfirmasi Kata Sandi --}}
                            <div>
                                <label for="register_password_confirmation" class="text-[11px] font-bold uppercase tracking-wider text-gray-700 block mb-1.5">
                                    KONFIRMASI KATA SANDI
                                </label>

                                <div class="relative rounded-xl bg-[#eff4ff] border border-transparent focus-within:border-[#1a146b] focus-within:bg-white focus-within:ring-2 focus-within:ring-[#1a146b]/15 transition">
                                    <x-lucide-key-round class="text-gray-400 absolute left-3.5 top-1/2 -translate-y-1/2 w-5 h-5 pointer-events-none shrink-0" />
                                    <input
                                        id="register_password_confirmation"
                                        type="password"
                                        :type="showPasswordConfirm ? 'text' : 'password'"
                                        name="password_confirmation"
                                        x-model="regPasswordConfirm"
                                        minlength="8"
                                        required
                                        autocomplete="new-password"
                                        placeholder="Ulangi kata sandi"
                                        class="w-full pl-11 pr-11 py-3 bg-transparent text-sm text-gray-900 font-medium placeholder-gray-400 outline-none border-none focus:ring-0"
                                    >
                                    <button
                                        type="button"
                                        @click="showPasswordConfirm = !showPasswordConfirm"
                                        class="absolute right-3.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-700 transition"
                                        tabindex="-1"
                                    >
                                        <x-lucide-eye x-show="!showPasswordConfirm" class="w-5 h-5 shrink-0" />
                                        <x-lucide-eye-off x-show="showPasswordConfirm" style="display: none;" class="w-5 h-5 shrink-0" />
                                    </button>
                                </div>

                                <template x-if="passwordMismatch">
                                    <p class="text-xs text-red-700 font-medium mt-1.5 flex items-center gap-1">
                                        <x-lucide-circle-alert class="w-4 h-4 shrink-0" />
                                        <span>Konfirmasi kata sandi tidak cocok.</span>
                                    </p>
                                </template>

                                @if ($activeTab === 'register' && $errors->has('password_confirmation'))
                                    <p class="text-xs text-red-700 font-medium mt-1.5 flex items-center gap-1" x-show="!passwordMismatch">
                                        <x-lucide-circle-alert class="w-4 h-4 shrink-0" />
                                        <span>{{ $errors->first('password_confirmation') }}</span>
                                    </p>
                                @endif
                            </div>

                            {{-- 6. Checkbox Syarat & Ketentuan --}}
                            <div class="pt-1">
                                <label class="flex items-start gap-2.5 cursor-pointer">
                                    <input
                                        type="checkbox"
                                        required
                                        class="mt-0.5 rounded border-gray-300 text-[#1a146b] focus:ring-[#acf847]"
                                    >
                                    <span class="text-xs text-gray-600 leading-relaxed">
                                        Saya menyetujui
                                        <a href="{{ route('syarat.ketentuan') }}" target="_blank" rel="noopener noreferrer" class="font-bold underline text-[#1a146b] hover:text-[#312e81]">Syarat &amp; Ketentuan</a>
                                        serta
                                        <a href="{{ route('kebijakan.privasi') }}" target="_blank" rel="noopener noreferrer" class="font-bold underline text-[#1a146b] hover:text-[#312e81]">Kebijakan Privasi</a>
                                        LapangIn
                                    </span>
                                </label>
                            </div>

                            {{-- 7. Tombol Submit (Daftar) --}}
                            <button
                                type="submit"
                                :disabled="submitting"
                                class="w-full mt-6 py-3.5 px-6 rounded-xl bg-[#161358] hover:bg-[#25207c] text-white font-headline font-bold text-sm shadow-md hover:shadow-lg transition flex items-center justify-center gap-2 cursor-pointer disabled:opacity-75 disabled:cursor-not-allowed"
                            >
                                <template x-if="!submitting">
                                    <span class="flex items-center gap-2">
                                        <x-lucide-zap class="w-4 h-4 text-[#acf847] shrink-0" />
                                        <span>Daftar Akun Sekarang</span>
                                    </span>
                                </template>
                                <template x-if="submitting">
                                    <span class="flex items-center gap-2">
                                        <svg class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                        </svg>
                                        <span>Memproses &amp; Mengirim OTP...</span>
                                    </span>
                                </template>
                            </button>
                        </form>

                        {{-- Switch Prompt to Login --}}
                        <div class="mt-6 pt-5 border-t border-gray-100 text-center">
                            <p class="text-xs text-gray-600">
                                Sudah memiliki akun LapangIn?
                                <a
                                    href="{{ route('login') }}"
                                    onclick="window.switchAuthTab && window.switchAuthTab('login', event)"
                                    class="inline-flex items-center gap-0.5 font-extrabold text-[#1a146b] hover:underline ml-1 cursor-pointer">
                                    <span>Masuk Sekarang</span>
                                    <x-lucide-arrow-up-right class="w-3.5 h-3.5 shrink-0" />
                                </a>
                            </p>
                        </div>
                    </div>

                </div>
            </div>

        </main>

        {{-- Footer Help Note --}}
        <footer class="max-w-7xl mx-auto w-full text-center py-6 mt-6">
            <p class="text-xs text-gray-600 inline-flex items-center justify-center gap-1.5 flex-wrap">
                <x-lucide-circle-help class="w-4 h-4 text-gray-400 shrink-0" />
                <span>Butuh bantuan kendala akun?</span>
                <a href="https://wa.me/{{ config('app.support_whatsapp', '6281234567890') }}" target="_blank" rel="noopener noreferrer" class="font-bold text-[#1a146b] hover:underline">
                    Hubungi Layanan Pengguna 24/7
                </a>
            </p>
        </footer>

        <script>
            window.switchAuthTab = function(target, e) {
                if (e && e.preventDefault) e.preventDefault();
                const isLogin = target === 'login';
                const loginPane = document.getElementById('pane-tab-login');
                const registerPane = document.getElementById('pane-tab-register');
                const btnLogin = document.getElementById('btn-tab-login');
                const btnRegister = document.getElementById('btn-tab-register');
                const dotLogin = document.getElementById('dot-tab-login');
                const dotRegister = document.getElementById('dot-tab-register');

                if (loginPane) {
                    if (isLogin) {
                        loginPane.classList.remove('hidden');
                        loginPane.style.display = '';
                    } else {
                        loginPane.classList.add('hidden');
                        loginPane.style.display = 'none';
                    }
                }
                if (registerPane) {
                    if (isLogin) {
                        registerPane.classList.add('hidden');
                        registerPane.style.display = 'none';
                    } else {
                        registerPane.classList.remove('hidden');
                        registerPane.style.display = '';
                    }
                }

                if (btnLogin && btnRegister) {
                    const activeClasses = 'flex-1 py-2.5 px-2.5 sm:px-3 rounded-xl font-headline text-xs sm:text-sm flex items-center justify-center gap-1.5 sm:gap-2 text-center whitespace-nowrap transition cursor-pointer bg-white text-[#1a146b] font-bold shadow-xs active-tab';
                    const inactiveClasses = 'flex-1 py-2.5 px-2.5 sm:px-3 rounded-xl font-headline text-xs sm:text-sm flex items-center justify-center gap-1.5 sm:gap-2 text-center whitespace-nowrap transition cursor-pointer text-gray-600 hover:text-[#1a146b] font-semibold';
                    if (isLogin) {
                        btnLogin.className = activeClasses;
                        btnRegister.className = inactiveClasses;
                        if (dotLogin) dotLogin.classList.remove('hidden');
                        if (dotRegister) dotRegister.classList.add('hidden');
                    } else {
                        btnRegister.className = activeClasses;
                        btnLogin.className = inactiveClasses;
                        if (dotRegister) dotRegister.classList.remove('hidden');
                        if (dotLogin) dotLogin.classList.add('hidden');
                    }
                }

                const url = isLogin ? '{{ route('login') }}' : '{{ route('register') }}';
                if (window.history && window.history.pushState) {
                    window.history.pushState({ tab: target }, '', url);
                }
            };

            window.addEventListener('popstate', function() {
                if (window.location.pathname.includes('register')) {
                    window.switchAuthTab('register');
                } else {
                    window.switchAuthTab('login');
                }
            });
        </script>

    </div>
</x-guest-layout>
