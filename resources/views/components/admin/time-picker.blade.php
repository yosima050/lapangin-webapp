@props([
    'name',
    'id' => null,
    'value' => '08:00',
    'required' => false,
    'xModel' => null,
    'variant' => 'tinted', // 'tinted' | 'white'
    'size' => 'md', // 'sm' | 'md'
    'step' => 30, // minutes: 30 or 60
])

@php
    $inputId = $id ?? $name;
    $surfaceClass = $variant === 'white'
        ? 'bg-white border-[#d8deeb] hover:border-[#1a146b]'
        : 'bg-[#eff4ff] border-[#dce9ff] hover:border-[#1a146b]';
    $sizeClass = $size === 'sm' ? 'px-3 py-2 text-xs' : 'px-3.5 py-2.5 text-sm';

    $times = [];
    for ($h = 0; $h <= 23; $h++) {
        $hh = str_pad((string) $h, 2, '0', STR_PAD_LEFT);
        $times[] = "{$hh}:00";
        if ((int) $step === 30) {
            $times[] = "{$hh}:30";
        }
    }
    $times[] = '23:59';
@endphp

<div
    class="relative"
    x-data="{
        open: false,
        times: @js($times),
        val: @if($xModel) {{ $xModel }} @else @js(substr((string) $value, 0, 5)) @endif,
        init() {
            @if($xModel)
                this.$watch('{{ $xModel }}', (v) => { this.val = v ? String(v).slice(0, 5) : ''; });
            @endif
        },
        pick(t) {
            this.val = t;
            @if($xModel)
                {{ $xModel }} = t;
            @endif
            this.open = false;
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
        class="w-full rounded-xl border {{ $surfaceClass }} {{ $sizeClass }} font-semibold text-[#0b1c30] flex items-center justify-between gap-2 transition focus:outline-none focus:ring-2 focus:ring-[#1a146b]/25 focus:border-[#1a146b] cursor-pointer"
    >
        <span class="flex items-center gap-2 min-w-0">
            <x-lucide-clock class="w-4 h-4 text-[#1a146b] shrink-0" />
            <span class="font-mono font-bold truncate" x-text="(val || '08:00') + ' WIB'"></span>
        </span>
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
        class="absolute left-0 right-0 min-w-[200px] mt-1.5 rounded-2xl bg-white border border-[#e5eeff] shadow-2xl p-2 z-[60] max-h-56 overflow-y-auto scrollbar-none"
    >
        <div class="grid grid-cols-3 gap-1">
            <template x-for="t in times" :key="t">
                <button
                    type="button"
                    @click="pick(t)"
                    class="py-1.5 px-2 rounded-lg text-xs font-mono font-bold transition cursor-pointer text-center"
                    :class="val === t ? 'bg-[#1a146b] text-[#acf847] shadow-xs' : 'text-[#0b1c30] hover:bg-[#eff4ff] hover:text-[#1a146b]'"
                    x-text="t"
                ></button>
            </template>
        </div>
    </div>
</div>
