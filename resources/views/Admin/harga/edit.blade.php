@extends('layouts.admin')

@section('title', 'Edit Tarif Master - Admin LapangIn')
@section('page-title', 'Edit Aturan Tarif Master')

@section('content')
    <div class="w-full max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">

        <div class="flex items-center justify-between gap-3">
            <a href="{{ route('admin.harga.index') }}" class="inline-flex items-center gap-2 text-xs font-bold text-[#474651] hover:text-[#1a146b] transition-colors">
                <x-lucide-arrow-left class="w-4 h-4 shrink-0" />
                <span>Kembali ke Manajemen Harga</span>
            </a>
        </div>

        <div>
            <h1 class="text-2xl font-headline font-extrabold text-[#0b1c30] tracking-tight">Edit Aturan Tarif Master</h1>
            <p class="text-sm text-[#474651] mt-1">Perbarui rentang jam atau nominal tarif sewa lapangan.</p>
        </div>

        <div class="bg-white rounded-2xl border border-[#e5eeff] shadow-sm p-6 sm:p-8">
            <form action="{{ route('admin.harga.update', $hargaMaster->id) }}" method="POST" class="space-y-5" x-data="{ submitting: false }" @submit="submitting = true">
                @csrf
                @method('PUT')

                <div>
                    <label for="lapangan_id" class="block text-xs font-bold uppercase tracking-wider text-[#0b1c30]">
                        Pilih Lapangan <span class="text-rose-600">*</span>
                    </label>
                    <select name="lapangan_id" id="lapangan_id" required
                            class="mt-2 w-full rounded-xl border border-[#dce9ff] bg-[#eff4ff] px-4 py-3 text-sm font-medium text-[#0b1c30] focus:bg-white focus:border-[#1a146b] focus:ring-2 focus:ring-[#acf847] outline-none transition @error('lapangan_id') border-rose-500 @enderror">
                        @foreach ($lapangans as $lap)
                            <option value="{{ $lap->id }}" {{ old('lapangan_id', $hargaMaster->lapangan_id) == $lap->id ? 'selected' : '' }}>
                                {{ $lap->nama }} ({{ $lap->kategori }})
                            </option>
                        @endforeach
                    </select>
                    @error('lapangan_id')
                        <p class="text-xs text-rose-600 mt-1 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="jenis_hari" class="block text-xs font-bold uppercase tracking-wider text-[#0b1c30]">
                            Jenis Hari <span class="text-rose-600">*</span>
                        </label>
                        <select name="jenis_hari" id="jenis_hari" required
                                class="mt-2 w-full rounded-xl border border-[#dce9ff] bg-[#eff4ff] px-4 py-3 text-sm font-medium text-[#0b1c30] focus:bg-white focus:border-[#1a146b] focus:ring-2 focus:ring-[#acf847] outline-none transition @error('jenis_hari') border-rose-500 @enderror">
                            <option value="weekday" {{ old('jenis_hari', $hargaMaster->jenis_hari) == 'weekday' ? 'selected' : '' }}>Weekday (Senin–Jumat)</option>
                            <option value="weekend" {{ old('jenis_hari', $hargaMaster->jenis_hari) == 'weekend' ? 'selected' : '' }}>Weekend (Sabtu–Minggu)</option>
                        </select>
                        @error('jenis_hari')
                            <p class="text-xs text-rose-600 mt-1 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="tanggal_khusus" class="block text-xs font-bold uppercase tracking-wider text-[#0b1c30]">
                            Tanggal Merah (Opsional)
                        </label>
                        <input type="date" name="tanggal_khusus" id="tanggal_khusus"
                               value="{{ old('tanggal_khusus', $hargaMaster->tanggal_khusus?->format('Y-m-d')) }}"
                               class="mt-2 w-full rounded-xl border border-[#dce9ff] bg-[#eff4ff] px-4 py-2.5 text-sm font-medium text-[#0b1c30] focus:bg-white focus:border-[#1a146b] focus:ring-2 focus:ring-[#acf847] outline-none transition @error('tanggal_khusus') border-rose-500 @enderror">
                        @error('tanggal_khusus')
                            <p class="text-xs text-rose-600 mt-1 font-medium">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="jam_mulai" class="block text-xs font-bold uppercase tracking-wider text-[#0b1c30]">
                            Jam Mulai <span class="text-rose-600">*</span>
                        </label>
                        <input type="time" name="jam_mulai" id="jam_mulai"
                               value="{{ old('jam_mulai', substr($hargaMaster->jam_mulai, 0, 5)) }}" required
                               class="mt-2 w-full rounded-xl border border-[#dce9ff] bg-[#eff4ff] px-4 py-3 text-sm font-medium text-[#0b1c30] focus:bg-white focus:border-[#1a146b] focus:ring-2 focus:ring-[#acf847] outline-none transition @error('jam_mulai') border-rose-500 @enderror">
                        @error('jam_mulai')
                            <p class="text-xs text-rose-600 mt-1 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="jam_selesai" class="block text-xs font-bold uppercase tracking-wider text-[#0b1c30]">
                            Jam Selesai <span class="text-rose-600">*</span>
                        </label>
                        <input type="time" name="jam_selesai" id="jam_selesai"
                               value="{{ old('jam_selesai', substr($hargaMaster->jam_selesai, 0, 5)) }}" required
                               class="mt-2 w-full rounded-xl border border-[#dce9ff] bg-[#eff4ff] px-4 py-3 text-sm font-medium text-[#0b1c30] focus:bg-white focus:border-[#1a146b] focus:ring-2 focus:ring-[#acf847] outline-none transition @error('jam_selesai') border-rose-500 @enderror">
                        @error('jam_selesai')
                            <p class="text-xs text-rose-600 mt-1 font-medium">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="harga" class="block text-xs font-bold uppercase tracking-wider text-[#0b1c30]">
                        Tarif Harga (Rp) <span class="text-rose-600">*</span>
                    </label>
                    <div class="mt-2 relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-sm font-bold text-[#474651]">Rp</span>
                        <input type="number" name="harga" id="harga"
                               value="{{ old('harga', (int)$hargaMaster->harga) }}" min="0" required
                               class="w-full pl-11 pr-4 py-3 rounded-xl border border-[#dce9ff] bg-[#eff4ff] text-sm font-bold text-[#0b1c30] focus:bg-white focus:border-[#1a146b] focus:ring-2 focus:ring-[#acf847] outline-none transition @error('harga') border-rose-500 @enderror">
                    </div>
                    <p class="text-xs text-[#474651] mt-1">Nilai tarif minimal 0 (tidak boleh negatif).</p>
                    @error('harga')
                        <p class="text-xs text-rose-600 mt-1 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div class="pt-4 flex items-center justify-end gap-3 border-t border-[#e5eeff]">
                    <a href="{{ route('admin.harga.index') }}" class="px-5 py-2.5 rounded-xl bg-[#eff4ff] hover:bg-[#dce9ff] text-xs font-bold text-[#0b1c30] border border-[#dce9ff] transition">
                        Batal
                    </a>
                    <button type="submit" :disabled="submitting" class="px-6 py-2.5 bg-[#1a146b] hover:bg-[#312e81] disabled:opacity-60 disabled:cursor-not-allowed text-white font-bold text-xs rounded-xl transition shadow-sm cursor-pointer"
                            x-text="submitting ? 'Menyimpan...' : 'Perbarui Aturan Tarif'">
                        Perbarui Aturan Tarif
                    </button>
                </div>
            </form>
        </div>

    </div>
@endsection
