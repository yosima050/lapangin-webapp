<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>@yield('title', 'Admin Venue - LapangIn')</title>
    <meta name="description" content="Dashboard Admin Venue LapangIn untuk mengelola lapangan, tarif, pegawai, transaksi, dan laporan keuangan.">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/02_Icon_App.svg') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('images/02_Icon_App.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/02_Icon_App.png') }}">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com"/>
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin/>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet"/>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-[#f8f9ff] text-[#0b1c30] min-h-screen antialiased flex"
      x-data="{
          sidebarCollapsed: localStorage.getItem('lapangin_admin_sidebar') === 'collapsed',
          mobileSidebarOpen: false,
          toggleSidebar() {
              if (window.innerWidth < 1024) {
                  this.mobileSidebarOpen = !this.mobileSidebarOpen;
                  return;
              }
              this.sidebarCollapsed = !this.sidebarCollapsed;
              localStorage.setItem('lapangin_admin_sidebar', this.sidebarCollapsed ? 'collapsed' : 'expanded');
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
        class="print:hidden fixed left-0 top-0 h-full w-72 px-4 bg-[#eff4ff] z-50 flex flex-col justify-between py-5 shadow-[0_1px_8px_rgba(0,0,0,0.04)] border-r border-[#e5eeff] transition-all duration-200 ease-out"
        :class="[
            sidebarCollapsed ? 'lg:w-20 lg:px-2.5' : 'lg:w-72 lg:px-4',
            mobileSidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'
        ]">
        <div class="flex flex-col gap-4">
            {{-- Brand Logo Resmi LapangIn --}}
            <div class="flex items-center justify-between min-h-[44px]" :class="sidebarCollapsed ? 'lg:justify-center lg:px-0 px-2' : 'px-2'">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center hover:opacity-90 transition" aria-label="LapangIn Admin">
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
                        class="lg:hidden w-8 h-8 rounded-lg flex items-center justify-center text-[#474651] hover:bg-[#dce9ff] transition cursor-pointer"
                        aria-label="Tutup menu">
                    <x-lucide-x class="w-4 h-4" />
                </button>
            </div>

            {{-- Venue Status Card --}}
            <div class="px-3 py-2 rounded-xl bg-[#e5eeff] flex items-center justify-between"
                 :class="sidebarCollapsed ? 'lg:hidden' : ''">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#416900] shrink-0"></span>
                    <span class="text-xs font-semibold text-[#0b1c30] truncate">{{ config('app.venue_name', 'LapangIn Venue') }}</span>
                </div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-[#416900] shrink-0">Aktif</span>
            </div>

            {{-- Navigation Links (Dikelompokkan per Kategori) --}}
            <nav class="flex flex-col gap-1 mt-1">
                {{-- Grup 1: Utama --}}
                <p class="px-3.5 pt-1 pb-1 text-[10px] font-extrabold uppercase tracking-wider text-[#474651]/75"
                   :class="sidebarCollapsed ? 'lg:hidden' : ''">Utama</p>

                <a href="{{ route('admin.dashboard') }}"
                   title="Dashboard Overview"
                   class="flex items-center gap-3 py-2.5 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('admin.dashboard') ? 'bg-[#1a146b] text-white shadow-md' : 'text-[#474651] hover:bg-[#dce9ff] hover:text-[#0b1c30]' }}"
                   :class="sidebarCollapsed ? 'lg:justify-center lg:px-0 px-3.5' : 'px-3.5'">
                    <x-lucide-layout-dashboard class="w-5 h-5 shrink-0" />
                    <span class="truncate" :class="sidebarCollapsed ? 'lg:hidden' : ''">Dashboard Overview</span>
                </a>

                {{-- Grup 2: Venue & Tarif --}}
                <p class="px-3.5 pt-4 pb-1 text-[10px] font-extrabold uppercase tracking-wider text-[#474651]/75"
                   :class="sidebarCollapsed ? 'lg:hidden' : ''">Venue &amp; Tarif</p>
                <div class="hidden my-2 border-t border-[#dce9ff]" :class="sidebarCollapsed ? 'lg:block' : 'hidden'"></div>

                <a href="{{ route('admin.lapangan.index') }}"
                   title="Kelola Lapangan & Tarif"
                   class="flex items-center gap-3 py-2.5 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('admin.lapangan.*') ? 'bg-[#1a146b] text-white shadow-md' : 'text-[#474651] hover:bg-[#dce9ff] hover:text-[#0b1c30]' }}"
                   :class="sidebarCollapsed ? 'lg:justify-center lg:px-0 px-3.5' : 'px-3.5'">
                    <x-icons.sport class="w-5 h-5 shrink-0" />
                    <span class="truncate" :class="sidebarCollapsed ? 'lg:hidden' : ''">Kelola Lapangan &amp; Tarif</span>
                </a>

                <a href="{{ route('admin.harga-khusus.index') }}"
                   title="Pengaturan Harga Khusus"
                   class="flex items-center gap-3 py-2.5 rounded-xl text-sm font-semibold transition-all {{ (request()->routeIs('admin.custom-price') || request()->routeIs('admin.harga-khusus.*')) ? 'bg-[#1a146b] text-white shadow-md' : 'text-[#474651] hover:bg-[#dce9ff] hover:text-[#0b1c30]' }}"
                   :class="sidebarCollapsed ? 'lg:justify-center lg:px-0 px-3.5' : 'px-3.5'">
                    <x-lucide-calendar-check class="w-5 h-5 shrink-0" />
                    <span class="truncate" :class="sidebarCollapsed ? 'lg:hidden' : ''">Pengaturan Harga Khusus</span>
                </a>

                <a href="{{ route('admin.perlengkapan.index') }}"
                   title="Kelola Perlengkapan"
                   class="flex items-center gap-3 py-2.5 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('admin.perlengkapan.*') ? 'bg-[#1a146b] text-white shadow-md' : 'text-[#474651] hover:bg-[#dce9ff] hover:text-[#0b1c30]' }}"
                   :class="sidebarCollapsed ? 'lg:justify-center lg:px-0 px-3.5' : 'px-3.5'">
                    <x-lucide-trophy class="w-5 h-5 shrink-0" />
                    <span class="truncate" :class="sidebarCollapsed ? 'lg:hidden' : ''">Kelola Perlengkapan</span>
                </a>

                {{-- Grup 3: Operasional --}}
                <p class="px-3.5 pt-4 pb-1 text-[10px] font-extrabold uppercase tracking-wider text-[#474651]/75"
                   :class="sidebarCollapsed ? 'lg:hidden' : ''">Operasional</p>
                <div class="hidden my-2 border-t border-[#dce9ff]" :class="sidebarCollapsed ? 'lg:block' : 'hidden'"></div>

                <a href="{{ route('admin.pegawai.index') }}"
                   title="Kelola Pegawai / Kasir"
                   class="flex items-center gap-3 py-2.5 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('admin.pegawai.*') ? 'bg-[#1a146b] text-white shadow-md' : 'text-[#474651] hover:bg-[#dce9ff] hover:text-[#0b1c30]' }}"
                   :class="sidebarCollapsed ? 'lg:justify-center lg:px-0 px-3.5' : 'px-3.5'">
                    <x-lucide-badge-check class="w-5 h-5 shrink-0" />
                    <span class="truncate" :class="sidebarCollapsed ? 'lg:hidden' : ''">Kelola Pegawai / Kasir</span>
                </a>

                <a href="{{ route('admin.laporan.index') }}"
                   title="Laporan & Analitik"
                   class="flex items-center gap-3 py-2.5 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('admin.laporan.*') ? 'bg-[#1a146b] text-white shadow-md' : 'text-[#474651] hover:bg-[#dce9ff] hover:text-[#0b1c30]' }}"
                   :class="sidebarCollapsed ? 'lg:justify-center lg:px-0 px-3.5' : 'px-3.5'">
                    <x-lucide-bar-chart-3 class="w-5 h-5 shrink-0" />
                    <span class="truncate" :class="sidebarCollapsed ? 'lg:hidden' : ''">Laporan &amp; Analitik</span>
                </a>

                <a href="{{ route('admin.qa-report.index') }}"
                   title="Laporan QA & Testing"
                   class="flex items-center gap-3 py-2.5 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('admin.qa-report.*') ? 'bg-[#1a146b] text-white shadow-md' : 'text-[#474651] hover:bg-[#dce9ff] hover:text-[#0b1c30]' }}"
                   :class="sidebarCollapsed ? 'lg:justify-center lg:px-0 px-3.5' : 'px-3.5'">
                    <x-lucide-shield-check class="w-5 h-5 shrink-0" />
                    <span class="truncate" :class="sidebarCollapsed ? 'lg:hidden' : ''">Laporan QA &amp; Testing</span>
                </a>
            </nav>
        </div>

        {{-- Venue Owner Profile Card & Logout --}}
        <div class="rounded-2xl bg-white shadow-sm border border-[#e5eeff] flex items-center justify-between transition-all"
             :class="sidebarCollapsed ? 'lg:p-2 lg:justify-center p-3.5' : 'p-3.5'">
            <div class="flex items-center gap-2.5 min-w-0" :class="sidebarCollapsed ? 'lg:hidden' : ''">
                <div class="w-8 h-8 rounded-full bg-[#1a146b] flex items-center justify-center text-white text-xs font-bold shadow-xs shrink-0">
                    {{ strtoupper(substr(Auth::user()?->nama ?? 'A', 0, 1)) }}
                </div>
                <div class="flex flex-col min-w-0">
                    <span class="text-xs font-bold text-[#0b1c30] leading-tight truncate max-w-[130px]">{{ Auth::user()?->nama ?? 'Administrator' }}</span>
                    <span class="text-[10px] text-[#474651]">{{ Auth::user()?->role === 'admin' ? 'Owner Admin' : ucfirst(Auth::user()?->role ?? 'Admin') }}</span>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="text-[#474651] hover:text-[#ba1a1a] transition-colors p-1.5 rounded-lg hover:bg-red-50 cursor-pointer" title="Keluar (Log Out)" aria-label="Keluar (Log Out)">
                    <x-lucide-log-out class="w-5 h-5 shrink-0" />
                </button>
            </form>
        </div>
    </aside>

    {{-- Main Workspace --}}
    <div class="flex-1 min-w-0 flex flex-col min-h-screen transition-all duration-200 ease-out print:!pl-0"
         :class="sidebarCollapsed ? 'lg:pl-20' : 'lg:pl-72'">

        {{-- Topbar Header --}}
        <header class="print:hidden fixed top-0 left-0 right-0 h-16 bg-[#f8f9ff]/92 backdrop-blur-md shadow-[0_1px_8px_rgba(0,0,0,0.04)] z-40 flex items-center justify-between px-4 sm:px-6 lg:px-8 border-b border-[#e5eeff] transition-all duration-200 ease-out"
                :class="sidebarCollapsed ? 'lg:left-20' : 'lg:left-72'">
            <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                {{-- Tombol Buka / Tutup Sidebar --}}
                <button type="button"
                        @click="toggleSidebar()"
                        class="w-9 h-9 rounded-xl border border-[#dce9ff] bg-white hover:bg-[#eff4ff] text-[#1a146b] flex items-center justify-center transition cursor-pointer shrink-0 shadow-2xs"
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
                    <span class="text-sm font-headline font-bold text-[#0b1c30] truncate">{{ config('app.venue_name', 'LapangIn Venue') }} Dashboard</span>
                    <span class="hidden sm:inline-block text-[11px] font-semibold uppercase px-2 py-0.5 rounded bg-[#e2dfff] text-[#100563] shrink-0">
                        Owner Admin
                    </span>
                </div>
                <div class="h-4 w-[1px] bg-[#c8c5d3] hidden md:block"></div>
                <div class="hidden md:flex items-center gap-2 text-xs text-[#474651]"
                     x-data="{
                         clockText: '{{ now()->timezone('Asia/Jakarta')->translatedFormat('l, d F Y • H:i') }} WIB',
                         timerId: null,
                         updateClock() {
                             const d = new Date();
                             const opt = { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit', timeZone: 'Asia/Jakarta' };
                             this.clockText = new Intl.DateTimeFormat('id-ID', opt).format(d).replace('pukul ', '') + ' WIB';
                         },
                         init() {
                             this.timerId = setInterval(() => this.updateClock(), 15000);
                         },
                         destroy() {
                             if (this.timerId) clearInterval(this.timerId);
                         }
                     }">
                    <x-lucide-clock class="w-4 h-4 shrink-0" />
                    <span x-text="clockText">{{ now()->timezone('Asia/Jakarta')->translatedFormat('l, d F Y • H:i') }} WIB</span>
                </div>
            </div>

            <div class="flex items-center gap-2.5 sm:gap-3.5 shrink-0">
                @php
                    $adminNotifPendingReschedule = $adminNotifPendingReschedule ?? 0;
                    $adminNotifTodayCount = $adminNotifTodayCount ?? 0;
                    $adminNotifRecentBookings = is_array($adminNotifRecentBookings ?? null) ? $adminNotifRecentBookings : [];
                    $adminNotifTotalBadge = $adminNotifTotalBadge ?? 0;
                    $adminNotifLatestId = $adminNotifRecentBookings[0]['id'] ?? 'none';
                @endphp

                <div class="flex items-center gap-1 text-[#474651]">
                    {{-- Live Notification Bell Dropdown --}}
                    <div class="relative"
                         x-data="{
                             notifOpen: false,
                             badgeCount: {{ $adminNotifTotalBadge }},
                             seenKey: 'lapangin_admin_notif_seen_{{ $adminNotifLatestId }}_{{ $adminNotifPendingReschedule }}',
                             hasUnread: false,
                             init() {
                                 this.hasUnread = this.badgeCount > 0 && localStorage.getItem(this.seenKey) !== '1';
                             },
                             toggleNotif() {
                                 this.notifOpen = !this.notifOpen;
                                 if (this.notifOpen) {
                                     this.hasUnread = false;
                                     localStorage.setItem(this.seenKey, '1');
                                 }
                             }
                         }"
                         @click.outside="notifOpen = false"
                         @keydown.escape.window="notifOpen = false">
                        <button type="button"
                                @click="toggleNotif()"
                                :aria-expanded="notifOpen"
                                class="relative w-9 h-9 rounded-xl flex items-center justify-center hover:bg-[#dce9ff] transition-colors cursor-pointer"
                                :class="notifOpen ? 'bg-[#dce9ff] text-[#1a146b]' : ''"
                                title="Notifikasi Venue"
                                aria-label="Notifikasi Venue">
                            <x-lucide-bell class="w-5 h-5 shrink-0" />
                            <span x-show="hasUnread"
                                  x-cloak
                                  class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-rose-600 text-white text-[10px] font-extrabold flex items-center justify-center ring-2 ring-[#f8f9ff]"
                                  x-text="badgeCount > 9 ? '9+' : badgeCount"></span>
                        </button>

                        <div x-show="notifOpen"
                             x-cloak
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                             x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
                             class="absolute right-0 mt-2 w-[calc(100vw-2rem)] max-w-sm sm:w-96 rounded-2xl bg-white shadow-xl border border-gray-100 overflow-hidden z-50">
                            <div class="px-4 py-3 border-b border-gray-100 flex items-center justify-between">
                                <div>
                                    <p class="text-xs font-extrabold text-[#0b1c30]">Notifikasi Venue</p>
                                    <p class="text-[11px] text-gray-500">Aktivitas reservasi &amp; reschedule terbaru</p>
                                </div>
                                @if ($adminNotifTodayCount > 0)
                                    <span class="px-2 py-0.5 rounded-full bg-[#eaf7d8] text-[#416900] text-[10px] font-extrabold">
                                        {{ $adminNotifTodayCount }} hari ini
                                    </span>
                                @endif
                            </div>

                            @if ($adminNotifPendingReschedule > 0)
                                <a href="{{ route('admin.laporan.index') }}"
                                   class="flex items-start gap-3 px-4 py-3 bg-amber-50/90 hover:bg-amber-50 border-b border-amber-100 transition">
                                    <span class="w-8 h-8 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0 mt-0.5">
                                        <x-lucide-calendar-clock class="w-4 h-4" />
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-xs font-extrabold text-amber-900">
                                            {{ $adminNotifPendingReschedule }} Permohonan Reschedule Pending
                                        </p>
                                        <p class="text-[11px] text-amber-700 mt-0.5">
                                            Menunggu verifikasi dari kasir atau admin.
                                        </p>
                                    </div>
                                </a>
                            @endif

                            <div class="max-h-72 overflow-y-auto divide-y divide-gray-100 scrollbar-none">
                                @forelse ($adminNotifRecentBookings as $nb)
                                    <a href="{{ route('admin.laporan.index') }}"
                                       class="flex items-start justify-between gap-3 px-4 py-3 hover:bg-[#f8faff] transition">
                                        <div class="min-w-0">
                                            <p class="text-xs font-bold text-[#0b1c30] truncate">{{ $nb['customer'] ?? 'Pelanggan' }}</p>
                                            <p class="text-[11px] text-gray-600 truncate mt-0.5">{{ $nb['court'] ?? 'Lapangan' }}</p>
                                            <p class="text-[10px] text-gray-500 mt-0.5">
                                                {{ $nb['tanggal_label'] ?? '-' }} &middot; {{ $nb['jam_label'] ?? '-' }}
                                            </p>
                                        </div>
                                        <div class="text-right shrink-0">
                                            @if (($nb['status_type'] ?? '') === 'cancelled')
                                                <span class="inline-block px-2 py-0.5 rounded-md bg-rose-50 text-rose-700 text-[10px] font-bold">Batal</span>
                                            @elseif (($nb['status_type'] ?? '') === 'paid')
                                                <span class="inline-block px-2 py-0.5 rounded-md bg-[#eaf7d8] text-[#416900] text-[10px] font-bold">Lunas</span>
                                            @elseif (($nb['status_type'] ?? '') === 'dp')
                                                <span class="inline-block px-2 py-0.5 rounded-md bg-[#eff4ff] text-[#1a146b] text-[10px] font-bold">DP 50%</span>
                                            @else
                                                <span class="inline-block px-2 py-0.5 rounded-md bg-amber-50 text-amber-700 text-[10px] font-bold">Menunggu</span>
                                            @endif
                                            <p class="text-[10px] text-gray-600 mt-1">
                                                {{ $nb['time_ago'] ?? '' }}
                                            </p>
                                        </div>
                                    </a>
                                @empty
                                    <div class="px-4 py-8 text-center">
                                        <p class="text-xs font-bold text-gray-700">Belum ada aktivitas terbaru</p>
                                        <p class="text-[11px] text-gray-600 mt-0.5">Booking masuk akan tampil otomatis di sini.</p>
                                    </div>
                                @endforelse
                            </div>

                            <div class="px-4 py-2.5 bg-[#f8faff] border-t border-gray-100 text-center">
                                <a href="{{ route('admin.laporan.index') }}"
                                   class="inline-flex items-center gap-1 text-xs font-extrabold text-[#1a146b] hover:underline">
                                    <span>Lihat Semua di Laporan &amp; Analitik</span>
                                    <x-lucide-arrow-right class="w-3.5 h-3.5" />
                                </a>
                            </div>
                        </div>
                    </div>

                    <a href="{{ route('katalog.index') }}" target="_blank" rel="noopener noreferrer" class="w-9 h-9 rounded-xl flex items-center justify-center hover:bg-[#dce9ff] transition-colors" title="Buka Katalog Publik" aria-label="Buka Katalog Publik">
                        <x-lucide-external-link class="w-5 h-5 shrink-0" />
                    </a>
                </div>

                {{-- Dropdown Akun Admin (Kanan Atas — Bisa Diklik) --}}
                <div class="relative" x-data="{ accountOpen: false }" @click.outside="accountOpen = false" @keydown.escape.window="accountOpen = false">
                    <button type="button"
                            @click="accountOpen = !accountOpen"
                            :aria-expanded="accountOpen"
                            class="inline-flex items-center gap-2 pl-1 pr-2 py-1 rounded-full border border-[#dce9ff] bg-white hover:bg-[#eff4ff] transition cursor-pointer shadow-2xs"
                            aria-label="Menu Akun Admin">
                        <span class="w-8 h-8 rounded-full bg-[#1a146b] flex items-center justify-center text-white text-xs font-bold shadow-xs">
                            {{ strtoupper(substr(Auth::user()?->nama ?? 'A', 0, 1)) }}
                        </span>
                        <span class="hidden xl:inline text-xs font-bold text-[#0b1c30] max-w-[110px] truncate">
                            {{ Auth::user()?->nama ?? 'Admin' }}
                        </span>
                        <span class="text-gray-400 transition-transform duration-150" :class="accountOpen ? 'rotate-180 text-[#1a146b]' : ''">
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
                            <p class="text-[10px] font-extrabold uppercase tracking-wider text-[#416900]">Owner Admin</p>
                            <p class="text-xs font-extrabold text-[#0b1c30] truncate mt-0.5">{{ Auth::user()?->nama ?? 'Administrator' }}</p>
                            <p class="text-[11px] text-gray-500 truncate">{{ Auth::user()?->email ?? '' }}</p>
                        </div>

                        <div class="py-1">
                            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 px-4 py-2 font-semibold text-gray-700 hover:bg-[#f4f7ff] hover:text-[#1a146b] transition">
                                <x-lucide-layout-dashboard class="w-4 h-4 text-[#1a146b] shrink-0" />
                                <span>Dashboard Overview</span>
                            </a>
                            <a href="{{ route('admin.pegawai.index') }}" class="flex items-center gap-2.5 px-4 py-2 font-semibold text-gray-700 hover:bg-[#f4f7ff] hover:text-[#1a146b] transition">
                                <x-lucide-badge-check class="w-4 h-4 text-[#1a146b] shrink-0" />
                                <span>Kelola Pegawai / Kasir</span>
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
                                    <span>Keluar (Log Out)</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        {{-- Main Workspace --}}
        <main class="w-full pt-16 flex-1 bg-[#f8f9ff] print:pt-0 print:bg-white">
            @yield('content')
        </main>

    </div>

    {{-- Reusable Custom Confirmation Modal (Pengganti window.confirm native) --}}
    <div x-data="{
            open: false,
            message: '',
            pendingForm: null,
            confirmAction() {
                const form = this.pendingForm;
                this.open = false;
                this.pendingForm = null;
                if (form) {
                    form.dataset.confirmed = 'true';
                    form.submit();
                }
            },
            cancelAction() {
                this.open = false;
                this.pendingForm = null;
            }
        }"
         x-init="
            document.addEventListener('submit', (e) => {
                const form = e.target;
                if (!(form instanceof HTMLFormElement)) return;
                const msg = form.getAttribute('data-confirm');
                if (!msg || form.dataset.confirmed === 'true') return;
                e.preventDefault();
                message = msg;
                pendingForm = form;
                open = true;
            }, true);
         "
         x-show="open"
         x-cloak
         role="dialog"
         aria-modal="true"
         aria-labelledby="admin-confirm-title"
         @keydown.escape.window="if (open) cancelAction()"
         class="print:hidden fixed inset-0 z-[70] flex items-center justify-center p-4 bg-slate-950/50 backdrop-blur-[2px]">
        <div @click.away="cancelAction()"
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-100"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95"
             class="w-full max-w-md rounded-2xl bg-white border border-[#e5eeff] shadow-2xl p-6">
            <div class="flex items-start gap-3.5">
                <span class="w-10 h-10 rounded-xl bg-amber-50 text-amber-700 flex items-center justify-center shrink-0">
                    <x-lucide-alert-triangle class="w-5 h-5 shrink-0" />
                </span>
                <div class="min-w-0">
                    <h3 id="admin-confirm-title" class="text-base font-headline font-extrabold text-[#0b1c30]">
                        Konfirmasi Tindakan
                    </h3>
                    <p class="text-sm text-[#474651] mt-1 leading-relaxed" x-text="message"></p>
                </div>
            </div>

            <div class="mt-6 flex items-center justify-end gap-2.5">
                <button type="button"
                        @click="cancelAction()"
                        class="px-4 py-2 rounded-xl bg-[#eff4ff] hover:bg-[#dce9ff] text-[#0b1c30] border border-[#dce9ff] text-xs font-bold transition cursor-pointer">
                    Batal
                </button>
                <button type="button"
                        @click="confirmAction()"
                        class="px-4 py-2 rounded-xl bg-[#1a146b] hover:bg-[#312e81] text-white text-xs font-bold shadow-xs transition cursor-pointer">
                    Ya, Lanjutkan
                </button>
            </div>
        </div>
    </div>

</body>
</html>
