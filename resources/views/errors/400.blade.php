@include('errors.layout', [
    'code' => '400',
    'title' => 'Permintaan Tidak Valid',
    'heading' => 'Ups, permintaan tidak dapat dikenali',
    'message' => 'Format permintaan tidak valid atau ada parameter yang kurang lengkap. Silakan kembali ke halaman utama untuk mencoba lagi.',
    'ctaLabel' => 'Kembali ke halaman utama',
    'redirectUrl' => route('home'),
    'autoRedirect' => true,
    'countdownSeconds' => 5,
])
