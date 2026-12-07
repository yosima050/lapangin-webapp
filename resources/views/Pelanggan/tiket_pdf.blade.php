<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>E-Tiket LapangIn - {{ $tokenManual ?? 'TICKET' }}</title>
    <style>
        @page {
            size: a4 portrait;
            margin: 8mm 11mm 8mm 11mm;
        }

        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        body {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 8.5pt;
            line-height: 1.32;
            color: #0b1c30;
            background-color: #ffffff;
            margin: 0;
            padding: 0 0 32pt 0;
        }

        /* Header / Kop Tiket */
        .header-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2.5px solid #1a146b;
            margin-bottom: 7pt;
        }

        .header-table td {
            padding-bottom: 6pt;
            vertical-align: middle;
        }

        .brand-title {
            font-size: 21pt;
            font-weight: bold;
            color: #1a146b;
            margin: 0;
            letter-spacing: -0.6px;
            line-height: 1;
        }

        .brand-subtitle {
            font-size: 7.5pt;
            font-weight: bold;
            color: #416900;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            margin-top: 3pt;
        }

        .header-badge {
            background-color: #1a146b;
            color: #acf847;
            padding: 3.5pt 9pt;
            border-radius: 4pt;
            font-size: 7pt;
            font-weight: bold;
            display: inline-block;
            letter-spacing: 0.5px;
            margin-bottom: 3pt;
        }

        .header-meta {
            font-size: 7.5pt;
            color: #475569;
            line-height: 1.3;
        }

        /* Banner Status Konfirmasi */
        .status-banner {
            background-color: #ecfdf5;
            border: 1px solid #86efac;
            border-left: 4px solid #15803d;
            border-radius: 6pt;
            padding: 6.5pt 10pt;
            margin-bottom: 8pt;
        }

        .status-title {
            font-size: 9pt;
            font-weight: bold;
            color: #065f46;
            margin: 0;
        }

        .status-desc {
            font-size: 7.5pt;
            color: #047857;
            margin: 1.5pt 0 0 0;
        }

        .badge-lunas {
            background-color: #15803d;
            color: #ffffff;
            font-weight: bold;
            font-size: 7.2pt;
            padding: 4pt 8pt;
            border-radius: 4pt;
            display: inline-block;
            letter-spacing: 0.4px;
        }

        .badge-dp {
            background-color: #fef3c7;
            border: 1px solid #f59e0b;
            color: #92400e;
            font-weight: bold;
            font-size: 7.2pt;
            padding: 4pt 8pt;
            border-radius: 4pt;
            display: inline-block;
            letter-spacing: 0.4px;
        }

        /* Boarding Pass Box Utama */
        .ticket-box {
            border: 1.5px solid #cbd5e1;
            border-radius: 7pt;
            overflow: hidden;
            margin-bottom: 8pt;
        }

        .ticket-header-table {
            width: 100%;
            border-collapse: collapse;
            background-color: #1a146b;
            color: #ffffff;
            border-bottom: 3px solid #acf847;
        }

        .ticket-header-table td {
            padding: 8pt 12pt;
            vertical-align: middle;
        }

        .ticket-header-title {
            font-size: 13.5pt;
            font-weight: bold;
            color: #ffffff;
            margin: 0;
            line-height: 1.2;
        }

        .ticket-header-sub {
            font-size: 8pt;
            color: #c7d2fe;
            margin-top: 2pt;
        }

        .code-label {
            font-size: 6.5pt;
            font-weight: bold;
            color: #c7d2fe;
            text-transform: uppercase;
            letter-spacing: 0.8px;
        }

        .code-value {
            font-family: 'Courier New', Courier, monospace;
            font-size: 16pt;
            font-weight: bold;
            color: #acf847;
            letter-spacing: 2px;
            line-height: 1.05;
            margin-top: 1.5pt;
        }

        /* Dua Kolom Isi Tiket */
        .body-table {
            width: 100%;
            border-collapse: collapse;
        }

        .left-col {
            width: 64%;
            padding: 9pt 11pt;
            vertical-align: top;
            border-right: 1.6px dashed #cbd5e1;
        }

        .right-col {
            width: 36%;
            padding: 9pt 10pt;
            vertical-align: middle;
            background-color: #f4f7ff;
            text-align: center;
        }

        /* Section Title */
        .section-title {
            font-size: 7.2pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #1a146b;
            margin-bottom: 5pt;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 2.5pt;
        }

        .info-grid-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            margin-bottom: 8pt;
        }

        .info-cell {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 5pt;
            padding: 5pt 8pt;
            vertical-align: top;
        }

        .info-label {
            font-size: 6.4pt;
            font-weight: bold;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            margin: 0;
        }

        .info-value {
            font-size: 8.8pt;
            font-weight: bold;
            color: #0f172a;
            margin: 1.5pt 0 0 0;
        }

        .info-value.highlight {
            color: #1a146b;
        }

        .info-sub {
            font-size: 7pt;
            color: #64748b;
            margin-top: 1.5pt;
        }

        /* Rincian Finansial */
        .finance-box {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 5pt;
            padding: 6.5pt 9pt;
        }

        .finance-table {
            width: 100%;
            border-collapse: collapse;
        }

        .finance-row td {
            padding: 2pt 0;
            font-size: 8pt;
        }

        .finance-total td {
            padding-top: 4pt;
            padding-bottom: 2pt;
            border-top: 1px solid #cbd5e1;
            font-weight: bold;
            font-size: 8.6pt;
        }

        .sisa-box {
            width: 100%;
            border-collapse: collapse;
            background-color: #fffbeb;
            border: 1.2px solid #f59e0b;
            border-radius: 4pt;
            margin-top: 4pt;
        }

        .sisa-box td {
            padding: 4.5pt 7pt;
        }

        .lunas-box {
            background-color: #ecfdf5;
            border: 1px solid #86efac;
            border-radius: 4pt;
            padding: 4.5pt 7pt;
            margin-top: 4pt;
            font-size: 7.5pt;
            font-weight: bold;
            color: #065f46;
        }

        /* Kolom Kanan: Gate Turnstile & QR */
        .qr-label {
            font-size: 7.5pt;
            font-weight: bold;
            color: #1a146b;
            text-transform: uppercase;
            letter-spacing: 0.9px;
            margin-bottom: 5pt;
        }

        .qr-card {
            background-color: #ffffff;
            border: 1.2px solid #cbd5e1;
            border-radius: 7pt;
            padding: 6pt;
            display: inline-block;
            margin-bottom: 5pt;
        }

        .qr-help {
            font-size: 7pt;
            color: #475569;
            margin: 1pt 0 6pt 0;
        }

        .token-box {
            background-color: #ffffff;
            border: 1.6px solid #1a146b;
            border-radius: 5pt;
            padding: 5pt 7pt;
            margin: 0 auto;
        }

        .token-label {
            font-size: 6.3pt;
            font-weight: bold;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .token-text {
            font-family: 'Courier New', Courier, monospace;
            font-size: 14.5pt;
            font-weight: bold;
            color: #1a146b;
            letter-spacing: 2.5px;
            margin-top: 1.5pt;
            line-height: 1.05;
        }

        .token-note {
            font-size: 6.8pt;
            color: #64748b;
            margin-top: 5pt;
            line-height: 1.28;
        }

        /* Section Card Tambahan */
        .card-block {
            border: 1px solid #e2e8f0;
            border-radius: 6pt;
            padding: 7pt 10pt;
            margin-bottom: 7.5pt;
            background-color: #ffffff;
        }

        /* Tabel Perlengkapan */
        .addon-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8pt;
            margin-top: 2pt;
        }

        .addon-table th {
            background-color: #eff4ff;
            color: #1a146b;
            padding: 4pt 6pt;
            text-align: left;
            font-size: 7pt;
            text-transform: uppercase;
            border-bottom: 1px solid #cbd5e1;
        }

        .addon-table td {
            padding: 4pt 6pt;
            border-bottom: 1px solid #f1f5f9;
            color: #1e293b;
        }

        .addon-empty {
            background-color: #f8fafc;
            border: 1px dashed #cbd5e1;
            border-radius: 4pt;
            padding: 5.5pt 8pt;
            font-size: 7.5pt;
            color: #475569;
            line-height: 1.35;
        }

        /* Alur Check-in 3 Langkah */
        .steps-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 5pt 0;
            margin: 0 -5pt 7.5pt -5pt;
        }

        .step-card {
            background-color: #eff4ff;
            border: 1px solid #dbeafe;
            border-radius: 6pt;
            padding: 6.5pt 8pt;
            vertical-align: top;
            width: 33.33%;
        }

        .step-num {
            display: inline-block;
            background-color: #1a146b;
            color: #acf847;
            font-size: 6.5pt;
            font-weight: bold;
            padding: 1.5pt 5pt;
            border-radius: 3pt;
            margin-bottom: 3pt;
            letter-spacing: 0.4px;
        }

        .step-title {
            font-size: 8pt;
            font-weight: bold;
            color: #0b1c30;
            margin: 0 0 1.5pt 0;
        }

        .step-desc {
            font-size: 7pt;
            color: #475569;
            line-height: 1.28;
            margin: 0;
        }

        /* 3 Box Aturan & Protokol */
        .rules-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 5pt 0;
            margin: 0 -5pt 7pt -5pt;
        }

        .rule-card {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-top: 2.5px solid #416900;
            border-radius: 6pt;
            padding: 6.5pt 8pt;
            vertical-align: top;
            width: 33.33%;
        }

        .rule-tag {
            font-size: 6.4pt;
            font-weight: bold;
            color: #416900;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .rule-title {
            font-size: 8pt;
            font-weight: bold;
            color: #0f172a;
            margin: 1.5pt 0 1.5pt 0;
        }

        .rule-desc {
            font-size: 7pt;
            color: #475569;
            line-height: 1.28;
            margin: 0;
        }

        /* Kebijakan & Lokasi Box */
        .policy-box {
            background-color: #fffbeb;
            border: 1px solid #fde68a;
            border-radius: 5pt;
            padding: 6pt 9pt;
            margin-bottom: 7pt;
            font-size: 7.2pt;
            color: #78350f;
            line-height: 1.35;
        }

        .location-box {
            background-color: #eff6ff;
            border: 1px solid #bfdbfe;
            border-left: 3.5px solid #1a146b;
            border-radius: 5pt;
            padding: 6.5pt 9pt;
            margin-bottom: 4pt;
        }

        .location-title {
            font-size: 7pt;
            font-weight: bold;
            color: #1a146b;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        .location-text {
            font-size: 7.6pt;
            color: #334155;
            margin: 1.5pt 0 0 0;
            line-height: 1.3;
        }

        /* Footer Tiket Menempel Rapi di Bagian Bawah Lembar A4 */
        .footer-fixed {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            border-top: 1px solid #cbd5e1;
            padding-top: 5pt;
            background-color: #ffffff;
        }

        .footer-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 6.8pt;
            color: #64748b;
            line-height: 1.3;
        }
    </style>
