@props([
    'name',
    'id' => null,
    'value' => '',
    'placeholder' => 'Pilih tanggal',
    'required' => false,
    'clearable' => false,
    'xModel' => null,
    'min' => null,
    'max' => null,
    'autoSubmit' => false,
    'onPick' => null,
    'variant' => 'tinted', // 'tinted' | 'white'
    'size' => 'md', // 'sm' | 'md'
])

@php
    $inputId = $id ?? $name;
    $surfaceClass = $variant === 'white'
        ? 'bg-white border-[#d8deeb] hover:border-[#1a146b]'
        : 'bg-[#eff4ff] border-[#dce9ff] hover:border-[#1a146b]';
    $sizeClass = $size === 'sm' ? 'px-3 py-2 text-xs' : 'px-4 py-2.5 text-sm';
@endphp

<div
    class="relative"
    x-data="{
        open: false,
        val: @if($xModel) {{ $xModel }} @else @js((string) $value) @endif,
        viewYear: 2026,
        viewMonth: 0,
        monthNames: ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'],
        shortMonths: ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'],
        dayNames: ['Min','Sen','Sel','Rab','Kam','Jum','Sab'],
        minDate: @js($min),
        maxDate: @js($max),
        todayIso: '',
        init() {
            const now = new Date();
            const y = now.getFullYear();
            const m = String(now.getMonth() + 1).padStart(2, '0');
            const d = String(now.getDate()).padStart(2, '0');
            this.todayIso = `${y}-${m}-${d}`;
            this.syncCalendarToValue();
            @if($xModel)
                this.$watch('{{ $xModel }}', (v) => {
                    this.val = v || '';
                    this.syncCalendarToValue();
                });
            @endif
        },
        syncCalendarToValue() {
            const base = this.val && /^\d{4}-\d{2}-\d{2}$/.test(this.val) ? this.val : this.todayIso;
            const parts = base.split('-');
            this.viewYear = parseInt(parts[0], 10) || new Date().getFullYear();
            this.viewMonth = (parseInt(parts[1], 10) || 1) - 1;
        },
        setValue(iso) {
            this.val = iso;
            @if($xModel)
                {{ $xModel }} = iso;
            @endif
            this.syncCalendarToValue();
        },
        get displayLabel() {
            if (!this.val || !/^\d{4}-\d{2}-\d{2}$/.test(this.val)) return '';
            const [y, m, d] = this.val.split('-');
            return `${parseInt(d, 10)} ${this.shortMonths[parseInt(m, 10) - 1]} ${y}`;
        },
        get calendarCells() {
            const firstDow = new Date(this.viewYear, this.viewMonth, 1).getDay();
            const totalDays = new Date(this.viewYear, this.viewMonth + 1, 0).getDate();
            const cells = [];
            for (let i = 0; i < firstDow; i++) cells.push({ day: null, iso: '' });
            for (let d = 1; d <= totalDays; d++) {
                const mStr = String(this.viewMonth + 1).padStart(2, '0');
                const dStr = String(d).padStart(2, '0');
                cells.push({ day: d, iso: `${this.viewYear}-${mStr}-${dStr}` });
            }
            return cells;
        },
        prevMonth() {
            if (this.viewMonth === 0) { this.viewMonth = 11; this.viewYear--; }
            else { this.viewMonth--; }
        },
        nextMonth() {
            if (this.viewMonth === 11) { this.viewMonth = 0; this.viewYear++; }
            else { this.viewMonth++; }
        },
        isDisabled(iso) {
            if (!iso) return true;
            if (this.minDate && iso < this.minDate) return true;
            if (this.maxDate && iso > this.maxDate) return true;
            return false;
        },
        pick(iso) {
            if (this.isDisabled(iso)) return;
            this.setValue(iso);
            this.open = false;
            @if($onPick)
                this.$nextTick(() => { {!! $onPick !!} });
            @endif
            @if($autoSubmit)
                this.$nextTick(() => {
                    const form = this.$el.closest('form');
                    if (form) form.submit();
                });
            @endif
        },
        pickToday() {
            if (!this.isDisabled(this.todayIso)) {
                this.pick(this.todayIso);
            }
        },
        clearDate() {
            this.setValue('');
            this.open = false;
        }
    }"
    @set-admin-date.window="if ($event.detail && $event.detail.id === @js($inputId)) { setValue($event.detail.value || ''); }"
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
        @click="open = !open; if (open) syncCalendarToValue();"
        :aria-expanded="open"
        class="w-full rounded-xl border {{ $surfaceClass }} {{ $sizeClass }} font-semibold text-[#0b1c30] flex items-center justify-between gap-2 transition focus:outline-none focus:ring-2 focus:ring-[#1a146b]/25 focus:border-[#1a146b] cursor-pointer"
    >
        <span class="flex items-center gap-2 min-w-0">
            <x-lucide-calendar class="w-4 h-4 text-[#1a146b] shrink-0" />
            <span class="truncate" :class="displayLabel ? 'text-[#0b1c30]' : 'text-[#474651] font-normal'" x-text="displayLabel || @js($placeholder)"></span>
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
        class="absolute left-0 mt-2 w-72 rounded-2xl bg-white border border-[#e5eeff] shadow-2xl p-3.5 z-[60]"
    >
        <div class="flex items-center justify-between mb-3">
            <button type="button" @click="prevMonth()" aria-label="Bulan sebelumnya" class="w-8 h-8 rounded-lg bg-[#eff4ff] hover:bg-[#dce9ff] text-[#1a146b] flex items-center justify-center transition cursor-pointer">
                <x-lucide-chevron-left class="w-4 h-4" />
            </button>
            <span class="text-xs font-extrabold text-[#0b1c30]" x-text="monthNames[viewMonth] + ' ' + viewYear"></span>
            <button type="button" @click="nextMonth()" aria-label="Bulan berikutnya" class="w-8 h-8 rounded-lg bg-[#eff4ff] hover:bg-[#dce9ff] text-[#1a146b] flex items-center justify-center transition cursor-pointer">
                <x-lucide-chevron-right class="w-4 h-4" />
            </button>
        </div>

        <div class="grid grid-cols-7 gap-1 mb-1 text-center">
            <template x-for="dn in dayNames" :key="dn">
                <span class="text-[10px] font-bold uppercase text-[#474651] py-1" x-text="dn"></span>
            </template>
        </div>

        <div class="grid grid-cols-7 gap-1">
            <template x-for="(cell, idx) in calendarCells" :key="idx">
                <button
                    type="button"
                    :disabled="!cell.day || isDisabled(cell.iso)"
                    @click="cell.day && !isDisabled(cell.iso) ? pick(cell.iso) : null"
                    class="h-8 w-full rounded-lg text-xs font-bold flex items-center justify-center transition"
                    :class="{
                        'invisible pointer-events-none': !cell.day,
                        'text-gray-300 cursor-not-allowed': cell.day && isDisabled(cell.iso),
                        'bg-[#1a146b] text-white shadow-xs': cell.day && !isDisabled(cell.iso) && val === cell.iso,
                        'bg-[#eaf7d8] text-[#102000] ring-1 ring-[#416900]/40 hover:bg-[#acf847] cursor-pointer': cell.day && !isDisabled(cell.iso) && val !== cell.iso && cell.iso === todayIso,
                        'text-[#0b1c30] hover:bg-[#eff4ff] hover:text-[#1a146b] cursor-pointer': cell.day && !isDisabled(cell.iso) && val !== cell.iso && cell.iso !== todayIso
                    }"
                    x-text="cell.day || ''"
                ></button>
            </template>
        </div>

        <div class="mt-3 pt-2.5 border-t border-[#e5eeff] flex items-center justify-between gap-2">
            @if($clearable)
                <button type="button" @click="clearDate()" class="text-[11px] font-bold text-[#474651] hover:text-rose-600 px-2 py-1 rounded-lg hover:bg-rose-50 transition cursor-pointer">
                    Kosongkan
                </button>
            @else
                <span></span>
            @endif
            <button type="button" @click="pickToday()" class="text-[11px] font-extrabold text-[#1a146b] bg-[#eff4ff] hover:bg-[#dce9ff] px-2.5 py-1 rounded-lg transition cursor-pointer">
                Hari Ini
            </button>
        </div>
    </div>
</div>
