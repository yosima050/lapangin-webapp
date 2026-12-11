@php
    $statusCode = (isset($exception) && method_exists($exception, 'getStatusCode'))
        ? (string) $exception->getStatusCode()
        : '400';
@endphp

@include('errors.layout', [
    'code' => $statusCode,
    'title' => 'Permintaan Tidak Dapat Diproses',
    'heading' => 'Ups, permintaan tidak dapat diproses',
    'message' => 'Terjadi kendala pada permintaan yang kamu kirim. Silakan kembali ke halaman utama untuk melanjutkan aktivitasmu di LapangIn.',
    'ctaLabel' => 'Kembali ke halaman utama',
    'redirectUrl' => route('home'),
    'autoRedirect' => true,
    'countdownSeconds' => 5,
])
