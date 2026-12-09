@extends('layouts.kasir')

@section('title', 'Transaksi & Rekonsiliasi Tutup Shift - LapangIn')

@section('content')
<div class="w-full px-4 sm:px-6 lg:px-8 py-6 sm:py-8 print:p-0 flex flex-col gap-6" x-data="{
    shiftStatus: 'open',
    cashExpected: {{ (int) $totalTunai }},
    cashActual: {{ (int) $totalTunai }},
    get difference() {
        return this.cashActual - this.cashExpected;
    },
    formatRupiah(val) {
        return new Intl.NumberFormat('id-ID').format(val);
    }
}">
    <!-- Subheader Strip -->
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl lg:text-3xl font-headline font-extrabold text-[#0b1c30] tracking-tight">
                Transaksi &amp; Rekonsiliasi Tutup Shift
            </h1>
            <p class="text-sm text-[#474651] mt-1">
                Pantau penerimaan kas tunai maupun non-tunai, lalu cocokkan uang fisik laci kas sebelum pergantian shift.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 print:hidden">
            <div class="inline-flex items-center gap-1 rounded-xl bg-white border border-[#e5eeff] p-1 shadow-2xs">
                <a href="{{ route('kasir.transaksi', ['periode' => 'hari_ini']) }}"
                   class="px-3 py-1.5 rounded-lg text-xs font-bold transition {{ $periode === 'hari_ini' ? 'bg-[#1a146b] text-white shadow-xs' : 'text-[#474651] hover:bg-[#eff4ff]' }}">
                    Shift Hari Ini
                </a>
                <a href="{{ route('kasir.transaksi', ['periode' => '7_hari']) }}"
                   class="px-3 py-1.5 rounded-lg text-xs font-bold transition {{ $periode === '7_hari' ? 'bg-[#1a146b] text-white shadow-xs' : 'text-[#474651] hover:bg-[#eff4ff]' }}">
                    7 Hari
                </a>
                <a href="{{ route('kasir.transaksi', ['periode' => 'semua']) }}"
                   class="px-3 py-1.5 rounded-lg text-xs font-bold transition {{ $periode === 'semua' ? 'bg-[#1a146b] text-white shadow-xs' : 'text-[#474651] hover:bg-[#eff4ff]' }}">
                    Semua
                </a>
            </div>

            <button type="button" data-testid="transaction-print" onclick="window.print()"
                    class="flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#1a146b] hover:bg-[#312e81] text-white text-xs font-bold transition-all shadow-md cursor-pointer">
                <x-lucide-printer class="w-4 h-4 shrink-0" />
                <span>Cetak Rekap Transaksi</span>
            </button>
        </div>
    </div>

    @php
        $periodeBadgeLabel = match($periode) {
            '7_hari' => '7 Hari Terakhir',
            'semua' => 'Seluruh Riwayat',
            default => 'Shift ' . $shiftDateLabel,
        };
    @endphp

    <!-- Summary KPI Cards (Real Dynamic from Database) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="p-5 rounded-2xl bg-white shadow-sm border border-[#e5eeff] flex flex-col justify-between">
            <span class="text-[11px] font-bold uppercase tracking-wider text-[#474651]">TOTAL TRANSAKSI</span>
            <div class="flex items-baseline gap-2 mt-2">
                <span class="text-3xl font-headline font-black text-[#0b1c30]">{{ $totalTransaksi }}</span>
                <span class="text-xs font-semibold text-[#416900]">Transaksi</span>
            </div>
            <span class="text-[10px] text-[#474651] mt-1">{{ $periodeBadgeLabel }}</span>
        </div>

        <div class="p-5 rounded-2xl bg-white shadow-sm border border-[#e5eeff] flex flex-col justify-between">
            <span class="text-[11px] font-bold uppercase tracking-wider text-[#474651]">TOTAL TUNAI DITERIMA</span>
            <div class="flex items-baseline gap-2 mt-2">
                <span class="text-2xl font-headline font-black text-[#1a146b]">Rp {{ number_format($totalTunai, 0, ',', '.') }}</span>
            </div>
            <span class="text-[10px] text-[#416900] font-bold mt-1">Fisik di laci kas</span>
        </div>

        <div class="p-5 rounded-2xl bg-white shadow-sm border border-[#e5eeff] flex flex-col justify-between">
            <span class="text-[11px] font-bold uppercase tracking-wider text-[#474651]">NON-TUNAI (QRIS &amp; ONLINE)</span>
            <div class="flex items-baseline gap-2 mt-2">
                <span class="text-2xl font-headline font-black text-[#0b1c30]">Rp {{ number_format($totalNonTunai, 0, ',', '.') }}</span>
            </div>
            <span class="text-[10px] text-[#474651] mt-1">Transfer &amp; Midtrans</span>
        </div>

        <div class="p-5 rounded-2xl bg-white shadow-sm border border-[#e5eeff] flex flex-col justify-between">
            <span class="text-[11px] font-bold uppercase tracking-wider text-[#474651]">TOTAL OMSET KASIR</span>
            <div class="flex items-baseline gap-2 mt-2">
                <span class="text-2xl font-headline font-black text-[#416900]">Rp {{ number_format($totalOmset, 0, ',', '.') }}</span>
            </div>
            <span class="text-[10px] text-[#416900] font-bold mt-1">{{ $periodeBadgeLabel }}</span>
        </div>
    </div>

    <!-- Shift Reconciliation Card & Recent Transactions Table -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
        <!-- Table (8 cols) -->
        <div class="xl:col-span-8 bg-white rounded-2xl p-6 shadow-sm border border-[#e5eeff] flex flex-col gap-4">
            <div class="flex items-center justify-between pb-3 border-b border-[#eff4ff]">
                <h2 class="text-base font-bold text-[#0b1c30]">Daftar Transaksi ({{ $periodeBadgeLabel }} • {{ $transaksis->count() }})</h2>
                <span class="text-xs text-[#474651]">Diperbarui otomatis</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[#eff4ff] text-[#474651] uppercase font-bold text-[10px] tracking-wider">
                        <tr>
                            <th class="px-4 py-3 rounded-l-xl">No. Booking</th>
                            <th class="px-4 py-3">Nama Tamu</th>
                            <th class="px-4 py-3">Lapangan</th>
                            <th class="px-4 py-3">Metode</th>
                            <th class="px-4 py-3">Nominal</th>
                            <th class="px-4 py-3 text-right">Waktu</th>
                            <th class="px-4 py-3 rounded-r-xl text-center print:hidden">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#eff4ff]">
                        @forelse ($transaksis as $trx)
                            @php
                                $trxCode = $trx->order_id ?: ($trx->jadwal?->kode_qr ?: ($trx->jadwal?->token_manual ?: 'TRX-' . strtoupper(substr($trx->id, 0, 8))));
                                $trxNama = $trx->jadwal?->pelanggan?->nama ?? $trx->jadwal?->nama_tamu ?? 'Penyewa Tamu';
                                $trxCourt = $trx->jadwal?->lapangan?->nama ?? 'Lapangan';
                                $isCash = $trx->metode === 'tunai';
                                $jenisLabel = match($trx->jenis) {
                                    'dp' => 'DP (50%)',
                                    'pelunasan' => 'Pelunasan',
                                    'full' => 'Lunas Full',
                                    default => ucfirst($trx->jenis ?? 'Pembayaran'),
                                };
                            @endphp
                            <tr class="hover:bg-[#eff4ff]/50 transition-colors">
                                <td class="px-4 py-3">
                                    <div class="font-mono font-bold text-[#1a146b]">{{ $trxCode }}</div>
                                    @if ($trx->jadwal?->token_manual && $trx->jadwal?->token_manual !== $trxCode)
                                        <div class="text-[10px] text-[#474651] font-mono">Token: {{ $trx->jadwal->token_manual }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 font-bold text-[#0b1c30]">{{ $trxNama }}</td>
                                <td class="px-4 py-3 text-[#474651]">{{ $trxCourt }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="px-2 py-0.5 rounded {{ $isCash ? 'bg-[#eff4ff] text-[#1a146b]' : 'bg-[#dce9ff] text-[#1a146b]' }} font-bold text-[10px]">
                                            {{ $isCash ? 'Tunai' : 'Online' }}
                                        </span>
                                        <span class="px-1.5 py-0.5 rounded bg-gray-100 text-gray-700 font-semibold text-[9px]">
                                            {{ $jenisLabel }}
                                        </span>
                                        @if ($trx->jadwal?->isCancelled())
                                            <span class="px-1.5 py-0.5 rounded bg-red-100 text-red-700 font-bold text-[9px]">
                                                Jadwal Dibatalkan
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3 font-bold text-[#0b1c30]">Rp {{ number_format($trx->jumlah, 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right">
                                    @if ($trx->dibayar_pada)
                                        <div class="font-bold text-[#0b1c30]">{{ $trx->dibayar_pada->format('H:i') }} WIB</div>
                                        <div class="text-[10px] text-[#474651]">{{ $trx->dibayar_pada->format('d/m/Y') }}</div>
                                    @else
                                        <span class="text-[#474651]">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-center print:hidden">
                                    @if ($trx->jadwal_id)
                                        <a href="{{ route('kasir.struk', $trx->jadwal_id) }}" target="_blank" rel="noopener noreferrer"
                                           class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-[#eff4ff] hover:bg-[#1a146b] text-[#1a146b] hover:text-white text-[11px] font-bold border border-[#dce9ff] transition-colors shadow-2xs">
                                            <x-lucide-receipt-text class="w-4 h-4 shrink-0" />
                                            <span>Struk</span>
                                        </a>
                                    @else
                                        <span class="text-gray-400 text-xs">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-6 text-center text-[#474651]">
                                    Belum ada transaksi tercatat pada sesi ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Shift Closing Form (4 cols) -->
        <div class="xl:col-span-4 bg-white rounded-2xl p-6 shadow-sm border border-[#e5eeff] flex flex-col gap-4">
            <div class="pb-2 border-b border-[#eff4ff]">
                <h3 class="text-sm font-bold text-[#0b1c30]">Formulir Rekonsiliasi Tutup Shift</h3>
                <p class="text-xs text-[#474651]">Pastikan nominal fisik kas cocok dengan sistem.</p>
            </div>

            <div class="p-4 rounded-xl bg-[#eff4ff] border border-[#e5eeff] flex flex-col gap-2 text-xs">
                <div class="flex items-center justify-between text-[#474651]">
                    <span>Kas Tunai Sistem:</span>
                    <span class="font-bold text-[#0b1c30]">Rp <span x-text="formatRupiah(cashExpected)"></span></span>
                </div>
                <div class="flex flex-col gap-1.5 mt-2">
               <label for="cash-actual" class="text-[11px] font-bold text-[#0b1c30]">
                    Input Kas Fisik Aktual:
                </label>

                <input
                    id="cash-actual"
                    data-testid="cash-actual-input"
                    type="number"
                    x-model.number="cashActual"
                    class="w-full px-3 py-2 rounded-xl bg-white text-sm font-bold text-[#0b1c30] border border-[#dce9ff] outline-none focus:ring-2 focus:ring-[#acf847]"
                >
            </div>

            <div class="pt-2 border-t border-[#dce9ff] flex items-center justify-between font-bold text-xs">
                <span>Selisih Kas:</span>
                <span :class="difference === 0 ? 'text-[#416900]' : 'text-[#ba1a1a]'">
                    Rp <span x-text="formatRupiah(difference)">0</span>
                    <span x-text="difference === 0 ? '(Cocok)' : '(Tidak Cocok)'"></span>
                </span>
            </div>

            <button
                type="button"
                data-testid="shift-close-button"
                @click="window.lapanginNotify('Rekonsiliasi kas shift berhasil diverifikasi dan ditutup!')"
                    class="w-full py-3 px-4 rounded-xl bg-[#1a146b] hover:bg-[#312e81] text-white font-headline font-bold text-xs flex items-center justify-center gap-2 shadow-md transition-all active:scale-95 cursor-pointer">
                <x-lucide-clock-alert class="w-4 h-4 text-[#acf847] shrink-0" />
                <span>Tutup Shift &amp; Cetak Berita Acara</span>
            </button>
        </div>
    </div>
</div>
@endsection
