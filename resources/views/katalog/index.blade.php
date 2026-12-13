@extends('layouts.app')

@section('title', 'Katalog Lapangan')

@php
    $firstKatalogItem = $katalog->first();
    $katalogLcpImage = $firstKatalogItem['foto_card_url'] ?? $firstKatalogItem['foto_url'] ?? null;
    $katalogMeta = collect($katalog)->map(fn ($item) => [
        'kategori' => (string) ($item['kategori'] ?? ''),
        'keyword' => strtolower(($item['lapangan_nama'] ?? '') . ' ' . ($item['kategori'] ?? '') . ' ' . ($item['deskripsi'] ?? '')),
    ])->values();
@endphp

@push('head')
    @if($katalogLcpImage)
        <link rel="preload" as="image" href="{{ $katalogLcpImage }}" fetchpriority="high" />
    @endif
@endpush

@section('content')
<div
    x-data="{
        sport: {{ Js::from(request('kategori', 'Semua')) }},
        date: '{{ $tanggal ?? request('tanggal', now('Asia/Jakarta')->toDateString()) }}',
        searchQuery: {{ Js::from((string) request('q', '')) }},
        dp: false,
        parking: false,
        indoor: false,
        perPage: 6,
        currentPage: Math.max(1, parseInt(new URLSearchParams(window.location.search).get('page') || '1', 10) || 1),
        isSyncingFromHistory: false,
        katalogItems: {{ Js::from($katalogMeta) }},
        updateUrl(push = false) {
            if (this.isSyncingFromHistory) return;
            const url = new URL(window.location.href);
            if (this.sport && this.sport !== 'Semua') {
                url.searchParams.set('kategori', this.sport);
            } else {
                url.searchParams.delete('kategori');
            }
            if (this.searchQuery.trim()) {
                url.searchParams.set('q', this.searchQuery.trim());
            } else {
                url.searchParams.delete('q');
            }
            if (this.currentPage > 1) {
                url.searchParams.set('page', String(this.currentPage));
            } else {
                url.searchParams.delete('page');
            }
            const nextUrl = url.toString();
            if (nextUrl === window.location.href) return;
            if (push) {
                window.history.pushState({ sport: this.sport, q: this.searchQuery, page: this.currentPage }, '', nextUrl);
            } else {
                window.history.replaceState({ sport: this.sport, q: this.searchQuery, page: this.currentPage }, '', nextUrl);
            }
        },
        init() {
            this.$watch('sport', () => {
                if (this.isSyncingFromHistory) return;
                this.currentPage = 1;
                this.updateUrl(true);
            });
            this.$watch('searchQuery', () => {
                if (this.isSyncingFromHistory) return;
                this.currentPage = 1;
                this.updateUrl(false);
            });
            window.addEventListener('popstate', () => {
                this.isSyncingFromHistory = true;
                const params = new URLSearchParams(window.location.search);
                this.sport = params.get('kategori') || 'Semua';
                this.searchQuery = params.get('q') || '';
                this.currentPage = Math.max(1, parseInt(params.get('page') || '1', 10) || 1);
                this.$nextTick(() => {
                    this.isSyncingFromHistory = false;
                });
            });
        },
        matchesKategori(itemKat) {
            if (!this.sport || this.sport === 'Semua') return true;
            const a = String(itemKat || '').toLowerCase();
            const b = String(this.sport || '').toLowerCase();
            return a === b || a.includes(b);
        },
        matchesItem(itemKat, keyword) {
            if (!this.matchesKategori(itemKat)) return false;
            const q = this.searchQuery.toLowerCase().trim();
            if (!q) return true;
            return String(keyword || '').includes(q);
        },
        filteredIndices() {
            const indices = [];
            this.katalogItems.forEach((item, idx) => {
                if (this.matchesItem(item.kategori, item.keyword)) {
                    indices.push(idx);
                }
            });
            return indices;
        },
        filteredCount() {
            return this.filteredIndices().length;
        },
        totalPages() {
            return Math.max(1, Math.ceil(this.filteredCount() / this.perPage));
        },
        isItemVisible(idx) {
            const indices = this.filteredIndices();
            const pos = indices.indexOf(idx);
            if (pos === -1) return false;
            const start = (this.currentPage - 1) * this.perPage;
            return pos >= start && pos < start + this.perPage;
        },
        pageRangeStart() {
            const total = this.filteredCount();
            if (total === 0) return 0;
            return ((this.currentPage - 1) * this.perPage) + 1;
        },
        pageRangeEnd() {
            return Math.min(this.filteredCount(), this.currentPage * this.perPage);
        },
        goToPage(page) {
            const clamped = Math.max(1, Math.min(this.totalPages(), page));
            this.currentPage = clamped;
            this.updateUrl(true);
            const target = document.getElementById('venue-grid-section');
            if (target) {
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }
    }"
    class="min-h-screen bg-[#f8f9ff] text-[#0b1c30]"
