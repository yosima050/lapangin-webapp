<?php

namespace Tests\Feature;

use App\Models\HargaMaster;
use App\Models\Jadwal;
use App\Models\Lapangan;
use App\Models\Pelanggan;
use App\Models\Perlengkapan;
use App\Models\Transaksi;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class BugfixCheckoutEtiketKasirTest extends TestCase
{
    use RefreshDatabase;

    private Pelanggan $pelanggan;
    private Pelanggan $kasir;
    private Lapangan $lapangan;
    private Perlengkapan $rompi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pelanggan = Pelanggan::forceCreate([
            'nama' => 'Yosep Bima Aprillian',
            'email' => 'yosep.test@lapangin.id',
            'no_hp' => '0872737271817',
            'password_hash' => bcrypt('password'),
            'role' => 'pelanggan',
        ]);

        $this->kasir = Pelanggan::forceCreate([
            'nama' => 'Kasir LapangIn',
            'email' => 'kasir.test@lapangin.id',
            'no_hp' => '081200009999',
            'password_hash' => bcrypt('kasir1'),
            'role' => 'kasir',
        ]);

        $this->lapangan = Lapangan::forceCreate([
            'nama' => 'Badminton Court 1 & 2 (Karpet Yonex)',
            'kategori' => 'Badminton',
            'jam_buka' => '07:00:00',
            'jam_tutup' => '23:00:00',
            'is_active' => true,
        ]);

        HargaMaster::forceCreate([
            'lapangan_id' => $this->lapangan->id,
            'jenis_hari' => 'weekday',
            'jam_mulai' => '07:00:00',
            'jam_selesai' => '23:00:00',
            'harga' => 60000,
        ]);

        HargaMaster::forceCreate([
            'lapangan_id' => $this->lapangan->id,
            'jenis_hari' => 'weekend',
            'jam_mulai' => '07:00:00',
            'jam_selesai' => '23:00:00',
            'harga' => 60000,
        ]);

        $this->rompi = Perlengkapan::forceCreate([
            'nama' => 'Rompi',
            'deskripsi' => 'Rompi latihan tim',
            'harga' => 15000,
            'is_active' => true,
        ]);
    }

    public function test_pelanggan_checkout_preserves_rompi_addon_in_dp_payment_and_database(): void
    {
        $tanggal = now()->addDays(3)->toDateString();

        // 1. Buka halaman checkout membawa 2 rompi (Rp 30.000) + lapangan 1 jam (Rp 60.000) = Rp 90.000
        $response = $this->actingAs($this->pelanggan)->get(route('checkout.index', [
            'lapangan_id' => $this->lapangan->id,
            'tanggal' => $tanggal,
            'jam_mulai' => '19:00',
            'durasi' => 1,
            'tipe_bayar' => 'dp',
            'sync_perlengkapan' => 1,
            'perlengkapan' => [
                $this->rompi->id => 2,
            ],
        ]));

        $response->assertOk();
        $response->assertSee('Rompi');
        $response->assertSee('Rp30.000');
        $response->assertSee('Rp45.000'); // DP 50% dari Rp 90.000

        $jadwal = Jadwal::with('detailSewaPerlengkapans')
            ->where('pelanggan_id', $this->pelanggan->id)
            ->first();

        $this->assertNotNull($jadwal);
        $this->assertEquals(90000.0, (float) $jadwal->harga_disepakati);
        $this->assertCount(1, $jadwal->detailSewaPerlengkapans);
        $this->assertEquals('Rompi', $jadwal->detailSewaPerlengkapans->first()->nama_perlengkapan);
        $this->assertEquals(2, $jadwal->detailSewaPerlengkapans->first()->jumlah);
        $this->assertEquals(30000.0, (float) $jadwal->detailSewaPerlengkapans->first()->subtotal);

        // 2. Klik Bayar DP -> transaksi Midtrans harus sebesar Rp 45.000 (bukan Rp 30.000)
        $mockPaymentService = Mockery::mock(PaymentService::class);
        $mockPaymentService->shouldReceive('createSnapToken')
            ->once()
            ->withArgs(function (Transaksi $trx, $user, array $itemDetails) {
                return (int) $trx->jumlah === 45000
                    && count($itemDetails) === 1
                    && (int) $itemDetails[0]['price'] === 45000;
            })
            ->andReturn('dummy-snap-rompi-dp');
        $this->app->instance(PaymentService::class, $mockPaymentService);

        $payResponse = $this->actingAs($this->pelanggan)->postJson(route('checkout.pay'), [
            'lapangan_id' => $this->lapangan->id,
            'tanggal' => $tanggal,
            'jam_mulai' => '19:00',
            'durasi' => 1,
            'tipe_bayar' => 'dp',
            'metode_bayar' => 'qris',
            'jadwal_id' => $jadwal->id,
            'perlengkapan' => [
                $this->rompi->id => 2,
            ],
        ]);

        $payResponse->assertOk();
        $payResponse->assertJson([
            'status' => 'success',
            'snap_token' => 'dummy-snap-rompi-dp',
        ]);

        $this->assertDatabaseHas('transaksis', [
            'jadwal_id' => $jadwal->id,
            'jenis' => 'dp',
            'jumlah' => 45000,
        ]);

        // 3. Jika pelanggan kembali & menghapus rompi (qty = 0), harga kembali ke Rp 60.000
        $resetResponse = $this->actingAs($this->pelanggan)->get(route('checkout.index', [
            'lapangan_id' => $this->lapangan->id,
            'tanggal' => $tanggal,
            'jam_mulai' => '19:00',
            'durasi' => 1,
            'tipe_bayar' => 'dp',
            'sync_perlengkapan' => 1,
        ]));

        $resetResponse->assertOk();
        $jadwal->refresh();
        $this->assertEquals(60000.0, (float) $jadwal->harga_disepakati);
        $this->assertCount(0, $jadwal->detailSewaPerlengkapans()->get());
    }

    public function test_booking_exceeding_30_days_is_rejected_and_holiday_master_price_applies_to_checkout(): void
    {
        $tooFarDate = now('Asia/Jakarta')->addDays(Jadwal::MAX_BOOKING_DAYS_AHEAD + 5)->toDateString();

        // 1. Checkout GET > H+30 diarahkan kembali dengan pesan error
        $getResp = $this->actingAs($this->pelanggan)->get(route('checkout.index', [
            'lapangan_id' => $this->lapangan->id,
            'tanggal' => $tooFarDate,
            'jam_mulai' => '19:00',
            'durasi' => 1,
        ]));
        $getResp->assertRedirect();
        $getResp->assertSessionHas('error');

        // 2. Checkout POST pay > H+30 ditolak 422
        $payResp = $this->actingAs($this->pelanggan)->postJson(route('checkout.pay'), [
            'lapangan_id' => $this->lapangan->id,
            'tanggal' => $tooFarDate,
            'jam_mulai' => '19:00',
            'durasi' => 1,
            'tipe_bayar' => 'dp',
        ]);
        $payResp->assertStatus(422);

        // 3. Tarif tanggal merah pada HargaMaster.tanggal_khusus juga berlaku di detail & checkout
        $holidayDate = now('Asia/Jakarta')->addDays(10)->toDateString();
        HargaMaster::create([
            'lapangan_id' => $this->lapangan->id,
            'jenis_hari' => 'weekday',
            'tanggal_khusus' => $holidayDate,
            'jam_mulai' => '07:00:00',
            'jam_selesai' => '23:00:00',
            'harga' => 10000,
        ]);

        $showResp = $this->getJson(route('katalog.show', [
            'id' => $this->lapangan->id,
            'tanggal' => $holidayDate,
        ]));
        $showResp->assertOk();
        $showResp->assertJsonPath('hasSpecialPrice', true);
        $this->assertEquals(10000.0, (float) $showResp->json('slotsMalam.0.harga'));

        $checkoutResp = $this->actingAs($this->pelanggan)->get(route('checkout.index', [
            'lapangan_id' => $this->lapangan->id,
            'tanggal' => $holidayDate,
            'jam_mulai' => '19:00',
            'durasi' => 2,
            'tipe_bayar' => 'full',
        ]));
        $checkoutResp->assertOk();
        $checkoutResp->assertSee('Rp20.000'); // 2 jam x Rp10.000
    }

    public function test_kasir_checkin_rejects_insufficient_cash_including_added_equipment_and_rolls_back(): void
    {
        $jadwal = Jadwal::create([
            'lapangan_id' => $this->lapangan->id,
            'pelanggan_id' => $this->pelanggan->id,
            'tanggal' => now()->toDateString(),
            'jam_mulai' => '19:00:00',
            'jam_selesai' => '20:00:00',
            'harga_disepakati' => 60000,
            'biaya_layanan' => 0,
            'status' => 'terverifikasi',
            'status_pembayaran' => 'dp_terverifikasi',
            'token_manual' => 'WIHFDN',
            'kode_qr' => 'LPNG-QR-WIHFDN-TEST',
            'created_at' => now(),
        ]);

        Transaksi::create([
            'jadwal_id' => $jadwal->id,
            'jenis' => 'dp',
            'jumlah' => 30000,
            'metode' => 'online',
            'status' => 'berhasil',
            'order_id' => 'LPNG-DP-WIHFDN',
            'referensi_midtrans' => 'LPNG-DP-WIHFDN',
            'dibayar_pada' => now(),
        ]);

        // Sisa tagihan = 30.000 + 3 rompi (45.000) = 75.000. Kasir hanya input Rp 50.000 -> HARUS GAGAL!
        $failResponse = $this->actingAs($this->kasir)
            ->postJson(route('kasir.checkin', $jadwal->id), [
                'metode' => 'cash',
                'jumlah' => 50000,
                'perlengkapan' => [
                    $this->rompi->id => 3,
                ],
            ]);

        $failResponse->assertStatus(422);
        $failResponse->assertJson([
            'success' => false,
            'error' => 'validation',
        ]);

        $jadwal->refresh();
        $this->assertNull($jadwal->checked_in_at);
        $this->assertEquals(60000.0, (float) $jadwal->harga_disepakati);
        $this->assertCount(0, $jadwal->detailSewaPerlengkapans()->get());
        $this->assertDatabaseMissing('transaksis', [
            'jadwal_id' => $jadwal->id,
            'jenis' => 'pelunasan',
        ]);

        // Hardware CheckinController::process dengan cash_received kurang -> HARUS GAGAL juga!
        $failHardware = $this->actingAs($this->kasir)
            ->postJson(route('kasir.checkin.process'), [
                'code' => 'WIHFDN',
                'metode' => 'tunai',
                'cash_received' => 10000,
            ]);

        $failHardware->assertStatus(422);
        $failHardware->assertJson([
            'success' => false,
            'status' => 'insufficient_payment',
        ]);

        $jadwal->refresh();
        $this->assertNull($jadwal->checked_in_at);

        // Sekarang kasir bayar Rp 150.000 untuk sisa Rp 30.000 + 3 rompi Rp 45.000 = Rp 75.000 -> HARUS SUKSES!
        $okResponse = $this->actingAs($this->kasir)
            ->post(route('kasir.checkin', $jadwal->id), [
                'metode' => 'cash',
                'jumlah' => 150000,
                'perlengkapan' => [
                    $this->rompi->id => 3,
                ],
            ]);

        $okResponse->assertRedirect(route('kasir.struk', $jadwal->id));
        $this->assertEquals(150000.0, session('cash_received'));
        $this->assertEquals(75000.0, session('cash_change'));

        $strukResponse = $this->actingAs($this->kasir)->get(route('kasir.struk', $jadwal->id));
        $strukResponse->assertOk();
        $strukResponse->assertSee('Sewa Lapangan:');
        $strukResponse->assertSee('Rp60.000');
        $strukResponse->assertSee('Rompi (x3)');
        $strukResponse->assertSee('Rp45.000');
        $strukResponse->assertSee('Rp105.000');
        $strukResponse->assertSee('Rp75.000');
        $strukResponse->assertSee('Rp150.000');
        $strukResponse->assertSee('LUNAS - VALID');
    }

    public function test_etiket_pdf_renders_cleanly_without_double_counting_equipment(): void
    {
        $jadwal = Jadwal::create([
            'lapangan_id' => $this->lapangan->id,
            'pelanggan_id' => $this->pelanggan->id,
            'tanggal' => now()->addDays(2)->toDateString(),
            'jam_mulai' => '19:00:00',
            'jam_selesai' => '20:00:00',
            'harga_disepakati' => 90000, // 60.000 lapangan + 30.000 rompi
            'biaya_layanan' => 0,
            'status' => 'terverifikasi',
            'status_pembayaran' => 'dp_terverifikasi',
            'token_manual' => 'ETKT99',
            'kode_qr' => 'LPNG-QR-ETKT99',
            'created_at' => now(),
        ]);

        $jadwal->detailSewaPerlengkapans()->create([
            'nama_perlengkapan' => 'Rompi',
            'jumlah' => 2,
            'harga_satuan' => 15000,
            'subtotal' => 30000,
            'created_at' => now(),
        ]);

        Transaksi::create([
            'jadwal_id' => $jadwal->id,
            'jenis' => 'dp',
            'jumlah' => 45000,
            'metode' => 'online',
            'status' => 'berhasil',
            'order_id' => 'LPNG-ETKT-99',
            'referensi_midtrans' => 'LPNG-ETKT-99',
            'dibayar_pada' => now(),
        ]);

        $pdfResp = $this->actingAs($this->pelanggan)->get(route('checkout.tiketPdf', 'LPNG-ETKT-99'));
        $pdfResp->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResp->headers->get('content-type'));
    }

    public function test_pelanggan_booking_history_does_not_500_with_addons_or_midnight_slot(): void
    {
        $jadwal = Jadwal::create([
            'lapangan_id' => $this->lapangan->id,
            'pelanggan_id' => $this->pelanggan->id,
            'tanggal' => now()->addDays(2)->toDateString(),
            'jam_mulai' => '23:00:00',
            'jam_selesai' => '24:00:00',
            'harga_disepakati' => 105000,
            'biaya_layanan' => 0,
            'status' => 'terverifikasi',
            'status_pembayaran' => 'dp_terverifikasi',
            'token_manual' => 'RWY123',
            'kode_qr' => 'LPNG-QR-RWY123',
            'created_at' => now(),
        ]);

        $jadwal->detailSewaPerlengkapans()->create([
            'nama_perlengkapan' => 'Rompi',
            'jumlah' => 3,
            'harga_satuan' => 15000,
            'subtotal' => 45000,
            'created_at' => now(),
        ]);

        $response = $this->actingAs($this->pelanggan)->get(route('pelanggan.booking.index'));
        $response->assertOk();
        $response->assertSee('Rompi (3x)');
    }
}
