<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\Jadwal;
use App\Models\Lapangan;
use App\Models\Reschedule;
use App\Models\Transaksi;
use App\Models\Perlengkapan;
use App\Models\DetailSewaPerlengkapan;
use App\Models\HargaKhusus;
use App\Services\BookingAdjustmentService;
use App\Services\GuestAccountProvisioner;
use App\Services\JadwalService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class KasirController extends Controller
{
    public function index(Request $request): View
    {
        $code = trim((string) ($request->input('code') ?: $request->input('search', '')));

        // Fast-path untuk perpindahan panel detail kasir via AJAX (hanya 1 query by PK)
        if ($request->boolean('panel') && $request->filled('id') && Str::isUuid((string) $request->input('id'))) {
            $activeBooking = Jadwal::with([
                'lapangan',
                'pelanggan',
                'transaksis',
                'detailSewaPerlengkapans',
            ])->find($request->input('id'));

            $totalHarga = $activeBooking ? (float) $activeBooking->harga_disepakati : 0;
            $dpPaid = $activeBooking ? (float) $activeBooking->transaksis->where('status', 'berhasil')->sum('jumlah') : 0;
            $sisaTagihan = max(0, $totalHarga - $dpPaid);
            $perlengkapans = Perlengkapan::where('is_active', true)->orderBy('nama')->get();

            return view('Kasir.index', [
                'lapangans' => collect(),
                'activeBooking' => $activeBooking,
                'totalHarga' => $totalHarga,
                'dpPaid' => $dpPaid,
                'sisaTagihan' => $sisaTagihan,
                'antreanHariIni' => collect(),
                'occupancyRate' => 0,
                'occupiedSlots' => 0,
                'totalCapacitySlots' => 12,
                'code' => $code,
                'searchResults' => collect(),
                'perlengkapans' => $perlengkapans,
            ]);
        }

        $lapangans = Lapangan::all();

        $activeBooking = null;
        $searchResults = collect();

        if (! empty($code)) {
            $lowerCode = strtolower($code);
            $searchResults = Jadwal::with([
                'lapangan',
                'pelanggan',
                'transaksis',
                'detailSewaPerlengkapans',
            ])
                ->where(function ($query) use ($code, $lowerCode) {
                    $query->where('kode_qr', $code)
                        ->orWhere('token_manual', strtoupper($code))
                        ->orWhere('token_manual', $code)
                        ->orWhereRaw('LOWER(nama_tamu) LIKE ?', ["%{$lowerCode}%"])
                        ->orWhere('no_wa_tamu', 'LIKE', "%{$code}%")
                        ->orWhereHas('pelanggan', function ($q) use ($lowerCode, $code) {
                            $q->whereRaw('LOWER(nama) LIKE ?', ["%{$lowerCode}%"])
                              ->orWhere('no_hp', 'LIKE', "%{$code}%")
                              ->orWhereRaw('LOWER(email) LIKE ?', ["%{$lowerCode}%"]);
                        })
                        ->orWhereHas('transaksis', function ($q) use ($lowerCode) {
                            $q->whereRaw('LOWER(order_id) LIKE ?', ["%{$lowerCode}%"])
                              ->orWhereRaw('LOWER(referensi_midtrans) LIKE ?', ["%{$lowerCode}%"]);
                        });

                    if (Str::isUuid($code)) {
                        $query->orWhere('id', $code);
                    }
                })
                ->orderByRaw('created_at DESC NULLS LAST')
                ->orderByDesc('tanggal')
                ->orderByDesc('jam_mulai')
                ->get();

            if ($request->filled('id')) {
                $activeBooking = $searchResults->firstWhere('id', $request->input('id'));
            }

            if (! $activeBooking) {
                $activeBooking = $searchResults->first();
            }
        }

        if (! $activeBooking) {
            $activeBooking = Jadwal::with([
                'lapangan',
                'pelanggan',
                'transaksis',
                'detailSewaPerlengkapans',
            ])
                ->whereDate('tanggal', Carbon::now('Asia/Jakarta')->toDateString())
                ->where('status_pembayaran', '!=', 'lunas_kasir')
                ->orderByRaw('created_at DESC NULLS LAST')
                ->orderByDesc('jam_mulai')
                ->first();

            if (! $activeBooking) {
                $activeBooking = Jadwal::with([
                    'lapangan',
                    'pelanggan',
                    'transaksis',
                    'detailSewaPerlengkapans',
                ])
                    ->orderByRaw('created_at DESC NULLS LAST')
                    ->first();
            }
        }

        $totalHarga = $activeBooking
            ? (float) $activeBooking->harga_disepakati
            : 0;

        $dpPaid = $activeBooking
            ? (float) $activeBooking->transaksis
                ->where('status', 'berhasil')
                ->sum('jumlah')
            : 0;

        $sisaTagihan = max(0, $totalHarga - $dpPaid);

        $todayWibDate = Carbon::now('Asia/Jakarta')->toDateString();

        $antreanHariIni = Jadwal::with([
            'lapangan',
            'pelanggan',
            'transaksis',
        ])
            ->whereDate('tanggal', $todayWibDate)
            ->orderByRaw('created_at DESC NULLS LAST')
            ->orderByDesc('jam_mulai')
            ->get();

        if ($antreanHariIni->isEmpty()) {
            $antreanHariIni = Jadwal::with([
                'lapangan',
                'pelanggan',
                'transaksis',
                'detailSewaPerlengkapans',
            ])
                ->orderByDesc('tanggal')
                ->orderByRaw('created_at DESC NULLS LAST')
                ->take(6)
                ->get();
        }

        $totalCapacitySlots = max(12, $antreanHariIni->count() + 4);
        $occupiedSlots = $antreanHariIni->reject->isCancelled()->count();

        $occupancyRate = round(
            ($occupiedSlots / $totalCapacitySlots) * 100
        );

        // Ambil perlengkapan aktif untuk fitur tambahan saat check-in.
        $perlengkapans = Perlengkapan::where('is_active', true)
            ->orderBy('nama')
            ->get();

        return view('Kasir.index', compact(
            'lapangans',
            'activeBooking',
            'totalHarga',
            'dpPaid',
            'sisaTagihan',
            'antreanHariIni',
            'occupancyRate',
            'occupiedSlots',
            'totalCapacitySlots',
            'code',
            'perlengkapans',
            'searchResults'
        ));
    }

    public function scan(Request $request): View
    {
        $lapangans = Lapangan::all();

        $recentCheckIns = Jadwal::with([
            'lapangan',
            'pelanggan',
        ])
            ->whereNotNull('checked_in_at')
            ->whereDate('checked_in_at', Carbon::now('Asia/Jakarta')->toDateString())
            ->orderByDesc('checked_in_at')
            ->take(6)
            ->get();

        if (view()->exists('kasir.scan')) {
            return view('kasir.scan', compact(
                'lapangans',
                'recentCheckIns'
            ));
        }

        return view('Kasir.scan', compact(
            'lapangans',
            'recentCheckIns'
        ));
    }

    public function lookupTicket(
        Request $request,
        ?string $code = null
    ): JsonResponse {
        try {
            $searchCode = trim(
                (string) ($code ?? $request->input('code', ''))
            );

            if ($searchCode === '') {
                return response()->json([
                    'success' => false,
                    'message' => 'Kode QR atau token manual wajib diisi.',
                ], 400);
            }

            $lowerSearch = strtolower($searchCode);

            $jadwal = Jadwal::with([
                'lapangan',
                'pelanggan',
                'transaksis',
            ])
                ->where(function ($query) use ($searchCode, $lowerSearch) {
                    $query->where('kode_qr', $searchCode)
                        ->orWhere('token_manual', strtoupper($searchCode))
                        ->orWhere('token_manual', $searchCode)
                        ->orWhereRaw('LOWER(nama_tamu) LIKE ?', ["%{$lowerSearch}%"])
                        ->orWhere('no_wa_tamu', 'LIKE', "%{$searchCode}%")
                        ->orWhereHas('pelanggan', function ($q) use ($lowerSearch, $searchCode) {
                            $q->whereRaw('LOWER(nama) LIKE ?', ["%{$lowerSearch}%"])
                              ->orWhere('no_hp', 'LIKE', "%{$searchCode}%")
                              ->orWhereRaw('LOWER(email) LIKE ?', ["%{$lowerSearch}%"]);
                        })
                        ->orWhereHas('transaksis', function ($q) use ($lowerSearch) {
                            $q->whereRaw('LOWER(order_id) LIKE ?', ["%{$lowerSearch}%"])
                              ->orWhereRaw('LOWER(referensi_midtrans) LIKE ?', ["%{$lowerSearch}%"]);
                        });

                    if (Str::isUuid($searchCode)) {
                        $query->orWhere('id', $searchCode);
                    }
                })
                ->orderByRaw('created_at DESC NULLS LAST')
                ->orderByDesc('tanggal')
                ->orderByDesc('jam_mulai')
                ->first();

            if (! $jadwal) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tiket tidak ditemukan. Periksa kode QR atau token manual.',
                ], 404);
            }

            $isCancelled = $jadwal->isCancelled();

            // Tiket dianggap duplikat jika sudah check-in atau status selesai
            $isDuplicate = $jadwal->checked_in_at !== null
                || $jadwal->status === 'selesai';

            $nowWib = Carbon::now('Asia/Jakarta');
            $today = $nowWib->toDateString();
            $tanggalCarbon = $jadwal->tanggal instanceof \Carbon\Carbon
                ? $jadwal->tanggal
                : ($jadwal->tanggal ? \Carbon\Carbon::parse($jadwal->tanggal) : null);

            $isExpired = $tanggalCarbon ? ($tanggalCarbon->toDateString() < $today) : false;

            $allowedPaymentStatuses = [
                'dp_terverifikasi',
                'lunas_online',
                'belum_bayar',
                'lunas_kasir',
            ];

            $isPaymentStatusValid = in_array(
                $jadwal->status_pembayaran,
                $allowedPaymentStatuses,
                true
            );

            $isValid = ! $isCancelled
                && ! $isDuplicate
                && ! $isExpired
                && $isPaymentStatusValid;

            $totalHarga = (float) $jadwal->harga_disepakati;

            $dpPaid = (float) $jadwal->transaksis
                ->where('status', 'berhasil')
                ->sum('jumlah');

            $sisaTagihan = max(0, $totalHarga - $dpPaid);

            if ($isCancelled) {
                $statusLabel = 'Tiket Dibatalkan';
            } elseif ($isDuplicate) {
                $statusLabel = 'Tiket Sudah Digunakan (Duplikat)';
            } elseif ($isExpired) {
                $statusLabel = 'Tiket Kedaluwarsa';
            } elseif (! $isPaymentStatusValid) {
                $statusLabel = 'Status Tiket Tidak Valid';
            } else {
                $statusLabel = 'Tiket Valid';
            }

            return response()->json([
                'success' => true,
                'is_valid' => $isValid,
                'is_cancelled' => $isCancelled,
                'is_duplicate' => $isDuplicate,
                'is_expired' => $isExpired,
                'status_label' => $statusLabel,
                'jadwal' => [
                    'id' => $jadwal->id,
                    'kode_qr' => $jadwal->kode_qr,
                    'token_manual' => $jadwal->token_manual,
                    'nama_penyewa' => $jadwal->pelanggan?->nama
                        ?? $jadwal->nama_tamu
                        ?? 'Penyewa',
                    'no_hp' => $jadwal->pelanggan?->no_hp
                        ?? $jadwal->no_wa_tamu
                        ?? '-',
                    'nama_lapangan' => $jadwal->lapangan?->nama ?? '-',
                    'kategori' => $jadwal->lapangan?->kategori ?? '-',
                    'tanggal' => $tanggalCarbon ? $tanggalCarbon->format('d M Y') : '-',
                    'tanggal_raw' => $tanggalCarbon ? $tanggalCarbon->toDateString() : '-',
                    'jam_mulai' => substr($jadwal->jam_mulai, 0, 5),
                    'jam_selesai' => substr($jadwal->jam_selesai, 0, 5),
                    'total_harga' => $totalHarga,
                    'dp_paid' => $dpPaid,
                    'sisa_tagihan' => $sisaTagihan,
                    'status_pembayaran' => $jadwal->status_pembayaran,
                    'status' => $jadwal->status,
                    'catatan_kasir' => $jadwal->catatan_kasir,
                    'checked_in_at' => $jadwal->checked_in_at,
                ],
                'checkin_url' => route('kasir.checkin', $jadwal->id),
                'detail_url' => route('kasir.index', [
                    'code' => $jadwal->kode_qr ?: ($jadwal->token_manual ?: $jadwal->id),
                    'id' => $jadwal->id,
                ]),
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Kasir lookupTicket error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'code' => $code ?? $request->input('code'),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan sistem saat memproses tiket: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function searchTickets(Request $request): JsonResponse
    {
        $query = trim((string) $request->input('q', $request->input('code', '')));

        if (strlen($query) < 2) {
            return response()->json([
                'success' => true,
                'count' => 0,
                'results' => [],
            ]);
        }

        $lower = strtolower($query);

        $results = Jadwal::with([
            'lapangan',
            'pelanggan',
            'transaksis',
        ])
            ->where(function ($q) use ($query, $lower) {
                $q->where('kode_qr', $query)
                    ->orWhere('kode_qr', 'LIKE', "%{$query}%")
                    ->orWhere('token_manual', strtoupper($query))
                    ->orWhere('token_manual', 'LIKE', "%{$query}%")
                    ->orWhereRaw('LOWER(nama_tamu) LIKE ?', ["%{$lower}%"])
                    ->orWhere('no_wa_tamu', 'LIKE', "%{$query}%")
                    ->orWhereHas('pelanggan', function ($pq) use ($lower, $query) {
                        $pq->whereRaw('LOWER(nama) LIKE ?', ["%{$lower}%"])
                            ->orWhere('no_hp', 'LIKE', "%{$query}%")
                            ->orWhereRaw('LOWER(email) LIKE ?', ["%{$lower}%"]);
                    })
                    ->orWhereHas('transaksis', function ($tq) use ($lower) {
                        $tq->whereRaw('LOWER(order_id) LIKE ?', ["%{$lower}%"])
                            ->orWhereRaw('LOWER(referensi_midtrans) LIKE ?', ["%{$lower}%"]);
                    });

                if (Str::isUuid($query)) {
                    $q->orWhere('id', $query);
                }
            })
            ->orderByRaw('created_at DESC NULLS LAST')
            ->orderByDesc('tanggal')
            ->orderByDesc('jam_mulai')
            ->take(20)
            ->get();

        $formatted = $results->map(function ($item) {
            $dp = (float) $item->transaksis->where('status', 'berhasil')->sum('jumlah');
            $sisa = max(0, (float) $item->harga_disepakati - $dp);
            $tanggalObj = $item->tanggal instanceof \Carbon\Carbon
                ? $item->tanggal
                : \Carbon\Carbon::parse($item->tanggal);

            $nama = $item->pelanggan?->nama ?? $item->nama_tamu ?? 'Penyewa Tamu';
            $noHp = $item->pelanggan?->no_hp ?? $item->no_wa_tamu ?? '-';
            $token = $item->token_manual ?: substr($item->kode_qr, -8);
            $lapanganNama = $item->lapangan?->nama ?? $item->lapangan?->kategori ?? 'Lapangan';

            return [
                'id' => $item->id,
                'nama' => $nama,
                'no_hp' => $noHp,
                'token' => $token,
                'kode_qr' => $item->kode_qr,
                'lapangan' => $lapanganNama,
                'tanggal' => $tanggalObj->format('d M'),
                'jam' => substr($item->jam_mulai, 0, 5) . ' - ' . substr($item->jam_selesai, 0, 5),
                'status' => $item->status,
                'status_pembayaran' => $item->status_pembayaran,
                'sisa_tagihan' => $sisa,
                'is_cancelled' => in_array($item->status, ['dibatalkan', 'cancelled', 'rejected']),
                'denda' => (float) $item->denda_pembatalan,
                'is_lunas' => $item->status_pembayaran === 'lunas_online' || $sisa == 0,
                'search_text' => strtolower("{$nama} {$noHp} {$token} {$item->kode_qr} {$lapanganNama}"),
                'url' => route('kasir.index', ['code' => $item->kode_qr ?: ($item->token_manual ?: $item->id)]),
            ];
        });

        return response()->json([
            'success' => true,
            'count' => $formatted->count(),
            'results' => $formatted,
        ]);
    }

    public function checkin(Request $request, string $id)
    {
        $expectsJson = $request->expectsJson()
            || $request->ajax()
            || $request->wantsJson();

        try {
            $result = DB::transaction(function () use ($request, $id) {
                // Kunci baris jadwal untuk mencegah dua request
                // melakukan check-in pada tiket yang sama.
                $jadwal = Jadwal::query()
                    ->where(function ($query) use ($id) {
                        $query->where('kode_qr', $id)
                            ->orWhere('token_manual', strtoupper($id))
                            ->orWhere('token_manual', $id);

                        if (Str::isUuid($id)) {
                            $query->orWhere('id', $id);
                        }
                    })
                    ->lockForUpdate()
                    ->firstOrFail();

                if (
                    $jadwal->checked_in_at !== null
                    || $jadwal->status === 'selesai'
                ) {
                    return [
                        'error' => 'duplicate',
                        'message' => 'Tiket ini sudah pernah digunakan untuk check-in.',
                    ];
                }

                if ($jadwal->isCancelled()) {
                    return [
                        'error' => 'cancelled',
                        'message' => 'Reservasi ini telah dibatalkan atau ditolak. Tidak dapat melakukan pelunasan atau check-in.',
                    ];
                }

                $tanggalCheckin = $jadwal->tanggal instanceof \Carbon\Carbon
                    ? $jadwal->tanggal
                    : ($jadwal->tanggal ? \Carbon\Carbon::parse($jadwal->tanggal) : null);

                if ($tanggalCheckin && $tanggalCheckin->toDateString() < Carbon::now('Asia/Jakarta')->toDateString()) {
                    return [
                        'error' => 'expired',
                        'message' => 'Tiket kedaluwarsa.',
                    ];
                }

                $allowedPaymentStatuses = [
                    'dp_terverifikasi',
                    'lunas_online',
                    'belum_bayar',
                    'lunas_kasir',
                ];

                if (! in_array(
                    $jadwal->status_pembayaran,
                    $allowedPaymentStatuses,
                    true
                )) {
                    return [
                        'error' => 'invalid_status',
                        'message' => 'Status pembayaran tiket tidak memungkinkan check-in.',
                    ];
                }

                // Validasi pilihan perlengkapan dari form check-in.
                $validatedPerlengkapan = $request->validate([
                    'perlengkapan' => 'sometimes|array',
                    'perlengkapan.*' => 'nullable|integer|min:0|max:20',
                ]);

                $jumlahPerlengkapan = collect(
                    $validatedPerlengkapan['perlengkapan'] ?? []
                )
                    ->map(fn ($jumlah) => (int) ($jumlah ?? 0))
                    ->filter(fn ($jumlah) => $jumlah > 0);

                // Ambil perlengkapan aktif beserta harga dari database.
                $perlengkapans = Perlengkapan::where('is_active', true)
                    ->whereIn('id', $jumlahPerlengkapan->keys())
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                if ($perlengkapans->count() !== $jumlahPerlengkapan->count()) {
                    throw ValidationException::withMessages([
                        'perlengkapan' => 'Ada perlengkapan yang tidak tersedia atau sudah tidak aktif.',
                    ]);
                }

                $totalBiayaPerlengkapan = 0;
                $detailPerlengkapan = [];

                foreach ($jumlahPerlengkapan as $id => $jumlah) {
                    $item = $perlengkapans->get($id);
                    $hargaSatuan = (float) $item->harga;
                    $subtotal = $hargaSatuan * $jumlah;

                    $detailPerlengkapan[] = [
                        'nama_perlengkapan' => $item->nama,
                        'jumlah' => $jumlah,
                        'harga_satuan' => $hargaSatuan,
                        'subtotal' => $subtotal,
                        'created_at' => now(),
                    ];

                    $totalBiayaPerlengkapan += $subtotal;
                }

                // Simpan rincian tambahan perlengkapan.
                foreach ($detailPerlengkapan as $detail) {
                    $jadwal->detailSewaPerlengkapans()->create($detail);
                }

                // Tambahkan biaya perlengkapan ke total booking.
                if ($totalBiayaPerlengkapan > 0) {
                    $jadwal->harga_disepakati =
                        (float) $jadwal->harga_disepakati
                        + $totalBiayaPerlengkapan;

                    $jadwal->save();
                }

                // Hitung tagihan setelah tambahan perlengkapan.
                $transaksis = Transaksi::query()
                    ->where('jadwal_id', $jadwal->id)
                    ->lockForUpdate()
                    ->get();

                $totalHarga = (float) $jadwal->harga_disepakati;

                $sudahDibayar = (float) $transaksis
                    ->where('status', 'berhasil')
                    ->sum('jumlah');

                $sisaTagihan = max(0, $totalHarga - $sudahDibayar);


                $metode = strtolower((string) $request->input('metode', 'tunai'));

                if (! in_array($metode, ['cash', 'tunai', 'online', 'debit', 'qris'], true)) {
                    throw ValidationException::withMessages([
                        'metode' => 'Metode pembayaran tidak valid.',
                    ]);
                }

                $inputJumlah = $request->has('jumlah')
                    ? $request->input('jumlah')
                    : $sisaTagihan;

                if (
                    ! is_numeric($inputJumlah)
                    || ! is_finite((float) $inputJumlah)
                ) {
                    throw ValidationException::withMessages([
                        'jumlah' => 'Nominal pembayaran harus berupa angka yang valid.',
                    ]);
                }

                $uangDiterima = (float) $inputJumlah;

                if ($uangDiterima < 0) {
                    throw ValidationException::withMessages([
                        'jumlah' => 'Nominal pembayaran tidak boleh negatif.',
                    ]);
                }

                // Jika masih ada tagihan, uang diterima harus menutup
                // seluruh sisa tagihan sebelum check-in berhasil.
                if (
                    $sisaTagihan > 0
                    && $uangDiterima < $sisaTagihan
                ) {
                    $kurang = $sisaTagihan - $uangDiterima;
                    throw ValidationException::withMessages([
                        'jumlah' => 'Uang diterima (Rp '
                            . number_format($uangDiterima, 0, ',', '.')
                            . ') kurang dari total tagihan (Rp '
                            . number_format($sisaTagihan, 0, ',', '.')
                            . '). Kurang Rp '
                            . number_format($kurang, 0, ',', '.')
                            . '. Pembayaran harus melunasi seluruh sisa tagihan sebelum check-in.',
                    ]);
                }

                $jumlahBayar = $sisaTagihan;
                $kembalian = max(0, $uangDiterima - $sisaTagihan);

                // Simpan info pembayaran kasir ke session untuk ditampilkan pada struk thermal
                session([
                    'cash_received' => $uangDiterima,
                    'cash_change' => $kembalian,
                ]);

                // Hindari membuat transaksi dengan nominal nol.
                if ($sisaTagihan > 0) {
                    $orderIdPelunasan = 'LPNG-KSR-' . date('Ymd') . '-' . strtoupper(\Illuminate\Support\Str::random(5));

                    Transaksi::create([
                        'jadwal_id' => $jadwal->id,
                        'jenis' => 'pelunasan',
                        'jumlah' => $jumlahBayar,
                        'metode' => in_array(
                            $metode,
                            ['cash', 'tunai'],
                            true
                        ) ? 'tunai' : 'online',
                        'status' => 'berhasil',
                        'dibayar_pada' => now(),
                        'order_id' => $orderIdPelunasan,
                        'referensi_midtrans' => $orderIdPelunasan,
                    ]);
                }

                // Catat audit check-in hanya ketika check-in berhasil.
                $jadwal->update([
                    'status_pembayaran' => 'lunas_kasir',
                    'status' => 'terverifikasi',
                    'catatan_kasir' => $request->input(
                        'catatan',
                        $jadwal->catatan_kasir
                    ),
                    'kasir_id' => $request->user()->getAuthIdentifier(),
                    'checked_in_at' => now(),
                ]);

                return [
                    'jadwal' => $jadwal->fresh([
                        'lapangan',
                        'pelanggan',
                        'transaksis',
                        'detailSewaPerlengkapans',
                    ]),
                    'jumlah_bayar' => $jumlahBayar,
                ];
            }, 3);
        } catch (ValidationException $exception) {
            if ($expectsJson) {
                return response()->json([
                    'success' => false,
                    'error' => 'validation',
                    'message' => collect($exception->errors())
                        ->flatten()
                        ->first(),
                    'errors' => $exception->errors(),
                ], 422);
            }

            throw $exception;
        } catch (\Throwable $exception) {
            \Illuminate\Support\Facades\Log::error('Kasir checkin error: ' . $exception->getMessage(), [
                'trace' => $exception->getTraceAsString(),
                'id' => $id,
            ]);

            if ($expectsJson) {
                return response()->json([
                    'success' => false,
                    'error' => 'system_error',
                    'message' => 'Gagal memproses check-in: ' . $exception->getMessage(),
                ], 500);
            }

            return redirect()->back()->with('error', 'Terjadi kesalahan sistem saat check-in: ' . $exception->getMessage());
        }

        if (isset($result['error'])) {
            if ($expectsJson) {
                return response()->json([
                    'success' => false,
                    'error' => $result['error'],
                    'message' => $result['message'],
                ], 422);
            }

            return redirect()->back()->with(
                'error',
                $result['message']
            );
        }

        $jadwal = $result['jadwal'];
        $jumlahBayar = $result['jumlah_bayar'];

        $namaPenyewa = $jadwal->pelanggan?->nama
            ?? $jadwal->nama_tamu
            ?? 'Penyewa';

        if ($jumlahBayar > 0) {
            $successMessage = 'Check-in untuk '
                . $namaPenyewa
                . ' berhasil dicatat. Pembayaran yang dicatat: Rp '
                . number_format($jumlahBayar, 0, ',', '.')
                . '.';
        } else {
            $successMessage = 'Check-in untuk '
                . $namaPenyewa
                . ' berhasil dicatat. Tidak ada sisa tagihan.';
        }

        if ($expectsJson) {
            return response()->json([
                'success' => true,
                'message' => $successMessage,
                'redirect_url' => route('kasir.struk', $jadwal->id),
                'jadwal' => $jadwal,
            ]);
        }

        return redirect()->route('kasir.struk', $jadwal->id)->with('success', $successMessage);
    }

    public function jadwal(Request $request, JadwalService $jadwalService): View
    {
        $todayWib = Carbon::now('Asia/Jakarta')->toDateString();
        $selectedDate = (string) ($request->input('tanggal') ?: $todayWib);
        $selectedCourtId = (string) $request->input('lapangan_id', 'all');

        $lapangans = Lapangan::with('hargaMasters')
            ->where('is_active', true)
            ->orderBy('nama')
            ->get();

        $perlengkapans = Perlengkapan::where('is_active', true)
            ->orderBy('nama')
            ->get();

        $jadwalsQuery = Jadwal::with([
            'lapangan',
            'pelanggan',
            'transaksis',
        ])->whereDate('tanggal', $selectedDate);

        if ($selectedCourtId !== 'all' && $selectedCourtId !== '') {
            $jadwalsQuery->where('lapangan_id', $selectedCourtId);
        }

        $jadwals = $jadwalsQuery
            ->orderByRaw('created_at DESC NULLS LAST')
            ->orderByDesc('jam_mulai')
            ->get();

        $bulkSlotData = $jadwalService->getBulkSlotStatus($lapangans, $selectedDate);

        $scopeLapangans = ($selectedCourtId !== 'all' && $selectedCourtId !== '')
            ? $lapangans->where('id', $selectedCourtId)
            : $lapangans;

        $totalDailySlots = 0;
        $occupancyCount = 0;
        foreach ($scopeLapangans as $lap) {
            $slots = $bulkSlotData[(string) $lap->id]['slots'] ?? [];
            $totalDailySlots += count($slots);
            foreach ($slots as $slot) {
                if (($slot['status'] ?? 'tersedia') !== 'tersedia' && ($slot['status'] ?? '') !== 'lewat_jam') {
                    $occupancyCount++;
                }
            }
        }

        $occupancyRate = $totalDailySlots > 0
            ? (int) round(($occupancyCount / $totalDailySlots) * 100)
            : 0;

        $courtSlotMaps = [];
        foreach ($lapangans as $lap) {
            $slotData = $bulkSlotData[(string) $lap->id] ?? [];
            $courtSlotMaps[(string) $lap->id] = [
                'id' => (string) $lap->id,
                'nama' => $lap->nama,
                'kategori' => $lap->kategori,
                'base_rate' => (float) ($slotData['base_rate'] ?? 125000),
                'prime_rate' => (float) ($slotData['prime_rate'] ?? ($slotData['base_rate'] ?? 125000)),
                'slots' => collect($slotData['slots'] ?? [])->map(fn ($s) => [
                    'jam_mulai' => $s['jam_mulai'],
                    'jam_selesai' => $s['jam_selesai'],
                    'harga' => (float) $s['harga'],
                    'is_tersedia' => (bool) $s['is_tersedia'],
                    'status' => $s['status'],
                ])->values()->all(),
            ];
        }

        $defaultWalkinCourt = ($selectedCourtId !== 'all' && $selectedCourtId !== '')
            ? ($lapangans->firstWhere('id', $selectedCourtId) ?? $lapangans->first())
            : $lapangans->first();
        $defaultWalkinCourtId = $defaultWalkinCourt ? (string) $defaultWalkinCourt->id : '';

        $availableSlots = collect($courtSlotMaps[$defaultWalkinCourtId]['slots'] ?? [])
            ->where('is_tersedia', true)
            ->pluck('jam_mulai')
            ->values()
            ->all();

        return view('Kasir.jadwal', compact(
            'lapangans',
            'perlengkapans',
            'jadwals',
            'selectedDate',
            'selectedCourtId',
            'occupancyRate',
            'occupancyCount',
            'totalDailySlots',
            'availableSlots',
            'courtSlotMaps',
            'defaultWalkinCourtId'
        ));
    }

public function storeWalkin(Request $request): RedirectResponse
{
    $validated = $request->validate([
        'nama_tamu' => 'required|string|max:100',
        'no_wa_tamu' => 'required|string|max:20',
        'lapangan_id' => 'required|exists:lapangans,id',
        'jam_mulai' => 'required',
        'durasi' => 'required|integer|min:1|max:4',
        'payType' => 'required|in:full,dp',
        'tanggal' => 'nullable|date',
        'perlengkapan' => 'sometimes|array',
        'perlengkapan.*' => 'nullable|integer|min:0|max:20',
    ]);

    $nowWib = Carbon::now('Asia/Jakarta');
    $tanggal = $validated['tanggal'] ?? $nowWib->toDateString();
    $todayWib = $nowWib->toDateString();
    if ($tanggal < $todayWib) {
        throw ValidationException::withMessages([
            'tanggal' => 'Tidak dapat membuat booking walk-in untuk tanggal yang sudah lewat.',
        ]);
    }
    $jamMulai = Carbon::parse($validated['jam_mulai'])->format('H:i:00');
    if ($tanggal === $todayWib && substr($jamMulai, 0, 5) < $nowWib->format('H:i')) {
        throw ValidationException::withMessages([
            'jam_mulai' => 'Jam mulai yang dipilih sudah lewat dari waktu saat ini (' . $nowWib->format('H:i') . ' WIB).',
        ]);
    }
    $durasi = (int) $validated['durasi'];

    $selesaiCarbon = Carbon::parse($validated['jam_mulai'])
        ->addHours($durasi);

    $jamSelesai = $selesaiCarbon->format('H:i:00') === '00:00:00'
        ? '24:00:00'
        : $selesaiCarbon->format('H:i:00');

   // Periksa apakah lapangan sudah memiliki jadwal pada waktu tersebut.
    $bentrok = Jadwal::where('lapangan_id', $validated['lapangan_id'])
        ->whereDate('tanggal', $tanggal)
        ->notCancelled()
        ->whereRaw(
            '? < jam_selesai AND ? > jam_mulai',
            [$jamMulai, $jamSelesai]
        )
        ->exists();

    if ($bentrok) {
        throw ValidationException::withMessages([
            'jam_mulai' => 'Lapangan sudah dipesan pada jam tersebut. Silakan pilih jam lain.',
        ]);
    }

    $lapangan = Lapangan::with('hargaMasters')
        ->findOrFail($validated['lapangan_id']);

   $baseDate = Carbon::parse($tanggal)->startOfDay();
$mulai = $baseDate->copy()->setTimeFromTimeString($jamMulai);

$dayOfWeek = $baseDate->dayOfWeek;
$jenisHari = in_array($dayOfWeek, [0, 6], true)
    ? 'weekend'
    : 'weekday';

$hargaKhususAktif = HargaKhusus::query()
    ->where('lapangan_id', $lapangan->id)
    ->whereDate('tanggal', $tanggal)
    ->where('is_active', true)
    ->orderBy('jam_mulai')
    ->get();

$totalTarifLapangan = 0;

for ($i = 0; $i < $durasi; $i++) {
    $slotStart = $mulai->copy()->addHours($i);
    $slotEnd = $slotStart->copy()->addHour();

    $customPrice = $hargaKhususAktif->first(
        function ($hk) use ($baseDate, $slotStart, $slotEnd) {
            $hkMulai = $baseDate->copy()->setTimeFromTimeString(
                substr($hk->jam_mulai, 0, 5)
            );

            $jamSelesaiKhusus = substr($hk->jam_selesai, 0, 5);

            $hkSelesai = in_array(
                $jamSelesaiKhusus,
                ['24:00', '00:00'],
                true
            )
                ? $baseDate->copy()->addDay()->startOfDay()
                : $baseDate->copy()->setTimeFromTimeString(
                    $jamSelesaiKhusus
                );

            return $slotStart->gte($hkMulai)
                && $slotEnd->lte($hkSelesai);
        }
    );

    if ($customPrice) {
        $rate = (float) $customPrice->harga;
    } else {
        $legacyCustomPrice = $lapangan->hargaMasters
            ->filter(function ($hm) use (
                $tanggal,
                $baseDate,
                $slotStart,
                $slotEnd
            ) {
                if (
                    ! $hm->tanggal_khusus
                    || $hm->tanggal_khusus->toDateString() !== $tanggal
                ) {
                    return false;
                }

                $matchesStart = true;
                if (! empty($hm->jam_mulai)) {
                    $hmMulai = $baseDate->copy()->setTimeFromTimeString(
                        substr($hm->jam_mulai, 0, 5)
                    );
                    $matchesStart = $slotStart->gte($hmMulai);
                }

                $matchesEnd = true;
                if (! empty($hm->jam_selesai)) {
                    $jamSelesaiMaster = substr($hm->jam_selesai, 0, 5);
                    $hmSelesai = in_array(
                        $jamSelesaiMaster,
                        ['24:00', '00:00'],
                        true
                    )
                        ? $baseDate->copy()->addDay()->startOfDay()
                        : $baseDate->copy()->setTimeFromTimeString(
                            $jamSelesaiMaster
                        );
                    $matchesEnd = $slotEnd->lte($hmSelesai);
                }

                return $matchesStart && $matchesEnd;
            })
            ->first();

        if ($legacyCustomPrice) {
            $rate = (float) $legacyCustomPrice->harga;
        } else {
            $mastersJenisHari = $lapangan->hargaMasters
                ->whereNull('tanggal_khusus')
                ->where('jenis_hari', $jenisHari);

            $defaultPrice = $mastersJenisHari
                ->sortByDesc(fn ($hm) => $hm->jam_mulai ?: '00:00:00')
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
                        $jamSelesaiMaster = substr($hm->jam_selesai, 0, 5);
                        $hmSelesai = in_array($jamSelesaiMaster, ['24:00', '00:00'], true)
                            ? $baseDate->copy()->addDay()->startOfDay()
                            : $baseDate->copy()->setTimeFromTimeString($jamSelesaiMaster);
                        $matchesEnd = $slotEnd->lte($hmSelesai);
                    }

                    return $matchesStart && $matchesEnd;
                });

            if ($defaultPrice) {
                $rate = (float) $defaultPrice->harga;
            } else {
                $nightMaster = $mastersJenisHari->first(fn ($hm) => ! empty($hm->jam_mulai) && substr($hm->jam_mulai, 0, 2) >= '18');
                $dayMaster = $mastersJenisHari->first(fn ($hm) => empty($hm->jam_mulai) || substr($hm->jam_mulai, 0, 2) < '18')
                    ?? $mastersJenisHari->first();
                $fallbackDay = (float) ($dayMaster?->harga ?? ($jenisHari === 'weekend' ? 175000 : 125000));
                $fallbackNight = (float) ($nightMaster?->harga ?? $fallbackDay);
                $rate = (int) $slotStart->format('H') >= 18 ? $fallbackNight : $fallbackDay;
            }
        }
    }

    $totalTarifLapangan += $rate;
}

    // Ambil jumlah perlengkapan dari form.
    $jumlahPerlengkapan = $validated['perlengkapan'] ?? [];

    // Abaikan jumlah nol dan ubah jumlah menjadi integer.
    $jumlahPerlengkapan = collect($jumlahPerlengkapan)
        ->map(fn ($jumlah) => (int) ($jumlah ?? 0))
        ->filter(fn ($jumlah) => $jumlah > 0);

    // Ambil harga perlengkapan dari database, bukan dari browser.
    $perlengkapans = Perlengkapan::where('is_active', true)
        ->whereIn('id', $jumlahPerlengkapan->keys())
        ->get()
        ->keyBy('id');

    // Pastikan semua perlengkapan yang dipilih masih aktif.
    if ($perlengkapans->count() !== $jumlahPerlengkapan->count()) {
        throw ValidationException::withMessages([
            'perlengkapan' => 'Ada perlengkapan yang tidak tersedia atau sudah tidak aktif. Silakan muat ulang halaman.',
        ]);
    }

    $detailPerlengkapan = [];
    $totalBiayaPerlengkapan = 0;

    foreach ($jumlahPerlengkapan as $id => $jumlah) {
        $perlengkapan = $perlengkapans->get($id);
        $hargaSatuan = (float) $perlengkapan->harga;
        $subtotal = $hargaSatuan * $jumlah;

        $detailPerlengkapan[] = [
            'nama_perlengkapan' => $perlengkapan->nama,
            'jumlah' => $jumlah,
            'harga_satuan' => $hargaSatuan,
            'subtotal' => $subtotal,
            'created_at' => now(),
        ];

        $totalBiayaPerlengkapan += $subtotal;
    }

    // Total akhir terdiri dari tarif lapangan dan perlengkapan.
    $totalTarif = $totalTarifLapangan + $totalBiayaPerlengkapan;

    // Auto-provision shadow account untuk tamu walk-in berbasis nomor WhatsApp
    $pelangganTamu = app(GuestAccountProvisioner::class)->getOrCreateGuestAccount(
        $validated['nama_tamu'],
        $validated['no_wa_tamu']
    );

    $jadwal = DB::transaction(function () use (
        $validated,
        $tanggal,
        $jamMulai,
        $jamSelesai,
        $lapangan,
        $totalTarif,
        $totalTarifLapangan,
        $detailPerlengkapan,
        $pelangganTamu
    ) {
        $payFull = $validated['payType'] === 'full';

        do {
            $tokenManual = strtoupper(Str::random(6));
        } while (Jadwal::where('token_manual', $tokenManual)->exists());

        $jadwal = Jadwal::create([
            'lapangan_id' => $lapangan->id,
            'pelanggan_id' => $pelangganTamu->id,
            'nama_tamu' => $validated['nama_tamu'],
            'no_wa_tamu' => $pelangganTamu->no_hp,
            'tanggal' => $tanggal,
            'jam_mulai' => $jamMulai,
            'jam_selesai' => $jamSelesai,
            'harga_disepakati' => $totalTarif,
            'biaya_layanan' => 0,
            'status_pembayaran' => $payFull
                ? 'lunas_kasir'
                : 'dp_terverifikasi',
            'status' => 'terverifikasi',
            'kode_qr' => 'LPNG-WLK-'
                . now()->format('Ymd')
                . '-'
                . strtoupper(Str::random(8)),
            'token_manual' => $tokenManual,
            'sewa_rompi' => 0,
            'sewa_bola' => 0,
            'denda_pembatalan' => 0,
            'catatan_kasir' => 'Booking Walk-in Meja Kasir POS',
            'created_at' => now(),
        ]);


         // Simpan rincian perlengkapan yang disewa.
        foreach ($detailPerlengkapan as $detail) {
            $jadwal->detailSewaPerlengkapans()->create($detail);
        }

        // Pembayaran penuh atau DP 50% dari total akhir.
        $bayarNominal = $payFull
            ? $totalTarif
            : ($totalTarif * 0.5);

        $walkinOrderId = 'LPNG-WLK-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6));

        Transaksi::create([
            'jadwal_id' => $jadwal->id,
            'order_id' => $walkinOrderId,
            'referensi_midtrans' => $walkinOrderId,
            'jenis' => $payFull ? 'full' : 'dp',
            'jumlah' => $bayarNominal,
            'metode' => 'tunai',
            'status' => 'berhasil',
            'dibayar_pada' => now(),
        ]);

       // Booking walk-in belum otomatis check-in.
        // Audit check-in tetap null sampai check-in dilakukan.

        return $jadwal;
    }, 3);

    return redirect()->route('kasir.jadwal', [
        'tanggal' => $tanggal,
        'lapangan_id' => $lapangan->id,
    ])->with(
        'success',
        "Booking walk-in untuk {$jadwal->nama_tamu} di "
        . "{$lapangan->nama} berhasil disimpan dengan kode "
        . "{$jadwal->kode_qr}!"
    );
}

    public function reschedule(Request $request, BookingAdjustmentService $adjustmentService): View
    {
        $lapangans = Lapangan::with('hargaMasters')->get();

        $reschedules = Reschedule::with([
            'jadwal.lapangan.hargaMasters',
            'jadwal.pelanggan',
            'jadwal.transaksis',
        ])
            ->orderByRaw('created_at DESC NULLS LAST')
            ->orderByDesc('id')
            ->get();

        $urgentCount = Reschedule::where('status', 'diajukan')->count();
        $approvedCount = Reschedule::where('status', 'disetujui')->count();
        $rejectedCount = Reschedule::where('status', 'ditolak')->count();
        $totalPengajuan = $reschedules->count();

        $selectedId = $request->input('id');

        $selectedReschedule = $selectedId
            ? $reschedules->firstWhere('id', $selectedId)
            : (
                $reschedules->where('status', 'diajukan')->first()
                ?? $reschedules->first()
            );

        $isSlotAvailable = true;
        $isIdenticalSchedule = false;
        $isTargetInPast = false;
        $canApprove = false;
        $tarifSesiBaru = 0;
        $selisihBiaya = 0;

        if ($selectedReschedule) {
            $origDate = $selectedReschedule->jadwal?->tanggal?->toDateString();
            $newDateStr = $selectedReschedule->tanggal_baru?->toDateString();

            $isIdenticalSchedule = $origDate !== null
                && $newDateStr !== null
                && $origDate === $newDateStr
                && substr((string) $selectedReschedule->jadwal?->jam_mulai, 0, 5) === substr((string) $selectedReschedule->jam_mulai_baru, 0, 5)
                && substr((string) $selectedReschedule->jadwal?->jam_selesai, 0, 5) === substr((string) $selectedReschedule->jam_selesai_baru, 0, 5);

            $isTargetInPast = $newDateStr
                ? Carbon::parse($newDateStr . ' ' . substr((string) $selectedReschedule->jam_mulai_baru, 0, 5), 'Asia/Jakarta')->isPast()
                : false;

            $isSlotAvailable = ($selectedReschedule->jadwal && $newDateStr)
                ? $adjustmentService->checkSlotAvailability(
                    $selectedReschedule->jadwal->lapangan_id,
                    $newDateStr,
                    $selectedReschedule->jam_mulai_baru,
                    $selectedReschedule->jam_selesai_baru,
                    $selectedReschedule->jadwal_id
                )
                : false;

            $canApprove = $selectedReschedule->status === 'diajukan'
                && $isSlotAvailable
                && ! $isIdenticalSchedule
                && ! $isTargetInPast;

            $court = $selectedReschedule->jadwal?->lapangan;

            if ($court) {
            $newDate = Carbon::parse(
                $selectedReschedule->tanggal_baru
            )->startOfDay();

            $tanggalBaru = $newDate->toDateString();

            $jenisHari = in_array(
                $newDate->dayOfWeek,
                [0, 6],
                true
            ) ? 'weekend' : 'weekday';

            $hargaKhususAktif = HargaKhusus::query()
                ->where('lapangan_id', $court->id)
                ->whereDate('tanggal', $tanggalBaru)
                ->where('is_active', true)
                ->orderBy('jam_mulai')
                ->get();

            $start = Carbon::parse(
                $tanggalBaru . ' ' .
                substr($selectedReschedule->jam_mulai_baru, 0, 5)
            );

            $end = Carbon::parse(
                $tanggalBaru . ' ' .
                substr($selectedReschedule->jam_selesai_baru, 0, 5)
            );

            if ($end->lessThanOrEqualTo($start)) {
                $end->addDay();
            }

            $durasiJam = max(
                1,
                (int) $start->diffInHours($end)
            );

            $tarifSesiBaru = 0;

            for ($i = 0; $i < $durasiJam; $i++) {
                $slotStart = $start->copy()->addHours($i);
                $slotEnd = $slotStart->copy()->addHour();

                // Prioritas 1: harga khusus aktif.
                $customPrice = $hargaKhususAktif->first(
                    function ($hk) use ($slotStart, $slotEnd, $tanggalBaru) {
                        $hkMulai = Carbon::parse(
                            $tanggalBaru . ' ' .
                            substr($hk->jam_mulai, 0, 5)
                        );

                        $jamSelesai = substr($hk->jam_selesai, 0, 5);

                        $hkSelesai = in_array(
                            $jamSelesai,
                            ['24:00', '00:00'],
                            true
                        )
                            ? Carbon::parse($tanggalBaru)->addDay()->startOfDay()
                            : Carbon::parse($tanggalBaru . ' ' . $jamSelesai);

                        return $slotStart->gte($hkMulai)
                            && $slotEnd->lte($hkSelesai);
                    }
                );

                if ($customPrice) {
                    $rate = (float) $customPrice->harga;
                } else {
                    // Prioritas 2: harga khusus lama dari HargaMaster.
                    $legacyPrice = $court->hargaMasters
                        ->filter(function ($hm) use (
                            $tanggalBaru,
                            $slotStart,
                            $slotEnd
                        ) {
                            if (
                                ! $hm->tanggal_khusus
                                || Carbon::parse($hm->tanggal_khusus)->toDateString()
                                    !== $tanggalBaru
                            ) {
                                return false;
                            }

                            $matchesStart = true;
                            if (! empty($hm->jam_mulai)) {
                                $hmMulai = Carbon::parse(
                                    $tanggalBaru . ' ' .
                                    substr($hm->jam_mulai, 0, 5)
                                );
                                $matchesStart = $slotStart->gte($hmMulai);
                            }

                            $matchesEnd = true;
                            if (! empty($hm->jam_selesai)) {
                                $jamSelesai = substr($hm->jam_selesai, 0, 5);
                                $hmSelesai = in_array(
                                    $jamSelesai,
                                    ['24:00', '00:00'],
                                    true
                                )
                                    ? Carbon::parse($tanggalBaru)->addDay()->startOfDay()
                                    : Carbon::parse($tanggalBaru . ' ' . $jamSelesai);
                                $matchesEnd = $slotEnd->lte($hmSelesai);
                            }

                            return $matchesStart && $matchesEnd;
                        })
                        ->first();

                    if ($legacyPrice) {
                        $rate = (float) $legacyPrice->harga;
                    } else {
                        // Prioritas 3: harga master weekday/weekend.
                        $regular = $court->hargaMasters
                            ->filter(function ($hm) use ($jenisHari) {
                                return $hm->tanggal_khusus === null
                                    && $hm->jenis_hari === $jenisHari;
                            })
                            ->sortByDesc(function ($hm) {
                                return $hm->jam_mulai ?: '00:00:00';
                            })
                            ->first(function ($hm) use ($tanggalBaru, $slotStart, $slotEnd) {
                                $matchesStart = true;
                                if (! empty($hm->jam_mulai)) {
                                    $hmMulai = Carbon::parse($tanggalBaru . ' ' . substr($hm->jam_mulai, 0, 5));
                                    $matchesStart = $slotStart->gte($hmMulai);
                                }
                                $matchesEnd = true;
                                if (! empty($hm->jam_selesai)) {
                                    $jamSelesai = substr($hm->jam_selesai, 0, 5);
                                    $hmSelesai = in_array($jamSelesai, ['24:00', '00:00'], true)
                                        ? Carbon::parse($tanggalBaru)->addDay()->startOfDay()
                                        : Carbon::parse($tanggalBaru . ' ' . $jamSelesai);
                                    $matchesEnd = $slotEnd->lte($hmSelesai);
                                }
                                return $matchesStart && $matchesEnd;
                            })
                            ?? $court->hargaMasters
                                ->whereNull('tanggal_khusus')
                                ->where('jenis_hari', $jenisHari)
                                ->first();

                        $rate = (float) ($regular?->harga ?? 150000);
                    }
                }

                $tarifSesiBaru += $rate;
            }
            } else {
                $tarifSesiBaru = (float) (
                    $selectedReschedule->jadwal?->harga_disepakati
                    ?? 0
                );
            }

            $selisihBiaya = $tarifSesiBaru
                - (float) (
                    $selectedReschedule->jadwal?->harga_disepakati
                    ?? 0
                );
        }

        $bookedTodayCount = Jadwal::whereDate(
            'tanggal',
            now()->toDateString()
        )->count();

        $totalDailySlots = max(
            0,
            ($lapangans->count() * 12) - $bookedTodayCount
        );

        return view('Kasir.reschedule', compact(
            'lapangans',
            'reschedules',
            'selectedReschedule',
            'urgentCount',
            'approvedCount',
            'rejectedCount',
            'totalPengajuan',
            'isSlotAvailable',
            'isIdenticalSchedule',
            'isTargetInPast',
            'canApprove',
            'tarifSesiBaru',
            'selisihBiaya',
            'totalDailySlots'
        ));
    }

    public function approveReschedule(
        Request $request,
        string $id,
        BookingAdjustmentService $adjustmentService
    ): RedirectResponse {
        $reschedule = Reschedule::findOrFail($id);

        $adjustmentService->approveReschedule(
            $reschedule,
            $request->input(
                'catatan',
                'Reschedule disetujui kasir pada ' . now()->format('d/m/Y H:i')
            )
        );

        return redirect()->route('kasir.reschedule')
            ->with(
                'success',
                'Permohonan reschedule berhasil disetujui dan jadwal diperbarui.'
            );
    }

    public function rejectReschedule(
        Request $request,
        string $id,
        BookingAdjustmentService $adjustmentService
    ): RedirectResponse {
        $reschedule = Reschedule::with('jadwal')->findOrFail($id);

        if ($reschedule->status !== 'diajukan') {
            return redirect()->route('kasir.reschedule')
                ->with('warning', 'Pengajuan ini sudah diproses sebelumnya.');
        }

        $namaPenyewa = $reschedule->jadwal?->pelanggan?->nama
            ?? $reschedule->jadwal?->nama_tamu
            ?? 'Penyewa';

        $rejectReason = trim((string) ($request->input('alasan') ?: $request->input('catatan') ?: 'Ditolak oleh kasir arena'));

        $adjustmentService->rejectReschedule(
            $reschedule,
            $rejectReason
        );

        return redirect()->route('kasir.reschedule')
            ->with(
                'warning',
                "Permohonan reschedule untuk {$namaPenyewa} ditolak. "
                . 'Jadwal reservasi lama tetap dipertahankan.'
            );
    }

    public function transaksi(Request $request): RedirectResponse
    {
        return redirect()->route('kasir.tutup-shift');
    }

    public function tutupShift(Request $request): View
    {
        $todayWib = Carbon::now('Asia/Jakarta');
        $shiftDateLabel = $todayWib->locale('id')->translatedFormat('d M Y');

        $transaksis = Transaksi::with([
            'jadwal.lapangan',
            'jadwal.pelanggan',
        ])
            ->where('status', 'berhasil')
            ->whereDate('dibayar_pada', $todayWib->toDateString())
            ->orderByRaw('dibayar_pada DESC NULLS LAST')
            ->orderByDesc('id')
            ->get();

        $totalTunai = (float) $transaksis->where('metode', 'tunai')->sum('jumlah');
        $totalNonTunai = (float) $transaksis->where('metode', '!=', 'tunai')->sum('jumlah');
        $totalOmset = $totalTunai + $totalNonTunai;
        $totalTransaksi = $transaksis->count();

        return view('Kasir.tutup-shift', compact(
            'transaksis',
            'totalTunai',
            'totalNonTunai',
            'totalOmset',
            'totalTransaksi',
            'shiftDateLabel'
        ));
    }
}
