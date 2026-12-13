@extends('layouts.kasir')

@section('title', 'Validasi Check-in & Pelunasan Kasir - LapangIn')

@section('content')
@php
    $bookingCode = $activeBooking?->kode_qr ?? $activeBooking?->token_manual ?? ($activeBooking ? substr($activeBooking->id, 0, 8) : '-');
    $customerName = $activeBooking?->pelanggan?->nama ?? $activeBooking?->nama_tamu ?? '-';
    $customerPhone = $activeBooking?->pelanggan?->no_hp ?? $activeBooking?->no_wa_tamu ?? '-';
    $courtName = $activeBooking?->lapangan?->nama ?? '-';
    $jamMulai = $activeBooking ? substr($activeBooking->jam_mulai, 0, 5) : '--:--';
    $jamSelesai = $activeBooking ? substr($activeBooking->jam_selesai, 0, 5) : '--:--';
    $initialDue = (int) $sisaTagihan;
    $totalBiayaPerlengkapan = (float) (
    $activeBooking?->detailSewaPerlengkapans?->sum('subtotal') ?? 0
    );
    $totalTarifLapangan = max(
    0,
    $totalHarga - $totalBiayaPerlengkapan
    );
    $preset2 = $initialDue > 0 ? (ceil($initialDue / 100000) * 100000) : 100000;
    if ($preset2 <= $initialDue) { $preset2 += 50000; }
    $preset3 = $preset2 + 50000;
@endphp

