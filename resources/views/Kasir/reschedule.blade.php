@extends('layouts.kasir')

@section('title', 'Kelola Pengajuan Reschedule Jadwal - LapangIn')

@section('content')
@php
    $currentReschedule = $selectedReschedule ?? $reschedules->first();
    $custName = $currentReschedule?->jadwal?->pelanggan?->nama ?? $currentReschedule?->jadwal?->nama_tamu ?? '-';
    $custPhone = $currentReschedule?->jadwal?->pelanggan?->no_hp ?? $currentReschedule?->jadwal?->no_wa_tamu ?? '-';
    $custDp = $currentReschedule ? (float) $currentReschedule->jadwal?->transaksis->where('status', 'berhasil')->sum('jumlah') : 0;
    $courtName = $currentReschedule?->jadwal?->lapangan?->nama ?? '-';
    $originPrice = $currentReschedule?->jadwal?->harga_disepakati ?? 0;
@endphp

@php
    $rescheduleIndexMeta = $reschedules->map(function ($item) {
        $itemCust = $item->jadwal?->pelanggan?->nama ?? $item->jadwal?->nama_tamu ?? 'Penyewa LapangIn';
        $itemPhone = $item->jadwal?->pelanggan?->no_hp ?? $item->jadwal?->no_wa_tamu ?? '-';
        $itemCourt = $item->jadwal?->lapangan?->nama ?? 'Lapangan Olahraga';
        return [
            'tab' => $item->status === 'diajukan' ? 'pending' : ($item->status === 'disetujui' ? 'approved' : 'rejected'),
            'haystack' => strtolower($itemCust . ' ' . $itemPhone . ' ' . $itemCourt),
        ];
    })->values()->all();
@endphp

