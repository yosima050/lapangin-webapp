@props([
    'name',
    'id' => null,
    'value' => '',
    'placeholder' => 'Pilih tanggal',
    'required' => false,
    'clearable' => false,
    'multiple' => false,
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

    $fixedHolidays = config('holidays.fixed', []);
    $holidaysByDate = config('holidays.dates', []);

    $initialMultipleValues = [];
    if ($multiple) {
        $rawList = is_array($value) ? $value : (is_string($value) && $value !== '' ? explode(',', $value) : []);
        $initialMultipleValues = collect($rawList)
            ->map(fn ($v) => trim((string) $v))
            ->filter(fn ($v) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $v))
            ->unique()
            ->sort()
            ->values()
            ->all();
    }
@endphp

<div
    class="relative"
    x-data="{
        open: false,
        multiple: @js((bool) $multiple),
        val: @if($xModel && !$multiple) {{ $xModel }} @else @js($multiple ? '' : (string) $value) @endif,
        vals: @js($initialMultipleValues),
        viewYear: 2026,
        viewMonth: 0,
        monthNames: ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'],
        shortMonths: ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'],
        dayNames: ['Min','Sen','Sel','Rab','Kam','Jum','Sab'],
        fixedHolidays: @js($fixedHolidays),
        holidaysByDate: @js($holidaysByDate),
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
            @if($xModel && !$multiple)
                this.$watch('{{ $xModel }}', (v) => {
                    this.val = v || '';
                    this.syncCalendarToValue();
                });
            @endif
        },
        syncCalendarToValue() {
            const firstSelected = this.multiple ? (this.vals[0] || '') : this.val;
            const base = firstSelected && /^\d{4}-\d{2}-\d{2}$/.test(firstSelected) ? firstSelected : this.todayIso;
            const parts = base.split('-');
            this.viewYear = parseInt(parts[0], 10) || new Date().getFullYear();
            this.viewMonth = (parseInt(parts[1], 10) || 1) - 1;
        },
        notifyChanged() {
            window.dispatchEvent(new CustomEvent('admin-dates-changed', {
                detail: { id: @js($inputId), values: [...this.vals] }
            }));
        },
        setValue(iso) {
            if (this.multiple) {
                if (!iso) {
                    this.vals = [];
                } else if (/^\d{4}-\d{2}-\d{2}$/.test(iso) && !this.vals.includes(iso)) {
                    this.vals = [...this.vals, iso].sort();
                }
                this.notifyChanged();
                this.syncCalendarToValue();
                return;
            }
            this.val = iso;
            @if($xModel && !$multiple)
                {{ $xModel }} = iso;
            @endif
            this.syncCalendarToValue();
        },
        toggleValue(iso) {
            if (!iso || !/^\d{4}-\d{2}-\d{2}$/.test(iso)) return;
            if (this.vals.includes(iso)) {
                this.vals = this.vals.filter(v => v !== iso);
            } else {
                this.vals = [...this.vals, iso].sort();
            }
            this.notifyChanged();
        },
        removeDate(iso) {
            this.vals = this.vals.filter(v => v !== iso);
            this.notifyChanged();
        },
        isSelected(iso) {
            if (!iso) return false;
            return this.multiple ? this.vals.includes(iso) : this.val === iso;
        },
        formatShort(iso) {
            if (!iso || !/^\d{4}-\d{2}-\d{2}$/.test(iso)) return '';
            const [y, m, d] = iso.split('-');
            return `${parseInt(d, 10)} ${this.shortMonths[parseInt(m, 10) - 1]} ${y}`;
        },
        getHolidayName(iso) {
            if (!iso) return '';
            if (this.holidaysByDate[iso]) return this.holidaysByDate[iso];
            const mmdd = iso.slice(5);
            return this.fixedHolidays[mmdd] || '';
        },
        get displayLabel() {
            if (this.multiple) {
                if (this.vals.length === 0) return '';
                if (this.vals.length === 1) {
                    const base = this.formatShort(this.vals[0]);
                    const hol = this.getHolidayName(this.vals[0]);
                    return hol ? `${base} • ${hol}` : base;
                }
                return `${this.vals.length} tanggal dipilih`;
            }
            if (!this.val || !/^\d{4}-\d{2}-\d{2}$/.test(this.val)) return '';
            const base = this.formatShort(this.val);
            const hol = this.getHolidayName(this.val);
            return hol ? `${base} • ${hol}` : base;
        },
        get calendarCells() {
            const firstDow = new Date(this.viewYear, this.viewMonth, 1).getDay();
            const totalDays = new Date(this.viewYear, this.viewMonth + 1, 0).getDate();
            const cells = [];
            for (let i = 0; i < firstDow; i++) {
                cells.push({ day: null, iso: '', isSunday: false, holiday: '' });
            }
            for (let d = 1; d <= totalDays; d++) {
                const mStr = String(this.viewMonth + 1).padStart(2, '0');
                const dStr = String(d).padStart(2, '0');
                const iso = `${this.viewYear}-${mStr}-${dStr}`;
                const dow = new Date(this.viewYear, this.viewMonth, d).getDay();
                cells.push({
                    day: d,
                    iso,
                    isSunday: dow === 0,
                    holiday: this.getHolidayName(iso),
                });
            }
            return cells;
        },
        get monthHolidays() {
            return this.calendarCells.filter(c => c.day && c.holiday);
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
            if (this.multiple) {
                this.toggleValue(iso);
                return;
            }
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
            if (this.multiple) {
                this.vals = [];
                this.notifyChanged();
                return;
            }
            this.setValue('');
            this.open = false;
        }
    }"
    @set-admin-date.window="if ($event.detail && $event.detail.id === @js($inputId)) { setValue($event.detail.value || ''); }"
    @toggle-admin-date.window="if ($event.detail && $event.detail.id === @js($inputId)) { multiple ? toggleValue($event.detail.value || '') : setValue($event.detail.value || ''); }"
    @click.outside="open = false"
    @keydown.escape.window="open = false"
