<x-guest-layout :title="'Lupa Kata Sandi — LapangIn'">
    <div class="min-h-screen bg-[#f8f9ff] py-5 sm:py-8 px-4 sm:px-6 lg:px-8 flex flex-col justify-between"
         x-data="{ submitting: false }"
         @pageshow.window="submitting = false">

        {{-- Top Navigation --}}
        <div class="max-w-5xl mx-auto w-full flex items-center justify-between mb-6">
            <a href="{{ route('login') }}"
               class="inline-flex items-center gap-2 px-3 py-2 rounded-xl text-xs sm:text-sm font-bold text-gray-600 hover:text-[#1a146b] hover:bg-white transition shadow-2xs border border-transparent hover:border-[#e5eeff]">
                <x-lucide-arrow-left class="w-4 h-4 shrink-0" />
                <span>Kembali ke Login</span>
            </a>

            <a href="{{ route('home') }}" class="hover:opacity-90 transition" aria-label="LapangIn">
                <x-application-logo />
            </a>
        </div>

        {{-- Main Card --}}
        <main class="max-w-[440px] mx-auto w-full my-auto">
            <div class="bg-white rounded-3xl shadow-xl shadow-[#1a146b]/[0.06] border border-[#e5eeff] overflow-hidden">
                {{-- Top Accent Strip --}}
                <div class="h-1.5 w-full bg-[#1a146b] flex">
                    <div class="w-1/3 h-full bg-[#acf847]"></div>
                </div>

                <div class="p-6 sm:p-8">
                    {{-- Header Centered --}}
                    <div class="text-center">
                        <div class="flex justify-center mb-3">
                            <x-icons.password-reset class="w-24 h-24 text-[#1a146b]" />
                        </div>

                        {{-- 2-Step Indicator --}}
                        <div class="flex items-center justify-center gap-2 text-[11px] font-bold mb-4">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-[#1a146b] text-white">
                                <span class="w-1.5 h-1.5 rounded-full bg-[#acf847]"></span>
                                <span>1. Verifikasi Email</span>
                            </span>
                            <span class="w-4 h-px bg-gray-300" aria-hidden="true"></span>
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-gray-100 text-gray-600">
                                <span>2. Sandi Baru</span>
                            </span>
                        </div>

                        <h1 class="text-2xl font-headline font-black text-[#0b1c30] tracking-tight">
                            Lupa Kata Sandi?
                        </h1>

                        <p class="text-sm text-gray-600 mt-1.5 leading-relaxed">
                            Masukkan alamat email akun LapangIn Anda. Kami akan mengirimkan tautan pemulihan kata sandi.
                        </p>
                    </div>

                    {{-- Session Status --}}
                    @if (session('status'))
                        <div class="mt-5 p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-xs font-semibold text-emerald-800 flex items-start gap-2.5">
                            <x-lucide-circle-check class="w-4 h-4 shrink-0 mt-0.5 text-emerald-700" />
                            <span>{{ session('status') }}</span>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('password.email') }}" @submit="submitting = true" class="mt-6 space-y-4">
                        @csrf

                        <div>
                            <label for="email" class="text-[11px] font-bold uppercase tracking-wider text-gray-700 block mb-1.5">
                                EMAIL TERDAFTAR
                            </label>

                            <div class="relative rounded-xl bg-[#f4f7ff] border border-[#e5eeff] focus-within:border-[#1a146b] focus-within:bg-white focus-within:ring-2 focus-within:ring-[#1a146b]/15 transition">
                                <x-lucide-mail class="text-gray-400 absolute left-3.5 top-1/2 -translate-y-1/2 w-5 h-5 pointer-events-none shrink-0" />
                                <input
                                    id="email"
                                    type="email"
                                    name="email"
                                    value="{{ old('email') }}"
                                    required
                                    autofocus
                                    autocomplete="email"
                                    placeholder="nama@email.com"
                                    class="w-full pl-11 pr-4 py-3 bg-transparent text-sm text-gray-900 font-medium placeholder:text-gray-400 outline-none border-none focus:ring-0"
                                >
                            </div>

                            @if ($errors->has('email'))
                                <p class="text-xs text-red-700 font-medium mt-1.5 flex items-center gap-1">
                                    <x-lucide-circle-alert class="w-4 h-4 shrink-0" />
                                    <span>{{ $errors->first('email') }}</span>
                                </p>
                            @endif
                        </div>

                        <button
                            type="submit"
                            :disabled="submitting"
                            :class="submitting ? 'opacity-85 cursor-wait' : 'hover:bg-[#130f52] active:scale-[0.99] cursor-pointer'"
                            class="w-full py-3.5 px-6 rounded-xl bg-[#1a146b] text-white font-headline font-bold text-sm shadow-md shadow-[#1a146b]/20 transition flex items-center justify-center gap-2"
                        >
                            <span x-show="!submitting" class="inline-flex items-center justify-center gap-2">
                                <span>Kirim Tautan Pemulihan</span>
                                <x-lucide-send class="w-4 h-4 text-[#acf847] shrink-0" />
                            </span>
                            <span x-show="submitting" style="display: none;" class="inline-flex items-center justify-center gap-2">
                                <svg class="w-4 h-4 animate-spin text-[#acf847] shrink-0" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                                    <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path>
                                </svg>
                                <span>Mengirim Tautan...</span>
                            </span>
                        </button>
                    </form>

                    <p class="mt-4 text-center text-[11px] text-gray-600 leading-relaxed">
                        Tautan pemulihan berlaku <strong>60 menit</strong>. Cek juga folder Spam jika belum masuk.
                    </p>

                    <div class="mt-5 pt-5 border-t border-gray-100 text-center">
                        <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#1a146b] hover:underline">
                            <x-lucide-arrow-left class="w-3.5 h-3.5 shrink-0" />
                            <span>Ingat kata sandi? Masuk sekarang</span>
                        </a>
                    </div>
                </div>
            </div>
        </main>

        {{-- Footer --}}
        <footer class="max-w-5xl mx-auto w-full text-center py-6 mt-6">
            <p class="text-xs text-gray-600">
                &copy; {{ date('Y') }} LapangIn
            </p>
        </footer>

    </div>
</x-guest-layout>
