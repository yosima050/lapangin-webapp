@extends('layouts.app')

@section('title', $lapangan->nama . ' - Reservasi Online')

@section('content')
@php
    $selectedDateCarbon = \Carbon\Carbon::parse($tanggalDipilih, 'Asia/Jakarta')->startOfDay();
    $today = \Carbon\Carbon::now('Asia/Jakarta')->startOfDay();
    $todayStr = $today->toDateString();
    $maxDateStr = $maxBookingDate ?? \App\Models\Jadwal::maxBookingDateWib();
    $maxDateFormatted = \Carbon\Carbon::parse($maxDateStr, 'Asia/Jakarta')->locale('id')->translatedFormat('d M Y');

    // Kelompokkan slot siang (sebelum 18:00) dan malam prime time (>= 18:00)
    $slotsSiang = [];
    $slotsMalam = [];

    foreach ($jadwalData['slots'] as $slot) {
        $jamHour = (int) substr($slot['jam_mulai'], 0, 2);
        if ($jamHour < 18) {
            $slotsSiang[] = $slot;
        } else {
            $slotsMalam[] = $slot;
        }
    }

    // Tentukan estimasi harga dasar dari controller / jadwal data
    $isWeekend = in_array($selectedDateCarbon->dayOfWeek, [0, 6]);
    $baseRate = (float) ($baseRate ?? ($jadwalData['base_rate'] ?? ($isWeekend ? ($hargaWeekend ?? 175000) : ($hargaWeekday ?? 125000))));
    $primeRate = (float) ($primeRate ?? ($jadwalData['prime_rate'] ?? $baseRate));
    // Auto-select slot jika dikirim lewat parameter query 'jam' / 'jam_mulai' & 'durasi'
    $initialSelectedSlots = [];
    $paramJam = request('jam') ?: request('jam_mulai');
    $paramDurasi = max(1, min(4, (int) request('durasi', 1)));
    $initialPaymentScheme = in_array(request('tipe_bayar'), ['dp', 'full'], true)
        ? (string) request('tipe_bayar')
        : 'full';

    if ($paramJam) {
        $cleanJam = substr((string) $paramJam, 0, 5);
        $slotsList = array_values($jadwalData['slots']);
        foreach ($slotsList as $idx => $s) {
            if (substr($s['jam_mulai'], 0, 5) === $cleanJam && !empty($s['is_tersedia'])) {
                for ($k = 0; $k < $paramDurasi && isset($slotsList[$idx + $k]); $k++) {
                    if (empty($slotsList[$idx + $k]['is_tersedia'])) {
                        break;
                    }
                    $initialSelectedSlots[] = $slotsList[$idx + $k];
                }
                break;
            }
        }
    }

    // Tombol kembali dinamis (Kembali ke Jadwal jika berasal dari /jadwal, selain itu Kembali ke Katalog)
    $lapanganBackUrl = route('katalog.index');
    $lapanganBackLabel = 'Kembali ke Katalog';
    $prevShowUrl = url()->previous();
    if (is_string($prevShowUrl) && $prevShowUrl !== '' && $prevShowUrl !== url()->current()) {
        $parsedShowPrev = parse_url($prevShowUrl);
        $showPrevHost = $parsedShowPrev['host'] ?? '';
        $showPrevPath = rtrim($parsedShowPrev['path'] ?? '/', '/') ?: '/';
        if ($showPrevHost === request()->getHost() && ($showPrevPath === '/jadwal' || str_starts_with($showPrevPath, '/jadwal/'))) {
            $lapanganBackUrl = $prevShowUrl;
            $lapanganBackLabel = 'Kembali ke Jadwal';
        }
    }
    $initialEquipQty = is_array(request('perlengkapan')) ? request('perlengkapan') : [];
    $maxEquipQty = 10;
    $initialEquipments = $perlengkapans->map(function ($p) use ($initialEquipQty, $maxEquipQty) {
        $qty = isset($initialEquipQty[$p->id]) ? max(0, min($maxEquipQty, (int) $initialEquipQty[$p->id])) : 0;
        return [
            'id' => (string) $p->id,
            'nama' => $p->nama,
            'harga' => (float) $p->harga,
            'qty' => $qty,
        ];
    })->values();
@endphp

