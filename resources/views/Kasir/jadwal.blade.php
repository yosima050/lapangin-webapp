@extends('layouts.kasir')

@section('title', 'Jadwal Lapangan & Booking Walk-in - LapangIn')

@section('content')
@php
    $activeJadwalCount = $jadwals->reject->isCancelled()->count();
    $cancelledJadwalCount = $jadwals->filter->isCancelled()->count();
    $defaultCourtObj = $lapangans->firstWhere('id', $defaultWalkinCourtId) ?? $lapangans->first();
    $defaultCourtRate = (float) ($courtSlotMaps[$defaultWalkinCourtId]['base_rate'] ?? 125000);
@endphp
<div class="w-full px-4 sm:px-6 lg:px-8 py-6 sm:py-8 flex flex-col gap-6" x-data="{
    filterCourt: {{ Js::from($selectedCourtId) }},
    customerName: '',
    whatsapp: '',
    timelineTab: 'aktif',
    courtSlotMaps: {{ Js::from($courtSlotMaps) }},
    selectedCourtId: {{ Js::from((string) ($defaultWalkinCourtId ?? '')) }},
    selectedCourtName: {{ Js::from($defaultCourtObj?->nama ?? '') }},
    selectedSlots: {{ Js::from(!empty($availableSlots[0]) ? [$availableSlots[0]] : []) }},
    ratePerHour: {{ (int) $defaultCourtRate }},

    equipmentQty: {{ Js::from($perlengkapans->mapWithKeys(fn ($item) => [$item->id => 0])) }},
    equipmentPrices: {{ Js::from($perlengkapans->mapWithKeys(fn ($item) => [$item->id => (float) $item->harga])) }},

    payType: 'full',

    get activeCourtSlots() {
        return (this.courtSlotMaps[this.selectedCourtId]?.slots) || [];
    },
    get availableCourtSlots() {
        return this.activeCourtSlots.filter(s => s.is_tersedia);
    },
    get startTime() {
        return this.selectedSlots[0] || '';
    },
    get duration() {
        return this.selectedSlots.length;
    },
    get endTime() {
        if (this.selectedSlots.length === 0) return '';
        const lastStart = this.selectedSlots[this.selectedSlots.length - 1];
        const parts = String(lastStart).split(':').map(Number);
        const h = Number.isFinite(parts[0]) ? parts[0] : 0;
        const m = Number.isFinite(parts[1]) ? parts[1] : 0;
        const endHour = h + 1;
        if (endHour === 24 && m === 0) return '24:00';
        return String(endHour % 24).padStart(2, '0') + ':' + String(m).padStart(2, '0');
    },
    get equipmentTotal() {
        return Object.keys(this.equipmentQty).reduce((total, id) => {
            return total + (Number(this.equipmentQty[id]) || 0) * Number(this.equipmentPrices[id]);
        }, 0);
    },
    get courtFee() {
        if (this.selectedSlots.length === 0) return 0;
        const court = this.courtSlotMaps[this.selectedCourtId];
        const slots = court?.slots || [];
        const baseRate = Number(court?.base_rate ?? this.ratePerHour ?? 125000);
        const primeRate = Number(court?.prime_rate ?? baseRate);

        return this.selectedSlots.reduce((total, timeKey) => {
            const exactSlot = slots.find(s => s.jam_mulai === timeKey);
            if (exactSlot) {
                return total + Number(exactSlot.harga);
            }
            const hh = parseInt(String(timeKey).split(':')[0], 10) || 0;
            return total + (hh >= 18 ? primeRate : baseRate);
        }, 0);
    },
    get effectiveHourlyRate() {
        if (this.selectedSlots.length === 0) return 0;
        return Math.round(this.courtFee / this.selectedSlots.length);
    },
    get totalFee() {
        return this.courtFee + this.equipmentTotal;
    },
    get amountToPay() {
        return this.payType === 'dp' ? this.totalFee * 0.5 : this.totalFee;
    },
    formatRupiah(val) {
        return new Intl.NumberFormat('id-ID').format(val || 0);
    },
    toMinutes(t) {
        const parts = String(t || '00:00').split(':').map(Number);
        return ((parts[0] || 0) * 60) + (parts[1] || 0);
    },
    isSlotSelected(time) {
        return this.selectedSlots.includes(time);
    },
    toggleSlot(time) {
        if (this.selectedSlots.includes(time)) {
            if (this.selectedSlots.length === 1) {
                this.selectedSlots = [];
            } else if (this.selectedSlots[0] === time) {
                this.selectedSlots = this.selectedSlots.slice(1);
            } else if (this.selectedSlots[this.selectedSlots.length - 1] === time) {
                this.selectedSlots = this.selectedSlots.slice(0, -1);
            } else {
                this.selectedSlots = [time];
            }
            return;
        }

        if (this.selectedSlots.length === 0) {
            this.selectedSlots = [time];
            return;
        }

        const clickedMin = this.toMinutes(time);
        const firstMin = this.toMinutes(this.selectedSlots[0]);
        const lastMin = this.toMinutes(this.selectedSlots[this.selectedSlots.length - 1]);
        const isContiguous = (clickedMin === firstMin - 60) || (clickedMin === lastMin + 60);

        if (isContiguous && this.selectedSlots.length < 4) {
            this.selectedSlots = [...this.selectedSlots, time].sort((a, b) => this.toMinutes(a) - this.toMinutes(b));
        } else {
            this.selectedSlots = [time];
        }
    },
    selectCourt(courtId, courtName, rate) {
        this.selectedCourtId = String(courtId);
        this.selectedCourtName = courtName;
        this.ratePerHour = rate;
        const avail = this.availableCourtSlots;
        const stillValid = this.selectedSlots.filter(t => avail.some(s => s.jam_mulai === t));
        if (stillValid.length > 0) {
            this.selectedSlots = stillValid;
        } else {
            this.selectedSlots = avail.length > 0 ? [avail[0].jam_mulai] : [];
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
            <button type="button" @click="$el.parentElement.remove()" aria-label="Tutup notifikasi" class="text-[#416900] hover:text-[#102000]">
                <x-lucide-x class="w-4 h-4 shrink-0" />
            </button>
        </div>
    @endif

    <!-- Subheader Strip -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl lg:text-3xl font-headline font-extrabold text-[#0b1c30] tracking-tight">
                Jadwal Lapangan &amp; Booking Walk-in
            </h1>
            <p class="text-sm text-[#474651] mt-1">
                Pantau ketersediaan slot per lapangan hari ini dan catat penyewa yang datang langsung ke meja kasir.
            </p>
        </div>

        <!-- Date Selector & Quick Action Button -->
        <div class="flex flex-col sm:flex-row sm:flex-wrap sm:items-center gap-2.5 sm:gap-3">
            <form method="GET" action="{{ route('kasir.jadwal') }}" class="w-full sm:w-auto flex items-center gap-2">
                <input type="hidden" name="lapangan_id" value="{{ $selectedCourtId }}">
                <div class="flex-1 sm:flex-none sm:w-48">
                    <x-admin.date-picker
                        id="kasir_filter_tanggal"
                        name="tanggal"
                        :value="$selectedDate"
                        variant="white"
                        size="sm"
                        :auto-submit="true"
                    />
                </div>
                @if ($selectedDate === now()->toDateString())
                    <span class="px-2 py-1 rounded-lg text-[10px] font-extrabold bg-[#acf847] text-[#102000] shrink-0">HARI INI</span>
                @endif
            </form>

            <button type="button" @click="document.getElementById('input-pemesan').focus(); document.getElementById('walkin-form-card').scrollIntoView({ behavior: 'smooth' });"
                    class="w-full sm:w-auto min-h-[44px] flex items-center justify-center gap-2 px-5 py-3 rounded-2xl bg-[#acf847] text-[#102000] hover:bg-[#91db2a] font-headline font-extrabold text-xs shadow-md transition-all active:scale-95 cursor-pointer">
                <x-lucide-circle-plus class="w-5 h-5 font-bold shrink-0" />
                <span>Buat Booking Walk-in</span>
            </button>
        </div>
    </div>

    <!-- Filter Bar & Occupancy Metric (Loaded from database) -->
    <div class="bg-white p-3.5 sm:p-4 rounded-2xl shadow-sm border border-[#e5eeff] flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
        <div class="flex items-center gap-2 overflow-x-auto scrollbar-none pb-1 sm:pb-0">
            <a href="{{ route('kasir.jadwal', ['tanggal' => $selectedDate, 'lapangan_id' => 'all']) }}"
               class="px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition-all {{ $selectedCourtId === 'all' ? 'bg-[#1a146b] text-white shadow-sm' : 'bg-[#eff4ff] text-[#474651] hover:bg-[#e5eeff]' }}">
                Semua Lapangan ({{ $lapangans->count() }})
            </a>
            @foreach ($lapangans as $lap)
                <a href="{{ route('kasir.jadwal', ['tanggal' => $selectedDate, 'lapangan_id' => $lap->id]) }}"
                   class="px-4 py-2 rounded-xl text-xs font-semibold whitespace-nowrap transition-all {{ $selectedCourtId == $lap->id ? 'bg-[#1a146b] text-white shadow-sm' : 'bg-[#eff4ff] text-[#474651] hover:bg-[#e5eeff]' }}">
                    {{ $lap->nama }}
                </a>
            @endforeach
        </div>

        <div class="w-full sm:w-auto flex items-center justify-between gap-3 px-4 py-2 bg-[#eff4ff] rounded-xl border border-[#dce9ff] shrink-0">
            <div class="flex flex-col">
                <span class="text-[10px] font-bold uppercase tracking-wider text-[#474651]">OKUPANSI TANGGAL INI</span>
                <span class="text-xs font-extrabold text-[#1a146b]">{{ $occupancyRate }}% Terisi ({{ $occupancyCount }}/{{ $totalDailySlots }} Slot)</span>
            </div>
            <div class="w-16 h-2 bg-[#dce9ff] rounded-full overflow-hidden">
                <div class="bg-[#acf847] h-full" style="width: {{ min(100, $occupancyRate) }}%;"></div>
            </div>
        </div>
    </div>

    <!-- Legend Bar -->
    <div class="flex flex-wrap items-center gap-x-6 gap-y-2 px-4 py-3 bg-[#eff4ff] rounded-xl text-xs text-[#474651] border border-[#dce9ff]">
        <div class="flex items-center gap-2">
            <span class="w-3 h-3 rounded-full bg-[#acf847] shadow-[0_0_8px_#acf847]"></span>
            <span class="font-medium text-[#0b1c30]">Slot Kosong / Tersedia</span>
        </div>
        <div class="flex items-center gap-2">
            <span class="w-3 h-3 rounded-full bg-[#1a146b]"></span>
            <span class="font-medium text-[#0b1c30]">Lunas / Siap Main</span>
        </div>
        <div class="flex items-center gap-2">
            <span class="w-3 h-3 rounded-full bg-[#f59e0b]"></span>
            <span class="font-medium text-[#0b1c30]">Booking DP (Perlu Pelunasan)</span>
        </div>
        <div class="flex items-center gap-2">
            <span class="w-3 h-3 rounded-full bg-[#ba1a1a]"></span>
            <span class="font-medium text-[#ba1a1a]">Dibatalkan (Slot Bebas)</span>
        </div>
        <div class="flex items-center gap-2">
            <span class="w-3 h-3 rounded-full bg-[#777682]"></span>
            <span class="font-medium text-[#474651]">Selesai Main</span>
        </div>
    </div>

    <!-- Main Workspace Split: Left Schedule Timeline (7 cols) / Right Walk-in Form (5 cols) -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">

        <!-- LEFT: Real Schedule Timeline from Database (7 cols) -->
        <div class="xl:col-span-7 flex flex-col gap-4">

            @if ($jadwals->isNotEmpty())
                <div class="flex flex-wrap items-center justify-between gap-2 bg-white px-4 py-2.5 rounded-2xl border border-[#e5eeff] shadow-2xs">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#474651]">Timeline Reservasi:</span>
                    <div class="flex items-center gap-1.5">
                        <button type="button" @click="timelineTab = 'aktif'"
                                :class="timelineTab === 'aktif' ? 'bg-[#1a146b] text-white font-bold shadow-xs' : 'bg-[#eff4ff] text-[#474651] hover:bg-[#dce9ff] font-semibold'"
                                class="px-3 py-1.5 rounded-xl text-[11px] transition cursor-pointer">
                            Aktif ({{ $activeJadwalCount }})
                        </button>
                        <button type="button" @click="timelineTab = 'dibatalkan'"
                                :class="timelineTab === 'dibatalkan' ? 'bg-[#ba1a1a] text-white font-bold shadow-xs' : 'bg-[#eff4ff] text-[#474651] hover:bg-[#ffdad6] font-semibold'"
                                class="px-3 py-1.5 rounded-xl text-[11px] transition cursor-pointer">
                            Dibatalkan ({{ $cancelledJadwalCount }})
                        </button>
                        <button type="button" @click="timelineTab = 'semua'"
                                :class="timelineTab === 'semua' ? 'bg-[#1a146b] text-white font-bold shadow-xs' : 'bg-[#eff4ff] text-[#474651] hover:bg-[#dce9ff] font-semibold'"
                                class="px-3 py-1.5 rounded-xl text-[11px] transition cursor-pointer">
                            Semua ({{ $jadwals->count() }})
                        </button>
                    </div>
                </div>
            @endif

            @forelse ($jadwals as $jadwal)
                @php
                    $isCancelled = $jadwal->isCancelled();
                    $isLunas = $jadwal->status_pembayaran === 'lunas_online' || $jadwal->status_pembayaran === 'lunas_kasir';
                    $isDp = $jadwal->status_pembayaran === 'dp_terverifikasi';
                    $dpPaid = (float) $jadwal->transaksis->where('status', 'berhasil')->sum('jumlah');
                    $sisaTagihan = max(0, (float)$jadwal->harga_disepakati - $dpPaid);
                    $namaPenyewa = $jadwal->pelanggan->nama ?? $jadwal->nama_tamu ?? 'Penyewa Terdaftar';
                @endphp
                <div x-show="timelineTab === 'semua' || (timelineTab === 'aktif' && {{ $isCancelled ? 'false' : 'true' }}) || (timelineTab === 'dibatalkan' && {{ $isCancelled ? 'true' : 'false' }})"
                     class="bg-white p-4 sm:p-5 rounded-2xl shadow-sm border {{ $isCancelled ? 'border-2 border-red-300 bg-red-50/40' : ($isDp ? 'border-2 border-[#f59e0b]/40' : 'border-[#e5eeff]') }} flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div class="flex items-start sm:items-center gap-3 sm:gap-4 min-w-0">
                        <div class="flex flex-col items-center justify-center w-20 sm:w-24 py-2 px-1 {{ $isCancelled ? 'bg-red-100 text-red-900' : 'bg-[#eff4ff]' }} rounded-xl shrink-0">
                            <span class="text-base sm:text-lg font-headline font-extrabold {{ $isCancelled ? 'text-red-700 line-through' : 'text-[#0b1c30]' }} tracking-tight">
                                {{ substr($jadwal->jam_mulai, 0, 5) }}
                            </span>
                            <span class="text-[10px] font-bold {{ $isCancelled ? 'text-red-500' : 'text-[#474651]' }} uppercase">
                                s/d {{ substr($jadwal->jam_selesai, 0, 5) }}
                            </span>
                        </div>
                        <div class="flex flex-col gap-1 min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                                @if ($isCancelled)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-[#ba1a1a] text-white">
                                        DIBATALKAN (SLOT BEBAS)
                                    </span>
                                @elseif ($isLunas)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-[#1a146b] text-white">
                                        {{ $jadwal->status_pembayaran === 'lunas_kasir' ? 'LUNAS KASIR' : 'LUNAS ONLINE' }}
                                    </span>
                                @elseif ($isDp)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-[#f59e0b] text-white">
                                        BOOKING DP 50%
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-[#dce9ff] text-[#1a146b]">
                                        DRAFT PESANAN
                                    </span>
                                @endif
                                <span class="text-xs text-[#474651]">{{ $jadwal->lapangan->nama ?? 'Lapangan' }}</span>
                            </div>
                            <h3 class="text-sm font-bold {{ $isCancelled ? 'text-red-900 line-through' : 'text-[#0b1c30]' }}">{{ $namaPenyewa }}</h3>
                            <p class="text-xs text-[#474651]">
                                {{ $jadwal->pelanggan->no_hp ?? $jadwal->no_wa_tamu ?: 'Kontak: -' }}
                            </p>
                            @if ($isCancelled)
                                <p class="text-xs font-bold text-[#ba1a1a]">
                                    Slot Dilepas • Denda: Rp {{ number_format((float) $jadwal->denda_pembatalan, 0, ',', '.') }}
                                </p>
                            @elseif ($sisaTagihan > 0)
                                <p class="text-xs font-bold text-[#ba1a1a]">Sisa Tagihan: Rp {{ number_format($sisaTagihan, 0, ',', '.') }}</p>
                            @endif
                        </div>
                    </div>

                    @if ($isCancelled)
                        <a href="{{ route('kasir.index', ['code' => $jadwal->kode_qr ?? $jadwal->id]) }}"
                           class="w-full md:w-auto min-h-[44px] px-4 py-2.5 rounded-xl bg-red-100 hover:bg-red-200 text-red-800 text-xs font-bold transition-colors shrink-0 flex items-center justify-center gap-1.5 border border-red-300">
                            <x-lucide-circle-x class="w-4 h-4 shrink-0" />
                            <span>Dibatalkan (Slot Bebas)</span>
                        </a>
                    @elseif ($sisaTagihan > 0)
                        <a href="{{ route('kasir.index', ['code' => $jadwal->kode_qr ?? $jadwal->id]) }}"
                           class="w-full md:w-auto min-h-[44px] px-4 py-2.5 rounded-xl bg-[#f59e0b] hover:bg-[#d97706] text-white text-xs font-extrabold transition-all shadow-sm shrink-0 flex items-center justify-center gap-1.5">
                            <x-lucide-banknote class="w-4 h-4 shrink-0" />
                            <span>Proses Pelunasan Kasir</span>
                        </a>
                    @else
                        <a href="{{ route('kasir.index', ['code' => $jadwal->kode_qr ?? $jadwal->id]) }}"
                           class="w-full md:w-auto min-h-[44px] px-4 py-2.5 rounded-xl bg-[#eff4ff] hover:bg-[#dce9ff] text-[#0b1c30] text-xs font-bold transition-colors shrink-0 flex items-center justify-center gap-1.5 border border-[#dce9ff]">
                            <x-lucide-receipt class="w-4 h-4 shrink-0" />
                            <span>Lihat Detail Tiket</span>
                        </a>
                    @endif
                </div>
            @empty
                <div class="bg-white p-8 rounded-2xl border border-[#e5eeff] text-center text-[#474651]">
                    <x-lucide-calendar-check class="w-9 h-9 text-[#acf847] mb-2 shrink-0" />
                    <p class="font-bold text-[#0b1c30]">Belum ada jadwal booking pada tanggal ini.</p>
                    <p class="text-xs text-[#474651] mt-1">Gunakan formulir di samping untuk membuat booking walk-in baru langsung di meja kasir.</p>
                </div>
            @endforelse

            <!-- Dynamic Available Slots Pickers from JadwalService -->
            <div class="mt-2 flex flex-col gap-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#474651]">
                        SLOT KOSONG TERSEDIA (<span class="text-[#1a146b]" x-text="selectedCourtName"></span>) &middot; Klik 1–4 jam berurutan:
                    </span>
                    <span class="text-[11px] font-bold text-[#416900] shrink-0" x-text="availableCourtSlots.length + ' Slot'"></span>
                </div>
                <div x-show="availableCourtSlots.length > 0" class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                    <template x-for="slot in availableCourtSlots" :key="slot.jam_mulai">
                        <button type="button"
                                @click="toggleSlot(slot.jam_mulai)"
                                :class="isSlotSelected(slot.jam_mulai) ? 'bg-[#1a146b] text-white border-[#1a146b] shadow-md' : 'bg-white hover:bg-[#acf847]/20 border-[#e5eeff] hover:border-[#acf847] text-[#0b1c30]'"
                                class="p-3 rounded-xl border text-left transition-all group cursor-pointer shadow-xs">
                            <span class="text-[10px] font-bold block"
                                  :class="isSlotSelected(slot.jam_mulai) ? 'text-[#acf847]' : 'text-[#416900]'"
                                  x-text="isSlotSelected(slot.jam_mulai) ? '✓ DIPILIH' : 'TERSEDIA'"></span>
                            <span class="text-sm font-headline font-black block" x-text="slot.jam_mulai + ' – ' + slot.jam_selesai"></span>
                            <span class="text-[10px] block mt-0.5"
                                  :class="isSlotSelected(slot.jam_mulai) ? 'text-white/85' : 'text-[#474651]'"
                                  x-text="'Rp ' + formatRupiah(slot.harga) + '/jam'"></span>
                        </button>
                    </template>
                </div>
                <div x-show="availableCourtSlots.length === 0" x-cloak class="p-4 rounded-xl bg-white border border-[#e5eeff] text-xs text-[#474651]">
                    Tidak ada slot tersisa yang belum lewat atau masih kosong untuk lapangan ini pada tanggal terpilih.
                </div>
            </div>

        </div>

        <!-- RIGHT: Real Form Booking Tamu Walk-in (5 cols) -->
        <div class="xl:col-span-5 scroll-mt-20" id="walkin-form-card">
            <div class="bg-white rounded-2xl p-4 sm:p-6 shadow-sm border border-[#e5eeff] flex flex-col gap-5 xl:sticky xl:top-20">
                <div class="flex items-start gap-3 pb-3 border-b border-[#eff4ff]">
                    <div class="w-10 h-10 rounded-xl bg-[#eff4ff] flex items-center justify-center text-[#1a146b] shrink-0">
                        <x-lucide-receipt-text class="w-6 h-6 shrink-0" />
                    </div>
                    <div>
                        <h2 class="text-base font-bold text-[#0b1c30] leading-tight">Form Booking Tamu Walk-in</h2>
                        <p class="text-xs text-[#474651]">Input Langsung dari Meja Resepsionis ke PostgreSQL</p>
                    </div>
                </div>

                @php
                    $isPastSelectedDate = $selectedDate < \Carbon\Carbon::now('Asia/Jakarta')->toDateString();
                @endphp

                @if ($isPastSelectedDate)
                    <div class="p-5 rounded-2xl bg-amber-50 border border-amber-200 text-amber-950 flex flex-col gap-3">
                        <div class="flex items-start gap-2.5">
                            <x-lucide-calendar-x class="w-5 h-5 text-amber-700 shrink-0 mt-0.5" />
                            <div>
                                <h3 class="text-xs font-extrabold uppercase tracking-wider text-amber-900">
                                    Booking Walk-in Dinonaktifkan
                                </h3>
                                <p class="text-xs text-amber-800 mt-1 leading-relaxed">
                                    Tanggal <strong>{{ \Carbon\Carbon::parse($selectedDate)->translatedFormat('d M Y') }}</strong> sudah lewat. Pemesanan walk-in hanya dapat dibuat untuk hari ini atau tanggal mendatang.
                                </p>
                            </div>
                        </div>
                        <a href="{{ route('kasir.jadwal', ['tanggal' => \Carbon\Carbon::now('Asia/Jakarta')->toDateString()]) }}"
                           class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-[#1a146b] hover:bg-[#312e81] text-white text-xs font-bold transition shadow-xs">
                            <x-lucide-calendar-check class="w-4 h-4 text-[#acf847] shrink-0" />
                            <span>Kembali ke Jadwal Hari Ini</span>
                        </a>
                    </div>
                @else
                <form method="POST" action="{{ route('kasir.walkin.store') }}" class="flex flex-col gap-4">
                    @csrf
                    <input type="hidden" name="tanggal" value="{{ $selectedDate }}">
                    <input type="hidden" name="jam_mulai" :value="startTime">
                    <input type="hidden" name="durasi" :value="duration">
                    <input type="hidden" name="payType" :value="payType">

                    <!-- Nama Pemesan / Tim -->
                    <div class="flex flex-col gap-1.5">
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-bold text-[#0b1c30]">Nama Pemesan / Tim *</label>
                            <span class="text-[10px] text-[#474651]">Wajib diisi</span>
                        </div>
                        <div class="relative">
                            <x-lucide-users class="absolute left-3.5 top-1/2 -translate-y-1/2 text-[#474651] w-5 h-5 shrink-0" />
                            <input type="text" name="nama_tamu" id="input-pemesan" x-model="customerName" required
                                   placeholder="Contoh: Spartan Futsal Club"
                                   class="w-full pl-10 pr-4 py-2.5 rounded-xl bg-[#eff4ff] text-[#0b1c30] text-xs font-semibold border border-[#e5eeff] focus:bg-white focus:ring-2 focus:ring-[#acf847] outline-none transition-all">
                        </div>
                    </div>

                    <!-- No WhatsApp Pemesan -->
                    <div class="flex flex-col gap-1.5">
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-bold text-[#0b1c30]">No. WhatsApp Pemesan *</label>
                            <span class="text-[10px] text-[#474651]">Konfirmasi struk digital</span>
                        </div>
                        <div class="relative">
                            <x-lucide-message-circle class="absolute left-3.5 top-1/2 -translate-y-1/2 text-[#474651] w-5 h-5 shrink-0" />
                            <input type="tel" name="no_wa_tamu" x-model="whatsapp" required
                                   placeholder="0812xxxxxxx"
                                   class="w-full pl-10 pr-4 py-2.5 rounded-xl bg-[#eff4ff] text-[#0b1c30] text-xs font-semibold border border-[#e5eeff] focus:bg-white focus:ring-2 focus:ring-[#acf847] outline-none transition-all">
                        </div>
                    </div>

                    <!-- Pilihan Lapangan (Custom Dropdown LapangIn) -->
                    @php
                        $walkinCourts = $lapangans->map(function ($lap) use ($courtSlotMaps) {
                            $courtRate = (int) ($courtSlotMaps[(string) $lap->id]['base_rate'] ?? 125000);
                            return [
                                'id' => (string) $lap->id,
                                'nama' => $lap->nama,
                                'rate' => $courtRate,
                                'label' => $lap->nama . ' - Rp ' . number_format($courtRate, 0, ',', '.') . '/jam',
                            ];
                        })->values()->all();
                    @endphp
                    <div class="flex flex-col gap-1.5 relative" x-data="{ courtOpen: false, courts: {{ Js::from($walkinCourts) }} }" @click.outside="courtOpen = false" @keydown.escape.window="courtOpen = false">
                        <label for="walkin_lapangan_id" class="text-xs font-bold text-[#0b1c30]">Pilihan Lapangan</label>
                        <input type="hidden" id="walkin_lapangan_id" name="lapangan_id" :value="selectedCourtId">
                        <button type="button"
                                @click="courtOpen = !courtOpen"
                                :aria-expanded="courtOpen"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-[#eff4ff] border border-[#dce9ff] hover:border-[#1a146b] text-[#0b1c30] text-xs font-semibold flex items-center justify-between gap-2 transition cursor-pointer text-left">
                            <span class="truncate" x-text="(courts.find(c => String(c.id) === String(selectedCourtId))?.label) || selectedCourtName || 'Pilih Lapangan'"></span>
                            <span class="text-[#474651] transition-transform duration-150 shrink-0" :class="courtOpen ? 'rotate-180 text-[#1a146b]' : ''">
                                <x-lucide-chevron-down class="w-4 h-4" />
                            </span>
                        </button>
                        <div x-show="courtOpen"
                             x-cloak
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                             class="absolute left-0 right-0 top-full mt-1.5 rounded-2xl bg-white border border-[#e5eeff] shadow-2xl py-1.5 z-50 max-h-56 overflow-y-auto scrollbar-none">
                            <template x-for="c in courts" :key="c.id">
                                <button type="button"
                                        @click="selectCourt(c.id, c.nama, c.rate); courtOpen = false"
                                        class="w-full px-3.5 py-2 text-left text-xs font-semibold flex items-center justify-between gap-2 transition cursor-pointer"
                                        :class="String(selectedCourtId) === String(c.id) ? 'bg-[#1a146b] text-white font-bold' : 'text-[#0b1c30] hover:bg-[#eff4ff] hover:text-[#1a146b]'">
                                    <span class="truncate" x-text="c.label"></span>
                                    <span x-show="String(selectedCourtId) === String(c.id)" class="text-[#acf847] shrink-0">
                                        <x-lucide-check class="w-3.5 h-3.5" />
                                    </span>
                                </button>
                            </template>
                        </div>
                    </div>

                    <!-- Ringkasan Slot Jam Dipilih (Multi-Pilih dari Kartu Kiri) -->
                    <div class="flex flex-col gap-1.5">
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-bold text-[#0b1c30]">Jadwal Jam Dipilih *</label>
                            <button type="button"
                                    x-show="selectedSlots.length > 0"
                                    @click="selectedSlots = []"
                                    class="text-[11px] font-bold text-rose-600 hover:underline cursor-pointer">
                                Reset Slot
                            </button>
                        </div>
                        <div x-show="selectedSlots.length > 0"
                             class="px-3.5 py-2.5 rounded-xl bg-[#eff4ff] border border-[#dce9ff] flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                <x-lucide-clock class="w-4 h-4 text-[#1a146b] shrink-0" />
                                <span class="text-xs font-mono font-extrabold text-[#0b1c30]" x-text="startTime + ' – ' + endTime + ' WIB'"></span>
                            </div>
                            <span class="px-2 py-0.5 rounded-lg bg-[#1a146b] text-[#acf847] text-[10px] font-extrabold shrink-0"
                                  x-text="duration + ' Jam'"></span>
                        </div>
                        <div x-show="selectedSlots.length === 0" x-cloak
                             class="px-3.5 py-2.5 rounded-xl border border-dashed border-[#c7d7ff] bg-[#f8faff] text-xs text-[#474651]">
                            Klik 1 sampai 4 kartu slot jam berurutan di sebelah kiri.
                        </div>
                    </div>

                     <!-- Pilihan Perlengkapan Tambahan -->
                    <div class="flex flex-col gap-3">
                        <label class="text-xs font-bold text-[#0b1c30]">
                            Perlengkapan Tambahan (Opsional)
                        </label>

                        @forelse ($perlengkapans as $perlengkapan)
                            <div class="flex items-center justify-between gap-3 rounded-xl border border-[#e5eeff] p-3">
                                <div class="flex flex-col gap-1">
                                    <span class="text-xs font-bold text-[#0b1c30]">
                                        {{ $perlengkapan->nama }}
                                    </span>
                                    <span class="text-[10px] text-[#474651]">
                                        Rp {{ number_format($perlengkapan->harga, 0, ',', '.') }} / unit
                                    </span>
                                </div>

                                <div class="flex items-center gap-2">
                                    <label for="perlengkapan_{{ $perlengkapan->id }}"
                                           class="text-[10px] text-[#474651]">
                                        Jumlah
                                    </label>
                                    <input
                                    type="number"
                                    id="perlengkapan_{{ $perlengkapan->id }}"
                                    name="perlengkapan[{{ $perlengkapan->id }}]"
                                    min="0"
                                    max="20"
                                    value="0"
                                    x-model.number="equipmentQty['{{ $perlengkapan->id }}']"
                                   class="w-20 min-h-[40px] rounded-lg border border-[#dce9ff] bg-[#eff4ff] px-2 py-2 text-xs text-center font-bold"
                                    >
                            </div>
                            </div>
                        @empty
                            <p class="rounded-xl bg-[#eff4ff] p-3 text-xs text-[#474651]">
                                Belum ada perlengkapan aktif.
                            </p>
                        @endforelse
                    </div>

                    <!-- Pilihan Pembayaran Langsung -->
                    <div class="flex flex-col gap-2">
                        <label class="text-xs font-bold text-[#0b1c30]">Pilihan Pembayaran di Kasir</label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <label class="flex items-start gap-2.5 p-3 rounded-xl border border-[#e5eeff] cursor-pointer transition-all"
                                   :class="payType === 'full' ? 'bg-[#eff4ff] border-[#1a146b]' : 'bg-white'">
                                <input type="radio" value="full" x-model="payType" class="mt-0.5 text-[#1a146b]">
                                <div>
                                    <p class="text-xs font-bold text-[#0b1c30]">Bayar Lunas (100%)</p>
                                    <p class="text-[10px] text-[#474651]">Langsung beres di kasir</p>
                                </div>
                            </label>
                            <label class="flex items-start gap-2.5 p-3 rounded-xl border border-[#e5eeff] cursor-pointer transition-all"
                                   :class="payType === 'dp' ? 'bg-[#eff4ff] border-[#1a146b]' : 'bg-white'">
                                <input type="radio" value="dp" x-model="payType" class="mt-0.5 text-[#1a146b]">
                                <div>
                                    <p class="text-xs font-bold text-[#0b1c30]">Bayar DP 50%</p>
                                    <p class="text-[10px] text-[#474651]">Sisa dilunasi sebelum main</p>
                                </div>
                            </label>
                        </div>
                    </div>
<!-- Cost Summary Box -->
<div class="rounded-xl border border-[#dce9ff] bg-[#eff4ff] p-4 flex flex-col gap-3">

    <div class="flex items-center justify-between gap-2 pb-2 border-b border-[#dce9ff] text-[11px] font-bold text-[#1a146b]">
        <span class="truncate" x-text="selectedCourtName || 'Lapangan'"></span>
        <span class="font-mono shrink-0" x-text="startTime + ' – ' + endTime + ' WIB'"></span>
    </div>

    <!-- Biaya Sewa Lapangan -->
    <div class="flex items-center justify-between gap-3 text-xs text-[#474651]">
        <span>
            Biaya Sewa Lapangan
            (<span x-text="duration"></span> Jam × Rp <span x-text="formatRupiah(effectiveHourlyRate)"></span>)
        </span>
        <span class="shrink-0 font-bold text-[#0b1c30]">
            Rp <span x-text="formatRupiah(courtFee)"></span>
        </span>
    </div>

    <!-- Biaya Perlengkapan -->
    <div class="flex items-center justify-between gap-3 text-xs text-[#474651]">
        <span>Biaya Perlengkapan</span>
        <span class="shrink-0 font-bold text-[#0b1c30]">
            Rp <span x-text="formatRupiah(equipmentTotal)"></span>
        </span>
    </div>

    <!-- Total Tagihan -->
    <div class="border-t border-[#dce9ff] pt-3 flex items-center justify-between gap-3">
        <span class="text-sm font-extrabold text-[#0b1c30]">
            Total Tagihan
        </span>
        <span class="shrink-0 text-base font-black text-[#1a146b]">
            Rp <span x-text="formatRupiah(totalFee)"></span>
        </span>
    </div>

    <!-- Nominal Pembayaran -->
    <div class="border-t border-[#dce9ff] pt-3 flex items-center justify-between gap-3">
        <div>
            <p class="text-[10px] font-bold uppercase tracking-wider text-[#1a146b]">
                Nominal Pembayaran di Kasir
            </p>
            <p
                class="mt-1 text-[10px] font-semibold text-[#416900]"
                x-text="payType === 'full'
                    ? '(Pelunasan Penuh 100%)'
                    : '(DP 50% di Meja Kasir)'"
            ></p>
        </div>

        <span class="shrink-0 text-xl font-black text-[#1a146b]">
            Rp <span x-text="formatRupiah(amountToPay)"></span>
        </span>
    </div>

</div>
                    <!-- CTA Submit Button -->
                    <button type="submit"
                            :disabled="selectedSlots.length === 0"
                            :class="selectedSlots.length === 0 ? 'bg-slate-200 text-slate-500 cursor-not-allowed shadow-none' : 'bg-[#1a146b] hover:bg-[#312e81] text-white shadow-md active:scale-[0.99] cursor-pointer'"
                            class="w-full min-h-[44px] py-3.5 px-5 rounded-xl font-headline font-bold text-xs flex items-center justify-center gap-2 transition-all">
                        <x-lucide-circle-check class="w-5 h-5 shrink-0" />
                        <span x-text="selectedSlots.length === 0 ? 'Pilih Slot Jam Terlebih Dahulu' : 'Simpan Booking Walk-in ke Database'">Simpan Booking Walk-in ke Database</span>
                    </button>
                </form>
                @endif
            </div>
        </div>

    </div>
</div>
@endsection
