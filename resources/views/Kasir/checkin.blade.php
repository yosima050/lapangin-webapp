@extends('layouts.kasir')

@section('title', 'Scanner Barcode & Check-in Kasir • LapangIn')

@section('content')
<div class="w-full px-4 sm:px-6 lg:px-8 py-6 sm:py-8 flex flex-col gap-6">

    {{-- Top Heading & Status Indicator --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-gray-200">
        <div>
            <h1 class="text-2xl sm:text-3xl font-headline font-black text-[#0b1c30] tracking-tight">
                Scan Tiket &amp; Validasi Pelunasan
            </h1>
            <p class="text-xs sm:text-sm text-[#474651] mt-1">
                Arahkan pemindai barcode ke tiket pelanggan untuk memvalidasi kehadiran dan mencetak struk secara langsung.
            </p>
        </div>

        <div class="flex items-center gap-3">
            <div class="px-4 py-2 rounded-2xl bg-white border border-gray-200 shadow-2xs flex items-center gap-3">
                <x-lucide-receipt-text class="w-6 h-6 text-[#1a146b] shrink-0" />
                <div>
                    <p class="text-[10px] uppercase font-bold text-[#474651]">Total Check-In Hari Ini</p>
                    <p class="text-lg font-headline font-black text-[#1a146b]">{{ $totalCheckInToday ?? 0 }} Tiket</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Flash Notifications / Feedback Alert --}}
    @if (session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 flex items-start gap-3 shadow-xs">
            <x-lucide-circle-check class="text-emerald-600 w-6 h-6 shrink-0" />
            <div class="text-xs sm:text-sm">
                <p class="font-bold">Berhasil!</p>
                <p class="mt-0.5">{{ session('success') }}</p>
            </div>
        </div>
    @endif

    @if (session('error'))
        <div class="p-4 rounded-2xl bg-red-50 border border-red-200 text-red-900 flex items-start gap-3 shadow-xs overflow-hidden">
            <x-lucide-circle-alert class="text-red-600 w-6 h-6 shrink-0" />
            <div class="text-xs sm:text-sm min-w-0 flex-1">
                <p class="font-bold">Peringatan / Validasi Gagal</p>
                <p class="mt-0.5 break-all">{{ session('error') }}</p>
            </div>
        </div>
    @endif

    {{-- Main Hardware Scan Input Box --}}
    <div class="bg-white rounded-2xl sm:rounded-3xl p-4 sm:p-6 lg:p-8 shadow-xs border border-gray-100 flex flex-col gap-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 pb-3 border-b border-gray-100">
            <div class="flex items-center gap-2 min-w-0">
                <x-lucide-scan-barcode class="w-5 h-5 text-[#1a146b] shrink-0" />
                <h2 class="text-sm sm:text-base font-headline font-bold text-[#0b1c30]">
                    Input Pemindai Barcode / QR Code Tiket
                </h2>
            </div>
            <span class="self-start sm:self-auto inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#eff4ff] text-[#1a146b] text-[11px] sm:text-xs font-bold border border-[#dce9ff] whitespace-nowrap shrink-0">
                <span class="w-2 h-2 rounded-full bg-[#416900]"></span>
                <span>Auto-Focus Scanner Siap</span>
            </span>
        </div>

        <form id="checkin-form" method="POST" action="{{ route('kasir.checkin.process') }}" class="flex flex-col gap-4">
            @csrf

            <div class="flex flex-col sm:flex-row gap-2.5 sm:gap-3 items-stretch">
                <div class="relative flex-1 min-w-0">
                    <x-lucide-qr-code class="absolute left-3.5 sm:left-4 top-1/2 -translate-y-1/2 w-5 h-5 sm:w-6 sm:h-6 text-gray-400 pointer-events-none shrink-0" />

                    <input
                        id="barcode-input"
                        type="text"
                        name="code"
                        aria-label="Scan barcode atau masukkan kode tiket"
                        required
                        autocomplete="off"
                        placeholder="Scan barcode / ketik kode tiket atau Token manual 6 digit..."
                        class="w-full pl-11 sm:pl-12 pr-4 py-3.5 rounded-2xl border-2 border-indigo-200 bg-[#f8f9ff] text-sm sm:text-base font-mono font-bold text-[#0b1c30] placeholder-gray-400 focus:outline-none focus:border-[#1a146b] focus:bg-white focus:ring-4 focus:ring-indigo-100 transition shadow-inner"
                    >
                </div>

                <button
                    type="submit"
                    data-testid="checkin-submit"
                    class="w-full sm:w-auto min-h-[44px] px-6 py-3 rounded-2xl bg-[#1a146b] hover:bg-[#130f52] text-white text-xs sm:text-sm font-bold shadow-md hover:shadow-lg transition flex items-center justify-center gap-1.5 whitespace-nowrap shrink-0 cursor-pointer"
                >
                    <span>Proses</span>
                    <x-lucide-corner-down-left class="w-4 h-4 shrink-0" />
                </button>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-gray-500 pt-1">
                <span class="flex items-center gap-1.5">
                    <x-lucide-zap class="w-4 h-4 text-emerald-600 shrink-0" />
                    <span>Scanner HID langsung auto-submit saat memindai kode tanpa perlu menekan tombol Enter.</span>
                </span>
                <span class="hidden sm:inline text-gray-400">Tekan ESC untuk mengosongkan kolom input.</span>
            </div>
        </form>
    </div>

    {{-- Two Columns: Riwayat Check-In Baru Saja & Antrean Hari Ini --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        {{-- Column 1: Baru Saja Check-in (Siap Cetak Ulang Struk) --}}
        <div class="bg-white rounded-2xl sm:rounded-3xl p-4 sm:p-6 shadow-xs border border-gray-100 flex flex-col gap-4">
            <div class="flex items-center justify-between pb-3 border-b border-gray-100">
                <div class="flex items-center gap-2">
                    <x-lucide-circle-check-big class="text-emerald-600 w-5 h-5 shrink-0" />
                    <h3 class="text-sm font-headline font-bold text-[#0b1c30]">Baru Saja Check-In (Hari Ini)</h3>
                </div>
                <span class="text-xs text-gray-400 shrink-0">{{ count($recentCheckIns) }} data</span>
            </div>

            <div class="flex flex-col divide-y divide-gray-100">
                @forelse ($recentCheckIns as $item)
                    <div class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 sm:gap-3 first:pt-0 last:pb-0">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-xs font-bold text-gray-800 break-all sm:truncate">
                                    {{ $item->kode_qr ?: $item->token_manual }}
                                </span>
                                <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 text-[10px] font-bold shrink-0">
                                    Checked In
                                </span>
                            </div>
                            <p class="text-xs text-gray-700 font-semibold truncate mt-0.5">
                                {{ $item->nama_tamu ?: ($item->pelanggan?->nama ?? 'Tamu Lapangan') }}
                                <span class="text-gray-400 font-normal">({{ $item->lapangan?->nama }})</span>
                            </p>
                            <p class="text-[11px] text-gray-400 font-mono">
                                Main: {{ substr($item->jam_mulai, 0, 5) }} - {{ substr($item->jam_selesai, 0, 5) }} WIB
                            </p>
                        </div>

                        <a href="{{ route('kasir.struk', $item->id) }}"
                           class="w-full sm:w-auto min-h-[42px] shrink-0 px-3 py-2 rounded-xl bg-gray-50 hover:bg-[#eff4ff] border border-gray-200 text-xs font-bold text-[#1a146b] flex items-center justify-center gap-1.5 transition shadow-2xs">
                            <x-lucide-printer class="w-4 h-4 shrink-0" />
                            <span>Cetak Struk</span>
                        </a>
                    </div>
                @empty
                    <div class="py-6 text-center text-xs text-gray-400">
                        Belum ada tiket yang divalidasi check-in hari ini.
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Column 2: Antrean Jadwal Hari Ini (Belum Check-In) --}}
        <div class="bg-white rounded-2xl sm:rounded-3xl p-4 sm:p-6 shadow-xs border border-gray-100 flex flex-col gap-4">
            <div class="flex items-center justify-between pb-3 border-b border-gray-100">
                <div class="flex items-center gap-2">
                    <x-lucide-clock class="text-amber-600 w-5 h-5 shrink-0" />
                    <h3 class="text-sm font-headline font-bold text-[#0b1c30]">Antrean Main Hari Ini (Belum Check-In)</h3>
                </div>
                <span class="text-xs text-gray-400 shrink-0">{{ count($pendingToday) }} data</span>
            </div>

            <div class="flex flex-col divide-y divide-gray-100">
                @forelse ($pendingToday as $item)
                    <div class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 sm:gap-3 first:pt-0 last:pb-0">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-xs font-bold text-gray-800 break-all sm:truncate">
                                    {{ $item->kode_qr ?: $item->token_manual }}
                                </span>
                                @php
                                    $isPaidFull = in_array($item->status_pembayaran, ['lunas_online', 'lunas', 'lunas_kasir'], true);
                                    $isDpPaid = in_array($item->status_pembayaran, ['dp_terverifikasi', 'dp_lunas'], true);
                                @endphp
                                @if($isPaidFull)
                                    <span class="px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 text-[10px] font-bold shrink-0">
                                        Lunas Online
                                    </span>
                                @elseif($isDpPaid)
                                    <span class="px-2 py-0.5 rounded-md bg-amber-50 text-amber-700 text-[10px] font-bold shrink-0">
                                        DP 50% · Perlu Pelunasan
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded-md bg-rose-50 text-rose-700 text-[10px] font-bold shrink-0">
                                        Belum Bayar (Draft)
                                    </span>
                                @endif
                            </div>
                            <p class="text-xs text-gray-700 font-semibold truncate mt-0.5">
                                {{ $item->nama_tamu ?: ($item->pelanggan?->nama ?? 'Tamu Lapangan') }}
                                <span class="text-gray-400 font-normal">({{ $item->lapangan?->nama }})</span>
                            </p>
                            <p class="text-[11px] text-gray-400 font-mono">
                                Jadwal: {{ substr($item->jam_mulai, 0, 5) }} - {{ substr($item->jam_selesai, 0, 5) }} WIB
                            </p>
                        </div>

                        <form method="POST" action="{{ route('kasir.checkin.process') }}" class="w-full sm:w-auto shrink-0">
                            @csrf
                            <input type="hidden" name="code" value="{{ $item->kode_qr ?: $item->token_manual }}">
                            <button type="submit"
                                    class="w-full sm:w-auto min-h-[42px] px-3 py-2 rounded-xl bg-[#acf847] hover:bg-[#9be338] text-[#1a146b] text-xs font-black flex items-center justify-center gap-1.5 transition shadow-xs cursor-pointer">
                                <x-lucide-user-check class="w-4 h-4 shrink-0" />
                                <span>Check-in</span>
                            </button>
                        </form>
                    </div>
                @empty
                    <div class="py-6 text-center text-xs text-gray-400">
                        Tidak ada antrean jadwal yang tersisa untuk hari ini.
                    </div>
                @endforelse
            </div>
        </div>

    </div>

</div>

{{-- Hardware HID Scanner Script (Auto-Focus Loop & Auto-Submit) --}}
<script>
document.addEventListener('DOMContentLoaded', function () {
    const input = document.getElementById('barcode-input');
    const form = document.getElementById('checkin-form');

    if (!input) return;

    const isDesktop = () => window.matchMedia('(min-width: 1024px)').matches;

    // 1. Fokus otomatis hanya pada layar desktop agar keyboard HP tidak naik otomatis
    if (isDesktop()) {
        input.focus();
    }

    // 2. Pertahankan kursor tetap fokus ke input barcode di desktop meskipun kasir mengklik area lain
    document.addEventListener('click', function (e) {
        if (!isDesktop()) return;
        const isClickingAction = e.target.closest('button, a, input, select, textarea');
        if (!isClickingAction) {
            input.focus();
        }
    });

    // Refokus juga saat window kembali aktif di desktop
    window.addEventListener('focus', function () {
        if (isDesktop()) {
            input.focus();
        }
    });

    // 3. Tangkap keyboard barcode scanner HID (biasanya diakhiri dengan ASCII Enter / KeyCode 13)
    input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            const val = input.value.trim();
            if (val.length > 0) {
                form.submit();
            }
        } else if (e.key === 'Escape') {
            input.value = '';
        }
    });
});
</script>
@endsection

