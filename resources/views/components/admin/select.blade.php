@props([
    'name',
    'id' => null,
    'value' => '',
    'options' => [], // array of ['value' => '...', 'label' => '...']
    'placeholder' => 'Pilih opsi',
    'required' => false,
    'xModel' => null,
    'variant' => 'tinted', // 'tinted' | 'white'
    'size' => 'md', // 'xs' | 'sm' | 'md'
    'submitOnChange' => false,
])

@php
    $inputId = $id ?? $name;
    $surfaceClass = $variant === 'white'
        ? 'bg-white border-[#d8deeb] hover:border-[#1a146b]'
        : 'bg-[#eff4ff] border-[#dce9ff] hover:border-[#1a146b]';
    $sizeClass = match ($size) {
        'xs' => 'px-2.5 py-1.5 text-[11px]',
        'sm' => 'px-3 py-2 text-xs',
        default => 'px-4 py-2.5 text-sm',
    };
@endphp

<div
    class="relative"
    x-data="{
        open: false,
        options: @js($options),
        val: @if($xModel) {{ $xModel }} @else @js((string) $value) @endif,
        init() {
            @if($xModel)
                this.$watch('{{ $xModel }}', (v) => { this.val = v !== null && v !== undefined ? String(v) : ''; });
            @endif
        },
        selectOpt(optVal) {
            this.val = String(optVal);
            @if($xModel)
                {{ $xModel }} = String(optVal);
            @endif
            this.open = false;
            @if($submitOnChange)
                this.$nextTick(() => {
                    const form = this.$el.closest('form');
                    if (form) form.submit();
                });
            @endif
        },
        get selectedLabel() {
            const found = this.options.find(o => String(o.value) === String(this.val));
            return found ? found.label : '';
        }
    }"
    @click.outside="open = false"
    @keydown.escape.window="open = false"
>
    <input
        type="hidden"
        id="{{ $inputId }}"
        name="{{ $name }}"
        :value="val"
        @if($required) required @endif
    >

    <button
        type="button"
        @click="open = !open"
        :aria-expanded="open"
        class="w-full rounded-xl border {{ $surfaceClass }} {{ $sizeClass }} font-semibold text-[#0b1c30] flex items-center justify-between gap-2 transition focus:outline-none focus:ring-2 focus:ring-[#1a146b]/25 focus:border-[#1a146b] cursor-pointer text-left"
    >
        <span class="truncate" :class="selectedLabel ? 'text-[#0b1c30]' : 'text-[#474651] font-normal'" x-text="selectedLabel || @js($placeholder)"></span>
        <span class="text-[#474651] transition-transform duration-150 shrink-0" :class="open ? 'rotate-180 text-[#1a146b]' : ''">
            <x-lucide-chevron-down class="w-4 h-4" />
        </span>
    </button>

    <div
        x-show="open"
        x-cloak
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
        x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
        class="absolute left-0 right-0 min-w-[200px] mt-1.5 rounded-2xl bg-white border border-[#e5eeff] shadow-2xl py-1.5 z-[60] max-h-60 overflow-y-auto scrollbar-none"
    >
        <template x-for="opt in options" :key="String(opt.value)">
            <button
                type="button"
                @click="selectOpt(opt.value)"
                class="w-full px-3.5 py-2 text-left text-xs font-semibold flex items-center justify-between gap-2 transition cursor-pointer"
                :class="String(val) === String(opt.value) ? 'bg-[#1a146b] text-white font-bold' : 'text-[#0b1c30] hover:bg-[#eff4ff] hover:text-[#1a146b]'"
            >
                <span class="truncate" x-text="opt.label"></span>
                <span x-show="String(val) === String(opt.value)" class="shrink-0 text-[#acf847]">
                    <x-lucide-check class="w-3.5 h-3.5" />
                </span>
            </button>
        </template>
    </div>
</div>
