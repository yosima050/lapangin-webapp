@extends('layouts.admin')

@section('title', 'Edit Lapangan - Admin LapangIn')
@section('page-title', 'Edit Lapangan')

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
        <h1 class="text-2xl lg:text-3xl font-headline font-extrabold text-[#0b1c30] tracking-tight">Edit Lapangan</h1>
        <p class="text-sm text-[#474651] mt-1">Perbarui detail spesifikasi, foto, jam operasional, atau tarif dasar {{ $lapangan->nama }}.</p>
    </div>

    {{-- Form Card --}}
    <div class="bg-white rounded-2xl border border-[#e5eeff] shadow-sm p-8">
        <form action="{{ route('admin.lapangan.update', $lapangan->id) }}"
              method="POST"
              enctype="multipart/form-data"
              class="space-y-8"
              x-data="{
                  jamBuka: {{ Js::from(old('jam_buka', substr($lapangan->jam_buka, 0, 5))) }},
                  jamTutup: {{ Js::from(old('jam_tutup', substr($lapangan->jam_tutup, 0, 5))) }},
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
            @method('PUT')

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
                        <input type="text" name="nama" id="nama" value="{{ old('nama', $lapangan->nama) }}" required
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
                        <x-admin.kategori-select :value="old('kategori', $lapangan->kategori)" />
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
                                :value="old('jam_buka', substr($lapangan->jam_buka, 0, 5))"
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
                                :value="old('jam_tutup', substr($lapangan->jam_tutup, 0, 5))"
                                x-model="jamTutup"
                                :required="true"
                                size="sm"
                            />
                            @error('jam_tutup')
                                <p class="text-xs text-[#ba1a1a] mt-1 font-medium">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Foto Saat Ini & Upload Baru --}}
                    <div class="md:col-span-2">
                        <label class="block font-bold text-[#0b1c30] uppercase text-[11px] tracking-wider mb-2">
                            Foto Lapangan
                        </label>
                        <div class="flex items-center gap-4 mb-3">
                            <img src="{{ $lapangan->foto_url }}" alt="{{ $lapangan->nama }}" width="64" height="64" loading="lazy" decoding="async"
                                 onerror="this.onerror=null; this.src='https://ui-avatars.com/api/?name={{ urlencode($lapangan->nama) }}&background=1a146b&color=acf847&size=512';"
                                 class="w-16 h-16 rounded-2xl object-cover border border-[#e5eeff] shadow-xs">
                            <div>
                                <p class="text-xs font-bold text-[#0b1c30]">Foto Saat Ini</p>
                                <p class="text-[11px] text-[#474651]">Pilih file baru di bawah jika ingin mengganti gambar.</p>
                            </div>
                        </div>
                        <input type="file" name="foto" id="foto" accept="image/jpeg,image/png,image/jpg,image/webp"
                               class="w-full rounded-xl bg-[#eff4ff] border border-[#e5eeff] px-4 py-2.5 text-xs file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-[#1a146b] file:text-white hover:file:bg-[#312e81] transition cursor-pointer @error('foto') border-[#ba1a1a] @enderror">
                        <p class="text-[11px] text-[#474651] mt-1">Format: JPG, PNG, WEBP. Maksimal 3MB.</p>
                        
                        {{-- Notifikasi Instan Client-side Validasi Ukuran File > 3MB --}}
                        <div id="foto-size-error" class="hidden mt-2 p-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs font-bold flex items-center gap-2"></div>
                        <div id="foto-preview-box" class="hidden mt-2 p-2.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center gap-2">
                            <x-lucide-circle-check class="w-4 h-4 text-emerald-600 shrink-0" />
                            <span id="foto-preview-text"></span>
                        </div>

                        @error('foto')
                            <p class="text-xs text-[#ba1a1a] mt-1 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Deskripsi --}}
                    <div class="md:col-span-2">
                        <label for="deskripsi" class="block font-bold text-[#0b1c30] uppercase text-[11px] tracking-wider mb-1.5">
                            Deskripsi &amp; Fasilitas
                        </label>
                        <textarea name="deskripsi" id="deskripsi" rows="3"
                                  class="w-full rounded-xl bg-[#eff4ff] border border-[#e5eeff] px-4 py-3 text-xs font-medium text-[#0b1c30] focus:bg-white focus:ring-2 focus:ring-[#acf847] outline-none transition">{{ old('deskripsi', $lapangan->deskripsi) }}</textarea>
                        @error('deskripsi')
                            <p class="text-xs text-[#ba1a1a] mt-1 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                </div>
            </div>

            {{-- Bagian 2: Tarif Dasar --}}
            <div>
                <div class="border-b border-[#eff4ff] pb-3 flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-base font-headline font-extrabold text-[#0b1c30] flex items-center gap-2">
                        <x-lucide-banknote class="w-5 h-5 text-[#1a146b] shrink-0" />
                        <span>Tarif Dasar (Harga Master)</span>
                    </h2>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-[#eff4ff] border border-[#dce9ff] text-[11px] font-mono font-bold text-[#1a146b]">
                        <x-lucide-clock class="w-3.5 h-3.5 shrink-0" />
                        <span x-text="jamBuka + ' – ' + jamTutup + ' WIB'">{{ substr($lapangan->jam_buka, 0, 5) }} – {{ substr($lapangan->jam_tutup, 0, 5) }} WIB</span>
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
                                <span x-text="primaryRangeLabel">Tarif Reguler ({{ substr($lapangan->jam_buka, 0, 5) }} – 18:00)</span>
                            </label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-xs font-bold text-[#474651]">Rp</span>
                                <input type="number" name="harga_weekday" id="harga_weekday" value="{{ old('harga_weekday', (int)$hargaWeekdayPagi) }}" min="0"
                                       class="w-full pl-11 pr-4 py-2.5 rounded-xl bg-white border border-[#dce9ff] text-xs font-bold text-[#0b1c30] focus:ring-2 focus:ring-[#acf847] outline-none transition @error('harga_weekday') border-[#ba1a1a] @enderror">
                            </div>
                            @error('harga_weekday')
                                <p class="text-xs text-[#ba1a1a] mt-1 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <div x-show="canSplitNight" x-transition>
                            <label for="harga_weekday_malam" class="block font-bold text-[#0b1c30] text-[11px] mb-1">
                                <span x-text="nightRangeLabel">Tarif Malam (18:00 – {{ substr($lapangan->jam_tutup, 0, 5) }})</span> <span class="text-[10px] text-[#474651] font-normal">(Opsional)</span>
                            </label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-xs font-bold text-[#474651]">Rp</span>
                                <input type="number" name="harga_weekday_malam" id="harga_weekday_malam" value="{{ old('harga_weekday_malam', $hargaWeekdayMalam ? (int)$hargaWeekdayMalam : '') }}" min="0" :disabled="!canSplitNight"
                                       placeholder="Kosongkan jika sama dengan tarif sesi sebelumnya"
                                       class="w-full pl-11 pr-4 py-2.5 rounded-xl bg-white border border-[#dce9ff] text-xs font-bold text-[#0b1c30] focus:ring-2 focus:ring-[#acf847] outline-none transition @error('harga_weekday_malam') border-[#ba1a1a] @enderror">
                            </div>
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
                                <span x-text="primaryRangeLabel">Tarif Reguler ({{ substr($lapangan->jam_buka, 0, 5) }} – 18:00)</span>
                            </label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-xs font-bold text-[#474651]">Rp</span>
                                <input type="number" name="harga_weekend" id="harga_weekend" value="{{ old('harga_weekend', (int)$hargaWeekendPagi) }}" min="0"
                                       class="w-full pl-11 pr-4 py-2.5 rounded-xl bg-white border border-[#dce9ff] text-xs font-bold text-[#0b1c30] focus:ring-2 focus:ring-[#acf847] outline-none transition @error('harga_weekend') border-[#ba1a1a] @enderror">
                            </div>
                            @error('harga_weekend')
                                <p class="text-xs text-[#ba1a1a] mt-1 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <div x-show="canSplitNight" x-transition>
                            <label for="harga_weekend_malam" class="block font-bold text-[#0b1c30] text-[11px] mb-1">
                                <span x-text="nightRangeLabel">Tarif Malam (18:00 – {{ substr($lapangan->jam_tutup, 0, 5) }})</span> <span class="text-[10px] text-[#474651] font-normal">(Opsional)</span>
                            </label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-xs font-bold text-[#474651]">Rp</span>
                                <input type="number" name="harga_weekend_malam" id="harga_weekend_malam" value="{{ old('harga_weekend_malam', $hargaWeekendMalam ? (int)$hargaWeekendMalam : '') }}" min="0" :disabled="!canSplitNight"
                                       placeholder="Kosongkan jika sama dengan tarif sesi sebelumnya"
                                       class="w-full pl-11 pr-4 py-2.5 rounded-xl bg-white border border-[#dce9ff] text-xs font-bold text-[#0b1c30] focus:ring-2 focus:ring-[#acf847] outline-none transition @error('harga_weekend_malam') border-[#ba1a1a] @enderror">
                            </div>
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

            {{-- Bagian 3: Tarif Khusus Tanggal Merah --}}
            <div class="bg-[#eff4ff] p-6 rounded-2xl border border-[#dce9ff]">
                <h3 class="text-xs font-bold text-[#0b1c30] flex items-center gap-1.5 border-b border-[#dce9ff] pb-3">
                    <x-lucide-calendar class="w-4 h-4 text-[#1a146b] shrink-0" />
                    <span>Tarif Khusus Tanggal Merah (Opsional)</span>
                </h3>

                <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                    <div>
                        <label for="tanggal_khusus" class="block font-bold text-[#0b1c30] mb-1">
                            Tanggal Merah / Libur
                        </label>
                        <x-admin.date-picker
                            id="tanggal_khusus"
                            name="tanggal_khusus"
                            :value="old('tanggal_khusus', $hargaKhusus?->tanggal_khusus?->format('Y-m-d') ?? '')"
                            placeholder="Opsional (Tanggal Merah)"
                            :clearable="true"
                            variant="white"
                            size="sm"
                        />
                    </div>

                    <div>
                        <label for="harga_tanggal_merah" class="block font-bold text-[#0b1c30] mb-1">
                            Tarif Khusus Per Jam (Rp)
                        </label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-xs font-bold text-[#474651]">Rp</span>
                            <input type="number" name="harga_tanggal_merah" id="harga_tanggal_merah"
                                   value="{{ old('harga_tanggal_merah', $hargaKhusus ? (int)$hargaKhusus->harga : '') }}" min="0"
                                   placeholder="200000"
                                   class="w-full pl-11 pr-4 py-2.5 rounded-xl border border-[#dce9ff] bg-white text-xs font-bold text-[#0b1c30] focus:ring-2 focus:ring-[#acf847] outline-none transition @error('harga_tanggal_merah') border-[#ba1a1a] @enderror">
                        </div>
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
                    Perbarui Data Lapangan
                </button>
            </div>

        </form>
    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const fotoInput = document.getElementById('foto');
    const errorBox = document.getElementById('foto-size-error');
    const previewBox = document.getElementById('foto-preview-box');
    const previewText = document.getElementById('foto-preview-text');
    const maxSizeBytes = 3 * 1024 * 1024; // 3MB

    if (fotoInput) {
        fotoInput.addEventListener('change', function () {
            if (this.files && this.files[0]) {
                const file = this.files[0];
                const fileSizeMB = (file.size / (1024 * 1024)).toFixed(2);

                if (file.size > maxSizeBytes) {
                    // Reset input seketika
                    this.value = '';
                    if (previewBox) previewBox.classList.add('hidden');
                    if (errorBox) {
                        errorBox.innerHTML = `
                            <x-lucide-circle-alert class="w-4 h-4 text-red-600 shrink-0" />
                            <span>Ukuran file terlalu besar (${fileSizeMB} MB). Maksimal ukuran foto adalah 3MB. Silakan pilih foto lain yang lebih kecil.</span>
                        `;
                        errorBox.classList.remove('hidden');
                    }
                } else {
                    if (errorBox) errorBox.classList.add('hidden');
                    if (previewBox && previewText) {
                        previewText.textContent = `Foto pengganti siap diunggah: ${file.name} (${fileSizeMB} MB)`;
                        previewBox.classList.remove('hidden');
                    }
                }
            } else {
                if (errorBox) errorBox.classList.add('hidden');
                if (previewBox) previewBox.classList.add('hidden');
            }
        });
    }
});
</script>
@endsection
