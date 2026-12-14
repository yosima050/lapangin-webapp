@extends('layouts.admin')

@section('title', 'Pengaturan Harga Khusus - Admin LapangIn')

@section('content')
@php
    $aktifRowsMeta = $hargaKhususAktif->map(fn ($item) => [
        'haystack' => strtolower(($item->lapangan?->nama ?? 'Semua Lapangan') . ' ' . $item->tanggal->format('d-m-Y Y-m-d') . ' ' . ($item->keterangan ?? '') . ' ' . (int) $item->harga),
    ])->values()->all();
    $selesaiRowsMeta = $hargaKhususSelesai->map(fn ($item) => [
        'haystack' => strtolower(($item->lapangan?->nama ?? 'Semua Lapangan') . ' ' . $item->tanggal->format('d-m-Y Y-m-d') . ' ' . ($item->keterangan ?? '') . ' ' . (int) $item->harga),
    ])->values()->all();
    $oldHargaDigits = preg_replace('/\D+/', '', (string) old('harga', ''));
@endphp
<div class="w-full px-4 sm:px-6 lg:px-8 py-6 sm:py-8 flex flex-col gap-6"
    x-data="{
        editModalOpen: false,
        activeTab: (new URLSearchParams(window.location.search).get('tab') === 'selesai') ? 'selesai' : 'aktif',
        tableSearch: '',
        aktifPage: 1,
        selesaiPage: 1,
        tablePerPage: 10,
        aktifMeta: {{ Js::from($aktifRowsMeta) }},
        selesaiMeta: {{ Js::from($selesaiRowsMeta) }},
        createLapanganId: {{ Js::from((string) old('lapangan_id', '')) }},
        totalLapangansCount: {{ $lapangans->count() }},
        createHargaRaw: {{ Js::from($oldHargaDigits) }},
        createHargaDisplay: {{ Js::from($oldHargaDigits !== '' ? number_format((int) $oldHargaDigits, 0, ',', '.') : '') }},
        createKeterangan: {{ Js::from((string) old('keterangan', '')) }},
        editHargaDisplay: '',
        editData: {
            id: '',
            lapangan_id: '',
            tanggal: '',
            jam_mulai: '',
            jam_selesai: '',
            harga: '',
            keterangan: '',
            is_active: true
        },
        calendarYear: new Date().getFullYear(),
        calendarMonth: new Date().getMonth(),
        calendarEvents: {{ Js::from($calendarEvents) }},
        fixedHolidays: {{ Js::from(config('holidays.fixed', [])) }},
        holidaysByDate: {{ Js::from(config('holidays.dates', [])) }},
        todayStr: '{{ $today }}',
        selectedCalendarDate: null,
        selectedCalendarDates: {{ Js::from(is_array(old('tanggal')) ? array_values(old('tanggal')) : []) }},
        selectedDateHoliday: '',
        selectedDateEvents: [],
        monthNames: ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'],
        shortMonths: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
        dayNames: ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'],

        init() {
            this.$watch('activeTab', (val) => {
                const url = new URL(window.location.href);
                if (val === 'selesai') {
                    url.searchParams.set('tab', 'selesai');
                } else {
                    url.searchParams.delete('tab');
                }
                window.history.replaceState({}, '', url.toString());
            });
            this.$watch('tableSearch', () => {
                this.aktifPage = 1;
                this.selesaiPage = 1;
            });
        },

        sanitizeDigits(val) {
            return String(val ?? '').replace(/\D+/g, '').replace(/^0+(?=\d)/, '');
        },

        formatThousands(digits) {
            if (!digits) return '';
            const num = parseInt(digits, 10);
            if (!Number.isFinite(num)) return '';
            return new Intl.NumberFormat('id-ID').format(num);
        },

        onCreateHargaInput(e) {
            const digits = this.sanitizeDigits(e.target.value);
            this.createHargaRaw = digits;
            this.createHargaDisplay = this.formatThousands(digits);
            e.target.value = this.createHargaDisplay;
        },

        onEditHargaInput(e) {
            const digits = this.sanitizeDigits(e.target.value);
            this.editData.harga = digits;
            this.editHargaDisplay = this.formatThousands(digits);
            e.target.value = this.editHargaDisplay;
        },

        get estimatedRuleCount() {
            const dateCount = Math.max(1, this.selectedCalendarDates.length);
            const lapCount = this.createLapanganId === 'all' ? Math.max(1, this.totalLapangansCount) : 1;
            return dateCount * lapCount;
        },

        get submitButtonLabel() {
            const dCount = this.selectedCalendarDates.length;
            const isAll = this.createLapanganId === 'all';
            if (isAll && dCount > 0) {
                return `Simpan ${this.totalLapangansCount * dCount} Aturan (${this.totalLapangansCount} Lapangan × ${dCount} Tanggal)`;
            }
            if (isAll) {
                return `Simpan untuk Semua Lapangan (${this.totalLapangansCount})`;
            }
            if (dCount > 1) {
                return `Simpan untuk ${dCount} Tanggal`;
            }
            return 'Simpan Harga Khusus';
        },

        filteredTabIndices(tab) {
            const meta = tab === 'aktif' ? this.aktifMeta : this.selesaiMeta;
            const q = this.tableSearch.toLowerCase().trim();
            const indices = [];
            meta.forEach((row, idx) => {
                if (!q || row.haystack.includes(q)) indices.push(idx);
            });
            return indices;
        },

        tabTotalPages(tab) {
            return Math.max(1, Math.ceil(this.filteredTabIndices(tab).length / this.tablePerPage));
        },

        isTableRowVisible(tab, idx) {
            const indices = this.filteredTabIndices(tab);
            const pos = indices.indexOf(idx);
            if (pos === -1) return false;
            const page = tab === 'aktif' ? this.aktifPage : this.selesaiPage;
            const start = (page - 1) * this.tablePerPage;
            return pos >= start && pos < start + this.tablePerPage;
        },

        getHolidayName(iso) {
            if (!iso) return '';
            if (this.holidaysByDate[iso]) return this.holidaysByDate[iso];
            const mmdd = iso.slice(5);
            return this.fixedHolidays[mmdd] || '';
        },

        get currentMonthLabel() {
            return this.monthNames[this.calendarMonth] + ' ' + this.calendarYear;
        },

        prevMonth() {
            if (this.calendarMonth === 0) {
                this.calendarMonth = 11;
                this.calendarYear--;
            } else {
                this.calendarMonth--;
            }
            this.selectedCalendarDate = null;
        },

        nextMonth() {
            if (this.calendarMonth === 11) {
                this.calendarMonth = 0;
                this.calendarYear++;
            } else {
                this.calendarMonth++;
            }
            this.selectedCalendarDate = null;
        },

        goToToday() {
            const now = new Date();
            this.calendarYear = now.getFullYear();
            this.calendarMonth = now.getMonth();
            this.selectedCalendarDate = null;
        },

        get daysInMonth() {
            const year = this.calendarYear;
            const month = this.calendarMonth;
            const firstDayIndex = new Date(year, month, 1).getDay();
            const totalDays = new Date(year, month + 1, 0).getDate();
            
            let days = [];
            for (let i = 0; i < firstDayIndex; i++) {
                days.push({ day: null, dateStr: '', events: [], isToday: false, isPast: false, isSunday: false, holiday: '' });
            }
            for (let d = 1; d <= totalDays; d++) {
                const mStr = String(month + 1).padStart(2, '0');
                const dStr = String(d).padStart(2, '0');
                const dateStr = `${year}-${mStr}-${dStr}`;
                const events = this.calendarEvents[dateStr] || [];
                const dow = new Date(year, month, d).getDay();
                days.push({
                    day: d,
                    dateStr: dateStr,
                    events: events,
                    hasEvents: events.length > 0,
                    isToday: dateStr === this.todayStr,
                    isPast: dateStr < this.todayStr,
                    isSunday: dow === 0,
                    holiday: this.getHolidayName(dateStr)
                });
            }
            return days;
        },

        get monthHolidays() {
            return this.daysInMonth.filter(d => d.day && d.holiday);
        },

        formatShortDate(iso) {
            if (!iso || !/^\d{4}-\d{2}-\d{2}$/.test(iso)) return iso || '';
            const [y, m, d] = iso.split('-');
            return `${parseInt(d, 10)} ${this.shortMonths[parseInt(m, 10) - 1]} ${y}`;
        },

        removeSelectedDate(dateStr) {
            this.selectedCalendarDates = this.selectedCalendarDates.filter(d => d !== dateStr);
            if (this.selectedCalendarDate === dateStr) {
                const last = this.selectedCalendarDates[this.selectedCalendarDates.length - 1] || null;
                this.selectedCalendarDate = last;
                this.selectedDateHoliday = last ? this.getHolidayName(last) : '';
                this.selectedDateEvents = last ? (this.calendarEvents[last] || []) : [];
            }
        },

        isDateSelected(dateStr) {
            return Boolean(dateStr) && this.selectedCalendarDates.includes(dateStr);
        },

        selectDate(dateObj) {
            if (!dateObj || !dateObj.dateStr) return;

            // Tanggal lampau hanya bisa dilihat riwayatnya, tidak bisa dipilih untuk aturan baru
            if (dateObj.isPast) {
                this.selectedCalendarDate = dateObj.dateStr;
                this.selectedDateHoliday = dateObj.holiday || '';
                this.selectedDateEvents = dateObj.events || [];
                return;
            }

            const alreadySelected = this.selectedCalendarDates.includes(dateObj.dateStr);
            if (alreadySelected) {
                this.removeSelectedDate(dateObj.dateStr);
            } else {
                this.selectedCalendarDates = [...this.selectedCalendarDates, dateObj.dateStr].sort();
                this.selectedCalendarDate = dateObj.dateStr;
                this.selectedDateHoliday = dateObj.holiday || '';
                this.selectedDateEvents = dateObj.events || [];
            }
        },

        clearSelectedDates() {
            this.selectedCalendarDates = [];
            this.selectedCalendarDate = null;
            this.selectedDateHoliday = '';
            this.selectedDateEvents = [];
        }
    }">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <span class="text-xs font-semibold text-[#416900]">
                PENGATURAN TARIF
            </span>
            <h1 class="text-2xl lg:text-3xl font-extrabold text-[#0b1c30] mt-1">
                Pengaturan Harga Khusus
            </h1>
            <p class="text-sm text-[#474651] mt-1">
                Atur tarif khusus berdasarkan tanggal dan rentang jam tanpa mengubah harga master.
            </p>
        </div>

        <div class="flex items-center gap-3">
            <a href="#tambah-harga-khusus"
               class="inline-flex items-center gap-2 rounded-xl bg-[#1a146b] hover:bg-[#312e81] px-4 py-2.5 text-xs font-extrabold text-white shadow-sm transition">
                <x-lucide-circle-plus class="text-[#acf847] w-5 h-5 shrink-0" />
                <span>Tambah Harga Khusus</span>
            </a>
        </div>
    </div>

    {{-- Notifikasi --}}
    @if (session('success'))
        <div class="p-4 rounded-xl bg-green-50 border border-green-200 text-green-800 flex items-center gap-2 text-sm font-semibold">
            <x-lucide-circle-check class="w-5 h-5 text-green-600 shrink-0" />
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm">
            <p class="font-bold mb-2 flex items-center gap-1.5">
                <x-lucide-circle-alert class="text-red-600 w-4 h-4 shrink-0" />
                <span>Periksa kembali data berikut:</span>
            </p>
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Workspace 2 Kolom: 1 Kalender (Kiri) + Form Tambah Tarif (Kanan) --}}
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">

        {{-- Kolom Kiri: Kalender Harga Khusus --}}
        <div class="xl:col-span-8 bg-white rounded-2xl shadow-sm border border-[#e5eeff] p-5 sm:p-6 flex flex-col gap-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-[#e5eeff] pb-4">
                <div>
                    <h2 class="text-lg font-bold text-[#0b1c30] flex items-center gap-2">
                        <x-lucide-calendar-days class="w-5 h-5 text-[#1a146b] shrink-0" />
                        <span>Kalender Tanggal Harga Khusus</span>
                    </h2>
                    <p class="text-xs text-[#474651] mt-0.5">
                        Klik 1 atau beberapa tanggal untuk langsung memasukkannya ke form di samping.
                    </p>
                </div>

                {{-- Navigasi Bulan --}}
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <div class="flex items-center gap-1.5 bg-[#eff4ff] p-1 rounded-xl border border-[#dce9ff]">
                        <button type="button" @click="prevMonth()"
                                class="p-1.5 rounded-lg hover:bg-white text-[#1a146b] transition cursor-pointer"
                                title="Bulan Sebelumnya">
                            <x-lucide-chevron-left class="w-4 h-4 leading-none shrink-0" />
                        </button>
                        <span class="px-2.5 text-xs font-bold text-[#0b1c30] min-w-[120px] text-center"
                              x-text="currentMonthLabel"></span>
                        <button type="button" @click="nextMonth()"
                                class="p-1.5 rounded-lg hover:bg-white text-[#1a146b] transition cursor-pointer"
                                title="Bulan Berikutnya">
                            <x-lucide-chevron-right class="w-4 h-4 leading-none shrink-0" />
                        </button>
                    </div>

                    <button type="button" @click="goToToday()"
                            class="px-3 py-2 rounded-xl bg-white border border-[#d8deeb] hover:bg-[#eff4ff] text-[#1a146b] text-xs font-bold transition cursor-pointer">
                        Hari Ini
                    </button>
                </div>
            </div>

            {{-- Legend Petunjuk --}}
            <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-[#474651]">
                <span class="font-bold text-[#0b1c30]">Keterangan:</span>
                <div class="flex items-center gap-1.5">
                    <span class="w-3 h-3 rounded-full bg-[#acf847] border border-[#7eb828]"></span>
                    <span>Tarif Khusus Aktif</span>
                </div>
                <div class="flex items-center gap-1.5">
                    <span class="w-3 h-3 rounded-full bg-rose-500"></span>
                    <span>Tanggal Merah</span>
                </div>
                <div class="flex items-center gap-1.5">
                    <span class="w-3 h-3 rounded-full bg-slate-200 border border-slate-300"></span>
                    <span>Selesai</span>
                </div>
                <div class="flex items-center gap-1.5">
                    <span class="w-3 h-3 rounded-md bg-[#1a146b]"></span>
                    <span>Dipilih</span>
                </div>
                <div class="flex items-center gap-1.5">
                    <span class="w-3 h-3 rounded-md border-2 border-[#1a146b]"></span>
                    <span>Hari Ini</span>
                </div>
            </div>

            {{-- Kalender Grid --}}
            <div class="overflow-x-auto p-1 -m-1">
                <div class="min-w-[540px]">
                    {{-- Nama Hari --}}
                    <div class="grid grid-cols-7 gap-2 mb-2 text-center text-xs font-bold uppercase tracking-wider">
                        <template x-for="(dname, dIdx) in dayNames" :key="dname">
                            <div class="py-1" :class="dIdx === 0 ? 'text-rose-600' : 'text-[#474651]'" x-text="dname"></div>
                        </template>
                    </div>

                    {{-- Kotak Tanggal --}}
                    <div class="grid grid-cols-7 gap-2">
                        <template x-for="(cell, idx) in daysInMonth" :key="idx">
                            <button type="button"
                                 :disabled="!cell.day"
                                 :aria-hidden="!cell.day ? 'true' : null"
                                 :aria-label="cell.day ? ('Pilih tanggal ' + cell.dateStr + (cell.holiday ? ' - ' + cell.holiday : '') + (cell.hasEvents ? ' (' + cell.events.length + ' tarif khusus)' : '')) : null"
                                 :aria-pressed="isDateSelected(cell.dateStr) ? 'true' : 'false'"
                                 :title="cell.holiday || ''"
                                 class="min-h-[76px] w-full text-left rounded-xl border p-2 flex flex-col justify-between transition relative text-xs focus:outline-none focus-visible:ring-2 focus-visible:ring-[#1a146b]"
                                 :class="{
                                     'bg-gray-50/50 border-dashed border-gray-200 opacity-40 cursor-default': !cell.day,
                                     'bg-rose-50/50 border-rose-200 hover:border-rose-400 hover:shadow-xs cursor-pointer': cell.day && !cell.hasEvents && Boolean(cell.holiday) && !isDateSelected(cell.dateStr),
                                     'bg-white border-[#e5eeff] hover:border-[#1a146b] hover:shadow-xs cursor-pointer': cell.day && !cell.hasEvents && !cell.holiday && !isDateSelected(cell.dateStr),
                                     'bg-emerald-50/60 border-emerald-300 hover:border-emerald-500 cursor-pointer shadow-xs': cell.day && cell.hasEvents && !cell.isPast && !isDateSelected(cell.dateStr),
                                     'bg-slate-50 border-slate-200 hover:border-slate-400 cursor-pointer': cell.day && cell.hasEvents && cell.isPast && !isDateSelected(cell.dateStr),
                                     'bg-[#eff4ff] border-[#1a146b] ring-2 ring-[#1a146b] shadow-xs cursor-pointer': cell.day && isDateSelected(cell.dateStr),
                                     'ring-2 ring-[#1a146b]/40': cell.isToday && !isDateSelected(cell.dateStr)
                                 }"
                                 @click="cell.day ? selectDate(cell) : null">

                                {{-- Tanggal Number & Badge Hari Ini / Dipilih --}}
                                <div class="flex items-center justify-between gap-1 w-full">
                                    <span class="font-bold text-xs"
                                          :class="{
                                              'text-rose-600 font-extrabold': cell.day && !cell.isToday && (cell.isSunday || Boolean(cell.holiday)),
                                              'text-[#0b1c30]': cell.day && !cell.isToday && !cell.isSunday && !cell.holiday,
                                              'text-[#1a146b] font-extrabold': cell.isToday
                                          }"
                                          x-text="cell.day || ''"></span>

                                    <div class="flex items-center gap-1">
                                        <template x-if="isDateSelected(cell.dateStr)">
                                            <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded text-[9px] font-extrabold bg-[#1a146b] text-[#acf847]">
                                                <x-lucide-check class="w-2.5 h-2.5 shrink-0" />
                                                <span>PILIH</span>
                                            </span>
                                        </template>
                                        <template x-if="cell.isToday && !isDateSelected(cell.dateStr)">
                                            <span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold bg-[#1a146b] text-[#acf847]">
                                                HARI INI
                                            </span>
                                        </template>
                                    </div>
                                </div>

                                {{-- Indikator Tanggal Merah & Event Harga Khusus --}}
                                <div class="mt-1 flex flex-col gap-1 w-full min-w-0">
                                    <template x-if="cell.holiday">
                                        <div class="px-1.5 py-0.5 rounded text-[10px] font-bold truncate bg-rose-100 text-rose-700"
                                             :title="cell.holiday"
                                             x-text="cell.holiday"></div>
                                    </template>

                                    <template x-for="(ev, eidx) in cell.events.slice(0, cell.holiday ? 1 : 2)" :key="eidx">
                                        <div class="px-1.5 py-0.5 rounded text-[10px] font-bold truncate flex items-center gap-1"
                                             :class="cell.isPast ? 'bg-slate-200 text-slate-700' : 'bg-[#acf847] text-[#102000]'"
                                             :title="ev.keterangan + ' (' + ev.lapangan + ') Rp ' + Number(ev.harga).toLocaleString('id-ID')">
                                            <span class="truncate" x-text="ev.keterangan || ev.lapangan"></span>
                                        </div>
                                    </template>

                                    <template x-if="cell.events.length > (cell.holiday ? 1 : 2)">
                                        <span class="text-[9px] font-bold text-[#1a146b]"
                                              x-text="'+' + (cell.events.length - (cell.holiday ? 1 : 2)) + ' tarif lagi'"></span>
                                    </template>
                                </div>
                            </button>
                        </template>
                    </div>
                </div>
            </div>

            {{-- Daftar Tanggal Merah Bulan Ini --}}
            <div x-show="monthHolidays.length > 0" class="pt-3 border-t border-[#e5eeff] space-y-2">
                <p class="text-[11px] font-bold uppercase tracking-wider text-rose-600">Tanggal Merah Bulan Ini</p>
                <div class="flex flex-wrap gap-2">
                    <template x-for="h in monthHolidays" :key="'mhol-' + h.dateStr">
                        <button
                            type="button"
                            @click="selectDate(h)"
                            class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl border text-xs transition cursor-pointer"
                            :class="isDateSelected(h.dateStr) ? 'bg-rose-100 border-rose-400 ring-1 ring-rose-400' : 'bg-rose-50/70 hover:bg-rose-100 border-rose-200/80'"
                        >
                            <span class="w-2 h-2 rounded-full bg-rose-500 shrink-0"></span>
                            <span class="font-bold text-rose-600" x-text="h.day + ' ' + shortMonths[calendarMonth]"></span>
                            <span class="text-[#474651]" x-text="': ' + h.holiday"></span>
                        </button>
                    </template>
                </div>
            </div>

            {{-- Detail Aturan yang Sudah Ada pada Tanggal Terakhir Diklik --}}
            <div x-show="selectedCalendarDate && selectedDateEvents.length > 0" x-cloak
                 class="p-3.5 rounded-xl bg-[#eff4ff] border border-[#dce9ff] flex items-start gap-3">
                <x-lucide-info class="w-4 h-4 text-[#1a146b] shrink-0 mt-0.5" />
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h4 class="text-xs font-bold text-[#0b1c30]">
                            <span x-text="selectedCalendarDate && selectedCalendarDate < todayStr ? 'Riwayat Tarif pada ' : 'Tarif Aktif pada '"></span>
                            <span class="text-[#1a146b]" x-text="formatShortDate(selectedCalendarDate)"></span>:
                        </h4>
                        <template x-if="selectedDateHoliday">
                            <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 text-[10px] font-bold"
                                  x-text="selectedDateHoliday"></span>
                        </template>
                    </div>
                    <div class="mt-1.5 flex flex-wrap gap-1.5">
                        <template x-for="(ev, idx) in selectedDateEvents" :key="idx">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-bold"
                                  :class="ev.is_past ? 'bg-slate-200 text-slate-700' : 'bg-[#acf847] text-[#102000]'">
                                <span x-text="ev.lapangan + ': Rp ' + Number(ev.harga).toLocaleString('id-ID') + ' (' + ev.jam_mulai + ' - ' + ev.jam_selesai + ')'"></span>
                            </span>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        {{-- Kolom Kanan: Form Tambah Harga Khusus (Sticky) --}}
        <div id="tambah-harga-khusus" class="xl:col-span-4 xl:sticky xl:top-6 bg-white rounded-2xl shadow-sm border border-[#e5eeff] scroll-mt-6">
            <div class="px-5 py-4 border-b border-[#e5eeff]">
                <h2 class="text-base font-bold text-[#0b1c30]">
                    Tambah Harga Khusus Baru
                </h2>
                <p class="text-xs text-[#474651] mt-0.5">
                    Pilih 1 atau beberapa tanggal pada kalender, lalu lengkapi tarif per jam di bawah.
                </p>
            </div>

            @php
                $hkLapanganCreateOptions = collect([
                    ['value' => 'all', 'label' => 'Semua Lapangan (Terapkan ke Semua)'],
                ])->merge($lapangans->map(fn($l) => ['value' => (string) $l->id, 'label' => $l->nama]))->values()->all();
                $hkLapanganEditOptions = $lapangans->map(fn($l) => ['value' => (string) $l->id, 'label' => $l->nama])->values()->all();
            @endphp
            <form action="{{ route('admin.harga-khusus.store') }}" method="POST" class="p-5 space-y-4">
                @csrf

                {{-- Hidden Inputs untuk Multi-Tanggal --}}
                <template x-for="iso in selectedCalendarDates" :key="'inp-' + iso">
                    <input type="hidden" name="tanggal[]" :value="iso">
                </template>

                {{-- Ringkasan Tanggal Terpilih (Dari Kalender Kiri) --}}
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-xs font-bold uppercase tracking-wider text-[#0b1c30]">
                            Tanggal Terpilih <span class="text-[#ba1a1a]">*</span>
                        </label>
                        <button
                            type="button"
                            x-show="selectedCalendarDates.length > 0"
                            x-cloak
                            @click="clearSelectedDates()"
                            class="text-[11px] font-bold text-rose-600 hover:underline cursor-pointer"
                        >
                            Reset (<span x-text="selectedCalendarDates.length"></span>)
                        </button>
                    </div>

                    <div x-show="selectedCalendarDates.length === 0"
                         class="rounded-xl border border-dashed border-[#c7d7ff] bg-[#f8faff] px-3.5 py-3 text-xs text-[#474651] flex items-center gap-2">
                        <x-lucide-mouse-pointer-click class="w-4 h-4 text-[#1a146b] shrink-0" />
                        <span>Klik 1 atau beberapa tanggal aktif (hari ini/mendatang) pada kalender.</span>
                    </div>

                    <div x-show="selectedCalendarDates.length > 0" x-cloak
                         class="rounded-xl border border-[#dce9ff] bg-[#f8faff] p-2.5 flex flex-wrap gap-1.5 max-h-28 overflow-y-auto">
                        <template x-for="iso in selectedCalendarDates" :key="'form-chip-' + iso">
                            <span
                                class="inline-flex items-center gap-1 px-2 py-1 rounded-lg text-[11px] font-bold border"
                                :class="getHolidayName(iso) ? 'bg-rose-50 border-rose-200 text-rose-700' : 'bg-white border-[#dce9ff] text-[#1a146b]'"
                                :title="getHolidayName(iso) || formatShortDate(iso)"
                            >
                                <span x-text="formatShortDate(iso)"></span>
                                <button
                                    type="button"
                                    @click="removeSelectedDate(iso)"
                                    aria-label="Hapus tanggal"
                                    class="hover:text-rose-600 cursor-pointer"
                                >
                                    <x-lucide-x class="w-3 h-3" />
                                </button>
                            </span>
                        </template>
                    </div>
                </div>

                <div>
                    <label for="lapangan_id" class="block text-xs font-bold uppercase tracking-wider text-[#0b1c30] mb-1.5">
                        Lapangan <span class="text-[#ba1a1a]">*</span>
                    </label>
                    <x-admin.select
                        id="lapangan_id"
                        name="lapangan_id"
                        :value="old('lapangan_id', '')"
                        x-model="createLapanganId"
                        placeholder="Pilih lapangan"
                        :required="true"
                        variant="white"
                        size="sm"
                        :options="$hkLapanganCreateOptions"
                    />
                </div>

                <div>
                    <label for="harga_display" class="block text-xs font-bold uppercase tracking-wider text-[#0b1c30] mb-1.5">
                        Tarif per Jam (Rp) <span class="text-[#ba1a1a]">*</span>
                    </label>
                    <input type="hidden" name="harga" :value="createHargaRaw">
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-xs font-bold text-[#474651]">Rp</span>
                        <input type="text"
                            id="harga_display"
                            inputmode="numeric"
                            autocomplete="off"
                            :value="createHargaDisplay"
                            @input="onCreateHargaInput($event)"
                            placeholder="175.000"
                            required
                            class="w-full rounded-xl border border-[#d8deeb] bg-white pl-10 pr-4 py-2 text-xs font-bold text-[#0b1c30] focus:outline-none focus:ring-2 focus:ring-[#1a146b]">
                    </div>
                    <p class="mt-1 text-[11px] text-[#474651]" x-show="createHargaRaw" x-cloak>
                        Pratinjau: <strong class="text-[#1a146b]" x-text="'Rp ' + createHargaDisplay + ' / jam'"></strong>
                    </p>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="jam_mulai" class="block text-xs font-bold uppercase tracking-wider text-[#0b1c30] mb-1.5">
                            Jam Mulai <span class="text-[#ba1a1a]">*</span>
                        </label>
                        <x-admin.time-picker
                            id="jam_mulai"
                            name="jam_mulai"
                            :value="old('jam_mulai', '07:00')"
                            :required="true"
                            variant="white"
                            size="sm"
                        />
                    </div>

                    <div>
                        <label for="jam_selesai" class="block text-xs font-bold uppercase tracking-wider text-[#0b1c30] mb-1.5">
                            Jam Selesai <span class="text-[#ba1a1a]">*</span>
                        </label>
                        <x-admin.time-picker
                            id="jam_selesai"
                            name="jam_selesai"
                            :value="old('jam_selesai', '23:00')"
                            :required="true"
                            variant="white"
                            size="sm"
                        />
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="keterangan" class="block text-xs font-bold uppercase tracking-wider text-[#0b1c30]">
                            Keterangan <span class="font-normal normal-case text-[#474651]">(opsional)</span>
                        </label>
                        <span class="text-[10px] font-mono text-[#474651]" x-text="(createKeterangan || '').length + '/150'">0/150</span>
                    </div>
                    <input type="text" name="keterangan" id="keterangan"
                        maxlength="150" x-model="createKeterangan"
                        placeholder="Contoh: Hari libur nasional / HUT RI"
                        class="w-full rounded-xl border border-[#d8deeb] bg-white px-3.5 py-2 text-xs font-medium text-[#0b1c30] focus:outline-none focus:ring-2 focus:ring-[#1a146b]">
                </div>

                <button type="submit"
                    class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-[#1a146b] px-4 py-2.5 text-xs font-extrabold text-white hover:bg-[#312e81] transition-colors shadow-sm cursor-pointer">
                    <x-lucide-save class="text-[#acf847] w-4 h-4 shrink-0" />
                    <span x-text="submitButtonLabel">Simpan Harga Khusus</span>
                </button>
            </form>
        </div>
    </div>

    {{-- Daftar aturan harga with Tabs: Aktif & Mendatang vs Selesai --}}
    <div class="bg-white rounded-2xl shadow-sm border border-[#e5eeff] overflow-hidden">
        {{-- Tab Navigation Bar --}}
        <div class="px-6 py-4 border-b border-[#e5eeff] flex flex-col xl:flex-row xl:items-center justify-between gap-3.5">
            <div class="min-w-0">
                <h2 class="text-lg font-bold text-[#0b1c30]">
                    Daftar Aturan Harga Khusus
                </h2>
                <p class="text-sm text-[#474651] mt-0.5">
                    Kelola tarif khusus aktif, mendatang, dan riwayat yang telah selesai.
                </p>
            </div>

            <div class="flex flex-wrap sm:flex-nowrap items-center gap-2 shrink-0" role="tablist" aria-label="Filter status harga khusus">
                <div class="relative w-full sm:w-52 lg:w-60">
                    <x-lucide-search class="w-4 h-4 text-[#474651] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input type="text"
                           x-model="tableSearch"
                           placeholder="Cari lapangan / tanggal / ket..."
                           class="w-full pl-9 pr-3 py-1.5 rounded-xl bg-[#f8faff] border border-[#dce9ff] text-xs font-medium text-[#0b1c30] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#1a146b]/30">
                </div>

                <button type="button"
                    role="tab"
                    :aria-selected="activeTab === 'aktif'"
                    @click="activeTab = 'aktif'"
                    :class="activeTab === 'aktif' ? 'bg-[#1a146b] text-white font-extrabold shadow-sm' : 'bg-gray-100 text-[#474651] font-semibold hover:bg-gray-200'"
                    class="px-3.5 py-2 rounded-xl text-xs flex items-center gap-1.5 whitespace-nowrap shrink-0 transition cursor-pointer">
                    <span class="inline-flex shrink-0" :class="activeTab === 'aktif' ? 'text-[#acf847]' : 'text-gray-500'">
                        <x-lucide-calendar-check class="w-4 h-4 shrink-0" />
                    </span>
                    <span>Tarif Aktif &amp; Mendatang</span>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold"
                          :class="activeTab === 'aktif' ? 'bg-white/20 text-[#acf847]' : 'bg-white text-gray-700'">
                        {{ $hargaKhususAktif->count() }}
                    </span>
                </button>

                <button type="button"
                    role="tab"
                    :aria-selected="activeTab === 'selesai'"
                    @click="activeTab = 'selesai'"
                    :class="activeTab === 'selesai' ? 'bg-[#1a146b] text-white font-extrabold shadow-sm' : 'bg-gray-100 text-[#474651] font-semibold hover:bg-gray-200'"
                    class="px-3.5 py-2 rounded-xl text-xs flex items-center gap-1.5 whitespace-nowrap shrink-0 transition cursor-pointer">
                    <span class="inline-flex shrink-0" :class="activeTab === 'selesai' ? 'text-[#acf847]' : 'text-gray-500'">
                        <x-lucide-history class="w-4 h-4 shrink-0" />
                    </span>
                    <span>Selesai (Riwayat)</span>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold"
                          :class="activeTab === 'selesai' ? 'bg-white/20 text-[#acf847]' : 'bg-white text-gray-700'">
                        {{ $hargaKhususSelesai->count() }}
                    </span>
                </button>
            </div>
        </div>

        {{-- TAB 1: TARIF AKTIF & MENDATANG --}}
        <div x-show="activeTab === 'aktif'" class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-[#eff4ff] text-[#474651]">
                    <tr>
                        <th class="px-3.5 py-3 font-bold">Lapangan</th>
                        <th class="px-3.5 py-3 font-bold">Tanggal</th>
                        <th class="px-3.5 py-3 font-bold">Jam</th>
                        <th class="px-3.5 py-3 font-bold">Tarif / Jam</th>
                        <th class="px-3.5 py-3 font-bold">Keterangan</th>
                        <th class="px-3.5 py-3 font-bold">Status</th>
                        <th class="px-3.5 py-3 font-bold text-right">Aksi</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-[#e5eeff]">
                    @forelse ($hargaKhususAktif as $item)
                        <tr class="hover:bg-[#f8faff]" x-show="isTableRowVisible('aktif', {{ $loop->index }})">
                            <td class="px-3.5 py-3 font-semibold text-[#0b1c30]">
                                {{ $item->lapangan?->nama ?? 'Semua Lapangan' }}
                            </td>

                            <td class="px-3.5 py-3 whitespace-nowrap font-medium text-[#0b1c30]">
                                {{ $item->tanggal->format('d-m-Y') }}
                            </td>

                            <td class="px-3.5 py-3 whitespace-nowrap font-mono">
                                {{ substr($item->jam_mulai, 0, 5) }}–{{ substr($item->jam_selesai, 0, 5) }}
                            </td>

                            <td class="px-3.5 py-3 font-bold text-[#0b1c30] whitespace-nowrap">
                                Rp {{ number_format((float) $item->harga, 0, ',', '.') }}
                            </td>

                            <td class="px-3.5 py-3 text-[#474651] max-w-[180px] truncate" title="{{ $item->keterangan ?: '' }}">
                                {{ $item->keterangan ?: '—' }}
                            </td>

                            <td class="px-3.5 py-3">
                                @if ($item->is_active)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-[#acf847] text-[#102000] text-[11px] font-bold">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#102000]"></span>
                                        <span>Aktif</span>
                                    </span>
                                @else
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full bg-gray-100 text-gray-600 text-[11px] font-bold">
                                        Nonaktif
                                    </span>
                                @endif
                            </td>

                            <td class="px-3.5 py-3">
                                <div class="flex items-center justify-end gap-1.5">
                                    <button type="button"
                                        @click="editData = {
                                            id: '{{ $item->id }}',
                                            lapangan_id: '{{ $item->lapangan_id }}',
                                            tanggal: '{{ $item->tanggal->format('Y-m-d') }}',
                                            jam_mulai: '{{ substr($item->jam_mulai, 0, 5) }}',
                                            jam_selesai: '{{ substr($item->jam_selesai, 0, 5) }}',
                                            harga: '{{ (int) $item->harga }}',
                                            keterangan: '{{ addslashes($item->keterangan ?? '') }}',
                                            is_active: {{ $item->is_active ? 'true' : 'false' }}
                                        }; editHargaDisplay = formatThousands('{{ (int) $item->harga }}'); editModalOpen = true;"
                                        class="whitespace-nowrap rounded-lg bg-blue-50 px-2.5 py-1.5 text-[11px] font-bold text-blue-700 hover:bg-blue-100 transition-colors cursor-pointer">
                                        Edit
                                    </button>

                                    <form
                                        action="{{ route('admin.harga-khusus.toggle-status', $item->id) }}"
                                        method="POST">
                                        @csrf
                                        @method('PATCH')

                                        <button type="submit"
                                            class="whitespace-nowrap rounded-lg px-2.5 py-1.5 text-[11px] font-bold transition-colors cursor-pointer {{ $item->is_active ? 'bg-amber-50 text-amber-700 hover:bg-amber-100' : 'bg-green-50 text-green-700 hover:bg-green-100' }}">
                                            {{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>

                                    <form
                                        action="{{ route('admin.harga-khusus.destroy', $item->id) }}"
                                        method="POST"
                                        data-confirm="Yakin ingin menghapus tarif khusus {{ $item->lapangan?->nama ?? 'Semua Lapangan' }} tanggal {{ $item->tanggal->format('d M Y') }} (Rp {{ number_format((float) $item->harga, 0, ',', '.') }}/jam)?">
                                        @csrf
                                        @method('DELETE')

                                        <button type="submit"
                                            class="whitespace-nowrap rounded-lg bg-red-50 px-2.5 py-1.5 text-[11px] font-bold text-red-700 hover:bg-red-100 transition-colors cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-[#474651]">
                                <div class="flex flex-col items-center justify-center gap-2">
                                    <x-lucide-calendar-check class="w-7 h-7 text-gray-400 shrink-0" />
                                    <p class="font-bold text-sm text-[#0b1c30]">Belum ada jadwal tarif khusus mendatang</p>
                                    <p class="text-xs text-[#474651]">Tarif khusus yang tanggalnya sudah lewat otomatis dipindahkan ke tab Riwayat "Selesai".</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            {{-- Pagination Tab Aktif --}}
            <div x-show="tabTotalPages('aktif') > 1" x-cloak class="px-4 py-3 border-t border-[#e5eeff] bg-[#f8faff] flex items-center justify-between gap-2 text-xs">
                <span class="text-[#474651]">Halaman <strong x-text="aktifPage"></strong> dari <strong x-text="tabTotalPages('aktif')"></strong></span>
                <div class="flex items-center gap-1.5">
                    <button type="button" @click="aktifPage = Math.max(1, aktifPage - 1)" :disabled="aktifPage <= 1"
                            class="px-2.5 py-1 rounded-lg border border-[#dce9ff] bg-white font-bold text-[#0b1c30] disabled:opacity-40 cursor-pointer">Sebelumnya</button>
                    <button type="button" @click="aktifPage = Math.min(tabTotalPages('aktif'), aktifPage + 1)" :disabled="aktifPage >= tabTotalPages('aktif')"
                            class="px-2.5 py-1 rounded-lg border border-[#dce9ff] bg-white font-bold text-[#0b1c30] disabled:opacity-40 cursor-pointer">Berikutnya</button>
                </div>
            </div>
        </div>

        {{-- TAB 2: SELESAI (RIWAYAT) --}}
        <div x-show="activeTab === 'selesai'" x-cloak class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-[#eff4ff] text-[#474651]">
                    <tr>
                        <th class="px-3.5 py-3 font-bold">Lapangan</th>
                        <th class="px-3.5 py-3 font-bold">Tanggal</th>
                        <th class="px-3.5 py-3 font-bold">Jam</th>
                        <th class="px-3.5 py-3 font-bold">Tarif / Jam</th>
                        <th class="px-3.5 py-3 font-bold">Keterangan</th>
                        <th class="px-3.5 py-3 font-bold">Status</th>
                        <th class="px-3.5 py-3 font-bold text-right">Aksi</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-[#e5eeff]">
                    @forelse ($hargaKhususSelesai as $item)
                        <tr class="hover:bg-[#f8faff] opacity-90" x-show="isTableRowVisible('selesai', {{ $loop->index }})">
                            <td class="px-3.5 py-3 font-semibold text-[#0b1c30]">
                                {{ $item->lapangan?->nama ?? 'Semua Lapangan' }}
                            </td>

                            <td class="px-3.5 py-3 whitespace-nowrap text-slate-700 font-medium">
                                {{ $item->tanggal->format('d-m-Y') }}
                            </td>

                            <td class="px-3.5 py-3 whitespace-nowrap text-slate-600 font-mono">
                                {{ substr($item->jam_mulai, 0, 5) }}–{{ substr($item->jam_selesai, 0, 5) }}
                            </td>

                            <td class="px-3.5 py-3 font-bold text-[#0b1c30] whitespace-nowrap">
                                Rp {{ number_format((float) $item->harga, 0, ',', '.') }}
                            </td>

                            <td class="px-3.5 py-3 text-[#474651] max-w-[180px] truncate" title="{{ $item->keterangan ?: 'Tarif Khusus Tanggal' }}">
                                <span>{{ $item->keterangan ?: 'Tarif Khusus Tanggal' }}</span>
                            </td>

                            <td class="px-3.5 py-3">
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 text-[11px] font-bold border border-slate-200">
                                    <x-lucide-circle-check class="w-3 h-3 text-slate-500 shrink-0" />
                                    <span>Selesai</span>
                                </span>
                            </td>

                            <td class="px-3.5 py-3">
                                <div class="flex items-center justify-end gap-1.5">
                                    <form
                                        action="{{ route('admin.harga-khusus.destroy', $item->id) }}"
                                        method="POST"
                                        data-confirm="Hapus permanen riwayat {{ $item->lapangan?->nama ?? 'Semua Lapangan' }} tanggal {{ $item->tanggal->format('d M Y') }} (Rp {{ number_format((float) $item->harga, 0, ',', '.') }}/jam)?">
                                        @csrf
                                        @method('DELETE')

                                        <button type="submit"
                                            class="whitespace-nowrap rounded-lg bg-red-50 px-2.5 py-1.5 text-[11px] font-bold text-red-700 hover:bg-red-100 transition-colors cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-[#474651]">
                                <div class="flex flex-col items-center justify-center gap-2">
                                    <x-lucide-history class="w-7 h-7 text-gray-400 shrink-0" />
                                    <p class="font-bold text-sm text-[#0b1c30]">Belum ada riwayat tarif khusus yang selesai</p>
                                    <p class="text-xs text-[#474651]">Tarif khusus yang telah lewat tanggalnya akan otomatis masuk ke sini.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            {{-- Pagination Tab Selesai --}}
            <div x-show="tabTotalPages('selesai') > 1" x-cloak class="px-4 py-3 border-t border-[#e5eeff] bg-[#f8faff] flex items-center justify-between gap-2 text-xs">
                <span class="text-[#474651]">Halaman <strong x-text="selesaiPage"></strong> dari <strong x-text="tabTotalPages('selesai')"></strong> (<span x-text="filteredTabIndices('selesai').length"></span> riwayat)</span>
                <div class="flex items-center gap-1.5">
                    <button type="button" @click="selesaiPage = Math.max(1, selesaiPage - 1)" :disabled="selesaiPage <= 1"
                            class="px-2.5 py-1 rounded-lg border border-[#dce9ff] bg-white font-bold text-[#0b1c30] disabled:opacity-40 cursor-pointer">Sebelumnya</button>
                    <button type="button" @click="selesaiPage = Math.min(tabTotalPages('selesai'), selesaiPage + 1)" :disabled="selesaiPage >= tabTotalPages('selesai')"
                            class="px-2.5 py-1 rounded-lg border border-[#dce9ff] bg-white font-bold text-[#0b1c30] disabled:opacity-40 cursor-pointer">Berikutnya</button>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Edit Harga Khusus --}}
    <div x-show="editModalOpen"
         x-cloak
         role="dialog"
         aria-modal="true"
         aria-labelledby="modal-edit-harga-khusus-title"
         @keydown.escape.window="editModalOpen = false"
         class="fixed inset-0 z-50 overflow-y-auto bg-black/60 flex items-center justify-center p-4">
        <div @click.away="editModalOpen = false"
             class="bg-white rounded-2xl shadow-xl border border-gray-100 max-w-2xl w-full p-6 transition-all transform">
            <div class="flex items-center justify-between pb-4 border-b border-gray-100">
                <h3 id="modal-edit-harga-khusus-title" class="text-lg font-bold text-[#0b1c30]">
                    Edit Aturan Harga Khusus
                </h3>
                <button type="button" @click="editModalOpen = false" aria-label="Tutup modal edit" class="p-1.5 rounded-lg text-gray-500 hover:text-gray-800 hover:bg-gray-100 transition cursor-pointer">
                    <x-lucide-x class="w-5 h-5 shrink-0" />
                </button>
            </div>

            <form :action="'{{ url('admin/harga-khusus') }}/' + editData.id" method="POST" class="mt-5 space-y-4" x-data="{ submitting: false }" @submit="submitting = true">
                @csrf
                @method('PATCH')

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="edit_lapangan_id" class="block text-xs font-semibold text-[#474651] mb-1.5">Lapangan</label>
                        <x-admin.select
                            id="edit_lapangan_id"
                            name="lapangan_id"
                            x-model="editData.lapangan_id"
                            placeholder="Pilih lapangan"
                            :required="true"
                            variant="white"
                            :options="$hkLapanganEditOptions"
                        />
                    </div>

                    <div>
                        <label for="edit_tanggal" class="block text-xs font-semibold text-[#474651] mb-1.5">Tanggal</label>
                        <x-admin.date-picker
                            id="edit_tanggal"
                            name="tanggal"
                            x-model="editData.tanggal"
                            :required="true"
                            variant="white"
                        />
                    </div>

                    <div>
                        <label for="edit_jam_mulai" class="block text-xs font-semibold text-[#474651] mb-1.5">Jam Mulai</label>
                        <x-admin.time-picker
                            id="edit_jam_mulai"
                            name="jam_mulai"
                            x-model="editData.jam_mulai"
                            :required="true"
                            variant="white"
                        />
                    </div>

                    <div>
                        <label for="edit_jam_selesai" class="block text-xs font-semibold text-[#474651] mb-1.5">Jam Selesai</label>
                        <x-admin.time-picker
                            id="edit_jam_selesai"
                            name="jam_selesai"
                            x-model="editData.jam_selesai"
                            :required="true"
                            variant="white"
                        />
                    </div>

                    <div>
                        <label for="edit_harga" class="block text-xs font-semibold text-[#474651] mb-1.5">Tarif per Jam (Rp)</label>
                        <input type="hidden" name="harga" :value="editData.harga">
                        <input id="edit_harga" type="text" inputmode="numeric" autocomplete="off"
                               :value="editHargaDisplay"
                               @input="onEditHargaInput($event)"
                               placeholder="175.000" required
                               class="w-full rounded-xl border border-[#d8deeb] bg-white px-3 py-2.5 text-sm font-bold text-[#0b1c30] focus:ring-2 focus:ring-[#1a146b] outline-none">
                    </div>

                    <div>
                        <label for="edit_keterangan" class="block text-xs font-semibold text-[#474651] mb-1.5">Keterangan (opsional)</label>
                        <input id="edit_keterangan" type="text" name="keterangan" x-model="editData.keterangan" maxlength="150"
                               class="w-full rounded-xl border border-[#d8deeb] bg-white px-3 py-2.5 text-sm text-[#0b1c30] focus:ring-2 focus:ring-[#1a146b] outline-none">
                    </div>
                </div>

                <div class="mt-6 flex justify-end gap-3 pt-4 border-t border-gray-100">
                    <button type="button" @click="editModalOpen = false"
                            class="px-4 py-2.5 rounded-xl border border-gray-300 text-xs font-bold text-gray-700 hover:bg-gray-50 transition-colors cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" :disabled="submitting"
                            class="px-5 py-2.5 rounded-xl bg-[#1a146b] text-xs font-bold text-white hover:bg-[#312e81] disabled:opacity-60 disabled:cursor-not-allowed transition-colors inline-flex items-center gap-1.5 cursor-pointer">
                        <x-lucide-check class="w-4 h-4 text-[#acf847] shrink-0" />
                        <span x-text="submitting ? 'Menyimpan...' : 'Simpan Perubahan'">Simpan Perubahan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
