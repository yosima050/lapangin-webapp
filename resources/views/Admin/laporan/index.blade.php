@extends('layouts.admin')

@section('title', 'Laporan Rekonsiliasi Finansial - Admin LapangIn')

@section('content')
<div class="w-full px-4 sm:px-6 lg:px-8 py-6 sm:py-8 print:p-0 flex flex-col gap-6 sm:gap-8 max-w-[1400px]">
    {{-- Header --}}
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 mb-1.5">
                <span class="text-xs font-semibold text-[#474651] flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-[#416900]"></span>
                    Audit &amp; Rekonsiliasi Keuangan
                </span>
            </div>
            <h1 class="text-2xl font-headline font-extrabold text-[#0b1c30] tracking-tight">
                Laporan &amp; Rekonsiliasi Finansial
            </h1>
            <p class="text-xs text-[#474651] mt-0.5">
                Rekapitulasi pendapatan sewa lapangan, pemisahan arus kas Midtrans online vs tunai fisik kasir.
            </p>
        </div>

        {{-- Tombol Aksi Ekspor PDF & Print --}}
        <div class="print:hidden flex flex-wrap items-center gap-2.5 sm:gap-3">
            <a href="{{ route('admin.laporan.exportPdf', request()->query()) }}" 
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#1a146b] hover:bg-[#120c52] text-xs font-bold text-white shadow-sm transition hover:shadow-md">
                <x-lucide-file-text class="w-4 h-4 shrink-0" />
                <span>Unduh Laporan PDF</span>
            </a>
            <button type="button" onclick="window.print()" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-gray-200 bg-white hover:bg-gray-50 text-xs font-bold text-gray-700 shadow-xs transition cursor-pointer">
                <x-lucide-printer class="w-4 h-4 shrink-0" />
                <span>Cetak Web</span>
            </button>
        </div>
    </div>

    {{-- Filter Bar Dinamis --}}
    <div class="print:hidden bg-white rounded-2xl border border-[#e5eeff] p-4 sm:p-5 shadow-xs">
        <form method="GET" action="{{ route('admin.laporan.index') }}" class="flex flex-col gap-4">
            {{-- Quick Filter Buttons & Custom Toggle --}}
            <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-gray-100">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-bold text-gray-500 uppercase tracking-wider mr-1">Periode:</span>
                    <a href="{{ route('admin.laporan.index', ['periode' => 'hari_ini', 'metode' => $metodeFilter]) }}"
                       class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition {{ $periode === 'hari_ini' ? 'bg-[#1a146b] text-white shadow-xs' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                        Hari Ini
                    </a>
                    <a href="{{ route('admin.laporan.index', ['periode' => 'minggu_ini', 'metode' => $metodeFilter]) }}"
                       class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition {{ $periode === 'minggu_ini' ? 'bg-[#1a146b] text-white shadow-xs' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                        Minggu Ini
                    </a>
                    <a href="{{ route('admin.laporan.index', ['periode' => 'bulan_ini', 'metode' => $metodeFilter]) }}"
                       class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition {{ $periode === 'bulan_ini' ? 'bg-[#1a146b] text-white shadow-xs' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                        Bulan Ini
                    </a>
                    <a href="{{ route('admin.laporan.index', ['periode' => 'semua', 'metode' => $metodeFilter]) }}"
                       class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition {{ $periode === 'semua' ? 'bg-[#1a146b] text-white shadow-xs' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                        Semua
                    </a>
                </div>

                <div class="text-xs font-semibold text-gray-500 flex items-center gap-1.5">
                    <x-lucide-calendar class="w-4 h-4 text-[#416900] shrink-0" />
                    <span>Aktif: <strong class="text-gray-800">{{ $periodeLabel }}</strong></span>
                </div>
            </div>

            {{-- Custom Date Range & Metode Filter --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
                <input type="hidden" name="periode" value="custom">

                <div>
                    <label for="laporan_start_date" class="block text-[11px] font-bold text-gray-600 uppercase tracking-wider mb-1">Dari Tanggal</label>
                    <input id="laporan_start_date" type="date" name="start_date" value="{{ request('start_date', $startDate) }}"
                           class="w-full text-xs font-medium px-3 py-2 rounded-xl border border-gray-200 focus:outline-none focus:border-[#1a146b] focus:ring-1 focus:ring-[#1a146b]">
                </div>

                <div>
                    <label for="laporan_end_date" class="block text-[11px] font-bold text-gray-600 uppercase tracking-wider mb-1">Sampai Tanggal</label>
                    <input id="laporan_end_date" type="date" name="end_date" value="{{ request('end_date', $endDate) }}"
                           class="w-full text-xs font-medium px-3 py-2 rounded-xl border border-gray-200 focus:outline-none focus:border-[#1a146b] focus:ring-1 focus:ring-[#1a146b]">
                </div>

                <div>
                    <label for="laporan_metode" class="block text-[11px] font-bold text-gray-600 uppercase tracking-wider mb-1">Saluran Pembayaran</label>
                    <select id="laporan_metode" name="metode" class="w-full text-xs font-medium px-3 py-2 rounded-xl border border-gray-200 focus:outline-none focus:border-[#1a146b] focus:ring-1 focus:ring-[#1a146b]">
                        <option value="all" {{ $metodeFilter === 'all' ? 'selected' : '' }}>Semua Saluran (Online &amp; Tunai)</option>
                        <option value="online" {{ $metodeFilter === 'online' ? 'selected' : '' }}>Hanya Midtrans Online</option>
                        <option value="tunai" {{ $metodeFilter === 'tunai' ? 'selected' : '' }}>Hanya Kas Meja Kasir (Tunai)</option>
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit" class="flex-1 inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-[#0b1c30] hover:bg-[#1a146b] text-xs font-bold text-white transition cursor-pointer">
                        <x-lucide-list-filter class="w-4 h-4 shrink-0" />
                        <span>Filter Data</span>
                    </button>
                    @if(request()->hasAny(['start_date', 'end_date', 'periode', 'metode']))
                        <a href="{{ route('admin.laporan.index') }}" class="px-3 py-2 rounded-xl border border-gray-200 hover:bg-gray-50 text-xs font-bold text-gray-600 transition" title="Reset Filter" aria-label="Reset Filter">
                            <x-lucide-rotate-ccw class="w-4 h-4 shrink-0" />
                        </a>
                    @endif
                </div>
            </div>
        </form>
    </div>

    {{-- Stats Rekonsiliasi Kas Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        {{-- Total Omset --}}
        <div class="p-5 rounded-2xl bg-white border border-[#e5eeff] shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold text-gray-500 uppercase tracking-wider">Total Omset Terkonfirmasi</p>
                <h3 class="text-2xl font-headline font-black text-[#1a146b] mt-1">
                    Rp {{ number_format($totalPendapatan, 0, ',', '.') }}
                </h3>
                <p class="text-[11px] text-gray-500 font-semibold mt-1">{{ $totalTransaksiSukses }} Transaksi Sukses</p>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-[#eff4ff] text-[#1a146b] flex items-center justify-center">
                <x-lucide-wallet class="w-6 h-6 shrink-0" />
            </div>
        </div>

        {{-- Online Midtrans --}}
        <div class="p-5 rounded-2xl bg-white border border-[#e5eeff] shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold text-gray-500 uppercase tracking-wider">Penerimaan Online (Midtrans)</p>
                <h3 class="text-2xl font-headline font-black text-[#0284c7] mt-1">
                    Rp {{ number_format($pendapatanOnline, 0, ',', '.') }}
                </h3>
                <p class="text-[11px] text-[#0284c7] font-semibold mt-1">{{ $transaksiOnlineCount }} Transaksi Digital (Snap/QRIS)</p>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-[#f0f9ff] text-[#0284c7] flex items-center justify-center">
                <x-lucide-credit-card class="w-6 h-6 shrink-0" />
            </div>
        </div>

        {{-- Kas Fisik Kasir --}}
        <div class="p-5 rounded-2xl bg-white border border-[#e5eeff] shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold text-gray-500 uppercase tracking-wider">Kas Fisik Meja Kasir</p>
                <h3 class="text-2xl font-headline font-black text-[#d97706] mt-1">
                    Rp {{ number_format($pendapatanTunai, 0, ',', '.') }}
                </h3>
                <p class="text-[11px] text-[#d97706] font-semibold mt-1">{{ $transaksiTunaiCount }} Transaksi Tunai di Kasir</p>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-[#fffbeb] text-[#d97706] flex items-center justify-center">
                <x-lucide-calculator class="w-6 h-6 shrink-0" />
            </div>
        </div>

        {{-- Status Rekonsiliasi (Kalkulasi Aktual) --}}
        @php
            $selisihRekonsiliasi = abs(((float) $pendapatanOnline + (float) $pendapatanTunai) - (float) $totalPendapatan);
            $isBalanced = $selisihRekonsiliasi < 1;
        @endphp
        <div class="p-5 rounded-2xl bg-white border border-[#e5eeff] shadow-sm flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-[11px] font-bold text-gray-600 uppercase tracking-wider">Status Rekonsiliasi</p>
                @if ($isBalanced)
                    <h3 class="text-xl font-headline font-bold text-[#416900] mt-1">
                        Sesuai (Balanced)
                    </h3>
                    <p class="text-[11px] text-[#416900] font-semibold mt-1">Online + Tunai cocok dengan Total</p>
                @else
                    <h3 class="text-xl font-headline font-bold text-rose-700 mt-1">
                        Selisih Rp {{ number_format($selisihRekonsiliasi, 0, ',', '.') }}
                    </h3>
                    <p class="text-[11px] text-rose-700 font-semibold mt-1">Perlu verifikasi rincian transaksi</p>
                @endif
            </div>
            <div class="w-12 h-12 rounded-2xl flex items-center justify-center shrink-0 {{ $isBalanced ? 'bg-[#eaf7d8] text-[#416900]' : 'bg-rose-50 text-rose-700' }}">
                @if ($isBalanced)
                    <x-lucide-badge-check class="w-6 h-6 shrink-0" />
                @else
                    <x-lucide-alert-triangle class="w-6 h-6 shrink-0" />
                @endif
            </div>
        </div>
    </div>

    {{-- Transactions Table --}}
    <div class="bg-white rounded-3xl border border-[#e5eeff] shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-[#e5eeff] flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-headline font-extrabold text-[#0b1c30]">Rincian Transaksi Keuangan</h2>
                <p class="text-xs text-gray-500">
                    Menampilkan data transaksi periode <strong class="text-gray-700">{{ $periodeLabel }}</strong>
                    @if($metodeFilter !== 'all')
                        (Filter Metode: <strong class="uppercase text-[#1a146b]">{{ $metodeFilter }}</strong>)
                    @endif
                </p>
            </div>
            <div class="text-xs text-gray-500">
                Total Baris: <strong class="text-gray-900">{{ $transaksiTerbaru->total() }}</strong>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-gray-50/80 text-gray-600 font-bold uppercase tracking-wider text-[11px] border-b border-gray-100">
                    <tr>
                        <th class="px-6 py-3.5">ID / Ref</th>
                        <th class="px-6 py-3.5">Pelanggan</th>
                        <th class="px-6 py-3.5">Lapangan</th>
                        <th class="px-6 py-3.5">Jenis</th>
                        <th class="px-6 py-3.5">Saluran Bayar</th>
                        <th class="px-6 py-3.5">Nominal</th>
                        <th class="px-6 py-3.5">Status</th>
                        <th class="px-6 py-3.5">Waktu Transaksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 font-medium">
                    @forelse ($transaksiTerbaru as $tx)
                        <tr class="hover:bg-gray-50/60 transition">
                            <td class="px-6 py-4 font-mono text-[11px] text-gray-700">
                                {{ $tx->order_id ?? substr($tx->id, 0, 8) . '...' }}
                            </td>
                            <td class="px-6 py-4 text-gray-900 font-bold">
                                {{ $tx->jadwal?->pelanggan?->nama ?? $tx->jadwal?->nama_tamu ?? 'Walk-in Guest' }}
                            </td>
                            <td class="px-6 py-4 text-gray-700">
                                {{ $tx->jadwal?->lapangan?->nama ?? 'Lapangan' }}
                            </td>
                            <td class="px-6 py-4 uppercase font-bold text-xs text-gray-600">
                                {{ $tx->jenis ?? 'DP' }}
                            </td>
                            <td class="px-6 py-4">
                                @if(in_array(strtolower((string)$tx->metode), ['tunai', 'cash']))
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[10px] font-extrabold bg-[#fef3c7] text-[#b45309]">
                                        <x-lucide-banknote class="w-3.5 h-3.5 shrink-0" />
                                        TUNAI (KASIR)
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[10px] font-extrabold bg-[#e0f2fe] text-[#0369a1]">
                                        <x-lucide-credit-card class="w-3.5 h-3.5 shrink-0" />
                                        MIDTRANS ONLINE
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 font-bold text-[#1a146b] text-sm">
                                Rp {{ number_format($tx->jumlah, 0, ',', '.') }}
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-[#eaf7d8] text-[#416900]">
                                    {{ $tx->status }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-gray-500">
                                {{ $tx->dibayar_pada ? $tx->dibayar_pada->timezone('Asia/Jakarta')->format('d M Y, H:i') : '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center text-[#474651]">
                                <x-lucide-receipt-text class="w-9 h-9 text-slate-400 mx-auto block mb-2 shrink-0" />
                                Tidak ada transaksi yang sesuai dengan filter periode ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination Footer --}}
        @if ($transaksiTerbaru->hasPages())
            <div class="print:hidden px-6 py-4 border-t border-[#e5eeff] bg-gray-50/50">
                {{ $transaksiTerbaru->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
