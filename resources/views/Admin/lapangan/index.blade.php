@extends('layouts.admin')

@section('title', 'Master Data Lapangan & Tarif Sewa - Admin LapangIn')

@section('content')
<div class="w-full px-4 sm:px-6 lg:px-8 py-6 sm:py-8 flex flex-col gap-6" x-data="{
    drawerOpen: false,
    selectedCourtId: '',
    selectedCourt: '',
    selectedJamBuka: '07:00',
    selectedJamTutup: '23:00',
    offPeakRate: '',
    primeRate: '',
    weekendRate: '',
    weekendPrimeRate: '',
    formatRupiah(val) {
        const digits = String(val ?? '').replace(/\D+/g, '').replace(/^0+(?=\d)/, '');
        return digits ? digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.') : '';
    },
    parseRupiah(val) {
        const s = String(val ?? '').trim().replace(/,\d{1,2}$/, '');
        return s.replace(/\D+/g, '').replace(/^0+(?=\d)/, '').slice(0, 10);
    },
    toMinutes(t, isEnd = false) {
        if (!t) return 0;
        const s = String(t).slice(0, 5);
        if (isEnd && (s === '00:00' || s === '24:00')) return 1440;
        const parts = s.split(':').map(Number);
        return ((parts[0] || 0) * 60) + (parts[1] || 0);
    },
    get canSplitNight() {
        return this.toMinutes(this.selectedJamBuka, false) < 1080 && this.toMinutes(this.selectedJamTutup, true) > 1080;
    },
    get isNightOnly() {
        return this.toMinutes(this.selectedJamBuka, false) >= 1080;
    },
    get primaryRangeLabel() {
        const start = this.selectedJamBuka || '07:00';
        const end = this.selectedJamTutup || '23:00';
        if (this.canSplitNight) return 'Reguler (' + start + ' – 18:00)';
        if (this.isNightOnly) return 'Malam (' + start + ' – ' + end + ')';
        return 'Operasional (' + start + ' – ' + end + ')';
    },
    get nightRangeLabel() {
        return 'Malam (18:00 – ' + (this.selectedJamTutup || '23:00') + ')';
    },
    openDrawer(courtId, courtName, offPeak, prime, weekend, weekendPrime, jamBuka = '07:00', jamTutup = '23:00') {
        this.selectedCourtId = courtId;
        this.selectedCourt = courtName;
        this.offPeakRate = String(Math.round(Number(offPeak) || 0));
        this.primeRate = String(Math.round(Number(prime) || 0));
        this.weekendRate = String(Math.round(Number(weekend) || 0));
        this.weekendPrimeRate = String(Math.round(Number(weekendPrime) || 0));
        this.selectedJamBuka = jamBuka || '07:00';
        this.selectedJamTutup = jamTutup || '23:00';
        this.drawerOpen = true;
    }
}">
    <!-- Top Context Header Bar -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl lg:text-3xl font-headline font-extrabold text-[#0b1c30] tracking-tight">
                Daftar Lapangan Olahraga &amp; Master Tarif Sewa
            </h1>
            <p class="text-xs lg:text-sm text-[#474651] mt-0.5 max-w-2xl">
                Konfigurasi spesifikasi arena, skema harga bertingkat, dan sinkronisasi otomatis ke sistem reservasi publik LapangIn.
            </p>
        </div>

        <div class="flex items-center gap-3">
            <a href="{{ route('admin.lapangan.create') }}"
               class="flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#1a146b] hover:bg-[#312e81] text-white font-headline font-bold text-xs shadow-md transition-all">
                <x-lucide-circle-plus class="w-4 h-4 text-[#acf847] shrink-0" />
                <span>Tambah Lapangan Baru</span>
            </a>
        </div>
    </div>

    {{-- Notifikasi --}}
    @if (session('success'))
        <div class="p-4 rounded-xl bg-green-50 border border-green-200 text-green-800 flex items-center gap-2 text-sm font-semibold">
            <x-lucide-circle-check class="w-5 h-5 text-green-600 shrink-0" />
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm">
            <p class="font-bold mb-1">Periksa kembali data tarif:</p>
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Summary KPI Section (3 Cards) -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <!-- Card 1: Total Lapangan Aktif -->
        <div class="p-5 rounded-2xl bg-white shadow-sm border border-[#e5eeff] flex items-start justify-between relative overflow-hidden group hover:shadow-md transition-all">
            <div class="flex flex-col z-10">
                <span class="text-[11px] uppercase font-bold tracking-wider text-[#474651]">TOTAL LAPANGAN AKTIF</span>
                <div class="flex items-baseline gap-2 mt-2">
                    <span class="text-3xl font-headline font-black text-[#0b1c30]">{{ $activeLapanganCount }}</span>
                    <span class="text-xs font-semibold text-[#416900]">Siap Sewa</span>
                </div>
                <div class="flex items-center gap-1.5 mt-3 text-[11px] text-[#474651]">
                    <x-lucide-circle-check class="w-4 h-4 text-[#416900] shrink-0" />
                    <span>{{ $inactiveLapanganCount }} nonaktif dari {{ $totalLapangan }} total lapangan</span>
                </div>
            </div>
            <x-lucide-dribbble class="w-7 h-7 text-[#416900] shrink-0" />
        </div>

        <!-- Card 2: Tarif Dasar Rata-Rata -->
        <div class="p-5 rounded-2xl bg-white shadow-sm border border-[#e5eeff] flex items-start justify-between relative overflow-hidden group hover:shadow-md transition-all">
            <div class="flex flex-col z-10">
                <span class="text-[11px] uppercase font-bold tracking-wider text-[#474651]">TARIF DASAR RATA-RATA</span>
                <div class="flex items-baseline gap-2 mt-2">
                    <span class="text-2xl font-headline font-black text-[#0b1c30]">Rp {{ number_format($averageRate ?? 150000, 0, ',', '.') }}</span>
                    <span class="text-xs text-[#474651]">/jam</span>
                </div>
                <div class="flex items-center gap-1.5 mt-3 text-[11px] text-[#474651]">
                    <x-lucide-trending-up class="w-4 h-4 text-[#1a146b] shrink-0" />
                    <span>Rentang aktif Rp {{ number_format(($minRate ?? 60000) / 1000, 0) }}rb – Rp {{ number_format(($maxRate ?? 200000) / 1000, 0) }}rb/jam</span>
                </div>
            </div>
            <x-lucide-banknote class="w-7 h-7 text-[#1a146b] shrink-0" />
        </div>

        <!-- Card 3: Status Operasional -->
        @php
            $nowWibTime = \Carbon\Carbon::now('Asia/Jakarta')->format('H:i');
            $isVenueOpen = $activeLapanganCount > 0 && $nowWibTime >= $minJamBuka && ($maxJamTutup === '24:00' || $nowWibTime < $maxJamTutup);
        @endphp
        <div class="p-5 rounded-2xl bg-white shadow-sm border border-[#e5eeff] flex items-start justify-between relative overflow-hidden group hover:shadow-md transition-all">
            <div class="flex flex-col z-10">
                <span class="text-[11px] uppercase font-bold tracking-wider text-[#474651]">STATUS OPERASIONAL</span>
                <div class="flex items-center gap-2 mt-2">
                    @if ($isVenueOpen)
                        <span class="px-2.5 py-1 rounded-full bg-[#acf847] text-[#102000] text-xs font-bold uppercase tracking-wider flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-[#416900]"></span>
                            Buka Sekarang
                        </span>
                    @else
                        <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 text-xs font-bold uppercase tracking-wider flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-slate-500"></span>
                            Tutup
                        </span>
                    @endif
                </div>
                <div class="flex items-center gap-1.5 mt-3 text-[11px] text-[#474651]">
                    <x-lucide-clock class="w-4 h-4 shrink-0" />
                    <span>Jam operasional {{ $minJamBuka }} – {{ $maxJamTutup }} WIB</span>
                </div>
            </div>
            <x-lucide-store class="w-7 h-7 text-[#1a146b] shrink-0" />
        </div>
    </div>

    <!-- Search & Filter Bar -->
    @php
        $kategoriOptions = collect([['value' => '', 'label' => 'Semua Kategori']])
            ->merge(collect($kategoris ?? [])->map(fn ($kat) => ['value' => $kat, 'label' => ucfirst($kat)]))
            ->values()
            ->all();
        $statusOptions = [
            ['value' => '', 'label' => 'Semua Status'],
            ['value' => 'aktif', 'label' => 'Aktif'],
            ['value' => 'nonaktif', 'label' => 'Nonaktif'],
        ];
    @endphp
    <form method="GET" action="{{ route('admin.lapangan.index') }}"
          class="bg-white rounded-2xl p-4 shadow-sm border border-[#e5eeff] flex flex-col md:flex-row md:items-center gap-3">
        <div class="relative flex-1">
            <x-lucide-search class="w-4 h-4 text-[#474651] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
            <input type="text"
                   name="q"
                   value="{{ $search ?? '' }}"
                   placeholder="Cari nama lapangan, cabang olahraga, atau fasilitas..."
                   class="w-full pl-10 pr-4 py-2 rounded-xl bg-[#f8faff] border border-[#dce9ff] text-xs font-medium text-[#0b1c30] placeholder:text-[#474651]/70 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#1a146b]/25 focus:border-[#1a146b]">
        </div>

        <div class="flex flex-wrap sm:flex-nowrap items-center gap-2.5">
            <div class="w-full sm:w-44">
                <x-admin.select
                    id="lapangan_kategori_filter"
                    name="kategori"
                    :value="$kategoriFilter ?? ''"
                    :options="$kategoriOptions"
                    placeholder="Semua Kategori"
                    variant="white"
                    size="sm"
                    :submit-on-change="true"
                />
            </div>

            <div class="w-full sm:w-40">
                <x-admin.select
                    id="lapangan_status_filter"
                    name="status"
                    :value="$statusFilter ?? ''"
                    :options="$statusOptions"
                    placeholder="Semua Status"
                    variant="white"
                    size="sm"
                    :submit-on-change="true"
                />
            </div>

            <button type="submit"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#1a146b] hover:bg-[#312e81] text-white text-xs font-bold shadow-xs transition cursor-pointer shrink-0">
                <x-lucide-search class="w-3.5 h-3.5 shrink-0" />
                <span>Cari</span>
            </button>

            @if (!empty($search) || !empty($kategoriFilter) || !empty($statusFilter))
                <a href="{{ route('admin.lapangan.index') }}"
                   class="inline-flex items-center gap-1 px-3 py-2 rounded-xl border border-[#dce9ff] bg-[#eff4ff] hover:bg-[#dce9ff] text-[#1a146b] text-xs font-bold transition shrink-0">
                    <x-lucide-rotate-ccw class="w-3.5 h-3.5 shrink-0" />
                    <span>Reset</span>
                </a>
            @endif
        </div>
    </form>

    <!-- Lapangan Card Stack -->
    <div class="flex flex-col gap-5">
        @forelse ($lapangans as $index => $lapangan)
            @php
                $weekdayMasters = $lapangan->hargaMasters->whereNull('tanggal_khusus')->where('jenis_hari', 'weekday');
                $weekdayOffPeak = $weekdayMasters->filter(fn($hm) => empty($hm->jam_mulai) || substr($hm->jam_mulai, 0, 2) < '18')->first()?->harga
                    ?? $weekdayMasters->first()?->harga
                    ?? 120000;
                $weekdayPrime = $weekdayMasters->filter(fn($hm) => !empty($hm->jam_mulai) && substr($hm->jam_mulai, 0, 2) >= '18')->first()?->harga
                    ?? $weekdayOffPeak;

                $weekendMasters = $lapangan->hargaMasters->whereNull('tanggal_khusus')->where('jenis_hari', 'weekend');
                $weekendRate = $weekendMasters->filter(fn($hm) => empty($hm->jam_mulai) || substr($hm->jam_mulai, 0, 2) < '18')->first()?->harga
                    ?? $weekendMasters->first()?->harga
                    ?? 175000;
                $weekendPrime = $weekendMasters->filter(fn($hm) => !empty($hm->jam_mulai) && substr($hm->jam_mulai, 0, 2) >= '18')->first()?->harga
                    ?? $weekendRate;

                $jamBukaShort = substr((string) ($lapangan->jam_buka ?? '07:00'), 0, 5);
                $jamTutupShort = substr((string) ($lapangan->jam_tutup ?? '23:00'), 0, 5);
                $bukaParts = explode(':', $jamBukaShort);
                $bukaMin = ((int) ($bukaParts[0] ?? 0) * 60) + (int) ($bukaParts[1] ?? 0);
                $tutupParts = explode(':', $jamTutupShort);
                $tutupMin = in_array($jamTutupShort, ['00:00', '24:00'], true)
                    ? 1440
                    : (((int) ($tutupParts[0] ?? 0) * 60) + (int) ($tutupParts[1] ?? 0));
                $canSplitNight = $bukaMin < 1080 && $tutupMin > 1080;
                $isNightOnly = $bukaMin >= 1080;
                $primaryLabel = $canSplitNight
                    ? "Reguler ({$jamBukaShort} – 18:00):"
                    : ($isNightOnly ? "Malam ({$jamBukaShort} – {$jamTutupShort}):" : "Operasional ({$jamBukaShort} – {$jamTutupShort}):");
                $nightLabel = "Malam (18:00 – {$jamTutupShort}):";
            @endphp
            <div class="bg-white rounded-2xl p-6 shadow-sm border border-[#e5eeff] hover:shadow-md transition-all flex flex-col lg:flex-row gap-6 items-start">
                <!-- Media Pane with Badge -->
                <div class="relative w-full lg:w-72 h-48 rounded-2xl overflow-hidden bg-gray-900 shrink-0">
                    <img src="{{ $lapangan->foto_url }}" alt="{{ $lapangan->nama }}"
                         loading="lazy" decoding="async"
                         onerror="this.onerror=null; this.src='https://ui-avatars.com/api/?name={{ urlencode($lapangan->nama) }}&background=1a146b&color=acf847&size=512';"
                         class="w-full h-full object-cover">
                    <div class="absolute inset-0 bg-gradient-to-t from-black/60 via-transparent to-black/20"></div>

                    <div class="absolute top-3 left-3 px-2.5 py-1 rounded-md bg-[#1a146b]/90 backdrop-blur-md text-[#acf847] text-[10px] font-extrabold uppercase tracking-wider">
                        {{ strtoupper($lapangan->kategori) }}
                    </div>
                </div>

                <!-- Content & Tarif Specs Pane -->
                <div class="flex-1 flex flex-col justify-between w-full h-full gap-4">
                    <div>
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <h3 class="text-lg font-headline font-bold text-[#0b1c30]">{{ $lapangan->nama }}</h3>
                                @if ($lapangan->is_active ?? true)
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#acf847] text-[#102000]">AKTIF</span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#ffdad6] text-[#ba1a1a]">NONAKTIF</span>
                                @endif
                            </div>
                            @if ($lapangan->is_active ?? true)
                                <span class="flex items-center gap-1.5 text-xs text-[#416900] font-semibold">
                                    <x-lucide-wifi class="w-4 h-4 shrink-0" /> Online Terbuka
                                </span>
                            @else
                                <span class="flex items-center gap-1.5 text-xs text-[#ba1a1a] font-semibold">
                                    <x-lucide-wifi-off class="w-4 h-4 shrink-0" /> Ditutup Sementara
                                </span>
                            @endif
                        </div>

                        <!-- Facility Chips: Real Operational Hours & Description -->
                        <div class="flex flex-wrap gap-2 mt-2.5">
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-[#eff4ff] text-[11px] font-semibold text-[#1a146b]">
                                <x-lucide-clock class="w-3.5 h-3.5 text-[#1a146b] shrink-0" />
                                Operasional: {{ substr($lapangan->jam_buka, 0, 5) }} – {{ substr($lapangan->jam_tutup, 0, 5) }} WIB
                            </span>
                            @if (!empty($lapangan->deskripsi))
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-[#eff4ff] text-[11px] font-medium text-[#474651]" title="{{ $lapangan->deskripsi }}">
                                    <x-lucide-file-text class="w-3.5 h-3.5 text-[#1a146b] shrink-0" />
                                    {{ Str::limit($lapangan->deskripsi, 80) }}
                                </span>
                            @endif
                        </div>
                    </div>

                    <!-- Pricing Tier Box (2 Columns) -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 p-4 rounded-xl bg-[#eff4ff] border border-[#e5eeff]">
                        <!-- Left: Tarif Weekday -->
                        <div class="flex flex-col gap-1.5">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-[#474651]">TARIF WEEKDAY (SENIN – JUMAT)</span>
                            <div class="flex items-center justify-between text-xs text-[#474651]">
                                <span>{{ $primaryLabel }}</span>
                                <span class="font-bold text-[#0b1c30]">Rp {{ number_format($weekdayOffPeak, 0, ',', '.') }}/jam</span>
                            </div>
                            @if ($canSplitNight)
                                <div class="flex items-center justify-between text-xs text-[#474651]">
                                    <span>{{ $nightLabel }}</span>
                                    <span class="font-bold text-[#0b1c30]">
                                        Rp {{ number_format($weekdayPrime, 0, ',', '.') }}/jam
                                        @if ($weekdayPrime == $weekdayOffPeak)
                                            <span class="text-[10px] text-[#474651] font-normal">(sama flat)</span>
                                        @endif
                                    </span>
                                </div>
                            @endif
                        </div>

                        <!-- Right: Tarif Weekend -->
                        <div class="flex flex-col gap-1.5 md:border-l md:border-[#dce9ff] md:pl-4">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-[#474651]">TARIF WEEKEND (SABTU – MINGGU)</span>
                            <div class="flex items-center justify-between text-xs text-[#474651]">
                                <span>{{ $primaryLabel }}</span>
                                <span class="font-bold text-[#0b1c30]">Rp {{ number_format($weekendRate, 0, ',', '.') }}/jam</span>
                            </div>
                            @if ($canSplitNight)
                                <div class="flex items-center justify-between text-xs text-[#474651]">
                                    <span>{{ $nightLabel }}</span>
                                    <span class="font-bold text-[#0b1c30]">
                                        Rp {{ number_format($weekendPrime, 0, ',', '.') }}/jam
                                        @if ($weekendPrime == $weekendRate)
                                            <span class="text-[10px] text-[#474651] font-normal">(sama flat)</span>
                                        @endif
                                    </span>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Footer Details & Action Buttons -->
                    <div class="pt-2 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                        <span class="text-[#474651] flex items-center gap-1">
                            <x-lucide-clock class="w-4 h-4 shrink-0" />
                            Terakhir diperbarui: {{ ($lapangan->updated_at ?? $lapangan->created_at ?? now())->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }}
                        </span>

                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('admin.lapangan.edit', $lapangan->id) }}"
                               class="px-3.5 py-1.5 rounded-xl bg-[#eff4ff] hover:bg-[#dce9ff] text-[#0b1c30] font-bold text-xs border border-[#dce9ff] transition-colors flex items-center gap-1 cursor-pointer">
                                <x-lucide-pencil class="w-4 h-4 shrink-0" />
                                <span>Edit Detail</span>
                            </a>
                            <button type="button"
                                    @click="openDrawer('{{ $lapangan->id }}', '{{ addslashes($lapangan->nama) }}', {{ (float) $weekdayOffPeak }}, {{ (float) $weekdayPrime }}, {{ (float) $weekendRate }}, {{ (float) $weekendPrime }}, '{{ $jamBukaShort }}', '{{ $jamTutupShort }}')"
                                    class="px-3.5 py-1.5 rounded-xl bg-[#1a146b] hover:bg-[#312e81] text-white font-bold text-xs shadow-xs transition-colors flex items-center gap-1 cursor-pointer">
                                <x-lucide-sliders-horizontal class="w-4 h-4 text-[#acf847] shrink-0" />
                                <span>Atur Tarif</span>
                            </button>
                            <form method="POST" action="{{ route('admin.lapangan.toggle-status', $lapangan->id) }}"
                                  data-confirm="Yakin ingin {{ ($lapangan->is_active ?? true) ? 'menonaktifkan' : 'mengaktifkan kembali' }} lapangan {{ $lapangan->nama }}?">
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                        class="px-3.5 py-1.5 rounded-xl font-semibold text-xs transition-colors flex items-center gap-1 cursor-pointer {{ ($lapangan->is_active ?? true) ? 'bg-[#eff4ff] hover:bg-[#ffdad6] text-[#ba1a1a]' : 'bg-[#eaf7d8] hover:bg-[#acf847] text-[#102000]' }}">
                                    @if ($lapangan->is_active ?? true)
                                        <x-lucide-ban class="w-4 h-4 shrink-0" />
                                    @else
                                        <x-lucide-circle-check class="w-4 h-4 shrink-0" />
                                    @endif
                                    <span>{{ ($lapangan->is_active ?? true) ? 'Nonaktifkan' : 'Aktifkan Lapangan' }}</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-2xl p-12 text-center text-[#474651] border border-[#e5eeff] flex flex-col items-center">
                <svg class="w-10 h-10 text-indigo-700 mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 21v-7.5a.75.75 0 01.75-.75h3a.75.75 0 01.75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.349m-16.5 11.65V9.35m0 0a3.001 3.001 0 003.75-.615A2.993 2.993 0 009 9.35c.66 0 1.28-.213 1.785-.578a3.002 3.002 0 004.43 0c.505.365 1.125.578 1.785.578 1.002 0 1.897-.49 2.45-1.246.33.284.757.456 1.22.456H21" />
                </svg>
                @if (!empty($search) || !empty($kategoriFilter) || !empty($statusFilter))
                    <p class="font-bold text-[#0b1c30]">Tidak Ada Lapangan yang Cocok</p>
                    <p class="text-xs text-[#474651] mt-1">Coba ubah kata kunci pencarian atau reset filter yang aktif.</p>
                    <a href="{{ route('admin.lapangan.index') }}" class="mt-4 inline-flex items-center gap-2 px-4 py-2 bg-[#1a146b] text-white rounded-xl text-xs font-bold">
                        Reset Pencarian
                    </a>
                @else
                    <p class="font-bold text-[#0b1c30]">Belum Ada Data Lapangan</p>
                    <a href="{{ route('admin.lapangan.create') }}" class="mt-4 inline-flex items-center gap-2 px-4 py-2 bg-[#1a146b] text-white rounded-xl text-xs font-bold">
                        Tambah Lapangan Baru
                    </a>
                @endif
            </div>
        @endforelse
    </div>

    {{-- Pagination --}}
    @if ($lapangans->hasPages())
        <div class="bg-white rounded-2xl border border-[#e5eeff] shadow-sm px-5 py-4">
            {{ $lapangans->links() }}
        </div>
    @endif

    <!-- Side Slide-over Drawer / Modal: Pengaturan Tarif Master -->
    <div x-show="drawerOpen" style="display: none;"
         role="dialog"
         aria-modal="true"
         aria-labelledby="drawer-tarif-title"
         @keydown.escape.window="drawerOpen = false"
         class="fixed inset-0 z-50 overflow-hidden"
         x-transition:enter="transition-opacity ease-linear duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity ease-linear duration-300"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0">
        <!-- Backdrop -->
        <div class="absolute inset-0 bg-black/40 backdrop-blur-xs" @click="drawerOpen = false" aria-hidden="true"></div>

        <div class="fixed inset-y-0 right-0 max-w-full flex pl-10">
            <div class="w-screen max-w-md bg-white shadow-2xl p-6 flex flex-col justify-between border-l border-[#e5eeff] overflow-y-auto"
                 x-transition:enter="transform transition ease-in-out duration-300"
                 x-transition:enter-start="translate-x-full"
                 x-transition:enter-end="translate-x-0"
                 x-transition:leave="transform transition ease-in-out duration-300"
                 x-transition:leave-start="translate-x-0"
                 x-transition:leave-end="translate-x-full">

                <!-- Drawer Header -->
                <div>
                    <div class="flex items-center justify-between pb-4 border-b border-[#eff4ff]">
                        <div class="flex items-center gap-2.5">
                            <div class="w-9 h-9 rounded-xl bg-[#1a146b] text-[#acf847] flex items-center justify-center shrink-0">
                                <x-lucide-sliders-horizontal class="w-5 h-5 shrink-0" />
                            </div>
                            <div>
                                <h3 id="drawer-tarif-title" class="text-base font-bold text-[#0b1c30]">Atur Tarif Sewa Master</h3>
                                <p class="text-[10px] text-[#474651] uppercase font-mono">PENGATURAN HARGA LAPANGAN</p>
                            </div>
                        </div>
                        <button type="button" @click="drawerOpen = false" aria-label="Tutup panel atur tarif" class="text-[#474651] hover:text-[#0b1c30] hover:bg-gray-100 p-1.5 rounded-lg cursor-pointer transition">
                            <x-lucide-x class="w-5 h-5 shrink-0" />
                        </button>
                    </div>

                    <!-- Selected Target Court Chip -->
                    <div class="my-4 p-3 rounded-xl bg-[#eff4ff] border border-[#dce9ff] flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-[#474651]">LAPANGAN SASARAN</span>
                            <p class="text-xs font-bold text-[#0b1c30] truncate" x-text="selectedCourt"></p>
                        </div>
                        <span class="px-2 py-0.5 rounded-md bg-[#dce9ff] text-[#1a146b] text-[10px] font-mono font-bold shrink-0"
                              x-text="selectedJamBuka + ' – ' + selectedJamTutup + ' WIB'"></span>
                    </div>

                    <!-- Price Info Note -->
                    <div class="p-3.5 rounded-xl bg-[#eff4ff] border border-[#dce9ff] flex items-start gap-2.5 text-xs text-[#474651] mb-5">
                        <x-lucide-info class="w-4 h-4 text-[#1a146b] shrink-0 mt-0.5" />
                        <div class="text-[11px] leading-relaxed">
                            Bila tarif malam belum ada atau sama dengan tarif pagi, Anda dapat mengisi nilai yang sama.
                        </div>
                    </div>

                    <!-- Form Inputs (Real Backend Submission) -->
                    <form :action="'{{ url('admin/lapangan') }}/' + selectedCourtId + '/tarif'" method="POST" class="flex flex-col gap-4 text-xs" x-data="{ submitting: false }" @submit="submitting = true">
                        @csrf
                        @method('PATCH')

                        <div>
                            <span class="font-bold text-[#0b1c30] uppercase text-[11px] tracking-wider block mb-2">
                                1. TARIF WEEKDAY (SENIN – JUMAT)
                            </span>
                            <div class="space-y-3">
                                <div>
                                    <label for="drawer_harga_weekday" class="text-[#474651] block mb-1 font-semibold">
                                        <span x-text="primaryRangeLabel">Reguler (07:00 – 18:00)</span> <span class="text-red-600">*</span>
                                    </label>
                                    <div class="relative">
                                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-[#474651] font-bold">Rp</span>
                                        <input id="drawer_harga_weekday" type="text" inputmode="numeric" autocomplete="off"
                                               :value="formatRupiah(offPeakRate)"
                                               @input="offPeakRate = parseRupiah($event.target.value); $event.target.value = formatRupiah(offPeakRate)"
                                               required placeholder="150.000"
                                               class="w-full pl-9 pr-14 py-2 rounded-xl bg-[#eff4ff] border border-[#dce9ff] text-[#0b1c30] font-bold outline-none focus:bg-white focus:ring-2 focus:ring-[#1a146b]">
                                        <input type="hidden" name="harga_weekday" :value="offPeakRate">
                                        <span class="absolute right-3 top-1/2 -translate-y-1/2 text-[#474651] text-[10px]">/jam</span>
                                    </div>
                                </div>
                                <div x-show="canSplitNight">
                                    <label for="drawer_harga_weekday_malam" class="text-[#474651] block mb-1 font-semibold" x-text="nightRangeLabel">Malam (18:00 – 24:00)</label>
                                    <div class="relative">
                                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-[#474651] font-bold">Rp</span>
                                        <input id="drawer_harga_weekday_malam" type="text" inputmode="numeric" autocomplete="off"
                                               :value="formatRupiah(primeRate)"
                                               @input="primeRate = parseRupiah($event.target.value); $event.target.value = formatRupiah(primeRate)"
                                               :disabled="!canSplitNight" placeholder="190.000"
                                               class="w-full pl-9 pr-14 py-2 rounded-xl bg-[#eff4ff] border border-[#dce9ff] text-[#0b1c30] font-bold outline-none focus:bg-white focus:ring-2 focus:ring-[#1a146b]">
                                        <input type="hidden" name="harga_weekday_malam" :value="primeRate" :disabled="!canSplitNight">
                                        <span class="absolute right-3 top-1/2 -translate-y-1/2 text-[#474651] text-[10px]">/jam</span>
                                    </div>
                                    <span class="text-[10px] text-[#474651] mt-0.5 block">Kosongkan atau samakan dengan sesi reguler jika tidak ada kenaikan malam.</span>
                                </div>
                            </div>
                        </div>

                        <div class="pt-3 border-t border-[#eff4ff]">
                            <span class="font-bold text-[#0b1c30] uppercase text-[11px] tracking-wider block mb-2">
                                2. TARIF WEEKEND (SABTU – MINGGU)
                            </span>
                            <div class="space-y-3">
                                <div>
                                    <label for="drawer_harga_weekend" class="text-[#474651] block mb-1 font-semibold">
                                        <span x-text="primaryRangeLabel">Reguler (07:00 – 18:00)</span> <span class="text-red-600">*</span>
                                    </label>
                                    <div class="relative">
                                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-[#474651] font-bold">Rp</span>
                                        <input id="drawer_harga_weekend" type="text" inputmode="numeric" autocomplete="off"
                                               :value="formatRupiah(weekendRate)"
                                               @input="weekendRate = parseRupiah($event.target.value); $event.target.value = formatRupiah(weekendRate)"
                                               required placeholder="175.000"
                                               class="w-full pl-9 pr-14 py-2 rounded-xl bg-[#eff4ff] border border-[#dce9ff] text-[#0b1c30] font-bold outline-none focus:bg-white focus:ring-2 focus:ring-[#1a146b]">
                                        <input type="hidden" name="harga_weekend" :value="weekendRate">
                                        <span class="absolute right-3 top-1/2 -translate-y-1/2 text-[#474651] text-[10px]">/jam</span>
                                    </div>
                                </div>
                                <div x-show="canSplitNight">
                                    <label for="drawer_harga_weekend_malam" class="text-[#474651] block mb-1 font-semibold" x-text="nightRangeLabel">Malam (18:00 – 24:00)</label>
                                    <div class="relative">
                                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-[#474651] font-bold">Rp</span>
                                        <input id="drawer_harga_weekend_malam" type="text" inputmode="numeric" autocomplete="off"
                                               :value="formatRupiah(weekendPrimeRate)"
                                               @input="weekendPrimeRate = parseRupiah($event.target.value); $event.target.value = formatRupiah(weekendPrimeRate)"
                                               :disabled="!canSplitNight" placeholder="215.000"
                                               class="w-full pl-9 pr-14 py-2 rounded-xl bg-[#eff4ff] border border-[#dce9ff] text-[#0b1c30] font-bold outline-none focus:bg-white focus:ring-2 focus:ring-[#1a146b]">
                                        <input type="hidden" name="harga_weekend_malam" :value="weekendPrimeRate" :disabled="!canSplitNight">
                                        <span class="absolute right-3 top-1/2 -translate-y-1/2 text-[#474651] text-[10px]">/jam</span>
                                    </div>
                                    <span class="text-[10px] text-[#474651] mt-0.5 block">Kosongkan atau samakan dengan sesi reguler jika tidak ada kenaikan malam.</span>
                                </div>
                            </div>
                        </div>

                        <!-- Buttons -->
                        <div class="pt-6 border-t border-[#eff4ff] flex items-center justify-end gap-3">
                            <button type="button" @click="drawerOpen = false"
                                    class="px-4 py-2.5 rounded-xl bg-[#eff4ff] hover:bg-[#dce9ff] text-[#0b1c30] font-bold text-xs transition-colors cursor-pointer">
                                Batalkan
                            </button>
                            <button type="submit" :disabled="submitting"
                                    class="px-5 py-2.5 rounded-xl bg-[#1a146b] hover:bg-[#312e81] disabled:opacity-60 disabled:cursor-not-allowed text-white font-bold text-xs shadow-md transition-all cursor-pointer"
                                    x-text="submitting ? 'Menyimpan...' : 'Simpan Perubahan Tarif'">
                                Simpan Perubahan Tarif
                            </button>
                        </div>
                    </form>
                </div>

            </div>
        </div>
    </div>

</div>
@endsection
