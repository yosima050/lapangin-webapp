<?php

namespace Tests\Feature;

use App\Models\HargaMaster;
use App\Models\Lapangan;
use App\Models\Pelanggan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminLapanganCrudTest extends TestCase
{
    use RefreshDatabase;

    private Pelanggan $admin;
    private Pelanggan $pelangganBiasa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Pelanggan::create([
            'nama' => 'Admin Test',
            'email' => 'admin.test@lapangin.com',
            'no_hp' => '081299990001',
            'password_hash' => bcrypt('password123'),
            'role' => 'admin',
        ]);

        $this->pelangganBiasa = Pelanggan::create([
            'nama' => 'User Biasa',
            'email' => 'user.biasa@lapangin.com',
            'no_hp' => '081299990002',
            'password_hash' => bcrypt('password123'),
            'role' => 'pelanggan',
        ]);
    }

    public function test_non_admin_cannot_access_admin_routes(): void
    {
        $responseUnauth = $this->get(route('admin.lapangan.index'));
        $responseUnauth->assertRedirect(route('login'));

        $responsePelanggan = $this->actingAs($this->pelangganBiasa)
            ->get(route('admin.lapangan.index'));
        $responsePelanggan->assertStatus(403);
    }

    public function test_admin_can_view_lapangan_index_and_create_page(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.lapangan.index'));
        $response->assertStatus(200);
        $response->assertSee('Daftar Lapangan Olahraga');

        $responseCreate = $this->actingAs($this->admin)->get(route('admin.lapangan.create'));
        $responseCreate->assertStatus(200);
        $responseCreate->assertSee('Tambah Lapangan Baru');
    }

    public function test_admin_can_store_new_lapangan_with_prices(): void
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->image('lapangan_baru.jpg', 600, 400);

        $payload = [
            'nama' => 'Arena Futsal Merdeka',
            'kategori' => 'Futsal',
            'jam_buka' => '08:00',
            'jam_tutup' => '23:00',
            'deskripsi' => 'Lapangan rumput sintetis premium berstandar internasional.',
            'foto' => $file,
            'harga_weekday' => 150000,
            'harga_weekend' => 180000,
            'tanggal_khusus' => '2026-12-25',
            'harga_tanggal_merah' => 200000,
        ];

        $response = $this->actingAs($this->admin)
            ->post(route('admin.lapangan.store'), $payload);

        $response->assertRedirect(route('admin.lapangan.index'));
        $response->assertSessionHas('success');

        // Verifikasi lapangan tersimpan di database
        $this->assertDatabaseHas('lapangans', [
            'nama' => 'Arena Futsal Merdeka',
            'kategori' => 'Futsal',
            'deskripsi' => 'Lapangan rumput sintetis premium berstandar internasional.',
        ]);

        $lapangan = Lapangan::where('nama', 'Arena Futsal Merdeka')->first();
        $this->assertNotNull($lapangan);
        $this->assertNotNull($lapangan->foto);
        Storage::disk('public')->assertExists($lapangan->foto);

        // Verifikasi harga_masters tersimpan di database
        $this->assertDatabaseHas('harga_masters', [
            'lapangan_id' => $lapangan->id,
            'jenis_hari' => 'weekday',
            'tanggal_khusus' => null,
            'harga' => 150000,
        ]);

        $this->assertDatabaseHas('harga_masters', [
            'lapangan_id' => $lapangan->id,
            'jenis_hari' => 'weekend',
            'tanggal_khusus' => null,
            'harga' => 180000,
        ]);

        $this->assertDatabaseHas('harga_masters', [
            'lapangan_id' => $lapangan->id,
            'harga' => 200000,
        ]);
        $this->assertNotNull(HargaMaster::where('lapangan_id', $lapangan->id)->whereNotNull('tanggal_khusus')->first());
    }

    public function test_price_validation_fails_when_price_is_negative(): void
    {
        $payloadNegativePrice = [
            'nama' => 'Lapangan Minus',
            'kategori' => 'Badminton',
            'jam_buka' => '08:00',
            'jam_tutup' => '22:00',
            'harga_weekday' => -50000,
            'harga_weekend' => -10000,
            'tanggal_khusus' => '2026-12-25',
            'harga_tanggal_merah' => -25000,
        ];

        $response = $this->actingAs($this->admin)
            ->post(route('admin.lapangan.store'), $payloadNegativePrice);

        $response->assertSessionHasErrors(['harga_weekday', 'harga_weekend', 'harga_tanggal_merah']);
        $this->assertDatabaseMissing('lapangans', [
            'nama' => 'Lapangan Minus',
        ]);
    }

    public function test_admin_can_update_lapangan_and_prices(): void
    {
        $lapangan = Lapangan::create([
            'nama' => 'Lapangan Lama',
            'kategori' => 'Basket',
            'jam_buka' => '09:00',
            'jam_tutup' => '21:00',
            'deskripsi' => 'Deskripsi lama',
        ]);

        HargaMaster::create([
            'lapangan_id' => $lapangan->id,
            'jenis_hari' => 'weekday',
            'jam_mulai' => '09:00',
            'jam_selesai' => '21:00',
            'harga' => 100000,
        ]);

        $updatePayload = [
            'nama' => 'Lapangan Basket Pro',
            'kategori' => 'Basket',
            'jam_buka' => '08:00',
            'jam_tutup' => '22:00',
            'deskripsi' => 'Deskripsi baru yang diperbarui',
            'harga_weekday' => 125000,
            'harga_weekend' => 160000,
        ];

        $response = $this->actingAs($this->admin)
            ->put(route('admin.lapangan.update', $lapangan->id), $updatePayload);

        $response->assertRedirect(route('admin.lapangan.index'));
        $this->assertDatabaseHas('lapangans', [
            'id' => $lapangan->id,
            'nama' => 'Lapangan Basket Pro',
            'deskripsi' => 'Deskripsi baru yang diperbarui',
        ]);

        $this->assertDatabaseHas('harga_masters', [
            'lapangan_id' => $lapangan->id,
            'jenis_hari' => 'weekday',
            'harga' => 125000,
        ]);
    }

    public function test_admin_can_delete_lapangan(): void
    {
        $lapangan = Lapangan::create([
            'nama' => 'Lapangan Akan Dihapus',
            'kategori' => 'Futsal',
            'jam_buka' => '08:00',
            'jam_tutup' => '22:00',
        ]);

        HargaMaster::create([
            'lapangan_id' => $lapangan->id,
            'jenis_hari' => 'weekday',
            'jam_mulai' => '08:00',
            'jam_selesai' => '22:00',
            'harga' => 100000,
        ]);

        $response = $this->actingAs($this->admin)
            ->delete(route('admin.lapangan.destroy', $lapangan->id));

        $response->assertRedirect(route('admin.lapangan.index'));
        $this->assertDatabaseMissing('lapangans', ['id' => $lapangan->id]);
        $this->assertDatabaseMissing('harga_masters', ['lapangan_id' => $lapangan->id]);
    }

    public function test_harga_master_crud_and_negative_price_validation(): void
    {
        $lapangan = Lapangan::create([
            'nama' => 'Lapangan Badminton C',
            'kategori' => 'Badminton',
            'jam_buka' => '07:00',
            'jam_tutup' => '23:00',
        ]);

        // Negative price rejected
        $negativeResponse = $this->actingAs($this->admin)
            ->post(route('admin.harga.store'), [
                'lapangan_id' => $lapangan->id,
                'jenis_hari' => 'weekday',
                'jam_mulai' => '07:00',
                'jam_selesai' => '23:00',
                'harga' => -20000,
            ]);
        $negativeResponse->assertSessionHasErrors(['harga']);

        // Valid price accepted
        $validResponse = $this->actingAs($this->admin)
            ->post(route('admin.harga.store'), [
                'lapangan_id' => $lapangan->id,
                'jenis_hari' => 'weekday',
                'jam_mulai' => '07:00',
                'jam_selesai' => '23:00',
                'harga' => 85000,
            ]);
        $validResponse->assertRedirect(route('admin.harga.index'));

        $this->assertDatabaseHas('harga_masters', [
            'lapangan_id' => $lapangan->id,
            'jenis_hari' => 'weekday',
            'harga' => 85000,
        ]);
    }

    public function test_admin_can_toggle_lapangan_active_status(): void
    {
        $lapangan = Lapangan::create([
            'nama' => 'Lapangan Toggle Test',
            'kategori' => 'Futsal',
            'jam_buka' => '08:00',
            'jam_tutup' => '22:00',
            'is_active' => true,
        ]);

        HargaMaster::create([
            'lapangan_id' => $lapangan->id,
            'jenis_hari' => 'weekday',
            'jam_mulai' => '08:00',
            'jam_selesai' => '22:00',
            'harga' => 100000,
        ]);

        // Non-admin ditolak
        $nonAdminRes = $this->actingAs($this->pelangganBiasa)
            ->patch(route('admin.lapangan.toggle-status', $lapangan->id));
        $nonAdminRes->assertStatus(403);

        // Admin menonaktifkan lapangan
        $response = $this->actingAs($this->admin)
            ->patch(route('admin.lapangan.toggle-status', $lapangan->id));
        $response->assertRedirect(route('admin.lapangan.index'));
        $response->assertSessionHas('success');

        $lapangan->refresh();
        $this->assertFalse($lapangan->is_active);

        // Lapangan nonaktif tidak tampil di katalog publik & beranda
        $katalogRes = $this->get(route('katalog.index'));
        $katalogRes->assertDontSee('Lapangan Toggle Test');

        $homeRes = $this->get(route('home'));
        $homeRes->assertDontSee('Lapangan Toggle Test');

        // Admin mengaktifkan kembali lapangan
        $responseReactivate = $this->actingAs($this->admin)
            ->patch(route('admin.lapangan.toggle-status', $lapangan->id));
        $responseReactivate->assertRedirect(route('admin.lapangan.index'));

        $lapangan->refresh();
        $this->assertTrue($lapangan->is_active);

        $katalogRes2 = $this->get(route('katalog.index'));
        $katalogRes2->assertSee('Lapangan Toggle Test');
    }

    public function test_admin_can_store_and_update_lapangan_with_morning_and_evening_prices(): void
    {
        $payload = [
            'nama' => 'Arena Futsal Day & Night',
            'kategori' => 'Futsal',
            'jam_buka' => '07:00',
            'jam_tutup' => '23:00',
            'deskripsi' => 'Lapangan dengan tier tarif siang dan malam',
            'harga_weekday' => 120000,
            'harga_weekday_malam' => 180000,
            'harga_weekend' => 150000,
            'harga_weekend_malam' => 210000,
        ];

        $res = $this->actingAs($this->admin)->post(route('admin.lapangan.store'), $payload);
        $res->assertRedirect(route('admin.lapangan.index'));

        $lapangan = Lapangan::where('nama', 'Arena Futsal Day & Night')->first();
        $this->assertNotNull($lapangan);

        // Check weekday day and night
        $this->assertDatabaseHas('harga_masters', [
            'lapangan_id' => $lapangan->id,
            'jenis_hari' => 'weekday',
            'jam_mulai' => '07:00:00',
            'jam_selesai' => '18:00:00',
            'harga' => 120000,
        ]);
        $this->assertDatabaseHas('harga_masters', [
            'lapangan_id' => $lapangan->id,
            'jenis_hari' => 'weekday',
            'jam_mulai' => '18:00:00',
            'jam_selesai' => '23:00:00',
            'harga' => 180000,
        ]);

        // Check weekend day and night
        $this->assertDatabaseHas('harga_masters', [
            'lapangan_id' => $lapangan->id,
            'jenis_hari' => 'weekend',
            'jam_mulai' => '07:00:00',
            'jam_selesai' => '18:00:00',
            'harga' => 150000,
        ]);
        $this->assertDatabaseHas('harga_masters', [
            'lapangan_id' => $lapangan->id,
            'jenis_hari' => 'weekend',
            'jam_mulai' => '18:00:00',
            'jam_selesai' => '23:00:00',
            'harga' => 210000,
        ]);

        // Now test update
        $updatePayload = [
            'nama' => 'Arena Futsal Day & Night Updated',
            'kategori' => 'Futsal',
            'jam_buka' => '07:00',
            'jam_tutup' => '23:00',
            'harga_weekday' => 130000,
            'harga_weekday_malam' => 195000,
            'harga_weekend' => 160000,
            'harga_weekend_malam' => 225000,
        ];

        $resUpdate = $this->actingAs($this->admin)->put(route('admin.lapangan.update', $lapangan->id), $updatePayload);
        $resUpdate->assertRedirect(route('admin.lapangan.index'));

        $this->assertDatabaseHas('harga_masters', [
            'lapangan_id' => $lapangan->id,
            'jenis_hari' => 'weekday',
            'harga' => 130000,
        ]);
        $this->assertDatabaseHas('harga_masters', [
            'lapangan_id' => $lapangan->id,
            'jenis_hari' => 'weekday',
            'harga' => 195000,
        ]);
    }

    public function test_admin_can_update_tarif_via_atur_tarif_drawer(): void
    {
        $lapangan = Lapangan::create([
            'nama' => 'Lapangan Atur Tarif Test',
            'kategori' => 'Badminton',
            'jam_buka' => '07:00',
            'jam_tutup' => '23:00',
        ]);

        HargaMaster::create([
            'lapangan_id' => $lapangan->id,
            'jenis_hari' => 'weekday',
            'jam_mulai' => '07:00:00',
            'jam_selesai' => '23:00:00',
            'harga' => 80000,
        ]);

        HargaMaster::create([
            'lapangan_id' => $lapangan->id,
            'jenis_hari' => 'weekend',
            'jam_mulai' => '07:00:00',
            'jam_selesai' => '23:00:00',
            'harga' => 100000,
        ]);

        // Kirim request update tarif via route lapangan.update-tarif
        $payload = [
            'harga_weekday' => 85000,
            'harga_weekday_malam' => 110000,
            'harga_weekend' => 105000,
            'harga_weekend_malam' => 105000, // Sama dengan pagi (flat weekend)
        ];

        $response = $this->actingAs($this->admin)
            ->patch(route('admin.lapangan.update-tarif', $lapangan->id), $payload);

        $response->assertRedirect(route('admin.lapangan.index'));
        $response->assertSessionHas('success');

        // Weekday siang dan malam berbeda
        $this->assertDatabaseHas('harga_masters', [
            'lapangan_id' => $lapangan->id,
            'jenis_hari' => 'weekday',
            'harga' => 85000,
        ]);
        $this->assertDatabaseHas('harga_masters', [
            'lapangan_id' => $lapangan->id,
            'jenis_hari' => 'weekday',
            'harga' => 110000,
        ]);

        // Weekend karena malamnya sama, tersimpan 105000
        $this->assertDatabaseHas('harga_masters', [
            'lapangan_id' => $lapangan->id,
            'jenis_hari' => 'weekend',
            'harga' => 105000,
        ]);
    }

    public function test_admin_dynamic_operating_hours_save_valid_master_price_ranges(): void
    {
        // 1. Buka dini hari (02:30 – 21:00) dengan tarif reguler & malam berbeda
        $earlyRes = $this->actingAs($this->admin)->post(route('admin.lapangan.store'), [
            'nama' => 'Arena Voli Dini Hari',
            'kategori' => 'Voli',
            'jam_buka' => '02:30',
            'jam_tutup' => '21:00',
            'harga_weekday' => 150000,
            'harga_weekday_malam' => 190000,
            'harga_weekend' => 175000,
            'harga_weekend_malam' => 215000,
        ]);
        $earlyRes->assertRedirect(route('admin.lapangan.index'));

        $earlyCourt = Lapangan::where('nama', 'Arena Voli Dini Hari')->firstOrFail();
        $this->assertDatabaseHas('harga_masters', [
            'lapangan_id' => $earlyCourt->id,
            'jenis_hari' => 'weekday',
            'jam_mulai' => '02:30:00',
            'jam_selesai' => '18:00:00',
            'harga' => 150000,
        ]);
        $this->assertDatabaseHas('harga_masters', [
            'lapangan_id' => $earlyCourt->id,
            'jenis_hari' => 'weekday',
            'jam_mulai' => '18:00:00',
            'jam_selesai' => '21:00:00',
            'harga' => 190000,
        ]);

        $indexRes = $this->actingAs($this->admin)->get(route('admin.lapangan.index'));
        $indexRes->assertOk();
        $indexRes->assertSee('02:30 – 18:00');
        $indexRes->assertSee('18:00 – 21:00');

        // 2. Operasional siang saja (06:00 – 17:00) tidak boleh membuat baris malam 18:00–17:00
        $dayOnlyRes = $this->actingAs($this->admin)->post(route('admin.lapangan.store'), [
            'nama' => 'Arena Pagi Sore Only',
            'kategori' => 'Badminton',
            'jam_buka' => '06:00',
            'jam_tutup' => '17:00',
            'harga_weekday' => 90000,
            'harga_weekday_malam' => 130000,
            'harga_weekend' => 110000,
            'harga_weekend_malam' => 140000,
        ]);
        $dayOnlyRes->assertRedirect(route('admin.lapangan.index'));

        $dayOnlyCourt = Lapangan::where('nama', 'Arena Pagi Sore Only')->firstOrFail();
        $this->assertDatabaseHas('harga_masters', [
            'lapangan_id' => $dayOnlyCourt->id,
            'jenis_hari' => 'weekday',
            'jam_mulai' => '06:00:00',
            'jam_selesai' => '17:00:00',
            'harga' => 90000,
        ]);
        $this->assertDatabaseMissing('harga_masters', [
            'lapangan_id' => $dayOnlyCourt->id,
            'jam_mulai' => '18:00:00',
        ]);

        // 3. Operasional khusus malam (18:00 – 23:00) tidak boleh membuat baris 18:00–18:00
        $nightOnlyRes = $this->actingAs($this->admin)->post(route('admin.lapangan.store'), [
            'nama' => 'Arena Khusus Malam',
            'kategori' => 'Futsal',
            'jam_buka' => '18:00',
            'jam_tutup' => '23:00',
            'harga_weekday' => 180000,
            'harga_weekday_malam' => 200000,
            'harga_weekend' => 210000,
            'harga_weekend_malam' => 240000,
        ]);
        $nightOnlyRes->assertRedirect(route('admin.lapangan.index'));

        $nightOnlyCourt = Lapangan::where('nama', 'Arena Khusus Malam')->firstOrFail();
        $this->assertDatabaseHas('harga_masters', [
            'lapangan_id' => $nightOnlyCourt->id,
            'jenis_hari' => 'weekday',
            'jam_mulai' => '18:00:00',
            'jam_selesai' => '23:00:00',
            'harga' => 180000,
        ]);
        $this->assertDatabaseMissing('harga_masters', [
            'lapangan_id' => $nightOnlyCourt->id,
            'jam_mulai' => '18:00:00',
            'jam_selesai' => '18:00:00',
        ]);
    }

    public function test_uploaded_public_storage_image_is_accessible_via_storage_route(): void
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->image('lapangan_route_test.png', 400, 300);

        $this->actingAs($this->admin)->post(route('admin.lapangan.store'), [
            'nama' => 'Arena Test Foto Route',
            'kategori' => 'Voli',
            'jam_buka' => '08:00',
            'jam_tutup' => '21:00',
            'foto' => $file,
            'harga_weekday' => 120000,
            'harga_weekend' => 150000,
        ])->assertRedirect(route('admin.lapangan.index'));

        $lapangan = Lapangan::where('nama', 'Arena Test Foto Route')->firstOrFail();

        $this->get('/storage/' . $lapangan->foto)->assertOk();
        $this->get('/storage/../.env')->assertNotFound();
    }
}
