<?php

namespace Tests\Feature;

use App\Models\HargaMaster;
use App\Models\Jadwal;
use App\Models\Lapangan;
use App\Models\Pelanggan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PelangganProfileAndRiwayatPaymentTest extends TestCase
{
    use RefreshDatabase;

    private Pelanggan $pelanggan;

    private Lapangan $lapangan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pelanggan = Pelanggan::factory()->create([
            'nama' => 'Dimas Prasetyo',
            'email' => 'dimas.prasetyo@sports.id',
            'no_hp' => '081289341209',
            'role' => 'pelanggan',
            'email_verified_at' => now(),
        ]);

        $this->lapangan = Lapangan::create([
            'nama' => 'Gelanggang Utama Padel A',
            'kategori' => 'Padel',
            'jam_buka' => '07:00',
            'jam_tutup' => '23:00',
            'deskripsi' => 'Lapangan berstandar turnamen internasional',
        ]);

        HargaMaster::create([
            'lapangan_id' => $this->lapangan->id,
            'jenis_hari' => 'weekday',
            'jam_mulai' => '07:00',
            'jam_selesai' => '23:00',
            'harga' => 150000,
        ]);
    }

    public function test_pelanggan_profile_page_displays_account_settings_view(): void
    {
        $response = $this->actingAs($this->pelanggan)->get(route('pelanggan.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Pengaturan Akun &amp; Profil Pelanggan', false);
        $response->assertSee('Dimas Prasetyo');
        $response->assertSee('dimas.prasetyo@sports.id');
        $response->assertSee('Informasi Pribadi');
        $response->assertSee('Ubah Kata Sandi');
        $response->assertSee('Simpan Perubahan Profil');
        $response->assertSee('Perbarui Kata Sandi');
    }

    public function test_pelanggan_can_update_profile_and_phone(): void
    {
        $response = $this->actingAs($this->pelanggan)->patch(route('profile.update'), [
            'name' => 'Dimas Prasetyo Update',
            'email' => 'dimas.update@sports.id',
            'no_hp' => '081299998888',
        ]);

        $response->assertSessionHasNoErrors();

        $this->pelanggan->refresh();
        $this->assertEquals('Dimas Prasetyo Update', $this->pelanggan->nama);
        $this->assertEquals('dimas.update@sports.id', $this->pelanggan->email);
        $this->assertEquals('081299998888', $this->pelanggan->no_hp);
    }

    public function test_riwayat_booking_displays_bayar_sekarang_for_unpaid_booking(): void
    {
        $tanggal = now()->addDays(2)->toDateString();

        $unpaidJadwal = Jadwal::create([
            'lapangan_id' => $this->lapangan->id,
            'pelanggan_id' => $this->pelanggan->id,
            'tanggal' => $tanggal,
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'harga_disepakati' => 300000,
            'biaya_layanan' => 0,
            'status' => 'pending',
            'status_pembayaran' => 'belum_bayar',
            'created_at' => now(),
        ]);

        $expectedCheckoutUrl = route('checkout.index', [
            'lapangan_id' => $this->lapangan->id,
            'tanggal' => $tanggal,
            'jam_mulai' => '09:00',
            'durasi' => 2,
        ]);

        $response = $this->actingAs($this->pelanggan)->get(route('pelanggan.booking.index'));

        $response->assertStatus(200);
        $response->assertSee('Belum Dibayar');
        $response->assertSee('Bayar Sekarang');
        $response->assertSee('href="' . e($expectedCheckoutUrl) . '"', false);
        $response->assertDontSee('Buka Checkout Penuh');
        $response->assertDontSee('Selesaikan Pembayaran Booking');

        $checkoutResponse = $this->actingAs($this->pelanggan)->get($expectedCheckoutUrl);
        $checkoutResponse->assertStatus(200);
        $this->assertSame(1, Jadwal::where('pelanggan_id', $this->pelanggan->id)->count());
        $this->assertSame($unpaidJadwal->id, Jadwal::where('pelanggan_id', $this->pelanggan->id)->value('id'));
    }

    public function test_riwayat_booking_displays_tiket_for_dp_and_lunas_bookings(): void
    {
        // 1. Jadwal dengan DP terverifikasi
        $dpJadwal = Jadwal::create([
            'lapangan_id' => $this->lapangan->id,
            'pelanggan_id' => $this->pelanggan->id,
            'tanggal' => now()->addDays(3)->toDateString(),
            'jam_mulai' => '14:00',
            'jam_selesai' => '16:00',
            'harga_disepakati' => 300000,
            'biaya_layanan' => 0,
            'status' => 'terverifikasi',
            'status_pembayaran' => 'dp_terverifikasi',
            'kode_qr' => 'LPNG-QR-DP-123456',
            'token_manual' => 'DP1234',
            'created_at' => now(),
        ]);

        $response = $this->actingAs($this->pelanggan)->get(route('pelanggan.booking.index'));

        $response->assertStatus(200);
        $response->assertSee('DP 50% Terverifikasi (Siap Main)');
        $response->assertSee('Lihat E-Tiket Masuk &amp; QR', false);
    }

    public function test_pelanggan_can_download_official_tiket_pdf(): void
    {
        $jadwal = Jadwal::create([
            'lapangan_id' => $this->lapangan->id,
            'pelanggan_id' => $this->pelanggan->id,
            'tanggal' => now()->addDays(3)->toDateString(),
            'jam_mulai' => '14:00',
            'jam_selesai' => '16:00',
            'harga_disepakati' => 300000,
            'biaya_layanan' => 0,
            'status' => 'terverifikasi',
            'status_pembayaran' => 'lunas_online',
            'kode_qr' => 'LPNG-QR-LUNAS-998877',
            'token_manual' => 'LNS998',
            'created_at' => now(),
        ]);

        $response = $this->actingAs($this->pelanggan)
            ->get(route('pelanggan.booking.tiketPdf', $jadwal->id));

        $response->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));
        $this->assertStringContainsString('.pdf', (string) $response->headers->get('content-disposition'));
    }

    public function test_pelanggan_cannot_download_other_user_tiket_pdf(): void
    {
        $otherPelanggan = Pelanggan::factory()->create([
            'email' => 'other.user@sports.id',
            'role' => 'pelanggan',
        ]);

        $otherJadwal = Jadwal::create([
            'lapangan_id' => $this->lapangan->id,
            'pelanggan_id' => $otherPelanggan->id,
            'tanggal' => now()->addDays(4)->toDateString(),
            'jam_mulai' => '10:00',
            'jam_selesai' => '12:00',
            'harga_disepakati' => 300000,
            'biaya_layanan' => 0,
            'status' => 'terverifikasi',
            'status_pembayaran' => 'lunas_online',
            'created_at' => now(),
        ]);

        $response = $this->actingAs($this->pelanggan)
            ->get(route('pelanggan.booking.tiketPdf', $otherJadwal->id));

        $response->assertStatus(403);
    }

    public function test_checkout_success_page_can_download_tiket_pdf(): void
    {
        $jadwal = Jadwal::create([
            'lapangan_id' => $this->lapangan->id,
            'pelanggan_id' => $this->pelanggan->id,
            'tanggal' => now()->addDays(5)->toDateString(),
            'jam_mulai' => '18:00',
            'jam_selesai' => '20:00',
            'harga_disepakati' => 300000,
            'biaya_layanan' => 0,
            'status' => 'terverifikasi',
            'status_pembayaran' => 'lunas_online',
            'created_at' => now(),
        ]);

        $trx = \App\Models\Transaksi::create([
            'jadwal_id' => $jadwal->id,
            'order_id' => 'LPNG-TEST-TRX-12345',
            'jumlah' => 300000,
            'metode' => 'online',
            'status' => 'berhasil',
            'jenis' => 'full',
            'dibayar_pada' => now(),
        ]);

        $response = $this->actingAs($this->pelanggan)->get(route('checkout.tiketPdf', $trx->order_id));

        $response->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));
        $this->assertStringContainsString('.pdf', (string) $response->headers->get('content-disposition'));
    }

    public function test_checkout_success_and_tiket_pdf_block_incognito_guest_and_other_users_for_registered_booking(): void
    {
        $jadwal = Jadwal::create([
            'lapangan_id' => $this->lapangan->id,
            'pelanggan_id' => $this->pelanggan->id,
            'tanggal' => now()->addDays(5)->toDateString(),
            'jam_mulai' => '18:00',
            'jam_selesai' => '20:00',
            'harga_disepakati' => 300000,
            'biaya_layanan' => 0,
            'status' => 'terverifikasi',
            'status_pembayaran' => 'lunas_online',
            'token_manual' => 'SEC999',
            'kode_qr' => 'LPNG-QR-SEC999',
            'created_at' => now(),
        ]);

        $trx = \App\Models\Transaksi::create([
            'jadwal_id' => $jadwal->id,
            'order_id' => 'LPNG-SEC-ORDER-999',
            'referensi_midtrans' => 'LPNG-SEC-ORDER-999',
            'jumlah' => 300000,
            'metode' => 'online',
            'status' => 'berhasil',
            'jenis' => 'full',
            'dibayar_pada' => now(),
        ]);

        $otherUser = Pelanggan::factory()->create([
            'nama' => 'Pengguna Lain',
            'email' => 'lain@sports.id',
            'no_hp' => '081200001111',
            'role' => 'pelanggan',
            'email_verified_at' => now(),
        ]);

        // 1. Mode Incognito / tanpa login diarahkan ke halaman login (atau 401 untuk API status)
        $this->get(route('checkout.success', $trx->order_id))
            ->assertRedirect(route('login'));

        $this->get(route('checkout.tiketPdf', $trx->order_id))
            ->assertRedirect(route('login'));

        $this->getJson(route('checkout.checkStatus', $trx->order_id))
            ->assertStatus(401);

        // 2. Akun pelanggan lain ditolak dengan 403
        $this->actingAs($otherUser)
            ->get(route('checkout.success', $trx->order_id))
            ->assertStatus(403);

        $this->actingAs($otherUser)
            ->get(route('checkout.tiketPdf', $trx->order_id))
            ->assertStatus(403);

        $this->actingAs($otherUser)
            ->getJson(route('checkout.checkStatus', $trx->order_id))
            ->assertStatus(403);

        // 3. Pemilik pesanan tetap dapat mengakses halaman sukses dan status
        $this->actingAs($this->pelanggan)
            ->get(route('checkout.success', $trx->order_id))
            ->assertStatus(200)
            ->assertSee('SEC999');

        $this->actingAs($this->pelanggan)
            ->getJson(route('checkout.checkStatus', $trx->order_id))
            ->assertStatus(200)
            ->assertJson([
                'status' => 'berhasil',
                'is_paid' => true,
            ]);
    }
}
