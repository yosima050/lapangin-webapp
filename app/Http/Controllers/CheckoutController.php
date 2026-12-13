<?php

namespace App\Http\Controllers;

use App\Jobs\BatalBookingOtomatis;
use App\Models\Jadwal;
use App\Models\Lapangan;
use App\Models\Perlengkapan;
use App\Models\Transaksi;
use App\Services\GuestAccountProvisioner;
use App\Services\PaymentService;
use App\Models\HargaKhusus;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class CheckoutController extends Controller
{
    /**
     * Tampilkan halaman checkout dan rincian harga sewa lapangan.
     */
    public function index(Request $request): View|\Illuminate\Http\RedirectResponse
    {
        // 1. Pemesanan online hanya dapat dilakukan oleh pelanggan yang memiliki akun
        if (! Auth::check()) {
            session()->put('url.intended', $request->fullUrl());

            return redirect()->route('register')->with('status', 'Silakan daftar akun terlebih dahulu atau masuk untuk melakukan pemesanan.');
        }

        Jadwal::autoCancelExpiredPendingBookings();

        $now = Carbon::now('Asia/Jakarta');
        $todayWib = $now->toDateString();
        $maxBookingDate = Jadwal::maxBookingDateWib();

        $data = $request->validate([
            'lapangan_id' => 'required|uuid|exists:lapangans,id',
            'tanggal' => ['required', 'date', 'after_or_equal:' . $todayWib],
            'jam_mulai' => 'required|date_format:H:i',
            'durasi' => 'required|integer|min:1|max:4',
            'tipe_bayar' => 'nullable|string|in:dp,full',
            'perlengkapan' => 'nullable|array',
            'perlengkapan.*' => 'nullable|integer|min:0|max:10',
            'sync_perlengkapan' => 'nullable|boolean',
        ]);

        // 2. Validasi batas horizon booking (maks. H+30) & slot waktu hari ini
        if ($data['tanggal'] > $maxBookingDate) {
            return redirect()->route('katalog.show', ['id' => $data['lapangan_id'], 'tanggal' => $maxBookingDate])
                ->with('error', 'Pemesanan lapangan hanya dapat dilakukan maksimal ' . Jadwal::MAX_BOOKING_DAYS_AHEAD . ' hari ke depan (s.d. ' . Carbon::parse($maxBookingDate, 'Asia/Jakarta')->locale('id')->translatedFormat('d F Y') . ').');
        }

        $isToday = $data['tanggal'] === $todayWib;
        $currentTime = $now->format('H:i');

        if ($data['tanggal'] < $todayWib || ($isToday && $data['jam_mulai'] <= $currentTime)) {
            return redirect()->route('katalog.show', ['id' => $data['lapangan_id'], 'tanggal' => $data['tanggal']])
                ->with('error', 'Jam sewa yang dipilih (' . $data['jam_mulai'] . ' WIB) sudah lewat dari waktu saat ini. Silakan pilih slot jam yang masih tersedia.');
        }

        $tipeBayar = $request->input('tipe_bayar', 'dp');
        if (! in_array($tipeBayar, ['dp', 'full'], true)) {
            $tipeBayar = 'dp';
        }

        $pelanggan = Auth::user();

        $details = $this->calculateBooking(
            $data['lapangan_id'],
            $data['tanggal'],
            $data['jam_mulai'],
            (int) $data['durasi'],
            $pelanggan?->id
        );

        $hargaLapangan = (float) $details['totalHarga'];
        $mulaiHi = $details['mulai']->format('H:i');
        $mulaiHis = $details['mulai']->format('H:i:s');
        $selesaiHi = ($details['selesai']->format('H:i') === '00:00') ? '24:00' : $details['selesai']->format('H:i');
        $selesaiFormatted = ($details['selesai']->format('H:i:s') === '00:00:00') ? '24:00:00' : $details['selesai']->format('H:i:s');
        $selesaiCandidates = array_values(array_unique(array_merge(
            [$selesaiFormatted, $selesaiHi],
            $selesaiFormatted === '24:00:00' ? ['00:00:00', '00:00'] : []
        )));

        $existingJadwal = Jadwal::with('detailSewaPerlengkapans')
            ->where('lapangan_id', $details['lapangan']->id)
            ->where('pelanggan_id', $pelanggan?->id)
            ->whereDate('tanggal', $data['tanggal'])
            ->whereIn('jam_mulai', [$mulaiHis, $mulaiHi])
            ->whereIn('jam_selesai', $selesaiCandidates)
            ->whereIn('status', ['pending', 'menunggu_pembayaran'])
            ->first();

        $shouldSyncPerlengkapan = $request->has('perlengkapan') || $request->boolean('sync_perlengkapan');
        $selectedPerlengkapans = [];
        $perlengkapanQtyMap = [];
        $totalPerlengkapan = 0.0;

        if ($shouldSyncPerlengkapan) {
            $resolvedEquip = $this->resolveSelectedPerlengkapans(
                (string) $details['lapangan']->id,
                (array) $request->input('perlengkapan', [])
            );
            $selectedPerlengkapans = $resolvedEquip['items'];
            $perlengkapanQtyMap = $resolvedEquip['qty_map'];
            $totalPerlengkapan = $resolvedEquip['total'];
        } elseif ($existingJadwal && $existingJadwal->detailSewaPerlengkapans->isNotEmpty()) {
            foreach ($existingJadwal->detailSewaPerlengkapans as $detail) {
                $subtotal = (float) $detail->subtotal;
                $selectedPerlengkapans[] = [
                    'nama_perlengkapan' => $detail->nama_perlengkapan,
                    'jumlah' => (int) $detail->jumlah,
                    'harga_satuan' => (float) $detail->harga_satuan,
                    'subtotal' => $subtotal,
                ];
                $totalPerlengkapan += $subtotal;
            }
        }

        $totalHarga = $hargaLapangan + $totalPerlengkapan;
        $nominalDp = round($totalHarga * 0.5);

        if ($tipeBayar === 'full') {
            $nominalBayar = (float) $totalHarga;
            $sisaPembayaran = 0.0;
            $persenBayar = 100;
        } else {
            $nominalBayar = (float) $nominalDp;
            $sisaPembayaran = (float) ($totalHarga - $nominalDp);
            $persenBayar = 50;
        }

        // Kunci baris slot sementara untuk pengguna ini jika belum ada jadwal pending aktif
        if (! $existingJadwal && $pelanggan && $pelanggan->role !== 'admin') {
            $existingJadwal = DB::transaction(function () use ($details, $pelanggan, $data, $selesaiFormatted, $totalHarga, $selectedPerlengkapans) {
                $jadwalBaru = Jadwal::create([
                    'lapangan_id' => $details['lapangan']->id,
                    'pelanggan_id' => $pelanggan->id,
                    'tanggal' => $data['tanggal'],
                    'jam_mulai' => $details['mulai']->format('H:i:s'),
                    'jam_selesai' => $selesaiFormatted,
                    'harga_disepakati' => $totalHarga,
                    'biaya_layanan' => 0,
                    'status_pembayaran' => 'belum_bayar',
                    'status' => 'pending',
                    'created_at' => now(),
                ]);

                foreach ($selectedPerlengkapans as $item) {
                    $jadwalBaru->detailSewaPerlengkapans()->create([
                        'nama_perlengkapan' => $item['nama_perlengkapan'],
                        'jumlah' => $item['jumlah'],
                        'harga_satuan' => $item['harga_satuan'],
                        'subtotal' => $item['subtotal'],
                        'created_at' => now(),
                    ]);
                }

                return $jadwalBaru;
            });

            BatalBookingOtomatis::dispatch($existingJadwal->id)->delay(now()->addMinutes(10));
        } elseif ($existingJadwal && $shouldSyncPerlengkapan && $existingJadwal->status_pembayaran === 'belum_bayar') {
            // Sinkronkan ulang perlengkapan & harga jika pengguna kembali mengubah pilihan add-on sebelum bayar
            DB::transaction(function () use ($existingJadwal, $totalHarga, $selectedPerlengkapans) {
                $previousHarga = (float) $existingJadwal->harga_disepakati;

                $existingJadwal->detailSewaPerlengkapans()->delete();
                foreach ($selectedPerlengkapans as $item) {
                    $existingJadwal->detailSewaPerlengkapans()->create([
                        'nama_perlengkapan' => $item['nama_perlengkapan'],
                        'jumlah' => $item['jumlah'],
                        'harga_satuan' => $item['harga_satuan'],
                        'subtotal' => $item['subtotal'],
                        'created_at' => now(),
                    ]);
                }

                $existingJadwal->update([
                    'harga_disepakati' => $totalHarga,
                ]);

                if ($previousHarga !== (float) $totalHarga) {
                    Transaksi::where('jadwal_id', $existingJadwal->id)
                        ->where('status', 'pending')
                        ->update(['snap_token' => null]);
                }
            });
        }

        // Hitung sisa waktu pembayaran dalam detik (10 menit batas timeout)
        $sisaDetik = 600;
        if ($existingJadwal) {
            $createdAt = Carbon::parse($existingJadwal->created_at);
            $elapsedSeconds = (int) now()->diffInSeconds($createdAt, false);
            $sisaDetik = max(0, 600 - abs($elapsedSeconds));
        }

        return view('checkout.index', [
            'lapangan' => $details['lapangan'],
            'tanggal' => $data['tanggal'],
            'jamMulai' => $details['mulai']->format('H:i'),
            'jamSelesai' => $details['selesai']->format('H:i'),
            'durasi' => $details['durasi'],
            'hargaPerJam' => $details['hargaPerJam'],
            'hargaLapangan' => $hargaLapangan,
            'totalPerlengkapan' => $totalPerlengkapan,
            'selectedPerlengkapans' => $selectedPerlengkapans,
            'perlengkapanQtyMap' => $perlengkapanQtyMap,
            'totalHarga' => $totalHarga,
            'dpPersen' => 50,
            'nominalDp' => $nominalDp,
            'tipeBayar' => $tipeBayar,
            'nominalBayar' => $nominalBayar,
            'sisaPembayaran' => $sisaPembayaran,
            'persenBayar' => $persenBayar,
            'pelanggan' => $pelanggan,
            'bookingId' => $existingJadwal?->id,
            'jadwalId' => $existingJadwal?->id,
            'sisaDetik' => $sisaDetik,
        ]);
    }

    /**
     * Pastikan pesanan milik pelanggan terdaftar hanya bisa diakses oleh pemilik akun atau staf (kasir/admin).
     * Pesanan tamu walk-in (pelanggan_id kosong) tetap dapat diakses menggunakan tautan pesanan.
     */
    private function authorizeOrderAccess(Request $request, ?Jadwal $jadwal, string $loginMessage): ?\Illuminate\Http\RedirectResponse
    {
        if (! $jadwal || empty($jadwal->pelanggan_id)) {
            return null;
        }

        if (! Auth::check()) {
            $request->session()->put('url.intended', $request->fullUrl());

            return redirect()->route('login')->with('status', $loginMessage);
        }

        $user = Auth::user();
        if ((string) $user->id !== (string) $jadwal->pelanggan_id && ! in_array($user->role, ['admin', 'kasir'], true)) {
            abort(403, 'Anda tidak memiliki akses untuk melihat pesanan ini.');
        }

        return null;
    }

    /**
     * Polling status pembayaran transaksi untuk auto-redirect.
     */
    public function status(string $orderId): JsonResponse
    {
        return $this->checkStatus($orderId);
    }

    public function checkStatus(string $orderId): JsonResponse
    {
        $query = Transaksi::with('jadwal')
            ->where('order_id', $orderId)
            ->orWhere('referensi_midtrans', $orderId);

        if (Str::isUuid($orderId)) {
            $query->orWhere('id', $orderId);
        }

        $transaksi = $query->first();

        if (! $transaksi) {
            return response()->json([
                'status' => 'not_found',
                'is_paid' => false,
                'redirect_url' => route('home'),
            ], 404);
        }

        $jadwal = $transaksi->jadwal;
        if ($jadwal && ! empty($jadwal->pelanggan_id)) {
            if (! Auth::check()) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }

            $user = Auth::user();
            if ((string) $user->id !== (string) $jadwal->pelanggan_id && ! in_array($user->role, ['admin', 'kasir'], true)) {
                return response()->json(['message' => 'Anda tidak memiliki akses untuk melihat status pesanan ini.'], 403);
            }
        }

        $isPaid = in_array($transaksi->status, ['berhasil', 'lunas'], true);

        return response()->json([
            'status' => $transaksi->status,
            'is_paid' => $isPaid,
            'redirect_url' => route('checkout.success', ['orderId' => $transaksi->order_id ?: $orderId]),
        ]);
    }

    /**
     * Halaman Sukses & E-Tiket Masuk (terproteksi akun pemilik untuk pelanggan terdaftar; tamu walk-in tetap didukung).
     */
    public function success(Request $request, string $orderId, PaymentService $paymentService): View|\Illuminate\Http\RedirectResponse
    {
        $query = Transaksi::with(['jadwal.lapangan', 'jadwal.pelanggan', 'jadwal.detailSewaPerlengkapans'])
            ->where('order_id', $orderId)
            ->orWhere('referensi_midtrans', $orderId);

        if (Str::isUuid($orderId)) {
            $query->orWhere('id', $orderId);
        }

        $transaksi = $query->firstOrFail();

        if ($redirect = $this->authorizeOrderAccess($request, $transaksi->jadwal, 'Silakan masuk menggunakan akun pemilik pesanan untuk melihat status pembayaran dan E-Tiket.')) {
            return $redirect;
        }

        // Sinkronisasi status pembayaran dengan Midtrans jika masih pending
        if ($transaksi->status === 'pending') {
            $paymentService->syncStatus($transaksi);
            $transaksi->refresh();
        }

        // Jika transaksi masih pending atau belum berhasil dibayar, jangan terbitkan e-tiket!
        if ($transaksi->status === 'pending' || $transaksi->status === 'menunggu_pembayaran') {
            return redirect()->route('pelanggan.riwayat')
                ->with('info', 'Pembayaran untuk pesanan ' . $transaksi->order_id . ' masih berstatus pending. Silakan selesaikan pembayaran sesuai instruksi.');
        }

        if ($transaksi->status === 'gagal' || $transaksi->status === 'dibatalkan') {
            return redirect()->route('pelanggan.riwayat')
                ->with('error', 'Pembayaran untuk pesanan ' . $transaksi->order_id . ' telah kedaluwarsa atau dibatalkan.');
        }

        $jadwal = $transaksi->jadwal;

        // Pastikan kode_qr dan token_manual terisi
        if ($jadwal) {
            $dirty = false;
            if (empty($jadwal->kode_qr)) {
                $jadwal->kode_qr = 'LPNG-QR-'.strtoupper(Str::random(12)).'-'.time();
                $dirty = true;
            }
            if (empty($jadwal->token_manual) || !preg_match('/^[A-Z0-9]{6}$/', $jadwal->token_manual)) {
                do {
                    $token = strtoupper(Str::random(6));
                } while (Jadwal::where('token_manual', $token)->where('id', '!=', $jadwal->id)->exists());

                $jadwal->token_manual = $token;
                $dirty = true;
            }
            if ($dirty) {
                $jadwal->save();
            }
        }

        // Tentukan nama & nomor WhatsApp pemesan
        $namaPemesan = $jadwal?->nama_tamu ?: ($jadwal?->pelanggan?->nama ?? 'Tamu Lapangan');
        $noHpPemesan = $jadwal?->no_wa_tamu ?: ($jadwal?->pelanggan?->no_hp ?? '');

        $totalHarga = (float) ($jadwal?->harga_disepakati ?? 0);
        $totalPerlengkapan = (float) ($jadwal?->detailSewaPerlengkapans?->sum('subtotal') ?? 0);
        $hargaLapangan = max(0, $totalHarga - $totalPerlengkapan);
        $nominalTerbayar = (float) $transaksi->jumlah;
        $isFull = ($transaksi->jenis === 'full' || $nominalTerbayar >= $totalHarga);
        $sisaBayar = max(0, $totalHarga - $nominalTerbayar);

        return view('checkout.success', compact(
            'transaksi',
            'jadwal',
            'namaPemesan',
            'noHpPemesan',
            'hargaLapangan',
            'totalPerlengkapan',
            'totalHarga',
            'nominalTerbayar',
            'isFull',
            'sisaBayar'
        ));
    }

    /**
     * Unduh e-tiket PDF untuk pesanan sukses checkout.
     */
    public function downloadTiketPdf(Request $request, string $orderId)
    {
        $query = Transaksi::with(['jadwal.lapangan', 'jadwal.pelanggan', 'jadwal.detailSewaPerlengkapans', 'jadwal.transaksis'])
            ->where('order_id', $orderId)
            ->orWhere('referensi_midtrans', $orderId);

        if (Str::isUuid($orderId)) {
            $query->orWhere('id', $orderId);
        }

        $transaksi = $query->firstOrFail();
        $jadwal = $transaksi->jadwal;

        if (! $jadwal) {
            abort(404, 'Data reservasi untuk pesanan ini tidak ditemukan.');
        }

        if ($redirect = $this->authorizeOrderAccess($request, $jadwal, 'Silakan masuk menggunakan akun pemilik pesanan untuk mengunduh E-Tiket.')) {
            return $redirect;
        }

        // Pastikan kode_qr dan token_manual terisi
        $dirty = false;
        if (empty($jadwal->kode_qr)) {
            $jadwal->kode_qr = 'LPNG-QR-'.strtoupper(Str::random(12)).'-'.time();
            $dirty = true;
        }
        if (empty($jadwal->token_manual) || !preg_match('/^[A-Z0-9]{6}$/', $jadwal->token_manual)) {
            do {
                $token = strtoupper(Str::random(6));
            } while (Jadwal::where('token_manual', $token)->where('id', '!=', $jadwal->id)->exists());

            $jadwal->token_manual = $token;
            $dirty = true;
        }
        if ($dirty) {
            $jadwal->save();
        }

        $namaPemesan = $jadwal->nama_tamu ?: ($jadwal->pelanggan?->nama ?? 'Tamu Lapangan');
        $noHpPemesan = $jadwal->no_wa_tamu ?: ($jadwal->pelanggan?->no_hp ?? '');
        $emailPemesan = $jadwal->email_tamu ?: ($jadwal->pelanggan?->email ?? '-');

        $totalPerlengkapan = (float) $jadwal->detailSewaPerlengkapans->sum('subtotal');
        $hargaDisepakati = (float) ($jadwal->harga_disepakati ?? 0);
        $biayaSewa = max(0, $hargaDisepakati - $totalPerlengkapan);
        $biayaLayanan = (float) ($jadwal->biaya_layanan ?? 0);
        $totalTagihan = $hargaDisepakati + $biayaLayanan;

        $nominalTerbayar = (float) $jadwal->transaksis->where('status', 'berhasil')->sum('jumlah');
        if ($nominalTerbayar <= 0) {
            $nominalTerbayar = (float) $transaksi->jumlah;
        }
        $sisaTagihan = max(0, $totalTagihan - $nominalTerbayar);
        $isLunas = ($sisaTagihan <= 0 || in_array($jadwal->status_pembayaran, ['lunas_online', 'lunas_kasir', 'lunas']));

        $qrPayload = $jadwal->kode_qr ?: ($jadwal->token_manual ?: ('LPNG-' . $jadwal->id));
        $qrSvg = (string) QrCode::size(155)->margin(0)->errorCorrection('M')->generate($qrPayload);
        $qrBase64 = base64_encode($qrSvg);
        $tokenManual = $jadwal->token_manual ?: strtoupper(substr($jadwal->id, 0, 6));

        $data = compact(
            'jadwal',
            'namaPemesan',
            'noHpPemesan',
            'emailPemesan',
            'biayaSewa',
            'biayaLayanan',
            'totalPerlengkapan',
            'totalTagihan',
            'nominalTerbayar',
            'sisaTagihan',
            'isLunas',
            'qrBase64',
            'tokenManual'
        );

        $pdf = Pdf::loadView('Pelanggan.tiket_pdf', $data)
            ->setPaper('a4', 'portrait')
            ->setOptions([
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => true,
                'defaultFont' => 'Helvetica',
            ]);

        $safeKode = preg_replace('/[^A-Za-z0-9_-]/', '_', $tokenManual);
        $filename = "E-Tiket_LapangIn_{$safeKode}.pdf";

        if ($request->query('stream') == '1') {
            return $pdf->stream($filename);
        }

        return $pdf->download($filename);
    }

    /**
     * Proses pembuatan pesanan dan generate Snap Token Midtrans.
     */
    public function pay(Request $request, PaymentService $paymentService): JsonResponse
    {
        Jadwal::autoCancelExpiredPendingBookings();

        // 1. Pemesanan online hanya dapat dilakukan oleh pengguna yang telah login / memiliki akun
        if (! Auth::check()) {
            return response()->json([
                'status' => 'unauthenticated',
                'message' => 'Pemesanan online hanya dapat dilakukan oleh pelanggan yang memiliki akun. Silakan daftar atau masuk terlebih dahulu.',
                'redirect_url' => route('register'),
            ], 401);
        }

        $user = Auth::user();

        // 2. Validasi batas horizon booking (maks. H+30) & slot waktu hari ini
        $now = Carbon::now('Asia/Jakarta');
        $todayWib = $now->toDateString();
        $maxBookingDate = Jadwal::maxBookingDateWib();

        if ($request->filled('tanggal')) {
            $reqTanggal = (string) $request->input('tanggal');
            if ($reqTanggal > $maxBookingDate) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Pemesanan lapangan hanya dapat dilakukan maksimal ' . Jadwal::MAX_BOOKING_DAYS_AHEAD . ' hari ke depan.',
                ], 422);
            }

            if ($request->filled('jam_mulai')) {
                $reqJamMulai = substr((string) $request->input('jam_mulai'), 0, 5);
                $isToday = $reqTanggal === $todayWib;
                $currentTime = $now->format('H:i');

                if ($reqTanggal < $todayWib || ($isToday && $reqJamMulai <= $currentTime)) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Jam sewa yang dipilih sudah lewat dari waktu saat ini.',
                    ], 422);
                }
            }
        }

        $tipeBayar = $request->input('tipe_bayar', 'dp');
        if (! in_array($tipeBayar, ['dp', 'full'], true)) {
            $tipeBayar = 'dp';
        }

        // Metode pembayaran spesifik (opsional dari UI direct payment)
        $metodeBayar = $request->input('metode_bayar');
        $channelPayments = match ($metodeBayar) {
            'qris' => ['other_qris', 'gopay', 'shopeepay'],
            'gopay' => ['gopay'],
            'shopeepay' => ['shopeepay'],
            'bca_va' => ['bca_va'],
            'bni_va' => ['bni_va'],
            'bri_va' => ['bri_va'],
            'mandiri_va' => ['echannel'],
            'permata_va' => ['permata_va'],
            'cimb_va' => ['cimb_va'],
            'danamon_va' => ['danamon_va'],
            'bsi_va' => ['other_va'],
            'seabank_va' => ['other_va'],
            'saqu_va' => ['other_va'],
            'other_va' => ['other_va'],
            'indomaret' => ['indomaret'],
            'alfamart' => ['alfamart'],
            'credit_card' => ['credit_card'],
            default => []
        };

        // Jika request membawa jadwal_id atau booking_id
        if ($request->filled('jadwal_id') || $request->filled('booking_id')) {
            $jadwalId = (string) ($request->input('jadwal_id') ?: $request->input('booking_id'));

            if (! Str::isUuid($jadwalId)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Pesanan tidak ditemukan.',
                ], 404);
            }

            $jadwal = Jadwal::with(['lapangan', 'detailSewaPerlengkapans'])->find($jadwalId);

            if (! $jadwal) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Pesanan tidak ditemukan.',
                ], 404);
            }

            if (empty($jadwal->pelanggan_id) || (string) $jadwal->pelanggan_id !== (string) $user->id) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Anda tidak memiliki akses ke pesanan ini.',
                ], 403);
            }

            // Periksa apakah batas waktu 10 menit telah kedaluwarsa
            $createdAt = Carbon::parse($jadwal->created_at);
            if ($jadwal->status === 'dibatalkan' || ($jadwal->status === 'pending' && $jadwal->status_pembayaran === 'belum_bayar' && $createdAt->lte(now()->subMinutes(10)))) {
                $jadwal->update(['status' => 'dibatalkan']);
                return response()->json([
                    'status' => 'error',
                    'message' => 'Batas waktu pembayaran 10 menit telah kedaluwarsa. Jadwal telah dibatalkan otomatis.',
                ], 422);
            }

            if ($jadwal->status !== 'pending' || $jadwal->status_pembayaran !== 'belum_bayar') {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Pesanan ini sudah diproses dan tidak memerlukan pembayaran ulang.',
                ], 422);
            }

            // Jika payload menyertakan perlengkapan pada jadwal pending yang belum bayar, sinkronkan
            if ($request->has('perlengkapan')) {
                $existingEquipSum = (float) $jadwal->detailSewaPerlengkapans->sum('subtotal');
                $baseCourtPrice = max(0, (float) $jadwal->harga_disepakati - $existingEquipSum);
                $resolvedEquip = $this->resolveSelectedPerlengkapans(
                    (string) $jadwal->lapangan_id,
                    (array) $request->input('perlengkapan', [])
                );

                DB::transaction(function () use ($jadwal, $baseCourtPrice, $resolvedEquip) {
                    $jadwal->detailSewaPerlengkapans()->delete();
                    foreach ($resolvedEquip['items'] as $item) {
                        $jadwal->detailSewaPerlengkapans()->create([
                            'nama_perlengkapan' => $item['nama_perlengkapan'],
                            'jumlah' => $item['jumlah'],
                            'harga_satuan' => $item['harga_satuan'],
                            'subtotal' => $item['subtotal'],
                            'created_at' => now(),
                        ]);
                    }
                    $jadwal->update([
                        'harga_disepakati' => $baseCourtPrice + $resolvedEquip['total'],
                    ]);
                });

                $jadwal->load('detailSewaPerlengkapans');
            }

            $totalHarga = (float) $jadwal->harga_disepakati;
            $nominalBayar = ($tipeBayar === 'full') ? $totalHarga : round($totalHarga * 0.5);

            $transaksi = Transaksi::where('jadwal_id', $jadwal->id)
                ->where('jenis', $tipeBayar)
                ->where('status', 'pending')
                ->first();

            if (! $transaksi) {
                $orderId = 'LPNG-'.date('Ymd').'-'.strtoupper(Str::random(6));
                $transaksi = Transaksi::create([
                    'jadwal_id' => $jadwal->id,
                    'jenis' => $tipeBayar,
                    'jumlah' => $nominalBayar,
                    'metode' => 'online',
                    'status' => 'pending',
                    'order_id' => $orderId,
                    'referensi_midtrans' => $orderId,
                ]);
            } elseif ((float) $transaksi->jumlah !== (float) $nominalBayar) {
                $transaksi->update([
                    'jumlah' => $nominalBayar,
                    'snap_token' => null,
                ]);
            }

            $itemDetails = $this->buildMidtransItemDetails($jadwal, $transaksi, $tipeBayar, (int) $nominalBayar);

            // Jika request menentukan metode pembayaran tertentu atau ada transaksi dengan payment_type berbeda,
            // generate ulang order_id baru agar Midtrans merilis VA / payment channel sebelumnya.
            $forceNewToken = false;
            if (! empty($metodeBayar)) {
                if ($transaksi->payment_type !== $metodeBayar || ! empty($transaksi->snap_token)) {
                    $forceNewToken = true;
                }
                $transaksi->payment_type = $metodeBayar;
            }

            try {
                $snapToken = $paymentService->createSnapToken($transaksi, $user, $itemDetails, $channelPayments, $forceNewToken);
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error('Midtrans createSnapToken error: ' . $e->getMessage(), [
                    'order_id' => $transaksi->order_id,
                    'exception' => $e,
                ]);

                return response()->json([
                    'status' => 'error',
                    'message' => 'Layanan pembayaran sedang mengalami kendala. Silakan coba beberapa saat lagi.',
                ], 422);
            }

            $createdAtPay = Carbon::parse($jadwal->created_at);
            $sisaDetikPay = max(0, 600 - abs((int) now()->diffInSeconds($createdAtPay, false)));

            return response()->json([
                'status' => 'success',
                'snap_token' => $snapToken,
                'order_id' => $transaksi->order_id,
                'jadwal_id' => $jadwal->id,
                'sisa_detik' => $sisaDetikPay,
            ]);
        }

        $data = $request->validate([
            'lapangan_id' => 'required|uuid|exists:lapangans,id',
            'tanggal' => ['required', 'date', 'after_or_equal:' . $todayWib, 'before_or_equal:' . $maxBookingDate],
            'jam_mulai' => 'required|date_format:H:i',
            'durasi' => 'required|integer|min:1|max:4',
            'tipe_bayar' => 'nullable|string|in:dp,full',
            'perlengkapan' => 'nullable|array',
            'perlengkapan.*' => 'nullable|integer|min:0|max:10',
        ], [
            'tanggal.before_or_equal' => 'Pemesanan lapangan hanya dapat dilakukan maksimal ' . Jadwal::MAX_BOOKING_DAYS_AHEAD . ' hari ke depan.',
            'perlengkapan.*.max' => 'Jumlah perlengkapan maksimal 10 per sesi pemesanan.',
        ]);

        $tipeBayar = $data['tipe_bayar'] ?? $tipeBayar;

        $details = $this->calculateBooking(
            $data['lapangan_id'],
            $data['tanggal'],
            $data['jam_mulai'],
            (int) $data['durasi'],
            $user?->id
        );

        $resolvedEquip = $this->resolveSelectedPerlengkapans(
            (string) $details['lapangan']->id,
            (array) ($data['perlengkapan'] ?? [])
        );

        $totalHarga = (float) $details['totalHarga'] + $resolvedEquip['total'];
        $nominalBayar = ($tipeBayar === 'full') ? (float) $totalHarga : round($totalHarga * 0.5);

        $selesaiFormatted = ($details['selesai']->format('H:i:s') === '00:00:00') ? '24:00:00' : $details['selesai']->format('H:i:s');

        // Ambil atau buat booking jadwal yang belum dibayar oleh pengguna ini
        $jadwal = Jadwal::with('detailSewaPerlengkapans')
            ->where('lapangan_id', $details['lapangan']->id)
            ->where('pelanggan_id', $user->id)
            ->whereDate('tanggal', $data['tanggal'])
            ->where('jam_mulai', $details['mulai']->format('H:i:s'))
            ->where(function ($q) use ($selesaiFormatted) {
                $q->where('jam_selesai', $selesaiFormatted)
                  ->orWhere('jam_selesai', '00:00:00');
            })
            ->where('status', 'pending')
            ->first();

        if (! $jadwal) {
            // Batalkan sesi pending belum bayar dari pengguna lain pada slot yang sama jika ada
            $unpaidOther = Jadwal::where('lapangan_id', $details['lapangan']->id)
                ->whereDate('tanggal', $data['tanggal'])
                ->where('jam_mulai', $details['mulai']->format('H:i:s'))
                ->where(function ($q) use ($selesaiFormatted) {
                    $q->where('jam_selesai', $selesaiFormatted)
                      ->orWhere('jam_selesai', '00:00:00');
                })
                ->where('status', 'pending')
                ->where('status_pembayaran', 'belum_bayar')
                ->first();

            if ($unpaidOther) {
                $unpaidOther->update(['status' => 'dibatalkan']);
                Transaksi::where('jadwal_id', $unpaidOther->id)
                    ->where('status', 'pending')
                    ->update(['status' => 'gagal']);
            }

            $jadwal = DB::transaction(function () use ($details, $user, $data, $selesaiFormatted, $totalHarga, $resolvedEquip) {
                $created = Jadwal::create([
                    'lapangan_id' => $details['lapangan']->id,
                    'pelanggan_id' => $user->id,
                    'nama_tamu' => $user->nama,
                    'no_wa_tamu' => $user->no_hp,
                    'tanggal' => $data['tanggal'],
                    'jam_mulai' => $details['mulai']->format('H:i:s'),
                    'jam_selesai' => $selesaiFormatted,
                    'harga_disepakati' => $totalHarga,
                    'biaya_layanan' => 0,
                    'status_pembayaran' => 'belum_bayar',
                    'status' => 'pending',
                    'created_at' => now(),
                ]);

                foreach ($resolvedEquip['items'] as $item) {
                    $created->detailSewaPerlengkapans()->create([
                        'nama_perlengkapan' => $item['nama_perlengkapan'],
                        'jumlah' => $item['jumlah'],
                        'harga_satuan' => $item['harga_satuan'],
                        'subtotal' => $item['subtotal'],
                        'created_at' => now(),
                    ]);
                }

                return $created;
            });

            BatalBookingOtomatis::dispatch($jadwal->id)->delay(now()->addMinutes(10));
        } elseif ($request->has('perlengkapan') && $jadwal->status_pembayaran === 'belum_bayar') {
            DB::transaction(function () use ($jadwal, $totalHarga, $resolvedEquip) {
                $jadwal->detailSewaPerlengkapans()->delete();
                foreach ($resolvedEquip['items'] as $item) {
                    $jadwal->detailSewaPerlengkapans()->create([
                        'nama_perlengkapan' => $item['nama_perlengkapan'],
                        'jumlah' => $item['jumlah'],
                        'harga_satuan' => $item['harga_satuan'],
                        'subtotal' => $item['subtotal'],
                        'created_at' => now(),
                    ]);
                }
                $jadwal->update(['harga_disepakati' => $totalHarga]);
            });
        } else {
            // Gunakan harga_disepakati tersimpan (termasuk add-on perlengkapan jika ada)
            $totalHarga = (float) $jadwal->harga_disepakati;
            $nominalBayar = ($tipeBayar === 'full') ? (float) $totalHarga : round($totalHarga * 0.5);
        }

        $jadwal->load(['lapangan', 'detailSewaPerlengkapans']);

        // Ambil atau buat transaksi sesuai tipe bayar
        $transaksi = Transaksi::where('jadwal_id', $jadwal->id)
            ->where('jenis', $tipeBayar)
            ->where('status', 'pending')
            ->first();

        if (! $transaksi) {
            $orderId = 'LPNG-'.date('Ymd').'-'.strtoupper(Str::random(6));
            $transaksi = Transaksi::create([
                'jadwal_id' => $jadwal->id,
                'jenis' => $tipeBayar,
                'jumlah' => $nominalBayar,
                'metode' => 'online',
                'status' => 'pending',
                'order_id' => $orderId,
                'referensi_midtrans' => $orderId,
            ]);
        } elseif ((float) $transaksi->jumlah !== (float) $nominalBayar) {
            $transaksi->update([
                'jumlah' => $nominalBayar,
                'snap_token' => null,
            ]);
        }

        $itemDetails = $this->buildMidtransItemDetails($jadwal, $transaksi, $tipeBayar, (int) $nominalBayar, (int) $data['durasi']);

        // Jika request menentukan metode pembayaran tertentu atau ada transaksi dengan payment_type berbeda,
        // generate ulang order_id baru agar Midtrans merilis VA / payment channel sebelumnya.
        $forceNewToken = false;
        if (! empty($metodeBayar)) {
            if ($transaksi->payment_type !== $metodeBayar || ! empty($transaksi->snap_token)) {
                $forceNewToken = true;
            }
            $transaksi->payment_type = $metodeBayar;
        }

        try {
            $snapToken = $paymentService->createSnapToken($transaksi, $user, $itemDetails, $channelPayments, $forceNewToken);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Midtrans createSnapToken error: ' . $e->getMessage(), [
                'order_id' => $transaksi->order_id,
                'exception' => $e,
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Layanan pembayaran sedang mengalami kendala. Silakan coba beberapa saat lagi.',
            ], 422);
        }

        $createdAtPay = Carbon::parse($jadwal->created_at);
        $sisaDetikPay = max(0, 600 - abs((int) now()->diffInSeconds($createdAtPay, false)));

        return response()->json([
            'status' => 'success',
            'snap_token' => $snapToken,
            'order_id' => $transaksi->order_id,
            'jadwal_id' => $jadwal->id,
            'sisa_detik' => $sisaDetikPay,
        ]);
    }

    /**
     * Batalkan slot reservasi secara otomatis saat batas waktu 10 menit habis.
     */
    public function expire(string $id): JsonResponse
    {
        if (! Auth::check()) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        if (! Str::isUuid($id)) {
            return response()->json(['message' => 'Reservasi tidak ditemukan.'], 404);
        }

        $jadwal = Jadwal::find($id);

        if (! $jadwal) {
            return response()->json(['message' => 'Reservasi tidak ditemukan.'], 404);
        }

        $user = Auth::user();
        $isOwner = ! empty($jadwal->pelanggan_id) && (string) $jadwal->pelanggan_id === (string) $user->id;
        $isStaff = in_array($user->role, ['admin', 'kasir'], true);

        if (! $isOwner && ! $isStaff) {
            return response()->json(['message' => 'Anda tidak memiliki akses untuk membatalkan reservasi ini.'], 403);
        }

        if ($jadwal->status === 'pending' && $jadwal->status_pembayaran === 'belum_bayar') {
            $jadwal->update([
                'status' => 'dibatalkan',
            ]);

            Transaksi::where('jadwal_id', $jadwal->id)
                ->where('status', 'pending')
                ->update([
                    'status' => 'gagal',
                ]);
        }

        return response()->json([
            'status' => 'cancelled',
            'message' => 'Slot reservasi telah dibatalkan otomatis karena batas waktu 10 menit telah habis.',
        ]);
    }

    /**
     * Hitung harga dan validasi ketersediaan interval slot booking.
     */
    protected function calculateBooking(
        string $lapanganId,
        string $tanggal,
        string $jamMulai,
        int $durasi,
        ?string $currentUserId = null
    ): array {
        Jadwal::autoCancelExpiredPendingBookings();

        $lapangan = Lapangan::with('hargaMasters')->where('is_active', true)->findOrFail($lapanganId);

        $hargaKhususAktif = HargaKhusus::query()
            ->where('lapangan_id', $lapangan->id)
            ->whereDate('tanggal', $tanggal)
            ->where('is_active', true)
            ->orderBy('jam_mulai')
            ->get();

        $baseDate = Carbon::parse($tanggal)->startOfDay();
        $jamBuka = $baseDate->copy()->setTimeFromTimeString(substr($lapangan->jam_buka, 0, 5));
        $jamTutupStr = substr($lapangan->jam_tutup, 0, 5);
        $jamTutup = ($jamTutupStr === '24:00' || $jamTutupStr === '00:00')
            ? $baseDate->copy()->addDay()->startOfDay()
            : $baseDate->copy()->setTimeFromTimeString($jamTutupStr);

        $mulai = $baseDate->copy()->setTimeFromTimeString($jamMulai);
        $selesai = $mulai->copy()->addHours($durasi);

        // Validasi interval berada dalam jam operasional
        if ($mulai->lt($jamBuka) || $selesai->gt($jamTutup)) {
            abort(422, 'Interval jadwal yang dipilih berada di luar jam operasional lapangan.');
        }

        // Validasi slot tidak tumpang tindih dengan jadwal aktif lain
        $isOccupied = Jadwal::where('lapangan_id', $lapangan->id)
            ->whereDate('tanggal', $tanggal)
            ->whereNotIn('status', ['dibatalkan', 'cancelled', 'rejected'])
            ->get()
            ->contains(function ($jadwal) use ($baseDate, $mulai, $selesai, $currentUserId) {
                // Jadwal pending yang belum dibayar diperiksa batas waktu 10 menitnya
                if ($jadwal->status === 'pending' && $jadwal->status_pembayaran === 'belum_bayar') {
                    $jadwalCreatedAt = Carbon::parse($jadwal->created_at);
                    if ($jadwalCreatedAt->lte(now()->subMinutes(10))) {
                        $jadwal->update(['status' => 'dibatalkan']);
                        return false;
                    }
                }

                // Jangan bentrok dengan jadwal pending milik user yang sama yang sedang diproses
                if (
                    $currentUserId
                    && (string) $jadwal->pelanggan_id === (string) $currentUserId
                    && in_array($jadwal->status, ['pending', 'menunggu_pembayaran'], true)
                ) {
                    $jMulaiCheck = $baseDate->copy()->setTimeFromTimeString(substr($jadwal->jam_mulai, 0, 5));
                    $jSelesaiStrCheck = substr($jadwal->jam_selesai, 0, 5);
                    $jSelesaiCheck = ($jSelesaiStrCheck === '24:00' || $jSelesaiStrCheck === '00:00')
                        ? $baseDate->copy()->addDay()->startOfDay()
                        : $baseDate->copy()->setTimeFromTimeString($jSelesaiStrCheck);

                    if ($mulai->eq($jMulaiCheck) && $selesai->eq($jSelesaiCheck)) {
                        return false;
                    }
                }

                $jMulai = $baseDate->copy()->setTimeFromTimeString(substr($jadwal->jam_mulai, 0, 5));
                $jSelesaiStr = substr($jadwal->jam_selesai, 0, 5);
                $jSelesai = ($jSelesaiStr === '24:00' || $jSelesaiStr === '00:00')
                    ? $baseDate->copy()->addDay()->startOfDay()
                    : $baseDate->copy()->setTimeFromTimeString($jSelesaiStr);

                return $mulai->lt($jSelesai) && $selesai->gt($jMulai);
            });

        if ($isOccupied) {
            abort(422, 'Slot jadwal yang dipilih telah terisi atau tidak tersedia.');
        }

        $dayOfWeek = Carbon::parse($tanggal)->dayOfWeek;
        $isWeekend = in_array($dayOfWeek, [0, 6], true);
        $jenisHari = $isWeekend ? 'weekend' : 'weekday';

        // Cek master harga bertanggal khusus (baca raw YYYY-MM-DD agar kebal timezone shift)
        $hargaMasterKhusus = $lapangan->hargaMasters->filter(function ($hm) use ($tanggal) {
            $rawTanggal = $hm->getRawOriginal('tanggal_khusus');
            if (empty($rawTanggal) && empty($hm->tanggal_khusus)) {
                return false;
            }
            if (is_string($rawTanggal) && preg_match('/^\d{4}-\d{2}-\d{2}/', $rawTanggal)) {
                $tglStr = substr($rawTanggal, 0, 10);
            } elseif ($hm->tanggal_khusus instanceof Carbon) {
                $tglStr = $hm->tanggal_khusus->copy()->timezone('Asia/Jakarta')->toDateString();
            } else {
                $tglStr = substr((string) $hm->tanggal_khusus, 0, 10);
            }

            return $tglStr === $tanggal;
        });

        $totalHarga = 0;
        $hourlyRates = [];

        for ($i = 0; $i < $durasi; $i++) {
            $slotStart = $mulai->copy()->addHours($i);
            $slotEnd = $slotStart->copy()->addHour();

            // Prioritas 1: Cek harga khusus aktif dari tabel harga_khusus
            $customPrice = $hargaKhususAktif->first(
                function ($hk) use ($baseDate, $slotStart, $slotEnd) {
                    $hkMulai = $baseDate->copy()->setTimeFromTimeString(
                        substr($hk->jam_mulai, 0, 5)
                    );

                    $hkSelesaiStr = substr($hk->jam_selesai, 0, 5);
                    $hkSelesai = in_array($hkSelesaiStr, ['24:00', '00:00', '23:59'], true)
                        ? $baseDate->copy()->addDay()->startOfDay()
                        : $baseDate->copy()->setTimeFromTimeString($hkSelesaiStr);

                    return $slotStart->gte($hkMulai)
                        && $slotEnd->lte($hkSelesai);
                }
            );

            // Prioritas 2: Cek master tarif tanggal khusus (harga_masters.tanggal_khusus)
            $masterKhusus = null;
            if (! $customPrice && $hargaMasterKhusus->isNotEmpty()) {
                $masterKhusus = $hargaMasterKhusus->first(
                    function ($hm) use ($baseDate, $slotStart, $slotEnd) {
                        $matchesStart = true;
                        if (! empty($hm->jam_mulai)) {
                            $hmMulai = $baseDate->copy()->setTimeFromTimeString(substr($hm->jam_mulai, 0, 5));
                            $matchesStart = $slotStart->gte($hmMulai);
                        }

                        $matchesEnd = true;
                        if (! empty($hm->jam_selesai)) {
                            $hmSelesaiStr = substr($hm->jam_selesai, 0, 5);
                            $hmSelesai = in_array($hmSelesaiStr, ['24:00', '00:00', '23:59'], true)
                                ? $baseDate->copy()->addDay()->startOfDay()
                                : $baseDate->copy()->setTimeFromTimeString($hmSelesaiStr);
                            $matchesEnd = $slotEnd->lte($hmSelesai);
                        }

                        return $matchesStart && $matchesEnd;
                    }
                );
            }

            if ($customPrice) {
                $rate = (float) $customPrice->harga;
            } elseif ($masterKhusus) {
                $rate = (float) $masterKhusus->harga;
            } else {
                // Prioritas 3: harga master reguler weekday/weekend.
                $defaultPrice = $lapangan->hargaMasters
                    ->filter(function ($hm) use ($jenisHari) {
                        return $hm->tanggal_khusus === null && $hm->jenis_hari === $jenisHari;
                    })
                    ->sortByDesc(function ($hm) {
                        return $hm->jam_mulai ?: '00:00:00';
                    })
                    ->first(function ($hm) use ($baseDate, $slotStart, $slotEnd) {
                        $matchesStart = true;
                        if (! empty($hm->jam_mulai)) {
                            $hmMulai = $baseDate->copy()->setTimeFromTimeString(
                                substr($hm->jam_mulai, 0, 5)
                            );
                            $matchesStart = $slotStart->gte($hmMulai);
                        }

                        $matchesEnd = true;
                        if (! empty($hm->jam_selesai)) {
                            $hmSelesaiStr = substr($hm->jam_selesai, 0, 5);
                            $hmSelesai = in_array($hmSelesaiStr, ['24:00', '00:00', '23:59'], true)
                                ? $baseDate->copy()->addDay()->startOfDay()
                                : $baseDate->copy()->setTimeFromTimeString($hmSelesaiStr);
                            $matchesEnd = $slotEnd->lte($hmSelesai);
                        }

                        return $matchesStart && $matchesEnd;
                    });

                if (! $defaultPrice) {
                    $defaultPrice = $lapangan->hargaMasters
                        ->whereNull('tanggal_khusus')
                        ->where('jenis_hari', $jenisHari)
                        ->first();
                }

                $rate = (float) ($defaultPrice?->harga ?? 150000);
            }

            $hourlyRates[] = $rate;
            $totalHarga += $rate;
        }

        $hargaPerJam = $durasi > 0 ? ($totalHarga / $durasi) : 0;
        $dpPersen = 50;
        $nominalDp = round($totalHarga * $dpPersen / 100);
        $sisaPembayaran = $totalHarga - $nominalDp;

        return [
            'lapangan' => $lapangan,
            'mulai' => $mulai,
            'selesai' => $selesai,
            'durasi' => $durasi,
            'totalHarga' => $totalHarga,
            'hargaPerJam' => $hargaPerJam,
            'dpPersen' => $dpPersen,
            'nominalDp' => $nominalDp,
            'sisaPembayaran' => $sisaPembayaran,
            'hourlyRates' => $hourlyRates,
        ];
    }

    /**
     * Validasi & hitung total biaya perlengkapan tambahan (add-on) dari database.
     */
    protected function resolveSelectedPerlengkapans(string $lapanganId, array $rawPerlengkapan): array
    {
        $qtyMap = collect($rawPerlengkapan)
            ->map(fn ($qty) => max(0, min(10, (int) ($qty ?? 0))))
            ->filter(fn ($qty) => $qty > 0);

        if ($qtyMap->isEmpty()) {
            return [
                'items' => [],
                'qty_map' => [],
                'total' => 0.0,
            ];
        }

        $perlengkapans = Perlengkapan::where('is_active', true)
            ->whereIn('id', $qtyMap->keys()->all())
            ->where(function ($q) use ($lapanganId) {
                $q->whereHas('lapangans', fn ($l) => $l->where('lapangan_id', $lapanganId))
                  ->orDoesntHave('lapangans');
            })
            ->get()
            ->keyBy('id');

        $items = [];
        $cleanQtyMap = [];
        $total = 0.0;

        foreach ($qtyMap as $id => $qty) {
            $item = $perlengkapans->get($id);
            if (! $item) {
                continue;
            }
            $hargaSatuan = (float) $item->harga;
            $subtotal = $hargaSatuan * $qty;
            $items[] = [
                'perlengkapan_id' => (string) $item->id,
                'nama_perlengkapan' => $item->nama,
                'jumlah' => $qty,
                'harga_satuan' => $hargaSatuan,
                'subtotal' => $subtotal,
            ];
            $cleanQtyMap[(string) $item->id] = $qty;
            $total += $subtotal;
        }

        return [
            'items' => $items,
            'qty_map' => $cleanQtyMap,
            'total' => $total,
        ];
    }

    /**
     * Susun item_details Midtrans agar jumlahnya selalu cocok persis dengan gross_amount.
     */
    protected function buildMidtransItemDetails(
        Jadwal $jadwal,
        Transaksi $transaksi,
        string $tipeBayar,
        int $nominalBayar,
        ?int $durasi = null
    ): array {
        $lapanganNama = $jadwal->lapangan?->nama ?? 'Lapangan';
        $durasiSuffix = $durasi ? " ({$durasi} Jam)" : '';
        $addons = $jadwal->detailSewaPerlengkapans ?? collect();

        if ($tipeBayar === 'full' && $addons->isNotEmpty()) {
            $addonTotal = 0;
            $addonItems = [];
            foreach ($addons as $idx => $addon) {
                $unitPrice = (int) round((float) $addon->harga_satuan);
                $qty = (int) $addon->jumlah;
                if ($unitPrice > 0 && $qty > 0) {
                    $addonTotal += ($unitPrice * $qty);
                    $addonItems[] = [
                        'id' => 'addon-' . ($idx + 1),
                        'price' => $unitPrice,
                        'quantity' => $qty,
                        'name' => mb_substr('Sewa ' . $addon->nama_perlengkapan, 0, 50),
                    ];
                }
            }

            $courtAmount = $nominalBayar - $addonTotal;
            if ($courtAmount > 0) {
                return array_merge([
                    [
                        'id' => (string) ($jadwal->lapangan_id ?? $transaksi->order_id),
                        'price' => $courtAmount,
                        'quantity' => 1,
                        'name' => mb_substr('Sewa ' . $lapanganNama . $durasiSuffix, 0, 50),
                    ],
                ], $addonItems);
            }
        }

        $label = $tipeBayar === 'full' ? 'Pelunasan Sewa ' : 'DP 50% Sewa ';
        $addonSuffix = $addons->isNotEmpty() ? ' + Perlengkapan' : '';

        return [
            [
                'id' => (string) ($jadwal->lapangan_id ?? $transaksi->order_id),
                'price' => $nominalBayar,
                'quantity' => 1,
                'name' => mb_substr($label . $lapanganNama . $durasiSuffix . $addonSuffix, 0, 50),
            ],
        ];
    }
}