>
    @if($multiple)
        <template x-for="iso in vals" :key="iso">
            <input type="hidden" name="{{ $name }}[]" :value="iso">
        </template>
    @else
        <input
            type="hidden"
            id="{{ $inputId }}"
            name="{{ $name }}"
            :value="val"
            @if($required) required @endif
        >
    @endif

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

    {{-- Chip Tanggal Terpilih (Mode Multi-Tanggal) --}}
    @if($multiple)
        <div x-show="vals.length > 0" x-cloak class="mt-2 flex flex-wrap gap-1.5">
            <template x-for="iso in vals" :key="'chip-' + iso">
                <span
                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[11px] font-bold border"
                    :class="getHolidayName(iso) ? 'bg-rose-50 border-rose-200 text-rose-700' : 'bg-[#eff4ff] border-[#dce9ff] text-[#1a146b]'"
                    :title="getHolidayName(iso) || formatShort(iso)"
                >
                    <span x-text="formatShort(iso)"></span>
                    <button
                        type="button"
                        @click.stop="removeDate(iso)"
                        aria-label="Hapus tanggal"
                        class="hover:text-rose-600 cursor-pointer ml-0.5"
                    >
                        <x-lucide-x class="w-3 h-3" />
                    </button>
                </span>
            </template>
        </div>
    @endif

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
        <div class="flex items-center justify-between mb-2">
            <button type="button" @click="prevMonth()" aria-label="Bulan sebelumnya" class="w-8 h-8 rounded-lg bg-[#eff4ff] hover:bg-[#dce9ff] text-[#1a146b] flex items-center justify-center transition cursor-pointer">
                <x-lucide-chevron-left class="w-4 h-4" />
            </button>
            <span class="text-xs font-extrabold text-[#0b1c30]" x-text="monthNames[viewMonth] + ' ' + viewYear"></span>
            <button type="button" @click="nextMonth()" aria-label="Bulan berikutnya" class="w-8 h-8 rounded-lg bg-[#eff4ff] hover:bg-[#dce9ff] text-[#1a146b] flex items-center justify-center transition cursor-pointer">
                <x-lucide-chevron-right class="w-4 h-4" />
            </button>
        </div>

        @if($multiple)
            <p class="text-[10px] text-[#474651] mb-2 text-center">
                Klik beberapa tanggal untuk memilih lebih dari 1 hari.
            </p>
        @endif

        <div class="grid grid-cols-7 gap-1 mb-1 text-center">
            <template x-for="(dn, dnIdx) in dayNames" :key="dn">
                <span class="text-[10px] font-bold uppercase py-1"
                      :class="dnIdx === 0 ? 'text-rose-600' : 'text-[#474651]'"
                      x-text="dn"></span>
            </template>
        </div>

        <div class="grid grid-cols-7 gap-1">
            <template x-for="(cell, idx) in calendarCells" :key="idx">
                <button
                    type="button"
                    :disabled="!cell.day || isDisabled(cell.iso)"
                    :title="cell.holiday || (cell.isSunday ? 'Hari Minggu' : '')"
                    @click="cell.day && !isDisabled(cell.iso) ? pick(cell.iso) : null"
                    class="relative h-8 w-full rounded-lg text-xs font-bold flex flex-col items-center justify-center transition"
                    :class="{
                        'invisible pointer-events-none': !cell.day,
                        'text-gray-300 cursor-not-allowed': cell.day && isDisabled(cell.iso),
                        'bg-[#1a146b] text-white shadow-xs': cell.day && !isDisabled(cell.iso) && isSelected(cell.iso),
                        'bg-[#eaf7d8] text-[#102000] ring-1 ring-[#416900]/40 hover:bg-[#acf847] cursor-pointer': cell.day && !isDisabled(cell.iso) && !isSelected(cell.iso) && cell.iso === todayIso,
                        'bg-rose-50 text-rose-600 hover:bg-rose-100 cursor-pointer': cell.day && !isDisabled(cell.iso) && !isSelected(cell.iso) && cell.iso !== todayIso && Boolean(cell.holiday),
                        'text-rose-600 hover:bg-rose-50 cursor-pointer': cell.day && !isDisabled(cell.iso) && !isSelected(cell.iso) && cell.iso !== todayIso && !cell.holiday && cell.isSunday,
                        'text-[#0b1c30] hover:bg-[#eff4ff] hover:text-[#1a146b] cursor-pointer': cell.day && !isDisabled(cell.iso) && !isSelected(cell.iso) && cell.iso !== todayIso && !cell.holiday && !cell.isSunday
                    }"
                >
                    <span x-text="cell.day || ''"></span>
                    <span
                        x-show="cell.day && cell.holiday"
                        class="w-1 h-1 rounded-full -mt-0.5"
                        :class="isSelected(cell.iso) ? 'bg-[#acf847]' : 'bg-rose-500'"
                    ></span>
                </button>
            </template>
        </div>

        {{-- Daftar Tanggal Merah di Bulan Aktif --}}
        <div x-show="monthHolidays.length > 0" class="mt-2.5 pt-2 border-t border-[#e5eeff] space-y-1">
            <p class="text-[10px] font-bold uppercase tracking-wider text-rose-600">Tanggal Merah Bulan Ini</p>
            <div class="max-h-20 overflow-y-auto space-y-1 pr-0.5">
                <template x-for="h in monthHolidays" :key="h.iso">
                    <button
                        type="button"
                        @click="pick(h.iso)"
                        class="w-full text-left flex items-start gap-1.5 px-1.5 py-1 rounded-lg transition cursor-pointer"
                        :class="isSelected(h.iso) ? 'bg-rose-100/80' : 'hover:bg-rose-50'"
                    >
                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500 mt-1 shrink-0"></span>
                        <span class="text-[10px] leading-snug text-[#0b1c30]">
                            <span class="font-bold text-rose-600" x-text="h.day + ' ' + shortMonths[viewMonth]"></span>:
                            <span class="text-[#474651]" x-text="h.holiday"></span>
                        </span>
                    </button>
                </template>
            </div>
        </div>

        <div class="mt-3 pt-2.5 border-t border-[#e5eeff] flex items-center justify-between gap-2">
            @if($clearable || $multiple)
                <button type="button" @click="clearDate()" class="text-[11px] font-bold text-[#474651] hover:text-rose-600 px-2 py-1 rounded-lg hover:bg-rose-50 transition cursor-pointer">
                    Kosongkan
                </button>
            @else
                <span></span>
            @endif
            <div class="flex items-center gap-1.5">
                <button type="button" @click="pickToday()" class="text-[11px] font-extrabold text-[#1a146b] bg-[#eff4ff] hover:bg-[#dce9ff] px-2.5 py-1 rounded-lg transition cursor-pointer">
                    Hari Ini
                </button>
                @if($multiple)
                    <button type="button" @click="open = false" class="text-[11px] font-extrabold text-white bg-[#1a146b] hover:bg-[#312e81] px-2.5 py-1 rounded-lg transition cursor-pointer">
                        Selesai
                    </button>
                @endif
            </div>
        </div>
    </div>
</div>
