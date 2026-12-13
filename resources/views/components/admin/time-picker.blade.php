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
        draft: '',
        init() {
            this.val = this.normalize(this.val) || '08:00';
            this.draft = this.val;
            @if($xModel)
                this.$watch('{{ $xModel }}', (v) => {
                    const clean = v ? String(v).slice(0, 5) : '';
                    this.val = clean;
                    if (document.activeElement !== this.$refs.manualInput) {
                        this.draft = clean;
                    }
                });
            @endif
        },
        normalize(raw) {
            if (!raw) return null;
            const s = String(raw).trim().replace('.', ':');
            if (s === '24:00' || s === '2400' || s === '24') return '23:59';

            let h = null;
            let m = null;

            const colonMatch = s.match(/^(\d{1,2}):(\d{1,2})$/);
            if (colonMatch) {
                h = parseInt(colonMatch[1], 10);
                m = parseInt(colonMatch[2], 10);
            } else if (/^\d{4}$/.test(s)) {
                h = parseInt(s.slice(0, 2), 10);
                m = parseInt(s.slice(2, 4), 10);
            } else if (/^\d{3}$/.test(s)) {
                h = parseInt(s.slice(0, 1), 10);
                m = parseInt(s.slice(1, 3), 10);
            } else if (/^\d{1,2}$/.test(s)) {
                h = parseInt(s, 10);
                m = 0;
            } else {
                return null;
            }

            if (h === 24 && m === 0) return '23:59';
            if (isNaN(h) || isNaN(m) || h < 0 || h > 23 || m < 0 || m > 59) return null;

            return String(h).padStart(2, '0') + ':' + String(m).padStart(2, '0');
        },
        syncValue(t) {
            this.val = t;
            this.draft = t;
            @if($xModel)
                {{ $xModel }} = t;
            @endif
        },
        onManualInput(e) {
            const raw = String(e.target.value || '').replace(/[^\d:]/g, '');
            const isPaste = (e.inputType || '') === 'insertFromPaste';

            let v = raw;
            if (isPaste) {
                const parsedPaste = this.normalize(raw);
                if (parsedPaste) {
                    this.syncValue(parsedPaste);
                    e.target.value = parsedPaste;
                    return;
                }
            }

            // Cegah titik dua ganda (mis. 24::0)
            const firstColon = v.indexOf(':');
            if (firstColon !== -1) {
                v = v.slice(0, firstColon + 1) + v.slice(firstColon + 1).replace(/:/g, '');
            } else if (v.length === 2 && (e.inputType || '') !== 'deleteContentBackward') {
                v = v + ':';
            }

            if (v.length > 5) v = v.slice(0, 5);
            this.draft = v;
            e.target.value = v;

            if (/^\d{2}:\d{2}$/.test(v)) {
                const parsed = this.normalize(v);
                if (parsed) {
                    this.val = parsed;
                    @if($xModel)
                        {{ $xModel }} = parsed;
                    @endif
                }
            }
        },
        commitManual() {
            const parsed = this.normalize(this.draft);
            if (parsed) {
                this.syncValue(parsed);
            } else {
                this.draft = this.val || '08:00';
            }
        },
        pick(t) {
            this.syncValue(t);
            this.open = false;
        }
    }"
    @click.outside="commitManual(); open = false"
    @keydown.escape.window="open = false"
>
    <input
        type="hidden"
        id="{{ $inputId }}"
        name="{{ $name }}"
        :value="val"
        @if($required) required @endif
    >

    <div
        class="w-full rounded-xl border {{ $surfaceClass }} {{ $sizeClass }} font-semibold text-[#0b1c30] flex items-center justify-between gap-2 transition focus-within:ring-2 focus-within:ring-[#1a146b]/25 focus-within:border-[#1a146b] focus-within:bg-white"
    >
        <div class="flex items-center gap-2 min-w-0 flex-1">
            <x-lucide-clock class="w-4 h-4 text-[#1a146b] shrink-0" />
            <input
                x-ref="manualInput"
                type="text"
                inputmode="numeric"
                maxlength="5"
                placeholder="HH:MM"
                x-model="draft"
                @input="onManualInput($event)"
                @focus="open = true"
                @blur="commitManual()"
                @keydown.enter.prevent="commitManual(); open = false; $el.blur()"
                aria-label="Input jam (HH:MM)"
                class="w-12 bg-transparent border-0 p-0 font-mono font-bold text-[#0b1c30] focus:outline-none focus:ring-0 placeholder:text-[#474651]/60"
            >
            <span class="font-mono text-[11px] font-bold text-[#474651] shrink-0 select-none">WIB</span>
        </div>

        <button
            type="button"
            @click="open = !open"
            :aria-expanded="open"
            aria-label="Pilih jam dari daftar"
            class="text-[#474651] hover:text-[#1a146b] transition-transform duration-150 shrink-0 cursor-pointer p-0.5"
            :class="open ? 'rotate-180 text-[#1a146b]' : ''"
        >
            <x-lucide-chevron-down class="w-4 h-4" />
        </button>
    </div>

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
        <p class="px-2 pt-0.5 pb-1.5 text-[10px] font-medium text-[#474651]">
            Ketik langsung (mis. <span class="font-mono font-bold text-[#0b1c30]">07:15</span>) atau pilih cepat:
        </p>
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
