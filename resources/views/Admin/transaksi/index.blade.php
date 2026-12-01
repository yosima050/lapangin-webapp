@extends('layouts.admin')

@section('title', 'Data Transaksi - Admin LapangIn')

@section('content')
<div class="w-full px-4 sm:px-6 lg:px-8 py-6 sm:py-8 flex flex-col gap-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl lg:text-3xl font-headline font-extrabold text-[#0b1c30] tracking-tight">
                Data Transaksi
            </h1>
            <p class="mt-1 text-sm text-[#474651]">
                Pantau riwayat dan status pembayaran reservasi lapangan.
            </p>
        </div>

        <a href="{{ route('admin.laporan.index') }}"
           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#1a146b] hover:bg-[#312e81] text-white font-bold text-xs shadow-sm transition shrink-0">
            <x-lucide-bar-chart-3 class="w-4 h-4 text-[#acf847] shrink-0" />
            <span>Buka Laporan &amp; Rekonsiliasi</span>
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-[#e5eeff] shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-[#eff4ff] text-[#474651] uppercase text-xs tracking-wider">
                    <tr>
                        <th class="px-6 py-4 font-bold">No.</th>
                        <th class="px-6 py-4 font-bold">Nama Pelanggan</th>
                        <th class="px-6 py-4 font-bold">Lapangan</th>
                        <th class="px-6 py-4 font-bold">Tanggal Main</th>
                        <th class="px-6 py-4 font-bold">Status Pembayaran</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-[#e5eeff]">
                    @forelse ($transaksis as $transaksi)
                        @php
                            $jadwal = $transaksi->jadwal;
                            $pelanggan = $jadwal?->pelanggan;
                            $status = strtolower($transaksi->status ?? 'pending');

                            $badgeClass = match ($status) {
                                'berhasil', 'settlement', 'capture', 'lunas' => 'bg-[#eaf7d8] text-[#416900]',
                                'pending' => 'bg-amber-50 text-amber-800',
                                'gagal', 'expired', 'expire', 'deny', 'cancel' => 'bg-rose-50 text-rose-700',
                                default => 'bg-slate-100 text-slate-700',
                            };
                        @endphp

                        <tr class="hover:bg-[#f8faff] transition-colors">
                            <td class="px-6 py-4 text-[#474651] font-medium">
                                {{ $transaksis->firstItem() + $loop->index }}
                            </td>

                            <td class="px-6 py-4 font-bold text-[#0b1c30]">
                                {{ $pelanggan?->nama ?? $jadwal?->nama_tamu ?? 'Pelanggan tidak diketahui' }}
                            </td>

                            <td class="px-6 py-4 text-[#474651]">
                                {{ $jadwal?->lapangan?->nama ?? '-' }}
                            </td>

                            <td class="px-6 py-4 text-[#474651] whitespace-nowrap">
                                {{ $jadwal?->tanggal ?? '-' }}
                            </td>

                            <td class="px-6 py-4">
                                <span class="inline-flex rounded-full px-3 py-1 text-xs font-bold {{ $badgeClass }}">
                                    {{ ucfirst($status) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-[#474651]">
                                <x-lucide-receipt-text class="w-8 h-8 text-slate-400 mx-auto mb-2 shrink-0" />
                                <p class="font-semibold text-[#0b1c30]">Belum ada transaksi yang tersedia.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($transaksis->hasPages())
            <div class="px-6 py-4 border-t border-[#e5eeff] bg-[#f8faff]">
                {{ $transaksis->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
