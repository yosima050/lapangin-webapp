<?php

namespace Tests\Feature;

use App\Models\HargaMaster;
use App\Models\Jadwal;
use App\Models\Lapangan;
use App\Models\Pelanggan;
use App\Models\Perlengkapan;
use App\Models\Transaksi;
use App\Services\GuestAccountProvisioner;
use App\Services\PaymentService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Mockery;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_expire_blocks_unauthenticated_and_other_users_and_allows_owner(): void
    {
        $owner = Pelanggan::factory()->create(['role' => 'pelanggan']);
        $attacker = Pelanggan::factory()->create(['role' => 'pelanggan']);

        $lapangan = Lapangan::create([
            'nama' => 'Lapangan Uji Keamanan',
            'kategori' => 'Futsal',
            'jam_buka' => '08:00:00',
            'jam_tutup' => '23:00:00',
            'deskripsi' => 'Lapangan uji keamanan',
        ]);

        $jadwal = Jadwal::create([
            'lapangan_id' => $lapangan->id,
            'pelanggan_id' => $owner->id,
            'tanggal' => now()->addDays(2)->toDateString(),
            'jam_mulai' => '10:00:00',
            'jam_selesai' => '11:00:00',
            'harga_disepakati' => 100000,
            'biaya_layanan' => 0,
            'status_pembayaran' => 'belum_bayar',
            'status' => 'pending',
            'sewa_rompi' => 0,
            'sewa_bola' => 0,
            'denda_pembatalan' => 0,
            'created_at' => now(),
        ]);

        Transaksi::create([
            'jadwal_id' => $jadwal->id,
            'order_id' => 'LPNG-IDOR-TEST-01',
            'jumlah' => 100000,
            'jenis' => 'full',
            'metode' => 'online',
            'status' => 'pending',
        ]);

        // 1. Belum login ditolak 401
        $this->withServerVariables(['REMOTE_ADDR' => '10.10.1.1'])
            ->postJson(route('checkout.expire', $jadwal->id))
            ->assertStatus(401);

        // 2. User lain ditolak 403 dan jadwal tetap pending
        $this->withServerVariables(['REMOTE_ADDR' => '10.10.1.2'])
            ->actingAs($attacker)
            ->postJson(route('checkout.expire', $jadwal->id))
            ->assertStatus(403);

        $this->assertDatabaseHas('jadwals', [
            'id' => $jadwal->id,
            'status' => 'pending',
        ]);

        // 3. ID bukan UUID mengembalikan 404
        $this->withServerVariables(['REMOTE_ADDR' => '10.10.1.3'])
            ->actingAs($owner)
            ->postJson(route('checkout.expire', 'bukan-uuid'))
            ->assertStatus(404);

        // 4. Pemilik pesanan diizinkan membatalkan hold slot
        $this->withServerVariables(['REMOTE_ADDR' => '10.10.1.4'])
            ->actingAs($owner)
            ->postJson(route('checkout.expire', $jadwal->id))
            ->assertOk()
            ->assertJson(['status' => 'cancelled']);

        $this->assertDatabaseHas('jadwals', [
            'id' => $jadwal->id,
            'status' => 'dibatalkan',
        ]);

        $this->assertDatabaseHas('transaksis', [
            'jadwal_id' => $jadwal->id,
            'status' => 'gagal',
        ]);
    }

    public function test_check_email_is_throttled_after_ten_requests_per_minute(): void
    {
        $ip = ['REMOTE_ADDR' => '10.10.2.10'];

        for ($i = 1; $i <= 10; $i++) {
            $this->withServerVariables($ip)
                ->postJson(route('register.check-email'), ['email' => "uji{$i}@example.com"])
                ->assertOk();
        }

        $this->withServerVariables($ip)
            ->postJson(route('register.check-email'), ['email' => 'uji11@example.com'])
            ->assertStatus(429);
    }

    public function test_forgot_password_returns_uniform_response_and_is_throttled(): void
    {
        Notification::fake();

        $pelanggan = Pelanggan::factory()->create([
            'email' => 'terdaftar@sports.id',
        ]);

        $ipA = ['REMOTE_ADDR' => '10.10.3.1'];
        $resKnown = $this->withServerVariables($ipA)
            ->post('/forgot-password', ['email' => $pelanggan->email]);

        $resKnown->assertRedirect();
        $resKnown->assertSessionHasNoErrors();
        $knownStatus = session('status');

        $ipB = ['REMOTE_ADDR' => '10.10.3.2'];
        $resUnknown = $this->withServerVariables($ipB)
            ->post('/forgot-password', ['email' => 'tidakada@sports.id']);

        $resUnknown->assertRedirect();
        $resUnknown->assertSessionHasNoErrors();
        $unknownStatus = session('status');

        $this->assertNotEmpty($knownStatus);
        $this->assertSame($knownStatus, $unknownStatus);

        // Uji rate limit 5x per menit dari IP yang sama
        $ipLimit = ['REMOTE_ADDR' => '10.10.3.3'];
        for ($i = 1; $i <= 5; $i++) {
            $this->withServerVariables($ipLimit)
                ->post('/forgot-password', ['email' => "spam{$i}@sports.id"])
                ->assertRedirect();
        }

        $this->withServerVariables($ipLimit)
            ->post('/forgot-password', ['email' => 'spam6@sports.id'])
            ->assertStatus(429);
    }

    public function test_verify_otp_route_is_throttled_and_invalidates_otp_after_five_failures(): void
    {
        // 1. Spam endpoint tanpa sesi tetap kena HTTP 429 pada request ke-7
        $ipSpam = ['REMOTE_ADDR' => '10.10.4.1'];
        for ($i = 1; $i <= 6; $i++) {
            $this->withServerVariables($ipSpam)
                ->post(route('register.otp.verify'), ['otp' => '000000'])
                ->assertRedirect();
        }

        $this->withServerVariables($ipSpam)
            ->post(route('register.otp.verify'), ['otp' => '000000'])
            ->assertStatus(429);

        // 2. Sesi OTP valid dinonaktifkan setelah 5 kali percobaan salah
        $ipSession = ['REMOTE_ADDR' => '10.10.4.2'];
        $email = 'otp.hardening@sports.id';

        $this->withSession([
            'register_data' => [
                'name' => 'Pemain Uji OTP',
                'email' => $email,
                'no_hp' => '081234567890',
                'password' => 'Password123!',
                'otp' => '123456',
                'attempts' => 0,
                'expires_at' => Carbon::now()->addMinutes(5)->toIso8601String(),
            ],
        ]);

        for ($i = 1; $i <= 5; $i++) {
            $res = $this->withServerVariables($ipSession)
                ->post(route('register.otp.verify'), ['otp' => '999999']);
            $res->assertSessionHasErrors(['otp']);
        }

        $regData = session('register_data');
        $this->assertNull($regData['otp']);

        // Bersihkan rate limiter agar pengecekan jatuh ke guard OTP terbatalkan
        RateLimiter::clear('verify-otp:10.10.4.2|' . $email);

        $retryWithOriginalOtp = $this->withServerVariables(['REMOTE_ADDR' => '10.10.4.3'])
            ->post(route('register.otp.verify'), ['otp' => '123456']);
        $retryWithOriginalOtp->assertSessionHasErrors(['otp']);

        $this->assertDatabaseMissing('pelanggans', ['email' => $email]);
    }

    public function test_admin_perlengkapan_show_does_not_return_500(): void
    {
        $admin = Pelanggan::factory()->create(['role' => 'admin']);
        $perlengkapan = Perlengkapan::create([
            'nama' => 'Rompi Latihan',
            'deskripsi' => 'Rompi latihan tim',
            'harga' => 15000,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.perlengkapan.index'))
            ->assertOk();

        // Route resource memakai ->except(['show']), sehingga GET /admin/perlengkapan/{id}
        // mengembalikan 405 Method Not Allowed (karena URI cocok dengan PUT/PATCH/DELETE), bukan 500.
        $this->actingAs($admin)
            ->get('/admin/perlengkapan/' . $perlengkapan->id)
            ->assertStatus(405);

        $this->actingAs($admin)
            ->get('/admin/perlengkapan/' . Str::uuid()->toString())
            ->assertStatus(405);
    }

    public function test_register_mail_failure_hides_internal_configuration_message(): void
    {
        Mail::shouldReceive('to')
            ->once()
            ->andThrow(new \RuntimeException('SMTP connection refused by host'));

        $response = $this->withServerVariables(['REMOTE_ADDR' => '10.10.6.1'])
            ->post('/register', [
                'name' => 'Pemain Uji Mail',
                'email' => 'pemain.mail@sports.id',
                'no_hp' => '081234567891',
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
            ]);

        $response->assertSessionHasErrors(['email']);
        $errorMessage = (string) collect(session('errors')->get('email'))->first();

        $this->assertStringNotContainsStringIgnoringCase('konfigurasi', $errorMessage);
        $this->assertStringNotContainsStringIgnoringCase('smtp', $errorMessage);
        $this->assertStringNotContainsStringIgnoringCase('mail server', $errorMessage);
    }

    public function test_auto_claim_does_not_steal_registered_customers_bookings_via_phone(): void
    {
        $victim = Pelanggan::factory()->create([
            'nama' => 'Korban Terdaftar',
            'email' => 'korban@sports.id',
            'no_hp' => '081233334444',
            'role' => 'pelanggan',
            'email_verified_at' => now(),
        ]);

        $lapangan = Lapangan::create([
            'nama' => 'Lapangan W01',
            'kategori' => 'Futsal',
            'jam_buka' => '08:00:00',
            'jam_tutup' => '23:00:00',
            'deskripsi' => 'Lapangan uji W01',
        ]);

        $victimJadwal = Jadwal::create([
            'lapangan_id' => $lapangan->id,
            'pelanggan_id' => $victim->id,
            'nama_tamu' => $victim->nama,
            'no_wa_tamu' => '081233334444',
            'tanggal' => now()->addDays(2)->toDateString(),
            'jam_mulai' => '18:00:00',
            'jam_selesai' => '19:00:00',
            'harga_disepakati' => 150000,
            'biaya_layanan' => 0,
            'status_pembayaran' => 'lunas_online',
            'status' => 'terverifikasi',
            'sewa_rompi' => 0,
            'sewa_bola' => 0,
            'denda_pembatalan' => 0,
            'created_at' => now(),
        ]);

        // Siapkan shadow account tamu asli + jadwal tamu dengan nomor HP yang sama
        $shadowOnly = Pelanggan::create([
            'nama' => 'Bayangan Tamu',
            'email' => 'guest_081233334444_99@lapangin.local',
            'no_hp' => '081233334444',
            'password_hash' => bcrypt('random'),
            'role' => 'pelanggan',
            'email_verified_at' => null,
            'is_active' => true,
        ]);

        $guestJadwal = Jadwal::create([
            'lapangan_id' => $lapangan->id,
            'pelanggan_id' => $shadowOnly->id,
            'nama_tamu' => 'Bayangan Tamu',
            'no_wa_tamu' => '081233334444',
            'tanggal' => now()->addDays(3)->toDateString(),
            'jam_mulai' => '19:00:00',
            'jam_selesai' => '20:00:00',
            'harga_disepakati' => 150000,
            'biaya_layanan' => 0,
            'status_pembayaran' => 'lunas_online',
            'status' => 'terverifikasi',
            'sewa_rompi' => 0,
            'sewa_bola' => 0,
            'denda_pembatalan' => 0,
            'created_at' => now(),
        ]);

        $this->withSession([
            'google_complete_user' => [
                'nama' => 'Penyerang Google',
                'email' => 'attacker.google@gmail.com',
            ],
        ])->post(route('auth.google.complete.store'), [
            'nama' => 'Penyerang Google',
            'no_hp' => '081233334444',
        ])->assertRedirect();

        $attacker = Pelanggan::where('email', 'attacker.google@gmail.com')->first();
        $this->assertNotNull($attacker);

        // Booking milik akun terdaftar korban HARUS tetap milik korban
        $this->assertSame($victim->id, $victimJadwal->fresh()->pelanggan_id);
        $this->assertNotNull($victim->fresh());

        // Booking milik akun bayangan tamu (guest_*@lapangin.local) tetap ter-claim
        $this->assertSame($attacker->id, $guestJadwal->fresh()->pelanggan_id);
    }

    public function test_checkout_pay_blocks_claiming_unowned_and_repaying_paid_booking_id(): void
    {
        $owner = Pelanggan::factory()->create(['role' => 'pelanggan']);
        $attacker = Pelanggan::factory()->create(['role' => 'pelanggan']);

        $lapangan = Lapangan::create([
            'nama' => 'Lapangan W02',
            'kategori' => 'Futsal',
            'jam_buka' => '08:00:00',
            'jam_tutup' => '23:00:00',
            'deskripsi' => 'Lapangan uji W02',
        ]);

        // 1. Booking walk-in tanpa akun (pelanggan_id = null)
        $unownedJadwal = Jadwal::create([
            'lapangan_id' => $lapangan->id,
            'pelanggan_id' => null,
            'nama_tamu' => 'Tamu Walkin',
            'no_wa_tamu' => '081200009999',
            'tanggal' => now()->addDays(2)->toDateString(),
            'jam_mulai' => '10:00:00',
            'jam_selesai' => '11:00:00',
            'harga_disepakati' => 150000,
            'biaya_layanan' => 0,
            'status_pembayaran' => 'belum_bayar',
            'status' => 'pending',
            'sewa_rompi' => 0,
            'sewa_bola' => 0,
            'denda_pembatalan' => 0,
            'created_at' => now(),
        ]);

        $this->actingAs($attacker)
            ->postJson(route('checkout.pay'), [
                'booking_id' => $unownedJadwal->id,
                'tipe_bayar' => 'full',
            ])
            ->assertStatus(403);

        $this->assertNull($unownedJadwal->fresh()->pelanggan_id);

        // 2. Booking milik sendiri yang sudah lunas tidak boleh diproses ulang di checkout/pay
        $paidJadwal = Jadwal::create([
            'lapangan_id' => $lapangan->id,
            'pelanggan_id' => $owner->id,
            'tanggal' => now()->addDays(2)->toDateString(),
            'jam_mulai' => '12:00:00',
            'jam_selesai' => '13:00:00',
            'harga_disepakati' => 150000,
            'biaya_layanan' => 0,
            'status_pembayaran' => 'lunas_online',
            'status' => 'terverifikasi',
            'sewa_rompi' => 0,
            'sewa_bola' => 0,
            'denda_pembatalan' => 0,
            'created_at' => now(),
        ]);

        $this->actingAs($owner)
            ->postJson(route('checkout.pay'), [
                'booking_id' => $paidJadwal->id,
                'tipe_bayar' => 'full',
            ])
            ->assertStatus(422);
    }

    public function test_midtrans_webhooks_enforce_gross_amount_and_prevent_downgrade_of_paid_booking(): void
    {
        $serverKey = 'SB-Mid-server-SEC-TEST';
        Config::set('services.midtrans.server_key', $serverKey);

        $owner = Pelanggan::factory()->create(['role' => 'pelanggan']);
        $lapangan = Lapangan::create([
            'nama' => 'Lapangan W03',
            'kategori' => 'Futsal',
            'jam_buka' => '08:00:00',
            'jam_tutup' => '23:00:00',
            'deskripsi' => 'Lapangan uji W03',
        ]);

        $jadwal = Jadwal::create([
            'lapangan_id' => $lapangan->id,
            'pelanggan_id' => $owner->id,
            'tanggal' => now()->addDays(2)->toDateString(),
            'jam_mulai' => '14:00:00',
            'jam_selesai' => '15:00:00',
            'harga_disepakati' => 200000,
            'biaya_layanan' => 0,
            'status_pembayaran' => 'lunas_online',
            'status' => 'terverifikasi',
            'sewa_rompi' => 0,
            'sewa_bola' => 0,
            'denda_pembatalan' => 0,
            'created_at' => now(),
        ]);

        $orderId = 'LPNG-W03-PAID-01';
        $transaksi = Transaksi::create([
            'jadwal_id' => $jadwal->id,
            'order_id' => $orderId,
            'referensi_midtrans' => $orderId,
            'jenis' => 'full',
            'jumlah' => 200000,
            'metode' => 'online',
            'status' => 'berhasil',
            'dibayar_pada' => now(),
        ]);

        // 1. Gross amount tidak cocok ditolak 400 di kedua endpoint webhook
        $badAmount = '1000.00';
        $badAmountSig = hash('sha512', $orderId . '200' . $badAmount . $serverKey);

        $this->postJson(route('midtrans.webhook'), [
            'order_id' => $orderId,
            'status_code' => '200',
            'gross_amount' => $badAmount,
            'signature_key' => $badAmountSig,
            'transaction_status' => 'settlement',
        ])->assertStatus(400);

        $this->postJson(route('midtrans.notification'), [
            'order_id' => $orderId,
            'status_code' => '200',
            'gross_amount' => $badAmount,
            'signature_key' => $badAmountSig,
            'transaction_status' => 'settlement',
        ])->assertStatus(400);

        // 2. Webhook expire untuk transaksi yang sudah berhasil tidak boleh men-downgrade jadwal/transaksi
        $validAmount = '200000.00';
        $expireSig = hash('sha512', $orderId . '200' . $validAmount . $serverKey);

        $this->postJson(route('midtrans.webhook'), [
            'order_id' => $orderId,
            'status_code' => '200',
            'gross_amount' => $validAmount,
            'signature_key' => $expireSig,
            'transaction_status' => 'expire',
        ])->assertOk();

        $this->postJson(route('midtrans.notification'), [
            'order_id' => $orderId,
            'status_code' => '200',
            'gross_amount' => $validAmount,
            'signature_key' => $expireSig,
            'transaction_status' => 'expire',
        ])->assertOk();

        $this->assertSame('berhasil', $transaksi->fresh()->status);
        $this->assertSame('terverifikasi', $jadwal->fresh()->status);
        $this->assertSame('lunas_online', $jadwal->fresh()->status_pembayaran);
    }

    public function test_admin_harga_show_does_not_return_500(): void
    {
        $admin = Pelanggan::factory()->create(['role' => 'admin']);
        $lapangan = Lapangan::create([
            'nama' => 'Lapangan W04',
            'kategori' => 'Futsal',
            'jam_buka' => '08:00:00',
            'jam_tutup' => '23:00:00',
            'deskripsi' => 'Lapangan uji W04',
        ]);
        $harga = HargaMaster::create([
            'lapangan_id' => $lapangan->id,
            'jenis_hari' => 'weekday',
            'jam_mulai' => '08:00',
            'jam_selesai' => '18:00',
            'harga' => 120000,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.harga.index'))
            ->assertOk();

        $this->actingAs($admin)
            ->get('/admin/harga/' . $harga->id)
            ->assertStatus(405);

        $this->actingAs($admin)
            ->get('/admin/harga/' . Str::uuid()->toString())
            ->assertStatus(405);
    }

    public function test_checkout_pay_midtrans_exception_hides_raw_internal_error_message(): void
    {
        $pelanggan = Pelanggan::factory()->create(['role' => 'pelanggan']);
        $lapangan = Lapangan::create([
            'nama' => 'Lapangan W05',
            'kategori' => 'Futsal',
            'jam_buka' => '08:00:00',
            'jam_tutup' => '23:00:00',
            'deskripsi' => 'Lapangan uji W05',
        ]);
        HargaMaster::create([
            'lapangan_id' => $lapangan->id,
            'jenis_hari' => 'weekday',
            'jam_mulai' => '08:00',
            'jam_selesai' => '23:00',
            'harga' => 150000,
        ]);
        HargaMaster::create([
            'lapangan_id' => $lapangan->id,
            'jenis_hari' => 'weekend',
            'jam_mulai' => '08:00',
            'jam_selesai' => '23:00',
            'harga' => 150000,
        ]);

        $mockPayment = Mockery::mock(PaymentService::class);
        $mockPayment->shouldReceive('createSnapToken')
            ->once()
            ->andThrow(new \RuntimeException('Midtrans HTTP 500 secret-key-leak'));
        $this->app->instance(PaymentService::class, $mockPayment);

        $response = $this->actingAs($pelanggan)
            ->postJson(route('checkout.pay'), [
                'lapangan_id' => $lapangan->id,
                'tanggal' => now()->addDays(2)->toDateString(),
                'jam_mulai' => '10:00',
                'durasi' => 1,
                'tipe_bayar' => 'dp',
            ]);

        $response->assertStatus(422);
        $message = (string) $response->json('message');
        $this->assertStringNotContainsString('secret-key-leak', $message);
        $this->assertStringNotContainsString('Midtrans HTTP 500', $message);
    }
}
