<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Kasir • LapangIn')</title>
    <meta name="description" content="Panel Web POS Kasir LapangIn untuk scan QR E-Tiket, pelunasan tunai, walk-in booking, dan persetujuan reschedule.">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/02_Icon_App.svg') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('images/02_Icon_App.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/02_Icon_App.png') }}">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com"/>
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin/>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet"/>

    <style>
        @media print {
            aside,
            header,
            nav,
            button,
            .print\:hidden,
            .no-print,
            .lapangin-toast-stack,
            .lapangin-toast,
            .lapangin-tooltip,
            #scanner-loading-spinner,
            #scanner-toast {
                display: none !important;
            }
            body {
                background: #ffffff !important;
                color: #000000 !important;
            }
        }
    </style>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

@php
    $pendingRescheduleCount = (int) ($kasirPendingRescheduleCount ?? 0);
    $currentHour = (int) now()->timezone('Asia/Jakarta')->format('H');
    if ($currentHour >= 7 && $currentHour < 15) {
        $shiftLabel = 'Shift Pagi (07:00 – 15:00 WIB)';
    } elseif ($currentHour >= 15 && $currentHour < 23) {
        $shiftLabel = 'Shift Malam (15:00 – 23:00 WIB)';
    } else {
        $shiftLabel = 'Shift Dini Hari (23:00 – 07:00 WIB)';
    }
@endphp

