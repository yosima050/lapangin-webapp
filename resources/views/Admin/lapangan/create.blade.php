@extends('layouts.admin')

@section('title', 'Tambah Lapangan Baru - Admin LapangIn')
@section('page-title', 'Tambah Lapangan Baru')

@section('content')
<div class="w-full px-4 sm:px-6 lg:px-8 py-6 sm:py-8 max-w-5xl mx-auto flex flex-col gap-6">

    {{-- Breadcrumb & Back --}}
    <div class="flex items-center justify-between">
        <a href="{{ route('admin.lapangan.index') }}" class="inline-flex items-center gap-2 text-xs font-bold text-[#474651] hover:text-[#1a146b] transition-colors">
            <x-lucide-arrow-left class="w-4 h-4 shrink-0" />
            <span>Kembali ke Daftar Lapangan</span>
        </a>
    </div>

    <div>
        <h1 class="text-2xl lg:text-3xl font-headline font-extrabold text-[#0b1c30] tracking-tight">Tambah Lapangan Baru</h1>
        <p class="text-sm text-[#474651] mt-1">Lengkapi detail fasilitas, jam operasional, dan tarif dasar lapangan.</p>
    </div>

    {{-- Form Card --}}
    <div class="bg-white rounded-2xl border border-[#e5eeff] shadow-sm p-8">
        <form action="{{ route('admin.lapangan.store') }}"
              method="POST"
              enctype="multipart/form-data"
              class="space-y-8"
              x-data="{
                  jamBuka: {{ Js::from(old('jam_buka', '08:00')) }},
                  jamTutup: {{ Js::from(old('jam_tutup', '23:00')) }},
                  toMinutes(t, isEnd = false) {
                      if (!t) return 0;
                      const s = String(t).slice(0, 5);
                      if (isEnd && (s === '00:00' || s === '24:00')) return 1440;
                      const parts = s.split(':').map(Number);
                      return ((parts[0] || 0) * 60) + (parts[1] || 0);
                  },
                  get canSplitNight() {
                      return this.toMinutes(this.jamBuka, false) < 1080 && this.toMinutes(this.jamTutup, true) > 1080;
                  },
                  get isNightOnly() {
                      return this.toMinutes(this.jamBuka, false) >= 1080;
                  },
                  get primaryRangeLabel() {
                      const start = this.jamBuka || '08:00';
                      const end = this.jamTutup || '23:00';
                      if (this.canSplitNight) return 'Tarif Reguler (' + start + ' – 18:00)';
                      if (this.isNightOnly) return 'Tarif Malam (' + start + ' – ' + end + ')';
                      return 'Tarif Operasional (' + start + ' – ' + end + ')';
                  },
                  get nightRangeLabel() {
                      return 'Tarif Malam (18:00 – ' + (this.jamTutup || '23:00') + ')';
                  }
              }">
            @csrf

            {{-- Bagian 1: Data Utama Lapangan --}}
            <div>
                <div class="border-b border-[#eff4ff] pb-3 flex items-center justify-between">
                    <h2 class="text-base font-headline font-extrabold text-[#0b1c30] flex items-center gap-2">
                        <x-lucide-dribbble class="w-5 h-5 text-[#1a146b] shrink-0" />
                        <span>Informasi Utama Lapangan</span>
                    </h2>
                </div>

                <div class="mt-6 grid grid-cols-1 md:grid-cols-2 gap-5 text-xs">

                    {{-- Nama Lapangan --}}
                    <div class="md:col-span-2">
                        <label for="nama" class="block font-bold text-[#0b1c30] uppercase text-[11px] tracking-wider mb-1.5">
                            Nama Lapangan <span class="text-[#ba1a1a]">*</span>
                        </label>
                        <input type="text" name="nama" id="nama" value="{{ old('nama') }}" required
                               placeholder="Contoh: Lapangan 3 - Vinyl Pro Arena"
                               class="w-full rounded-xl bg-[#eff4ff] border border-[#e5eeff] px-4 py-3 text-xs font-semibold text-[#0b1c30] focus:bg-white focus:ring-2 focus:ring-[#acf847] outline-none transition @error('nama') border-[#ba1a1a] @enderror">
                        @error('nama')
                            <p class="text-xs text-[#ba1a1a] mt-1 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Kategori --}}
                    <div>
                        <label class="block font-bold text-[#0b1c30] uppercase text-[11px] tracking-wider mb-1.5">
                            Kategori Cabang Olahraga <span class="text-[#ba1a1a]">*</span>
                        </label>
                        <x-admin.kategori-select :value="old('kategori')" />
                        @error('kategori')
                            <p class="text-xs text-[#ba1a1a] mt-1 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Jam Buka & Jam Tutup --}}
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="jam_buka" class="block font-bold text-[#0b1c30] uppercase text-[11px] tracking-wider mb-1.5">
                                Jam Buka <span class="text-[#ba1a1a]">*</span>
                            </label>
                            <x-admin.time-picker
                                id="jam_buka"
                                name="jam_buka"
                                :value="old('jam_buka', '08:00')"
                                x-model="jamBuka"
                                :required="true"
                                size="sm"
                            />
                            @error('jam_buka')
                                <p class="text-xs text-[#ba1a1a] mt-1 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="jam_tutup" class="block font-bold text-[#0b1c30] uppercase text-[11px] tracking-wider mb-1.5">
                                Jam Tutup <span class="text-[#ba1a1a]">*</span>
                            </label>
                            <x-admin.time-picker
                                id="jam_tutup"
                                name="jam_tutup"
                                :value="old('jam_tutup', '23:00')"
                                x-model="jamTutup"
                                :required="true"
                                size="sm"
                            />
                            @error('jam_tutup')
                                <p class="text-xs text-[#ba1a1a] mt-1 font-medium">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Upload Foto --}}
                    <div class="md:col-span-2">
                        <x-admin.image-upload
                            id="foto"
                            name="foto"
                            label="Foto Lapangan"
                            :max-size-mb="3"
                            hint="Format: JPG, PNG, WEBP. Maksimal 3MB. Jika dikosongkan, avatar placeholder akan otomatis digunakan."
                            aspect="landscape"
                        />
                    </div>

                    {{-- Deskripsi --}}
                    <div class="md:col-span-2">
                        <label for="deskripsi" class="block font-bold text-[#0b1c30] uppercase text-[11px] tracking-wider mb-1.5">
                            Deskripsi &amp; Fasilitas
                        </label>
                        <textarea name="deskripsi" id="deskripsi" rows="3"
                                  placeholder="Jelaskan spesifikasi lantai (vinyl/interlock), fasilitas AC, tribun penonton, shower..."
                                  class="w-full rounded-xl bg-[#eff4ff] border border-[#e5eeff] px-4 py-3 text-xs font-medium text-[#0b1c30] focus:bg-white focus:ring-2 focus:ring-[#acf847] outline-none transition">{{ old('deskripsi') }}</textarea>
                        @error('deskripsi')
                            <p class="text-xs text-[#ba1a1a] mt-1 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                </div>
            </div>

            {{-- Bagian 2: Manajemen Tarif Dasar (Harga Master) --}}
            <div>
                <div class="border-b border-[#eff4ff] pb-3 flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-base font-headline font-extrabold text-[#0b1c30] flex items-center gap-2">
                        <x-lucide-banknote class="w-5 h-5 text-[#1a146b] shrink-0" />
                        <span>Tarif Dasar (Harga Master)</span>
                    </h2>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-[#eff4ff] border border-[#dce9ff] text-[11px] font-mono font-bold text-[#1a146b]">
                        <x-lucide-clock class="w-3.5 h-3.5 shrink-0" />
                        <span x-text="jamBuka + ' – ' + jamTutup + ' WIB'">{{ old('jam_buka', '08:00') }} – {{ old('jam_tutup', '23:00') }} WIB</span>
                    </span>
                </div>

                <div class="mt-6 grid grid-cols-1 md:grid-cols-2 gap-5 text-xs">

                    {{-- Tarif Weekday --}}
                    <div class="bg-[#eff4ff] p-5 rounded-2xl border border-[#dce9ff] flex flex-col gap-4">
                        <div class="border-b border-[#dce9ff] pb-2">
                            <span class="font-extrabold text-[#0b1c30] uppercase text-[11px] tracking-wider">
                                Tarif Weekday (Senin – Jumat)
                            </span>
                        </div>

                        <div>
                            <label for="harga_weekday" class="block font-bold text-[#0b1c30] text-[11px] mb-1">
                                <span x-text="primaryRangeLabel">Tarif Reguler ({{ old('jam_buka', '08:00') }} – 18:00)</span> <span class="text-[#ba1a1a]">*</span>
                            </label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-xs font-bold text-[#474651]">Rp</span>
                                <input type="number" name="harga_weekday" id="harga_weekday" value="{{ old('harga_weekday', 150000) }}" min="0" required
                                       placeholder="150000"
                                       class="w-full pl-11 pr-4 py-2.5 rounded-xl bg-white border border-[#dce9ff] text-xs font-bold text-[#0b1c30] focus:ring-2 focus:ring-[#acf847] outline-none transition @error('harga_weekday') border-[#ba1a1a] @enderror">
                            </div>
                            @error('harga_weekday')
                                <p class="text-xs text-[#ba1a1a] mt-1 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <div x-show="canSplitNight" x-transition>
                            <label for="harga_weekday_malam" class="block font-bold text-[#0b1c30] text-[11px] mb-1">
                                <span x-text="nightRangeLabel">Tarif Malam (18:00 – {{ old('jam_tutup', '23:00') }})</span> <span class="text-[10px] text-[#474651] font-normal">(Opsional)</span>
                            </label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-xs font-bold text-[#474651]">Rp</span>
                                <input type="number" name="harga_weekday_malam" id="harga_weekday_malam" value="{{ old('harga_weekday_malam', 190000) }}" min="0" :disabled="!canSplitNight"
                                       placeholder="190000"
                                       class="w-full pl-11 pr-4 py-2.5 rounded-xl bg-white border border-[#dce9ff] text-xs font-bold text-[#0b1c30] focus:ring-2 focus:ring-[#acf847] outline-none transition @error('harga_weekday_malam') border-[#ba1a1a] @enderror">
                            </div>
                            <p class="text-[10px] text-[#474651] mt-1">Jika dikosongkan, tarif malam akan otomatis mengikuti tarif sesi sebelumnya.</p>
                            @error('harga_weekday_malam')
                                <p class="text-xs text-[#ba1a1a] mt-1 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <p x-show="!canSplitNight" x-cloak class="text-[11px] text-[#474651] leading-relaxed">
                            Seluruh jam operasional (<span class="font-mono font-semibold text-[#0b1c30]" x-text="jamBuka + ' – ' + jamTutup + ' WIB'"></span>) menggunakan tarif di atas.
                        </p>
                    </div>

                    {{-- Tarif Weekend --}}
                    <div class="bg-[#eff4ff] p-5 rounded-2xl border border-[#dce9ff] flex flex-col gap-4">
                        <div class="border-b border-[#dce9ff] pb-2">
                            <span class="font-extrabold text-[#0b1c30] uppercase text-[11px] tracking-wider">
                                Tarif Weekend (Sabtu – Minggu)
                            </span>
                        </div>

                        <div>
                            <label for="harga_weekend" class="block font-bold text-[#0b1c30] text-[11px] mb-1">
                                <span x-text="primaryRangeLabel">Tarif Reguler ({{ old('jam_buka', '08:00') }} – 18:00)</span> <span class="text-[#ba1a1a]">*</span>
                            </label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-xs font-bold text-[#474651]">Rp</span>
                                <input type="number" name="harga_weekend" id="harga_weekend" value="{{ old('harga_weekend', 175000) }}" min="0" required
                                       placeholder="175000"
                                       class="w-full pl-11 pr-4 py-2.5 rounded-xl bg-white border border-[#dce9ff] text-xs font-bold text-[#0b1c30] focus:ring-2 focus:ring-[#acf847] outline-none transition @error('harga_weekend') border-[#ba1a1a] @enderror">
                            </div>
                            @error('harga_weekend')
                                <p class="text-xs text-[#ba1a1a] mt-1 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <div x-show="canSplitNight" x-transition>
                            <label for="harga_weekend_malam" class="block font-bold text-[#0b1c30] text-[11px] mb-1">
                                <span x-text="nightRangeLabel">Tarif Malam (18:00 – {{ old('jam_tutup', '23:00') }})</span> <span class="text-[10px] text-[#474651] font-normal">(Opsional)</span>
                            </label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-xs font-bold text-[#474651]">Rp</span>
                                <input type="number" name="harga_weekend_malam" id="harga_weekend_malam" value="{{ old('harga_weekend_malam', 215000) }}" min="0" :disabled="!canSplitNight"
                                       placeholder="215000"
                                       class="w-full pl-11 pr-4 py-2.5 rounded-xl bg-white border border-[#dce9ff] text-xs font-bold text-[#0b1c30] focus:ring-2 focus:ring-[#acf847] outline-none transition @error('harga_weekend_malam') border-[#ba1a1a] @enderror">
                            </div>
                            <p class="text-[10px] text-[#474651] mt-1">Jika dikosongkan, tarif malam akan otomatis mengikuti tarif sesi sebelumnya.</p>
                            @error('harga_weekend_malam')
                                <p class="text-xs text-[#ba1a1a] mt-1 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <p x-show="!canSplitNight" x-cloak class="text-[11px] text-[#474651] leading-relaxed">
                            Seluruh jam operasional (<span class="font-mono font-semibold text-[#0b1c30]" x-text="jamBuka + ' – ' + jamTutup + ' WIB'"></span>) menggunakan tarif di atas.
                        </p>
                    </div>

                </div>
            </div>

            {{-- Bagian 3: Tarif Khusus Tanggal Merah (Opsional) --}}
            <div class="bg-[#eff4ff] p-6 rounded-2xl border border-[#dce9ff]">
                <div class="flex items-center justify-between border-b border-[#dce9ff] pb-3">
                    <h3 class="text-xs font-bold text-[#0b1c30] flex items-center gap-1.5">
                        <x-lucide-calendar class="w-4 h-4 text-[#1a146b] shrink-0" />
                        <span>Tarif Khusus Tanggal Merah / Libur Nasional (Opsional)</span>
                    </h3>
                    <span class="text-[10px] text-[#474651]">Bisa diatur sekarang atau nanti</span>
                </div>

                <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                    <div>
                        <label for="tanggal_khusus" class="block font-bold text-[#0b1c30] mb-1">
                            Pilih Tanggal Merah
                        </label>
                        <x-admin.date-picker
                            id="tanggal_khusus"
                            name="tanggal_khusus"
                            :value="old('tanggal_khusus', '')"
                            placeholder="Opsional (Tanggal Merah)"
                            :clearable="true"
                            variant="white"
                            size="sm"
                        />
                        @error('tanggal_khusus')
                            <p class="text-xs text-[#ba1a1a] mt-1 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="harga_tanggal_merah" class="block font-bold text-[#0b1c30] mb-1">
                            Tarif Khusus Per Jam (Rp)
                        </label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-xs font-bold text-[#474651]">Rp</span>
                            <input type="number" name="harga_tanggal_merah" id="harga_tanggal_merah" value="{{ old('harga_tanggal_merah') }}" min="0"
                                   placeholder="200000"
                                   class="w-full pl-11 pr-4 py-2.5 rounded-xl border border-[#dce9ff] bg-white text-xs font-bold text-[#0b1c30] focus:ring-2 focus:ring-[#acf847] outline-none transition @error('harga_tanggal_merah') border-[#ba1a1a] @enderror">
                        </div>
                        @error('harga_tanggal_merah')
                            <p class="text-xs text-[#ba1a1a] mt-1 font-medium">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            {{-- Action Buttons --}}
            <div class="pt-4 flex items-center justify-end gap-3 border-t border-[#eff4ff]">
                <a href="{{ route('admin.lapangan.index') }}"
                   class="px-5 py-2.5 rounded-xl border border-[#dce9ff] text-xs font-bold text-[#474651] hover:bg-[#eff4ff] transition-colors">
                    Batal
                </a>
                <button type="submit"
                        class="px-6 py-2.5 rounded-xl bg-[#1a146b] hover:bg-[#312e81] text-white text-xs font-bold shadow-md transition-all cursor-pointer">
                    Simpan Lapangan Baru ke Database
                </button>
            </div>

        </form>
    </div>

</div>
@endsection
