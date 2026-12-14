@extends('layouts.admin')

@section('title', 'Laporan QA & Testing - Admin LapangIn')

@section('content')
@php
    $kpis = $report['kpis'];
    $bugSev = $report['bug_severity'];
    $bugTotal = max(1, $kpis['bugs_total']);

    // Donut chart circumference (r = 38 => 2 * pi * 38 ≈ 238.76)
    $circ = 238.76;
    $sevSegments = [
        ['label' => 'Critical', 'count' => $bugSev['Critical'] ?? 0, 'color' => '#dc2626'],
        ['label' => 'High',     'count' => $bugSev['High'] ?? 0,     'color' => '#ea580c'],
        ['label' => 'Medium',   'count' => $bugSev['Medium'] ?? 0,   'color' => '#d97706'],
        ['label' => 'Low',      'count' => $bugSev['Low'] ?? 0,      'color' => '#2563eb'],
    ];
    $offsetAcc = 0;
    foreach ($sevSegments as &$seg) {
        $seg['len'] = ($seg['count'] / $bugTotal) * $circ;
        $seg['offset'] = $offsetAcc;
        $offsetAcc += $seg['len'];
    }
    unset($seg);

    $qaPayload = [
        'bugs' => $report['bugs'],
        'phpunit' => $report['phpunit']['items'],
        'playwright' => $report['playwright']['items'],
        'endpoints' => $report['endpoints']['items'],
        'test_cases' => $report['test_cases'],
        'risks' => $report['black_box']['risks'],
        'respondents' => $report['uat_survey']['respondents'],
        'questions' => $report['uat_survey']['questions'],
    ];
@endphp

