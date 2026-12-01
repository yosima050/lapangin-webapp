@props(['value' => ''])

@php
    $presets = ['Futsal', 'Badminton', 'Mini Soccer', 'Basket', 'Tenis', 'Padel', 'Voli', 'Pickleball', 'Sepak Bola', 'Tenis Meja', 'Squash'];
    $initialVal = trim((string) $value);
    $isInitialCustom = $initialVal !== '' && !in_array($initialVal, $presets, true);
@endphp

<div class="relative"
     x-data="{
         open: false,
         presets: {{ Js::from($presets) }},
         selected: @js($isInitialCustom ? '__custom__' : $initialVal),
         customText: @js($isInitialCustom ? $initialVal : ''),
         get isCustom() {
             return this.selected === '__custom__';
         },
         get finalValue() {
             return this.isCustom ? this.customText.trim() : this.selected;
         },
         get buttonLabel() {
             if (this.isCustom) return this.customText.trim() || 'Lainnya (Ketik Sendiri)';
             return this.selected || 'Pilih Cabang Olahraga';
         },
         choose(val) {
             this.selected = val;
             this.open = false;
             if (val === '__custom__') {
                 this.$nextTick(() => this.$refs.customInput && this.$refs.customInput.focus());
             }
         }
     }"
     @click.outside="open = false"
     @keydown.escape.window="open = false">

    <input type="hidden" name="kategori" :value="finalValue" required>

    <button type="button"
            @click="open = !open"
            :aria-expanded="open"
            class="w-full flex items-center justify-between gap-2 rounded-xl border px-3.5 py-3 text-left text-xs font-semibold transition cursor-pointer @error('kategori') border-[#ba1a1a] @enderror"
            :class="open ? 'bg-white border-[#1a146b] ring-2 ring-[#acf847]/60 text-[#0b1c30]' : 'bg-[#eff4ff] border-[#e5eeff] hover:border-[#1a146b]/30 text-[#0b1c30]'">
        <span class="flex items-center gap-2.5 min-w-0">
            <x-icons.sport class="w-4 h-4 text-[#1a146b] shrink-0" />
            <span class="truncate" :class="!finalValue && !isCustom ? 'text-gray-400 font-medium' : 'text-[#0b1c30] font-bold'" x-text="buttonLabel"></span>
        </span>
        <span class="shrink-0 transition-transform duration-150" :class="open ? 'rotate-180 text-[#1a146b]' : 'text-gray-500'">
            <x-lucide-chevron-down class="w-4 h-4" />
        </span>
    </button>

    {{-- Custom Dropdown List --}}
    <div x-show="open"
         x-cloak
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0 -translate-y-1 scale-[0.98]"
         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
         x-transition:leave-end="opacity-0 -translate-y-1 scale-[0.98]"
         class="absolute left-0 right-0 mt-1.5 z-40 rounded-2xl bg-white border border-[#dce9ff] shadow-xl shadow-[#0b1c30]/12 p-1.5 max-h-64 overflow-y-auto scrollbar-none">
        <div class="space-y-0.5">
            <template x-for="item in presets" :key="item">
                <button type="button"
                        @click="choose(item)"
                        class="w-full flex items-center justify-between gap-2 rounded-xl px-3 py-2 text-left text-xs transition cursor-pointer"
                        :class="selected === item ? 'bg-[#1a146b] text-white font-bold shadow-xs' : 'text-[#0b1c30] font-semibold hover:bg-[#f4f7ff] hover:text-[#1a146b]'">
                    <span x-text="item"></span>
                    <span x-show="selected === item" class="shrink-0">
                        <x-lucide-check class="w-3.5 h-3.5 text-[#acf847]" />
                    </span>
                </button>
            </template>
        </div>

        <div class="my-1.5 border-t border-dashed border-gray-200"></div>

        <button type="button"
                @click="choose('__custom__')"
                class="w-full flex items-center justify-between gap-2 rounded-xl px-3 py-2 text-left text-xs transition cursor-pointer"
                :class="isCustom ? 'bg-[#1a146b] text-white font-bold shadow-xs' : 'text-[#416900] font-bold hover:bg-[#f4fbe6]'">
            <span class="flex items-center gap-1.5">
                <x-lucide-plus class="w-3.5 h-3.5 shrink-0" />
                <span>Lainnya (Ketik Sendiri)</span>
            </span>
            <span x-show="isCustom" class="shrink-0">
                <x-lucide-check class="w-3.5 h-3.5 text-[#acf847]" />
            </span>
        </button>
    </div>

    {{-- Input Manual Muncul Saat Pilih "Lainnya" --}}
    <div x-show="isCustom" x-cloak class="mt-2">
        <input type="text"
               x-ref="customInput"
               x-model="customText"
               :required="isCustom"
               placeholder="Ketik nama cabang olahraga (contoh: Biliar, Panahan, Wall Climbing)"
               class="w-full rounded-xl bg-white border border-[#1a146b]/40 px-3.5 py-2.5 text-xs font-semibold text-[#0b1c30] placeholder-gray-400 focus:border-[#1a146b] focus:ring-2 focus:ring-[#acf847]/60 outline-none transition">
    </div>
</div>
