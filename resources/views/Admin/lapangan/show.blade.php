@extends('layouts.admin')

@section('title', 'Detail Lapangan - ' . $lapangan->nama)
@section('page-title', 'Detail Lapangan & Tarif')

@section('content')
    <div class="w-full max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">

        {{-- Top Navigation --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <a href="{{ route('admin.lapangan.index') }}" class="inline-flex items-center gap-2 text-xs font-bold text-[#474651] hover:text-[#1a146b] transition-colors">
                <x-lucide-arrow-left class="w-4 h-4 shrink-0" />
                <span>Kembali ke Daftar Lapangan</span>
            </a>
            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('admin.lapangan.edit', $lapangan->id) }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2 bg-[#eff4ff] hover:bg-[#dce9ff] text-[#1a146b] border border-[#dce9ff] font-bold text-xs rounded-xl transition">
                    <x-lucide-pencil class="w-3.5 h-3.5 shrink-0" />
                    <span>Edit Lapangan</span>
                </a>
                <a href="{{ route('admin.harga.create', ['lapangan_id' => $lapangan->id]) }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2 bg-[#1a146b] hover:bg-[#312e81] text-white font-bold text-xs rounded-xl shadow-xs transition">
                    <x-lucide-circle-plus class="w-3.5 h-3.5 text-[#acf847] shrink-0" />
                    <span>Tambah Aturan Tarif</span>
                </a>
            </div>
        </div>

        {{-- Detail Card --}}
        <div class="bg-white rounded-2xl border border-[#e5eeff] shadow-sm overflow-hidden">
            <div class="grid grid-cols-1 md:grid-cols-3">

                {{-- Foto Lapangan --}}
                <div class="bg-[#eff4ff] h-64 md:h-auto min-h-[240px]">
                    <img src="{{ $lapangan->foto_url }}" alt="{{ $lapangan->nama }}"
                         onerror="this.onerror=null; this.src='https://ui-avatars.com/api/?name={{ urlencode($lapangan->nama) }}&background=1a146b&color=acf847&size=512';"
                         class="w-full h-full object-cover">
                </div>

                {{-- Metadata --}}
                <div class="p-6 sm:p-8 md:col-span-2 space-y-4">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <span class="px-3 py-1 rounded-full text-xs font-extrabold bg-[#eff4ff] text-[#1a146b] border border-[#dce9ff]">
                            {{ $lapangan->kategori }}
                        </span>
                        @if ($lapangan->is_active ?? true)
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-[#acf847] text-[#102000]">Aktif</span>
                        @else
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-rose-50 text-rose-700">Nonaktif</span>
                        @endif
                    </div>

                    <h1 class="text-2xl md:text-3xl font-headline font-extrabold text-[#0b1c30] tracking-tight">
                        {{ $lapangan->nama }}
                    </h1>

                    <p class="text-sm text-[#474651] leading-relaxed">
                        {{ $lapangan->deskripsi ?: 'Belum ada deskripsi yang ditambahkan untuk lapangan ini.' }}
                    </p>

                    <div class="pt-4 border-t border-[#e5eeff] grid grid-cols-2 gap-4">
                        <div class="bg-[#eff4ff] border border-[#dce9ff] p-4 rounded-xl">
                            <p class="text-[11px] font-bold text-[#474651] uppercase tracking-wider">Jam Buka</p>
                            <p class="text-xl font-headline font-extrabold text-[#0b1c30] mt-1">{{ substr($lapangan->jam_buka, 0, 5) }} WIB</p>
                        </div>
                        <div class="bg-[#eff4ff] border border-[#dce9ff] p-4 rounded-xl">
                            <p class="text-[11px] font-bold text-[#474651] uppercase tracking-wider">Jam Tutup</p>
                            <p class="text-xl font-headline font-extrabold text-[#0b1c30] mt-1">{{ substr($lapangan->jam_tutup, 0, 5) }} WIB</p>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        {{-- Tabel Seluruh Aturan Harga (Harga Master) --}}
        <div class="bg-white rounded-2xl border border-[#e5eeff] shadow-sm overflow-hidden">
            <div class="px-6 py-5 border-b border-[#e5eeff] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-headline font-extrabold text-[#0b1c30]">Daftar Tarif Master Lapangan Ini</h2>
                    <p class="text-xs text-[#474651] mt-0.5">Referensi tarif operasional weekday, weekend, dan tanggal khusus</p>
                </div>
                <a href="{{ route('admin.harga.create', ['lapangan_id' => $lapangan->id]) }}"
                   class="inline-flex items-center gap-1.5 text-xs font-bold text-[#1a146b] hover:bg-[#dce9ff] bg-[#eff4ff] border border-[#dce9ff] px-3.5 py-2 rounded-xl transition shrink-0">
                    <x-lucide-plus class="w-3.5 h-3.5 shrink-0" />
                    <span>Tambah Tarif</span>
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-[#eff4ff] text-[#474651] uppercase text-xs tracking-wider">
                        <tr>
                            <th class="px-6 py-4 font-bold">Jenis Hari / Tanggal</th>
                            <th class="px-6 py-4 font-bold">Rentang Jam</th>
                            <th class="px-6 py-4 font-bold">Tarif Sewa</th>
                            <th class="px-6 py-4 font-bold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#e5eeff]">
                        @forelse ($lapangan->hargaMasters as $harga)
                            <tr class="hover:bg-[#f8faff] transition-colors">
                                <td class="px-6 py-4">
                                    @if ($harga->tanggal_khusus)
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-rose-50 text-rose-700">
                                            <x-lucide-calendar-days class="w-3.5 h-3.5 shrink-0" />
                                            Tanggal Merah ({{ $harga->tanggal_khusus->format('d M Y') }})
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
                                <td class="px-6 py-4 font-bold text-[#0b1c30] whitespace-nowrap">
                                    Rp {{ number_format($harga->harga, 0, ',', '.') }} <span class="text-xs font-normal text-[#474651]">/ jam</span>
                                </td>
                                <td class="px-6 py-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('admin.harga.edit', $harga->id) }}" class="p-2 text-[#474651] hover:text-[#1a146b] hover:bg-[#eff4ff] rounded-lg transition" title="Edit Tarif" aria-label="Edit Tarif">
                                            <x-lucide-pencil class="w-4 h-4 shrink-0" />
                                        </a>
                                        <form method="POST" action="{{ route('admin.harga.destroy', $harga->id) }}"
                                              data-confirm="Hapus aturan tarif harga ini?" class="inline-block">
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
                                <td colspan="4" class="px-6 py-10 text-center text-[#474651]">
                                    Belum ada aturan tarif master untuk lapangan ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>
@endsection
