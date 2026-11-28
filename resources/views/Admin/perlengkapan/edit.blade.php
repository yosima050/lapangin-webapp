@extends('layouts.admin')

@section('title', 'Edit Perlengkapan - Admin LapangIn')

@section('content')
<div class="w-full max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">
    <div>
        <a href="{{ route('admin.perlengkapan.index') }}" class="inline-flex items-center gap-2 text-xs font-bold text-[#474651] hover:text-[#1a146b] transition-colors">
            <x-lucide-arrow-left class="w-4 h-4 shrink-0" />
            <span>Kembali ke Daftar Perlengkapan</span>
        </a>
    </div>

    <div>
        <h1 class="text-2xl lg:text-3xl font-headline font-extrabold text-[#0b1c30] tracking-tight">
            Edit Perlengkapan
        </h1>
        <p class="mt-1 text-sm text-[#474651]">
            Perbarui informasi, harga, dan pengaturan lapangan yang menyediakan perlengkapan ini.
        </p>
    </div>

    @if ($errors->any())
        <div class="rounded-2xl bg-rose-50 border border-rose-200 p-4 text-rose-700 text-xs">
            <p class="font-bold mb-1.5 flex items-center gap-1.5">
                <x-lucide-circle-alert class="w-4 h-4 shrink-0" />
                <span>Periksa kembali isian berikut:</span>
            </p>
            <ul class="list-disc pl-5 space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="rounded-2xl bg-white border border-[#e5eeff] p-6 sm:p-8 shadow-sm">
        <form action="{{ route('admin.perlengkapan.update', $perlengkapan->id) }}"
              method="POST"
              enctype="multipart/form-data"
              class="space-y-5"
              x-data="{ submitting: false }"
              @submit="submitting = true">
            @csrf
            @method('PUT')

            <div>
                <label for="nama" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#0b1c30]">
                    Nama Perlengkapan <span class="text-rose-600">*</span>
                </label>
                <input
                    type="text"
                    id="nama"
                    name="nama"
                    value="{{ old('nama', $perlengkapan->nama) }}"
                    required
                    maxlength="100"
                    class="w-full rounded-xl border border-[#dce9ff] bg-[#eff4ff] px-4 py-3 text-sm font-medium text-[#0b1c30] focus:bg-white focus:border-[#1a146b] focus:ring-2 focus:ring-[#acf847] outline-none transition"
                >
            </div>

            <div>
                <label for="deskripsi" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#0b1c30]">
                    Deskripsi
                </label>
                <textarea
                    id="deskripsi"
                    name="deskripsi"
                    rows="3"
                    class="w-full rounded-xl border border-[#dce9ff] bg-[#eff4ff] px-4 py-3 text-sm font-medium text-[#0b1c30] focus:bg-white focus:border-[#1a146b] focus:ring-2 focus:ring-[#acf847] outline-none transition"
                >{{ old('deskripsi', $perlengkapan->deskripsi) }}</textarea>
            </div>

            <div>
                <label for="harga" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#0b1c30]">
                    Harga Sewa per Sesi (Rp) <span class="text-rose-600">*</span>
                </label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-sm font-bold text-[#474651]">Rp</span>
                    <input
                        type="number"
                        id="harga"
                        name="harga"
                        value="{{ old('harga', $perlengkapan->harga) }}"
                        required
                        min="0"
                        step="0.01"
                        class="w-full rounded-xl border border-[#dce9ff] bg-[#eff4ff] pl-11 pr-4 py-3 text-sm font-bold text-[#0b1c30] focus:bg-white focus:border-[#1a146b] focus:ring-2 focus:ring-[#acf847] outline-none transition"
                    >
                </div>
            </div>

            {{-- Pemilihan Lapangan untuk Add-On --}}
            <div>
                <span class="mb-1 block text-xs font-bold uppercase tracking-wider text-[#0b1c30]">
                    Tersedia di Lapangan Mana Saja
                </span>
                <p class="mb-3 text-xs text-[#474651]">
                    Pilih lapangan yang menyediakan add-on ini (misal: Rompi &amp; Bola untuk Futsal, Raket untuk Badminton).
                    <strong class="text-[#1a146b]">Jika tidak ada yang dicentang, perlengkapan ini otomatis berlaku untuk semua lapangan.</strong>
                </p>

                @php
                    $selectedLapanganIds = old('lapangan_ids', $perlengkapan->lapangans->pluck('id')->toArray());
                @endphp

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 p-4 rounded-xl border border-[#e5eeff] bg-[#f8faff]">
                    @foreach($lapangans as $lap)
                        <label class="flex items-start gap-3 p-3 rounded-xl border border-[#dce9ff] bg-white hover:border-[#1a146b] cursor-pointer transition">
                            <input type="checkbox" name="lapangan_ids[]" value="{{ $lap->id }}"
                                @checked(in_array($lap->id, $selectedLapanganIds))
                                class="h-4 w-4 mt-0.5 rounded text-[#1a146b] focus:ring-[#acf847]">
                            <div class="flex flex-col min-w-0">
                                <span class="text-xs font-bold text-[#0b1c30] leading-snug">{{ $lap->nama }}</span>
                                <span class="text-[11px] text-[#474651] font-medium">Kategori: {{ $lap->kategori }}</span>
                            </div>
                        </label>
                    @endforeach
                </div>
            </div>

            <div>
                <label for="gambar" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#0b1c30]">
                    Gambar Perlengkapan
                </label>

                @if ($perlengkapan->gambar)
                    <div class="mb-3 flex items-center gap-4">
                        <img
                            src="{{ asset('storage/' . $perlengkapan->gambar) }}"
                            alt="{{ $perlengkapan->nama }}"
                            width="80"
                            height="80"
                            loading="lazy"
                            decoding="async"
                            class="h-20 w-20 rounded-xl object-cover border border-[#e5eeff] shadow-2xs shrink-0"
                        >
                        <div>
                            <p class="text-xs font-bold text-[#0b1c30]">Gambar saat ini</p>
                            <p class="text-xs text-[#474651]">Pilih file baru di bawah jika ingin mengganti gambar.</p>
                        </div>
                    </div>
                @endif

                <input
                    type="file"
                    id="gambar"
                    name="gambar"
                    accept=".jpg,.jpeg,.png,.webp"
                    class="w-full rounded-xl bg-[#eff4ff] border border-[#dce9ff] px-4 py-2.5 text-xs file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-[#1a146b] file:text-white hover:file:bg-[#312e81] transition cursor-pointer"
                >
                <p class="mt-1.5 text-xs text-[#474651]">
                    Format JPG, PNG, atau WEBP. Maksimal 2 MB.
                </p>
            </div>

            <div>
                <label class="flex items-center gap-2.5 text-sm font-semibold text-[#0b1c30] cursor-pointer">
                    <input
                        type="checkbox"
                        name="is_active"
                        value="1"
                        {{ old('is_active', $perlengkapan->is_active) ? 'checked' : '' }}
                        class="h-4 w-4 rounded text-[#1a146b]"
                    >
                    <span>Perlengkapan aktif dan tersedia untuk disewa pelanggan &amp; kasir</span>
                </label>
            </div>

            <div class="pt-4 border-t border-[#e5eeff] flex flex-wrap items-center justify-end gap-3">
                <a
                    href="{{ route('admin.perlengkapan.index') }}"
                    class="rounded-xl bg-[#eff4ff] hover:bg-[#dce9ff] border border-[#dce9ff] px-5 py-2.5 text-xs font-bold text-[#0b1c30] transition"
                >
                    Batal
                </a>

                <button
                    type="submit"
                    :disabled="submitting"
                    class="rounded-xl bg-[#1a146b] hover:bg-[#312e81] disabled:opacity-60 disabled:cursor-not-allowed px-6 py-2.5 text-xs font-bold text-white transition shadow-sm cursor-pointer"
                    x-text="submitting ? 'Menyimpan...' : 'Simpan Perubahan'"
                >
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
