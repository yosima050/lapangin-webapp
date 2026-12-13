@props([
    'id',
    'name',
    'value' => '',
    'placeholder' => '150.000',
    'required' => false,
    'suffix' => '',
    'size' => 'sm',
    'variant' => 'white',
    'disabledExpr' => null,
    'hasError' => false,
])

@php
    $initialRaw = '';
    if ($value !== null && $value !== '') {
        if (is_numeric($value)) {
            $initialRaw = (string) (int) round((float) $value);
        } else {
            $initialRaw = preg_replace('/\D+/', '', (string) $value) ?? '';
        }
    }

    $bgClass = $variant === 'tint'
        ? 'bg-[#eff4ff] focus:bg-white border-[#dce9ff] focus:border-[#1a146b]'
        : 'bg-white border-[#dce9ff]';

    $sizeClass = $size === 'md'
        ? 'pl-11 py-3 text-sm'
        : 'pl-10 py-2.5 text-xs';

    $prClass = $suffix !== '' ? 'pr-14' : 'pr-4';
    $errorClass = $hasError ? 'border-[#ba1a1a]' : '';
@endphp

<div
    x-data="{
        raw: @js($initialRaw),
        display: '',
        format(val) {
            const digits = String(val ?? '').replace(/\D+/g, '').replace(/^0+(?=\d)/, '');
            if (!digits) return '';
            return digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        },
        normalizeInput(val) {
            let s = String(val ?? '').trim();
            // Strip Indonesian decimal suffix like ,00 or ,50 if pasted
            s = s.replace(/,\d{1,2}$/, '');
            const digits = s.replace(/\D+/g, '').replace(/^0+(?=\d)/, '');
            return digits.slice(0, 10);
        },
        sync(val) {
            this.raw = this.normalizeInput(val);
            this.display = this.format(this.raw);
        },
        init() {
            this.display = this.format(this.raw);
        }
    }"
    class="w-full"
>
    <div class="relative">
        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center {{ $size === 'md' ? 'text-sm' : 'text-xs' }} font-bold text-[#474651] pointer-events-none">
            Rp
        </span>
        <input
            type="text"
            inputmode="numeric"
            autocomplete="off"
            id="{{ $id }}"
            x-model="display"
            @input="sync($event.target.value)"
            @blur="display = format(raw)"
            placeholder="{{ $placeholder }}"
            @if ($required) required @endif
            @if ($disabledExpr) :disabled="{{ $disabledExpr }}" @endif
            class="w-full {{ $sizeClass }} {{ $prClass }} rounded-xl border {{ $bgClass }} {{ $errorClass }} font-bold text-[#0b1c30] focus:ring-2 focus:ring-[#acf847] outline-none transition"
        >
        @if ($suffix !== '')
            <span class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-[10px] font-semibold text-[#474651] pointer-events-none">
                {{ $suffix }}
            </span>
        @endif
        <input
            type="hidden"
            name="{{ $name }}"
            :value="raw"
            @if ($disabledExpr) :disabled="{{ $disabledExpr }}" @endif
        >
    </div>
    <p x-show="raw === '0'" x-cloak class="text-[11px] font-semibold text-[#ba1a1a] mt-1">
        Tarif harus lebih dari Rp 0.
    </p>
</div>
