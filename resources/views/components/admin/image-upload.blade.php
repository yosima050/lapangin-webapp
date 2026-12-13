@props([
    'id' => 'foto',
    'name' => 'foto',
    'label' => 'Foto',
    'currentUrl' => null,
    'currentAlt' => 'Foto saat ini',
    'fallbackUrl' => null,
    'maxSizeMb' => 3,
    'hint' => null,
    'aspect' => 'landscape',
])

@php
    $isSquare = $aspect === 'square';
    $thumbClass = $isSquare ? 'w-20 h-20' : 'w-28 h-20';
    $previewClass = $isSquare ? 'w-24 h-24' : 'w-36 h-24';
    $resolvedHint = $hint ?? "Format: JPG, PNG, WEBP. Maksimal {$maxSizeMb}MB.";
@endphp

<div
    x-data="{
        previewUrl: null,
        fileName: '',
        fileSizeText: '',
        fileExt: '',
        errorMessage: '',
        maxBytes: {{ (int) $maxSizeMb }} * 1024 * 1024,
        allowedTypes: ['image/jpeg', 'image/png', 'image/webp'],

        onFileChange(event) {
            const input = event.target;
            const file = input.files && input.files[0];

            this.clearPreview(false);

            if (!file) {
                return;
            }

            const ext = (file.name.split('.').pop() || '').toUpperCase();
            const isAllowedType = this.allowedTypes.includes(file.type) || ['JPG', 'JPEG', 'PNG', 'WEBP'].includes(ext);

            if (!isAllowedType) {
                input.value = '';
                this.errorMessage = 'Format file tidak didukung. Gunakan gambar JPG, PNG, atau WEBP.';
                return;
            }

            const sizeMB = (file.size / (1024 * 1024)).toFixed(2);
            if (file.size > this.maxBytes) {
                input.value = '';
                this.errorMessage = `Ukuran file terlalu besar (${sizeMB} MB). Maksimal ukuran foto adalah {{ (int) $maxSizeMb }}MB.`;
                return;
            }

            this.fileName = file.name;
            this.fileSizeText = `${sizeMB} MB`;
            this.fileExt = ext || 'IMAGE';

            // Gunakan FileReader (data: URL) agar selalu lolos CSP img-src 'self' data: https:
            const reader = new FileReader();
            reader.onload = (e) => {
                this.previewUrl = e.target?.result || null;
            };
            reader.readAsDataURL(file);
        },

        clearPreview(resetInput = true) {
            this.previewUrl = null;
            this.fileName = '';
            this.fileSizeText = '';
            this.fileExt = '';
            this.errorMessage = '';

            if (resetInput && this.$refs.fileInput) {
                this.$refs.fileInput.value = '';
            }
        }
    }"
>
    <label for="{{ $id }}" class="block font-bold text-[#0b1c30] uppercase text-[11px] tracking-wider mb-2">
        {{ $label }}
    </label>

    {{-- Foto Saat Ini (Mode Edit) --}}
    @if ($currentUrl)
        <div class="mb-3 flex flex-wrap items-center gap-4">
            <div class="flex items-center gap-3.5 p-2.5 pr-4 rounded-2xl border border-[#e5eeff] bg-[#f8faff] transition-opacity"
                 :class="previewUrl ? 'opacity-65' : 'opacity-100'">
                <img
                    src="{{ $currentUrl }}"
                    alt="{{ $currentAlt }}"
                    loading="lazy"
                    decoding="async"
                    @if ($fallbackUrl)
                        onerror="this.onerror=null; this.src='{{ $fallbackUrl }}';"
                    @endif
                    class="{{ $thumbClass }} rounded-xl object-cover border border-[#dce9ff] bg-white shadow-2xs shrink-0"
                >
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <p class="text-xs font-bold text-[#0b1c30]">Foto Saat Ini</p>
                        <span x-show="previewUrl" x-cloak class="px-2 py-0.5 rounded-md bg-amber-100 text-amber-800 text-[10px] font-bold">
                            Akan diganti
                        </span>
                    </div>
                    <p class="text-[11px] text-[#474651] mt-0.5">
                        Pilih file baru di bawah jika ingin mengganti gambar.
                    </p>
                </div>
            </div>
        </div>
    @endif

    {{-- File Input --}}
    <input
        x-ref="fileInput"
        type="file"
        name="{{ $name }}"
        id="{{ $id }}"
        accept="image/jpeg,image/png,image/jpg,image/webp"
        @change="onFileChange($event)"
        class="w-full rounded-xl bg-[#eff4ff] border border-[#dce9ff] px-4 py-2.5 text-xs file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-[#1a146b] file:text-white hover:file:bg-[#312e81] transition cursor-pointer @error($name) border-[#ba1a1a] @enderror"
    >
    <p class="text-[11px] text-[#474651] mt-1.5">{{ $resolvedHint }}</p>

    {{-- Client-side Error --}}
    <div x-show="errorMessage" x-cloak x-transition
         class="mt-2.5 p-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs font-bold flex items-center gap-2">
        <x-lucide-circle-alert class="w-4 h-4 text-red-600 shrink-0" />
        <span x-text="errorMessage"></span>
    </div>

    {{-- Live Preview Card --}}
    <div x-show="previewUrl" x-cloak x-transition
         class="mt-3 p-3 rounded-2xl bg-emerald-50/70 border border-emerald-200 flex flex-col sm:flex-row sm:items-center gap-3.5">
        <img
            :src="previewUrl"
            alt="Preview gambar baru"
            class="{{ $previewClass }} rounded-xl object-cover border border-emerald-200 bg-white shadow-xs shrink-0"
        >
        <div class="flex-1 min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1 text-xs font-bold text-emerald-800">
                    <x-lucide-circle-check class="w-4 h-4 text-emerald-600 shrink-0" />
                    <span>{{ $currentUrl ? 'Preview Foto Pengganti' : 'Preview Foto Baru' }}</span>
                </span>
                <span x-text="fileExt"
                      class="px-1.5 py-0.5 rounded bg-white border border-emerald-200 text-[10px] font-mono font-bold text-emerald-700"></span>
            </div>
            <p class="text-xs font-semibold text-[#0b1c30] truncate mt-1" x-text="fileName"></p>
            <p class="text-[11px] text-[#474651] mt-0.5">
                Ukuran: <span class="font-semibold text-[#0b1c30]" x-text="fileSizeText"></span> &middot; Siap diunggah saat form disimpan.
            </p>
        </div>
        <button
            type="button"
            @click="clearPreview(true)"
            class="self-start sm:self-center inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white hover:bg-red-50 border border-emerald-200 hover:border-red-200 text-[11px] font-bold text-[#474651] hover:text-red-700 transition cursor-pointer shrink-0"
        >
            <x-lucide-x class="w-3.5 h-3.5 shrink-0" />
            <span>{{ $currentUrl ? 'Batal Ganti' : 'Hapus' }}</span>
        </button>
    </div>

    @error($name)
        <p class="text-xs text-[#ba1a1a] mt-1.5 font-medium">{{ $message }}</p>
    @enderror
</div>
