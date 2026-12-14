<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLapanganRequest;
use App\Http\Requests\UpdateLapanganRequest;
use App\Models\HargaKhusus;
use App\Models\HargaMaster;
use App\Models\Lapangan;
use App\Services\ImageUploadService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LapanganController extends Controller
{
    public function __construct(
        private readonly ImageUploadService $imageUploadService
    ) {}
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $kategoriFilter = trim((string) $request->query('kategori', ''));
        $statusFilter = trim((string) $request->query('status', ''));

        $query = Lapangan::with(['hargaMasters'])->orderBy('nama');

        if ($search !== '') {
            $needle = '%' . mb_strtolower($search) . '%';
            $query->where(function ($q) use ($needle) {
                $q->whereRaw('LOWER(nama) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(kategori) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(COALESCE(deskripsi, \'\')) LIKE ?', [$needle]);
            });
        }

        if ($kategoriFilter !== '') {
            $query->whereRaw('LOWER(kategori) = ?', [mb_strtolower($kategoriFilter)]);
        }

        if ($statusFilter === 'aktif') {
            $query->where('is_active', true);
        } elseif ($statusFilter === 'nonaktif') {
            $query->where('is_active', false);
        }

        $lapangans = $query->paginate(10)->withQueryString();
        $kategoris = Lapangan::query()
            ->select('kategori')
            ->whereNotNull('kategori')
            ->distinct()
            ->orderBy('kategori')
            ->pluck('kategori');

        $totalLapangan = Lapangan::count();
        $activeLapanganCount = Lapangan::where('is_active', true)->count();
        $inactiveLapanganCount = max(0, $totalLapangan - $activeLapanganCount);
        $minJamBuka = substr((string) (Lapangan::min('jam_buka') ?? '07:00'), 0, 5);
        $maxJamTutup = substr((string) (Lapangan::max('jam_tutup') ?? '24:00'), 0, 5);

        $averageRate = round((float) (HargaMaster::whereNull('tanggal_khusus')->avg('harga') ?? 150000));
        $minRate = round((float) (HargaMaster::whereNull('tanggal_khusus')->min('harga') ?? 60000));
        $maxRate = round((float) (HargaMaster::whereNull('tanggal_khusus')->max('harga') ?? 200000));

        return view('Admin.lapangan.index', compact(
            'lapangans',
            'kategoris',
            'search',
            'kategoriFilter',
            'statusFilter',
            'totalLapangan',
            'activeLapanganCount',
            'inactiveLapanganCount',
            'minJamBuka',
            'maxJamTutup',
            'averageRate',
            'minRate',
            'maxRate'
        ));
    }

    public function create(): View
    {
        return view('Admin.lapangan.create');
    }

    public function store(StoreLapanganRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            $data = $request->safe()->only(['nama', 'kategori', 'jam_buka', 'jam_tutup', 'deskripsi']);

            if ($request->hasFile('foto')) {
                $data['foto'] = $this->imageUploadService->storeAsWebp(
                    $request->file('foto'),
                    'lapangan',
                    maxWidth: 1280,
                    quality: 82
                );
            }

            $lapangan = Lapangan::create($data);

            $jamBuka = strlen($lapangan->jam_buka) === 5 ? $lapangan->jam_buka . ':00' : $lapangan->jam_buka;
            $jamTutup = strlen($lapangan->jam_tutup) === 5 ? $lapangan->jam_tutup . ':00' : $lapangan->jam_tutup;

            $hargaWeekday = $request->validated('harga_weekday');
            $hargaWeekdayMalam = $request->validated('harga_weekday_malam');
            $hargaWeekend = $request->validated('harga_weekend');
            $hargaWeekendMalam = $request->validated('harga_weekend_malam');

            // Simpan tarif dasar Weekday & Weekend secara dinamis sesuai jam operasional
            $this->syncBaseHargaMaster(
                $lapangan,
                'weekday',
                $jamBuka ?: '07:00:00',
                $jamTutup ?: '24:00:00',
                $hargaWeekday,
                $hargaWeekdayMalam,
                false
            );

            $this->syncBaseHargaMaster(
                $lapangan,
                'weekend',
                $jamBuka ?: '07:00:00',
                $jamTutup ?: '24:00:00',
                $hargaWeekend,
                $hargaWeekendMalam,
                false
            );

            // Simpan tarif khusus tanggal merah (jika diisi) & sinkronkan ke HargaKhusus agar tampil terpadu
            if ($request->filled('harga_tanggal_merah') && $request->filled('tanggal_khusus')) {
                $tglKhusus = $request->validated('tanggal_khusus');
                $date = Carbon::parse($tglKhusus);
                $jenisHari = $date->isWeekend() ? 'weekend' : 'weekday';
                $jamMulaiKhusus = substr((string) $lapangan->jam_buka, 0, 5);
                $jamSelesaiRaw = substr((string) $lapangan->jam_tutup, 0, 5);
                $jamSelesaiKhusus = in_array($jamSelesaiRaw, ['00:00', '24:00'], true) ? '23:59' : $jamSelesaiRaw;

                HargaMaster::create([
                    'lapangan_id' => $lapangan->id,
                    'jenis_hari' => $jenisHari,
                    'tanggal_khusus' => $tglKhusus,
                    'jam_mulai' => $lapangan->jam_buka,
                    'jam_selesai' => $lapangan->jam_tutup,
                    'harga' => $request->validated('harga_tanggal_merah'),
                ]);

                HargaKhusus::updateOrCreate(
                    [
                        'lapangan_id' => $lapangan->id,
                        'tanggal' => $tglKhusus,
                        'jam_mulai' => $jamMulaiKhusus,
                        'jam_selesai' => $jamSelesaiKhusus,
                    ],
                    [
                        'harga' => $request->validated('harga_tanggal_merah'),
                        'keterangan' => 'Tarif Khusus Tanggal Merah',
                        'is_active' => true,
                    ]
                );
            }
        });

        return redirect()->route('admin.lapangan.index')
            ->with('success', 'Data lapangan baru beserta tarif dasar berhasil disimpan dengan aman ke PostgreSQL!');
    }

    public function show(Lapangan $lapangan): View
    {
        $lapangan->load('hargaMasters');

        return view('Admin.lapangan.show', compact('lapangan'));
    }

    public function edit(Lapangan $lapangan): View
    {
        $lapangan->load('hargaMasters');

        $canSplitNight = $this->canSplitNightSession((string) $lapangan->jam_buka, (string) $lapangan->jam_tutup);

        $hargaWeekdayPagi = $lapangan->hargaMasters
            ->whereNull('tanggal_khusus')
            ->where('jenis_hari', 'weekday')
            ->where('jam_mulai', '<', '18:00:00')
            ->first()?->harga
            ?? $lapangan->hargaMasters
                ->whereNull('tanggal_khusus')
                ->where('jenis_hari', 'weekday')
                ->first()?->harga;

        $hargaWeekdayMalam = $canSplitNight
            ? $lapangan->hargaMasters
                ->whereNull('tanggal_khusus')
                ->where('jenis_hari', 'weekday')
                ->where('jam_mulai', '>=', '18:00:00')
                ->first()?->harga
            : null;

        $hargaWeekendPagi = $lapangan->hargaMasters
            ->whereNull('tanggal_khusus')
            ->where('jenis_hari', 'weekend')
            ->where('jam_mulai', '<', '18:00:00')
            ->first()?->harga
            ?? $lapangan->hargaMasters
                ->whereNull('tanggal_khusus')
                ->where('jenis_hari', 'weekend')
                ->first()?->harga;

        $hargaWeekendMalam = $canSplitNight
            ? $lapangan->hargaMasters
                ->whereNull('tanggal_khusus')
                ->where('jenis_hari', 'weekend')
                ->where('jam_mulai', '>=', '18:00:00')
                ->first()?->harga
            : null;

        $hargaWeekday = $hargaWeekdayPagi;
        $hargaWeekend = $hargaWeekendPagi;

        $hargaKhusus = $lapangan->hargaMasters
            ->whereNotNull('tanggal_khusus')
            ->first();

        return view('Admin.lapangan.edit', compact(
            'lapangan',
            'hargaWeekday',
            'hargaWeekend',
            'hargaWeekdayPagi',
            'hargaWeekdayMalam',
            'hargaWeekendPagi',
            'hargaWeekendMalam',
            'hargaKhusus'
        ));
    }

    public function update(UpdateLapanganRequest $request, Lapangan $lapangan): RedirectResponse
    {
        DB::transaction(function () use ($request, $lapangan) {
            $data = $request->safe()->only(['nama', 'kategori', 'jam_buka', 'jam_tutup', 'deskripsi']);

            if ($request->hasFile('foto')) {
                $this->imageUploadService->delete($lapangan->foto);
                $data['foto'] = $this->imageUploadService->storeAsWebp(
                    $request->file('foto'),
                    'lapangan',
                    maxWidth: 1280,
                    quality: 82
                );
            }

            $lapangan->update($data);

            $jamBuka = strlen($lapangan->jam_buka) === 5 ? $lapangan->jam_buka . ':00' : $lapangan->jam_buka;
            $jamTutup = strlen($lapangan->jam_tutup) === 5 ? $lapangan->jam_tutup . ':00' : $lapangan->jam_tutup;

            $hargaWeekday = $request->validated('harga_weekday');
            $hargaWeekdayMalam = $request->validated('harga_weekday_malam');
            $hargaWeekend = $request->validated('harga_weekend');
            $hargaWeekendMalam = $request->validated('harga_weekend_malam');

            // Update tarif weekday jika diberikan
            if ($request->filled('harga_weekday')) {
                $this->syncBaseHargaMaster(
                    $lapangan,
                    'weekday',
                    $jamBuka ?: '07:00:00',
                    $jamTutup ?: '24:00:00',
                    $hargaWeekday,
                    $hargaWeekdayMalam,
                    true
                );
            }

            // Update tarif weekend jika diberikan
            if ($request->filled('harga_weekend')) {
                $this->syncBaseHargaMaster(
                    $lapangan,
                    'weekend',
                    $jamBuka ?: '07:00:00',
                    $jamTutup ?: '24:00:00',
                    $hargaWeekend,
                    $hargaWeekendMalam,
                    true
                );
            }

            // Update tarif tanggal merah jika diisi & sinkronkan ke HargaKhusus agar aktif di katalog & checkout
            if ($request->filled('harga_tanggal_merah') && $request->filled('tanggal_khusus')) {
                $tglKhusus = $request->validated('tanggal_khusus');
                $date = Carbon::parse($tglKhusus);
                $jenisHari = $date->isWeekend() ? 'weekend' : 'weekday';
                $jamMulaiKhusus = substr((string) $lapangan->jam_buka, 0, 5);
                $jamSelesaiRaw = substr((string) $lapangan->jam_tutup, 0, 5);
                $jamSelesaiKhusus = in_array($jamSelesaiRaw, ['00:00', '24:00'], true) ? '23:59' : $jamSelesaiRaw;

                HargaMaster::updateOrCreate(
                    [
                        'lapangan_id' => $lapangan->id,
                        'tanggal_khusus' => $tglKhusus,
                    ],
                    [
                        'jenis_hari' => $jenisHari,
                        'jam_mulai' => $lapangan->jam_buka,
                        'jam_selesai' => $lapangan->jam_tutup,
                        'harga' => $request->validated('harga_tanggal_merah'),
                    ]
                );

                HargaKhusus::updateOrCreate(
                    [
                        'lapangan_id' => $lapangan->id,
                        'tanggal' => $tglKhusus,
                        'jam_mulai' => $jamMulaiKhusus,
                        'jam_selesai' => $jamSelesaiKhusus,
                    ],
                    [
                        'harga' => $request->validated('harga_tanggal_merah'),
                        'keterangan' => 'Tarif Khusus Tanggal Merah',
                        'is_active' => true,
                    ]
                );
            }
        });

        return redirect()->route('admin.lapangan.index')
            ->with('success', 'Data lapangan dan tarif dasar berhasil diperbarui!');
    }

    public function updateTarif(Request $request, Lapangan $lapangan): RedirectResponse
    {
        $validated = $request->validate([
            'harga_weekday' => ['required', 'integer', 'min:1', 'max:9999999999'],
            'harga_weekday_malam' => ['nullable', 'integer', 'min:1', 'max:9999999999'],
            'harga_weekend' => ['required', 'integer', 'min:1', 'max:9999999999'],
            'harga_weekend_malam' => ['nullable', 'integer', 'min:1', 'max:9999999999'],
        ], [
            'harga_weekday.required' => 'Tarif weekday pagi wajib diisi.',
            'harga_weekday.integer' => 'Tarif weekday pagi harus berupa bilangan bulat tanpa desimal.',
            'harga_weekday.min' => 'Tarif weekday pagi harus lebih dari Rp 0.',
            'harga_weekday_malam.integer' => 'Tarif weekday malam harus berupa bilangan bulat tanpa desimal.',
            'harga_weekday_malam.min' => 'Tarif weekday malam harus lebih dari Rp 0.',
            'harga_weekend.required' => 'Tarif weekend pagi wajib diisi.',
            'harga_weekend.integer' => 'Tarif weekend pagi harus berupa bilangan bulat tanpa desimal.',
            'harga_weekend.min' => 'Tarif weekend pagi harus lebih dari Rp 0.',
            'harga_weekend_malam.integer' => 'Tarif weekend malam harus berupa bilangan bulat tanpa desimal.',
            'harga_weekend_malam.min' => 'Tarif weekend malam harus lebih dari Rp 0.',
        ]);

        $jamBuka = strlen($lapangan->jam_buka) === 5 ? $lapangan->jam_buka . ':00' : $lapangan->jam_buka;
        $jamTutup = strlen($lapangan->jam_tutup) === 5 ? $lapangan->jam_tutup . ':00' : $lapangan->jam_tutup;

        $hargaWeekday = $validated['harga_weekday'];
        $hargaWeekdayMalam = $validated['harga_weekday_malam'] ?? null;
        $hargaWeekend = $validated['harga_weekend'];
        $hargaWeekendMalam = $validated['harga_weekend_malam'] ?? null;

        // Weekday & Weekend
        $this->syncBaseHargaMaster(
            $lapangan,
            'weekday',
            $jamBuka ?: '07:00:00',
            $jamTutup ?: '24:00:00',
            $hargaWeekday,
            $hargaWeekdayMalam,
            true
        );

        $this->syncBaseHargaMaster(
            $lapangan,
            'weekend',
            $jamBuka ?: '07:00:00',
            $jamTutup ?: '24:00:00',
            $hargaWeekend,
            $hargaWeekendMalam,
            true
        );

        return redirect()->route('admin.lapangan.index')
            ->with('success', "Tarif sewa master untuk {$lapangan->nama} berhasil disimpan!");
    }

    private function timeToMinutes(string $time, bool $isEnd = false): int
    {
        $hhmm = substr($time, 0, 5);
        if ($isEnd && in_array($hhmm, ['00:00', '24:00'], true)) {
            return 1440;
        }
        $parts = explode(':', $hhmm);
        $hours = (int) ($parts[0] ?? 0);
        $minutes = (int) ($parts[1] ?? 0);

        return ($hours * 60) + $minutes;
    }

    private function canSplitNightSession(string $jamBuka, string $jamTutup): bool
    {
        return $this->timeToMinutes($jamBuka, false) < 1080
            && $this->timeToMinutes($jamTutup, true) > 1080;
    }

    private function syncBaseHargaMaster(
        Lapangan $lapangan,
        string $jenisHari,
        string $jamBuka,
        string $jamTutup,
        mixed $hargaUtama,
        mixed $hargaMalam = null,
        bool $requireDifferentNight = true
    ): void {
        HargaMaster::where('lapangan_id', $lapangan->id)
            ->where('jenis_hari', $jenisHari)
            ->whereNull('tanggal_khusus')
            ->delete();

        $hasNightInput = $hargaMalam !== null && $hargaMalam !== '';
        $shouldSplit = $this->canSplitNightSession($jamBuka, $jamTutup)
            && $hasNightInput
            && (! $requireDifferentNight || (float) $hargaMalam !== (float) $hargaUtama);

        if ($shouldSplit) {
            HargaMaster::create([
                'lapangan_id' => $lapangan->id,
                'jenis_hari' => $jenisHari,
                'tanggal_khusus' => null,
                'jam_mulai' => $jamBuka,
                'jam_selesai' => '18:00:00',
                'harga' => $hargaUtama,
            ]);

            HargaMaster::create([
                'lapangan_id' => $lapangan->id,
                'jenis_hari' => $jenisHari,
                'tanggal_khusus' => null,
                'jam_mulai' => '18:00:00',
                'jam_selesai' => $jamTutup,
                'harga' => $hargaMalam,
            ]);

            return;
        }

        HargaMaster::create([
            'lapangan_id' => $lapangan->id,
            'jenis_hari' => $jenisHari,
            'tanggal_khusus' => null,
            'jam_mulai' => $jamBuka,
            'jam_selesai' => $jamTutup,
            'harga' => $hargaUtama,
        ]);
    }

    public function toggleStatus(Lapangan $lapangan): RedirectResponse
    {
        $lapangan->is_active = ! ($lapangan->is_active ?? true);
        $lapangan->save();

        $status = $lapangan->is_active ? 'diaktifkan' : 'dinonaktifkan sementara';

        return redirect()->route('admin.lapangan.index')
            ->with('success', "Status lapangan {$lapangan->nama} berhasil {$status}.");
    }

    public function destroy(Lapangan $lapangan): RedirectResponse
    {
        $this->imageUploadService->delete($lapangan->foto);

        $lapangan->delete();

        return redirect()->route('admin.lapangan.index')
            ->with('success', 'Lapangan beserta seluruh tarif harga berhasil dihapus!');
    }
}
