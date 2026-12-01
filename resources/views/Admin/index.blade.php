@extends('layouts.admin')

@section('title', 'Dashboard Admin - LapangIn')
@section('page-title', 'Dashboard Utama')

@section('content')
    <div class="w-full px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">

        {{-- Operational Header --}}
        <div class="bg-white rounded-2xl border border-[#e5eeff] p-6 sm:p-7 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-5">
            <div class="min-w-0">
                <h1 class="text-2xl sm:text-3xl font-headline font-extrabold text-[#0b1c30] tracking-tight">
                    Selamat Datang, {{ Auth::user()->nama ?? 'Admin' }}
                </h1>
                <p class="text-sm text-[#474651] mt-1 max-w-2xl">
                    Kelola data lapangan, atur tarif dasar weekday/weekend, dan pantau aktivitas reservasi venue hari ini.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3 shrink-0">
                <a href="{{ route('admin.lapangan.create') }}"
                   class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#1a146b] hover:bg-[#312e81] text-white font-headline font-bold text-xs shadow-sm transition">
                    <x-lucide-circle-plus class="w-4 h-4 text-[#acf847] shrink-0" />
                    <span>Tambah Lapangan Baru</span>
                </a>
                <a href="{{ route('admin.harga.create') }}"
                   class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#eff4ff] hover:bg-[#dce9ff] text-[#1a146b] border border-[#dce9ff] font-headline font-bold text-xs transition">
                    <x-lucide-banknote class="w-4 h-4 shrink-0" />
                    <span>Tambah Aturan Tarif</span>
                </a>
            </div>
        </div>

        {{-- Statistics Grid --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">

            <div class="bg-white rounded-2xl border border-[#e5eeff] p-5 shadow-sm hover:shadow-md transition">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#474651]">Total Lapangan</p>
                    <span class="w-10 h-10 rounded-xl bg-[#eff4ff] text-[#1a146b] flex items-center justify-center shrink-0">
                        <x-icons.sport class="w-5 h-5" />
                    </span>
                </div>
                <p class="text-3xl font-headline font-black text-[#0b1c30] mt-3">{{ $totalLapangan }}</p>
                <a href="{{ route('admin.lapangan.index') }}" class="text-xs font-bold text-[#1a146b] hover:underline mt-2 inline-flex items-center gap-1">
                    <span>Kelola Lapangan</span>
                    <x-lucide-arrow-right class="w-3.5 h-3.5 shrink-0" />
                </a>
            </div>

            <div class="bg-white rounded-2xl border border-[#e5eeff] p-5 shadow-sm hover:shadow-md transition">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#474651]">Aturan Tarif Harga</p>
                    <span class="w-10 h-10 rounded-xl bg-[#eaf7d8] text-[#416900] flex items-center justify-center shrink-0">
                        <x-lucide-banknote class="w-5 h-5" />
                    </span>
                </div>
                <p class="text-3xl font-headline font-black text-[#0b1c30] mt-3">{{ $totalHargaMaster }}</p>
                <a href="{{ route('admin.harga.index') }}" class="text-xs font-bold text-[#416900] hover:underline mt-2 inline-flex items-center gap-1">
                    <span>Kelola Tarif Master</span>
                    <x-lucide-arrow-right class="w-3.5 h-3.5 shrink-0" />
                </a>
            </div>

            <div class="bg-white rounded-2xl border border-[#e5eeff] p-5 shadow-sm hover:shadow-md transition">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#474651]">Jadwal Hari Ini</p>
                    <span class="w-10 h-10 rounded-xl bg-amber-50 text-amber-700 flex items-center justify-center shrink-0">
                        <x-lucide-calendar-days class="w-5 h-5" />
                    </span>
                </div>
                <p class="text-3xl font-headline font-black text-[#0b1c30] mt-3">{{ $totalBookingHariIni }}</p>
                <p class="text-xs text-[#474651] mt-2">Reservasi terdaftar hari ini</p>
            </div>

            <div class="bg-white rounded-2xl border border-[#e5eeff] p-5 shadow-sm hover:shadow-md transition">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#474651]">Pelanggan Terdaftar</p>
                    <span class="w-10 h-10 rounded-xl bg-sky-50 text-sky-700 flex items-center justify-center shrink-0">
                        <x-lucide-users class="w-5 h-5" />
                    </span>
                </div>
                <p class="text-3xl font-headline font-black text-[#0b1c30] mt-3">{{ $totalPelanggan }}</p>
                <p class="text-xs text-[#474651] mt-2">Akun pelanggan aktif</p>
            </div>

        </div>

        {{-- Lapangan Terbaru Section --}}
        <div class="bg-white rounded-2xl border border-[#e5eeff] shadow-sm overflow-hidden">
            <div class="px-6 py-5 border-b border-[#e5eeff] flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-headline font-extrabold text-[#0b1c30]">Daftar Lapangan Terbaru</h2>
                    <p class="text-xs text-[#474651] mt-0.5">Ringkasan data lapangan dan tarif dasar operasional</p>
                </div>
                <a href="{{ route('admin.lapangan.index') }}" class="text-xs font-bold text-[#1a146b] hover:underline inline-flex items-center gap-1 shrink-0">
                    <span>Lihat Semua ({{ $totalLapangan }})</span>
                    <x-lucide-arrow-right class="w-3.5 h-3.5 shrink-0" />
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-[#eff4ff] text-[#474651] uppercase text-xs tracking-wider">
                        <tr>
                            <th class="px-6 py-3.5 font-bold">Lapangan</th>
                            <th class="px-6 py-3.5 font-bold">Kategori</th>
                            <th class="px-6 py-3.5 font-bold">Jam Operasional</th>
                            <th class="px-6 py-3.5 font-bold">Tarif Weekday</th>
                            <th class="px-6 py-3.5 font-bold">Tarif Weekend</th>
                            <th class="px-6 py-3.5 font-bold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#e5eeff]">
                        @forelse ($lapangansTerbaru as $lapangan)
                            @php
                                $weekdayPrice = $lapangan->hargaMasters->whereNull('tanggal_khusus')->where('jenis_hari', 'weekday')->first()?->harga;
                                $weekendPrice = $lapangan->hargaMasters->whereNull('tanggal_khusus')->where('jenis_hari', 'weekend')->first()?->harga;
                            @endphp
                            <tr class="hover:bg-[#f8faff] transition-colors">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <img src="{{ $lapangan->foto_url }}" alt="{{ $lapangan->nama }}" loading="lazy" decoding="async" class="w-12 h-12 rounded-xl object-cover border border-[#e5eeff] shadow-2xs shrink-0">
                                        <div class="min-w-0">
                                            <p class="font-bold text-[#0b1c30]">{{ $lapangan->nama }}</p>
                                            <p class="text-xs text-[#474651] truncate max-w-xs">{{ $lapangan->deskripsi ?: 'Tidak ada deskripsi' }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-bold bg-[#eff4ff] text-[#1a146b] border border-[#dce9ff]">
                                        {{ $lapangan->kategori }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 font-mono text-xs text-[#474651] whitespace-nowrap">
                                    {{ substr($lapangan->jam_buka, 0, 5) }} – {{ substr($lapangan->jam_tutup, 0, 5) }} WIB
                                </td>
                                <td class="px-6 py-4 font-bold text-[#0b1c30] whitespace-nowrap">
                                    {{ $weekdayPrice ? 'Rp ' . number_format($weekdayPrice, 0, ',', '.') : '-' }}
                                </td>
                                <td class="px-6 py-4 font-bold text-[#416900] whitespace-nowrap">
                                    {{ $weekendPrice ? 'Rp ' . number_format($weekendPrice, 0, ',', '.') : '-' }}
                                </td>
                                <td class="px-6 py-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2">
                                        <a href="{{ route('admin.lapangan.edit', $lapangan->id) }}" class="text-xs font-bold px-3 py-1.5 rounded-lg bg-[#eff4ff] hover:bg-[#dce9ff] text-[#0b1c30] border border-[#dce9ff] transition">
                                            Edit
                                        </a>
                                        <a href="{{ route('admin.lapangan.show', $lapangan->id) }}" class="text-xs font-bold px-3 py-1.5 rounded-lg bg-[#1a146b] hover:bg-[#312e81] text-white transition">
                                            Detail
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-10 text-center text-[#474651]">
                                    Belum ada data lapangan. Silakan klik tombol "Tambah Lapangan Baru".
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>
@endsection