<div class="w-full px-4 sm:px-6 lg:px-8 py-6 sm:py-8 flex flex-col gap-6" x-data="{
    activeTab: 'pending',
    searchQuery: '',
    selectedId: {{ Js::from((string) ($currentReschedule?->id ?? '')) }},
    panelCache: {},
    prefetchInFlight: {},
    itemsMeta: {{ Js::from($rescheduleIndexMeta) }},
    get filteredCount() {
        const q = this.searchQuery.toLowerCase().trim();
        return this.itemsMeta.filter(i => (this.activeTab === 'all' || i.tab === this.activeTab) && (!q || i.haystack.includes(q))).length;
    },
    prefetchReschedule(id, url) {
        if (!id || !url || this.panelCache[id] || this.prefetchInFlight[id]) return;
        this.prefetchInFlight[id] = fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(res => res.ok ? res.text() : null)
            .then(html => { if (html) this.panelCache[id] = html; })
            .catch(() => {})
            .finally(() => { delete this.prefetchInFlight[id]; });
    },
    async openReschedule(id, url) {
        if (!id || !url) return;
        this.selectedId = String(id);
        const currentPanel = document.getElementById('evaluasi-reschedule');
        if (!currentPanel) {
            window.location.href = url;
            return;
        }
        try {
            let html = this.panelCache[id];
            if (!html) {
                currentPanel.classList.add('opacity-60', 'pointer-events-none', 'transition-opacity');
                if (this.prefetchInFlight[id]) {
                    await this.prefetchInFlight[id];
                    html = this.panelCache[id];
                }
                if (!html) {
                    const res = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                    if (!res.ok) throw new Error('HTTP ' + res.status);
                    html = await res.text();
                    this.panelCache[id] = html;
                }
            }
            const doc = new DOMParser().parseFromString(html, 'text/html');
            const freshPanel = doc.getElementById('evaluasi-reschedule');
            if (!freshPanel) {
                window.location.href = url;
                return;
            }
            const livePanel = document.getElementById('evaluasi-reschedule');
            if (livePanel) {
                livePanel.replaceWith(freshPanel);
                if (window.Alpine && typeof window.Alpine.initTree === 'function') {
                    window.Alpine.initTree(freshPanel);
                }
            }
            window.history.replaceState(null, '', url);
        } catch (err) {
            window.location.href = url;
        }
    }
}">
    <!-- Flash Notifications -->
    @if (session('success'))
        <div class="p-4 rounded-2xl bg-[#acf847]/30 border border-[#acf847] flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-3">
                <x-lucide-circle-check class="w-6 h-6 text-[#416900] shrink-0" />
                <span class="text-xs font-bold text-[#102000]">{{ session('success') }}</span>
            </div>
            <button type="button" @click="$el.parentElement.remove()" class="text-[#416900] hover:text-[#102000]">
                <x-lucide-x class="w-4 h-4 shrink-0" />
            </button>
        </div>
    @endif

    @if (session('warning'))
        <div class="p-4 rounded-2xl bg-[#ffdad6] border border-[#ffb4ab] flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-3">
                <x-lucide-triangle-alert class="w-6 h-6 text-[#ba1a1a] shrink-0" />
                <span class="text-xs font-bold text-[#ba1a1a]">{{ session('warning') }}</span>
            </div>
            <button type="button" @click="$el.parentElement.remove()" class="text-[#ba1a1a] hover:text-black">
                <x-lucide-x class="w-4 h-4 shrink-0" />
            </button>
        </div>
    @endif

    <!-- Subheader Strip -->
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl lg:text-3xl font-headline font-extrabold text-[#0b1c30] tracking-tight">
                Kelola Pengajuan Reschedule Jadwal
            </h1>
            <p class="text-sm text-[#474651] mt-1 max-w-2xl">
                Pemeriksaan ketersediaan slot lapangan dan persetujuan pengubahan jadwal reservasi pelanggan secara real-time.
            </p>
        </div>

        <button type="button" onclick="window.location.reload()"
                class="w-full sm:w-auto min-h-[44px] flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-[#dce9ff] hover:bg-[#c3c0ff] text-[#0b1c30] text-xs font-bold transition-all shadow-sm cursor-pointer">
            <x-lucide-refresh-cw class="w-4 h-4 shrink-0" />
            <span>Sinkronisasi Data</span>
        </button>
    </div>

    <!-- Panduan Singkat Alur Reschedule (3 Langkah Jelas) -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
        <div class="p-3.5 rounded-2xl bg-white border border-[#e5eeff] flex items-start gap-3">
            <span class="w-6 h-6 rounded-full bg-[#1a146b] text-[#acf847] text-xs font-black flex items-center justify-center shrink-0 mt-0.5">1</span>
            <div class="min-w-0">
                <p class="text-xs font-extrabold text-[#0b1c30]">Pilih Pengajuan di Kiri</p>
                <p class="text-[11px] text-[#474651] mt-0.5">Pelanggan mengajukan pindah jadwal dari Riwayat Booking.</p>
            </div>
        </div>
        <div class="p-3.5 rounded-2xl bg-white border border-[#e5eeff] flex items-start gap-3">
            <span class="w-6 h-6 rounded-full bg-[#1a146b] text-[#acf847] text-xs font-black flex items-center justify-center shrink-0 mt-0.5">2</span>
            <div class="min-w-0">
                <p class="text-xs font-extrabold text-[#0b1c30]">Cek Slot &amp; Selisih Tarif</p>
                <p class="text-[11px] text-[#474651] mt-0.5">Sistem otomatis memeriksa bentrok jadwal &amp; beda harga sesi.</p>
            </div>
        </div>
        <div class="p-3.5 rounded-2xl bg-white border border-[#e5eeff] flex items-start gap-3">
            <span class="w-6 h-6 rounded-full bg-[#1a146b] text-[#acf847] text-xs font-black flex items-center justify-center shrink-0 mt-0.5">3</span>
            <div class="min-w-0">
                <p class="text-xs font-extrabold text-[#0b1c30]">Setujui atau Tolak</p>
                <p class="text-[11px] text-[#474651] mt-0.5"><strong>Setujui:</strong> jadwal &amp; QR pindah. <strong>Tolak:</strong> jadwal lama tetap berlaku.</p>
            </div>
        </div>
    </div>

    <!-- Summary 4 KPI Metric Cards (Real from Database) -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <!-- Card 1: Perlu Tindakan -->
        <div class="p-3.5 sm:p-5 rounded-2xl bg-white shadow-sm border border-[#e5eeff] flex flex-col justify-between">
            <div class="flex items-center justify-between gap-1.5">
                <span class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[#474651]">PERLU TINDAKAN</span>
                <span class="px-2 py-0.5 rounded-full text-[9px] sm:text-[10px] font-extrabold bg-[#acf847] text-[#102000] shrink-0">URGENT</span>
            </div>
            <div class="flex flex-wrap items-baseline gap-1.5 sm:gap-2 mt-3">
                <span class="text-2xl sm:text-3xl font-headline font-black text-[#0b1c30]">{{ $urgentCount }}</span>
                <span class="text-[11px] sm:text-xs font-semibold text-[#474651]">Pengajuan Menunggu</span>
            </div>
        </div>

        <!-- Card 2: Disetujui Hari Ini -->
        <div class="p-3.5 sm:p-5 rounded-2xl bg-white shadow-sm border border-[#e5eeff] flex flex-col justify-between">
            <div class="flex items-center justify-between gap-1.5">
                <span class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[#474651]">DISETUJUI</span>
                <span class="w-6 h-6 rounded-lg bg-[#eff4ff] text-[#416900] flex items-center justify-center shrink-0">
                    <x-lucide-circle-check class="w-4 h-4 shrink-0" />
                </span>
            </div>
            <div class="flex flex-wrap items-baseline gap-1.5 sm:gap-2 mt-3">
                <span class="text-2xl sm:text-3xl font-headline font-black text-[#0b1c30]">{{ $approvedCount }}</span>
                <span class="text-[11px] sm:text-xs font-semibold text-[#474651]">Jadwal Diubah</span>
            </div>
            <span class="text-[10px] text-[#474651] mt-1">Total e-ticket re-issued</span>
        </div>

        <!-- Card 3: Ditolak / Bentrok -->
        <div class="p-3.5 sm:p-5 rounded-2xl bg-white shadow-sm border border-[#e5eeff] flex flex-col justify-between">
            <div class="flex items-center justify-between gap-1.5">
                <span class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[#474651]">DITOLAK</span>
                <span class="w-6 h-6 rounded-lg bg-[#ffdad6] text-[#ba1a1a] flex items-center justify-center shrink-0">
                    <x-lucide-circle-x class="w-4 h-4 shrink-0" />
                </span>
            </div>
            <div class="flex flex-wrap items-baseline gap-1.5 sm:gap-2 mt-3">
                <span class="text-2xl sm:text-3xl font-headline font-black text-[#0b1c30]">{{ $rejectedCount }}</span>
                <span class="text-[11px] sm:text-xs font-semibold text-[#474651]">Permintaan Ditolak</span>
            </div>
            <span class="text-[10px] text-[#474651] mt-1">{{ $rejectedCount }} permohonan ditolak</span>
        </div>

        <!-- Card 4: Slot Pengganti -->
        <div class="p-3.5 sm:p-5 rounded-2xl bg-white shadow-sm border border-[#e5eeff] flex flex-col justify-between">
            <div class="flex items-center justify-between gap-1.5">
                <span class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[#474651]">SLOT PENGGANTI</span>
                <span class="w-6 h-6 rounded-lg bg-[#eff4ff] text-[#416900] flex items-center justify-center shrink-0">
                    <x-lucide-calendar-check class="w-4 h-4 shrink-0" />
                </span>
            </div>
            <div class="flex flex-wrap items-baseline gap-1.5 sm:gap-2 mt-3">
                <span class="text-2xl sm:text-3xl font-headline font-black text-[#0b1c30]">{{ $totalDailySlots }}</span>
                <span class="text-[11px] sm:text-xs font-semibold text-[#474651]">Slot Siap Pakai</span>
            </div>
            <span class="text-[10px] text-[#416900] font-bold mt-1">Kapasitas harian arena</span>
        </div>
    </div>

    <!-- Filter, Search & Segment Bar -->
    <div class="bg-white p-3 rounded-2xl shadow-sm border border-[#e5eeff] flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div class="flex items-center gap-1.5 overflow-x-auto scrollbar-none pb-1 md:pb-0">
            <button type="button" @click="activeTab = 'pending'"
                    :class="activeTab === 'pending' ? 'bg-[#1a146b] text-white shadow-sm' : 'bg-[#eff4ff] text-[#474651] hover:bg-[#e5eeff]'"
                    class="px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition-all">
                Menunggu Tindakan ({{ $urgentCount }})
            </button>
            <button type="button" @click="activeTab = 'all'"
                    :class="activeTab === 'all' ? 'bg-[#1a146b] text-white shadow-sm' : 'bg-[#eff4ff] text-[#474651] hover:bg-[#e5eeff]'"
                    class="px-4 py-2 rounded-xl text-xs font-medium whitespace-nowrap transition-all">
                Semua Pengajuan ({{ $totalPengajuan }})
            </button>
            <button type="button" @click="activeTab = 'approved'"
                    :class="activeTab === 'approved' ? 'bg-[#1a146b] text-white shadow-sm' : 'bg-[#eff4ff] text-[#474651] hover:bg-[#e5eeff]'"
                    class="px-4 py-2 rounded-xl text-xs font-medium whitespace-nowrap transition-all">
                Disetujui ({{ $approvedCount }})
            </button>
            <button type="button" @click="activeTab = 'rejected'"
                    :class="activeTab === 'rejected' ? 'bg-[#1a146b] text-white shadow-sm' : 'bg-[#eff4ff] text-[#474651] hover:bg-[#e5eeff]'"
                    class="px-4 py-2 rounded-xl text-xs font-medium whitespace-nowrap transition-all">
                Ditolak ({{ $rejectedCount }})
            </button>
        </div>

        <div class="flex items-center gap-2 w-full md:w-auto">
            <div class="relative w-full md:w-64">
                <x-lucide-search class="absolute left-3 top-1/2 -translate-y-1/2 text-[#474651] w-4 h-4 shrink-0" />
                <input type="text"
                       x-model="searchQuery"
                       placeholder="Cari nama pemesan / lapangan..."
                       class="w-full pl-9 pr-3 py-2.5 md:py-1.5 rounded-xl bg-[#eff4ff] text-xs text-[#0b1c30] font-bold border border-[#e5eeff] outline-none focus:bg-white focus:ring-1 focus:ring-[#1a146b] transition-all">
            </div>
        </div>
    </div>

    <!-- Main Content Split Pane (7 cols / 5 cols) -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">

        <!-- LEFT COLUMN: Requests Queue (Real from Database) -->
        <div class="xl:col-span-7 flex flex-col gap-4">
            <div class="flex items-center justify-between px-1">
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#474651]">
                    DAFTAR ANTREAN PERMINTAAN PEMINDAHAN JADWAL (<span x-text="filteredCount">{{ $reschedules->count() }}</span>)
                </span>
                <span class="text-xs text-[#474651]">Klik kartu untuk evaluasi</span>
            </div>

            @forelse ($reschedules as $item)
                @php
                    $isItemActive = $currentReschedule && $currentReschedule->id === $item->id;
                    $itemCust = $item->jadwal?->pelanggan?->nama ?? $item->jadwal?->nama_tamu ?? 'Penyewa LapangIn';
                    $itemPhone = $item->jadwal?->pelanggan?->no_hp ?? $item->jadwal?->no_wa_tamu ?? '-';
                    $itemDp = (float) $item->jadwal?->transaksis->where('status', 'berhasil')->sum('jumlah');
                    $itemCourt = $item->jadwal?->lapangan?->nama ?? 'Lapangan Olahraga';

                    // Cek selisih jam ke jadwal awal (aturan venue minimal 24 jam sebelum kickoff)
                    $jadwalAwalDate = $item->jadwal?->tanggal;
                    $jamMulaiAwal = $item->jadwal?->jam_mulai;
                    $timeBadgeText = 'Selesai diproses';
                    $timeBadgeClass = 'text-[#474651]';
                    if ($item->status === 'diajukan' && $jadwalAwalDate && $jamMulaiAwal) {
                        $startTime = \Carbon\Carbon::parse($jadwalAwalDate->format('Y-m-d') . ' ' . substr((string) $jamMulaiAwal, 0, 5), 'Asia/Jakarta');
                        $hoursLeft = now('Asia/Jakarta')->diffInHours($startTime, false);
                        if ($hoursLeft < 0) {
                            $timeBadgeText = 'Jadwal Sudah Lewat';
                            $timeBadgeClass = 'text-[#ba1a1a]';
                        } elseif ($hoursLeft < 24) {
                            $timeBadgeText = 'Kurang dari 24 Jam';
                            $timeBadgeClass = 'text-[#ba1a1a]';
                        } else {
                            $timeBadgeText = 'Valid ≥ 24 Jam';
                            $timeBadgeClass = 'text-[#416900]';
                        }
                    }
                    $searchHaystack = strtolower($itemCust . ' ' . $itemPhone . ' ' . $itemCourt);
                @endphp
                <div x-show="(activeTab === 'all' || activeTab === '{{ $item->status === 'diajukan' ? 'pending' : ($item->status === 'disetujui' ? 'approved' : 'rejected') }}') && (!searchQuery.trim() || {{ Js::from($searchHaystack) }}.includes(searchQuery.toLowerCase().trim()))">
                    <a href="{{ route('kasir.reschedule', ['id' => $item->id]) }}"
                       @mouseenter="prefetchReschedule('{{ $item->id }}', '{{ route('kasir.reschedule', ['id' => $item->id]) }}')"
                       @click.prevent="openReschedule('{{ $item->id }}', '{{ route('kasir.reschedule', ['id' => $item->id]) }}')"
                       :class="selectedId === '{{ $item->id }}' ? 'border-[#acf847]' : 'border-[#e5eeff] hover:border-[#1a146b]'"
                       class="relative bg-white p-4 sm:p-5 rounded-2xl shadow-sm border-2 flex flex-col gap-4 transition-all block cursor-pointer">
                        <div x-show="selectedId === '{{ $item->id }}'" class="absolute left-0 top-0 bottom-0 w-2 bg-[#416900] rounded-l-2xl"></div>

                        <div class="flex flex-wrap items-center justify-between gap-2" :class="selectedId === '{{ $item->id }}' ? 'pl-2' : ''">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold {{ $item->status === 'diajukan' ? 'bg-[#acf847] text-[#102000]' : ($item->status === 'disetujui' ? 'bg-[#1a146b] text-white' : 'bg-[#ffdad6] text-[#ba1a1a]') }}">
                                {{ strtoupper($item->status === 'diajukan' ? 'Menunggu Approval' : $item->status) }}
                            </span>
                            <div class="flex flex-wrap items-center gap-1.5 sm:gap-2 text-xs text-[#474651]">
                                <x-lucide-clock class="w-4 h-4 shrink-0" />
                                <span>{{ $item->created_at ? $item->created_at->diffForHumans() : 'Baru saja' }}</span>
                                <span>•</span>
                                <span class="{{ $timeBadgeClass }} font-bold">
                                    {{ $timeBadgeText }}
                                </span>
                            </div>
                        </div>

                        <!-- Customer Identity -->
                        <div class="p-3.5 rounded-xl bg-[#eff4ff] flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 {{ $isItemActive ? 'ml-2' : '' }}">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-10 h-10 rounded-full bg-[#1a146b] text-white flex items-center justify-center font-bold text-xs shrink-0">
                                    {{ strtoupper(substr($itemCust, 0, 2)) }}
                                </div>
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="text-sm font-bold text-[#0b1c30]">{{ $itemCust }}</span>
                                        <span class="text-[10px] px-2 py-0.5 rounded bg-[#dce9ff] text-[#1a146b] font-bold shrink-0">
                                            {{ $item->jadwal?->pelanggan ? 'Member Terdaftar' : 'Tamu Walk-in' }}
                                        </span>
                                    </div>
                                    <span class="text-xs text-[#474651]">{{ $itemPhone }}</span>
                                </div>
                            </div>
                            <span class="text-xs font-bold text-[#1a146b] whitespace-nowrap shrink-0">Rp {{ number_format($itemDp, 0, ',', '.') }} (DP Masuk)</span>
                        </div>

                        <!-- Visual Comparison Grid: Semula vs Usulan Baru -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 {{ $isItemActive ? 'ml-2' : '' }}">
                            <!-- Jadwal Semula -->
                            <div class="p-3.5 rounded-xl bg-[#eff4ff] border border-[#e5eeff] flex flex-col gap-1">
                                <div class="flex items-center justify-between text-[10px] font-bold uppercase text-[#474651]">
                                    <span>JADWAL SEMULA</span>
                                    <x-lucide-history class="w-4 h-4 shrink-0" />
                                </div>
                                <span class="text-xs font-bold text-[#0b1c30]">{{ $itemCourt }}</span>
                                <span class="text-xs font-extrabold text-[#1a146b]">{{ $item->jadwal?->tanggal ? $item->jadwal->tanggal->format('d M Y') : '-' }}</span>
                                <span class="text-xs text-[#474651]">{{ substr($item->jadwal?->jam_mulai ?? '', 0, 5) }} - {{ substr($item->jadwal?->jam_selesai ?? '', 0, 5) }} WIB</span>
                                <div class="pt-2 mt-1 border-t border-[#dce9ff] flex items-center justify-between text-xs">
                                    <span class="text-[#474651]">Tarif Awal:</span>
                                    <span class="font-bold text-[#0b1c30]">Rp {{ number_format($item->jadwal?->harga_disepakati ?? 0, 0, ',', '.') }}</span>
                                </div>
                            </div>

                            <!-- Usulan Jadwal Baru -->
                            <div class="relative p-3.5 rounded-xl bg-[#dce9ff] border border-[#c3c0ff] flex flex-col gap-1 overflow-hidden">
                                <span class="text-[10px] font-bold uppercase text-[#416900]">USULAN JADWAL BARU</span>
                                <span class="text-xs font-bold text-[#0b1c30]">{{ $itemCourt }}</span>
                                <span class="text-xs font-extrabold text-[#416900]">{{ $item->tanggal_baru ? $item->tanggal_baru->format('d M Y') : '-' }}</span>
                                <span class="text-xs font-bold text-[#0b1c30]">{{ substr($item->jam_mulai_baru, 0, 5) }} - {{ substr($item->jam_selesai_baru, 0, 5) }} WIB</span>
                                <div class="pt-2 mt-1 border-t border-[#c3c0ff] flex items-center justify-between text-xs">
                                    <span class="text-[#474651]">Status:</span>
                                    <span class="font-bold text-[#1a146b]">{{ ucfirst($item->status) }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Alasan Pemohon -->
                        <div class="p-3 rounded-xl bg-[#eff4ff] flex items-start gap-2.5 {{ $isItemActive ? 'ml-2' : '' }} text-xs">
                            <x-lucide-message-circle class="w-4 h-4 text-[#1a146b] shrink-0" />
                            <div>
                                <span class="font-bold text-[#0b1c30]">Alasan Pemesan:</span>
                                <span class="text-[#474651] italic">“{{ $item->alasan_pengajuan }}”</span>
                            </div>
                        </div>
                    </a>
                </div>
            @empty
                <div class="bg-white p-8 rounded-2xl border border-[#e5eeff] text-center text-[#474651]">
                    <x-lucide-clock class="w-9 h-9 text-[#acf847] mb-2 mx-auto shrink-0" />
                    <p class="font-bold text-[#0b1c30]">Tidak ada pengajuan reschedule dalam database.</p>
                </div>
            @endforelse

            @if ($reschedules->isNotEmpty())
                <div x-show="filteredCount === 0" x-cloak class="bg-white p-8 rounded-2xl border border-[#e5eeff] text-center text-[#474651]">
                    <x-lucide-search class="w-8 h-8 text-[#1a146b]/40 mb-2 mx-auto shrink-0" />
                    <p class="text-sm font-bold text-[#0b1c30]">Tidak ada pengajuan pada filter ini</p>
                    <p class="text-xs text-[#474651] mt-1">Coba pindah tab status atau kosongkan kotak pencarian.</p>
                </div>
            @endif
        </div>

        <!-- RIGHT COLUMN: Evaluation & Decision Action Panel -->
        <div id="evaluasi-reschedule"
             class="xl:col-span-5 flex flex-col gap-4 scroll-mt-20"
             x-data="{
                 approvalNote: '',
                 setRejectPreset(reason) {
                     this.approvalNote = 'Mohon maaf permohonan reschedule ditolak karena: ' + reason;
                 }
             }">
            @if ($currentReschedule)
                <div class="bg-white rounded-2xl p-4 sm:p-6 shadow-sm border border-[#e5eeff] flex flex-col gap-5 xl:sticky xl:top-20">
                    <div class="pb-3 border-b border-[#eff4ff]">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-[#416900]">KEPUTUSAN OPERASIONAL</span>
                        <h2 class="text-lg font-headline font-extrabold text-[#0b1c30]">Evaluasi Kasir Reschedule</h2>
                        <p class="text-xs text-[#474651] mt-0.5">Pemohon: <span class="font-bold text-[#0b1c30]">{{ $custName }}</span> &middot; {{ $courtName }}</p>
                    </div>

                    <!-- Ringkasan Pindah Jadwal: Lama → Baru -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
                        <div class="p-3 rounded-xl bg-[#f8faff] border border-[#e5eeff]">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-[#474651] block">Jadwal Lama</span>
                            <p class="font-extrabold text-[#0b1c30] mt-0.5">
                                {{ $currentReschedule->jadwal?->tanggal ? $currentReschedule->jadwal->tanggal->format('d M Y') : '-' }}
                            </p>
                            <p class="text-[11px] font-mono text-[#474651]">
                                {{ substr($currentReschedule->jadwal?->jam_mulai ?? '', 0, 5) }} – {{ substr($currentReschedule->jadwal?->jam_selesai ?? '', 0, 5) }} WIB
                            </p>
                        </div>
                        <div class="p-3 rounded-xl bg-[#eaf7d8]/50 border border-[#acf847]">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-[#416900] block">Usulan Jadwal Baru</span>
                            <p class="font-extrabold text-[#102000] mt-0.5">
                                {{ $currentReschedule->tanggal_baru ? $currentReschedule->tanggal_baru->format('d M Y') : '-' }}
                            </p>
                            <p class="text-[11px] font-mono font-bold text-[#416900]">
                                {{ substr($currentReschedule->jam_mulai_baru, 0, 5) }} – {{ substr($currentReschedule->jam_selesai_baru, 0, 5) }} WIB
                            </p>
                        </div>
                    </div>

                    <!-- Green/Red Banner: Slot Availability Check from DB -->
                    @if ($isIdenticalSchedule)
                        <div class="p-4 rounded-xl bg-[#ffdad6] border border-[#ffb4ab] flex items-center gap-3">
                            <span class="w-8 h-8 rounded-full bg-[#ba1a1a] text-white flex items-center justify-center shrink-0">
                                <x-lucide-alert-circle class="w-5 h-5 font-bold shrink-0" />
                            </span>
                            <div>
                                <h3 class="text-xs font-bold text-[#ba1a1a]">Jadwal Pengganti Identik</h3>
                                <p class="text-[11px] text-[#93000a]">Tanggal dan jam usulan baru sama persis dengan jadwal semula.</p>
                            </div>
                        </div>
                    @elseif ($isTargetInPast)
                        <div class="p-4 rounded-xl bg-[#ffdad6] border border-[#ffb4ab] flex items-center gap-3">
                            <span class="w-8 h-8 rounded-full bg-[#ba1a1a] text-white flex items-center justify-center shrink-0">
                                <x-lucide-alert-circle class="w-5 h-5 font-bold shrink-0" />
                            </span>
                            <div>
                                <h3 class="text-xs font-bold text-[#ba1a1a]">Waktu Jadwal Tujuan Sudah Lewat</h3>
                                <p class="text-[11px] text-[#93000a]">Slot tujuan sudah melewati waktu saat ini sehingga tidak dapat disetujui.</p>
                            </div>
                        </div>
                    @elseif ($isSlotAvailable)
                        <div class="p-4 rounded-xl bg-[#acf847]/20 border border-[#acf847] flex items-center gap-3">
                            <span class="w-8 h-8 rounded-full bg-[#acf847] text-[#102000] flex items-center justify-center shrink-0">
                                <x-lucide-check class="w-5 h-5 font-bold shrink-0" />
                            </span>
                            <div>
                                <h3 class="text-xs font-bold text-[#102000]">Slot Pengganti Terverifikasi Kosong</h3>
                                <p class="text-[11px] text-[#416900]">Tidak ada jadwal bentrok pada tanggal &amp; jam tersebut di database.</p>
                            </div>
                        </div>
                    @else
                        <div class="p-4 rounded-xl bg-[#ffdad6] border border-[#ffb4ab] flex items-center gap-3">
                            <span class="w-8 h-8 rounded-full bg-[#ba1a1a] text-white flex items-center justify-center shrink-0">
                                <x-lucide-alert-circle class="w-5 h-5 font-bold shrink-0" />
                            </span>
                            <div>
                                <h3 class="text-xs font-bold text-[#ba1a1a]">Slot Pengganti Bentrok</h3>
                                <p class="text-[11px] text-[#93000a]">Terdapat booking lain yang sudah terkonfirmasi di rentang jam tersebut.</p>
                            </div>
                        </div>
                    @endif

                    <!-- Rate & Financial Comparison Dynamic -->
                    <div class="p-4 rounded-xl bg-[#eff4ff] border border-[#e5eeff] flex flex-col gap-2.5 text-xs">
                        <div class="flex items-center justify-between text-[#474651]">
                            <span>Tarif Sesi Semula:</span>
                            <span class="font-bold text-[#0b1c30]">Rp {{ number_format($originPrice, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex items-center justify-between text-[#474651]">
                            <span>Tarif Sesi Baru:</span>
                            <span class="font-bold text-[#0b1c30]">Rp {{ number_format($tarifSesiBaru, 0, ',', '.') }}</span>
                        </div>
                        <div class="pt-2 border-t border-[#dce9ff] flex items-center justify-between">
                            <span class="font-bold text-[#0b1c30]">Selisih Biaya:</span>
                            @if ($selisihBiaya == 0)
                                <span class="px-2 py-0.5 rounded bg-[#e5eeff] text-[#1a146b] font-black">
                                    Rp 0 (Sama Tarif)
                                </span>
                            @elseif ($selisihBiaya > 0)
                                <span class="px-2 py-0.5 rounded bg-[#ffdad6] text-[#ba1a1a] font-black">
                                    + Rp {{ number_format($selisihBiaya, 0, ',', '.') }} (Tambahan)
                                </span>
                            @else
                                <span class="px-2 py-0.5 rounded bg-[#dce9ff] text-[#416900] font-black">
                                    - Rp {{ number_format(abs($selisihBiaya), 0, ',', '.') }} (Lebih Rendah)
                                </span>
                            @endif
                        </div>
                    </div>

                    <!-- Form Keputusan (Hanya tampil jika status masih 'diajukan') -->
                    @if ($currentReschedule->status === 'diajukan')
                        <!-- Catatan Persetujuan / Penolakan -->
                        <div class="flex flex-col gap-1.5">
                            <div class="flex items-center justify-between">
                                <label class="text-xs font-bold text-[#0b1c30]">Catatan Kasir untuk Pemesan (Opsional):</label>
                                <span class="text-[10px] text-[#474651]">Tercatat pada histori</span>
                            </div>
                            <textarea x-model="approvalNote" rows="3"
                                      placeholder="Tulis catatan persetujuan atau alasan penolakan untuk pemesan..."
                                      class="w-full p-3 rounded-xl bg-[#eff4ff] text-xs text-[#0b1c30] border border-[#e5eeff] focus:bg-white focus:ring-2 focus:ring-[#acf847] outline-none transition-all"></textarea>
                        </div>

                        <!-- Opsi Cepat Jika Ingin Tolak -->
                        <div class="flex flex-col gap-2">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-[#474651]">PRESET ALASAN TOLAK:</span>
                            <div class="flex flex-wrap gap-1.5">
                                <button type="button" @click="setRejectPreset('Slot Bentrok dengan Reservasi Lain')"
                                        class="px-3 py-1.5 rounded-lg bg-[#eff4ff] hover:bg-[#ffdad6] hover:text-[#ba1a1a] text-[11px] font-semibold text-[#474651] transition-colors border border-[#e5eeff] cursor-pointer">
                                    Slot Bentrok
                                </button>
                                <button type="button" @click="setRejectPreset('Kurang dari Batas Minimal 24 Jam')"
                                        class="px-3 py-1.5 rounded-lg bg-[#eff4ff] hover:bg-[#ffdad6] hover:text-[#ba1a1a] text-[11px] font-semibold text-[#474651] transition-colors border border-[#e5eeff] cursor-pointer">
                                    &lt;24 Jam
                                </button>
                                <button type="button" @click="setRejectPreset('Pemeliharaan / Maintenance Lapangan')"
                                        class="px-3 py-1.5 rounded-lg bg-[#eff4ff] hover:bg-[#ffdad6] hover:text-[#ba1a1a] text-[11px] font-semibold text-[#474651] transition-colors border border-[#e5eeff] cursor-pointer">
                                    Maintenance
                                </button>
                            </div>
                        </div>

                        <div class="pt-2 flex flex-col gap-2.5">
                            <form method="POST" action="{{ route('kasir.reschedule.approve', $currentReschedule->id) }}">
                                @csrf
                                <input type="hidden" name="catatan" :value="approvalNote">
                                <button type="submit"
                                        @disabled(! $canApprove)
                                        class="w-full min-h-[44px] py-3.5 px-4 rounded-xl font-headline font-bold text-xs flex items-center justify-center gap-2 transition-all {{ $canApprove ? 'bg-[#1a146b] hover:bg-[#312e81] text-white shadow-md active:scale-95 cursor-pointer' : 'bg-gray-200 text-gray-500 cursor-not-allowed shadow-none' }}">
                                    <x-lucide-circle-check class="w-5 h-5 shrink-0 {{ $canApprove ? 'text-[#acf847]' : 'text-gray-400' }}" />
                                    <span>{{ $canApprove ? 'Setujui Reschedule & Re-issue E-Tiket' : 'Tidak Dapat Disetujui (Slot Bermasalah)' }}</span>
                                </button>
                            </form>

                            <form method="POST" action="{{ route('kasir.reschedule.reject', $currentReschedule->id) }}">
                                @csrf
                                <input type="hidden" name="alasan" :value="approvalNote">
                                <button type="submit"
                                        class="w-full min-h-[44px] py-2.5 px-4 rounded-xl border border-[#ba1a1a] text-[#ba1a1a] hover:bg-[#ffdad6] font-bold text-xs flex items-center justify-center gap-1.5 transition-colors cursor-pointer">
                                    <x-lucide-x class="w-4 h-4 shrink-0" />
                                    <span>Tolak Pengajuan Reschedule</span>
                                </button>
                            </form>
                        </div>
                    @else
                        <div class="p-4 rounded-xl border {{ $currentReschedule->status === 'disetujui' ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-rose-50 border-rose-200 text-rose-900' }} flex flex-col gap-1">
                            <span class="text-xs font-extrabold uppercase tracking-wider">
                                Keputusan Selesai: {{ strtoupper($currentReschedule->status) }}
                            </span>
                            @if (!empty($currentReschedule->catatan_kasir))
                                <p class="text-xs opacity-90 mt-0.5">Catatan kasir: “{{ $currentReschedule->catatan_kasir }}”</p>
                            @else
                                <p class="text-xs opacity-80">Pengajuan ini sudah diproses dan tidak memerlukan tindakan lagi.</p>
                            @endif
                        </div>
                    @endif

                    <!-- Aturan Reschedule Info Box -->
                    <div class="p-4 rounded-xl bg-[#eff4ff] border border-[#dce9ff] flex items-start gap-2.5 text-xs">
                        <x-lucide-info class="w-4 h-4 text-[#1a146b] shrink-0 mt-0.5" />
                        <div>
                            <span class="font-bold text-[#0b1c30]">Aturan Operasional Venue:</span>
                            <p class="text-[#474651] text-[11px] mt-0.5 leading-relaxed">
                                Persetujuan kasir akan memperbarui data reservasi di database PostgreSQL dan langsung menerbitkan QR Code jadwal baru kepada pelanggan.
                            </p>
                        </div>
                    </div>
                </div>
            @else
                <div class="bg-white rounded-2xl p-6 border border-[#e5eeff] text-center text-[#474651]">
                    <p class="text-sm font-bold text-[#0b1c30]">Pilih salah satu permohonan di sebelah kiri untuk melihat evaluasi.</p>
                </div>
            @endif
        </div>

    </div>
</div>
@endsection