>
    {{-- Hero --}}
  <section class="px-4 sm:px-6 lg:px-8 pt-8 pb-8">
        <div class="max-w-7xl mx-auto">

            <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight text-[#1a146b] max-w-3xl">
                Temukan Arena
                <span class="text-[#416900]">
                    Olahraga Favoritmu
                </span>
            </h1>

            <p class="mt-4 max-w-2xl text-sm sm:text-base leading-7 text-gray-600">
                Booking instan terintegrasi, jadwal live terupdate otomatis 24 jam
                dengan konfirmasi langsung tanpa antre.
            </p>

        </div>
    </section>

    {{-- Kategori Bar: Sticky (Ikut turun saat scroll down) + Horizontal Scroll Gopay Style (Tanpa Numpuk) --}}
    <section class="sticky top-20 z-30 bg-[#f8f9ff]/95 backdrop-blur-md border-b border-gray-200/80 shadow-xs">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-2.5">
            <div class="flex items-center gap-2 overflow-x-auto scrollbar-none -mx-4 px-4 sm:mx-0 sm:px-0">

                @php
                    $currentKategori = request('kategori', 'Semua');
                @endphp

                <button
                    type="button"
                    data-testid="filter-kategori-semua"
                    @click="sport = 'Semua'"
                    :class="{
                        'border-[#416900] bg-[#eaf7d8] text-[#284200] font-black ring-1 ring-[#acf847] shadow-xs': sport === 'Semua',
                        'border-gray-200 bg-white text-gray-700 font-bold hover:bg-gray-50 hover:border-gray-300': sport !== 'Semua'
                    }"
                    class="shrink-0 px-5 py-2 rounded-full text-xs sm:text-sm border transition-all inline-flex items-center justify-center cursor-pointer whitespace-nowrap {{ $currentKategori === 'Semua' ? 'border-[#416900] bg-[#eaf7d8] text-[#284200] font-black ring-1 ring-[#acf847] shadow-xs' : 'border-gray-200 bg-white text-gray-700 font-bold hover:bg-gray-50 hover:border-gray-300' }}"
                >
                    Semua
                </button>

                @foreach (($kategoriList ?? collect($katalog)->pluck('kategori')->filter()->unique()) as $kat)
                    @if(filled($kat))
                        @php
                            $isKatSel = $currentKategori === $kat || ($currentKategori !== 'Semua' && stripos((string) $kat, (string) $currentKategori) !== false);
                        @endphp
                        <button
                            type="button"
                            @click="sport = '{{ $kat }}'"
                            :class="{
                                'border-[#416900] bg-[#eaf7d8] text-[#284200] font-black ring-1 ring-[#acf847] shadow-xs': sport === '{{ $kat }}' || (sport !== 'Semua' && '{{ $kat }}'.toLowerCase().includes(sport.toLowerCase())),
                                'border-gray-200 bg-white text-gray-700 font-bold hover:bg-gray-50 hover:border-gray-300': !(sport === '{{ $kat }}' || (sport !== 'Semua' && '{{ $kat }}'.toLowerCase().includes(sport.toLowerCase())))
                            }"
                            class="shrink-0 px-5 py-2 rounded-full text-xs sm:text-sm border transition-all inline-flex items-center justify-center cursor-pointer whitespace-nowrap {{ $isKatSel ? 'border-[#416900] bg-[#eaf7d8] text-[#284200] font-black ring-1 ring-[#acf847] shadow-xs' : 'border-gray-200 bg-white text-gray-700 font-bold hover:bg-gray-50 hover:border-gray-300' }}"
                        >
                            {{ $kat }}
                        </button>
                    @endif
                @endforeach

            </div>
        </div>
    </section>

    {{-- Venue Grid --}}
    <section id="venue-grid-section" class="px-4 sm:px-6 lg:px-8 py-10 scroll-mt-24">
        <div class="max-w-7xl mx-auto">

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
                <div>
                    <h2 class="text-xl sm:text-2xl font-extrabold text-[#1a146b]">
                        Venue Pilihan
                    </h2>

                    <p class="text-sm text-gray-600 mt-1">
                        Temukan lapangan terbaik di sekitarmu.
                    </p>
                </div>

                {{-- Search Bar Lapangan --}}
                <div class="relative w-full sm:w-72 lg:w-80">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-gray-400 pointer-events-none">
                        <x-lucide-search class="w-5 h-5 shrink-0" />
                    </span>
                    <input
                        id="katalog-search"
                        name="q"
                        type="text"
                        x-model="searchQuery"
                        data-testid="katalog-search-input"
                        aria-label="Cari nama lapangan atau venue"
                        placeholder="Cari nama lapangan / venue..."
                        class="w-full rounded-xl border border-gray-200 bg-white py-2.5 pl-10 pr-10 text-xs sm:text-sm font-semibold text-gray-800 placeholder-gray-400 shadow-2xs transition focus:border-[#1a146b] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#1a146b]"
                    >
                    <button
                        type="button"
                        x-show="searchQuery.trim().length > 0"
                        x-cloak
                        @click="searchQuery = ''"
                        class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 hover:text-gray-600 transition cursor-pointer"
                        title="Hapus pencarian"
                    >
                        <x-lucide-x class="w-4 h-4 shrink-0" />
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-3.5 sm:gap-6">

                @forelse ($katalog as $item)
                    @php
                        $searchKeyword = strtolower($item['lapangan_nama'] . ' ' . $item['kategori'] . ' ' . ($item['deskripsi'] ?? ''));
                    @endphp
                    <article
                        x-show="isItemVisible({{ $loop->index }})"
                        x-transition
                        @if($loop->index >= 2)
                            style="content-visibility: auto; contain-intrinsic-size: 1px 160px;"
                        @endif
                        onclick="window.location.href = '{{ route('katalog.show', $item['lapangan_id']) }}'"
                        class="cursor-pointer bg-white rounded-2xl border border-gray-100 shadow-sm hover:shadow-lg transition-all duration-200 overflow-hidden group flex flex-col"
                    >
                        <div class="grid grid-cols-[116px_1fr] sm:grid-cols-[180px_1fr] md:grid-cols-[240px_1fr] flex-1">

                            {{-- Image Lapangan Asli dari PostgreSQL / Upload --}}
                            <div class="relative h-full min-h-[144px] sm:min-h-[200px] md:min-h-[220px] bg-gray-900 overflow-hidden shrink-0">
                                <img
                                    src="{{ $item['foto_card_url'] ?? $item['foto_url'] ?? ('https://ui-avatars.com/api/?name='.urlencode($item['lapangan_nama']).'&background=1a146b&color=acf847&size=512') }}"
                                    alt="{{ $item['lapangan_nama'] }}"
                                    width="240"
                                    height="220"
                                    @if($loop->first)
                                        fetchpriority="high"
                                        decoding="sync"
                                    @else
                                        loading="lazy"
                                        decoding="async"
                                    @endif
                                   class="w-full h-full object-cover object-center transition duration-300 group-hover:scale-105"
                                    onerror="this.onerror=null; this.src='https://ui-avatars.com/api/?name={{ urlencode($item['lapangan_nama']) }}&background=1a146b&color=acf847&size=512';"
                                >
                                <div class="absolute inset-0 bg-gradient-to-t from-black/30 via-transparent to-transparent md:hidden"></div>
                            </div>

                            {{-- Content Lapangan & Tarif --}}
                            <div class="p-3 sm:p-5 md:p-6 flex flex-col justify-between min-w-0">
                                <div>
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <p class="text-[10px] sm:text-xs font-extrabold uppercase tracking-wider text-[#416900]">
                                                {{ $item['kategori'] }}
                                            </p>
                                            <h3 class="mt-0.5 sm:mt-1 text-sm sm:text-base md:text-lg font-extrabold text-[#1a146b] group-hover:text-indigo-800 transition leading-snug line-clamp-2">
                                                {{ $item['lapangan_nama'] }}
                                            </h3>
                                        </div>
                                    </div>

                                    @if (!empty($item['deskripsi']))
                                        <p class="hidden sm:line-clamp-2 mt-2 text-xs text-gray-600 leading-relaxed">
                                            {{ $item['deskripsi'] }}
                                        </p>
                                    @endif

                                    <div class="mt-1.5 sm:mt-3 flex items-center gap-1.5 text-[11px] sm:text-xs text-gray-600">
                                        <x-lucide-clock class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-[#1a146b] shrink-0" />
                                        <span class="truncate">{{ $item['jam_operasional']['jam_buka'] }} – {{ $item['jam_operasional']['jam_tutup'] }} WIB</span>
                                    </div>
                                </div>

                                <div class="mt-2.5 sm:mt-5 pt-2.5 sm:pt-4 border-t border-gray-100">
                                    @php
                                        $dayBasisLabel = !empty($item['has_harga_khusus'])
                                            ? 'Tarif Khusus · ' . ($selectedDateLabel ?? 'Hari Ini')
                                            : (!empty($isWeekendSelected)
                                                ? 'Tarif Weekend · ' . ($selectedDateLabel ?? 'Hari Ini')
                                                : 'Tarif Weekday · ' . ($selectedDateLabel ?? 'Hari Ini'));
                                        $wkdRate = (float) ($item['harga_weekday'] ?? 0);
                                        $wkeRate = (float) ($item['harga_weekend'] ?? 0);
                                        $showCompareRate = $wkdRate > 0 && $wkeRate > 0 && $wkdRate !== $wkeRate;
                                    @endphp
                                    <div class="flex flex-wrap items-end justify-between gap-2">
                                        <div>
                                            <div class="flex items-center gap-1.5 flex-wrap">
                                                <p class="text-[9px] sm:text-[10px] font-bold uppercase tracking-wider text-gray-600">{{ $dayBasisLabel }}</p>
                                                @if(!empty($item['has_harga_khusus']))
                                                    <span class="px-1.5 py-0.5 rounded text-[8px] sm:text-[9px] font-extrabold bg-amber-100 text-amber-800">
                                                        TARIF KHUSUS
                                                    </span>
                                                @endif
                                            </div>
                                            <div class="flex items-baseline gap-1">
                                                <span class="text-xs font-semibold text-gray-500">Mulai</span>
                                                <span class="text-sm sm:text-lg font-extrabold text-[#0b1c30]">
                                                    Rp {{ number_format($item['harga_termurah'] ?? ($item['harga_weekday'] ?? 100000), 0, ',', '.') }}
                                                </span>
                                                <span class="text-[10px] sm:text-xs text-gray-600 font-medium">/jam</span>
                                            </div>
                                            @if ($showCompareRate)
                                                <p class="text-[10px] text-gray-500 mt-0.5">
                                                    @if (!empty($isWeekendSelected))
                                                        Weekday mulai Rp {{ number_format($wkdRate, 0, ',', '.') }}/jam
                                                    @else
                                                        Weekend mulai Rp {{ number_format($wkeRate, 0, ',', '.') }}/jam
                                                    @endif
                                                </p>
                                            @endif
                                        </div>

                                        @php
                                            $availableSlotCount = collect($item['slots'])->where('is_tersedia', true)->count();
                                        @endphp
                                        <div class="text-right">
                                            <span class="inline-flex items-center gap-1.5 text-[11px] sm:text-xs font-bold {{ $availableSlotCount > 0 ? 'text-[#416900]' : 'text-rose-700' }}">
                                                <span class="w-1.5 h-1.5 rounded-full {{ $availableSlotCount > 0 ? 'bg-[#416900]' : 'bg-rose-500' }}"></span>
                                                {{ $availableSlotCount > 0 ? $availableSlotCount . ' slot tersedia' : 'Slot penuh' }}
                                            </span>
                                        </div>
                                    </div>

                                    <a
                                        href="{{ route('katalog.show', ['id' => $item['lapangan_id'], 'tanggal' => $tanggal]) }}"
                                        class="mt-2.5 sm:mt-4 flex items-center justify-center w-full px-3 sm:px-4 py-2 sm:py-3 rounded-xl bg-[#1a146b] hover:bg-[#312e81] text-white text-[11px] sm:text-xs font-bold shadow-sm transition"
                                    >
                                        <span class="sm:hidden">Detail &amp; Jadwal →</span>
                                        <span class="hidden sm:inline">Lihat Detail &amp; Jadwal Lengkap →</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="col-span-full py-16 text-center bg-white rounded-2xl border border-gray-100 p-8">
                        <svg class="w-10 h-10 mx-auto mb-3 text-[#1a146b]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21"/></svg>
                        <h3 class="text-lg font-bold text-gray-800">Venue tidak ditemukan</h3>
                        <p class="mt-1 text-sm text-gray-600">Belum ada data lapangan yang terdaftar untuk kategori ini.</p>
                    </div>
                @endforelse

                {{-- Empty state saat hasil filter kategori atau pencarian nama lapangan tidak ditemukan --}}
                @if (count($katalog) > 0)
                    <div
                        x-show="filteredCount() === 0"
                        class="col-span-full py-12 text-center bg-white rounded-2xl border border-gray-100 p-8"
                        style="display: none;"
                    >
                        <x-lucide-search-x class="w-10 h-10 mx-auto mb-3 text-gray-500 shrink-0" />
                        <h3 class="text-base font-bold text-gray-800">Tidak ada lapangan yang cocok</h3>
                        <p class="mt-1 text-xs sm:text-sm text-gray-600" x-show="searchQuery.trim().length > 0">
                            Tidak ditemukan venue dengan kata kunci "<span class="font-bold text-[#0b1c30]" x-text="searchQuery"></span>".
                        </p>
                        <p class="mt-1 text-xs sm:text-sm text-gray-600" x-show="searchQuery.trim().length === 0">
                            Belum ada venue tersedia untuk kategori "<span class="font-bold text-[#0b1c30]" x-text="sport"></span>".
                        </p>
                        <button
                            type="button"
                            @click="searchQuery = ''; sport = 'Semua'"
                            class="mt-4 inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#1a146b] text-white text-xs font-bold hover:bg-indigo-900 transition cursor-pointer shadow-xs"
                        >
                            Reset Filter &amp; Pencarian
                        </button>
                    </div>
                @endif

            </div>

            {{-- Pagination Katalog (Per 6 Lapangan, Instan Tanpa Reload) --}}
            <div x-show="totalPages() > 1" x-cloak
                 class="mt-8 flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white rounded-2xl border border-gray-100 shadow-2xs px-4 py-3.5 sm:px-5">
                <p class="text-xs text-gray-600 text-center sm:text-left">
                    Menampilkan&#32;<span class="font-bold text-[#0b1c30]" x-text="pageRangeStart() + '–' + pageRangeEnd()"></span>&#32;dari&#32;<span class="font-bold text-[#0b1c30]" x-text="filteredCount()"></span>&#32;venue lapangan
                </p>

                <div class="flex items-center justify-center gap-1.5">
                    <button
                        type="button"
                        @click="goToPage(currentPage - 1)"
                        :disabled="currentPage <= 1"
                        :class="currentPage <= 1 ? 'opacity-40 cursor-not-allowed' : 'hover:bg-[#eff4ff] hover:text-[#1a146b] cursor-pointer'"
                        class="px-3 py-1.5 rounded-xl border border-gray-200 bg-white text-xs font-bold text-gray-700 transition inline-flex items-center gap-1"
                    >
                        <x-lucide-chevron-left class="w-4 h-4 shrink-0" />
                        <span>Sebelumnya</span>
                    </button>

                    <template x-for="page in totalPages()" :key="'kpage-' + page">
                        <button
                            type="button"
                            @click="goToPage(page)"
                            :class="currentPage === page ? 'bg-[#1a146b] text-white border-[#1a146b] shadow-xs' : 'bg-white text-gray-700 border-gray-200 hover:bg-[#eff4ff] hover:text-[#1a146b]'"
                            class="w-8 h-8 rounded-xl border text-xs font-bold transition cursor-pointer"
                            x-text="page"
                        ></button>
                    </template>

                    <button
                        type="button"
                        @click="goToPage(currentPage + 1)"
                        :disabled="currentPage >= totalPages()"
                        :class="currentPage >= totalPages() ? 'opacity-40 cursor-not-allowed' : 'hover:bg-[#eff4ff] hover:text-[#1a146b] cursor-pointer'"
                        class="px-3 py-1.5 rounded-xl border border-gray-200 bg-white text-xs font-bold text-gray-700 transition inline-flex items-center gap-1"
                    >
                        <span>Berikutnya</span>
                        <x-lucide-chevron-right class="w-4 h-4 shrink-0" />
                    </button>
                </div>
            </div>

        </div>
    </section>

    {{-- Benefits --}}
    <section class="px-4 sm:px-6 lg:px-8 pb-12">
        <div class="max-w-7xl mx-auto">

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">

                <div class="bg-white border border-gray-100 rounded-2xl p-5">
                    <h3 class="font-extrabold text-[#1a146b]">
                        Garansi Slot Resmi
                    </h3>

                    <p class="mt-2 text-sm leading-6 text-gray-600">
                        Jadwal yang tampil diperbarui secara berkala agar
                        informasi slot tetap akurat.
                    </p>
                </div>

                <div class="bg-white border border-gray-100 rounded-2xl p-5">
                    <h3 class="font-extrabold text-[#1a146b]">
                        DP 50% Ringan
                    </h3>

                    <p class="mt-2 text-sm leading-6 text-gray-600">
                        Pilihan pembayaran fleksibel untuk memudahkan proses
                        booking lapangan.
                    </p>
                </div>

                <div class="bg-white border border-gray-100 rounded-2xl p-5">
                    <h3 class="font-extrabold text-[#1a146b]">
                        Bebas Reschedule
                    </h3>

                    <p class="mt-2 text-sm leading-6 text-gray-600">
                        Pengguna dapat melakukan perubahan jadwal sesuai
                        kebijakan venue.
                    </p>
                </div>

            </div>

        </div>
    </section>
</div>
@endsection