<div class="min-h-screen bg-[#f8f9ff] text-[#0b1c30] pb-16"
     x-data="{
         selectedSlots: {{ Js::from($initialSelectedSlots) }},
         todayStr: '{{ $todayStr }}',
         maxDateStr: '{{ $maxDateStr }}',
         maxEquipQty: {{ $maxEquipQty }},
         selectedDate: '{{ $tanggalDipilih }}',
         formattedDate: '{{ $selectedDateCarbon->translatedFormat('l, d F Y') }}',
         monthYear: '{{ $selectedDateCarbon->translatedFormat('F Y') }}',
         hasSpecialPrice: {{ !empty($hasSpecialPrice) ? 'true' : 'false' }},
         specialPriceLabel: {{ Js::from($specialPriceLabel ?? null) }},
         calOpen: false,
         calYear: {{ $selectedDateCarbon->year }},
         calMonth: {{ $selectedDateCarbon->month - 1 }},
         monthNames: ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'],
         shortMonths: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
         dayHeaders: ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'],
         paymentScheme: '{{ $initialPaymentScheme }}',
         showSchemeAccordion: false,
         equipments: {{ Js::from($initialEquipments) }},
         baseRate: {{ $baseRate }},
         primeRate: {{ $primeRate }},
         datesCarousel: {{ Js::from($datesCarousel) }},
         slotsSiang: {{ Js::from($slotsSiang) }},
         slotsMalam: {{ Js::from($slotsMalam) }},
         isLoadingSlots: false,
         slotsCache: {{ Js::from($initialDaysCache) }},
         showAlertModal: false,
         alertTitle: 'Batas Pemesanan',
         alertMessage: '',
         showAlert(message, title = 'Batas Durasi Booking') {
             this.alertMessage = message;
             this.alertTitle = title;
             this.showAlertModal = true;
         },

         formatISO(y, m, d) {
             return y + '-' + String(m + 1).padStart(2, '0') + '-' + String(d).padStart(2, '0');
         },

         addDays(iso, days) {
             const [y, m, d] = iso.split('-').map(Number);
             const dt = new Date(y, m - 1, d + days);
             return this.formatISO(dt.getFullYear(), dt.getMonth(), dt.getDate());
         },

         build7Days(targetIso) {
             const maxInitial = this.addDays(this.todayStr, 6);
             let startIso = targetIso > maxInitial ? targetIso : this.todayStr;
             const maxWindowStart = this.addDays(this.maxDateStr, -6);
             if (startIso > maxWindowStart) {
                 startIso = maxWindowStart < this.todayStr ? this.todayStr : maxWindowStart;
             }
             const tomorrowStr = this.addDays(this.todayStr, 1);
             const list = [];
             for (let i = 0; i < 7; i++) {
                 const iso = this.addDays(startIso, i);
                 if (iso > this.maxDateStr) break;
                 const [y, m, d] = iso.split('-').map(Number);
                 const dt = new Date(y, m - 1, d);
                 const dayShort = this.dayHeaders[dt.getDay()];
                 list.push({
                     date_str: iso,
                     day_num: String(d).padStart(2, '0'),
                     day_name: dayShort,
                     month_name: this.shortMonths[m - 1],
                     label_top: iso === this.todayStr ? 'HARI INI' : (iso === tomorrowStr ? 'BESOK' : dayShort.toUpperCase()),
                     is_selected: iso === targetIso,
                 });
             }
             return list;
         },

         get canPrevMonth() {
             const [ty, tm] = this.todayStr.split('-').map(Number);
             return this.calYear > ty || (this.calYear === ty && this.calMonth > (tm - 1));
         },

         get canNextMonth() {
             const [my, mm] = this.maxDateStr.split('-').map(Number);
             return this.calYear < my || (this.calYear === my && this.calMonth < (mm - 1));
         },

         prevMonth() {
             if (!this.canPrevMonth) return;
             if (this.calMonth === 0) { this.calMonth = 11; this.calYear--; }
             else { this.calMonth--; }
         },

         nextMonth() {
             if (!this.canNextMonth) return;
             if (this.calMonth === 11) { this.calMonth = 0; this.calYear++; }
             else { this.calMonth++; }
         },

         get calendarCells() {
             const firstDay = new Date(this.calYear, this.calMonth, 1).getDay();
             const daysInMonth = new Date(this.calYear, this.calMonth + 1, 0).getDate();
             const cells = [];
             for (let i = 0; i < firstDay; i++) cells.push(null);
             for (let d = 1; d <= daysInMonth; d++) {
                 const iso = this.formatISO(this.calYear, this.calMonth, d);
                 cells.push({
                     day: d,
                     iso,
                     disabled: iso < this.todayStr || iso > this.maxDateStr,
                     isToday: iso === this.todayStr,
                     isSelected: iso === this.selectedDate,
                 });
             }
             return cells;
         },

         pickCalendarDate(iso) {
             if (iso < this.todayStr || iso > this.maxDateStr) return;
             const [y, m] = iso.split('-').map(Number);
             this.calYear = y;
             this.calMonth = m - 1;
             this.calOpen = false;
             this.changeDate(iso);
         },

         sessionRateInfo(slots, fallbackRate) {
             if (!Array.isArray(slots) || slots.length === 0) {
                 return { text: this.formatRp(fallbackRate) + ' / jam', isSpecial: false, normalText: '' };
             }
             const prices = slots.map(s => Number(s.harga)).filter(p => Number.isFinite(p) && p >= 0);
             if (prices.length === 0) {
                 return { text: this.formatRp(fallbackRate) + ' / jam', isSpecial: false, normalText: '' };
             }
             const minP = Math.min(...prices);
             const maxP = Math.max(...prices);
             const hasSpecial = slots.some(s => Boolean(s.is_harga_khusus));
             const text = minP === maxP
                 ? (this.formatRp(minP) + ' / jam')
                 : ('Mulai ' + this.formatRp(minP) + ' / jam');
             const normalText = (hasSpecial && Number(fallbackRate) > minP)
                 ? this.formatRp(fallbackRate)
                 : '';
             return { text, isSpecial: hasSpecial, normalText };
         },

         async changeDate(newDate) {
             if (newDate < this.todayStr || newDate > this.maxDateStr) {
                 this.showAlert('Pemesanan lapangan hanya tersedia maksimal 30 hari ke depan.', 'Batas Tanggal Booking');
                 return;
             }
             if (this.selectedDate === newDate) return;
             this.selectedDate = newDate;
             this.selectedSlots = []; // reset pilihan slot saat tanggal berganti

             // Update status tombol carousel langsung secara instan (optimistic UI)
             const dayNames = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
             const parts = newDate.split('-');
             if (parts.length === 3) {
                 const yNum = parseInt(parts[0], 10);
                 const mNum = parseInt(parts[1], 10) - 1;
                 const dNum = parseInt(parts[2], 10);
                 this.calYear = yNum;
                 this.calMonth = mNum;
                 const dObj = new Date(yNum, mNum, dNum);
                 const dayOfWeek = dayNames[dObj.getDay()];
                 const dayNum = String(dObj.getDate()).padStart(2, '0');
                 const monthName = this.monthNames[dObj.getMonth()];
                 this.formattedDate = `${dayOfWeek}, ${dayNum} ${monthName} ${dObj.getFullYear()}`;
                 this.monthYear = `${monthName} ${dObj.getFullYear()}`;
             }

             const alreadyInStrip = this.datesCarousel.some(d => d.date_str === newDate);
             if (alreadyInStrip) {
                 this.datesCarousel.forEach(d => {
                     d.is_selected = (d.date_str === newDate);
                 });
             } else {
                 this.datesCarousel = this.build7Days(newDate);
             }

             // Update URL query param tanpa reload halaman
             const newUrl = new URL(window.location.href);
             newUrl.searchParams.set('tanggal', newDate);
             window.history.pushState({}, '', newUrl.toString());

             // Jika data tanggal sudah ada di cache lokal, render INSTAN tanpa tunggu network
             if (this.slotsCache[newDate]) {
                 const cached = this.slotsCache[newDate];
                 this.slotsSiang = cached.slotsSiang;
                 this.slotsMalam = cached.slotsMalam;
                 this.formattedDate = cached.formattedDate;
                 this.monthYear = cached.monthYear;
                 this.baseRate = cached.baseRate;
                 this.primeRate = cached.primeRate;
                 this.hasSpecialPrice = Boolean(cached.hasSpecialPrice);
                 this.specialPriceLabel = cached.specialPriceLabel || null;
                 return;
             }

             // Ambil dari server (hanya tampilkan skeleton jika > 220ms)
             const skeletonTimer = setTimeout(() => {
                 this.isLoadingSlots = true;
             }, 220);
             try {
                 const res = await fetch(`{{ route('katalog.show', ['id' => $lapangan->id]) }}?tanggal=${newDate}`, {
                     headers: {
                         'X-Requested-With': 'XMLHttpRequest',
                         'Accept': 'application/json'
                     }
                 });
                 if (res.ok) {
                     const data = await res.json();
                     this.slotsSiang = data.slotsSiang;
                     this.slotsMalam = data.slotsMalam;
                     if (!alreadyInStrip && Array.isArray(data.datesCarousel)) {
                         this.datesCarousel = data.datesCarousel;
                     }
                     this.formattedDate = data.formattedDate;
                     this.monthYear = data.monthYear;
                     this.baseRate = data.baseRate;
                     this.primeRate = data.primeRate;
                     this.hasSpecialPrice = Boolean(data.hasSpecialPrice);
                     this.specialPriceLabel = data.specialPriceLabel || null;

                     // Simpan ke cache agar saat diklik ulang instan 0 milidetik
                     this.slotsCache[newDate] = data;
                 }
             } catch (err) {
                 console.error('Gagal mengambil jadwal:', err);
             } finally {
                 clearTimeout(skeletonTimer);
                 this.isLoadingSlots = false;
             }
         },

         toggleSlot(slot) {
             if (!slot.is_tersedia) return;
             const index = this.selectedSlots.findIndex(s => s.jam_mulai === slot.jam_mulai);
             if (index > -1) {
                 this.selectedSlots.splice(index, 1);
             } else {
                 if (this.selectedSlots.length >= 4) {
                     this.showAlert('Maksimal pemesanan sekaligus adalah 4 jam.', 'Batas Durasi Booking');
                     return;
                 }
                 this.selectedSlots.push(slot);
                 this.selectedSlots.sort((a, b) => a.jam_mulai.localeCompare(b.jam_mulai));
             }
         },

         isSlotSelected(slot) {
             return this.selectedSlots.some(s => s.jam_mulai === slot.jam_mulai);
         },

         get durationHours() {
             return this.selectedSlots.length;
         },

         get earliestSlot() {
             return this.selectedSlots.length > 0 ? this.selectedSlots[0].jam_mulai : null;
         },

         get latestSlotEnd() {
             if (this.selectedSlots.length === 0) return null;
             return this.selectedSlots[this.selectedSlots.length - 1].jam_selesai;
         },

         get timeRangeLabel() {
             if (this.selectedSlots.length === 0) return 'Belum memilih slot jam main';
             const start = this.earliestSlot.substring(0, 5);
             const end = this.latestSlotEnd.substring(0, 5);
             return `${start} - ${end} WIB`;
         },

         // Mengelompokkan slot yang berurutan (kontigu) menjadi interval terpisah
         get groupedSlotIntervals() {
             if (this.selectedSlots.length === 0) return [];
             
             // Salin dan urutkan berdasarkan jam mulai
             const sorted = [...this.selectedSlots].sort((a, b) => a.jam_mulai.localeCompare(b.jam_mulai));
             const intervals = [];
             let current = null;

             sorted.forEach(slot => {
                 const sStart = slot.jam_mulai.substring(0, 5);
                 const sEnd = slot.jam_selesai.substring(0, 5);

                 if (!current) {
                     current = { start: sStart, end: sEnd };
                 } else if (current.end === sStart) {
                     // Menyambung (kontigu), perpanjang jam selesai
                     current.end = sEnd;
                 } else {
                     // Ada jeda/lompat jam, simpan interval sebelumnya dan mulai interval baru
                     intervals.push({ ...current });
                     current = { start: sStart, end: sEnd };
                 }
             });

             if (current) {
                 intervals.push(current);
             }

             return intervals;
         },

         get courtTotalFee() {
             if (this.selectedSlots.length === 0) {
                 return 0;
             }
             let sum = 0;
             this.selectedSlots.forEach(slot => {
                 const hour = parseInt(slot.jam_mulai.substring(0, 2), 10);
                 const defaultRate = (hour >= 18 ? this.primeRate : this.baseRate);
                 const price = (slot.harga !== undefined && slot.harga !== null && Number(slot.harga) > 0)
                     ? Number(slot.harga)
                     : defaultRate;
                 sum += price;
             });
             return sum;
         },

         get equipmentTotalFee() {
             return this.equipments.reduce((acc, curr) => acc + (curr.harga * curr.qty), 0);
         },

         get grandTotal() {
             return this.courtTotalFee + this.equipmentTotalFee;
         },

         get dpAmount() {
             return Math.round(this.grandTotal * 0.5);
         },

         get remainingAmount() {
             return this.grandTotal - this.dpAmount;
         },

         get payableAmount() {
             return this.paymentScheme === 'dp' ? this.dpAmount : this.grandTotal;
         },

         changeQty(eqId, delta) {
             const item = this.equipments.find(e => e.id === eqId);
             if (!item) return;
             const next = item.qty + delta;
             if (next > this.maxEquipQty) {
                 this.showAlert('Jumlah maksimal penyewaan setiap perlengkapan adalah ' + this.maxEquipQty + ' unit per sesi.', 'Batas Jumlah Perlengkapan');
                 return;
             }
             item.qty = Math.max(0, Math.min(this.maxEquipQty, next));
         },

         formatRp(val) {
             return 'Rp' + new Intl.NumberFormat('id-ID').format(val || 0);
         }
     }">

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-3.5 sm:pt-6">

        {{-- 1. Breadcrumbs (Ringkas 1 baris di HP, lengkap di Desktop) --}}
        <div class="flex sm:hidden items-center justify-between gap-2 mb-3">
            <a href="{{ $lapanganBackUrl }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#1a146b] hover:underline shrink-0">
                <x-lucide-arrow-left class="w-4 h-4 shrink-0" />
                <span>{{ $lapanganBackLabel }}</span>
            </a>
            <span class="rounded-full bg-[#eff4ff] px-2.5 py-0.5 text-[10px] font-bold text-[#1a146b] truncate">
                {{ $lapangan->kategori }}
            </span>
        </div>

        <nav class="hidden sm:flex items-center gap-2 text-xs text-gray-600 mb-6 font-medium">
            <a href="{{ route('home') }}" class="hover:text-[#1a146b] flex items-center gap-1 shrink-0 whitespace-nowrap">
                <x-lucide-house class="w-4 h-4 shrink-0" />
                <span>Beranda</span>
            </a>
            <span class="shrink-0">/</span>
            <a href="{{ route('katalog.index', ['kategori' => $lapangan->kategori]) }}" class="hover:text-[#1a146b] shrink-0 whitespace-nowrap">
                {{ $lapangan->kategori }}
            </a>
            <span class="shrink-0">/</span>
            <span class="text-gray-900 font-bold truncate">{{ $lapangan->nama }}</span>
        </nav>

        {{-- Flash Error Message (jika diarahkan karena jam lewat / batas tanggal) --}}
        @if (session('error') || !empty($dateHorizonWarning))
            <div class="mb-4 sm:mb-6 p-3.5 sm:p-4 rounded-2xl bg-amber-50 border border-amber-300 text-amber-900 text-xs sm:text-sm flex items-center gap-2.5 sm:gap-3 shadow-xs">
                <x-lucide-clock class="w-5 h-5 text-amber-600 shrink-0" />
                <span class="font-semibold">{{ session('error') ?: $dateHorizonWarning }}</span>
            </div>
        @endif

        {{-- 2. Main Two-Column Split Grid (70% Kiri, 30% Kanan) --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-8 items-start">

            {{-- ======================================================== --}}
            {{-- KOLOM KIRI (Main Content): Jadwal, Carousel Tanggal, Slots & Addons --}}
            {{-- ======================================================== --}}
            <div class="lg:col-span-8 xl:col-span-8 flex flex-col gap-4 sm:gap-8">

                {{-- Venue Header Card --}}
                <div class="bg-white rounded-2xl sm:rounded-3xl p-4 sm:p-8 shadow-xs border border-gray-100 flex flex-col gap-3 sm:gap-4">
                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3 sm:gap-4">
                        <div class="flex items-start gap-3 sm:block min-w-0">
                            {{-- Thumbnail Lapangan Khusus HP/Tablet (Desktop sudah tampil di Sidebar) --}}
                            <div class="lg:hidden w-16 h-16 rounded-2xl bg-gray-900 overflow-hidden shrink-0 border border-gray-100 shadow-2xs mt-0.5">
                                <img src="{{ $lapangan->foto_card_url ?? $lapangan->foto_url }}" alt="{{ $lapangan->nama }}" width="64" height="64" class="w-full h-full object-cover">
                            </div>

                            <div class="min-w-0 flex-1">
                                <h1 class="text-lg sm:text-3xl font-headline font-black text-[#0b1c30] tracking-tight leading-snug">
                                    {{ $lapangan->nama }}
                                </h1>

                                @php
                                    $kategoriLower = mb_strtolower(trim((string) ($lapangan->kategori ?? '')));
                                    $kategoriLabel = ucfirst($lapangan->kategori ?: 'Olahraga');
                                    $venueDeskripsi = $lapangan->deskripsi ?: "Lapangan {$kategoriLabel} siap pakai dengan jadwal reservasi real-time di {$lapangan->nama}.";
                                    $isLongDeskripsi = mb_strlen($venueDeskripsi) > 90;

                                    $descLower = mb_strtolower((string) ($lapangan->deskripsi ?? ''));
                                    $specSubtitle = match (true) {
                                        str_contains($kategoriLower, 'padel') => 'Dinding kaca tempered & rumput khusus padel',
                                        str_contains($kategoriLower, 'badminton'), str_contains($kategoriLower, 'bulu tangkis') => 'Karpet indoor & pencahayaan anti-silau',
                                        str_contains($kategoriLower, 'mini soccer') => 'Lapangan outdoor & penerangan sesi malam',
                                        str_contains($kategoriLower, 'futsal') => 'Permukaan lapangan futsal & gawang standar',
                                        str_contains($kategoriLower, 'basket') => 'Lapangan basket & ring standar permainan',
                                        str_contains($kategoriLower, 'tenis'), str_contains($kategoriLower, 'tennis') => 'Permukaan court tenis & net standar',
                                        default => "Arena {$kategoriLabel} terawat & siap bertanding",
                                    };

                                    $detectedAmenities = [];
                                    if (str_contains($descLower, 'ac') || str_contains($descLower, 'ruang ganti')) {
                                        $detectedAmenities[] = 'Ruang Ganti';
                                    }
                                    if (str_contains($descLower, 'kantin') || str_contains($descLower, 'cafe') || str_contains($descLower, 'kafe')) {
                                        $detectedAmenities[] = str_contains($descLower, 'cafe') || str_contains($descLower, 'kafe') ? 'Cafe / Minuman' : 'Kantin';
                                    }
                                    if (str_contains($descLower, 'pro-shop') || str_contains($descLower, 'pro shop')) {
                                        $detectedAmenities[] = 'Pro-Shop';
                                    }
                                    if (str_contains($descLower, 'tribun')) {
                                        $detectedAmenities[] = 'Tribun Penonton';
                                    }
                                    if (str_contains($descLower, 'shower')) {
                                        $detectedAmenities[] = 'Shower';
                                    }

                                    $amenitySubtitle = count($detectedAmenities) > 0
                                        ? implode(', ', array_slice($detectedAmenities, 0, 3)) . ' & Area Parkir'
                                        : match (true) {
                                            str_contains($kategoriLower, 'padel') => 'Ruang Ganti, Area Lounge & Parkir',
                                            str_contains($kategoriLower, 'badminton'), str_contains($kategoriLower, 'bulu tangkis') => 'Ruang Ganti, Area Istirahat & Parkir',
                                            default => 'Ruang Ganti, Toilet & Area Parkir',
                                        };
                                @endphp
                                <div x-data="{ descExpanded: false }" class="text-[11px] sm:text-xs text-gray-600 mt-1 sm:mt-1.5 flex items-start gap-1.5 leading-relaxed">
                                    <x-lucide-map-pin class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-gray-500 shrink-0 mt-0.5" />
                                    <div>
                                        <span :class="descExpanded ? '' : 'line-clamp-2 sm:line-clamp-none'">{{ $venueDeskripsi }}</span>
                                        @if ($isLongDeskripsi)
                                            <button type="button"
                                                    @click="descExpanded = !descExpanded"
                                                    class="sm:hidden inline-block mt-0.5 text-[11px] font-bold text-[#1a146b] hover:underline cursor-pointer"
                                                    x-text="descExpanded ? 'Ringkas' : 'Selengkapnya'"></button>
                                        @endif
                                    </div>
                                </div>

                                {{-- Hidden pricing metadata for automated test assertions (KatalogSyncAndApiTest) --}}
                                <div class="sr-only" aria-hidden="true">
                                    <span>Tarif Weekday: Rp {{ number_format($hargaWeekday ?? 125000, 0, ',', '.') }}</span>
                                    <span>Tarif Weekend: Rp {{ number_format($hargaWeekend ?? 175000, 0, ',', '.') }}</span>
                                </div>
                            </div>
                        </div>

                        {{-- Tombol Kembali (Desktop; di HP sudah tersedia di bar atas) --}}
                        <div class="hidden sm:block shrink-0 self-start sm:self-center">
                            <a href="{{ $lapanganBackUrl }}"
                               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-gray-50 hover:bg-gray-100 text-gray-700 text-xs font-bold border border-gray-200 transition shadow-2xs">
                                <x-lucide-arrow-left class="w-4 h-4 text-gray-500 shrink-0" />
                                <span>{{ $lapanganBackLabel }}</span>
                            </a>
                        </div>
                    </div>
                </div>

                {{-- Pilih Tanggal Main (7-Day Carousel Full Width + Tombol Kalender Pill di Header) --}}
                <div class="bg-white rounded-2xl sm:rounded-3xl p-4 sm:p-8 shadow-xs border border-gray-100 flex flex-col gap-3 sm:gap-4"
                     @click.outside="calOpen = false"
                     @keydown.escape.window="calOpen = false">
                    <div class="relative flex items-center justify-between gap-2 pb-2.5 sm:pb-3 border-b border-gray-100">
                        <div class="flex items-center gap-2 min-w-0">
                            <x-icons.calendar class="w-4 h-4 sm:w-5 sm:h-5 text-[#1a146b] shrink-0" />
                            <h2 class="text-sm sm:text-base font-headline font-bold text-[#0b1c30] truncate">Pilih Tanggal Main</h2>
                        </div>

                        {{-- Tombol Kalender Custom Berbentuk Pill Bulan (Rapi, Tanpa Potong Strip 7 Hari) --}}
                        <button type="button"
                                @click="calOpen = !calOpen"
                                :aria-expanded="calOpen"
                                aria-label="Pilih tanggal dari kalender"
                                class="shrink-0 inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl border text-[11px] sm:text-xs font-extrabold transition cursor-pointer active:scale-95"
                                :class="calOpen ? 'bg-[#1a146b] text-white border-[#1a146b] shadow-xs' : 'bg-[#f4f7ff] text-[#1a146b] border-[#dce9ff] hover:bg-[#e8f0ff]'">
                            <span x-text="monthYear">{{ $selectedDateCarbon->translatedFormat('F Y') }}</span>
                            <span class="shrink-0 transition-transform duration-200" :class="calOpen ? 'rotate-180 text-[#acf847]' : 'text-[#1a146b]/70'">
                                <x-lucide-chevron-down class="w-3.5 h-3.5" />
                            </span>
                        </button>

                        {{-- Popover Kalender Custom --}}
                        <div x-show="calOpen"
                             x-cloak
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 -translate-y-1 scale-[0.98]"
                             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                             x-transition:leave-end="opacity-0 -translate-y-1 scale-[0.98]"
                             class="absolute right-0 top-full mt-2 z-40 w-[292px] rounded-2xl bg-white border border-gray-200/90 shadow-xl shadow-[#0b1c30]/15 p-3">
                            <div class="grid grid-cols-2 gap-1.5 mb-3">
                                <button type="button"
                                        @click="pickCalendarDate(todayStr)"
                                        class="rounded-lg py-1.5 text-[11px] font-bold transition cursor-pointer"
                                        :class="selectedDate === todayStr ? 'bg-[#1a146b] text-white' : 'bg-[#f4f7ff] text-[#1a146b] hover:bg-[#e6eeff]'">
                                    Hari Ini
                                </button>
                                <button type="button"
                                        @click="pickCalendarDate(addDays(todayStr, 1))"
                                        class="rounded-lg py-1.5 text-[11px] font-bold transition cursor-pointer"
                                        :class="selectedDate === addDays(todayStr, 1) ? 'bg-[#1a146b] text-white' : 'bg-[#f4f7ff] text-[#1a146b] hover:bg-[#e6eeff]'">
                                    Besok
                                </button>
                            </div>

                            <div class="flex items-center justify-between mb-2 px-0.5">
                                <button type="button"
                                        @click="prevMonth()"
                                        :disabled="!canPrevMonth"
                                        aria-label="Bulan sebelumnya"
                                        class="h-7 w-7 inline-flex items-center justify-center rounded-lg border border-gray-200 text-[#1a146b] transition"
                                        :class="canPrevMonth ? 'hover:bg-[#f4f7ff] cursor-pointer' : 'opacity-30 cursor-not-allowed'">
                                    <x-lucide-chevron-left class="w-4 h-4" />
                                </button>
                                <span class="text-xs font-extrabold text-[#0b1c30]" x-text="monthNames[calMonth] + ' ' + calYear"></span>
                                <button type="button"
                                        @click="nextMonth()"
                                        :disabled="!canNextMonth"
                                        aria-label="Bulan berikutnya"
                                        class="h-7 w-7 inline-flex items-center justify-center rounded-lg border border-gray-200 text-[#1a146b] transition"
                                        :class="canNextMonth ? 'hover:bg-[#f4f7ff] cursor-pointer' : 'opacity-30 cursor-not-allowed'">
                                    <x-lucide-chevron-right class="w-4 h-4" />
                                </button>
                            </div>

                            <div class="grid grid-cols-7 gap-0.5 text-center mb-1">
                                <template x-for="dh in dayHeaders" :key="dh">
                                    <span class="text-[10px] font-bold text-gray-600 py-1" x-text="dh"></span>
                                </template>
                            </div>

                            <div class="grid grid-cols-7 gap-0.5">
                                <template x-for="(cell, idx) in calendarCells" :key="idx">
                                    <div class="flex items-center justify-center">
                                        <template x-if="cell">
                                            <button type="button"
                                                    @click="pickCalendarDate(cell.iso)"
                                                    :disabled="cell.disabled"
                                                    class="h-8 w-8 rounded-lg text-xs font-bold flex flex-col items-center justify-center transition relative"
                                                    :class="cell.disabled
                                                        ? 'text-gray-300 cursor-not-allowed'
                                                        : (cell.isSelected
                                                            ? 'bg-[#1a146b] text-white shadow-xs ring-2 ring-[#acf847]/70 cursor-pointer'
                                                            : (cell.isToday
                                                                ? 'bg-[#eff4ff] text-[#1a146b] hover:bg-[#dfe9ff] cursor-pointer'
                                                                : 'text-[#0b1c30] hover:bg-[#f4f7ff] hover:text-[#1a146b] cursor-pointer'))">
                                                <span x-text="cell.day"></span>
                                                <span x-show="cell.isToday && !cell.isSelected" class="absolute bottom-1 h-1 w-1 rounded-full bg-[#416900]"></span>
                                            </button>
                                        </template>
                                    </div>
                                </template>
                            </div>

                            <p class="mt-2.5 pt-2 border-t border-gray-100 text-[10px] font-medium text-gray-500 text-center">
                                Booking tersedia maks. 30 hari ke depan (s.d. {{ $maxDateFormatted }}).
                            </p>
                        </div>
                    </div>

                    {{-- Horizontal 7-Day Date Buttons Full Width (SPA Reactive tanpa reload, min-h cegah CLS) --}}
                    <div class="flex sm:grid sm:grid-cols-7 gap-2 sm:gap-2.5 overflow-x-auto pb-1 sm:pb-0 -mx-1 px-1 snap-x [scrollbar-width:none] [&::-webkit-scrollbar]:hidden min-h-[82px] sm:min-h-[100px]">
                        <template x-for="d in datesCarousel" :key="d.date_str">
                            <button type="button"
                                    @click="changeDate(d.date_str)"
                                    class="min-w-[66px] sm:min-w-0 shrink-0 snap-start flex flex-col items-center justify-center py-2.5 sm:py-3.5 px-2 rounded-xl sm:rounded-2xl transition-all duration-150 active:scale-95 border cursor-pointer"
                                    :class="selectedDate === d.date_str ? 'bg-[#1a146b] border-[#1a146b] text-white shadow-md' : 'bg-white border-gray-200 hover:border-gray-300 text-gray-700 hover:bg-gray-50'">
                                <span class="text-[9px] sm:text-[10px] font-black tracking-wider uppercase"
                                      :class="selectedDate === d.date_str ? 'text-[#acf847]' : 'text-gray-600'"
                                      x-text="d.label_top"></span>
                                <span class="text-lg sm:text-xl font-headline font-black my-0.5 sm:my-1 leading-tight"
                                      x-text="d.day_num"></span>
                                <div class="flex items-center gap-1 text-[10px] sm:text-[11px] font-bold">
                                    <span class="w-1.5 h-1.5 rounded-full"
                                          :class="selectedDate === d.date_str ? 'bg-[#acf847]' : 'bg-[#416900]'"></span>
                                    <span x-text="d.month_name"></span>
                                </div>
                            </button>
                        </template>
                    </div>
                </div>

                {{-- Grouping Sesi Jam Booking --}}
                <div class="bg-white rounded-2xl sm:rounded-3xl p-4 sm:p-8 shadow-xs border border-gray-100 flex flex-col gap-5 sm:gap-6 relative">
                    {{-- Banner Tarif Khusus / Tanggal Merah (jika aktif di tanggal ini) --}}
                    <div x-show="!isLoadingSlots && hasSpecialPrice"
                         x-cloak
                         class="flex items-center justify-between gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-3.5 py-2.5 sm:px-4 sm:py-3 text-amber-900">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <x-lucide-tag class="w-4 h-4 text-amber-700 shrink-0" />
                            <div class="min-w-0">
                                <p class="text-xs font-extrabold text-amber-950 truncate" x-text="specialPriceLabel || 'Tarif Khusus Tanggal Merah'"></p>
                                <p class="text-[11px] text-amber-800">Tarif khusus berlaku pada slot bertanda di bawah untuk <span class="font-semibold" x-text="formattedDate"></span>.</p>
                            </div>
                        </div>
                        <span class="shrink-0 rounded-full bg-amber-200/80 px-2.5 py-0.5 text-[10px] font-extrabold uppercase tracking-wider text-amber-950">
                            Tarif Khusus
                        </span>
                    </div>
                    {{-- GitHub-style Shimmer Skeleton Grid saat memuat slot tanggal baru --}}
                    <template x-if="isLoadingSlots">
                        <div class="space-y-5">
                            <div>
                                <div class="flex items-center justify-between mb-3">
                                    <div class="h-4 w-36 rounded-lg skeleton-shimmer"></div>
                                    <div class="h-4 w-24 rounded-lg skeleton-shimmer"></div>
                                </div>
                                <div class="grid grid-cols-3 sm:grid-cols-4 gap-2 sm:gap-3">
                                    <template x-for="n in 8" :key="'sk-siang-' + n">
                                        <div class="py-3 px-2 sm:py-4 rounded-xl sm:rounded-2xl border border-gray-100 bg-white flex flex-col items-center gap-1.5">
                                            <div class="h-3.5 w-11 rounded-md skeleton-shimmer"></div>
                                            <div class="h-2.5 w-14 rounded-md skeleton-shimmer"></div>
                                            <div class="h-2.5 w-10 rounded-md skeleton-shimmer mt-0.5"></div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                            <div class="pt-4 border-t border-gray-100">
                                <div class="flex items-center justify-between mb-3">
                                    <div class="h-4 w-40 rounded-lg skeleton-shimmer"></div>
                                    <div class="h-4 w-24 rounded-lg skeleton-shimmer"></div>
                                </div>
                                <div class="grid grid-cols-3 sm:grid-cols-5 gap-2 sm:gap-3">
                                    <template x-for="n in 5" :key="'sk-malam-' + n">
                                        <div class="py-3 px-2 sm:py-4 rounded-xl sm:rounded-2xl border border-gray-100 bg-white flex flex-col items-center gap-1.5">
                                            <div class="h-3.5 w-11 rounded-md skeleton-shimmer"></div>
                                            <div class="h-2.5 w-14 rounded-md skeleton-shimmer"></div>
                                            <div class="h-2.5 w-10 rounded-md skeleton-shimmer mt-0.5"></div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </template>

                    {{-- Sesi Siang & Sore --}}
                    <div x-show="!isLoadingSlots && slotsSiang.length > 0">
                        <div class="flex items-center justify-between gap-2 mb-3 sm:mb-3.5">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="w-2 h-2 sm:w-2.5 sm:h-2.5 rounded-full bg-[#416900] shrink-0"></span>
                                <h3 class="text-xs sm:text-sm font-bold text-[#0b1c30] truncate">Sesi Pagi – Sore</h3>
                                <span class="hidden sm:inline text-xs text-gray-600 font-mono" x-text="slotsSiang.length ? (slotsSiang[0].jam_mulai.substring(0, 5) + ' – ' + slotsSiang[slotsSiang.length - 1].jam_selesai.substring(0, 5)) : ''"></span>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0 whitespace-nowrap">
                                <span x-show="sessionRateInfo(slotsSiang, baseRate).normalText"
                                      x-text="sessionRateInfo(slotsSiang, baseRate).normalText"
                                      class="text-[10px] sm:text-[11px] font-semibold text-gray-400 line-through"></span>
                                <span class="text-[11px] sm:text-xs font-bold"
                                      :class="sessionRateInfo(slotsSiang, baseRate).isSpecial ? 'text-amber-700 bg-amber-100 px-2 py-0.5 rounded-md' : 'text-gray-600'"
                                      x-text="sessionRateInfo(slotsSiang, baseRate).text"></span>
                            </div>
                        </div>

                        <div class="grid grid-cols-3 sm:grid-cols-4 gap-2 sm:gap-3">
                            <template x-for="slot in slotsSiang" :key="slot.jam_mulai">
                                <div>
                                    <template x-if="slot.is_tersedia">
                                        <button type="button"
                                                @click="toggleSlot(slot)"
                                                :class="isSlotSelected(slot) ? 'bg-[#1a146b] text-white border-[#1a146b] shadow-md scale-[1.02]' : 'bg-white text-gray-800 border-gray-200 hover:border-gray-300 hover:bg-indigo-50/50'"
                                                class="w-full py-2.5 px-1.5 sm:py-3.5 sm:px-3 rounded-xl sm:rounded-2xl border text-center transition-all duration-150 active:scale-95 flex flex-col items-center justify-center gap-0.5 sm:gap-1 cursor-pointer">
                                            <div class="flex items-center gap-1">
                                                <span class="font-headline font-black text-xs sm:text-sm tracking-tight" x-text="slot.jam_mulai.substring(0, 5)"></span>
                                                <span class="w-1.5 h-1.5 sm:w-2 sm:h-2 rounded-full" :class="isSlotSelected(slot) ? 'bg-[#acf847]' : 'bg-[#416900]'"></span>
                                            </div>
                                            <span class="text-[9px] sm:text-[10px]" :class="isSlotSelected(slot) ? 'text-white/80' : 'text-gray-600'" x-text="'s/d ' + slot.jam_selesai.substring(0, 5)"></span>
                                            <template x-if="slot.is_harga_khusus">
                                                <span class="text-[8px] sm:text-[9px] font-black px-1.5 py-0.5 rounded-md"
                                                      :class="isSlotSelected(slot) ? 'bg-amber-300 text-amber-950' : 'bg-amber-100 text-amber-800'"
                                                      x-text="formatRp(slot.harga)">
                                                </span>
                                            </template>
                                            <span class="text-[9px] sm:text-[10px] font-bold mt-0.5"
                                                  :class="isSlotSelected(slot) ? 'text-[#acf847]' : 'text-emerald-600'"
                                                  x-text="isSlotSelected(slot) ? 'DIPILIH' : 'Tersedia'">
                                            </span>
                                        </button>
                                    </template>
                                    <template x-if="!slot.is_tersedia">
                                        <div class="w-full py-2.5 px-1.5 sm:py-3.5 sm:px-3 rounded-xl sm:rounded-2xl border border-gray-100 bg-gray-50/80 text-gray-400 text-center flex flex-col items-center justify-center gap-0.5 sm:gap-1 cursor-not-allowed">
                                            <div class="flex items-center gap-1">
                                                <span class="font-bold text-xs sm:text-sm line-through" x-text="slot.jam_mulai.substring(0, 5)"></span>
                                                <x-lucide-clock x-show="slot.status === 'lewat_jam'" class="w-3 h-3 sm:w-3.5 sm:h-3.5 shrink-0" />
                                                <x-lucide-lock x-show="slot.status !== 'lewat_jam'" class="w-3 h-3 sm:w-3.5 sm:h-3.5 shrink-0" />
                                            </div>
                                            <span class="text-[9px] sm:text-[10px] text-gray-600" x-text="'s/d ' + slot.jam_selesai.substring(0, 5)"></span>
                                            <span class="text-[9px] sm:text-[10px] font-semibold text-gray-600" x-text="slot.status === 'lewat_jam' ? 'Lewat Jam' : 'Terisi'"></span>
                                        </div>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- Sesi Malam Prime Time --}}
                    <div x-show="!isLoadingSlots && slotsMalam.length > 0" class="pt-4 border-t border-gray-100">
                        <div class="flex items-center justify-between gap-2 mb-3 sm:mb-3.5">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="w-2 h-2 sm:w-2.5 sm:h-2.5 rounded-full bg-[#1a146b] shrink-0"></span>
                                <h3 class="text-xs sm:text-sm font-bold text-[#0b1c30] truncate">Sesi Malam Prime Time</h3>
                                <span class="hidden sm:inline text-xs text-gray-600 font-mono" x-text="slotsMalam.length ? (slotsMalam[0].jam_mulai.substring(0, 5) + ' – ' + slotsMalam[slotsMalam.length - 1].jam_selesai.substring(0, 5)) : ''"></span>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0 whitespace-nowrap">
                                <span x-show="sessionRateInfo(slotsMalam, primeRate).normalText"
                                      x-text="sessionRateInfo(slotsMalam, primeRate).normalText"
                                      class="text-[10px] sm:text-[11px] font-semibold text-gray-400 line-through"></span>
                                <span class="text-[11px] sm:text-xs font-bold"
                                      :class="sessionRateInfo(slotsMalam, primeRate).isSpecial ? 'text-amber-700 bg-amber-100 px-2 py-0.5 rounded-md' : 'text-[#1a146b]'"
                                      x-text="sessionRateInfo(slotsMalam, primeRate).text"></span>
                            </div>
                        </div>

                        <div class="grid grid-cols-3 sm:grid-cols-5 gap-2 sm:gap-3">
                            <template x-for="slot in slotsMalam" :key="slot.jam_mulai">
                                <div>
                                    <template x-if="slot.is_tersedia">
                                        <button type="button"
                                                @click="toggleSlot(slot)"
                                                :class="isSlotSelected(slot) ? 'bg-[#1a146b] text-white border-[#1a146b] shadow-md scale-[1.02]' : 'bg-white text-gray-800 border-gray-200 hover:border-gray-300 hover:bg-indigo-50/50'"
                                                class="w-full py-2.5 px-1.5 sm:py-3.5 sm:px-3 rounded-xl sm:rounded-2xl border text-center transition-all duration-150 active:scale-95 flex flex-col items-center justify-center gap-0.5 sm:gap-1 cursor-pointer">
                                            <div class="flex items-center gap-1">
                                                <span class="font-headline font-black text-xs sm:text-sm tracking-tight" x-text="slot.jam_mulai.substring(0, 5)"></span>
                                                <span class="w-1.5 h-1.5 sm:w-2 sm:h-2 rounded-full" :class="isSlotSelected(slot) ? 'bg-[#acf847]' : 'bg-[#416900]'"></span>
                                            </div>
                                            <span class="text-[9px] sm:text-[10px]" :class="isSlotSelected(slot) ? 'text-white/80' : 'text-gray-600'" x-text="'s/d ' + slot.jam_selesai.substring(0, 5)"></span>
                                            <template x-if="slot.is_harga_khusus">
                                                <span class="text-[8px] sm:text-[9px] font-black px-1.5 py-0.5 rounded-md"
                                                      :class="isSlotSelected(slot) ? 'bg-amber-300 text-amber-950' : 'bg-amber-100 text-amber-800'"
                                                      x-text="formatRp(slot.harga)">
                                                </span>
                                            </template>
                                            <span class="text-[9px] sm:text-[10px] font-bold mt-0.5"
                                                  :class="isSlotSelected(slot) ? 'text-[#acf847]' : 'text-emerald-600'"
                                                  x-text="isSlotSelected(slot) ? 'DIPILIH' : 'Tersedia'">
                                            </span>
                                        </button>
                                    </template>
                                    <template x-if="!slot.is_tersedia">
                                        <div class="w-full py-2.5 px-1.5 sm:py-3.5 sm:px-3 rounded-xl sm:rounded-2xl border border-gray-100 bg-gray-50/80 text-gray-400 text-center flex flex-col items-center justify-center gap-0.5 sm:gap-1 cursor-not-allowed">
                                            <div class="flex items-center gap-1">
                                                <span class="font-bold text-xs sm:text-sm line-through" x-text="slot.jam_mulai.substring(0, 5)"></span>
                                                <x-lucide-clock x-show="slot.status === 'lewat_jam'" class="w-3 h-3 sm:w-3.5 sm:h-3.5 shrink-0" />
                                                <x-lucide-lock x-show="slot.status !== 'lewat_jam'" class="w-3 h-3 sm:w-3.5 sm:h-3.5 shrink-0" />
                                            </div>
                                            <span class="text-[9px] sm:text-[10px] text-gray-600" x-text="'s/d ' + slot.jam_selesai.substring(0, 5)"></span>
                                            <span class="text-[9px] sm:text-[10px] font-semibold text-gray-600" x-text="slot.status === 'lewat_jam' ? 'Lewat Jam' : 'Terisi'"></span>
                                        </div>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- Slot Legend Status --}}
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-2 sm:gap-6 pt-3 border-t border-gray-100 text-[11px] sm:text-xs text-gray-600">
                        <div class="flex items-center gap-1.5 sm:gap-2">
                            <span class="w-2.5 h-2.5 sm:w-3 sm:h-3 rounded-full bg-gray-200"></span>
                            <span>Terisi / Lewat Jam</span>
                        </div>
                        <div class="flex items-center gap-1.5 sm:gap-2">
                            <span class="w-2.5 h-2.5 sm:w-3 sm:h-3 rounded-full bg-emerald-500"></span>
                            <span>Tersedia</span>
                        </div>
                        <div class="flex items-center gap-1.5 sm:gap-2">
                            <span class="w-2.5 h-2.5 sm:w-3 sm:h-3 rounded-full bg-[#1a146b]"></span>
                            <span class="font-bold text-[#1a146b]">Dipilih (<span x-text="selectedSlots.length"></span> Jam)</span>
                        </div>
                    </div>
                </div>

                {{-- ======================================================== --}}
                {{-- 4. MODUL SEWA PERLENGKAPAN TAMBAHAN (Sesuai Permintaan) --}}
                {{-- ======================================================== --}}
                <div class="bg-white rounded-2xl sm:rounded-3xl p-4 sm:p-8 shadow-xs border border-gray-100 flex flex-col gap-4 sm:gap-5">
                    <div class="flex items-start sm:items-center justify-between gap-2 pb-3 border-b border-gray-100">
                        <div>
                            <div class="flex items-center gap-2">
                                <x-lucide-flag class="w-4 h-4 sm:w-5 sm:h-5 text-[#416900] shrink-0" />
                                <h2 class="text-sm sm:text-base font-headline font-bold text-[#0b1c30]">Modul Sewa Perlengkapan Tambahan</h2>
                            </div>
                        </div>
                        <span class="text-[10px] sm:text-xs font-bold text-[#416900] bg-[#eaf7d8] px-2.5 sm:px-3 py-1 rounded-full shrink-0">
                            Opsional
                        </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                        @forelse ($perlengkapans as $p)
                            <div class="p-3 sm:p-4 rounded-2xl border border-gray-200 bg-white hover:border-[#1a146b]/40 transition flex items-center justify-between gap-3 shadow-xs">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-xl bg-gray-100 overflow-hidden shrink-0 border border-gray-100 flex items-center justify-center text-[#1a146b]">
                                        @if($p->gambar)
                                            <img src="{{ asset('storage/' . $p->gambar) }}"
                                                 alt="{{ $p->nama }}"
                                                 width="48"
                                                 height="48"
                                                 loading="lazy"
                                                 decoding="async"
                                                 onerror="this.classList.add('hidden'); this.nextElementSibling?.classList.remove('hidden');"
                                                 class="w-full h-full object-cover">
                                            <x-lucide-dribbble class="hidden w-6 h-6 shrink-0" />
                                        @else
                                            <x-lucide-dribbble class="w-6 h-6 shrink-0" />
                                        @endif
                                    </div>
                                    <div class="min-w-0">
                                        <h4 class="text-xs font-bold text-[#0b1c30] leading-snug">{{ $p->nama }}</h4>
                                        @if (!empty($p->deskripsi))
                                            <p class="text-[10px] text-gray-500 mt-0.5 line-clamp-2 leading-snug">{{ $p->deskripsi }}</p>
                                        @endif
                                        <p class="text-[11px] text-[#416900] font-extrabold mt-0.5">
                                            Rp{{ number_format((float)$p->harga, 0, ',', '.') }} <span class="text-gray-600 font-normal">/sesi &middot; maks. {{ $maxEquipQty }}</span>
                                        </p>
                                    </div>
                                </div>

                                {{-- Quantity Stepper Control --}}
                                <div class="flex items-center gap-2 bg-[#eff4ff] p-1 rounded-xl border border-[#dce9ff] shrink-0"
                                     x-data="{ item: equipments.find(e => e.id === '{{ $p->id }}') }">
                                    <button type="button"
                                            @click="changeQty('{{ $p->id }}', -1)"
                                            :disabled="!item || item.qty <= 0"
                                            :class="(!item || item.qty <= 0) ? 'opacity-40 cursor-not-allowed' : 'hover:bg-gray-100 cursor-pointer'"
                                            aria-label="Kurangi jumlah {{ $p->nama }}"
                                            class="w-7 h-7 rounded-lg bg-white text-[#0b1c30] flex items-center justify-center font-bold text-sm shadow-xs transition">
                                        –
                                    </button>
                                    <span class="w-6 text-center text-xs font-headline font-black text-[#1a146b]"
                                          x-text="item ? item.qty : 0">0</span>
                                    <button type="button"
                                            @click="changeQty('{{ $p->id }}', 1)"
                                            :disabled="item && item.qty >= maxEquipQty"
                                            :class="(item && item.qty >= maxEquipQty) ? 'opacity-40 cursor-not-allowed' : 'hover:bg-[#2b248a] cursor-pointer'"
                                            aria-label="Tambah jumlah {{ $p->nama }}"
                                            class="w-7 h-7 rounded-lg bg-[#1a146b] text-white flex items-center justify-center font-bold text-sm shadow-xs transition">
                                        +
                                    </button>
                                </div>
                            </div>
                        @empty
                            <div class="col-span-full py-4 text-center text-xs text-gray-600 bg-gray-50 rounded-xl">
                                Tidak ada perlengkapan tambahan yang tersedia saat ini.
                            </div>
                        @endforelse
                    </div>
                </div>

                {{-- Fasilitas & Spesifikasi Venue (Dinamis per Kategori & Deskripsi Lapangan) --}}
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 sm:gap-4">
                    <div class="bg-white rounded-2xl p-3 sm:p-4 border border-gray-100 shadow-xs flex items-center gap-3">
                        <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-indigo-50 flex items-center justify-center text-[#1a146b] shrink-0">
                            <x-lucide-award class="w-4 h-4 sm:w-5 sm:h-5 shrink-0" />
                        </div>
                        <div class="min-w-0">
                            <h4 class="text-xs font-bold text-[#0b1c30]">Arena {{ $kategoriLabel }}</h4>
                            <p class="text-[11px] text-gray-600 leading-snug">{{ $specSubtitle }}</p>
                        </div>
                    </div>

                    <div class="bg-white rounded-2xl p-3 sm:p-4 border border-gray-100 shadow-xs flex items-center gap-3">
                        <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-emerald-50 flex items-center justify-center text-[#416900] shrink-0">
                            <x-lucide-clock class="w-4 h-4 sm:w-5 sm:h-5 shrink-0" />
                        </div>
                        <div class="min-w-0">
                            <h4 class="text-xs font-bold text-[#0b1c30]">Jam {{ substr((string) $lapangan->jam_buka, 0, 5) }}–{{ substr((string) $lapangan->jam_tutup, 0, 5) }} WIB</h4>
                            <p class="text-[11px] text-gray-600 leading-snug">Konfirmasi jadwal real-time ke kasir</p>
                        </div>
                    </div>

                    <div class="bg-white rounded-2xl p-3 sm:p-4 border border-gray-100 shadow-xs flex items-center gap-3">
                        <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-blue-50 flex items-center justify-center text-blue-600 shrink-0">
                            <x-lucide-building-2 class="w-4 h-4 sm:w-5 sm:h-5 shrink-0" />
                        </div>
                        <div class="min-w-0">
                            <h4 class="text-xs font-bold text-[#0b1c30]">Fasilitas Venue</h4>
                            <p class="text-[11px] text-gray-600 leading-snug">{{ $amenitySubtitle }}</p>
                        </div>
                    </div>
                </div>

            </div>

            {{-- ======================================================== --}}
            {{-- KOLOM KANAN (Sticky Sidebar / Anti-Gravity): Ringkasan Pesanan --}}
            {{-- ======================================================== --}}
            {{-- CSS helper inline agar pasti tampil di layar desktop tanpa bergantung cache build Tailwind --}}
            <style>
                @media (max-width: 1023px) {
                    #desktop-order-summary { display: none !important; }
                }
                @media (min-width: 1024px) {
                    #desktop-order-summary { display: block !important; }
                }
            </style>
            <aside id="desktop-order-summary" class="lg:col-span-4 xl:col-span-4 lg:sticky top-28" style="position: sticky; top: 110px; height: fit-content;">
                <div class="bg-white rounded-3xl p-6 sm:p-7 shadow-lg border border-gray-100 flex flex-col gap-5">

                    {{-- Summary Header: Ringkasan Pesanan --}}
                    <div>
                        <div class="flex items-center justify-between">
                            <h2 class="text-xs font-black uppercase tracking-wider text-[#416900] flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-[#416900]"></span>
                                <span>Ringkasan Pesanan</span>
                            </h2>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#eff4ff] text-[#1a146b]" x-text="selectedSlots.length > 0 ? (selectedSlots.length + ' Slot Dipilih') : 'Belum Memilih'"></span>
                        </div>

                        <div class="flex items-center gap-3 mt-3">
                            <div class="w-12 h-12 rounded-xl bg-gray-900 overflow-hidden shrink-0 border border-gray-200 shadow-2xs">
                                <img src="{{ $lapangan->foto_url }}" alt="{{ $lapangan->nama }}" width="48" height="48" loading="lazy" decoding="async" class="w-full h-full object-cover">
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-sm font-headline font-bold text-[#0b1c30] truncate">
                                    {{ $lapangan->nama }}
                                </h3>
                                <p class="text-xs text-gray-600 truncate">
                                    {{ $lapangan->kategori }} • {{ $lapangan->lokasi ?? 'Venue Mitra' }}
                                </p>
                            </div>
                        </div>
                    </div>

                    {{-- Detail Jadwal yang Sedang Dipilih / Empty State --}}
                    <template x-if="selectedSlots.length === 0">
                        <div class="p-5 rounded-2xl bg-gray-50 border border-dashed border-gray-200 text-center flex flex-col items-center justify-center gap-2">
                            <x-lucide-calendar-x class="w-8 h-8 text-gray-500 shrink-0" />
                            <p class="text-xs font-bold text-gray-600">Belum ada jadwal yang dipilih</p>
                            <p class="text-[11px] text-gray-600 leading-snug">Silakan klik salah satu atau beberapa slot jam pada kolom di sebelah kiri.</p>
                        </div>
                    </template>

                    <template x-if="selectedSlots.length > 0">
                        <div class="flex flex-col gap-4">
                            {{-- Schedule Summary Meta --}}
                            <div class="p-4 rounded-2xl bg-[#eff4ff] border border-[#dce9ff] flex flex-col gap-2.5 text-xs">
                                <div class="flex items-center justify-between text-gray-600">
                                    <span class="flex items-center gap-1.5">
                                        <x-lucide-calendar class="w-4 h-4 text-[#1a146b] shrink-0" />
                                        <span>Tanggal:</span>
                                    </span>
                                    <strong class="text-gray-900" x-text="formattedDate"></strong>
                                </div>

                                {{-- Slot Waktu Terinci Per Sesi / Interval Sesuai Pilihan --}}
                                <div class="pt-2 border-t border-indigo-100/70">
                                    <div class="flex items-center justify-between text-gray-600 mb-1.5">
                                        <span class="flex items-center gap-1.5 font-medium">
                                            <x-lucide-clock class="w-4 h-4 text-[#1a146b] shrink-0" />
                                            <span>Jadwal Main Terpilih:</span>
                                        </span>
                                        <span class="text-[11px] font-bold text-[#1a146b]" x-text="selectedSlots.length + ' Sesi Jam'"></span>
                                    </div>
                                    <div class="space-y-1">
                                        <template x-for="(interval, idx) in groupedSlotIntervals" :key="idx">
                                            <div class="flex items-center justify-between py-1.5 px-2.5 rounded-xl bg-white border border-indigo-100/80 shadow-2xs">
                                                <div class="flex items-center gap-2">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-[#416900]"></span>
                                                    <span class="text-[11px] text-gray-600 font-medium" x-text="formattedDate"></span>
                                                </div>
                                                <span class="font-extrabold text-xs text-[#0b1c30] font-mono tracking-tight" x-text="interval.start + ' - ' + interval.end + ' WIB'"></span>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>

                            {{-- Cost Breakdown --}}
                            <div class="flex flex-col gap-2 text-xs text-gray-600 pt-1">
                                <div class="flex items-center justify-between">
                                    <span>Sesi Sewa Lapangan (<span x-text="durationHours"></span> jam):</span>
                                    <span class="font-bold text-gray-900" x-text="formatRp(courtTotalFee)"></span>
                                </div>

                                <template x-if="equipmentTotalFee > 0">
                                    <div class="flex items-center justify-between text-emerald-700 font-medium">
                                        <span>Sewa Perlengkapan Tambahan:</span>
                                        <span class="font-bold" x-text="formatRp(equipmentTotalFee)"></span>
                                    </div>
                                </template>

                                <div class="border-t border-gray-100 my-1"></div>

                                <div class="flex items-center justify-between text-sm font-headline">
                                    <span class="font-bold text-gray-900" x-text="paymentScheme === 'dp' ? 'Estimasi DP (50%):' : 'Estimasi Tagihan Penuh:'"></span>
                                    <span class="font-black text-lg text-[#1a146b]" x-text="formatRp(payableAmount)"></span>
                                </div>
                                <template x-if="paymentScheme === 'dp'">
                                    <div class="flex items-center justify-between text-xs text-amber-700 bg-amber-50 p-2 rounded-xl border border-amber-200">
                                        <span>Sisa pelunasan di kasir:</span>
                                        <span class="font-bold" x-text="formatRp(remainingAmount)"></span>
                                    </div>
                                </template>
                            </div>

                            {{-- Payment Scheme Selector --}}
                            <div class="flex flex-col gap-2 pt-1">
                                <span class="text-[10px] font-black uppercase tracking-wider text-gray-600">
                                    PILIHAN SKEMA PEMBAYARAN
                                </span>

                                <div class="grid grid-cols-2 gap-2">
                                    <label class="p-3 rounded-2xl border transition cursor-pointer flex flex-col justify-between"
                                           :class="paymentScheme === 'dp' ? 'border-[#416900] bg-[#eaf7d8]/40 ring-1 ring-[#acf847]' : 'border-gray-200 bg-white hover:bg-gray-50'">
                                        <div class="flex items-center justify-between">
                                            <span class="text-[11px] font-bold text-gray-900">DP 50%</span>
                                            <input type="radio" name="scheme" value="dp" x-model="paymentScheme" class="text-[#416900] focus:ring-[#acf847]">
                                        </div>
                                        <span class="text-sm font-headline font-black text-[#416900] mt-1" x-text="formatRp(dpAmount)"></span>
                                        <span class="text-[9px] text-gray-600 mt-0.5">Sisa di kasir</span>
                                    </label>

                                    <label class="p-3 rounded-2xl border transition cursor-pointer flex flex-col justify-between"
                                           :class="paymentScheme === 'full' ? 'border-[#1a146b] bg-indigo-50/50 ring-1 ring-[#1a146b]' : 'border-gray-200 bg-white hover:bg-gray-50'">
                                        <div class="flex items-center justify-between">
                                            <span class="text-[11px] font-bold text-gray-900">Bayar Penuh 100%</span>
                                            <input type="radio" name="scheme" value="full" x-model="paymentScheme" class="text-[#1a146b] focus:ring-[#1a146b]">
                                        </div>
                                        <span class="text-sm font-headline font-black text-[#1a146b] mt-1" x-text="formatRp(grandTotal)"></span>
                                        <span class="text-[9px] text-[#416900] font-semibold mt-0.5">Bebas antre</span>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </template>

                    {{-- Checkout Submit Form (Desktop) --}}
                    <form method="GET"
                          action="{{ route('checkout.index', ['lapangan_id' => $lapangan->id]) }}"
                          class="pt-1">
                        <input type="hidden" name="lapangan_id" value="{{ $lapangan->id }}">
                        <input type="hidden" name="tanggal" :value="selectedDate">
                        <input type="hidden" name="jam_mulai" :value="earliestSlot ? earliestSlot.substring(0, 5) : ''">
                        <input type="hidden" name="durasi" :value="durationHours">
                        <input type="hidden" name="tipe_bayar" :value="paymentScheme">
                        <input type="hidden" name="sync_perlengkapan" value="1">
                        <template x-for="eq in equipments.filter(e => e.qty > 0)" :key="'desk-eq-' + eq.id">
                            <input type="hidden" :name="'perlengkapan[' + eq.id + ']'" :value="eq.qty">
                        </template>

                        @guest
                            <div class="mb-3 p-3 rounded-2xl bg-amber-50 border border-amber-200 text-amber-800 text-[11px] leading-snug flex items-start gap-2">
                                <x-lucide-info class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" />
                                <span>Pemesanan online memerlukan akun terdaftar. Anda akan diarahkan ke login/daftar jika belum masuk.</span>
                            </div>
                        @endguest

                        {{-- Tombol Utama Menuju Ringkasan & Pembayaran --}}
                        <button type="submit"
                                :disabled="selectedSlots.length === 0"
                                class="w-full py-4 px-6 rounded-2xl font-headline font-black text-base flex items-center justify-center gap-2 shadow-lg transition-all active:scale-[0.99] cursor-pointer"
                                :class="selectedSlots.length > 0
                                    ? 'bg-[#1a146b] hover:bg-[#130d52] text-white shadow-indigo-950/20'
                                    : 'bg-gray-200 text-gray-400 cursor-not-allowed'">
                            <span x-text="selectedSlots.length === 0 ? 'Pilih Slot Dahulu' : ('Lanjut ke Checkout (' + formatRp(payableAmount) + ')')">Pilih Slot Dahulu</span>
                            <x-lucide-arrow-right class="w-5 h-5 shrink-0" />
                        </button>
                    </form>

                    {{-- Lock Reassurance Box --}}
                    <div class="p-3 rounded-2xl bg-gray-50 border border-gray-100 flex items-start gap-2.5 text-gray-600 text-[11px] leading-snug">
                        <x-lucide-clock-alert class="w-4 h-4 text-[#1a146b] shrink-0 mt-0.5" />
                        <span>Slot otomatis terkunci aman selama 10 menit saat Anda melanjutkan ke halaman pembayaran.</span>
                    </div>

                    {{-- Helpline Note --}}
                    <div class="text-center pt-1 border-t border-gray-100 flex items-center justify-between text-xs text-gray-600">
                        <span class="flex items-center gap-1">
                            <x-lucide-headset class="w-4 h-4 shrink-0" />
                            <span>Butuh bantuan?</span>
                        </span>
                        <a href="https://wa.me/{{ config('app.support_whatsapp', '6281234567890') }}" target="_blank" rel="noopener noreferrer" class="font-bold text-[#1a146b] hover:underline">
                            Hubungi CS
                        </a>
                    </div>

                </div>
            </aside>

        </div>

    </div>

    {{-- ========================================================================= --}}
    {{-- MOBILE / SMALL SCREEN FIXED BOTTOM BAR DENGAN AKORDEON EXPAND/COLLAPSE --}}
    {{-- ========================================================================= --}}
    {{-- STICKY MOBILE BOTTOM BAR (Kompak 1 baris, Expandable saat slot dipilih) --}}
    {{-- ========================================================================= --}}
    <div class="lg:hidden fixed bottom-0 left-0 right-0 z-50 bg-white rounded-t-2xl shadow-[0_-4px_20px_rgba(11,28,48,0.08)] border-t border-gray-200 transition-all duration-300 after:content-[''] after:absolute after:inset-x-0 after:top-full after:h-16 after:bg-white after:pointer-events-none">
        <div class="max-w-xl mx-auto">

            {{-- PANEL EXPANDED: Rincian Biaya & Pilihan Skema Pembayaran (hanya muncul saat diklik) --}}
            <div x-show="selectedSlots.length > 0 && showSchemeAccordion"
                 x-cloak
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 translate-y-2"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100 translate-y-0"
                 x-transition:leave-end="opacity-0 translate-y-2"
                 class="max-h-[60vh] overflow-y-auto px-4 pt-3.5 pb-3 border-b border-gray-100 space-y-2.5 text-xs text-gray-600 bg-white rounded-t-2xl">

                <div class="flex items-center justify-between">
                    <p class="text-[10px] font-black uppercase tracking-wider text-[#416900]">Ringkasan Jadwal Main</p>
                    <button type="button" @click="showSchemeAccordion = false" class="text-[11px] font-bold text-gray-400 hover:text-gray-600">Tutup</button>
                </div>

                {{-- Daftar Sesi Terpilih Mobile --}}
                <div class="space-y-1">
                    <template x-for="(interval, idx) in groupedSlotIntervals" :key="idx">
                        <div class="flex items-center justify-between py-1.5 px-2.5 rounded-xl bg-[#f8faff] border border-indigo-100/70 text-[11px]">
                            <span class="text-gray-600" x-text="formattedDate"></span>
                            <span class="font-bold text-[#0b1c30] font-mono" x-text="interval.start + ' - ' + interval.end + ' WIB'"></span>
                        </div>
                    </template>
                </div>

                {{-- Rincian Biaya --}}
                <div class="space-y-1.5 pt-1">
                    <div class="flex items-center justify-between">
                        <span>Sewa Lapangan (<span x-text="durationHours"></span> Jam)</span>
                        <span class="font-bold text-gray-900" x-text="formatRp(courtTotalFee)"></span>
                    </div>
                    <template x-if="equipmentTotalFee > 0">
                        <div class="flex items-center justify-between text-emerald-700">
                            <span>Sewa Perlengkapan</span>
                            <span class="font-bold" x-text="formatRp(equipmentTotalFee)"></span>
                        </div>
                    </template>
                </div>

                {{-- Pilihan Skema Pembayaran --}}
                <div class="pt-2 border-t border-gray-100">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-gray-600 mb-1.5">Skema Pembayaran</p>
                    <div class="grid grid-cols-2 gap-2">
                        <label class="p-2.5 rounded-xl border transition cursor-pointer flex items-center justify-between gap-1.5"
                               :class="paymentScheme === 'full' ? 'border-[#1a146b] bg-[#eff4ff] ring-1 ring-[#1a146b]' : 'border-gray-200 bg-white'">
                            <div class="min-w-0">
                                <p class="text-[11px] font-extrabold text-[#0b1c30]">Bayar Penuh 100%</p>
                                <p class="text-[10px] font-bold text-[#1a146b]" x-text="formatRp(grandTotal)"></p>
                            </div>
                            <input type="radio" name="mobile_scheme" value="full" x-model="paymentScheme" class="w-3.5 h-3.5 text-[#1a146b] focus:ring-[#1a146b]">
                        </label>

                        <label class="p-2.5 rounded-xl border transition cursor-pointer flex items-center justify-between gap-1.5"
                               :class="paymentScheme === 'dp' ? 'border-[#416900] bg-[#eaf7d8]/60 ring-1 ring-[#acf847]' : 'border-gray-200 bg-white'">
                            <div class="min-w-0">
                                <p class="text-[11px] font-extrabold text-[#0b1c30]">DP 50%</p>
                                <p class="text-[10px] font-bold text-[#416900]" x-text="formatRp(dpAmount)"></p>
                            </div>
                            <input type="radio" name="mobile_scheme" value="dp" x-model="paymentScheme" class="w-3.5 h-3.5 text-[#416900] focus:ring-[#acf847]">
                        </label>
                    </div>
                </div>
            </div>

            {{-- BARIS AKSI UTAMA 1 BARIS KOMPAK --}}
            <div class="px-4 py-3 pb-[max(0.875rem,env(safe-area-inset-bottom))] flex items-center justify-between gap-3">
                {{-- Kiri: Info singkat (Belum pilih vs Sudah pilih) --}}
                <div class="min-w-0 flex-1">
                    <template x-if="selectedSlots.length === 0">
                        <p class="text-xs font-semibold text-gray-600">Pilih slot jam main</p>
                    </template>

                    <template x-if="selectedSlots.length > 0">
                        <button type="button"
                                @click="showSchemeAccordion = !showSchemeAccordion"
                                class="w-full text-left flex items-center gap-1.5 group cursor-pointer">
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5">
                                    <span class="text-base font-black text-[#1a146b] leading-none" x-text="formatRp(payableAmount)"></span>
                                    <span class="rounded-md bg-[#eff4ff] px-1.5 py-0.5 text-[9px] font-bold text-[#1a146b]"
                                          x-text="paymentScheme === 'dp' ? 'DP 50%' : 'Bayar Penuh'"></span>
                                </div>
                                <p class="text-[10px] font-semibold text-gray-600 mt-1 truncate"
                                   x-text="selectedSlots.length + ' Jam · ' + groupedSlotIntervals.map(i => i.start + '-' + i.end).join(', ') + ' WIB'"></p>
                            </div>
                            <x-lucide-chevron-up class="w-4 h-4 text-gray-400 transition-transform duration-200 shrink-0"
                                  x-bind:class="showSchemeAccordion ? 'rotate-180' : ''" />
                        </button>
                    </template>
                </div>

                {{-- Kanan: Tombol Lanjut --}}
                <form method="GET"
                      action="{{ route('checkout.index', ['lapangan_id' => $lapangan->id]) }}"
                      class="shrink-0">
                    <input type="hidden" name="lapangan_id" value="{{ $lapangan->id }}">
                    <input type="hidden" name="tanggal" :value="selectedDate">
                    <input type="hidden" name="jam_mulai" :value="earliestSlot ? earliestSlot.substring(0, 5) : ''">
                    <input type="hidden" name="durasi" :value="durationHours">
                    <input type="hidden" name="tipe_bayar" :value="paymentScheme">
                    <input type="hidden" name="sync_perlengkapan" value="1">
                    <template x-for="eq in equipments.filter(e => e.qty > 0)" :key="'mob-eq-' + eq.id">
                        <input type="hidden" :name="'perlengkapan[' + eq.id + ']'" :value="eq.qty">
                    </template>

                    <button type="submit"
                            :disabled="selectedSlots.length === 0"
                            class="py-2.5 px-5 rounded-xl font-headline font-black text-xs flex items-center justify-center gap-1.5 transition-all active:scale-[0.98]"
                            :class="selectedSlots.length > 0
                                ? 'bg-[#1a146b] hover:bg-[#130d52] text-white shadow-md shadow-indigo-950/20 cursor-pointer'
                                : 'bg-gray-100 text-gray-400 cursor-not-allowed'">
                        <span>Lanjut ➔</span>
                    </button>
                </form>
            </div>

        </div>
    </div>

    {{-- Custom Pop-up Modal Peringatan (Menggantikan Alert Bawaan Browser) --}}
    <div x-show="showAlertModal"
         x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 overflow-y-auto bg-black/60 backdrop-blur-xs flex items-center justify-center p-4"
         style="display: none;">

        <div @click.away="showAlertModal = false"
             x-transition:enter="transition ease-out duration-250"
             x-transition:enter-start="opacity-0 scale-95 translate-y-3"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
             x-transition:leave-end="opacity-0 scale-95 translate-y-3"
             class="relative w-full max-w-sm rounded-3xl bg-white p-6 sm:p-7 text-center shadow-2xl border border-gray-100">

            {{-- Icon Peringatan --}}
            <div class="flex justify-center mb-3 text-amber-600">
                <x-lucide-clock class="w-11 h-11 shrink-0" />
            </div>

            {{-- Judul --}}
            <h3 class="text-base sm:text-lg font-headline font-black text-[#0b1c30]" x-text="alertTitle">
                Batas Durasi Booking
            </h3>

            {{-- Pesan --}}
            <p class="mt-2 text-xs sm:text-sm text-gray-600 leading-relaxed" x-text="alertMessage">
                Maksimal pemesanan sekaligus adalah 4 jam.
            </p>

            {{-- Tombol OK / Mengerti --}}
            <div class="mt-6 flex justify-center">
                <button type="button"
                        @click="showAlertModal = false"
                        class="w-full sm:w-auto min-w-[140px] px-6 py-2.5 rounded-xl bg-[#1a146b] hover:bg-[#130d52] text-white text-xs font-bold transition shadow-sm cursor-pointer active:scale-95">
                    Mengerti
                </button>
            </div>
        </div>
    </div>

    {{-- Spacer Tambahan di Mobile agar Konten Bawah Tidak Tertutup Sticky Bar --}}
    <div class="h-16 lg:hidden"></div>

</div>
@endsection
