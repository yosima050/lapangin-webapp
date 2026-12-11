@php
    $rawMessage = isset($exception) ? trim((string) $exception->getMessage()) : '';
    $isUnsafeTechnicalMessage = $rawMessage === ''
        || preg_match('/SQLSTATE|Exception|Stack trace|Unprocessable|Illuminate\\\\|Symfony\\\\/i', $rawMessage);

    $displayMessage = $isUnsafeTechnicalMessage
        ? 'Jadwal atau data yang kamu pilih tidak dapat diproses saat ini. Silakan pilih jadwal lain yang masih tersedia di katalog.'
        : $rawMessage;
@endphp

@include('errors.layout', [
    'code' => '422',
    'title' => 'Permintaan Tidak Dapat Diproses',
    'heading' => 'Jadwal atau data tidak dapat diproses',
    'message' => $displayMessage,
    'ctaLabel' => 'Cari Lapangan',
    'redirectUrl' => route('katalog.index'),
    'autoRedirect' => true,
    'countdownSeconds' => 8,
    'secondaryUrl' => route('home'),
    'secondaryLabel' => 'Ke Beranda',
])
