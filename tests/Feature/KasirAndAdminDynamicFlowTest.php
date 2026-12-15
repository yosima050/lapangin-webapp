<?php

namespace Tests\Feature;

use App\Models\HargaMaster;
use App\Models\Jadwal;
use App\Models\Lapangan;
use App\Models\Pelanggan;
use App\Models\Reschedule;
use App\Models\Transaksi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KasirAndAdminDynamicFlowTest extends TestCase
{
    use RefreshDatabase;

    protected Pelanggan $admin;
    protected Pelanggan $kasir;
    protected Lapangan $lapangan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Pelanggan::create([
            'nama' => 'Admin Venue',
            'email' => 'admin.venue@lapangin.com',
            'no_hp' => '081211112222',
            'password_hash' => bcrypt('password123'),
            'role' => 'admin',
        ]);

        $this->kasir = Pelanggan::create([
            'nama' => 'Kasir POS Arena',
            'email' => 'kasir.pos@lapangin.com',
            'no_hp' => '081233334444',
            'password_hash' => bcrypt('password123'),
            'role' => 'kasir',
        ]);

        $this->lapangan = Lapangan::create([
            'nama' => 'Lapangan 1 - Vinyl Pro',
            'kategori' => 'Futsal',
            'jam_buka' => '08:00:00',
            'jam_tutup' => '23:00:00',
            'deskripsi' => 'Lantai vinyl interlock',
        ]);

        HargaMaster::create([
            'lapangan_id' => $this->lapangan->id,
            'jenis_hari' => 'weekday',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '23:00:00',
            'harga' => 120000,
        ]);

        HargaMaster::create([
            'lapangan_id' => $this->lapangan->id,
            'jenis_hari' => 'weekend',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '23:00:00',
            'harga' => 150000,
        ]);
    }

    public function test_kasir_can_record_walkin_booking_dynamically(): void
    {
        $payload = [
            'nama_tamu' => 'Tim Spartan FC',
            'no_wa_tamu' => '081299998888',
            'lapangan_id' => $this->lapangan->id,
            'tanggal' => now('Asia/Jakarta')->addDay()->toDateString(),
            'jam_mulai' => '14:00',
            'durasi' => 2,
            'payType' => 'full',
        ];

        $response = $this->actingAs($this->kasir)->post(route('kasir.walkin.store'), $payload);

        $response->assertRedirect();
        $this->assertDatabaseHas('jadwals', [
            'nama_tamu' => 'Tim Spartan FC',
            'lapangan_id' => $this->lapangan->id,
            'status_pembayaran' => 'lunas_kasir',
        ]);

        $this->assertDatabaseHas('transaksis', [
            'jenis' => 'full',
            'metode' => 'tunai',
            'status' => 'berhasil',
        ]);
    }

    public function test_kasir_can_process_checkin_and_settlement_dynamically(): void
    {
        $jadwal = Jadwal::create([
            'lapangan_id' => $this->lapangan->id,
            'nama_tamu' => 'Budi Santos',
            'no_wa_tamu' => '081277776666',
            'tanggal' => now()->toDateString(),
            'jam_mulai' => '19:00:00',
            'jam_selesai' => '21:00:00',
            'harga_disepakati' => 240000,
            'biaya_layanan' => 0,
            'status_pembayaran' => 'dp_terverifikasi',
            'status' => 'pending',
            'kode_qr' => 'LPGN-TEST-9999',
            'token_manual' => 'TEST99',
            'sewa_rompi' => 0,
            'sewa_bola' => 0,
            'denda_pembatalan' => 0,
            'created_at' => now(),
        ]);

        Transaksi::create([
            'jadwal_id' => $jadwal->id,
            'jenis' => 'dp',
            'jumlah' => 120000,
            'metode' => 'online',
            'status' => 'berhasil',
            'dibayar_pada' => now(),
        ]);

        $response = $this->actingAs($this->kasir)->post(route('kasir.checkin', $jadwal->id), [
            'metode' => 'tunai',
            'jumlah' => 120000,
            'catatan' => 'Pelunasan di resepsionis meja depan',
        ]);

        $response->assertRedirect();

        $jadwal->refresh();
        $this->assertSame('lunas_kasir', $jadwal->status_pembayaran);
        $this->assertSame('terverifikasi', $jadwal->status);

        $this->assertDatabaseHas('transaksis', [
            'jadwal_id' => $jadwal->id,
            'jenis' => 'pelunasan',
            'jumlah' => 120000,
            'metode' => 'tunai',
        ]);
    }

    public function test_kasir_can_approve_and_reject_reschedule_dynamically(): void
    {
        $jadwal = Jadwal::create([
            'lapangan_id' => $this->lapangan->id,
            'nama_tamu' => 'Dimas Pemohon',
            'no_wa_tamu' => '081255554444',
            'tanggal' => now()->addDays(2)->toDateString(),
            'jam_mulai' => '10:00:00',
            'jam_selesai' => '12:00:00',
            'harga_disepakati' => 240000,
            'biaya_layanan' => 0,
            'status_pembayaran' => 'dp_terverifikasi',
            'status' => 'terverifikasi',
            'created_at' => now(),
        ]);

        $reschedule = Reschedule::create([
            'jadwal_id' => $jadwal->id,
            'tanggal_baru' => now()->addDays(3)->toDateString(),
            'jam_mulai_baru' => '14:00:00',
            'jam_selesai_baru' => '16:00:00',
            'status' => 'diajukan',
            'alasan_pengajuan' => 'Anggota tim sakit',
            'created_at' => now(),
        ]);

        // Test Approve
        $response = $this->actingAs($this->kasir)->post(route('kasir.reschedule.approve', $reschedule->id), [
            'catatan' => 'Reschedule disetujui',
        ]);

        $response->assertRedirect(route('kasir.reschedule'));

        $reschedule->refresh();
        $jadwal->refresh();

        $this->assertSame('disetujui', $reschedule->status);
        $this->assertSame($reschedule->tanggal_baru->toDateString(), $jadwal->tanggal->toDateString());
        $this->assertSame('14:00:00', $jadwal->jam_mulai);

        // Test Reject on new request
        $reschedule2 = Reschedule::create([
            'jadwal_id' => $jadwal->id,
            'tanggal_baru' => now()->addDays(4)->toDateString(),
            'jam_mulai_baru' => '18:00:00',
            'jam_selesai_baru' => '20:00:00',
            'status' => 'diajukan',
            'alasan_pengajuan' => 'Bentrok jadwal kerja',
            'created_at' => now(),
        ]);

        $responseReject = $this->actingAs($this->kasir)->post(route('kasir.reschedule.reject', $reschedule2->id), [
            'alasan' => 'Slot bentrok',
        ]);

        $responseReject->assertRedirect(route('kasir.reschedule'));
        $reschedule2->refresh();
        $this->assertSame('ditolak', $reschedule2->status);
        $this->assertStringContainsString('Slot bentrok', (string) $reschedule2->jadwal->fresh()->catatan_kasir);
    }

    public function test_walkin_badminton_pricing_and_lpng_prefix_match_katalog(): void
    {
        $badminton = Lapangan::create([
            'nama' => 'Badminton Court 1 & 2 (Karpet Yonex)',
            'kategori' => 'Badminton',
            'jam_buka' => '08:00:00',
            'jam_tutup' => '23:00:00',
        ]);

        HargaMaster::create([
            'lapangan_id' => $badminton->id,
            'jenis_hari' => 'weekday',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '18:00:00',
            'harga' => 60000,
        ]);

        HargaMaster::create([
            'lapangan_id' => $badminton->id,
            'jenis_hari' => 'weekend',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '18:00:00',
            'harga' => 60000,
        ]);

        $tanggal = now()->next(\Carbon\Carbon::WEDNESDAY)->toDateString();

        $this->actingAs($this->kasir)->post(route('kasir.walkin.store'), [
            'nama_tamu' => 'Pelanggan Badminton',
            'no_wa_tamu' => '081233339999',
            'lapangan_id' => $badminton->id,
            'tanggal' => $tanggal,
            'jam_mulai' => '14:00',
            'durasi' => 2,
            'payType' => 'full',
        ])->assertRedirect();

        $jadwal = Jadwal::where('lapangan_id', $badminton->id)->firstOrFail();
        $this->assertEquals(120000.0, (float) $jadwal->harga_disepakati);
        $this->assertStringStartsWith('LPNG-', (string) $jadwal->kode_qr);
        $this->assertSame(6, strlen((string) $jadwal->token_manual));

        // Pastikan halaman jadwal menampilkan rasio okupansi berpenyebut dan tidak fallback lintas tanggal
        $jadwalPage = $this->actingAs($this->kasir)->get(route('kasir.jadwal', ['tanggal' => $tanggal, 'lapangan_id' => $badminton->id]));
        $jadwalPage->assertOk();
        $jadwalPage->assertSee('2/');
    }

    public function test_kasir_transaksi_defaults_to_today_shift_and_supports_all_period(): void
    {
        $oldJadwal = Jadwal::create([
            'lapangan_id' => $this->lapangan->id,
            'nama_tamu' => 'Tamu Oktober',
            'no_wa_tamu' => '081200001111',
            'tanggal' => now()->subDays(15)->toDateString(),
            'jam_mulai' => '10:00:00',
            'jam_selesai' => '11:00:00',
            'harga_disepakati' => 120000,
            'biaya_layanan' => 0,
            'sewa_rompi' => 0,
            'sewa_bola' => 0,
            'denda_pembatalan' => 0,
            'status_pembayaran' => 'lunas_kasir',
            'status' => 'terverifikasi',
            'created_at' => now()->subDays(15),
        ]);

        Transaksi::create([
            'jadwal_id' => $oldJadwal->id,
            'order_id' => 'LPNG-OLD-001',
            'jenis' => 'full',
            'jumlah' => 120000,
            'metode' => 'tunai',
            'status' => 'berhasil',
            'dibayar_pada' => now()->subDays(15),
        ]);

        $todayJadwal = Jadwal::create([
            'lapangan_id' => $this->lapangan->id,
            'nama_tamu' => 'Tamu Hari Ini',
            'no_wa_tamu' => '081200002222',
            'tanggal' => now('Asia/Jakarta')->toDateString(),
            'jam_mulai' => '16:00:00',
            'jam_selesai' => '17:00:00',
            'harga_disepakati' => 120000,
            'biaya_layanan' => 0,
            'sewa_rompi' => 0,
            'sewa_bola' => 0,
            'denda_pembatalan' => 0,
            'status_pembayaran' => 'lunas_kasir',
            'status' => 'terverifikasi',
            'created_at' => now('Asia/Jakarta'),
        ]);

        Transaksi::create([
            'jadwal_id' => $todayJadwal->id,
            'order_id' => 'LPNG-TODAY-001',
            'jenis' => 'full',
            'jumlah' => 120000,
            'metode' => 'tunai',
            'status' => 'berhasil',
            'dibayar_pada' => now('Asia/Jakarta'),
        ]);

        $redirectResp = $this->actingAs($this->kasir)->get(route('kasir.transaksi'));
        $redirectResp->assertRedirect(route('kasir.tutup-shift'));

        $shiftResp = $this->actingAs($this->kasir)->get(route('kasir.tutup-shift'));
        $shiftResp->assertOk();
        $shiftResp->assertSee('Tamu Hari Ini');
        $shiftResp->assertDontSee('Tamu Oktober');
    }

    public function test_kasir_reschedule_blocks_identical_or_conflicting_approval(): void
    {
        $targetDate = now()->addDays(3)->toDateString();
        $jadwal = Jadwal::create([
            'lapangan_id' => $this->lapangan->id,
            'nama_tamu' => 'Pemohon Identik',
            'no_wa_tamu' => '081244445555',
            'tanggal' => $targetDate,
            'jam_mulai' => '10:00:00',
            'jam_selesai' => '12:00:00',
            'harga_disepakati' => 240000,
            'biaya_layanan' => 0,
            'sewa_rompi' => 0,
            'sewa_bola' => 0,
            'denda_pembatalan' => 0,
            'status_pembayaran' => 'dp_terverifikasi',
            'status' => 'terverifikasi',
            'created_at' => now(),
        ]);

        $identicalReschedule = Reschedule::create([
            'jadwal_id' => $jadwal->id,
            'tanggal_baru' => $targetDate,
            'jam_mulai_baru' => '10:00:00',
            'jam_selesai_baru' => '12:00:00',
            'status' => 'diajukan',
            'alasan_pengajuan' => 'Uji identik',
            'created_at' => now(),
        ]);

        $viewResp = $this->actingAs($this->kasir)->get(route('kasir.reschedule', ['id' => $identicalReschedule->id]));
        $viewResp->assertOk();
        $viewResp->assertSee('Jadwal Pengganti Identik');
        $viewResp->assertSee('Tidak Dapat Disetujui');

        $approveResp = $this->actingAs($this->kasir)
            ->post(route('kasir.reschedule.approve', $identicalReschedule->id), ['catatan' => 'Paksa']);
        $approveResp->assertSessionHasErrors('slot');
        $this->assertSame('diajukan', $identicalReschedule->fresh()->status);
    }

    public function test_admin_can_store_new_kasir_account_dynamically(): void
    {
        $payload = [
            'nama' => 'Staf Baru POS',
            'email' => 'staf.baru@lapangin.id',
            'password' => 'PasswordRahasia123',
            'no_hp' => '081299990000',
        ];

        $response = $this->actingAs($this->admin)->post(route('admin.pegawai.store'), $payload);

        $response->assertRedirect(route('admin.pegawai.index'));

        $this->assertDatabaseHas('pelanggans', [
            'nama' => 'Staf Baru POS',
            'email' => 'staf.baru@lapangin.id',
            'role' => 'kasir',
        ]);
    }

    public function test_deactivated_kasir_is_immediately_logged_out_and_blocked(): void
    {
        $this->actingAs($this->admin)
            ->patch(route('admin.pegawai.toggle-status', $this->kasir->id))
            ->assertRedirect(route('admin.pegawai.index'));

        $deactivatedKasir = $this->kasir->fresh();
        $this->assertFalse($deactivatedKasir->is_active);

        $response = $this->actingAs($deactivatedKasir)->get(route('kasir.index'));
        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();

        $jsonResponse = $this->actingAs($deactivatedKasir)->getJson(route('kasir.search', ['q' => 'test']));
        $jsonResponse->assertStatus(401);
        $this->assertGuest();
    }

    public function test_kasir_tutup_shift_is_separated_and_only_shows_today_transactions(): void
    {
        $oldJadwal = Jadwal::create([
            'lapangan_id' => $this->lapangan->id,
            'nama_tamu' => 'Tamu Minggu Lalu',
            'no_wa_tamu' => '081211112222',
            'tanggal' => now('Asia/Jakarta')->subDays(5)->toDateString(),
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '10:00:00',
            'harga_disepakati' => 100000,
            'biaya_layanan' => 0,
            'sewa_rompi' => 0,
            'sewa_bola' => 0,
            'denda_pembatalan' => 0,
            'status_pembayaran' => 'lunas_kasir',
            'status' => 'terverifikasi',
            'created_at' => now('Asia/Jakarta')->subDays(5),
        ]);

        Transaksi::create([
            'jadwal_id' => $oldJadwal->id,
            'order_id' => 'LPNG-OLD-SHIFT',
            'jenis' => 'full',
            'jumlah' => 100000,
            'metode' => 'tunai',
            'status' => 'berhasil',
            'dibayar_pada' => now('Asia/Jakarta')->subDays(5),
        ]);

        $todayJadwal = Jadwal::create([
            'lapangan_id' => $this->lapangan->id,
            'nama_tamu' => 'Tamu Shift Hari Ini',
            'no_wa_tamu' => '081233334444',
            'tanggal' => now('Asia/Jakarta')->toDateString(),
            'jam_mulai' => '11:00:00',
            'jam_selesai' => '12:00:00',
            'harga_disepakati' => 150000,
            'biaya_layanan' => 0,
            'sewa_rompi' => 0,
            'sewa_bola' => 0,
            'denda_pembatalan' => 0,
            'status_pembayaran' => 'lunas_kasir',
            'status' => 'terverifikasi',
            'created_at' => now('Asia/Jakarta'),
        ]);

        Transaksi::create([
            'jadwal_id' => $todayJadwal->id,
            'order_id' => 'LPNG-TODAY-SHIFT',
            'jenis' => 'full',
            'jumlah' => 150000,
            'metode' => 'tunai',
            'status' => 'berhasil',
            'dibayar_pada' => now('Asia/Jakarta'),
        ]);

        // Route lama /kasir/transaksi langsung diarahkan ke Tutup Shift
        $trxResp = $this->actingAs($this->kasir)->get(route('kasir.transaksi', ['periode' => 'semua']));
        $trxResp->assertRedirect(route('kasir.tutup-shift'));

        // Halaman Tutup Shift hanya memuat transaksi hari ini dan tidak punya filter 7 Hari / Semua
        $shiftResp = $this->actingAs($this->kasir)->get(route('kasir.tutup-shift', ['periode' => 'semua']));
        $shiftResp->assertOk();
        $shiftResp->assertSee('Formulir Rekonsiliasi Tutup Shift');
        $shiftResp->assertSee('Tamu Shift Hari Ini');
        $shiftResp->assertDontSee('Tamu Minggu Lalu');
        $shiftResp->assertDontSee('7 Hari');
    }
}