<div class="w-full px-4 sm:px-6 lg:px-8 py-6 sm:py-8 flex flex-col gap-6">
    <!-- Flash Notifications -->
    @if (session('success'))
        <div class="p-4 rounded-2xl bg-[#acf847]/30 border border-[#acf847] flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-3">
                <x-lucide-circle-check class="w-6 h-6 text-[#416900] shrink-0" />
                <span class="text-xs font-bold text-[#102000]">{{ session('success') }}</span>
            </div>
            <button type="button" @click="$el.parentElement.remove()" aria-label="Tutup notifikasi" class="text-[#416900] hover:text-[#102000]">
                <x-lucide-x class="w-4 h-4 shrink-0" />
            </button>
        </div>
    @endif

    @if (session('error'))
        <div class="p-4 rounded-2xl bg-[#ffdad6] border border-[#ba1a1a]/30 flex items-center justify-between gap-3 shadow-xs overflow-hidden">
            <div class="flex items-center gap-3 min-w-0 flex-1">
                <x-lucide-circle-alert class="w-6 h-6 text-[#ba1a1a] shrink-0" />
                <span class="text-xs font-bold text-[#ba1a1a] break-all">{{ session('error') }}</span>
            </div>
            <button type="button" @click="$el.parentElement.remove()" aria-label="Tutup notifikasi" class="text-[#ba1a1a] hover:text-[#410002] shrink-0">
                <x-lucide-x class="w-4 h-4 shrink-0" />
            </button>
        </div>
    @endif

    @if ($errors->any())
        <div class="p-4 rounded-2xl bg-[#ffdad6] border-2 border-[#ba1a1a]/50 flex items-start justify-between gap-3 shadow-xs">
            <div class="flex items-start gap-3">
                <x-lucide-circle-alert class="w-6 h-6 text-[#ba1a1a] shrink-0 mt-0.5" />
                <div class="space-y-1">
                    <p class="text-xs font-black uppercase tracking-wide text-[#ba1a1a]">Validasi Pembayaran Gagal</p>
                    <ul class="text-xs font-bold text-[#ba1a1a] list-disc list-inside space-y-0.5">
                        @foreach ($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
            <button type="button" @click="$el.parentElement.remove()" aria-label="Tutup notifikasi" class="text-[#ba1a1a] hover:text-[#410002]">
                <x-lucide-x class="w-4 h-4 shrink-0" />
            </button>
        </div>
    @endif

    <!-- Subheader Strip -->
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl lg:text-3xl font-headline font-extrabold text-[#0b1c30] tracking-tight">
                Validasi Check-in &amp; Pelunasan Kasir
            </h1>
            <p class="text-sm text-[#474651] mt-1 max-w-2xl">
                Verifikasi reservasi pemain melalui kode booking atau token manual untuk memvalidasi check-in dan memproses pelunasan onsite.
            </p>
        </div>

        <div class="grid grid-cols-1 sm:flex sm:items-center gap-2.5 sm:gap-3">
            <a href="{{ route('kasir.scan') }}" class="flex items-center justify-center gap-2 px-4 py-2.5 min-h-[44px] rounded-xl bg-white hover:bg-[#eff4ff] text-[#1a146b] text-xs font-bold transition-all border border-[#dce9ff] shadow-xs">
                <x-lucide-scan-line class="w-4 h-4 shrink-0" />
                <span>Buka Pemindai Kamera</span>
            </a>
            <a href="{{ route('kasir.transaksi') }}" class="flex items-center justify-center gap-2 px-4 py-2.5 min-h-[44px] rounded-xl bg-[#1a146b] hover:bg-[#312e81] text-white text-xs font-bold transition-all shadow-sm">
                <x-lucide-history class="w-4 h-4 shrink-0" />
                <span>Riwayat Sesi Ini</span>
            </a>
        </div>
    </div>

    <!-- Main Workspace Split Grid (5 cols / 7 cols) -->
    @php
        $mergedQueue = $antreanHariIni->concat($searchResults ?? collect())->unique('id')->values();
        $queueData = $mergedQueue->map(function ($antrean) use ($activeBooking) {
            $batal = in_array($antrean->status, ['dibatalkan', 'cancelled', 'rejected']);
            $nama = $antrean->pelanggan->nama ?? $antrean->nama_tamu ?? 'Penyewa Tamu';
            $phone = $antrean->pelanggan->no_hp ?? $antrean->no_wa_tamu ?? '-';
            $dp = (float) $antrean->transaksis->where('status', 'berhasil')->sum('jumlah');
            $sisa = max(0, (float) $antrean->harga_disepakati - $dp);
            $tgl = $antrean->tanggal instanceof \Carbon\Carbon ? $antrean->tanggal : \Carbon\Carbon::parse($antrean->tanggal);
            $lapanganNama = $antrean->lapangan->nama ?? $antrean->lapangan->kategori ?? 'Lapangan';
            $orderIds = $antrean->transaksis->pluck('order_id')->join(' ');
            $token = $antrean->token_manual ?: substr($antrean->kode_qr, -8);

            return [
                'id' => (string) $antrean->id,
                'nama' => $nama,
                'phone' => $phone,
                'lapangan' => $lapanganNama,
                'jam' => substr($antrean->jam_mulai, 0, 5) . ' - ' . substr($antrean->jam_selesai, 0, 5),
                'tanggal' => $tgl->format('d M'),
                'token' => $token,
                'kode_qr' => $antrean->kode_qr ?? '',
                'status' => $antrean->status,
                'is_cancelled' => $batal,
                'is_selected' => $activeBooking && $activeBooking->id === $antrean->id,
                'denda' => (float) $antrean->denda_pembatalan,
                'dp_paid' => $dp,
                'is_lunas' => in_array($antrean->status_pembayaran, ['lunas_online', 'lunas', 'lunas_kasir'], true) || ($sisa == 0 && $dp > 0),
                'is_belum_bayar' => $dp <= 0 && !in_array($antrean->status_pembayaran, ['lunas_online', 'lunas', 'lunas_kasir', 'dp_terverifikasi', 'dp_lunas'], true),
                'sisa' => $sisa,
                'search_text' => strtolower("{$antrean->id} {$nama} {$phone} {$token} {$antrean->kode_qr} {$lapanganNama} {$orderIds}"),
                'url' => route('kasir.index', ['code' => $antrean->kode_qr ?: ($antrean->token_manual ?: $antrean->id)]),
            ];
        })->values();
    @endphp

    <script>
    window.kasirSearch = function kasirSearch() {
        return {
            isAlpineReady: true,
            searchQuery: @js($activeBooking ? '' : ($code ?? '')),
            localItems: @js($queueData),
            serverResults: [],
            panelCache: {},
            prefetchInFlight: {},
            isSearchingServer: false,
            searchDebounceTimer: null,

            get trimmedQuery() {
                return (this.searchQuery || '').trim().toLowerCase();
            },

            get visibleItems() {
                const q = this.trimmedQuery;
                if (!q) {
                    return this.localItems;
                }

                // Realtime filter local items in 0ms
                const matched = this.localItems.filter(item => {
                    return item.search_text && item.search_text.includes(q);
                });

                // Append extra server items not in localItems
                const localIds = new Set(matched.map(i => i.id));
                const extra = this.serverResults.filter(i => !localIds.has(i.id));

                return [...matched, ...extra];
            },

            clearSearch() {
                this.searchQuery = '';
                this.serverResults = [];
                if (new URLSearchParams(window.location.search).has('code')) {
                    window.location.href = @js(route('kasir.index'));
                    return;
                }
                this.$nextTick(() => {
                    if (this.$refs.searchInput) {
                        this.$refs.searchInput.focus();
                    }
                });
            },

            onInput() {
                const q = this.trimmedQuery;
                clearTimeout(this.searchDebounceTimer);

                if (q.length < 2) {
                    this.serverResults = [];
                    this.isSearchingServer = false;
                    return;
                }

                // Debounced fetch for extra results from server (300ms)
                this.searchDebounceTimer = setTimeout(async () => {
                    this.isSearchingServer = true;
                    try {
                        const response = await fetch(`{{ route('kasir.search') }}?q=` + encodeURIComponent(this.searchQuery.trim()), {
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        });
                        if (response.ok) {
                            const data = await response.json();
                            this.serverResults = (data.results || []).map(r => ({
                                id: String(r.id),
                                nama: r.nama,
                                phone: r.no_hp,
                                lapangan: r.lapangan,
                                jam: r.jam,
                                tanggal: r.tanggal,
                                token: r.token,
                                kode_qr: r.kode_qr,
                                status: r.status,
                                is_cancelled: r.is_cancelled,
                                is_selected: false,
                                denda: r.denda || 0,
                                is_lunas: r.is_lunas,
                                sisa: r.sisa_tagihan,
                                search_text: r.search_text,
                                url: r.url
                            }));
                        }
                    } catch (err) {
                        console.error('Server search error:', err);
                    } finally {
                        this.isSearchingServer = false;
                    }
                }, 300);
            },

            selectFirst() {
                const items = this.visibleItems;
                if (items.length > 0) {
                    this.openBooking(items[0]);
                }
            },

            buildPanelUrl(item) {
                const url = new URL(item.url, window.location.origin);
                url.searchParams.set('id', item.id);
                url.searchParams.set('panel', '1');
                return url.toString();
            },

            prefetchBooking(item) {
                if (!item || !item.id || !item.url || this.panelCache[item.id] || this.prefetchInFlight[item.id]) return;
                this.prefetchInFlight[item.id] = fetch(this.buildPanelUrl(item), {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                })
                    .then(res => res.ok ? res.text() : null)
                    .then(html => {
                        if (html) this.panelCache[item.id] = html;
                    })
                    .catch(() => {})
                    .finally(() => {
                        delete this.prefetchInFlight[item.id];
                    });
            },

            async openBooking(item) {
                if (!item || !item.url) return;

                // Instant active highlight di antrean (0ms)
                this.localItems.forEach(i => { i.is_selected = (i.id === item.id); });
                this.serverResults.forEach(i => { i.is_selected = (i.id === item.id); });

                const currentPanel = document.getElementById('kasir-detail-panel');
                if (!currentPanel) {
                    window.location.href = item.url;
                    return;
                }

                try {
                    let html = this.panelCache[item.id];
                    if (!html) {
                        currentPanel.classList.add('opacity-60', 'pointer-events-none', 'transition-opacity');
                        if (this.prefetchInFlight[item.id]) {
                            await this.prefetchInFlight[item.id];
                            html = this.panelCache[item.id];
                        }
                        if (!html) {
                            const res = await fetch(this.buildPanelUrl(item), {
                                headers: { 'X-Requested-With': 'XMLHttpRequest' }
                            });
                            if (!res.ok) throw new Error('HTTP ' + res.status);
                            html = await res.text();
                            this.panelCache[item.id] = html;
                        }
                    }

                    const doc = new DOMParser().parseFromString(html, 'text/html');
                    const freshPanel = doc.getElementById('kasir-detail-panel');

                    if (!freshPanel) {
                        window.location.href = item.url;
                        return;
                    }

                    const livePanel = document.getElementById('kasir-detail-panel');
                    if (livePanel) {
                        livePanel.replaceWith(freshPanel);
                        if (window.Alpine && typeof window.Alpine.initTree === 'function') {
                            window.Alpine.initTree(freshPanel);
                        }
                    }
                    window.history.replaceState(null, '', item.url);
                } catch (err) {
                    window.location.href = item.url;
                }
            },

            formatRupiah(val) {
                return new Intl.NumberFormat('id-ID').format(val || 0);
            }
        };
    };

    if (window.Alpine) {
        Alpine.data('kasirSearch', window.kasirSearch);
    } else {
        document.addEventListener('alpine:init', () => {
            Alpine.data('kasirSearch', window.kasirSearch);
        });
    }
    </script>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-8 items-start">

        <!-- LEFT COLUMN: Input Kode & Antrean (5 cols) -->
        <div class="lg:col-span-5 flex flex-col gap-5 lg:gap-6" x-data="kasirSearch()">

            <!-- Card Pencarian Tiket / Pesanan (Satu-satunya Input Realtime) -->
            <div class="bg-white rounded-2xl p-4 sm:p-6 shadow-sm border border-[#e5eeff] flex flex-col gap-4">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-9 h-9 rounded-xl bg-[#eff4ff] flex items-center justify-center text-[#1a146b] shrink-0">
                            <x-lucide-search class="w-5 h-5 shrink-0" />
                        </div>
                        <div class="min-w-0">
                            <h2 class="text-sm font-bold text-[#0b1c30]">Cari Tiket / Pesanan</h2>
                            <p class="text-[11px] text-[#474651]">Menyaring langsung saat diketik (Nama, WhatsApp, Token, QR)</p>
                        </div>
                    </div>
                    <template x-if="searchQuery.trim().length > 0">
                        <button type="button" @click="clearSearch()" class="inline-flex items-center gap-1 text-[11px] font-bold text-[#ba1a1a] hover:underline shrink-0 cursor-pointer">
                            <x-lucide-x class="w-4 h-4 shrink-0" />
                            <span>Reset</span>
                        </button>
                    </template>
                    <template x-if="searchQuery.trim().length === 0">
                        <span class="hidden sm:inline-flex shrink-0 text-[10px] text-[#474651] bg-[#eff4ff] px-2.5 py-1 rounded-lg font-mono font-bold">F2 Shortcut</span>
                    </template>
                </div>

                <!-- Live Search Input (Realtime Filter, 0ms latency, Tanpa Reload Halaman) -->
                <div class="relative">
                    <x-lucide-search class="absolute left-3.5 top-1/2 -translate-y-1/2 text-[#474651] w-5 h-5 pointer-events-none shrink-0" />
                    <input
                    x-ref="searchInput"
                    type="text"
                    x-model="searchQuery"
                    @input="onInput()"
                    @keydown.enter.prevent="selectFirst()"
                    placeholder="Cari nama, nomor WhatsApp, token, atau kode QR..."
                    class="w-full pl-11 pr-10 py-3 rounded-xl bg-[#eff4ff] text-[#0b1c30] text-sm outline-none focus:bg-white focus:ring-2 focus:ring-[#acf847] border border-[#e5eeff] transition-all"
                >
                    
                    <button type="button"
                            x-show="searchQuery.trim().length > 0"
                            @click="clearSearch()"
                            class="absolute right-3.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-red-600 transition p-1 cursor-pointer"
                            title="Hapus pencarian">
                        <x-lucide-circle-x class="w-5 h-5 shrink-0" />
                    </button>
                </div>

                <div class="flex items-center justify-between text-[11px] text-[#474651] px-0.5">
                    <div class="flex items-center gap-1.5">
                        <template x-if="!searchQuery.trim()">
                            <span>Ketik nama atau kode tiket untuk menyaring realtime (0ms).</span>
                        </template>
                        <template x-if="searchQuery.trim()">
                            <span class="text-[#1a146b] font-semibold flex items-center gap-1">
                                <x-lucide-zap class="w-3.5 h-3.5 text-[#416900] shrink-0" />
                                <span>Menyaring otomatis: "<strong x-text="searchQuery"></strong>"</span>
                            </span>
                        </template>
                    </div>
                    <div x-show="isSearchingServer" style="display: none;" class="text-blue-600 font-semibold flex items-center gap-1 text-[10px] animate-pulse">
                        <x-lucide-refresh-cw class="w-3.5 h-3.5 animate-spin shrink-0" />
                        <span>Cek database...</span>
                    </div>
                </div>
            </div>

            <!-- Daftar Antrean & Hasil Penyaringan (Tanpa Input Filter Ganda) -->
            <div class="bg-white rounded-2xl p-4 sm:p-6 shadow-sm border border-[#e5eeff] flex flex-col gap-4">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <x-lucide-search x-show="searchQuery.trim()" style="display: none;" class="w-5 h-5 text-[#1a146b] shrink-0" />
                        <x-lucide-list x-show="!searchQuery.trim()" class="w-5 h-5 text-[#416900] shrink-0" />
                        <div class="min-w-0">
                            <h2 class="text-sm font-bold text-[#0b1c30]"
                                x-text="searchQuery.trim() ? 'Hasil Penyaringan: ' + visibleItems.length + ' Pesanan' : 'Antrean Tamu Hari Ini'">
                            </h2>
                        </div>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold shrink-0 whitespace-nowrap"
                          :class="searchQuery.trim() ? 'bg-[#1a146b] text-white' : 'bg-[#eff4ff] text-[#474651]'"
                          x-text="visibleItems.length + (searchQuery.trim() ? ' Ditemukan' : ' Terdaftar')">
                    </span>
                </div>

                <!-- List of tickets filtered in real-time -->
                <div class="flex flex-col gap-2.5">
                    @if(count($queueData) > 0)
                        {{-- Fallback Server-Side Rendered (Tampil seketika sebelum Alpine hydrated) --}}
                        <div x-show="!isAlpineReady" class="flex flex-col gap-2.5">
                            @foreach($queueData as $fallback)
                                <a href="{{ $fallback['url'] }}"
                                   class="p-3.5 rounded-xl border flex flex-col gap-1.5 {{ $fallback['is_selected'] ? 'bg-[#dce9ff] border-[#1a146b]' : 'bg-[#eff4ff] border-transparent' }}">
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="flex items-center gap-2 min-w-0">
                                            <span class="w-2.5 h-2.5 rounded-full shrink-0 {{ $fallback['is_selected'] ? 'bg-[#416900]' : 'bg-[#1a146b]' }}"></span>
                                            <span class="text-xs font-bold text-[#0b1c30] truncate">{{ $fallback['nama'] }}</span>
                                            @if($fallback['phone'] && $fallback['phone'] !== '-')
                                                <span class="hidden sm:inline text-[10px] font-mono text-[#474651] shrink-0">({{ $fallback['phone'] }})</span>
                                            @endif
                                        </div>
                                        @if($fallback['is_cancelled'])
                                            <span class="px-2 py-0.5 rounded-md bg-[#ba1a1a] text-white text-[10px] font-black shrink-0 whitespace-nowrap">Dibatalkan</span>
                                        @elseif($fallback['is_lunas'])
                                            <span class="px-2 py-0.5 rounded-md bg-white text-[#416900] text-[10px] font-bold shrink-0 whitespace-nowrap">Lunas</span>
                                        @elseif($fallback['is_belum_bayar'])
                                            <span class="px-2 py-0.5 rounded-md bg-rose-50 text-rose-700 text-[10px] font-bold shrink-0 whitespace-nowrap">Belum Bayar</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-md bg-amber-100 text-amber-800 text-[10px] font-bold shrink-0 whitespace-nowrap">DP 50%</span>
                                        @endif
                                    </div>
                                    <div class="flex flex-wrap items-center justify-between gap-1.5 text-xs text-[#474651]">
                                        <span class="min-w-0">{{ ($fallback['tanggal'] ? $fallback['tanggal'] . ', ' : '') . $fallback['jam'] }} ({{ $fallback['lapangan'] }})</span>
                                        <span class="font-bold whitespace-nowrap {{ $fallback['is_lunas'] ? 'text-[#416900]' : 'text-[#ba1a1a]' }}">
                                            {{ $fallback['is_lunas'] ? 'Rp 0 (Lunas)' : 'Sisa Rp ' . number_format($fallback['sisa'], 0, ',', '.') }}
                                        </span>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    @endif

                    <template x-for="item in visibleItems" :key="item.id">
                        <a :href="item.url"
                           @mouseenter="prefetchBooking(item)"
                           @click.prevent="openBooking(item)"
                           class="p-3.5 rounded-xl transition-all border flex flex-col gap-1.5 cursor-pointer"
                           :class="{
                               'bg-[#dce9ff] border-[#1a146b] shadow-xs': item.is_selected && !item.is_cancelled,
                               'bg-[#ffdad6]/60 border-[#ba1a1a] shadow-xs': item.is_selected && item.is_cancelled,
                               'bg-[#ffdad6]/30 hover:bg-[#ffdad6]/50 border-red-200/60 opacity-80': !item.is_selected && item.is_cancelled,
                               'bg-[#eff4ff] hover:bg-[#e5eeff] border-transparent': !item.is_selected && !item.is_cancelled
                           }">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="w-2.5 h-2.5 rounded-full shrink-0"
                                          :class="{
                                              'bg-[#ba1a1a]': item.is_cancelled,
                                              'bg-[#416900]': item.is_selected && !item.is_cancelled,
                                              'bg-[#1a146b]': !item.is_selected && !item.is_cancelled
                                          }"></span>
                                    <span class="text-xs font-bold truncate"
                                          :class="item.is_cancelled ? 'text-[#ba1a1a] line-through' : 'text-[#0b1c30]'"
                                          x-text="item.nama"></span>
                                    <span class="hidden sm:inline text-[10px] font-mono text-[#474651] shrink-0" x-show="item.phone && item.phone !== '-'" x-text="'(' + item.phone + ')'"></span>
                                </div>
                                <div class="shrink-0">
                                    <template x-if="item.is_cancelled">
                                        <span class="px-2 py-0.5 rounded-md bg-[#ba1a1a] text-white text-[10px] font-black tracking-wide whitespace-nowrap">Dibatalkan</span>
                                    </template>
                                    <template x-if="!item.is_cancelled && item.is_selected">
                                        <span class="px-2 py-0.5 rounded-md bg-[#acf847] text-[#102000] text-[10px] font-extrabold whitespace-nowrap">Dipilih</span>
                                    </template>
                                    <template x-if="!item.is_cancelled && !item.is_selected && item.is_lunas">
                                        <span class="px-2 py-0.5 rounded-md bg-white text-[#416900] text-[10px] font-bold whitespace-nowrap">Lunas</span>
                                    </template>
                                    <template x-if="!item.is_cancelled && !item.is_selected && !item.is_lunas && item.is_belum_bayar">
                                        <span class="px-2 py-0.5 rounded-md bg-rose-50 text-rose-700 text-[10px] font-bold whitespace-nowrap">Belum Bayar</span>
                                    </template>
                                    <template x-if="!item.is_cancelled && !item.is_selected && !item.is_lunas && !item.is_belum_bayar">
                                        <span class="px-2 py-0.5 rounded-md bg-amber-100 text-amber-800 text-[10px] font-bold whitespace-nowrap">DP 50%</span>
                                    </template>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-1.5 text-xs text-[#474651]">
                                <span class="min-w-0" :class="item.is_cancelled ? 'line-through text-gray-600' : ''"
                                      x-text="(item.tanggal ? item.tanggal + ', ' : '') + item.jam + ' (' + item.lapangan + ')'"></span>
                                <template x-if="item.is_cancelled">
                                    <span class="font-bold text-[#ba1a1a] whitespace-nowrap"
                                          x-text="item.denda > 0 ? 'Slot Dilepas (Denda Rp ' + formatRupiah(item.denda) + ')' : 'Slot Dilepas'"></span>
                                </template>
                                <template x-if="!item.is_cancelled && item.sisa > 0">
                                    <span class="font-bold text-[#ba1a1a] whitespace-nowrap" x-text="'Sisa Rp ' + formatRupiah(item.sisa)"></span>
                                </template>
                                <template x-if="!item.is_cancelled && item.sisa <= 0">
                                    <span class="font-bold text-[#416900] whitespace-nowrap">Rp 0 (Lunas)</span>
                                </template>
                            </div>

                            <div class="text-[10px] font-mono text-gray-600 flex flex-wrap items-center justify-between gap-1.5">
                                <span>Token: <strong class="text-[#1a146b]" x-text="item.token"></strong></span>
                                <span class="text-gray-600 font-mono text-[9px] truncate max-w-[170px] sm:max-w-none" x-show="item.kode_qr" x-text="item.kode_qr"></span>
                            </div>
                        </a>
                    </template>

                    <!-- Empty State -->
                    <div x-show="visibleItems.length === 0" x-cloak style="display: none;" class="py-8 text-center text-xs text-[#474651] space-y-2.5">
                        <x-lucide-search-x class="w-7 h-7 text-gray-300 shrink-0" />
                        <p>Tidak ada tiket atau pesanan yang cocok dengan "<strong class="text-[#0b1c30]" x-text="searchQuery"></strong>".</p>
                        <div>
                            <button type="button" @click="clearSearch()"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#eff4ff] hover:bg-[#e5eeff] text-[#1a146b] font-bold text-xs transition cursor-pointer">
                                <x-lucide-rotate-ccw class="w-4 h-4 shrink-0" />
                                <span>Reset & Tampilkan Semua Antrean</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Occupancy Gauge Meter -->
                <div class="rounded-xl bg-[#eff4ff] p-4 flex items-center justify-between border border-[#dce9ff]">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-lg bg-white flex items-center justify-center text-[#1a146b] shadow-xs">
                            <x-lucide-dribbble class="w-5 h-5 shrink-0" />
                        </div>
                        <div>
                            <div class="text-xs font-bold text-[#0b1c30]">Ringkasan Slot Aktif</div>
                            <div class="text-[11px] text-[#474651]">{{ $occupiedSlots }} dari {{ $totalCapacitySlots }} Slot Terisi</div>
                        </div>
                    </div>
                    <div class="text-right">
                        <span class="text-lg font-headline font-black text-[#1a146b]">{{ $occupancyRate }}%</span>
                    </div>
                </div>
            </div>

            <!-- Panduan Cepat Validasi (1-Click Scan) -->
            <div class="bg-[#eff4ff] rounded-2xl p-5 border border-[#dce9ff] flex flex-col gap-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-[#1a146b]">PANDUAN CEPAT VALIDASI</span>
                    <span class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-white text-[#416900] shadow-xs">1-Click Scan</span>
                </div>
                <div class="flex flex-col gap-2.5 text-xs text-[#474651]">
                    <div class="flex items-start gap-2">
                        <x-lucide-circle-check class="w-4 h-4 text-[#416900] shrink-0 mt-0.5" />
                        <span>Pemain menunjukkan QR tiket dari aplikasi LapangIn atau screenshot e-tiket.</span>
                    </div>
                    <div class="flex items-start gap-2">
                        <x-lucide-circle-check class="w-4 h-4 text-[#416900] shrink-0 mt-0.5" />
                        <span>Sistem langsung mencocokkan hash token terenkripsi dan rincian DP reservasi secara realtime.</span>
                    </div>
                    <div class="flex items-start gap-2">
                        <x-lucide-circle-check class="w-4 h-4 text-[#416900] shrink-0 mt-0.5" />
                        <span>Lanjutkan pelunasan sisa tagihan onsite pada panel kasir di samping.</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- RIGHT COLUMN: Confirmed Details & Cashier Payment Form (7 cols) -->
        <div id="kasir-detail-panel" class="lg:col-span-7 flex flex-col gap-5" x-data="{
            receivedAmount: '',
            totalDue: {{ $initialDue }},
            paymentMethod: 'cash',
            bookingCode: '{{ $bookingCode }}',
            notes: '',
            confirmed: false,
            cashErrorMessage: '',

            equipmentQty: @js($perlengkapans->mapWithKeys(fn ($item) => [$item->id => 0])),
            equipmentPrices: @js($perlengkapans->mapWithKeys(fn ($item) => [$item->id => (float) $item->harga])),

            get equipmentTotal() {
                return Object.keys(this.equipmentQty).reduce((total, id) => {
                    const qty = Math.max(0, Math.min(20, parseInt(this.equipmentQty[id], 10) || 0));
                    return total + qty * (Number(this.equipmentPrices[id]) || 0);
                }, 0);
            },

            get effectiveTotalDue() {
                return Math.max(0, (Number(this.totalDue) || 0) + this.equipmentTotal);
            },

            get hasEnteredCash() {
                return String(this.receivedAmount ?? '').trim() !== '';
            },

            get parsedReceivedAmount() {
                if (!this.hasEnteredCash) return 0;
                const val = Number(this.receivedAmount);
                return Number.isFinite(val) ? Math.max(0, val) : 0;
            },

            get isCashMethod() {
                return this.paymentMethod === 'cash';
            },

            get isInsufficientCash() {
                return this.isCashMethod && this.effectiveTotalDue > 0 && this.parsedReceivedAmount < this.effectiveTotalDue;
            },

            get shortageAmount() {
                return this.isInsufficientCash ? (this.effectiveTotalDue - this.parsedReceivedAmount) : 0;
            },

            get changeAmount() {
                if (!this.isCashMethod) return 0;
                return Math.max(0, this.parsedReceivedAmount - this.effectiveTotalDue);
            },

            get submittedAmount() {
                return this.isCashMethod ? this.parsedReceivedAmount : this.effectiveTotalDue;
            },

            get preset2Amount() {
                const due = this.effectiveTotalDue;
                if (due <= 0) return 50000;
                let p = Math.ceil(due / 100000) * 100000;
                if (p <= due) p += 50000;
                return p;
            },

            get preset3Amount() {
                return this.preset2Amount + 50000;
            },

            formatRupiah(val) {
                return new Intl.NumberFormat('id-ID').format(val || 0);
            }
        }">

            <!-- Verified / Cancelled Booking Card -->
            @php
                $isCancelled = $activeBooking && in_array($activeBooking->status, ['dibatalkan', 'cancelled', 'rejected']);
            @endphp
            <div class="bg-white rounded-2xl shadow-sm border {{ $isCancelled ? 'border-2 border-red-300' : 'border-[#e5eeff]' }} overflow-hidden">
                @if ($isCancelled)
                    <!-- Cancelled Danger Header Banner -->
                    <div class="p-4 sm:p-6 bg-gradient-to-r from-red-600 via-rose-600 to-red-700 text-white border-b-2 border-red-800 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex items-center gap-3.5 min-w-0">
                            <div class="w-12 h-12 rounded-2xl bg-white text-red-700 flex items-center justify-center shadow-md shrink-0">
                                <svg class="w-6 h-6 stroke-current" fill="none" viewBox="0 0 24 24" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/20 text-white text-[10px] font-black uppercase tracking-wider mb-1">
                                    <span class="h-2 w-2 rounded-full bg-red-200 animate-pulse"></span>
                                    STATUS: RESERVASI DIBATALKAN
                                </span>
                                <div class="text-lg sm:text-2xl font-headline font-black text-white tracking-tight break-all">
                                    {{ $bookingCode }}
                                </div>
                                <p class="text-xs text-red-100 font-semibold mt-0.5">
                                    Slot jadwal telah dilepas kembali ke publik. Tiket ini TIDAK VALID untuk check-in.
                                </p>
                            </div>
                        </div>
                        <div class="sm:text-right shrink-0">
                            <span class="inline-flex items-center gap-1.5 text-xs font-black px-3.5 py-1.5 rounded-xl bg-white text-red-700 border border-red-200 shadow-sm">
                                <svg class="w-4 h-4 shrink-0 stroke-current" fill="none" viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                                </svg>
                                TIKET TIDAK BERLAKU
                            </span>
                        </div>
                    </div>
                @else
                    <!-- Verified Top Header Banner -->
                    <div class="p-4 sm:p-6 bg-[#eff4ff] border-b border-[#e5eeff] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-center gap-3.5 min-w-0">
                            <div class="w-10 h-10 rounded-full shrink-0 {{ $activeBooking?->checked_in_at ? 'bg-emerald-100 text-emerald-800' : 'bg-[#acf847] text-[#102000]' }} flex items-center justify-center shadow-sm">
                                <x-lucide-badge-check class="w-6 h-6 font-bold shrink-0" />
                            </div>
                            <div class="min-w-0">
                                @if ($activeBooking?->checked_in_at)
                                    <span class="inline-block px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-extrabold uppercase tracking-wider mb-0.5">
                                        SUDAH CHECK-IN • {{ \Carbon\Carbon::parse($activeBooking->checked_in_at)->timezone('Asia/Jakarta')->format('H:i') }} WIB
                                    </span>
                                @else
                                    <span class="inline-block px-2.5 py-0.5 rounded-full bg-[#acf847] text-[#102000] text-[10px] font-extrabold uppercase tracking-wider mb-0.5">
                                        KODE VALID TERKONFIRMASI
                                    </span>
                                @endif
                                <div class="text-base sm:text-xl font-headline font-extrabold text-[#0b1c30] tracking-tight break-all">
                                    {{ $bookingCode }}
                                </div>
                            </div>
                        </div>
                        <span class="self-start sm:self-auto text-xs font-semibold px-3 py-1.5 rounded-xl bg-white border border-[#dce9ff] text-[#474651] shrink-0">
                            Server: Synced 1 mnt lalu
                        </span>
                    </div>
                @endif

                <div class="p-4 sm:p-6 flex flex-col gap-5 sm:gap-6">
                    @if ($isCancelled)
                        <!-- Peringatan Pembatalan Eksplisit untuk Kasir -->
                        <div class="p-4 rounded-2xl bg-red-50 border-2 border-red-300 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-red-900 shadow-xs">
                            <div class="flex items-start gap-3">
                                <div class="h-10 w-10 rounded-xl bg-red-100 text-red-700 flex items-center justify-center shrink-0 mt-0.5">
                                    <svg class="w-5 h-5 stroke-current" fill="none" viewBox="0 0 24 24" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                                    </svg>
                                </div>
                                <div>
                                    <h4 class="text-sm font-extrabold text-red-900">PERINGATAN KASIR: PEMESANAN TELAH DIBATALKAN</h4>
                                    <p class="text-xs text-red-700 mt-0.5 leading-relaxed font-semibold">
                                        {{ $activeBooking->catatan_kasir ?: 'Jadwal ini telah dibatalkan. Jangan izinkan pemain masuk ke lapangan.' }}
                                    </p>
                                </div>
                            </div>
                            @if ($activeBooking->denda_pembatalan > 0)
                                <div class="bg-white px-3.5 py-2 rounded-xl border border-red-200 text-right shrink-0 shadow-xs">
                                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-red-700 block">DENDA PENALTI TERPOTONG</span>
                                    <span class="text-sm font-black text-red-800">Rp {{ number_format((float) $activeBooking->denda_pembatalan, 0, ',', '.') }}</span>
                                </div>
                            @endif
                        </div>
                    @endif

                    <!-- 2 Columns: Pemesan vs Spesifikasi Lapangan -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="p-4 rounded-xl {{ $isCancelled ? 'bg-red-50/50 border border-red-200' : 'bg-[#eff4ff] border border-[#e5eeff]' }} flex flex-col gap-1.5">
                            <span class="text-[10px] font-bold uppercase tracking-wider {{ $isCancelled ? 'text-red-700' : 'text-[#474651]' }}">PEMESAN</span>
                            <div class="text-base font-bold text-[#0b1c30]">{{ $customerName }}</div>
                            <div class="flex items-center gap-2 text-xs {{ $isCancelled ? 'text-red-700' : 'text-[#416900]' }} font-semibold mt-0.5">
                                <x-lucide-message-circle class="w-4 h-4 shrink-0" />
                                <span>{{ $customerPhone }}</span>
                            </div>
                            <div class="text-xs text-[#474651] mt-1 flex items-center gap-1.5">
                                <x-lucide-users class="w-4 h-4 text-[#1a146b] shrink-0" />
                                <span>{{ $activeBooking?->nama_tamu ?: 'Penyewa Terdaftar LapangIn' }}</span>
                            </div>
                        </div>

                        <div class="p-4 rounded-xl {{ $isCancelled ? 'bg-red-50/70 border-2 border-red-300' : 'bg-[#eff4ff] border border-[#e5eeff]' }} flex flex-col gap-1.5">
                            <div class="flex items-center justify-between">
                                <span class="text-[10px] font-bold uppercase tracking-wider {{ $isCancelled ? 'text-red-700' : 'text-[#474651]' }}">SPESIFIKASI LAPANGAN</span>
                                @if ($isCancelled)
                                    <span class="px-2 py-0.5 rounded-md bg-red-600 text-white text-[9px] font-black uppercase">
                                        DIBATALKAN
                                    </span>
                                @endif
                            </div>
                            <div class="text-base font-bold {{ $isCancelled ? 'text-red-900 line-through' : 'text-[#0b1c30]' }}">{{ $courtName }}</div>
                            <div class="flex items-center gap-2 text-xs {{ $isCancelled ? 'text-red-700 font-semibold' : 'text-[#1a146b] font-medium' }} mt-0.5">
                                <x-lucide-clock class="w-4 h-4 shrink-0" />
                                <span class="{{ $isCancelled ? 'line-through' : '' }}">{{ $jamMulai }} - {{ $jamSelesai }} WIB</span>
                            </div>
                            <div class="text-xs {{ $isCancelled ? 'text-red-800 bg-red-100/80 p-2 rounded-lg font-semibold' : 'text-[#474651]' }} mt-1 flex items-start gap-1.5">
                                @if ($isCancelled)
                                    <x-lucide-circle-x class="w-4 h-4 text-red-600 shrink-0 mt-0.5" />
                                @else
                                    <x-lucide-trophy class="w-4 h-4 text-[#416900] shrink-0 mt-0.5" />
                                @endif
                                <span>{{ $activeBooking?->catatan_kasir ?: 'Termasuk Rompi Latihan & Bola Match' }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Financial Breakdown & Sisa Tagihan Onsite -->
                    <div class="rounded-2xl {{ $isCancelled ? 'bg-red-50/40 border border-red-200' : 'bg-[#eff4ff] border border-[#e5eeff]' }} p-4 sm:p-5 flex flex-col gap-3">
                        <span class="text-[11px] font-bold uppercase tracking-wider {{ $isCancelled ? 'text-red-700' : 'text-[#474651]' }}">RINCIAN FINANSIAL &amp; RIWAYAT PEMBATALAN</span>

                        <div class="flex items-center justify-between text-sm text-[#0b1c30]">
                            <span>Tarif Sewa Lapangan</span>
                            <span class="font-bold">
                                Rp {{ number_format($totalTarifLapangan, 0, ',', '.') }}
                            </span>
                        </div>

                        @if ($activeBooking?->detailSewaPerlengkapans?->isNotEmpty())
                            <div class="border-t border-[#dce9ff] pt-3 mt-1">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-[#474651]">
                                    RINCIAN SEWA TAMBAHAN
                                </span>

                                @foreach ($activeBooking->detailSewaPerlengkapans as $detail)
                                    <div class="flex items-start justify-between gap-3 text-sm text-[#0b1c30] mt-2">
                                        <div>
                                            <div class="font-semibold">
                                                {{ $detail->nama_perlengkapan }}
                                            </div>
                                            <div class="text-xs text-[#474651]">
                                                {{ $detail->jumlah }} × Rp
                                                {{ number_format($detail->harga_satuan, 0, ',', '.') }}
                                            </div>
                                        </div>

                                        <span class="font-bold whitespace-nowrap">
                                            Rp {{ number_format($detail->subtotal, 0, ',', '.') }}
                                        </span>
                                    </div>
                                @endforeach

                                <div class="flex items-center justify-between text-sm text-[#0b1c30] mt-3 pt-2 border-t border-[#dce9ff]">
                                    <span>Total Sewa Tambahan</span>
                                    <span class="font-bold">
                                        Rp {{ number_format($totalBiayaPerlengkapan, 0, ',', '.') }}
                                    </span>
                                </div>
                            </div>
                        @endif

                        <div class="flex items-center justify-between text-sm text-[#0b1c30] border-t border-[#dce9ff] pt-3">
                            <span class="font-bold">Total Nilai Booking</span>
                            <span class="font-extrabold">
                                Rp {{ number_format($totalHarga, 0, ',', '.') }}
                            </span>
                        </div>
                        <div class="flex items-center justify-between text-sm text-[#416900]">
                            <div class="flex items-center gap-2">
                                <x-lucide-circle-check class="w-4 h-4 shrink-0" />
                                <span>DP / Pembayaran Masuk (Online / Kasir)</span>
                            </div>
                            <span class="font-extrabold">- Rp {{ number_format($dpPaid, 0, ',', '.') }}</span>
                        </div>

                        @if ($isCancelled)
                            <!-- Big Status Pembatalan Box -->
                            <div class="mt-2 pt-4 border-t-2 border-red-300 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <div>
                                    <div class="text-[11px] font-black uppercase tracking-wider text-red-700">STATUS PEMBATALAN SEWA</div>
                                    <div class="text-xs text-red-700 font-semibold mt-0.5">Denda penalti tercatat resmi di database venue</div>
                                </div>
                                <div class="text-right">
                                    <span class="text-2xl lg:text-3xl font-headline font-black text-red-700 tracking-tight">
                                        Penalti: Rp {{ number_format((float) $activeBooking->denda_pembatalan, 0, ',', '.') }}
                                    </span>
                                </div>
                            </div>
                        @else
                            <!-- Big Sisa Tagihan Box (Reaktif saat kasir tambah perlengkapan) -->
                            <div x-show="effectiveTotalDue > 0" class="mt-2 pt-4 border-t border-[#dce9ff] flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <div>
                                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#ba1a1a]">SISA TAGIHAN PELUNASAN ONSITE</div>
                                    <div class="text-xs text-[#ba1a1a] font-medium mt-0.5">Wajib diselesaikan kasir sebelum kick-off</div>
                                    <div x-show="equipmentTotal > 0" x-cloak class="text-[11px] text-[#1a146b] font-bold mt-1">
                                        Sisa sewa Rp {{ number_format($sisaTagihan, 0, ',', '.') }} + Tambahan Perlengkapan Rp <span x-text="formatRupiah(equipmentTotal)">0</span>
                                    </div>
                                </div>
                                <div class="sm:text-right">
                                    <span class="text-2xl sm:text-3xl lg:text-4xl font-headline font-black text-[#ba1a1a] tracking-tight">
                                        Rp <span x-text="formatRupiah(effectiveTotalDue)">{{ number_format($sisaTagihan, 0, ',', '.') }}</span>
                                    </span>
                                </div>
                            </div>
                            <div x-show="effectiveTotalDue === 0" x-cloak class="mt-2 pt-4 border-t border-[#dce9ff] flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <div>
                                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#416900]">STATUS PEMBAYARAN SEWA</div>
                                    <div class="text-xs text-[#416900] font-semibold mt-0.5">Pembayaran sudah lunas 100%, tidak ada sisa tagihan onsite</div>
                                </div>
                                <span class="self-start sm:self-auto inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-100 text-emerald-800 border border-emerald-200 text-xs font-extrabold whitespace-nowrap">
                                    <x-lucide-circle-check class="w-4 h-4 shrink-0" />
                                    <span>Lunas 100% — Siap Check-in</span>
                                </span>
                            </div>
                        @endif
                    </div>

                    @if ($isCancelled)
                        <!-- Panel Dinonaktifkan Karena Batal -->
                        <div class="rounded-2xl border-2 border-dashed border-red-300 bg-red-50/70 p-6 sm:p-8 text-center space-y-4">
                            <svg class="w-11 h-11 text-red-700 mx-auto stroke-current" fill="none" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                            </svg>
                            <div class="space-y-1">
                                <h3 class="text-lg font-headline font-black text-red-950">
                                    Transaksi Pelunasan &amp; Check-in Dinonaktifkan
                                </h3>
                                <p class="text-xs text-red-700 max-w-md mx-auto leading-relaxed">
                                    Tiket ini telah <strong>Dibatalkan</strong>. Sesi bermain tidak dapat divalidasi dan gerbang masuk turnstile ditutup untuk reservasi ini. Slot jadwal telah kembali tersedia untuk publik.
                                </p>
                            </div>
                            <div class="pt-2 flex flex-wrap items-center justify-center gap-3">
                                <a href="{{ route('kasir.index') }}"
                                   class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-xl bg-white border border-red-200 text-red-700 hover:bg-red-50 font-bold text-xs transition shadow-xs">
                                    <x-lucide-scan-line class="w-4 h-4 shrink-0" />
                                    <span>Scan / Cari Tiket Lain</span>
                                </a>
                                <a href="{{ route('kasir.jadwal') }}"
                                   class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-xl bg-[#1a146b] text-white hover:bg-indigo-900 font-bold text-xs transition shadow-xs">
                                    <x-lucide-calendar-days class="w-4 h-4 shrink-0" />
                                    <span>Buka Jadwal Lapangan</span>
                                </a>
                            </div>
                        </div>
                    @else
                        <!-- Cashier Payment Form -->
                        <div class="flex flex-col gap-5 pt-2">
                        <div class="flex items-center gap-2 text-base font-bold text-[#0b1c30]">
                            <x-lucide-banknote class="w-5 h-5 text-[#1a146b] shrink-0" />
                            <span>Form Pembayaran Kasir</span>
                        </div>

                        @if ($activeBooking && $activeBooking->checked_in_at)
                            <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 shadow-xs">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-800 flex items-center justify-center shrink-0">
                                        <x-lucide-badge-check class="w-6 h-6 shrink-0" />
                                    </div>
                                    <div>
                                        <h4 class="text-xs font-extrabold text-emerald-950 uppercase tracking-wide">Pemesanan Sudah Check-in</h4>
                                        <p class="text-[11px] text-emerald-800 mt-0.5">Divalidasi pada {{ \Carbon\Carbon::parse($activeBooking->checked_in_at)->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB.</p>
                                    </div>
                                </div>
                                <a href="{{ route('kasir.struk', $activeBooking->id) }}" target="_blank" rel="noopener noreferrer"
                                   class="px-4 py-2.5 rounded-xl bg-[#1a146b] hover:bg-[#25207c] text-white text-xs font-bold flex items-center gap-2 shadow-xs transition">
                                    <x-lucide-receipt-text class="w-4 h-4 shrink-0" />
                                    <span>Cetak Ulang Struk Thermal</span>
                                </a>
                            </div>
                        @endif

                        @if ($activeBooking)
                            <form method="POST"
                                  action="{{ route('kasir.checkin', $activeBooking->id) }}"
                                  class="flex flex-col gap-5"
                                  @submit="if (isInsufficientCash) { $event.preventDefault(); cashErrorMessage = 'Uang diterima (Rp ' + formatRupiah(parsedReceivedAmount) + ') kurang Rp ' + formatRupiah(shortageAmount) + ' dari total tagihan (Rp ' + formatRupiah(effectiveTotalDue) + '). Pelunasan belum dapat dikonfirmasi.'; return false; } cashErrorMessage = '';">
                                @csrf
                                <input type="hidden" name="metode" :value="paymentMethod">
                                <input type="hidden" name="jumlah" :value="submittedAmount">
                                <input type="hidden" name="catatan" :value="notes">

                                <!-- Payment Method Toggle (Hanya tampil jika ada tagihan / tambahan perlengkapan) -->
                                <div x-show="effectiveTotalDue > 0" class="flex flex-col gap-2">
                                    <label class="text-xs font-semibold text-[#474651]">Pilih Metode Pembayaran</label>
                                    <div class="grid grid-cols-3 gap-2 sm:gap-3">
                                        <button type="button" @click="paymentMethod = 'cash'; cashErrorMessage = ''"
                                                :class="paymentMethod === 'cash' ? 'bg-[#1a146b] text-white shadow-md' : 'bg-[#e5eeff] text-[#0b1c30] hover:bg-[#dce9ff]'"
                                                class="min-h-[44px] flex flex-col items-center justify-center p-2.5 sm:p-3.5 rounded-xl font-bold text-xs gap-1 transition-all cursor-pointer">
                                            <x-lucide-banknote class="w-5 h-5 shrink-0" />
                                            <span>Tunai / Cash</span>
                                        </button>
                                        <button type="button" @click="paymentMethod = 'qris'; cashErrorMessage = ''"
                                                :class="paymentMethod === 'qris' ? 'bg-[#1a146b] text-white shadow-md' : 'bg-[#e5eeff] text-[#0b1c30] hover:bg-[#dce9ff]'"
                                                class="min-h-[44px] flex flex-col items-center justify-center p-2.5 sm:p-3.5 rounded-xl font-bold text-xs gap-1 transition-all cursor-pointer">
                                            <x-lucide-qr-code class="w-5 h-5 shrink-0" />
                                            <span>QRIS Kasir</span>
                                        </button>
                                        <button type="button" @click="paymentMethod = 'debit'; cashErrorMessage = ''"
                                                :class="paymentMethod === 'debit' ? 'bg-[#1a146b] text-white shadow-md' : 'bg-[#e5eeff] text-[#0b1c30] hover:bg-[#dce9ff]'"
                                                class="min-h-[44px] flex flex-col items-center justify-center p-2.5 sm:p-3.5 rounded-xl font-bold text-xs gap-1 transition-all cursor-pointer">
                                            <x-lucide-credit-card class="w-5 h-5 shrink-0" />
                                            <span>Debit / EDC</span>
                                        </button>
                                    </div>
                                </div>

                                @if (isset($perlengkapans) && $perlengkapans->isNotEmpty())
                                    <div class="rounded-xl border border-[#dce9ff] bg-[#eff4ff] p-4">
                                        <div class="mb-3 flex items-center justify-between gap-2">
                                            <h3 class="text-sm font-bold text-[#0b1c30]">
                                                Tambahan Sewa Perlengkapan (Opsional)
                                            </h3>
                                            <span class="text-[11px] font-semibold text-[#474651]">Otomatis menambah tagihan kasir</span>
                                        </div>

                                        @foreach ($perlengkapans as $perlengkapan)
                                            <div class="mb-3 flex items-center justify-between gap-3">
                                                <div>
                                                    <p class="text-sm font-semibold text-[#0b1c30]">
                                                        {{ $perlengkapan->nama }}
                                                    </p>
                                                    <p class="text-xs text-[#474651]">
                                                        Rp {{ number_format($perlengkapan->harga, 0, ',', '.') }} / item
                                                    </p>
                                                </div>

                                                <input
                                                    type="number"
                                                    name="perlengkapan[{{ $perlengkapan->id }}]"
                                                    x-model.number="equipmentQty['{{ $perlengkapan->id }}']"
                                                    @keydown="if (['-', '+', 'e', 'E', '.'].includes($event.key)) $event.preventDefault()"
                                                    @input="equipmentQty['{{ $perlengkapan->id }}'] = Math.max(0, Math.min(20, parseInt($event.target.value, 10) || 0)); cashErrorMessage = ''"
                                                    min="0"
                                                    max="20"
                                                    value="0"
                                                    class="w-20 rounded-lg border border-[#dce9ff] bg-white px-2.5 py-2 text-sm font-bold text-center text-[#0b1c30]"
                                                >
                                            </div>
                                        @endforeach

                                        <div class="mt-3 flex items-center justify-between border-t border-[#dce9ff] pt-3 text-sm font-bold text-[#0b1c30]">
                                            <span>Total Tambahan Perlengkapan</span>
                                            <span>
                                                Rp <span x-text="formatRupiah(equipmentTotal)">0</span>
                                            </span>
                                        </div>
                                    </div>
                                @endif

                                <!-- Cash Received & Change Grid -->
                                <div x-show="effectiveTotalDue > 0 && isCashMethod" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <!-- Input Uang Diterima -->
                                    <div class="flex flex-col gap-2">
                                        <label class="text-xs font-semibold text-[#474651]">Uang Diterima dari Tamu</label>
                                        <div class="relative">
                                            <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-sm font-bold text-[#474651]">Rp</span>
                                            <input type="number"
                                                   min="0"
                                                   step="500"
                                                   placeholder="Masukkan nominal uang..."
                                                   x-model="receivedAmount"
                                                   @keydown="if (['-', '+', 'e', 'E'].includes($event.key)) $event.preventDefault()"
                                                   @input="if ($event.target.value !== '' && Number($event.target.value) < 0) { receivedAmount = '0'; } cashErrorMessage = ''"
                                                   :class="hasEnteredCash && isInsufficientCash ? 'bg-red-50/60 border-2 border-[#ba1a1a] text-[#ba1a1a] focus:ring-red-300' : 'bg-[#eff4ff] border border-[#e5eeff] text-[#0b1c30] focus:bg-white focus:ring-[#acf847]'"
                                                   class="w-full pl-11 pr-4 py-3 rounded-xl text-lg font-extrabold outline-none focus:ring-2 transition-all placeholder:text-xs placeholder:font-semibold placeholder:text-[#474651]/60">
                                        </div>
                                        <!-- Preset Buttons (Dinamis mengikuti totalDue + equipmentTotal) -->
                                        <div class="flex flex-wrap items-center gap-1.5 mt-1">
                                            <button type="button" @click="receivedAmount = effectiveTotalDue; cashErrorMessage = ''"
                                                    :class="parsedReceivedAmount === effectiveTotalDue ? 'bg-[#acf847] text-[#102000] font-bold' : 'bg-[#eff4ff] hover:bg-[#e5eeff] text-[#0b1c30]'"
                                                    class="px-2.5 py-1 rounded-lg text-xs transition-colors cursor-pointer">
                                                Uang Pas (Rp <span x-text="formatRupiah(effectiveTotalDue)"></span>)
                                            </button>
                                            <button type="button" @click="receivedAmount = preset2Amount; cashErrorMessage = ''"
                                                    :class="parsedReceivedAmount === preset2Amount ? 'bg-[#acf847] text-[#102000] font-bold' : 'bg-[#eff4ff] hover:bg-[#e5eeff] text-[#0b1c30]'"
                                                    class="px-2.5 py-1 rounded-lg text-xs transition-colors cursor-pointer">
                                                Rp <span x-text="formatRupiah(preset2Amount)"></span>
                                            </button>
                                            <button type="button" @click="receivedAmount = preset3Amount; cashErrorMessage = ''"
                                                    :class="parsedReceivedAmount === preset3Amount ? 'bg-[#acf847] text-[#102000] font-bold' : 'bg-[#eff4ff] hover:bg-[#e5eeff] text-[#0b1c30]'"
                                                    class="px-2.5 py-1 rounded-lg text-xs transition-colors cursor-pointer">
                                                Rp <span x-text="formatRupiah(preset3Amount)"></span>
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Display Kembalian / Peringatan Uang Kurang -->
                                    <div class="p-4 rounded-xl flex flex-col justify-between transition-all"
                                         :class="!hasEnteredCash ? 'bg-[#eff4ff] border border-[#e5eeff]' : (isInsufficientCash ? 'bg-red-50 border-2 border-red-400' : 'bg-[#eff4ff] border border-[#e5eeff]')">
                                        <template x-if="!hasEnteredCash">
                                            <div class="flex flex-col justify-between h-full">
                                                <div>
                                                    <span class="text-[10px] font-bold uppercase tracking-wider text-[#474651]">MENUNGGU INPUT UANG</span>
                                                    <div class="text-xl lg:text-2xl font-headline font-black text-[#474651] mt-1 tracking-tight">
                                                        Rp 0
                                                    </div>
                                                </div>
                                                <div class="text-xs text-[#474651] font-medium mt-2">
                                                    Masukkan nominal uang yang diterima dari tamu atau pilih tombol preset.
                                                </div>
                                            </div>
                                        </template>

                                        <template x-if="hasEnteredCash && isInsufficientCash">
                                            <div class="flex flex-col justify-between h-full">
                                                <div>
                                                    <span class="text-[10px] font-black uppercase tracking-wider text-[#ba1a1a]">UANG DITERIMA KURANG!</span>
                                                    <div class="text-2xl lg:text-3xl font-headline font-black text-[#ba1a1a] mt-1 tracking-tight">
                                                        - Rp <span x-text="formatRupiah(shortageAmount)">0</span>
                                                    </div>
                                                </div>
                                                <div class="flex items-start gap-1.5 text-xs text-[#ba1a1a] font-bold mt-2">
                                                    <x-lucide-triangle-alert class="w-4 h-4 shrink-0 mt-0.5" />
                                                    <span>Total tagihan Rp <span x-text="formatRupiah(effectiveTotalDue)"></span> belum tercukupi.</span>
                                                </div>
                                            </div>
                                        </template>

                                        <template x-if="hasEnteredCash && !isInsufficientCash">
                                            <div class="flex flex-col justify-between h-full">
                                                <div>
                                                    <span class="text-[10px] font-bold uppercase tracking-wider text-[#474651]">KEMBALIAN KASIR</span>
                                                    <div class="text-2xl lg:text-3xl font-headline font-black text-[#416900] mt-1 tracking-tight">
                                                        Rp <span x-text="formatRupiah(changeAmount)">0</span>
                                                    </div>
                                                </div>
                                                <div class="flex items-center gap-1.5 text-xs text-[#416900] font-medium mt-2">
                                                    <x-lucide-check class="w-4 h-4 shrink-0" />
                                                    <span x-text="effectiveTotalDue === 0 ? 'Tagihan sudah lunas, siap check-in' : 'Uang cukup — pastikan kembalian diserahkan'">Pastikan fisik uang kembalian diserahkan</span>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>

                                <!-- Info Non-Tunai (QRIS / Debit EDC) -->
                                <div x-show="effectiveTotalDue > 0 && !isCashMethod" x-cloak class="p-4 rounded-xl bg-[#eff4ff] border border-[#dce9ff] flex items-center justify-between gap-3">
                                    <div>
                                        <span class="text-[10px] font-bold uppercase tracking-wider text-[#1a146b]">PEMBAYARAN NON-TUNAI (UANG PAS)</span>
                                        <p class="text-xs text-[#474651] mt-0.5">Pastikan transaksi QRIS / mesin EDC berhasil sejumlah total tagihan.</p>
                                    </div>
                                    <span class="text-xl font-headline font-black text-[#1a146b] shrink-0">
                                        Rp <span x-text="formatRupiah(effectiveTotalDue)">0</span>
                                    </span>
                                </div>

                                <!-- Inline Validation Alert -->
                                <div x-show="cashErrorMessage" x-cloak class="p-3.5 rounded-xl bg-red-50 border border-red-300 text-xs font-bold text-[#ba1a1a] flex items-center gap-2">
                                    <x-lucide-circle-alert class="w-4 h-4 shrink-0" />
                                    <span x-text="cashErrorMessage"></span>
                                </div>

                                <!-- Catatan Kasir -->
                                <div class="flex flex-col gap-1.5">
                                    <label class="text-xs font-semibold text-[#474651]">Catatan Kasir (Opsional)</label>
                                    <input type="text" x-model="notes"
                                           placeholder="Contoh: Tambah sewa 2 rompi merah / bola ganti seri Pro"
                                           class="w-full px-4 py-2.5 rounded-xl bg-[#eff4ff] text-[#0b1c30] text-xs outline-none focus:bg-white focus:ring-2 focus:ring-[#acf847] border border-[#e5eeff] transition-all">
                                </div>

                                <!-- Submit Button -->
                                <button type="submit"
                                        :disabled="isInsufficientCash"
                                        :class="isInsufficientCash
                                            ? 'bg-red-100 text-[#ba1a1a] border border-red-300 cursor-not-allowed shadow-none'
                                            : 'bg-[#acf847] hover:bg-[#91db2a] text-[#102000] shadow-md hover:shadow-lg cursor-pointer active:scale-[0.99]'"
                                        class="w-full py-3.5 sm:py-4 px-4 sm:px-6 rounded-2xl font-headline font-black text-sm sm:text-base flex items-center justify-center gap-2 transition-all">
                                    <x-lucide-circle-alert x-show="isInsufficientCash" x-cloak class="w-6 h-6 shrink-0" />
                                    <x-lucide-circle-check x-show="!isInsufficientCash" class="w-6 h-6 font-bold shrink-0" />
                                    <span x-text="isInsufficientCash ? (!hasEnteredCash ? 'Masukkan Uang Diterima Terlebih Dahulu' : ('Uang Kurang Rp ' + formatRupiah(shortageAmount) + ' — Tidak Dapat Konfirmasi')) : 'Konfirmasi Pelunasan & Check-in Berhasil'">
                                        Konfirmasi Pelunasan &amp; Check-in Berhasil
                                    </span>
                                </button>
                            </form>
                        @else
                            <button type="button" disabled
                                    class="w-full py-4 px-6 rounded-2xl bg-[#eff4ff] text-[#474651] font-headline font-bold text-base flex items-center justify-center gap-2">
                                <span>Pilih Tiket Reservasi Terlebih Dahulu</span>
                            </button>
                        @endif

                        <!-- Action Buttons -->
                        <div class="pt-1 flex flex-col gap-3">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                @if($activeBooking && ($activeBooking->checked_in_at || $sisaTagihan <= 0))
                                    <a href="{{ route('kasir.struk', $activeBooking->id) }}" target="_blank" rel="noopener noreferrer"
                                       class="print:hidden min-h-[44px] py-3 px-4 rounded-xl bg-[#1a146b] hover:bg-[#25207c] text-white text-xs font-bold flex items-center justify-center gap-2 transition-colors shadow-xs">
                                        <x-lucide-receipt-text class="w-5 h-5 shrink-0" />
                                        <span>Cetak Struk Thermal (58/80mm)</span>
                                    </a>
                                @else
                                    <button type="button" disabled
                                            title="Selesaikan pelunasan & check-in terlebih dahulu untuk mencetak struk"
                                            class="print:hidden min-h-[44px] py-3 px-4 rounded-xl bg-[#eff4ff] text-gray-400 text-xs font-bold flex items-center justify-center gap-2 border border-[#dce9ff] cursor-not-allowed">
                                        <x-lucide-printer class="w-5 h-5 shrink-0" />
                                        <span>Struk Tersedia Setelah Lunas &amp; Check-in</span>
                                    </button>
                                @endif
                                <button type="button" onclick="window.lapanginNotify('Bukti pembayaran telah dikirim ke nomor WhatsApp {{ $customerPhone }}')"
                                        class="min-h-[44px] py-3 px-4 rounded-xl bg-[#eff4ff] hover:bg-[#e5eeff] text-[#0b1c30] text-xs font-bold flex items-center justify-center gap-2 border border-[#dce9ff] transition-colors">
                                    <x-lucide-message-circle class="w-5 h-5 text-[#416900] shrink-0" />
                                    <span>Kirim Bukti ke WhatsApp Tamu</span>
                                </button>
                            </div>
                        </div>

                    </div>
                    @endif
                </div>
            </div>
        
        </div>

    </div>
    
</div>

@endsection