<body class="bg-[#f8f9ff] text-[#0b1c30] min-h-screen antialiased flex"
      x-data="{
          sidebarCollapsed: localStorage.getItem('lapangin_kasir_sidebar') === 'collapsed',
          mobileSidebarOpen: false,
          toggleSidebar() {
              if (window.innerWidth < 1024) {
                  this.mobileSidebarOpen = !this.mobileSidebarOpen;
                  return;
              }
              this.sidebarCollapsed = !this.sidebarCollapsed;
              localStorage.setItem('lapangin_kasir_sidebar', this.sidebarCollapsed ? 'collapsed' : 'expanded');
          }
      }"
      @keydown.escape.window="mobileSidebarOpen = false">

    {{-- Mobile Backdrop --}}
    <div x-show="mobileSidebarOpen"
         x-cloak
         @click="mobileSidebarOpen = false"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="lg:hidden print:hidden fixed inset-0 z-40 bg-slate-900/30 backdrop-blur-[2px]"
         aria-hidden="true"></div>

    {{-- Collapsible Left Sidebar --}}
    <aside
        class="print:hidden fixed left-0 top-0 h-full w-72 px-4 -translate-x-full lg:translate-x-0 lg:w-72 lg:px-4 overflow-y-auto bg-[#eff4ff] z-50 flex flex-col justify-between py-5 shadow-[0_1px_8px_rgba(0,0,0,0.04)] border-r border-[#e5eeff] transition-all duration-200 ease-out"
        :class="[
            sidebarCollapsed ? 'lg:w-20 lg:px-2.5' : 'lg:w-72 lg:px-4',
            mobileSidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'
        ]">
        <div class="flex flex-col gap-4">
            {{-- Brand Logo Resmi LapangIn --}}
            <div class="flex items-center justify-between min-h-[44px]" :class="sidebarCollapsed ? 'lg:justify-center lg:px-0 px-2' : 'px-2'">
                <a href="{{ route('kasir.index') }}" class="flex items-center hover:opacity-90 transition" aria-label="LapangIn Kasir">
                    <span :class="sidebarCollapsed ? 'lg:hidden' : ''">
                        <x-application-logo class="h-8 w-auto" />
                    </span>
                    <img src="{{ asset('images/02_Icon_App.svg') }}"
                         alt="LapangIn"
                         width="36"
                         height="36"
                         decoding="async"
                         class="hidden h-9 w-9 object-contain"
                         :class="sidebarCollapsed ? 'lg:block' : 'hidden'">
                </a>

                {{-- Tombol Tutup di Mobile --}}
                <button type="button"
                        @click="mobileSidebarOpen = false"
                        class="lg:hidden w-9 h-9 rounded-lg flex items-center justify-center text-[#474651] hover:bg-[#dce9ff] transition cursor-pointer shrink-0"
                        aria-label="Tutup menu">
                    <x-lucide-x class="w-4 h-4" />
                </button>
            </div>

            {{-- Venue Badge --}}
            <div class="px-3 py-2 rounded-xl bg-[#e5eeff] flex items-center justify-between"
                 :class="sidebarCollapsed ? 'lg:hidden' : ''">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#416900] shrink-0"></span>
                    <span class="text-xs font-semibold text-[#0b1c30] truncate">{{ config('app.venue_name', 'LapangIn Venue') }}</span>
                </div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-[#1a146b] shrink-0">Kasir</span>
            </div>

            {{-- Navigation Links (Dikelompokkan per Kategori) --}}
            <nav class="flex flex-col gap-1 mt-1">
                {{-- Grup 1: Check-in & POS --}}
                <p class="px-3.5 pt-1 pb-1 text-[10px] font-extrabold uppercase tracking-wider text-[#474651]/75"
                   :class="sidebarCollapsed ? 'lg:hidden' : ''">Check-in &amp; POS</p>

                <a href="{{ route('kasir.index') }}"
                   title="Check-in & Validasi"
                   class="flex items-center gap-3 py-2.5 rounded-xl transition-all text-sm font-semibold {{ request()->routeIs('kasir.index') ? 'bg-[#1a146b] text-white shadow-md' : 'text-[#474651] hover:bg-[#dce9ff] hover:text-[#0b1c30]' }}"
                   :class="sidebarCollapsed ? 'lg:justify-center lg:px-0 px-3.5' : 'px-3.5'">
                    <x-lucide-shield-check class="w-5 h-5 shrink-0" />
                    <span class="truncate" :class="sidebarCollapsed ? 'lg:hidden' : ''">Check-in &amp; Validasi</span>
                </a>

                <a href="{{ route('kasir.checkin.index') }}"
                   title="Scanner & Struk POS"
                   class="flex items-center gap-3 py-2.5 rounded-xl transition-all text-sm font-semibold {{ request()->routeIs('kasir.checkin.*') || request()->routeIs('kasir.struk') ? 'bg-[#1a146b] text-white shadow-md' : 'text-[#474651] hover:bg-[#dce9ff] hover:text-[#0b1c30]' }}"
                   :class="sidebarCollapsed ? 'lg:justify-center lg:px-0 px-3.5' : 'px-3.5'">
                    <x-lucide-scan-barcode class="w-5 h-5 shrink-0" />
                    <span class="truncate" :class="sidebarCollapsed ? 'lg:hidden' : ''">Scanner &amp; Struk POS</span>
                </a>

                <a href="{{ route('kasir.scan') }}"
                   title="Scan Kamera QR"
                   class="flex items-center gap-3 py-2.5 rounded-xl transition-all text-sm font-semibold {{ request()->routeIs('kasir.scan') ? 'bg-[#1a146b] text-white shadow-md' : 'text-[#474651] hover:bg-[#dce9ff] hover:text-[#0b1c30]' }}"
                   :class="sidebarCollapsed ? 'lg:justify-center lg:px-0 px-3.5' : 'px-3.5'">
                    <x-lucide-scan-line class="w-5 h-5 shrink-0" />
                    <span class="truncate" :class="sidebarCollapsed ? 'lg:hidden' : ''">Scan Kamera QR</span>
                </a>

                {{-- Grup 2: Reservasi --}}
                <p class="px-3.5 pt-4 pb-1 text-[10px] font-extrabold uppercase tracking-wider text-[#474651]/75"
                   :class="sidebarCollapsed ? 'lg:hidden' : ''">Reservasi</p>
                <div class="hidden my-2 border-t border-[#dce9ff]" :class="sidebarCollapsed ? 'lg:block' : 'hidden'"></div>

                <a href="{{ route('kasir.jadwal') }}"
                   title="Jadwal & Walk-in"
                   class="flex items-center gap-3 py-2.5 rounded-xl transition-all text-sm font-semibold {{ request()->routeIs('kasir.jadwal') ? 'bg-[#1a146b] text-white shadow-md' : 'text-[#474651] hover:bg-[#dce9ff] hover:text-[#0b1c30]' }}"
                   :class="sidebarCollapsed ? 'lg:justify-center lg:px-0 px-3.5' : 'px-3.5'">
                    <x-lucide-calendar-days class="w-5 h-5 shrink-0" />
                    <span class="truncate" :class="sidebarCollapsed ? 'lg:hidden' : ''">Jadwal &amp; Walk-in</span>
                </a>

                <a href="{{ route('kasir.reschedule') }}"
                   title="Approval Reschedule"
                   class="relative flex items-center justify-between py-2.5 rounded-xl transition-all text-sm font-semibold {{ request()->routeIs('kasir.reschedule') ? 'bg-[#1a146b] text-white shadow-md' : 'text-[#474651] hover:bg-[#dce9ff] hover:text-[#0b1c30]' }}"
                   :class="sidebarCollapsed ? 'lg:justify-center lg:px-0 px-3.5' : 'px-3.5'">
                    <div class="flex items-center gap-3 min-w-0">
                        <x-lucide-clock class="w-5 h-5 shrink-0" />
                        <span class="truncate" :class="sidebarCollapsed ? 'lg:hidden' : ''">Approval Reschedule</span>
                    </div>
                    @if($pendingRescheduleCount > 0)
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-extrabold bg-[#acf847] text-[#102000] shadow-xs shrink-0"
                              :class="sidebarCollapsed ? 'lg:hidden' : ''">
                            {{ $pendingRescheduleCount }}
                        </span>
                        <span class="hidden absolute top-1.5 right-1.5 w-2.5 h-2.5 rounded-full bg-[#acf847] ring-2 ring-[#eff4ff]"
                              :class="sidebarCollapsed ? 'lg:block' : 'hidden'"></span>
                    @endif
                </a>

                {{-- Grup 3: Keuangan Shift --}}
                <p class="px-3.5 pt-4 pb-1 text-[10px] font-extrabold uppercase tracking-wider text-[#474651]/75"
                   :class="sidebarCollapsed ? 'lg:hidden' : ''">Keuangan Shift</p>
                <div class="hidden my-2 border-t border-[#dce9ff]" :class="sidebarCollapsed ? 'lg:block' : 'hidden'"></div>

                <a href="{{ route('kasir.tutup-shift') }}"
                   title="Rekonsiliasi Tutup Shift"
                   class="flex items-center gap-3 py-2.5 rounded-xl transition-all text-sm font-semibold {{ request()->routeIs('kasir.tutup-shift') ? 'bg-[#1a146b] text-white shadow-md' : 'text-[#474651] hover:bg-[#dce9ff] hover:text-[#0b1c30]' }}"
                   :class="sidebarCollapsed ? 'lg:justify-center lg:px-0 px-3.5' : 'px-3.5'">
                    <x-lucide-calculator class="w-5 h-5 shrink-0" />
                    <span class="truncate" :class="sidebarCollapsed ? 'lg:hidden' : ''">Tutup Shift</span>
                </a>
            </nav>
        </div>

        {{-- Kasir Profile Card & Logout --}}
        <div class="rounded-2xl bg-white shadow-sm border border-[#e5eeff] flex items-center justify-between transition-all"
             :class="sidebarCollapsed ? 'lg:p-2 lg:justify-center p-3.5' : 'p-3.5'">
            <div class="flex items-center gap-2.5 min-w-0" :class="sidebarCollapsed ? 'lg:hidden' : ''">
                <div class="w-8 h-8 rounded-full bg-[#1a146b] flex items-center justify-center text-white text-xs font-bold shadow-xs shrink-0">
                    {{ strtoupper(substr(Auth::user()?->nama ?? 'K', 0, 1)) }}
                </div>
                <div class="flex flex-col min-w-0">
                    <span class="text-xs font-bold text-[#0b1c30] leading-tight truncate max-w-[130px]">{{ Auth::user()?->nama ?? 'Kasir LapangIn' }}</span>
                    <span class="text-[10px] text-[#474651]">Operator Kasir</span>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="text-[#474651] hover:text-[#ba1a1a] transition-colors p-1.5 rounded-lg hover:bg-red-50 cursor-pointer" title="Keluar Sesi Kasir" aria-label="Keluar Sesi Kasir">
                    <x-lucide-log-out class="w-5 h-5 shrink-0" />
                </button>
            </form>
        </div>
    </aside>

    {{-- Main Workspace --}}
    <div class="flex-1 min-w-0 overflow-x-clip flex flex-col min-h-screen lg:pl-72 transition-all duration-200 ease-out print:!pl-0"
         :class="sidebarCollapsed ? 'lg:pl-20' : 'lg:pl-72'">

        {{-- Topbar Header --}}
        <header class="print:hidden fixed top-0 left-0 lg:left-72 right-0 h-16 bg-[#f8f9ff]/92 backdrop-blur-md shadow-[0_1px_8px_rgba(0,0,0,0.04)] z-40 flex items-center justify-between px-4 sm:px-6 lg:px-8 border-b border-[#e5eeff] transition-all duration-200 ease-out"
                :class="sidebarCollapsed ? 'lg:left-20' : 'lg:left-72'">
            <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                {{-- Tombol Buka / Tutup Sidebar --}}
                <button type="button"
                        @click="toggleSidebar()"
                        class="w-10 h-10 rounded-xl border border-[#dce9ff] bg-white hover:bg-[#eff4ff] text-[#1a146b] flex items-center justify-center transition cursor-pointer shrink-0 shadow-2xs"
                        :title="sidebarCollapsed ? 'Buka menu samping' : 'Tutup menu samping'"
                        aria-label="Toggle menu samping">
                    <span x-show="!sidebarCollapsed" class="hidden lg:inline-flex">
                        <x-lucide-panel-left-close class="w-4 h-4" />
                    </span>
                    <span x-show="sidebarCollapsed" x-cloak class="hidden lg:inline-flex">
                        <x-lucide-panel-left-open class="w-4 h-4" />
                    </span>
                    <span class="lg:hidden inline-flex">
                        <x-lucide-menu class="w-4 h-4" />
                    </span>
                </button>

                <div class="flex items-center gap-2 min-w-0">
                    <span class="text-sm font-headline font-bold text-[#0b1c30] truncate">{{ config('app.venue_name', 'LapangIn Venue') }}</span>
                    <span class="hidden sm:inline-block text-[11px] font-semibold uppercase px-2 py-0.5 rounded bg-[#eaf7d8] text-[#416900] shrink-0">
                        Kasir
                    </span>
                </div>

                <div class="h-4 w-[1px] bg-[#c8c5d3] hidden md:block"></div>
                <div class="hidden md:flex items-center gap-2 text-xs text-[#474651] shrink-0">
                    <x-lucide-clock class="w-4 h-4 shrink-0" />
                    <span>{{ $shiftLabel }}</span>
                </div>
            </div>

            {{-- Right Actions & Clickable Kasir Account Dropdown --}}
            <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                <a href="{{ route('kasir.scan') }}"
                   class="inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-2 sm:py-1.5 min-h-[38px] rounded-xl bg-[#eff4ff] hover:bg-[#dce9ff] text-[#1a146b] border border-[#dce9ff] text-[11px] sm:text-xs font-bold whitespace-nowrap transition"
                   title="Buka Pemindai Kamera QR">
                    <x-lucide-scan-line class="w-4 h-4 shrink-0" />
                    <span>Scan QR</span>
                </a>

                <div class="relative" x-data="{ accountOpen: false }" @click.outside="accountOpen = false" @keydown.escape.window="accountOpen = false">
                    <button type="button"
                            @click="accountOpen = !accountOpen"
                            :aria-expanded="accountOpen"
                            class="inline-flex items-center gap-2 pl-1 pr-2.5 py-1 rounded-full border border-[#dce9ff] bg-white hover:bg-[#eff4ff] transition cursor-pointer shadow-2xs"
                            aria-label="Menu Akun Kasir">
                        <span class="w-8 h-8 rounded-full bg-[#1a146b] flex items-center justify-center text-white text-xs font-bold shadow-xs">
                            {{ strtoupper(substr(Auth::user()?->nama ?? 'K', 0, 1)) }}
                        </span>
                        <span class="hidden sm:inline text-xs font-bold text-[#0b1c30] max-w-[120px] truncate">
                            {{ Auth::user()?->nama ?? 'Kasir' }}
                        </span>
                        <span class="text-gray-500 transition-transform duration-150" :class="accountOpen ? 'rotate-180 text-[#1a146b]' : ''">
                            <x-lucide-chevron-down class="w-3.5 h-3.5" />
                        </span>
                    </button>

                    <div x-show="accountOpen"
                         x-cloak
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                         x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
                         class="absolute right-0 mt-2 w-60 rounded-2xl bg-white shadow-xl border border-gray-100 py-2 z-50 text-xs">
                        <div class="px-4 py-2.5 border-b border-gray-100">
                            <p class="text-[10px] font-extrabold uppercase tracking-wider text-[#416900]">Operator Kasir</p>
                            <p class="text-xs font-extrabold text-[#0b1c30] truncate mt-0.5">{{ Auth::user()?->nama ?? 'Kasir LapangIn' }}</p>
                            <p class="text-[11px] text-gray-600 truncate">{{ Auth::user()?->email ?? '' }}</p>
                        </div>

                        <div class="py-1">
                            <a href="{{ route('kasir.index') }}" class="flex items-center gap-2.5 px-4 py-2 font-semibold text-gray-700 hover:bg-[#f4f7ff] hover:text-[#1a146b] transition">
                                <x-lucide-shield-check class="w-4 h-4 text-[#1a146b] shrink-0" />
                                <span>Check-in &amp; Validasi</span>
                            </a>
                            <a href="{{ route('kasir.tutup-shift') }}" class="flex items-center gap-2.5 px-4 py-2 font-semibold text-gray-700 hover:bg-[#f4f7ff] hover:text-[#1a146b] transition">
                                <x-lucide-calculator class="w-4 h-4 text-[#1a146b] shrink-0" />
                                <span>Tutup Shift</span>
                            </a>
                            <a href="{{ route('home') }}" target="_blank" rel="noopener noreferrer" class="flex items-center gap-2.5 px-4 py-2 font-semibold text-gray-700 hover:bg-[#f4f7ff] hover:text-[#1a146b] transition">
                                <x-lucide-external-link class="w-4 h-4 text-[#1a146b] shrink-0" />
                                <span>Lihat Situs Pelanggan</span>
                            </a>
                        </div>

                        <div class="border-t border-gray-100 pt-1">
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="w-full text-left flex items-center gap-2.5 px-4 py-2 font-bold text-red-600 hover:bg-red-50 transition cursor-pointer">
                                    <x-lucide-log-out class="w-4 h-4 shrink-0" />
                                    <span>Keluar Sesi Kasir</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        {{-- Main Workspace --}}
        <main class="w-full min-w-0 pt-16 flex-1 bg-[#f8f9ff] print:pt-0 print:bg-white">
            @yield('content')
        </main>

    </div>

</body>
</html>
