@extends('layouts.admin')

@section('title', 'Manajemen Harga Master - Admin LapangIn')
@section('page-title', 'Manajemen Harga Master')

@section('content')
    <div class="w-full px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">

        {{-- Header & Action --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl lg:text-3xl font-headline font-extrabold text-[#0b1c30] tracking-tight">Aturan Tarif Harga Master</h1>
                <p class="text-sm text-[#474651] mt-1">
                    Atur tarif dasar operasional reguler weekday (Senin–Jumat) dan weekend (Sabtu–Minggu) untuk setiap lapangan.
                </p>
            </div>

            <a href="{{ route('admin.harga.create') }}"
               class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#1a146b] hover:bg-[#312e81] text-white font-headline font-bold text-xs shadow-sm transition shrink-0">
                <x-lucide-circle-plus class="w-4 h-4 text-[#acf847] shrink-0" />
                <span>Tambah Aturan Tarif Baru</span>
            </a>
        </div>

        {{-- Banner Informasi Pengaturan Harga Khusus --}}
        <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-amber-900 text-xs shadow-2xs">
            <div class="flex items-center gap-3">
                <x-lucide-info class="text-amber-700 w-5 h-5 shrink-0" />
                <div>
                    <p class="font-bold">Mencari Pengaturan Tarif Khusus Tanggal Merah &amp; Hari Libur?</p>
                    <p class="text-amber-800 mt-0.5">Halaman ini diperuntukkan untuk tarif master operasional dasar. Seluruh tarif tanggal merah dan penyesuaian khusus kini dikelola terpusat di menu <strong>Pengaturan Harga Khusus</strong>.</p>
                </div>
            </div>
            <a href="{{ route('admin.harga-khusus.index') }}"
               class="px-4 py-2 rounded-xl bg-[#1a146b] hover:bg-[#312e81] text-white font-bold text-xs inline-flex items-center gap-1.5 shrink-0 transition shadow-2xs">
                <span>Buka Pengaturan Harga Khusus</span>
                <x-lucide-arrow-right class="w-4 h-4 shrink-0" />
            </a>
        </div>

        {{-- Filter Box --}}
        @php
            $lapanganFilterOptions = collect([['value' => '', 'label' => 'Semua Lapangan']])
                ->merge($lapangans->map(fn($lap) => ['value' => (string) $lap->id, 'label' => $lap->nama . ' (' . $lap->kategori . ')']))
                ->values()
                ->all();
        @endphp
        <div class="bg-white p-5 sm:p-6 rounded-2xl border border-[#e5eeff] shadow-sm">
            <form method="GET" action="{{ route('admin.harga.index') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
                <div>
                    <label for="lapangan_id" class="block text-xs font-bold uppercase tracking-wider text-[#0b1c30] mb-2">
                        Filter Lapangan
                    </label>
                    <x-admin.select
                        id="lapangan_id"
                        name="lapangan_id"
                        :value="request('lapangan_id', '')"
                        :options="$lapanganFilterOptions"
                    />
                </div>

                <div>
                    <label for="jenis_hari" class="block text-xs font-bold uppercase tracking-wider text-[#0b1c30] mb-2">
                        Filter Jenis Hari
                    </label>
                    <x-admin.select
                        id="jenis_hari"
                        name="jenis_hari"
                        :value="request('jenis_hari', '')"
                        :options="[
                            ['value' => '', 'label' => 'Semua Hari'],
                            ['value' => 'weekday', 'label' => 'Weekday (Senin–Jumat)'],
                            ['value' => 'weekend', 'label' => 'Weekend (Sabtu–Minggu)'],
                            ['value' => 'tanggal_merah', 'label' => 'Tanggal Merah / Khusus'],
                        ]"
                    />
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit" class="flex-1 px-4 py-2.5 bg-[#1a146b] hover:bg-[#312e81] text-white font-bold text-sm rounded-xl transition cursor-pointer">
                        Filter
                    </button>
                    <a href="{{ route('admin.harga.index') }}" class="px-4 py-2.5 bg-[#eff4ff] hover:bg-[#dce9ff] text-[#0b1c30] border border-[#dce9ff] font-bold text-sm rounded-xl transition">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        {{-- Table Container --}}
        <div class="bg-white rounded-2xl border border-[#e5eeff] shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-[#eff4ff] text-[#474651] uppercase text-xs tracking-wider">
                        <tr>
                            <th class="px-6 py-4 font-bold">Lapangan</th>
                            <th class="px-6 py-4 font-bold">Jenis Hari / Tanggal</th>
                            <th class="px-6 py-4 font-bold">Jam Mulai – Selesai</th>
                            <th class="px-6 py-4 font-bold">Tarif Sewa (Rp)</th>
                            <th class="px-6 py-4 font-bold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#e5eeff]">
                        @forelse ($hargaMasters as $harga)
                            <tr class="hover:bg-[#f8faff] transition-colors">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <img src="{{ $harga->lapangan?->foto_url }}" alt="{{ $harga->lapangan?->nama }}" loading="lazy" decoding="async" class="w-10 h-10 rounded-xl object-cover border border-[#e5eeff] shrink-0">
                                        <div class="min-w-0">
                                            <p class="font-bold text-[#0b1c30]">{{ $harga->lapangan?->nama ?: 'Lapangan Terhapus' }}</p>
                                            <p class="text-xs text-[#474651]">{{ $harga->lapangan?->kategori }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @if ($harga->tanggal_khusus)
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-rose-50 text-rose-700">
                                            <x-lucide-calendar-days class="w-3.5 h-3.5 shrink-0" />
                                            Tanggal Merah: {{ $harga->tanggal_khusus->format('d M Y') }}
                                        </span>
                                    @elseif ($harga->jenis_hari === 'weekend')
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-[#eaf7d8] text-[#416900]">
                                            <x-lucide-sun class="w-3.5 h-3.5 shrink-0" />
                                            Weekend (Sabtu–Minggu)
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-[#eff4ff] text-[#1a146b]">
                                            <x-lucide-briefcase class="w-3.5 h-3.5 shrink-0" />
                                            Weekday (Senin–Jumat)
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 font-mono text-xs text-[#474651] whitespace-nowrap">
                                    {{ substr($harga->jam_mulai, 0, 5) }} – {{ substr($harga->jam_selesai, 0, 5) }} WIB
                                </td>
                                <td class="px-6 py-4 font-extrabold text-[#0b1c30] whitespace-nowrap">
                                    Rp {{ number_format($harga->harga, 0, ',', '.') }}
                                </td>
                                <td class="px-6 py-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('admin.harga.edit', $harga->id) }}" class="p-2 text-[#474651] hover:text-[#1a146b] hover:bg-[#eff4ff] rounded-lg transition" title="Edit Tarif" aria-label="Edit Tarif">
                                            <x-lucide-pencil class="w-4 h-4 shrink-0" />
                                        </a>
                                        <form method="POST" action="{{ route('admin.harga.destroy', $harga->id) }}"
                                              data-confirm="Hapus tarif {{ $harga->lapangan?->nama ?? 'Lapangan' }} ({{ $harga->tanggal_khusus ? 'Tanggal Merah ' . $harga->tanggal_khusus->format('d M Y') : ucfirst($harga->jenis_hari) }}, {{ substr($harga->jam_mulai, 0, 5) }}–{{ substr($harga->jam_selesai, 0, 5) }} WIB, Rp {{ number_format($harga->harga, 0, ',', '.') }})?" class="inline-block">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="p-2 text-rose-600 hover:text-rose-700 hover:bg-rose-50 rounded-lg transition cursor-pointer" title="Hapus Tarif" aria-label="Hapus Tarif">
                                                <x-lucide-trash-2 class="w-4 h-4 shrink-0" />
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-12 text-center text-[#474651]">
                                    Belum ada data tarif master yang cocok dengan filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($hargaMasters->hasPages())
                <div class="px-6 py-4 border-t border-[#e5eeff] bg-[#f8faff]">
                    {{ $hargaMasters->links() }}
                </div>
            @endif
        </div>

    </div>
@endsection
