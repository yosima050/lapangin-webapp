@extends('layouts.kasir')

@section('title', 'Transaksi & Rekonsiliasi Tutup Shift - LapangIn')

@section('content')
<div class="w-full px-4 sm:px-6 lg:px-8 py-6 sm:py-8 print:p-0 flex flex-col gap-6" x-data="{
    shiftStatus: 'open',
    cashExpected: {{ (int) ($shiftCashToday ?? $totalTunai) }},
    cashActual: '',
    get hasEnteredActual() {
        return String(this.cashActual ?? '').trim() !== '';
    },
    get parsedCashActual() {
        if (!this.hasEnteredActual) return 0;
        const n = Number(this.cashActual);
        return Number.isFinite(n) ? Math.max(0, n) : 0;
    },
    get difference() {
        return this.parsedCashActual - this.cashExpected;
    },
    formatRupiah(val) {
        return new Intl.NumberFormat('id-ID').format(val || 0);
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

        <div class="flex flex-col sm:flex-row sm:flex-wrap sm:items-center gap-2.5 sm:gap-2 print:hidden">
            <div class="w-full sm:w-auto grid grid-cols-3 sm:inline-flex items-center gap-1 rounded-xl bg-white border border-[#e5eeff] p-1 shadow-2xs">
                <a href="{{ route('kasir.transaksi', ['periode' => 'hari_ini']) }}"
                   class="px-3 py-2 sm:py-1.5 rounded-lg text-xs font-bold text-center whitespace-nowrap transition {{ $periode === 'hari_ini' ? 'bg-[#1a146b] text-white shadow-xs' : 'text-[#474651] hover:bg-[#eff4ff]' }}">
                    Shift Hari Ini
                </a>
                <a href="{{ route('kasir.transaksi', ['periode' => '7_hari']) }}"
                   class="px-3 py-2 sm:py-1.5 rounded-lg text-xs font-bold text-center whitespace-nowrap transition {{ $periode === '7_hari' ? 'bg-[#1a146b] text-white shadow-xs' : 'text-[#474651] hover:bg-[#eff4ff]' }}">
                    7 Hari
                </a>
                <a href="{{ route('kasir.transaksi', ['periode' => 'semua']) }}"
                   class="px-3 py-2 sm:py-1.5 rounded-lg text-xs font-bold text-center whitespace-nowrap transition {{ $periode === 'semua' ? 'bg-[#1a146b] text-white shadow-xs' : 'text-[#474651] hover:bg-[#eff4ff]' }}">
                    Semua
                </a>
            </div>

            <button type="button" data-testid="transaction-print" onclick="window.print()"
                    class="w-full sm:w-auto min-h-[44px] flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-[#1a146b] hover:bg-[#312e81] text-white text-xs font-bold transition-all shadow-md cursor-pointer">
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
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div class="p-3.5 sm:p-5 rounded-2xl bg-white shadow-sm border border-[#e5eeff] flex flex-col justify-between">
            <span class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[#474651]">TOTAL TRANSAKSI</span>
            <div class="flex flex-wrap items-baseline gap-1.5 sm:gap-2 mt-2">
                <span class="text-2xl sm:text-3xl font-headline font-black text-[#0b1c30]">{{ $totalTransaksi }}</span>
                <span class="text-xs font-semibold text-[#416900]">Transaksi</span>
            </div>
            <span class="text-[10px] text-[#474651] mt-1">{{ $periodeBadgeLabel }}</span>
        </div>

        <div class="p-3.5 sm:p-5 rounded-2xl bg-white shadow-sm border border-[#e5eeff] flex flex-col justify-between">
            <span class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[#474651]">TOTAL TUNAI DITERIMA</span>
            <div class="flex items-baseline gap-2 mt-2">
                <span class="text-lg sm:text-2xl font-headline font-black text-[#1a146b]">Rp {{ number_format($totalTunai, 0, ',', '.') }}</span>
            </div>
            <span class="text-[10px] text-[#416900] font-bold mt-1">Fisik di laci kas</span>
        </div>

        <div class="p-3.5 sm:p-5 rounded-2xl bg-white shadow-sm border border-[#e5eeff] flex flex-col justify-between">
            <span class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[#474651]">NON-TUNAI (QRIS &amp; ONLINE)</span>
            <div class="flex items-baseline gap-2 mt-2">
                <span class="text-lg sm:text-2xl font-headline font-black text-[#0b1c30]">Rp {{ number_format($totalNonTunai, 0, ',', '.') }}</span>
            </div>
            <span class="text-[10px] text-[#474651] mt-1">Transfer &amp; Midtrans</span>
        </div>

        <div class="p-3.5 sm:p-5 rounded-2xl bg-white shadow-sm border border-[#e5eeff] flex flex-col justify-between">
            <span class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[#474651]">TOTAL OMSET KASIR</span>
            <div class="flex items-baseline gap-2 mt-2">
                <span class="text-lg sm:text-2xl font-headline font-black text-[#416900]">Rp {{ number_format($totalOmset, 0, ',', '.') }}</span>
            </div>
            <span class="text-[10px] text-[#416900] font-bold mt-1">{{ $periodeBadgeLabel }}</span>
        </div>
    </div>

    <!-- Shift Reconciliation Card & Recent Transactions Table -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
        <!-- Table (8 cols) -->
        <div class="xl:col-span-8 bg-white rounded-2xl p-4 sm:p-6 shadow-sm border border-[#e5eeff] flex flex-col gap-4">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-[#eff4ff]">
                <h2 class="text-sm sm:text-base font-bold text-[#0b1c30]">Daftar Transaksi ({{ $periodeBadgeLabel }} • {{ $transaksis->count() }})</h2>
                <span class="text-xs text-[#474651]">Diperbarui otomatis</span>
            </div>

            {{-- Tampilan Kartu Mobile --}}
            <div class="md:hidden print:hidden flex flex-col gap-3">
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
                    <div class="p-3.5 rounded-xl bg-[#f8faff] border border-[#e5eeff] flex flex-col gap-2">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-xs font-extrabold text-[#0b1c30] truncate">{{ $trxNama }}</p>
                                <p class="text-[11px] font-mono font-bold text-[#1a146b] break-all">{{ $trxCode }}</p>
                                @if ($trx->jadwal?->token_manual && $trx->jadwal?->token_manual !== $trxCode)
                                    <p class="text-[10px] text-[#474651] font-mono">Token: {{ $trx->jadwal->token_manual }}</p>
                                @endif
                            </div>
                            <span class="text-sm font-black text-[#0b1c30] whitespace-nowrap shrink-0">
                                Rp {{ number_format($trx->jumlah, 0, ',', '.') }}
                            </span>
                        </div>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="text-[11px] font-semibold text-[#474651]">{{ $trxCourt }}</span>
                            <span class="px-2 py-0.5 rounded {{ $isCash ? 'bg-[#eff4ff] text-[#1a146b]' : 'bg-[#dce9ff] text-[#1a146b]' }} font-bold text-[10px]">
                                {{ $isCash ? 'Tunai' : 'Online' }}
                            </span>
                            <span class="px-1.5 py-0.5 rounded bg-white border border-gray-200 text-gray-700 font-semibold text-[10px]">
                                {{ $jenisLabel }}
                            </span>
                            @if ($trx->jadwal?->isCancelled())
                                <span class="px-1.5 py-0.5 rounded bg-red-100 text-red-700 font-bold text-[10px]">
                                    Jadwal Dibatalkan
                                </span>
                            @endif
                        </div>
                        <div class="pt-2 border-t border-[#e5eeff] flex items-center justify-between gap-2 text-[11px]">
                            <span class="text-[#474651]">
                                @if ($trx->dibayar_pada)
                                    {{ $trx->dibayar_pada->format('H:i') }} WIB • {{ $trx->dibayar_pada->format('d/m/Y') }}
                                @else
                                    -
                                @endif
                            </span>
                            @if ($trx->jadwal_id)
                                <a href="{{ route('kasir.struk', $trx->jadwal_id) }}" target="_blank" rel="noopener noreferrer"
                                   class="min-h-[40px] inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#eff4ff] hover:bg-[#1a146b] text-[#1a146b] hover:text-white text-[11px] font-bold border border-[#dce9ff] transition-colors shadow-2xs">
                                    <x-lucide-receipt-text class="w-4 h-4 shrink-0" />
                                    <span>Struk</span>
                                </a>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="py-6 text-center text-xs text-[#474651]">
                        Belum ada transaksi tercatat pada sesi ini.
                    </div>
                @endforelse
            </div>

            <div class="hidden md:block print:block overflow-x-auto">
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
        <div class="xl:col-span-4 bg-white rounded-2xl p-4 sm:p-6 shadow-sm border border-[#e5eeff] flex flex-col gap-4">
            <div class="pb-2 border-b border-[#eff4ff]">
                <h3 class="text-sm font-bold text-[#0b1c30]">Formulir Rekonsiliasi Tutup Shift</h3>
                <p class="text-xs text-[#474651]">Pastikan nominal fisik kas cocok dengan sistem.</p>
            </div>

            <div class="p-4 rounded-xl bg-[#eff4ff] border border-[#e5eeff] flex flex-col gap-2 text-xs">
                <div class="flex items-center justify-between text-[#474651]">
                    <span>Kas Tunai Shift Hari Ini ({{ $shiftDateLabel }}):</span>
                    <span class="font-bold text-[#0b1c30]">Rp <span x-text="formatRupiah(cashExpected)"></span></span>
                </div>
                <div class="flex flex-col gap-1.5 mt-2">
               <label for="cash-actual" class="text-[11px] font-bold text-[#0b1c30]">
                    Input Kas Fisik Aktual di Laci (Rp):
                </label>

                <input
                    id="cash-actual"
                    data-testid="cash-actual-input"
                    type="number"
                    min="0"
                    placeholder="Hitung & masukkan uang fisik laci..."
                    x-model="cashActual"
                    @keydown="if (['-', '+', 'e', 'E'].includes($event.key)) $event.preventDefault()"
                    @input="if ($event.target.value !== '' && Number($event.target.value) < 0) cashActual = '0'"
                    class="w-full min-h-[44px] px-3 py-2.5 rounded-xl bg-white text-sm font-bold text-[#0b1c30] border border-[#dce9ff] outline-none focus:ring-2 focus:ring-[#acf847] placeholder:text-xs placeholder:font-normal placeholder:text-[#474651]/70"
                >
            </div>

            <div class="pt-2 border-t border-[#dce9ff] flex items-center justify-between font-bold text-xs">
                <span>Selisih Kas:</span>
                <template x-if="!hasEnteredActual">
                    <span class="text-[#474651] font-semibold">Belum diisi</span>
                </template>
                <template x-if="hasEnteredActual">
                    <span :class="difference === 0 ? 'text-[#416900]' : 'text-[#ba1a1a]'">
                        Rp <span x-text="formatRupiah(difference)">0</span>
                        <span x-text="difference === 0 ? '(Cocok)' : '(Tidak Cocok)'"></span>
                    </span>
                </template>
            </div>

            <button
                type="button"
                data-testid="shift-close-button"
                :disabled="!hasEnteredActual"
                @click="if (hasEnteredActual) { shiftStatus = 'closed'; window.lapanginNotify('Rekonsiliasi kas shift berhasil diverifikasi. Membuka cetak berita acara...'); setTimeout(() => window.print(), 350); }"
                :class="!hasEnteredActual ? 'bg-slate-200 text-slate-500 cursor-not-allowed shadow-none' : 'bg-[#1a146b] hover:bg-[#312e81] text-white shadow-md active:scale-95 cursor-pointer'"
                class="w-full min-h-[44px] py-3 px-4 rounded-xl font-headline font-bold text-xs flex items-center justify-center gap-2 transition-all">
                <x-lucide-clock-alert class="w-4 h-4 shrink-0" x-bind:class="hasEnteredActual ? 'text-[#acf847]' : 'text-slate-400'" />
                <span x-text="hasEnteredActual ? 'Tutup Shift & Cetak Berita Acara' : 'Masukkan Uang Fisik Laci Dahulu'">Tutup Shift &amp; Cetak Berita Acara</span>
            </button>
        </div>
    </div>
</div>
@endsection