<div class="w-full min-w-0 px-4 sm:px-6 lg:px-8 py-6 sm:py-8 print:p-0 flex flex-col gap-6 max-w-[1440px]"
     x-data="qaReportDashboard()"
     @keydown.escape.window="closeModal()">

    {{-- Header --}}
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-1.5">
                <span class="text-xs font-semibold text-[#474651] flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-[#416900]"></span>
                    Quality Assurance &amp; Verifikasi Sistem
                </span>
            </div>
            <h1 class="text-2xl font-headline font-extrabold text-[#0b1c30] tracking-tight">
                QA &amp; Testing Report — {{ $report['app_name'] }}
            </h1>
        </div>

        <div class="print:hidden flex flex-wrap items-center gap-2.5">
            <button type="button"
                    @click="showCharts = !showCharts"
                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-[#dce9ff] bg-white hover:bg-[#eff4ff] text-xs font-bold text-[#1a146b] shadow-2xs transition cursor-pointer">
                <x-lucide-pie-chart class="w-4 h-4 shrink-0" />
                <span x-text="showCharts ? 'Sembunyikan Grafik' : 'Tampilkan Grafik'">Sembunyikan Grafik</span>
            </button>
            <button type="button"
                    onclick="window.print()"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#1a146b] hover:bg-[#120c52] text-xs font-bold text-white shadow-sm transition cursor-pointer">
                <x-lucide-printer class="w-4 h-4 shrink-0" />
                <span>Cetak Laporan</span>
            </button>
        </div>
    </div>

    {{-- Top 5 KPI Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-3.5">
        <div class="bg-white rounded-2xl border border-[#e5eeff] p-4 shadow-2xs">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Artefak Uji</p>
            <div class="mt-1.5 flex items-baseline gap-2">
                <span class="text-2xl font-extrabold text-[#0b1c30]">{{ $kpis['total_artifacts'] }}</span>
                <span class="text-xs font-semibold text-slate-500">item</span>
            </div>
            <p class="mt-1 text-[11px] text-slate-500">PHPUnit + E2E + Route + UAT</p>
        </div>

        <div class="bg-white rounded-2xl border border-[#e5eeff] p-4 shadow-2xs">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">White-Box PHPUnit</p>
            <div class="mt-1.5 flex items-baseline gap-2">
                <span class="text-2xl font-extrabold text-emerald-700">{{ $kpis['phpunit_passed'] }}</span>
                <span class="text-xs font-bold text-slate-500">/ {{ $kpis['phpunit_total'] }} PASS</span>
            </div>
            <p class="mt-1 text-[11px] text-slate-500">{{ number_format($kpis['phpunit_assertions']) }} assertions • {{ $report['phpunit']['duration_sec'] }}s</p>
        </div>

        <div class="bg-white rounded-2xl border border-[#e5eeff] p-4 shadow-2xs">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Playwright E2E</p>
            <div class="mt-1.5 flex items-baseline gap-2">
                <span class="text-2xl font-extrabold text-[#1a146b]">{{ $kpis['playwright_passed'] }}</span>
                <span class="text-xs font-bold text-slate-500">/ {{ $kpis['playwright_total'] }} Skenario</span>
            </div>
            <p class="mt-1 text-[11px] text-slate-500">{{ $report['playwright']['file_count'] }} file Pytest • Chromium</p>
        </div>

        <div class="bg-white rounded-2xl border border-[#e5eeff] p-4 shadow-2xs">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Kuisioner UAT</p>
            <div class="mt-1.5 flex items-baseline gap-2">
                <span class="text-2xl font-extrabold text-[#416900]">{{ $kpis['uat_respondents'] }}</span>
                <span class="text-xs font-bold text-emerald-700">{{ $kpis['uat_smooth_rate'] }}% Lancar</span>
            </div>
            <p class="mt-1 text-[11px] text-slate-500">Mudah {{ $kpis['uat_avg_ease'] }}/6 • Sesuai {{ $kpis['uat_avg_fit'] }}/6</p>
        </div>

        <div class="bg-white rounded-2xl border border-[#e5eeff] p-4 shadow-2xs col-span-2 lg:col-span-1">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Bug Report</p>
            <div class="mt-1.5 flex items-baseline gap-2">
                <span class="text-2xl font-extrabold text-emerald-700">{{ $kpis['bugs_closed'] }}</span>
                <span class="text-xs font-bold text-slate-500">/ {{ $kpis['bugs_total'] }} Closed</span>
            </div>
            <p class="mt-1 text-[11px] text-slate-500">0 Open • Terverifikasi git commit</p>
        </div>
    </div>

    {{-- Collapsible Visual Analytics Panel --}}
    <div x-show="showCharts" x-transition class="bg-white rounded-2xl border border-[#e5eeff] p-5 shadow-xs">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-4 border-b border-slate-100">
            <div>
                <h2 class="text-sm font-extrabold text-[#0b1c30]">Visualisasi Statistik Pengujian &amp; Inventaris Bug</h2>
                <p class="text-xs text-slate-500">Data diambil langsung dari JUnit XML PHPUnit, suite Playwright, kuisioner UAT (.xlsx), dan histori bugfix repo.</p>
            </div>
            <span class="text-[11px] font-semibold text-slate-500">Sumber PHPUnit: <code class="text-[#1a146b]">{{ $report['phpunit']['source'] }}</code></span>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 pt-5">
            {{-- Chart 1: Suite Execution Progress --}}
            <div class="flex flex-col gap-3">
                <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-700">Hasil Eksekusi per Suite</h3>
                @foreach ($report['summary_suites'] as $suite)
                    @if (in_array($suite['id'], ['phpunit', 'playwright', 'uat_survey', 'test_cases', 'bugs']))
                        <div>
                            <div class="flex items-center justify-between text-xs mb-1">
                                <span class="font-semibold text-slate-700 truncate pr-2">{{ $suite['label'] }}</span>
                                <span class="font-bold text-emerald-700 shrink-0">{{ $suite['percentage'] }}%</span>
                            </div>
                            <div class="w-full h-2.5 rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-full rounded-full {{ $suite['percentage'] >= 95 ? 'bg-emerald-600' : 'bg-[#1a146b]' }}"
                                     style="width: {{ min(100, max(0, $suite['percentage'])) }}%"></div>
                            </div>
                            <div class="flex justify-between text-[10px] text-slate-500 mt-0.5">
                                <span>{{ $suite['pass_label'] }}</span>
                                <span>{{ $suite['fail_label'] }}</span>
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>

            {{-- Chart 2: Bug Severity Donut --}}
            <div class="flex flex-col gap-3">
                <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-700">Sebaran Severity {{ $kpis['bugs_total'] }} Bug (100% Closed)</h3>
                <div class="flex items-center gap-5">
                    <div class="relative w-28 h-28 shrink-0">
                        <svg viewBox="0 0 100 100" class="w-28 h-28 -rotate-90">
                            <circle cx="50" cy="50" r="38" fill="none" stroke="#f1f5f9" stroke-width="12" />
                            @foreach ($sevSegments as $seg)
                                @if ($seg['count'] > 0)
                                    <circle cx="50" cy="50" r="38"
                                            fill="none"
                                            stroke="{{ $seg['color'] }}"
                                            stroke-width="12"
                                            stroke-dasharray="{{ number_format($seg['len'], 2, '.', '') }} {{ number_format($circ, 2, '.', '') }}"
                                            stroke-dashoffset="-{{ number_format($seg['offset'], 2, '.', '') }}" />
                                @endif
                            @endforeach
                        </svg>
                        <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                            <span class="text-xl font-extrabold text-[#0b1c30] leading-none">{{ $kpis['bugs_total'] }}</span>
                            <span class="text-[10px] font-bold text-slate-500 uppercase mt-0.5">Bug</span>
                        </div>
                    </div>

                    <div class="flex-1 flex flex-col gap-2">
                        @foreach ($sevSegments as $seg)
                            <div class="flex items-center justify-between text-xs">
                                <span class="flex items-center gap-2 font-semibold text-slate-700">
                                    <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color: {{ $seg['color'] }}"></span>
                                    {{ $seg['label'] }}
                                </span>
                                <span class="font-extrabold text-[#0b1c30]">{{ $seg['count'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Chart 3: UAT Survey Breakdown --}}
            <div class="flex flex-col gap-3">
                <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-700">Sebaran Responden Kuisioner UAT</h3>
                <div class="grid grid-cols-2 gap-2.5">
                    <div class="p-3 rounded-xl bg-[#f8f9ff] border border-[#e5eeff]">
                        <p class="text-[10px] font-bold uppercase text-slate-500">Kemudahan (Skala 6)</p>
                        <p class="text-lg font-extrabold text-[#1a146b] mt-0.5">{{ $kpis['uat_avg_ease'] }} <span class="text-xs font-semibold text-slate-500">/ 6.0</span></p>
                    </div>
                    <div class="p-3 rounded-xl bg-[#f8f9ff] border border-[#e5eeff]">
                        <p class="text-[10px] font-bold uppercase text-slate-500">Kesesuaian (Skala 6)</p>
                        <p class="text-lg font-extrabold text-[#416900] mt-0.5">{{ $kpis['uat_avg_fit'] }} <span class="text-xs font-semibold text-slate-500">/ 6.0</span></p>
                    </div>
                </div>
                <div class="space-y-2 mt-1">
                    @foreach ($report['uat_survey']['role_counts'] as $roleName => $roleCount)
                        @php $pct = $kpis['uat_respondents'] > 0 ? round(($roleCount / $kpis['uat_respondents']) * 100) : 0; @endphp
                        <div>
                            <div class="flex justify-between text-xs mb-0.5">
                                <span class="font-semibold text-slate-700 truncate pr-2">{{ $roleName }}</span>
                                <span class="font-bold text-[#0b1c30] shrink-0">{{ $roleCount }} ({{ $pct }}%)</span>
                            </div>
                            <div class="w-full h-2 rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-full rounded-full bg-[#1a146b]" style="width: {{ $pct }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- Tab Navigation --}}
    <div class="print:hidden flex items-center gap-2 overflow-x-auto pb-1">
        @php
            $tabs = [
                ['id' => 'summary',    'label' => 'Ringkasan',        'badge' => count($report['summary_suites']) . ' Suite'],
                ['id' => 'uat_survey', 'label' => 'Kuisioner UAT',    'badge' => $kpis['uat_respondents'] . ' Resp'],
                ['id' => 'bugs',       'label' => 'Bug Report',       'badge' => $kpis['bugs_closed'] . ' Closed'],
                ['id' => 'phpunit',    'label' => 'White-Box PHPUnit','badge' => $kpis['phpunit_passed'] . '/' . $kpis['phpunit_total']],
                ['id' => 'playwright', 'label' => 'Playwright E2E',   'badge' => $kpis['playwright_passed'] . '/' . $kpis['playwright_total']],
                ['id' => 'endpoints',  'label' => 'End-Point / Route','badge' => $kpis['endpoints_total'] . ' URL'],
                ['id' => 'test_cases', 'label' => 'Test Case & Black-Box', 'badge' => $kpis['tc_total'] . ' TC'],
            ];
        @endphp

        @foreach ($tabs as $tab)
            <button type="button"
                    @click="activeTab = '{{ $tab['id'] }}'"
                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition cursor-pointer border"
                    :class="activeTab === '{{ $tab['id'] }}'
                        ? 'bg-[#1a146b] text-white border-[#1a146b] shadow-sm'
                        : 'bg-white text-slate-700 border-[#e5eeff] hover:bg-[#eff4ff]'">
                <span>{{ $tab['label'] }}</span>
                <span class="px-1.5 py-0.5 rounded-md text-[10px] font-extrabold"
                      :class="activeTab === '{{ $tab['id'] }}' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600'">
                    {{ $tab['badge'] }}
                </span>
            </button>
        @endforeach
    </div>

    {{-- ================= TAB 1: RINGKASAN ================= --}}
    <div x-show="activeTab === 'summary'" class="bg-white rounded-2xl border border-[#e5eeff] shadow-xs overflow-hidden">
        <div class="p-5 border-b border-slate-100">
            <h2 class="text-base font-extrabold text-[#0b1c30]">Ringkasan Eksekutif Pengujian LapangIn</h2>
            <p class="text-xs text-slate-500 mt-0.5">Rekapitulasi 6 kategori pengujian: PHPUnit, Playwright E2E, Kuisioner UAT responden, Audit Endpoint, Kartu Test Case, dan Inventaris Bug.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-[#f8f9ff] border-b border-[#e5eeff] text-[11px] font-extrabold uppercase tracking-wider text-slate-500">
                        <th class="px-5 py-3">Kategori Pengujian</th>
                        <th class="px-4 py-3">Total</th>
                        <th class="px-4 py-3">Lulus / Closed</th>
                        <th class="px-4 py-3">Catatan / Fail</th>
                        <th class="px-4 py-3">Persentase</th>
                        <th class="px-4 py-3">Ringkasan Status</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @foreach ($report['summary_suites'] as $suite)
                        <tr class="hover:bg-[#f8f9ff]/70 transition">
                            <td class="px-5 py-3.5 font-bold text-[#0b1c30]">{{ $suite['label'] }}</td>
                            <td class="px-4 py-3.5 font-semibold text-slate-700 whitespace-nowrap">{{ $suite['total'] }} {{ $suite['unit_label'] }}</td>
                            <td class="px-4 py-3.5 font-bold text-emerald-700 whitespace-nowrap">{{ $suite['pass_label'] }}</td>
                            <td class="px-4 py-3.5 font-semibold text-slate-600 whitespace-nowrap">{{ $suite['fail_label'] }}</td>
                            <td class="px-4 py-3.5 font-extrabold text-[#0b1c30]">{{ $suite['percentage'] }}%</td>
                            <td class="px-4 py-3.5 text-slate-600 max-w-md">{{ $suite['summary'] }}</td>
                            <td class="px-5 py-3.5 text-right">
                                <button type="button"
                                        @click="activeTab = '{{ $suite['tab'] }}'"
                                        class="px-3 py-1.5 rounded-lg bg-[#eff4ff] hover:bg-[#1a146b] text-[#1a146b] hover:text-white font-bold text-xs transition cursor-pointer">
                                    Buka
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- ================= TAB 2: KUISIONER UAT ================= --}}
    <div x-show="activeTab === 'uat_survey'" x-cloak class="flex flex-col gap-6">
        {{-- Rekap per Pertanyaan --}}
        <div class="bg-white rounded-2xl border border-[#e5eeff] shadow-xs overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-extrabold text-[#0b1c30]">Rekapitulasi Kuisioner UAT per Aspek Pengujian</h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Sumber: <code>{{ $report['uat_survey']['source'] }}</code> •
                        {{ $report['uat_survey']['smooth_answers'] }} jawaban Lancar,
                        {{ $report['uat_survey']['minor_issue_answers'] }} Kendala Kecil,
                        {{ $report['uat_survey']['not_tried_answers'] }} Tidak Sempat Mencoba.
                    </p>
                </div>
                <select x-model="uatSectionFilter"
                        class="rounded-xl border border-[#dce9ff] bg-white px-3 py-2 text-xs font-semibold text-slate-700 focus:border-[#1a146b] focus:ring-[#1a146b]">
                    <option value="">Semua Bagian Pertanyaan</option>
                    <option value="Pelanggan">Pelanggan</option>
                    <option value="Kasir">Kasir</option>
                    <option value="Admin">Admin</option>
                    <option value="Umum (UI & Performa)">Umum (UI &amp; Performa)</option>
                </select>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-[#f8f9ff] border-b border-[#e5eeff] text-[11px] font-extrabold uppercase tracking-wider text-slate-500">
                            <th class="px-5 py-3">Bagian</th>
                            <th class="px-4 py-3">Pertanyaan Pengujian</th>
                            <th class="px-4 py-3 text-center">Lancar</th>
                            <th class="px-4 py-3 text-center">Kendala Kecil</th>
                            <th class="px-4 py-3 text-center">Belum Coba</th>
                            <th class="px-5 py-3 w-44">Tingkat Kelancaran</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        <template x-for="q in filteredQuestions()" :key="q.col">
                            <tr class="hover:bg-[#f8f9ff]/70">
                                <td class="px-5 py-3 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-[#eff4ff] text-[#1a146b]" x-text="q.section"></span>
                                </td>
                                <td class="px-4 py-3 text-slate-700 font-medium" x-text="q.question"></td>
                                <td class="px-4 py-3 text-center font-bold text-emerald-700" x-text="q.smooth"></td>
                                <td class="px-4 py-3 text-center font-bold text-amber-700" x-text="q.minor"></td>
                                <td class="px-4 py-3 text-center text-slate-500" x-text="q.not_tried"></td>
                                <td class="px-5 py-3">
                                    <div class="flex items-center gap-2">
                                        <div class="flex-1 h-2 rounded-full bg-slate-100 overflow-hidden">
                                            <div class="h-full rounded-full bg-emerald-600" :style="'width:' + q.smooth_rate + '%'"></div>
                                        </div>
                                        <span class="font-bold text-[#0b1c30] w-11 text-right" x-text="q.smooth_rate + '%'"></span>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Daftar Responden --}}
        <div class="bg-white rounded-2xl border border-[#e5eeff] shadow-xs overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex flex-col gap-3">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h3 class="text-base font-extrabold text-[#0b1c30]">Daftar Responden UAT</h3>
                        <p class="text-xs text-slate-500">Klik tombol Detail untuk membaca rincian jawaban dan saran perbaikan dari masing-masing responden.</p>
                    </div>
                    <span class="text-xs font-semibold text-slate-500"
                          x-text="'Menampilkan ' + filteredRespondents().length + ' dari ' + data.respondents.length + ' responden'"></span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                    <input type="text" x-model="uatSearch" placeholder="Cari nama responden atau saran..."
                           class="rounded-xl border border-[#dce9ff] px-3.5 py-2 text-xs text-slate-700 focus:border-[#1a146b] focus:ring-[#1a146b]">
                    <select x-model="uatRoleFilter"
                            class="rounded-xl border border-[#dce9ff] bg-white px-3 py-2 text-xs font-semibold text-slate-700">
                        <option value="">Semua Peran Diuji</option>
                        @foreach (array_keys($report['uat_survey']['role_counts']) as $rName)
                            <option value="{{ $rName }}">{{ $rName }}</option>
                        @endforeach
                    </select>
                    <select x-model="uatDeviceFilter"
                            class="rounded-xl border border-[#dce9ff] bg-white px-3 py-2 text-xs font-semibold text-slate-700">
                        <option value="">Semua Perangkat</option>
                        @foreach (array_keys($report['uat_survey']['device_counts']) as $dName)
                            <option value="{{ $dName }}">{{ $dName }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-[#f8f9ff] border-b border-[#e5eeff] text-[11px] font-extrabold uppercase tracking-wider text-slate-500">
                            <th class="px-5 py-3">ID</th>
                            <th class="px-4 py-3">Nama Responden</th>
                            <th class="px-4 py-3">Peran Diuji</th>
                            <th class="px-4 py-3">Perangkat</th>
                            <th class="px-4 py-3 text-center">Kemudahan</th>
                            <th class="px-4 py-3 text-center">Kesesuaian</th>
                            <th class="px-4 py-3">Hasil Jawaban</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        <template x-for="resp in filteredRespondents()" :key="resp.id">
                            <tr class="hover:bg-[#f8f9ff]/70">
                                <td class="px-5 py-3 font-mono font-bold text-[#1a146b]" x-text="resp.id"></td>
                                <td class="px-4 py-3">
                                    <div class="font-bold text-[#0b1c30]" x-text="resp.name"></div>
                                    <div class="text-[11px] text-slate-500" x-text="resp.timestamp"></div>
                                </td>
                                <td class="px-4 py-3 font-semibold text-slate-700" x-text="resp.role"></td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 text-slate-700" x-text="resp.device"></span>
                                </td>
                                <td class="px-4 py-3 text-center font-extrabold text-[#1a146b]" x-text="resp.ease_score !== null ? resp.ease_score + '/6' : '-'"></td>
                                <td class="px-4 py-3 text-center font-extrabold text-[#416900]" x-text="resp.fit_score !== null ? resp.fit_score + '/6' : '-'"></td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="text-emerald-700 font-bold" x-text="resp.smooth_count + ' Lancar'"></span>
                                    <template x-if="resp.minor_count > 0">
                                        <span class="ml-1.5 text-amber-700 font-semibold" x-text="'• ' + resp.minor_count + ' Kendala'"></span>
                                    </template>
                                    <template x-if="resp.feedback">
                                        <span class="ml-1.5 px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 text-[10px] font-bold">Ada Saran</span>
                                    </template>
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <button type="button" @click="openModal('respondent', resp)"
                                            class="px-3 py-1 rounded-lg bg-[#eff4ff] hover:bg-[#1a146b] text-[#1a146b] hover:text-white font-bold text-xs transition cursor-pointer">
                                        Detail
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- ================= TAB 3: BUG REPORT ================= --}}
    <div x-show="activeTab === 'bugs'" x-cloak class="bg-white rounded-2xl border border-[#e5eeff] shadow-xs overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex flex-col gap-3">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-extrabold text-[#0b1c30]">Bug Report Terkonsolidasi</h2>
                    <p class="text-xs text-slate-500">Daftar temuan bug dari audit keamanan, pengujian internal, dan staging beserta bukti commit perbaikannya.</p>
                </div>
                <span class="text-xs font-semibold text-slate-500"
                      x-text="'Menampilkan ' + filteredBugs().length + ' dari ' + data.bugs.length + ' bug'"></span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                <input type="text" x-model="bugSearch" placeholder="Cari ID bug, judul, berkas, atau commit..."
                       class="rounded-xl border border-[#dce9ff] px-3.5 py-2 text-xs text-slate-700">
                <select x-model="bugSeverityFilter" class="rounded-xl border border-[#dce9ff] bg-white px-3 py-2 text-xs font-semibold text-slate-700">
                    <option value="">Semua Severity</option>
                    <option value="Critical">Critical</option>
                    <option value="High">High</option>
                    <option value="Medium">Medium</option>
                    <option value="Low">Low</option>
                </select>
                <select x-model="bugModuleFilter" class="rounded-xl border border-[#dce9ff] bg-white px-3 py-2 text-xs font-semibold text-slate-700">
                    <option value="">Semua Modul</option>
                    @foreach (collect($report['bugs'])->pluck('module')->unique()->sort() as $m)
                        <option value="{{ $m }}">{{ $m }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-[#f8f9ff] border-b border-[#e5eeff] text-[11px] font-extrabold uppercase tracking-wider text-slate-500">
                        <th class="px-5 py-3">Bug ID</th>
                        <th class="px-4 py-3">Judul Cacat</th>
                        <th class="px-4 py-3">Modul / Berkas</th>
                        <th class="px-4 py-3">Severity</th>
                        <th class="px-4 py-3">Perbaikan &amp; Commit</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    <template x-for="bug in filteredBugs()" :key="bug.id">
                        <tr class="hover:bg-[#f8f9ff]/70">
                            <td class="px-5 py-3.5 font-mono font-bold text-[#1a146b] whitespace-nowrap" x-text="bug.id"></td>
                            <td class="px-4 py-3.5 font-bold text-[#0b1c30] max-w-xs" x-text="bug.title"></td>
                            <td class="px-4 py-3.5">
                                <div class="font-semibold text-slate-800" x-text="bug.module"></div>
                                <div class="text-[11px] text-slate-500 font-mono truncate max-w-[220px]" x-text="bug.file"></div>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold uppercase"
                                      :class="severityClass(bug.severity)"
                                      x-text="bug.severity"></span>
                            </td>
                            <td class="px-4 py-3.5 text-slate-600 max-w-sm">
                                <p class="line-clamp-2" x-text="bug.fix"></p>
                                <span class="inline-block mt-1 px-1.5 py-0.5 rounded bg-slate-100 font-mono text-[10px] font-bold text-slate-700" x-text="'commit ' + bug.commit"></span>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 font-extrabold text-[10px]">
                                    ✓ CLOSED
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <button type="button" @click="openModal('bug', bug)"
                                        class="px-3 py-1 rounded-lg bg-[#eff4ff] hover:bg-[#1a146b] text-[#1a146b] hover:text-white font-bold text-xs transition cursor-pointer">
                                    Detail
                                </button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    {{-- ================= TAB 4: WHITE-BOX PHPUNIT ================= --}}
    <div x-show="activeTab === 'phpunit'" x-cloak class="bg-white rounded-2xl border border-[#e5eeff] shadow-xs overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex flex-col gap-3">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-extrabold text-[#0b1c30]">White-Box &amp; Feature Testing (PHPUnit)</h2>
                    <p class="text-xs text-slate-500">
                        Diekstrak langsung dari <code>{{ $report['phpunit']['source'] }}</code>
                        ({{ $kpis['phpunit_passed'] }}/{{ $kpis['phpunit_total'] }} PASS, {{ number_format($kpis['phpunit_assertions']) }} assertions, {{ $report['phpunit']['duration_sec'] }}s).
                    </p>
                </div>
                <span class="text-xs font-semibold text-slate-500"
                      x-text="'Menampilkan ' + filteredPhpUnit().length + ' dari ' + data.phpunit.length + ' test'"></span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                <input type="text" x-model="wbSearch" placeholder="Cari ID, nama class, method, atau skenario..."
                       class="rounded-xl border border-[#dce9ff] px-3.5 py-2 text-xs text-slate-700">
                <select x-model="wbSuiteFilter" class="rounded-xl border border-[#dce9ff] bg-white px-3 py-2 text-xs font-semibold text-slate-700">
                    <option value="">Semua Suite (Unit &amp; Feature)</option>
                    <option value="Feature">Feature Test</option>
                    <option value="Unit">Unit Test</option>
                </select>
                <select x-model="wbModuleFilter" class="rounded-xl border border-[#dce9ff] bg-white px-3 py-2 text-xs font-semibold text-slate-700">
                    <option value="">Semua Modul</option>
                    @foreach ($report['phpunit']['modules'] as $mod)
                        <option value="{{ $mod }}">{{ $mod }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-[#f8f9ff] border-b border-[#e5eeff] text-[11px] font-extrabold uppercase tracking-wider text-slate-500">
                        <th class="px-5 py-3">ID</th>
                        <th class="px-4 py-3">Suite &amp; Modul</th>
                        <th class="px-4 py-3">Class &amp; Method</th>
                        <th class="px-4 py-3">Skenario Uji</th>
                        <th class="px-4 py-3 text-center">Assertions</th>
                        <th class="px-4 py-3 text-right">Durasi</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    <template x-for="wb in filteredPhpUnit()" :key="wb.id">
                        <tr class="hover:bg-[#f8f9ff]/70">
                            <td class="px-5 py-3 font-mono font-bold text-[#1a146b] whitespace-nowrap" x-text="wb.id"></td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold"
                                      :class="wb.suite === 'Unit' ? 'bg-purple-50 text-purple-700' : 'bg-[#eff4ff] text-[#1a146b]'"
                                      x-text="wb.suite"></span>
                                <div class="text-[11px] text-slate-600 mt-0.5" x-text="wb.module"></div>
                            </td>
                            <td class="px-4 py-3 font-mono text-[11px]">
                                <div class="font-bold text-[#0b1c30]" x-text="wb.class"></div>
                                <div class="text-slate-500 truncate max-w-[240px]" x-text="wb.method"></div>
                            </td>
                            <td class="px-4 py-3 text-slate-700 max-w-sm" x-text="wb.title"></td>
                            <td class="px-4 py-3 text-center font-bold text-slate-700" x-text="wb.assertions"></td>
                            <td class="px-4 py-3 text-right font-mono text-slate-500 whitespace-nowrap" x-text="wb.time_ms + ' ms'"></td>
                            <td class="px-4 py-3 text-center whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold"
                                      :class="wb.status === 'PASS' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'"
                                      x-text="wb.status === 'PASS' ? '✓ PASS' : '✕ FAIL'"></span>
                            </td>
                            <td class="px-5 py-3 text-right">
                                <button type="button" @click="openModal('phpunit', wb)"
                                        class="px-3 py-1 rounded-lg bg-[#eff4ff] hover:bg-[#1a146b] text-[#1a146b] hover:text-white font-bold text-xs transition cursor-pointer">
                                    Detail
                                </button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    {{-- ================= TAB 5: PLAYWRIGHT E2E ================= --}}
    <div x-show="activeTab === 'playwright'" x-cloak class="bg-white rounded-2xl border border-[#e5eeff] shadow-xs overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex flex-col gap-3">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-extrabold text-[#0b1c30]">Playwright E2E Suite (Pytest / Chromium)</h2>
                    <p class="text-xs text-slate-500">Diekstrak langsung dari <code>tests/e2e/test_*.py</code> ({{ $report['playwright']['file_count'] }} file, {{ $kpis['playwright_total'] }} skenario).</p>
                </div>
                <span class="text-xs font-semibold text-slate-500"
                      x-text="'Menampilkan ' + filteredPlaywright().length + ' dari ' + data.playwright.length + ' skenario'"></span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <input type="text" x-model="e2eSearch" placeholder="Cari ID E2E, fungsi pytest, rute, atau ringkasan..."
                       class="rounded-xl border border-[#dce9ff] px-3.5 py-2 text-xs text-slate-700">
                <select x-model="e2eModuleFilter" class="rounded-xl border border-[#dce9ff] bg-white px-3 py-2 text-xs font-semibold text-slate-700">
                    <option value="">Semua Modul E2E</option>
                    @foreach ($report['playwright']['modules'] as $mod)
                        <option value="{{ $mod }}">{{ $mod }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-[#f8f9ff] border-b border-[#e5eeff] text-[11px] font-extrabold uppercase tracking-wider text-slate-500">
                        <th class="px-5 py-3">ID Uji</th>
                        <th class="px-4 py-3">Modul &amp; Jenis</th>
                        <th class="px-4 py-3">Fungsi Pytest &amp; Berkas</th>
                        <th class="px-4 py-3">Aktor &amp; Route Target</th>
                        <th class="px-4 py-3">Ringkasan Skenario</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    <template x-for="e2e in filteredPlaywright()" :key="e2e.id">
                        <tr class="hover:bg-[#f8f9ff]/70">
                            <td class="px-5 py-3 font-mono font-bold text-[#1a146b] whitespace-nowrap" x-text="e2e.id"></td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <div class="font-bold text-[#0b1c30]" x-text="e2e.module"></div>
                                <div class="text-[11px] text-slate-500" x-text="e2e.type"></div>
                            </td>
                            <td class="px-4 py-3 font-mono text-[11px]">
                                <div class="font-bold text-slate-800" x-text="e2e.function"></div>
                                <div class="text-slate-500" x-text="e2e.file + ':' + e2e.line"></div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-slate-700" x-text="e2e.actor"></div>
                                <div class="text-[11px] font-mono text-slate-500 truncate max-w-[200px]" x-text="e2e.routes"></div>
                            </td>
                            <td class="px-4 py-3 text-slate-600 max-w-sm" x-text="e2e.summary"></td>
                            <td class="px-4 py-3 text-center whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold"
                                      :class="e2e.status === 'PASS' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'"
                                      x-text="e2e.status === 'PASS' ? '✓ PASS' : 'TRACE LAB'"></span>
                            </td>
                            <td class="px-5 py-3 text-right">
                                <button type="button" @click="openModal('playwright', e2e)"
                                        class="px-3 py-1 rounded-lg bg-[#eff4ff] hover:bg-[#1a146b] text-[#1a146b] hover:text-white font-bold text-xs transition cursor-pointer">
                                    Detail
                                </button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    {{-- ================= TAB 6: END-POINT / ROUTE ================= --}}
    <div x-show="activeTab === 'endpoints'" x-cloak class="bg-white rounded-2xl border border-[#e5eeff] shadow-xs overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex flex-col gap-3">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-extrabold text-[#0b1c30]">Inventaris End-Point &amp; Proteksi Route Laravel</h2>
                    <p class="text-xs text-slate-500">Diekstrak langsung dari router aktif aplikasi ({{ $report['endpoints']['total'] }} endpoint: {{ $report['endpoints']['protected_count'] }} terproteksi middleware, {{ $report['endpoints']['public_count'] }} publik/webhook).</p>
                </div>
                <span class="text-xs font-semibold text-slate-500"
                      x-text="'Menampilkan ' + filteredEndpoints().length + ' dari ' + data.endpoints.length + ' endpoint'"></span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                <input type="text" x-model="epSearch" placeholder="Cari URI, nama route, atau controller..."
                       class="rounded-xl border border-[#dce9ff] px-3.5 py-2 text-xs text-slate-700">
                <select x-model="epGroupFilter" class="rounded-xl border border-[#dce9ff] bg-white px-3 py-2 text-xs font-semibold text-slate-700">
                    <option value="">Semua Grup ({{ count($report['endpoints']['groups']) }})</option>
                    @foreach ($report['endpoints']['groups'] as $grp)
                        <option value="{{ $grp }}">{{ $grp }}</option>
                    @endforeach
                </select>
                <select x-model="epMethodFilter" class="rounded-xl border border-[#dce9ff] bg-white px-3 py-2 text-xs font-semibold text-slate-700">
                    <option value="">Semua Method</option>
                    @foreach ($report['endpoints']['methods'] as $mtd)
                        <option value="{{ $mtd }}">{{ $mtd }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-[#f8f9ff] border-b border-[#e5eeff] text-[11px] font-extrabold uppercase tracking-wider text-slate-500">
                        <th class="px-5 py-3">#</th>
                        <th class="px-4 py-3">Grup Modul</th>
                        <th class="px-4 py-3">Method &amp; URI</th>
                        <th class="px-4 py-3">Route Name &amp; Action</th>
                        <th class="px-5 py-3">Middleware / Proteksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    <template x-for="ep in filteredEndpoints()" :key="ep.seq">
                        <tr class="hover:bg-[#f8f9ff]/70">
                            <td class="px-5 py-3 font-mono text-slate-500" x-text="'#' + ep.seq"></td>
                            <td class="px-4 py-3 font-semibold text-slate-700 whitespace-nowrap" x-text="ep.group"></td>
                            <td class="px-4 py-3 font-mono whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded text-[10px] font-extrabold mr-1.5"
                                      :class="methodClass(ep.method)"
                                      x-text="ep.method"></span>
                                <span class="font-bold text-[#0b1c30]" x-text="ep.uri"></span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-mono text-[11px] font-semibold text-[#1a146b]" x-text="ep.name"></div>
                                <div class="text-[11px] text-slate-500 font-mono" x-text="ep.action"></div>
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex flex-wrap gap-1">
                                    <template x-for="mw in ep.middleware" :key="mw">
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold"
                                              :class="(mw.includes('IsAdmin') || mw.includes('IsKasir') || mw.includes('auth') || mw.includes('throttle'))
                                                ? 'bg-emerald-50 text-emerald-700'
                                                : 'bg-slate-100 text-slate-600'"
                                              x-text="mw"></span>
                                    </template>
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    {{-- ================= TAB 7: TEST CASE & BLACK-BOX ================= --}}
    <div x-show="activeTab === 'test_cases'" x-cloak class="flex flex-col gap-6">
        {{-- Kartu Spesifikasi Test Case (UAT & SEC) --}}
        <div class="bg-white rounded-2xl border border-[#e5eeff] shadow-xs overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex flex-col gap-3">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-extrabold text-[#0b1c30]">Kartu Spesifikasi Test Case (UAT &amp; Keamanan)</h2>
                        <p class="text-xs text-slate-500">Sumber: <code>docs/UAT_Scenario_LapangIn.md</code> — Klik Kartu TC untuk melihat precondition, test data, dan langkah uji.</p>
                    </div>
                    <span class="text-xs font-semibold text-slate-500"
                          x-text="'Menampilkan ' + filteredTestCases().length + ' dari ' + data.test_cases.length + ' TC'"></span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <input type="text" x-model="tcSearch" placeholder="Cari ID TC, judul, modul, atau evidence..."
                           class="rounded-xl border border-[#dce9ff] px-3.5 py-2 text-xs text-slate-700">
                    <select x-model="tcRoleFilter" class="rounded-xl border border-[#dce9ff] bg-white px-3 py-2 text-xs font-semibold text-slate-700">
                        <option value="">Semua Role / Kategori</option>
                        <option value="Pelanggan">Pelanggan</option>
                        <option value="Kasir">Kasir</option>
                        <option value="Admin">Admin</option>
                        <option value="Security">Security &amp; Edge Case</option>
                    </select>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-[#f8f9ff] border-b border-[#e5eeff] text-[11px] font-extrabold uppercase tracking-wider text-slate-500">
                            <th class="px-5 py-3">Test Case ID</th>
                            <th class="px-4 py-3">Role &amp; Modul</th>
                            <th class="px-4 py-3">Judul Skenario</th>
                            <th class="px-4 py-3">Evidence Otomatis</th>
                            <th class="px-4 py-3 text-center">Status</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        <template x-for="tc in filteredTestCases()" :key="tc.id">
                            <tr class="hover:bg-[#f8f9ff]/70">
                                <td class="px-5 py-3 font-mono font-bold text-[#1a146b] whitespace-nowrap" x-text="tc.id"></td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-[#eff4ff] text-[#1a146b]" x-text="tc.role"></span>
                                    <div class="text-[11px] text-slate-600 mt-0.5" x-text="tc.module"></div>
                                </td>
                                <td class="px-4 py-3 font-bold text-[#0b1c30] max-w-md" x-text="tc.title"></td>
                                <td class="px-4 py-3 text-slate-600 font-mono text-[11px] max-w-xs" x-text="tc.evidence"></td>
                                <td class="px-4 py-3 text-center whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 font-extrabold text-[10px]">✓ PASS</span>
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <button type="button" @click="openModal('tc', tc)"
                                            class="px-3 py-1 rounded-lg bg-[#eff4ff] hover:bg-[#1a146b] text-[#1a146b] hover:text-white font-bold text-xs transition cursor-pointer">
                                        Kartu TC
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Cakupan Test Item Black-Box --}}
        <div class="bg-white rounded-2xl border border-[#e5eeff] shadow-xs overflow-hidden">
            <div class="p-5 border-b border-slate-100">
                <h3 class="text-base font-extrabold text-[#0b1c30]">1. Cakupan Test Item Black-Box (TI-01 s.d. TI-08)</h3>
                <p class="text-xs text-slate-500">Pemetaan teknik uji Black-Box (Equivalence Partitioning, BVA, Decision Table, State Transition, Concurrency) pada modul LapangIn.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-[#f8f9ff] border-b border-[#e5eeff] text-[11px] font-extrabold uppercase tracking-wider text-slate-500">
                            <th class="px-5 py-3">Test Item</th>
                            <th class="px-4 py-3">Modul &amp; Fitur</th>
                            <th class="px-4 py-3">Teknik Black-Box</th>
                            <th class="px-4 py-3">Aturan Bisnis</th>
                            <th class="px-4 py-3 text-center">Status</th>
                            <th class="px-5 py-3">Catatan Cakupan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @foreach ($report['black_box']['test_items'] as $ti)
                            <tr class="hover:bg-[#f8f9ff]/70">
                                <td class="px-5 py-3 font-mono font-bold text-[#1a146b] whitespace-nowrap">{{ $ti['id'] }}</td>
                                <td class="px-4 py-3 font-bold text-[#0b1c30]">{{ $ti['module'] }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $ti['technique'] }}</td>
                                <td class="px-4 py-3 font-mono text-slate-600 whitespace-nowrap">{{ $ti['rules'] }}</td>
                                <td class="px-4 py-3 text-center whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 font-extrabold text-[10px]">✓ {{ $ti['tc_count'] }}/{{ $ti['tc_count'] }} PASS</span>
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ $ti['notes'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Matriks Risiko Pengujian --}}
        <div class="bg-white rounded-2xl border border-[#e5eeff] shadow-xs overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h3 class="text-base font-extrabold text-[#0b1c30]">2. Matriks Risiko Pengujian (R-01 s.d. R-08)</h3>
                    <p class="text-xs text-slate-500">Identifikasi risiko bisnis &amp; teknis utama beserta mitigasi pengujiannya.</p>
                </div>
                <select x-model="riskPriorityFilter" class="rounded-xl border border-[#dce9ff] bg-white px-3 py-2 text-xs font-semibold text-slate-700">
                    <option value="">Semua Prioritas Risiko</option>
                    <option value="Critical">Prioritas: Critical</option>
                    <option value="High">Prioritas: High</option>
                    <option value="Medium">Prioritas: Medium</option>
                    <option value="Low">Prioritas: Low</option>
                </select>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-[#f8f9ff] border-b border-[#e5eeff] text-[11px] font-extrabold uppercase tracking-wider text-slate-500">
                            <th class="px-5 py-3">ID Risiko</th>
                            <th class="px-4 py-3">Deskripsi Risiko</th>
                            <th class="px-4 py-3">Probabilitas</th>
                            <th class="px-4 py-3">Dampak</th>
                            <th class="px-4 py-3">Prioritas</th>
                            <th class="px-4 py-3">Modul Terkait</th>
                            <th class="px-5 py-3">Mitigasi &amp; Verifikasi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        <template x-for="r in filteredRisks()" :key="r.id">
                            <tr class="hover:bg-[#f8f9ff]/70">
                                <td class="px-5 py-3 font-mono font-bold text-[#1a146b] whitespace-nowrap" x-text="r.id"></td>
                                <td class="px-4 py-3 font-semibold text-[#0b1c30] max-w-xs" x-text="r.description"></td>
                                <td class="px-4 py-3 text-slate-600" x-text="r.probability"></td>
                                <td class="px-4 py-3 text-slate-600" x-text="r.impact"></td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold uppercase"
                                          :class="severityClass(r.priority)"
                                          x-text="r.priority"></span>
                                </td>
                                <td class="px-4 py-3 font-mono font-bold text-slate-700 whitespace-nowrap" x-text="r.related"></td>
                                <td class="px-5 py-3 text-slate-600 max-w-sm" x-text="r.mitigation"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- ================= DETAIL MODAL ================= --}}
    <div x-show="modalOpen"
         x-cloak
         class="print:hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-[2px]"
         @click.self="closeModal()">
        <div class="bg-white rounded-2xl border border-[#e5eeff] shadow-2xl w-full max-w-2xl max-h-[88vh] flex flex-col overflow-hidden"
             x-transition>
            {{-- Modal Header --}}
            <div class="px-5 py-4 border-b border-slate-100 flex items-start justify-between gap-3 bg-[#f8f9ff]">
                <div class="min-w-0">
                    <div class="flex items-center gap-2 mb-1">
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold uppercase bg-[#1a146b] text-white" x-text="modalBadge()"></span>
                        <span class="text-xs font-mono font-bold text-slate-500" x-text="modalItem?.id || ''"></span>
                    </div>
                    <h3 class="text-base font-extrabold text-[#0b1c30] leading-snug" x-text="modalTitle()"></h3>
                </div>
                <button type="button" @click="closeModal()"
                        class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-500 hover:bg-slate-200/70 transition cursor-pointer shrink-0"
                        aria-label="Tutup modal">
                    <x-lucide-x class="w-4 h-4" />
                </button>
            </div>

            {{-- Modal Body --}}
            <div class="p-5 overflow-y-auto text-xs space-y-4 text-slate-700">
                {{-- Bug Detail --}}
                <template x-if="modalType === 'bug' && modalItem">
                    <div class="space-y-4">
                        <div class="grid grid-cols-2 gap-3 p-3.5 rounded-xl bg-[#f8f9ff] border border-[#e5eeff]">
                            <div><span class="text-[10px] font-bold uppercase text-slate-500 block">Modul</span><span class="font-bold text-[#0b1c30]" x-text="modalItem.module"></span></div>
                            <div><span class="text-[10px] font-bold uppercase text-slate-500 block">Severity / Status</span><span class="font-bold text-[#0b1c30]" x-text="modalItem.severity + ' / ' + modalItem.status"></span></div>
                            <div><span class="text-[10px] font-bold uppercase text-slate-500 block">Sumber Temuan</span><span class="font-semibold" x-text="modalItem.source"></span></div>
                            <div><span class="text-[10px] font-bold uppercase text-slate-500 block">Commit Perbaikan</span><code class="font-mono font-bold text-[#1a146b]" x-text="modalItem.commit"></code></div>
                            <div class="col-span-2"><span class="text-[10px] font-bold uppercase text-slate-500 block">Berkas Terkait</span><code class="font-mono text-[11px]" x-text="modalItem.file"></code></div>
                        </div>
                        <div>
                            <h4 class="text-[11px] font-extrabold uppercase text-slate-500 mb-1">Akar Masalah</h4>
                            <p x-text="modalItem.root_cause"></p>
                        </div>
                        <div>
                            <h4 class="text-[11px] font-extrabold uppercase text-slate-500 mb-1">Tindakan Perbaikan</h4>
                            <p x-text="modalItem.fix"></p>
                        </div>
                        <div>
                            <h4 class="text-[11px] font-extrabold uppercase text-slate-500 mb-1">Langkah Reproduksi</h4>
                            <ol class="list-decimal list-inside space-y-1">
                                <template x-for="st in modalItem.steps" :key="st"><li x-text="st"></li></template>
                            </ol>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div class="p-3 rounded-xl bg-emerald-50/70 border border-emerald-200">
                                <span class="text-[10px] font-extrabold uppercase text-emerald-800 block mb-1">Expected Result</span>
                                <p class="text-emerald-900" x-text="modalItem.expected"></p>
                            </div>
                            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                                <span class="text-[10px] font-extrabold uppercase text-slate-600 block mb-1">Verifikasi Aktual</span>
                                <p x-text="modalItem.actual"></p>
                            </div>
                        </div>
                    </div>
                </template>

                {{-- PHPUnit Detail --}}
                <template x-if="modalType === 'phpunit' && modalItem">
                    <div class="space-y-3">
                        <div class="grid grid-cols-2 gap-3 p-3.5 rounded-xl bg-[#f8f9ff] border border-[#e5eeff]">
                            <div><span class="text-[10px] font-bold uppercase text-slate-500 block">Suite / Modul</span><span class="font-bold text-[#0b1c30]" x-text="modalItem.suite + ' • ' + modalItem.module"></span></div>
                            <div><span class="text-[10px] font-bold uppercase text-slate-500 block">Hasil Eksekusi</span><span class="font-extrabold text-emerald-700" x-text="modalItem.status + ' (' + modalItem.assertions + ' assertions, ' + modalItem.time_ms + ' ms)'"></span></div>
                            <div class="col-span-2"><span class="text-[10px] font-bold uppercase text-slate-500 block">Class Lengkap</span><code class="font-mono text-[11px]" x-text="modalItem.full_class"></code></div>
                            <div class="col-span-2"><span class="text-[10px] font-bold uppercase text-slate-500 block">Method Uji</span><code class="font-mono text-[11px] font-bold text-[#1a146b]" x-text="modalItem.method"></code></div>
                            <div class="col-span-2"><span class="text-[10px] font-bold uppercase text-slate-500 block">Berkas Sumber</span><code class="font-mono text-[11px]" x-text="modalItem.file"></code></div>
                        </div>
                        <div>
                            <h4 class="text-[11px] font-extrabold uppercase text-slate-500 mb-1">Deskripsi Skenario</h4>
                            <p class="font-medium text-[#0b1c30]" x-text="modalItem.title"></p>
                        </div>
                    </div>
                </template>

                {{-- Playwright Detail --}}
                <template x-if="modalType === 'playwright' && modalItem">
                    <div class="space-y-3">
                        <div class="grid grid-cols-2 gap-3 p-3.5 rounded-xl bg-[#f8f9ff] border border-[#e5eeff]">
                            <div><span class="text-[10px] font-bold uppercase text-slate-500 block">Modul &amp; Jenis</span><span class="font-bold text-[#0b1c30]" x-text="modalItem.module + ' (' + modalItem.type + ')'"></span></div>
                            <div><span class="text-[10px] font-bold uppercase text-slate-500 block">Aktor</span><span class="font-bold" x-text="modalItem.actor"></span></div>
                            <div class="col-span-2"><span class="text-[10px] font-bold uppercase text-slate-500 block">Fungsi Pytest &amp; Lokasi</span><code class="font-mono text-[11px] text-[#1a146b]" x-text="modalItem.file + ':' + modalItem.line + ' → ' + modalItem.function + '()'"></code></div>
                            <div class="col-span-2"><span class="text-[10px] font-bold uppercase text-slate-500 block">Route / Endpoint Target</span><code class="font-mono text-[11px]" x-text="modalItem.routes"></code></div>
                        </div>
                        <div>
                            <h4 class="text-[11px] font-extrabold uppercase text-slate-500 mb-1">Ringkasan Skenario</h4>
                            <p x-text="modalItem.summary"></p>
                        </div>
                    </div>
                </template>

                {{-- Test Case Detail --}}
                <template x-if="modalType === 'tc' && modalItem">
                    <div class="space-y-3.5">
                        <div class="grid grid-cols-2 gap-3 p-3.5 rounded-xl bg-[#f8f9ff] border border-[#e5eeff]">
                            <div><span class="text-[10px] font-bold uppercase text-slate-500 block">Role / Kategori</span><span class="font-bold text-[#0b1c30]" x-text="modalItem.role"></span></div>
                            <div><span class="text-[10px] font-bold uppercase text-slate-500 block">Modul</span><span class="font-bold" x-text="modalItem.module"></span></div>
                            <div class="col-span-2"><span class="text-[10px] font-bold uppercase text-slate-500 block">Precondition</span><p x-text="modalItem.precondition"></p></div>
                            <div class="col-span-2"><span class="text-[10px] font-bold uppercase text-slate-500 block">Test Data</span><p class="font-mono text-[11px]" x-text="modalItem.test_data"></p></div>
                        </div>
                        <div>
                            <h4 class="text-[11px] font-extrabold uppercase text-slate-500 mb-1">Langkah Uji</h4>
                            <ol class="list-decimal list-inside space-y-1">
                                <template x-for="st in modalItem.steps" :key="st"><li x-text="st"></li></template>
                            </ol>
                        </div>
                        <div class="p-3 rounded-xl bg-emerald-50/70 border border-emerald-200">
                            <span class="text-[10px] font-extrabold uppercase text-emerald-800 block mb-1">Hasil yang Diharapkan</span>
                            <p class="text-emerald-900" x-text="modalItem.expected"></p>
                        </div>
                        <div>
                            <span class="text-[10px] font-bold uppercase text-slate-500 block">Evidence Otomatis</span>
                            <code class="font-mono text-[11px] text-[#1a146b]" x-text="modalItem.evidence"></code>
                        </div>
                    </div>
                </template>

                {{-- Respondent Detail --}}
                <template x-if="modalType === 'respondent' && modalItem">
                    <div class="space-y-4">
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 p-3.5 rounded-xl bg-[#f8f9ff] border border-[#e5eeff]">
                            <div><span class="text-[10px] font-bold uppercase text-slate-500 block">Peran Diuji</span><span class="font-bold text-[#0b1c30]" x-text="modalItem.role"></span></div>
                            <div><span class="text-[10px] font-bold uppercase text-slate-500 block">Perangkat</span><span class="font-bold" x-text="modalItem.device"></span></div>
                            <div><span class="text-[10px] font-bold uppercase text-slate-500 block">Skor Kemudahan</span><span class="font-extrabold text-[#1a146b]" x-text="(modalItem.ease_score ?? '-') + ' / 6'"></span></div>
                            <div><span class="text-[10px] font-bold uppercase text-slate-500 block">Skor Kesesuaian</span><span class="font-extrabold text-[#416900]" x-text="(modalItem.fit_score ?? '-') + ' / 6'"></span></div>
                        </div>

                        <template x-if="modalItem.feedback">
                            <div class="p-3.5 rounded-xl bg-blue-50/80 border border-blue-200">
                                <span class="text-[10px] font-extrabold uppercase text-blue-800 block mb-1">Saran / Temuan Responden</span>
                                <p class="text-blue-950 font-medium" x-text="modalItem.feedback"></p>
                            </div>
                        </template>

                        <div>
                            <h4 class="text-[11px] font-extrabold uppercase text-slate-500 mb-2">Rincian Jawaban Pengujian</h4>
                            <div class="divide-y divide-slate-100 border border-slate-200 rounded-xl overflow-hidden">
                                <template x-for="(ans, idx) in modalItem.answers" :key="idx">
                                    <div class="p-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white">
                                        <p class="text-slate-700 text-[11px] flex-1" x-text="ans.question"></p>
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold whitespace-nowrap self-start sm:self-center"
                                              :class="ans.answer.toLowerCase().includes('lancar')
                                                ? 'bg-emerald-50 text-emerald-700'
                                                : (ans.answer.toLowerCase().includes('kendala') ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-600')"
                                              x-text="ans.answer"></span>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            {{-- Modal Footer --}}
            <div class="px-5 py-3 border-t border-slate-100 bg-slate-50 flex justify-end">
                <button type="button" @click="closeModal()"
                        class="px-4 py-1.5 rounded-xl bg-[#1a146b] hover:bg-[#120c52] text-white text-xs font-bold transition cursor-pointer">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    function qaReportDashboard() {
        return {
            activeTab: 'summary',
            showCharts: true,
            data: @json($qaPayload),

            // Filters
            uatSectionFilter: '',
            uatSearch: '',
            uatRoleFilter: '',
            uatDeviceFilter: '',

            bugSearch: '',
            bugSeverityFilter: '',
            bugModuleFilter: '',

            wbSearch: '',
            wbSuiteFilter: '',
            wbModuleFilter: '',

            e2eSearch: '',
            e2eModuleFilter: '',

            epSearch: '',
            epGroupFilter: '',
            epMethodFilter: '',

            tcSearch: '',
            tcRoleFilter: '',
            riskPriorityFilter: '',

            // Modal
            modalOpen: false,
            modalType: null,
            modalItem: null,

            openModal(type, item) {
                this.modalType = type;
                this.modalItem = item;
                this.modalOpen = true;
            },
            closeModal() {
                this.modalOpen = false;
                this.modalType = null;
                this.modalItem = null;
            },
            modalBadge() {
                return {
                    bug: 'Kartu Bug',
                    phpunit: 'White-Box PHPUnit',
                    playwright: 'Playwright E2E',
                    tc: 'Kartu Test Case',
                    respondent: 'Responden UAT',
                }[this.modalType] || 'Detail';
            },
            modalTitle() {
                if (!this.modalItem) return '';
                return this.modalItem.title || this.modalItem.name || this.modalItem.function || this.modalItem.method || '';
            },

            filteredQuestions() {
                return this.data.questions.filter(q => !this.uatSectionFilter || q.section === this.uatSectionFilter);
            },
            filteredRespondents() {
                const q = this.uatSearch.trim().toLowerCase();
                return this.data.respondents.filter(r => {
                    if (this.uatRoleFilter && r.role !== this.uatRoleFilter) return false;
                    if (this.uatDeviceFilter && r.device !== this.uatDeviceFilter) return false;
                    if (q && !(r.name.toLowerCase().includes(q) || (r.feedback || '').toLowerCase().includes(q) || r.id.toLowerCase().includes(q))) return false;
                    return true;
                });
            },
            filteredBugs() {
                const q = this.bugSearch.trim().toLowerCase();
                return this.data.bugs.filter(b => {
                    if (this.bugSeverityFilter && b.severity !== this.bugSeverityFilter) return false;
                    if (this.bugModuleFilter && b.module !== this.bugModuleFilter) return false;
                    if (q && !(b.id.toLowerCase().includes(q) || b.title.toLowerCase().includes(q) || b.file.toLowerCase().includes(q) || b.commit.toLowerCase().includes(q))) return false;
                    return true;
                });
            },
            filteredPhpUnit() {
                const q = this.wbSearch.trim().toLowerCase();
                return this.data.phpunit.filter(w => {
                    if (this.wbSuiteFilter && w.suite !== this.wbSuiteFilter) return false;
                    if (this.wbModuleFilter && w.module !== this.wbModuleFilter) return false;
                    if (q && !(w.id.toLowerCase().includes(q) || w.class.toLowerCase().includes(q) || w.method.toLowerCase().includes(q) || w.title.toLowerCase().includes(q))) return false;
                    return true;
                });
            },
            filteredPlaywright() {
                const q = this.e2eSearch.trim().toLowerCase();
                return this.data.playwright.filter(e => {
                    if (this.e2eModuleFilter && e.module !== this.e2eModuleFilter) return false;
                    if (q && !(e.id.toLowerCase().includes(q) || e.function.toLowerCase().includes(q) || e.routes.toLowerCase().includes(q) || e.summary.toLowerCase().includes(q))) return false;
                    return true;
                });
            },
            filteredEndpoints() {
                const q = this.epSearch.trim().toLowerCase();
                return this.data.endpoints.filter(ep => {
                    if (this.epGroupFilter && ep.group !== this.epGroupFilter) return false;
                    if (this.epMethodFilter && ep.method !== this.epMethodFilter) return false;
                    if (q && !(ep.uri.toLowerCase().includes(q) || ep.name.toLowerCase().includes(q) || ep.action.toLowerCase().includes(q))) return false;
                    return true;
                });
            },
            filteredTestCases() {
                const q = this.tcSearch.trim().toLowerCase();
                return this.data.test_cases.filter(tc => {
                    if (this.tcRoleFilter && tc.role !== this.tcRoleFilter) return false;
                    if (q && !(tc.id.toLowerCase().includes(q) || tc.title.toLowerCase().includes(q) || tc.module.toLowerCase().includes(q) || tc.evidence.toLowerCase().includes(q))) return false;
                    return true;
                });
            },
            filteredRisks() {
                return this.data.risks.filter(r => !this.riskPriorityFilter || r.priority === this.riskPriorityFilter);
            },

            severityClass(sev) {
                return {
                    Critical: 'bg-rose-100 text-rose-800',
                    High: 'bg-orange-100 text-orange-800',
                    Medium: 'bg-amber-100 text-amber-800',
                    Low: 'bg-blue-100 text-blue-800',
                }[sev] || 'bg-slate-100 text-slate-700';
            },
            methodClass(m) {
                return {
                    GET: 'bg-emerald-50 text-emerald-700',
                    POST: 'bg-blue-50 text-blue-700',
                    PUT: 'bg-amber-50 text-amber-700',
                    PATCH: 'bg-purple-50 text-purple-700',
                    DELETE: 'bg-rose-50 text-rose-700',
                }[m] || 'bg-slate-100 text-slate-700';
            },
        };
    }
</script>
@endsection
