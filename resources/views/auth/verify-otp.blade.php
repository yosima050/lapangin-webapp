<x-guest-layout :title="'Verifikasi OTP - LapangIn'">
    <style>
        .otp-deck-stage {
            position: relative;
            min-height: 74px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .otp-slot {
            position: relative;
            transform-origin: 50% 300%;
            will-change: transform, opacity;
            transition: z-index 0ms linear;
        }

        .otp-slot-input {
            transition: background-color 220ms ease, border-color 220ms ease, color 180ms ease, box-shadow 220ms ease, transform 180ms cubic-bezier(0.22, 1, 0.36, 1);
        }

        .otp-slot.is-filled .otp-slot-input {
            background-color: #ffffff;
            border-color: #1a146b;
            box-shadow: 0 6px 16px -6px rgba(26, 20, 107, 0.22);
        }

        .otp-slot.is-stacked .otp-slot-input {
            background: linear-gradient(160deg, #1a146b 0%, #0f0b45 100%);
            border-color: rgba(172, 248, 71, 0.45);
            color: transparent !important;
            caret-color: transparent !important;
            box-shadow: 0 14px 30px -8px rgba(26, 20, 107, 0.48), inset 0 1px 0 rgba(255, 255, 255, 0.14);
        }

        .otp-slot.is-error .otp-slot-input {
            border-color: #dc2626 !important;
            background-color: #fef2f2 !important;
            color: #991b1b !important;
            box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.12) !important;
        }

        /* Running Border Spark SVG menempel 100% di dalam kartu teratas (idx === 5) */
        .otp-deck-overlay {
            position: absolute;
            inset: 0;
            pointer-events: none;
            z-index: 40;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 0.75rem;
        }

        .otp-spark-svg {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            overflow: visible;
        }

        .otp-spark-track {
            fill: none;
            stroke: rgba(172, 248, 71, 0.18);
            stroke-width: 2.2;
        }

        .otp-spark-runner {
            fill: none;
            stroke: #acf847;
            stroke-width: 2.8;
            stroke-linecap: round;
            stroke-dasharray: 28 72;
            stroke-dashoffset: 0;
            filter: drop-shadow(0 0 6px rgba(172, 248, 71, 0.9));
            animation: otp-spark-orbit 1.05s linear infinite;
        }

        .otp-spark-runner-2 {
            fill: none;
            stroke: #ffffff;
            stroke-width: 1.6;
            stroke-linecap: round;
            stroke-dasharray: 10 90;
            stroke-dashoffset: 0;
            animation: otp-spark-orbit 1.05s linear infinite;
        }

        @keyframes otp-spark-orbit {
            to {
                stroke-dashoffset: -100;
            }
        }

        @keyframes otp-deck-shake {
            0%, 100% { transform: translateX(0); }
            18% { transform: translateX(-8px); }
            36% { transform: translateX(7px); }
            54% { transform: translateX(-5px); }
            72% { transform: translateX(4px); }
            88% { transform: translateX(-2px); }
        }

        .otp-shake {
            animation: otp-deck-shake 420ms cubic-bezier(0.36, 0.07, 0.19, 0.97) both;
        }

        @media (prefers-reduced-motion: reduce) {
            .otp-spark-runner,
            .otp-spark-runner-2,
            .otp-shake {
                animation: none !important;
            }
        }
    </style>

    <div class="min-h-screen py-8 px-4 sm:px-6 lg:px-8 flex flex-col justify-between">

        {{-- Top Navigation --}}
        <div class="max-w-7xl mx-auto w-full flex items-center justify-between mb-6 sm:mb-10">
            <a href="{{ route('register') }}"
               class="inline-flex items-center gap-2 px-3 py-2 rounded-xl text-xs sm:text-sm font-bold text-gray-600 hover:text-[#1a146b] hover:bg-white/80 transition shadow-xs">
                <x-lucide-arrow-left class="w-4 h-4 shrink-0" />
                <span>Ubah Data Registrasi</span>
            </a>

            <div class="lg:hidden">
                <x-application-logo />
            </div>
        </div>

        <main class="max-w-md mx-auto w-full flex-1 flex flex-col justify-center">
            <div class="bg-white/95 backdrop-blur-md rounded-3xl p-6 sm:p-8 shadow-xl border border-gray-100"
                 x-data="{
                     remaining: Math.floor({{ $remainingSeconds }}),
                     timerText: '05:00',
                     isExpired: {{ $expired ? 'true' : 'false' }},
                     canResend: {{ $remainingSeconds <= 240 ? 'true' : 'false' }},
                     otpDigits: ['', '', '', '', '', ''],
                     deckState: 'idle', // 'idle' | 'fanning' | 'checking' | 'success' | 'error'
                     errorMsg: @js($errors->first('otp') ?? ''),
                     isShaking: false,
                     timerId: null,
                     reducedMotion: window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches,

                     updateTimer() {
                         if (this.remaining <= 0) {
                             this.isExpired = true;
                             this.timerText = '00:00';
                             return;
                         }
                         const m = Math.floor(this.remaining / 60).toString().padStart(2, '0');
                         const s = Math.floor(this.remaining % 60).toString().padStart(2, '0');
                         this.timerText = `${m}:${s}`;
                         this.remaining--;
                     },

                     init() {
                         this.updateTimer();
                         this.timerId = setInterval(() => this.updateTimer(), 1000);
                         this.$nextTick(() => {
                             const first = this.getInput(0);
                             if (first) first.focus();
                         });
                     },

                     destroy() {
                         if (this.timerId) clearInterval(this.timerId);
                     },

                     get isBusy() {
                         return this.deckState === 'fanning' || this.deckState === 'checking' || this.deckState === 'success';
                     },

                     getSlots() {
                         if (!this.$refs.otpGroup) return [];
                         return Array.from(this.$refs.otpGroup.querySelectorAll('.otp-slot'));
                     },

                     getInput(index) {
                         if (!this.$refs.otpGroup) return null;
                         return this.$refs.otpGroup.querySelectorAll('input')[index] || null;
                     },

                     handleInput(index, event) {
                         if (this.isBusy) return;
                         this.errorMsg = '';
                         if (this.deckState === 'error') this.deckState = 'idle';

                         const digits = (event.target.value || '').replace(/[^0-9]/g, '');

                         if (!digits) {
                             this.otpDigits[index] = '';
                             event.target.value = '';
                             return;
                         }

                         if (digits.length > 1) {
                             for (let i = 0; i < digits.length && (index + i) < 6; i++) {
                                 this.otpDigits[index + i] = digits[i];
                                 const box = this.getInput(index + i);
                                 if (box) box.value = digits[i];
                             }
                             const nextIdx = Math.min(index + digits.length, 5);
                             const target = this.getInput(nextIdx);
                             if (target) target.focus();
                             if (this.otpDigits.join('').length === 6) {
                                 this.triggerDeckVerify();
                             }
                             return;
                         }

                         this.otpDigits[index] = digits;
                         event.target.value = digits;

                         if (index < 5) {
                             const next = this.getInput(index + 1);
                             if (next) next.focus();
                         } else if (this.otpDigits.join('').length === 6) {
                             this.triggerDeckVerify();
                         }
                     },

                     handleKeyDown(index, event) {
                         if (this.isBusy) {
                             event.preventDefault();
                             return;
                         }
                         if (event.key === 'Backspace') {
                             this.errorMsg = '';
                             if (this.deckState === 'error') this.deckState = 'idle';
                             if (this.otpDigits[index]) {
                                 this.otpDigits[index] = '';
                                 event.target.value = '';
                             } else if (index > 0) {
                                 event.preventDefault();
                                 const prev = this.getInput(index - 1);
                                 this.otpDigits[index - 1] = '';
                                 if (prev) {
                                     prev.value = '';
                                     prev.focus();
                                 }
                             }
                         } else if (event.key === 'ArrowLeft' && index > 0) {
                             event.preventDefault();
                             const prev = this.getInput(index - 1);
                             if (prev) prev.focus();
                         } else if (event.key === 'ArrowRight' && index < 5) {
                             event.preventDefault();
                             const next = this.getInput(index + 1);
                             if (next) next.focus();
                         } else if (event.key === 'Enter') {
                             event.preventDefault();
                             this.triggerDeckVerify();
                         }
                     },

                     handlePaste(event) {
                         if (this.isBusy) return;
                         event.preventDefault();
                         this.errorMsg = '';
                         if (this.deckState === 'error') this.deckState = 'idle';

                         const paste = (event.clipboardData || window.clipboardData).getData('text').replace(/[^0-9]/g, '');
                         if (paste.length > 0) {
                             for (let i = 0; i < 6; i++) {
                                 this.otpDigits[i] = paste[i] || '';
                                 const box = this.getInput(i);
                                 if (box) box.value = this.otpDigits[i];
                             }
                             const focusIndex = Math.min(paste.length, 5);
                             const target = this.getInput(focusIndex);
                             if (target) target.focus();

                             if (this.otpDigits.join('').length === 6) {
                                 this.triggerDeckVerify();
                             }
                         }
                     },

                     async animateFanAndStack() {
                         const slots = this.getSlots();
                         if (!slots.length || this.reducedMotion) return;

                         // Hitung jarak ke tengah dari posisi layout asli (sebelum transform/rotasi)
                         const group = this.$refs.otpGroup;
                         const groupCenter = group.offsetWidth / 2;
                         const dxs = slots.map((slot) => groupCenter - (slot.offsetLeft + slot.offsetWidth / 2));
                         const angles = [-12, -7.2, -2.4, 2.4, 7.2, 12];

                         // 1. Fan-out melengkung seperti kipas kartu (pivot 50% 300%)
                         this.deckState = 'fanning';
                         const fanAnims = slots.map((slot, i) => {
                             slot.style.zIndex = String(10 + i);
                             return slot.animate(
                                 [
                                     { transform: 'translateX(0px) translateY(0px) rotate(0deg) scale(1)' },
                                     { transform: `translateX(0px) translateY(-4px) rotate(${angles[i]}deg) scale(1.02)` }
                                 ],
                                 {
                                     duration: 240,
                                     delay: i * 24,
                                     easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
                                     fill: 'forwards'
                                 }
                             ).finished;
                         });
                         await Promise.all(fanAnims);

                         // 2. Gather & stack rapat 100% sejajar ke 1 titik tengah (tebal 3D tipis ke bawah)
                         const stackAnims = slots.map((slot, i) => {
                             const dx = dxs[i];
                             const stackY = (5 - i) * 0.7;
                             slot.style.zIndex = String(20 + i);
                             return slot.animate(
                                 [
                                     { transform: `translateX(0px) translateY(-4px) rotate(${angles[i]}deg) scale(1.02)` },
                                     { transform: `translateX(${dx.toFixed(2)}px) translateY(${stackY.toFixed(2)}px) rotate(0deg) scale(1.06)` }
                                 ],
                                 {
                                     duration: 340,
                                     delay: i * 20,
                                     easing: 'cubic-bezier(0.32, 0.72, 0, 1)',
                                     fill: 'forwards'
                                 }
                             ).finished;
                         });
                         await Promise.all(stackAnims);
                         this.deckState = 'checking';
                     },

                     async animateUnstackWithError() {
                         const slots = this.getSlots();
                         this.deckState = 'error';

                         if (slots.length && !this.reducedMotion) {
                             const groupRect = this.$refs.otpGroup.getBoundingClientRect();
                             const centerX = groupRect.left + groupRect.width / 2;

                             const backAnims = slots.map((slot, i) => {
                                 const rect = slot.getBoundingClientRect();
                                 const currentTransform = getComputedStyle(slot).transform;
                                 return slot.animate(
                                     [
                                         { transform: currentTransform === 'none' ? 'translateX(0px)' : currentTransform },
                                         { transform: 'translateX(0px) translateY(0px) rotate(0deg) scale(1)' }
                                     ],
                                     {
                                         duration: 340,
                                         delay: (5 - i) * 20,
                                         easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
                                         fill: 'forwards'
                                     }
                                 ).finished;
                             });
                             await Promise.all(backAnims);
                             slots.forEach((slot) => {
                                 slot.getAnimations().forEach((a) => a.cancel());
                                 slot.style.zIndex = '';
                             });
                         }

                         this.isShaking = true;
                         setTimeout(() => { this.isShaking = false; }, 450);

                         this.$nextTick(() => {
                             const last = this.getInput(5);
                             if (last) {
                                 last.focus();
                                 last.select();
                             }
                         });
                     },

                     async triggerDeckVerify() {
                         if (this.isBusy) return;
                         const code = this.otpDigits.join('');
                         if (code.length < 6) {
                             this.errorMsg = 'Masukkan 6 digit kode OTP terlebih dahulu.';
                             this.isShaking = true;
                             setTimeout(() => { this.isShaking = false; }, 450);
                             const emptyIdx = this.otpDigits.findIndex(d => !d);
                             const target = this.getInput(emptyIdx >= 0 ? emptyIdx : 0);
                             if (target) target.focus();
                             return;
                         }

                         if (document.activeElement && typeof document.activeElement.blur === 'function') {
                             document.activeElement.blur();
                         }

                         this.errorMsg = '';
                         const startedAt = Date.now();

                         // Mulai animasi fan + stack & kirim request verifikasi secara paralel
                         const animPromise = this.animateFanAndStack();
                         const form = this.$refs.otpForm;
                         const formData = new FormData(form);
                         formData.set('otp', code);

                         try {
                             const [_, response] = await Promise.all([
                                 animPromise,
                                 fetch(form.action, {
                                     method: 'POST',
                                     headers: {
                                         'Accept': 'application/json',
                                         'X-Requested-With': 'XMLHttpRequest',
                                     },
                                     body: formData,
                                     credentials: 'same-origin',
                                 })
                             ]);

                             // Tahan spark minimal 650ms agar animasi checking terasa halus & tidak berkedip
                             const elapsed = Date.now() - startedAt;
                             const minHold = this.reducedMotion ? 0 : Math.max(0, 1150 - elapsed);
                             if (minHold > 0) {
                                 await new Promise(r => setTimeout(r, minHold));
                             }

                             if (response.status === 422) {
                                 const data = await response.json().catch(() => ({}));
                                 const msg = (data.errors && data.errors.otp && data.errors.otp[0])
                                     || data.message
                                     || 'Kode OTP yang Anda masukkan salah.';
                                 this.errorMsg = msg;
                                 await this.animateUnstackWithError();
                                 return;
                             }

                             if (response.ok) {
                                 this.deckState = 'success';
                                 await new Promise(r => setTimeout(r, this.reducedMotion ? 100 : 550));
                                 window.location.href = response.url || '{{ route('dashboard') }}';
                                 return;
                             }

                             // Fallback jika status tidak terduga (mis. CSRF expired 419)
                             form.submit();
                         } catch (err) {
                             form.submit();
                         }
                     }
                 }">

                {{-- Header Dinamis (Morph saat memeriksa / sukses) --}}
                <div class="text-center mb-6">
                    <div class="w-16 h-16 mx-auto mb-3 rounded-2xl flex items-center justify-center transition-colors duration-300"
                         :class="{
                             'bg-[#eff4ff] text-[#1a146b]': deckState === 'idle' || deckState === 'fanning',
                             'bg-[#1a146b] text-[#acf847] shadow-md': deckState === 'checking',
                             'bg-[#eaf7d8] text-[#416900]': deckState === 'success',
                             'bg-rose-50 text-rose-600': deckState === 'error'
                         }">
                        <span x-show="deckState === 'idle' || deckState === 'fanning'">
                            <x-lucide-mail-check class="w-7 h-7 shrink-0" />
                        </span>
                        <span x-show="deckState === 'checking'" x-cloak>
                            <x-lucide-shield-check class="w-7 h-7 shrink-0" />
                        </span>
                        <span x-show="deckState === 'success'" x-cloak>
                            <x-lucide-circle-check class="w-7 h-7 shrink-0" />
                        </span>
                        <span x-show="deckState === 'error'" x-cloak>
                            <x-lucide-circle-alert class="w-7 h-7 shrink-0" />
                        </span>
                    </div>

                    <h1 class="text-2xl font-black text-[#0b1c30] transition-all duration-200"
                        x-text="deckState === 'checking' ? 'Memeriksa kode Anda...' : (deckState === 'success' ? 'Verifikasi Berhasil!' : 'Verifikasi Email Anda')">
                        Verifikasi Email Anda
                    </h1>

                    <p class="mt-2 text-sm text-gray-600 leading-relaxed"
                       x-text="deckState === 'checking' ? 'Sebentar ya — kami sedang mencocokkan kode OTP Anda.' : (deckState === 'success' ? 'Akun Anda aktif. Mengalihkan ke LapangIn...' : 'Kami telah mengirimkan 6 digit kode OTP ke alamat email:')">
                        Kami telah mengirimkan 6 digit kode OTP ke alamat email:
                    </p>

                    <p x-show="deckState !== 'checking' && deckState !== 'success'"
                       class="font-bold text-gray-800 text-sm mt-1.5 bg-gray-50 py-1.5 px-3 rounded-lg inline-block border border-gray-200">
                        {{ $email }}
                    </p>
                </div>

                {{-- Alert Status --}}
                @if (session('status'))
                    <div class="mb-5 p-3 rounded-xl bg-green-50 border border-green-200 text-xs text-green-700 flex items-center gap-2">
                        <x-lucide-circle-check class="w-4 h-4 text-green-600 shrink-0" />
                        <span>{{ session('status') }}</span>
                    </div>
                @endif

                {{-- Alert Error (Server + Inline Fetch) --}}
                <div x-show="errorMsg" x-cloak role="alert"
                     class="mb-5 p-3 rounded-xl bg-red-50 border border-red-200 text-xs text-red-700 flex items-center gap-2 font-semibold">
                    <x-lucide-circle-alert class="w-4 h-4 text-red-600 shrink-0" />
                    <span x-text="errorMsg"></span>
                </div>

                {{-- Form OTP --}}
                <form x-ref="otpForm" method="POST" action="{{ route('register.otp.verify') }}" class="space-y-6" @submit.prevent="triggerDeckVerify()">
                    @csrf
                    <input type="hidden" name="otp" :value="otpDigits.join('')" required>

                    <div>
                        <label class="block text-center text-xs font-bold uppercase tracking-wider text-gray-600 mb-3"
                               x-text="deckState === 'checking' ? 'Memvalidasi 6 Digit OTP' : 'Masukkan 6 Digit Kode OTP'">
                            Masukkan 6 Digit Kode OTP
                        </label>

                        {{-- OTP Deck Stage --}}
                        <div class="otp-deck-stage" :class="isShaking ? 'otp-shake' : ''">
                            <div x-ref="otpGroup" class="relative flex justify-center gap-2 sm:gap-2.5" @paste="handlePaste($event)">
                                <template x-for="(digit, idx) in 6" :key="idx">
                                    <div class="otp-slot"
                                         :class="{
                                             'is-filled': !!otpDigits[idx] && deckState === 'idle',
                                             'is-stacked': deckState === 'checking' || deckState === 'success',
                                             'is-error': deckState === 'error'
                                         }">
                                        <input
                                            type="text"
                                            inputmode="numeric"
                                            autocomplete="one-time-code"
                                            maxlength="6"
                                            :readonly="isBusy"
                                            :aria-label="'Digit OTP ke-' + (idx + 1)"
                                            class="otp-slot-input w-11 h-14 sm:w-12 sm:h-[58px] text-center text-xl font-black text-[#1a146b] bg-[#f8faff] border border-gray-200 rounded-xl focus:bg-white focus:border-[#1a146b] focus:ring-2 focus:ring-[#1a146b]/20 outline-none shadow-xs"
                                            @input="handleInput(idx, $event)"
                                            @keydown="handleKeyDown(idx, $event)"
                                            @focus="$event.target.select()"
                                        >

                                        {{-- Running SVG Border Spark & Checkmark menempel 100% pada kartu teratas (idx === 5) --}}
                                        <template x-if="idx === 5">
                                            <div x-show="deckState === 'checking' || deckState === 'success'"
                                                 x-cloak
                                                 x-transition:enter="transition ease-out duration-200"
                                                 x-transition:enter-start="opacity-0"
                                                 x-transition:enter-end="opacity-100"
                                                 class="otp-deck-overlay">
                                                <svg x-show="deckState === 'checking'" class="otp-spark-svg" viewBox="0 0 48 58" preserveAspectRatio="none" aria-hidden="true">
                                                    <rect x="1" y="1" width="46" height="56" rx="12" pathLength="100" class="otp-spark-track" />
                                                    <rect x="1" y="1" width="46" height="56" rx="12" pathLength="100" class="otp-spark-runner" />
                                                    <rect x="1" y="1" width="46" height="56" rx="12" pathLength="100" class="otp-spark-runner-2" />
                                                </svg>

                                                <span x-show="deckState === 'checking'" class="text-[#acf847]">
                                                    <x-lucide-lock class="w-5 h-5 shrink-0" />
                                                </span>

                                                <span x-show="deckState === 'success'"
                                                      x-transition:enter="transition ease-out duration-200"
                                                      x-transition:enter-start="opacity-0 scale-50"
                                                      x-transition:enter-end="opacity-100 scale-100"
                                                      class="w-8 h-8 rounded-full bg-[#acf847] text-[#102000] flex items-center justify-center shadow-md">
                                                    <x-lucide-check class="w-5 h-5 stroke-[3] shrink-0" />
                                                </span>
                                            </div>
                                        </template>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>

                    {{-- Countdown Timer --}}
                    <div class="text-center">
                        <template x-if="!isExpired">
                            <p class="text-xs text-gray-600 font-medium">
                                Kode kedaluwarsa dalam:
                                <span class="font-bold text-[#1a146b]" x-text="timerText"></span>
                            </p>
                        </template>
                        <template x-if="isExpired">
                            <p class="text-xs text-red-600 font-bold">
                                Kode OTP telah kedaluwarsa. Silakan minta kode baru di bawah ini.
                            </p>
                        </template>
                    </div>

                    <button
                        type="submit"
                        :disabled="isBusy"
                        class="w-full py-3.5 px-4 rounded-xl bg-[#1a146b] hover:bg-[#120d52] disabled:opacity-65 disabled:cursor-not-allowed active:scale-[0.99] text-white font-bold text-sm shadow-md transition flex items-center justify-center gap-2 cursor-pointer"
                    >
                        <span x-text="deckState === 'checking' ? 'Memverifikasi...' : (deckState === 'success' ? 'Berhasil!' : 'Verifikasi & Lanjutkan')">Verifikasi &amp; Lanjutkan</span>
                        <span x-show="!isBusy" class="inline-flex">
                            <x-lucide-arrow-right class="w-5 h-5 shrink-0" />
                        </span>
                    </button>
                </form>

                {{-- Resend OTP Section --}}
                <div class="mt-6 pt-6 border-t border-gray-100 text-center">
                    <p class="text-xs text-gray-600 mb-3">Tidak menerima email atau kode tidak muncul?</p>
                    <form method="POST" action="{{ route('register.otp.resend') }}" x-data="{ sending: false }" @submit="sending = true">
                        @csrf
                        <button
                            type="submit"
                            :disabled="sending || isBusy"
                            class="inline-flex items-center gap-1.5 text-xs font-bold text-[#1a146b] hover:text-[#0b1c30] hover:underline transition cursor-pointer disabled:opacity-50"
                        >
                            <span class="inline-flex" :class="sending ? 'animate-spin' : ''">
                                <x-lucide-refresh-cw class="w-4 h-4 shrink-0" />
                            </span>
                            <span x-text="sending ? 'Mengirim ulang...' : 'Kirim Ulang Kode OTP'"></span>
                        </button>
                    </form>
                </div>
            </div>
        </main>

        {{-- Footer Simple --}}
        <div class="text-center text-xs text-gray-600 py-4">
            &copy; {{ date('Y') }} {{ config('app.name') }}. Seluruh hak cipta dilindungi.
        </div>
    </div>
</x-guest-layout>