</head>
<body>
    @php
        $jamMulaiStr = substr((string) $jadwal->jam_mulai, 0, 5);
        $jamSelesaiStr = substr((string) $jadwal->jam_selesai, 0, 5);
        $startHour = (int) substr($jamMulaiStr, 0, 2);
        $endHour = (int) substr($jamSelesaiStr, 0, 2);
        if ($endHour === 0 || $jamSelesaiStr === '24:00') {
            $endHour = 24;
        }
        $durasiJam = max(1, $endHour - $startHour);
        $alamatVenue = $jadwal->lapangan?->alamat
            ?: ($jadwal->lapangan?->lokasi ?: 'Kompleks Gelanggang Olahraga LapangIn Arena');
    @endphp

    {{-- 1. Header / Kop Tiket --}}
    <table class="header-table">
        <tr>
            <td style="width: 55%;">
                <div class="brand-title">LapangIn</div>
                <div class="brand-subtitle">Sistem Reservasi &amp; Gelanggang Olahraga Modern</div>
            </td>
            <td style="width: 45%; text-align: right;">
                <div class="header-badge">E-TIKET RESMI &bull; OFFICIAL MATCH PASS</div>
                <div class="header-meta">
                    Dokumen ID: <strong style="color: #1a146b;">{{ $tokenManual }}</strong><br>
                    Dicetak pada: {{ now()->timezone('Asia/Jakarta')->translatedFormat('d F Y, H:i') }} WIB
                </div>
            </td>
        </tr>
    </table>

    {{-- 2. Banner Status Konfirmasi --}}
    <div class="status-banner">
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td style="width: 72%; vertical-align: middle;">
                    <div class="status-title">&bull; RESERVASI TERVERIFIKASI &mdash; AKSES MASUK AKTIF</div>
                    <div class="status-desc">Tunjukkan QR Code atau Token Manual 6 karakter di bawah ini kepada petugas kasir saat tiba di venue.</div>
                </td>
                <td style="width: 28%; vertical-align: middle; text-align: right;">
                    @if($isLunas)
                        <span class="badge-lunas">LUNAS 100%</span>
                    @else
                        <span class="badge-dp">DP 50% TERVERIFIKASI</span>
                    @endif
                </td>
            </tr>
        </table>
    </div>

    {{-- 3. Boarding Pass Card Utama --}}
    <div class="ticket-box">
        <table class="ticket-header-table">
            <tr>
                <td style="width: 68%;">
                    <div class="ticket-header-title">{{ $jadwal->lapangan?->nama ?? 'Arena Pertandingan LapangIn' }}</div>
                    <div class="ticket-header-sub">
                        Kategori: <strong>{{ $jadwal->lapangan?->kategori ?? 'Olahraga' }}</strong>
                        @if($jadwal->lapangan?->tipe_lantai)
                            &nbsp;&bull;&nbsp; Lantai: <strong>{{ $jadwal->lapangan->tipe_lantai }}</strong>
                        @endif
                        &nbsp;&bull;&nbsp; Durasi: <strong>{{ $durasiJam }} Jam</strong>
                    </div>
                </td>
                <td style="width: 32%; text-align: right;">
                    <div class="code-label">KODE RESERVASI</div>
                    <div class="code-value">{{ $tokenManual }}</div>
                </td>
            </tr>
        </table>

        <table class="body-table">
            <tr>
                {{-- Kolom Kiri: Rincian Pertandingan & Finansial --}}
                <td class="left-col">
                    <div class="section-title">Informasi Pertandingan &amp; Pemesan</div>

                    <table class="info-grid-table">
                        <tr>
                            <td class="info-cell" style="width: 49%;">
                                <div class="info-label">Tanggal Pertandingan</div>
                                <div class="info-value highlight">
                                    {{ \Carbon\Carbon::parse($jadwal->tanggal)->translatedFormat('l, d F Y') }}
                                </div>
                            </td>
                            <td style="width: 2%;"></td>
                            <td class="info-cell" style="width: 49%;">
                                <div class="info-label">Waktu Kick-Off</div>
                                <div class="info-value highlight">
                                    {{ $jamMulaiStr }} &ndash; {{ $jamSelesaiStr }} WIB
                                </div>
                                <div class="info-sub">Durasi bermain: {{ $durasiJam }} Jam</div>
                            </td>
                        </tr>
                        <tr><td colspan="3" style="height: 6pt;"></td></tr>
                        <tr>
                            <td class="info-cell">
                                <div class="info-label">Pemesan Resmi</div>
                                <div class="info-value">{{ $namaPemesan }}</div>
                                <div class="info-sub">WA: {{ $noHpPemesan ?: '-' }}</div>
                            </td>
                            <td></td>
                            <td class="info-cell">
                                <div class="info-label">Tim / Komunitas</div>
                                <div class="info-value">{{ $jadwal->nama_tim ?? 'Pemain Umum' }}</div>
                                <div class="info-sub">Email: {{ $emailPemesan ?: '-' }}</div>
                            </td>
                        </tr>
                    </table>

                    <div class="section-title">Rincian Pembayaran</div>

                    <div class="finance-box">
                        <table class="finance-table">
                            <tr class="finance-row">
                                <td style="width: 60%; color: #475569;">Biaya Sewa Lapangan ({{ $durasiJam }} Jam)</td>
                                <td style="width: 40%; text-align: right; font-weight: bold; color: #0f172a;">
                                    Rp {{ number_format($biayaSewa, 0, ',', '.') }}
                                </td>
                            </tr>
                            @if($totalPerlengkapan > 0)
                            <tr class="finance-row">
                                <td style="color: #475569;">Sewa Perlengkapan Tambahan</td>
                                <td style="text-align: right; font-weight: bold; color: #0f172a;">
                                    Rp {{ number_format($totalPerlengkapan, 0, ',', '.') }}
                                </td>
                            </tr>
                            @endif
                            @if($biayaLayanan > 0)
                            <tr class="finance-row">
                                <td style="color: #475569;">Biaya Layanan Platform</td>
                                <td style="text-align: right; font-weight: bold; color: #0f172a;">
                                    Rp {{ number_format($biayaLayanan, 0, ',', '.') }}
                                </td>
                            </tr>
                            @endif
                            <tr class="finance-total">
                                <td style="color: #1a146b;">Total Tagihan Reservasi</td>
                                <td style="text-align: right; color: #1a146b;">
                                    Rp {{ number_format($totalTagihan, 0, ',', '.') }}
                                </td>
                            </tr>
                            <tr class="finance-row">
                                <td style="color: #047857; font-weight: bold; padding-top: 3pt;">Sudah Terbayar (Online / Kasir)</td>
                                <td style="text-align: right; font-weight: bold; color: #047857; padding-top: 3pt;">
                                    Rp {{ number_format($nominalTerbayar, 0, ',', '.') }}
                                </td>
                            </tr>
                        </table>

                        @if($sisaTagihan > 0)
                            <table class="sisa-box">
                                <tr>
                                    <td style="font-size: 8pt; font-weight: bold; color: #92400e;">
                                        SISA BAYAR DI MEJA KASIR:
                                    </td>
                                    <td style="text-align: right; font-size: 10pt; font-weight: bold; color: #b45309;">
                                        Rp {{ number_format($sisaTagihan, 0, ',', '.') }}
                                    </td>
                                </tr>
                            </table>
                        @else
                            <div class="lunas-box">
                                [LUNAS] Seluruh biaya reservasi telah lunas. Tidak ada sisa tagihan di meja kasir.
                            </div>
                        @endif
                    </div>
                </td>

                {{-- Kolom Kanan: QR Code & Check-in Token --}}
                <td class="right-col">
                    <div class="qr-label">Gate Check-In</div>

                    <div class="qr-card">
                        <img src="data:image/svg+xml;base64,{{ $qrBase64 }}" width="136" height="136" alt="QR Tiket" style="display: block; margin: 0 auto;">
                    </div>

                    <div class="qr-help">Arahkan QR Code ke scanner petugas kasir</div>

                    <div class="token-box">
                        <div class="token-label">Token Manual Kasir</div>
                        <div class="token-text">{{ $tokenManual }}</div>
                    </div>

                    <div class="token-note">
                        Sebutkan 6 karakter token di atas apabila kamera scanner kasir mengalami kendala.
                    </div>
                </td>
            </tr>
        </table>
    </div>

    {{-- 4. Rincian Sewa Perlengkapan Tambahan --}}
    <div class="card-block">
        <div class="section-title" style="margin-bottom: 5pt;">Rincian Sewa Perlengkapan Tambahan (Add-On)</div>
        @if(isset($jadwal->detailSewaPerlengkapans) && $jadwal->detailSewaPerlengkapans->count() > 0)
            <table class="addon-table">
                <thead>
                    <tr>
                        <th style="width: 42%;">Item Perlengkapan</th>
                        <th style="text-align: center; width: 16%;">Jumlah</th>
                        <th style="text-align: right; width: 21%;">Harga Satuan</th>
                        <th style="text-align: right; width: 21%;">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($jadwal->detailSewaPerlengkapans as $addon)
                        <tr>
                            <td><strong>{{ $addon->nama_perlengkapan }}</strong></td>
                            <td style="text-align: center;">{{ $addon->jumlah }} unit</td>
                            <td style="text-align: right;">Rp {{ number_format((float) $addon->harga_satuan, 0, ',', '.') }}</td>
                            <td style="text-align: right; font-weight: bold;">Rp {{ number_format((float) $addon->subtotal, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <div class="addon-empty">
                Tidak ada perlengkapan tambahan yang dipesan saat checkout online. Anda tetap dapat menyewa rompi atau perlengkapan olahraga langsung di meja kasir venue sebelum jam main dimulai.
            </div>
        @endif
    </div>

    {{-- 5. Alur Check-in Cepat di Venue --}}
    <table class="steps-table">
        <tr>
            <td class="step-card">
                <div class="step-num">LANGKAH 01</div>
                <div class="step-title">Tiba &amp; Tunjukkan E-Tiket</div>
                <p class="step-desc">Datang minimal 15 menit sebelum kick-off dan tunjukkan QR Code atau Token Manual kepada petugas resepsionis.</p>
            </td>
            <td class="step-card">
                <div class="step-num">LANGKAH 02</div>
                <div class="step-title">Validasi &amp; Pelunasan Kasir</div>
                <p class="step-desc">Jika memilih DP 50% atau menambah perlengkapan, selesaikan pelunasan sisa tagihan via Tunai, QRIS, atau Debit di kasir.</p>
            </td>
            <td class="step-card">
                <div class="step-num">LANGKAH 03</div>
                <div class="step-title">Masuk Arena &amp; Bermain</div>
                <p class="step-desc">Setelah status check-in tervalidasi dan struk resmi diterbitkan, tim Anda langsung dapat memasuki lapangan sesuai jadwal.</p>
            </td>
        </tr>
    </table>

    {{-- 6. Tata Tertib & Protokol Lapangan --}}
    <table class="rules-table">
        <tr>
            <td class="rule-card">
                <div class="rule-tag">Aturan 01</div>
                <div class="rule-title">Ketepatan Waktu Sesi</div>
                <p class="rule-desc">Sesi bermain dimulai dan berakhir tepat sesuai jadwal yang tertera. Keterlambatan tidak menambah durasi sewa.</p>
            </td>
            <td class="rule-card">
                <div class="rule-tag">Aturan 02</div>
                <div class="rule-title">Sepatu Sol Karet (IC)</div>
                <p class="rule-desc">Wajib menggunakan sepatu olahraga indoor non-marking untuk menjaga kualitas permukaan lapangan dan keselamatan pemain.</p>
            </td>
            <td class="rule-card">
                <div class="rule-tag">Aturan 03</div>
                <div class="rule-title">Keamanan &amp; Fasilitas</div>
                <p class="rule-desc">Simpan E-Tiket selama berada di area venue untuk akses parkir, ruang ganti, serta pengambilan perlengkapan sewa.</p>
            </td>
        </tr>
    </table>

    {{-- 7. Kebijakan Reschedule & Pembatalan --}}
    <div class="policy-box">
        <strong>Kebijakan Reschedule &amp; Pembatalan:</strong> Permohonan pindah jadwal (<em>reschedule</em>) dapat diajukan melalui menu <strong>Riwayat Booking</strong> minimal <strong>24 jam (H-1)</strong> sebelum jadwal main. Pembatalan mandiri dikenakan ketentuan penalti otomatis: <strong>0%</strong> (belum dibayar), <strong>10%</strong> (24 jam atau lebih sebelum jadwal), dan <strong>50%</strong> (kurang dari 24 jam sebelum jadwal).
    </div>

    {{-- 8. Lokasi & Informasi Kontak Venue --}}
    <div class="location-box">
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td style="width: 68%; vertical-align: top;">
                    <div class="location-title">Lokasi &amp; Alamat Arena Pertandingan</div>
                    <div class="location-text">
                        <strong>{{ $jadwal->lapangan?->nama ?? 'LapangIn Arena' }}</strong> &mdash; {{ $alamatVenue }}
                    </div>
                </td>
                <td style="width: 32%; vertical-align: top; text-align: right;">
                    <div class="location-title">Layanan &amp; Bantuan</div>
                    <div class="location-text">
                        Website: <strong>lapangin.biz.id</strong><br>
                        Status Tiket: <strong>Aktif &amp; Sah</strong>
                    </div>
                </td>
            </tr>
        </table>
    </div>

    {{-- 9. Footer Autentikasi Sistem (Fixed di Bawah Halaman A4) --}}
    <div class="footer-fixed">
        <table class="footer-table">
            <tr>
                <td style="width: 70%;">
                    Tiket digital ini diterbitkan secara sah oleh platform <strong>LapangIn</strong> dan dilindungi sistem validasi otomatis.<br>
                    Segala bentuk manipulasi, penggandaan, atau pemalsuan kode tiket akan ditolak oleh sistem audit turnstile kasir.
                </td>
                <td style="width: 30%; text-align: right;">
                    Sistem ID: <strong style="color: #1a146b;">{{ strtoupper(substr(md5($jadwal->id . ($jadwal->kode_qr ?? '')), 0, 10)) }}</strong><br>
                    &copy; {{ date('Y') }} LapangIn. Hak Cipta Dilindungi.
                </td>
            </tr>
        </table>
    </div>

</body>
</html>
