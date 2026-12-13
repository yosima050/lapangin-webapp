<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HargaKhusus;
use App\Models\Lapangan;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class HargaKhususController extends Controller
{
    public function index(): View
    {
        $today = Carbon::now('Asia/Jakarta')->toDateString();

        // Tarif khusus yang aktif & mendatang (tanggal >= hari ini)
        $hargaKhususAktif = HargaKhusus::with('lapangan')
            ->whereDate('tanggal', '>=', $today)
            ->orderBy('tanggal')
            ->orderBy('jam_mulai')
            ->get();

        // Tarif khusus yang sudah lewat / selesai (tanggal < hari ini)
        $hargaKhususSelesai = HargaKhusus::with('lapangan')
            ->whereDate('tanggal', '<', $today)
            ->orderByDesc('tanggal')
            ->orderBy('jam_mulai')
            ->get();

        // Siapkan data kalender untuk visualisasi
        $allHargaKhusus = HargaKhusus::with('lapangan')->get();
        $calendarEvents = [];
        foreach ($allHargaKhusus as $hk) {
            $tgl = $hk->tanggal->format('Y-m-d');
            if (! isset($calendarEvents[$tgl])) {
                $calendarEvents[$tgl] = [];
            }
            $calendarEvents[$tgl][] = [
                'id' => $hk->id,
                'lapangan' => $hk->lapangan?->nama ?? 'Semua Lapangan',
                'jam_mulai' => substr($hk->jam_mulai, 0, 5),
                'jam_selesai' => substr($hk->jam_selesai, 0, 5),
                'harga' => (float) $hk->harga,
                'keterangan' => $hk->keterangan ?: 'Harga Khusus',
                'is_active' => (bool) $hk->is_active,
                'is_past' => $tgl < $today,
            ];
        }

        $lapangans = Lapangan::orderBy('nama')->get();

        // Tetap kirim $hargaKhusus sebagai $hargaKhususAktif untuk backwards-compatibility
        $hargaKhusus = $hargaKhususAktif;

        return view('Admin.harga_khusus.index', compact(
            'hargaKhusus',
            'hargaKhususAktif',
            'hargaKhususSelesai',
            'calendarEvents',
            'lapangans',
            'today'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->normalizeTimeInputs($request);
        $dates = $this->extractValidatedDates($request);

        if ($request->input('lapangan_id') === 'all') {
            return $this->storeAllLapangans($request, $dates);
        }

        $validated = $request->validate([
            'lapangan_id' => ['required', 'uuid', 'exists:lapangans,id'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'harga' => ['required', 'integer', 'min:1', 'max:9999999999'],
            'keterangan' => ['nullable', 'string', 'max:150'],
        ], $this->validationMessages());
        $validated['is_active'] = $request->boolean('is_active', true);

        // Cek bentrok di semua tanggal terpilih sebelum menyimpan
        $bentrokDates = [];
        foreach ($dates as $tgl) {
            $isBentrok = HargaKhusus::query()
                ->where('lapangan_id', $validated['lapangan_id'])
                ->whereDate('tanggal', $tgl)
                ->where('is_active', true)
                ->where('jam_mulai', '<', $validated['jam_selesai'])
                ->where('jam_selesai', '>', $validated['jam_mulai'])
                ->exists();

            if ($isBentrok) {
                $bentrokDates[] = Carbon::parse($tgl)->translatedFormat('d M Y');
            }
        }

        if (! empty($bentrokDates)) {
            throw ValidationException::withMessages([
                'tanggal' => 'Jadwal harga khusus bertumpang tindih pada tanggal: ' . implode(', ', $bentrokDates) . '.',
            ]);
        }

        DB::transaction(function () use ($dates, $validated) {
            foreach ($dates as $tgl) {
                HargaKhusus::create(array_merge($validated, ['tanggal' => $tgl]));
            }
        });

        $message = count($dates) > 1
            ? 'Harga khusus berhasil ditambahkan untuk ' . count($dates) . ' tanggal.'
            : 'Harga khusus berhasil ditambahkan.';

        return redirect()
            ->route('admin.harga-khusus.index')
            ->with('success', $message);
    }

    /**
     * @param  array<int, string>  $dates
     */
    private function storeAllLapangans(Request $request, array $dates): RedirectResponse
    {
        $baseValidated = $request->validate([
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'harga' => ['required', 'integer', 'min:1', 'max:9999999999'],
            'keterangan' => ['nullable', 'string', 'max:150'],
        ], $this->validationMessages());
        $baseValidated['is_active'] = $request->boolean('is_active', true);

        $lapangans = Lapangan::all();
        if ($lapangans->isEmpty()) {
            return redirect()
                ->route('admin.harga-khusus.index')
                ->withErrors(['lapangan_id' => 'Belum ada data lapangan yang tersedia.']);
        }

        // Cek konflik untuk semua lapangan & semua tanggal terlebih dahulu
        $bentrokList = [];
        foreach ($dates as $tgl) {
            foreach ($lapangans as $lap) {
                $isBentrok = HargaKhusus::query()
                    ->where('lapangan_id', $lap->id)
                    ->whereDate('tanggal', $tgl)
                    ->where('is_active', true)
                    ->where('jam_mulai', '<', $baseValidated['jam_selesai'])
                    ->where('jam_selesai', '>', $baseValidated['jam_mulai'])
                    ->exists();

                if ($isBentrok) {
                    $label = count($dates) > 1
                        ? $lap->nama . ' (' . Carbon::parse($tgl)->translatedFormat('d M Y') . ')'
                        : $lap->nama;
                    $bentrokList[] = $label;
                }
            }
        }

        if (! empty($bentrokList)) {
            throw ValidationException::withMessages([
                'lapangan_id' => 'Jadwal harga khusus bertumpang tindih pada: ' . implode(', ', array_unique($bentrokList)) . '.',
            ]);
        }

        DB::transaction(function () use ($lapangans, $dates, $baseValidated) {
            foreach ($dates as $tgl) {
                foreach ($lapangans as $lap) {
                    HargaKhusus::create(array_merge($baseValidated, [
                        'lapangan_id' => $lap->id,
                        'tanggal' => $tgl,
                    ]));
                }
            }
        });

        $dateCount = count($dates);
        $lapCount = $lapangans->count();
        $message = $dateCount > 1
            ? "Harga khusus berhasil ditambahkan untuk {$lapCount} lapangan pada {$dateCount} tanggal (" . ($lapCount * $dateCount) . ' aturan).'
            : "Harga khusus berhasil ditambahkan untuk semua lapangan ({$lapCount} lapangan).";

        return redirect()
            ->route('admin.harga-khusus.index')
            ->with('success', $message);
    }

    private function normalizeTimeInputs(Request $request): void
    {
        if ($request->filled('jam_mulai')) {
            $request->merge(['jam_mulai' => substr((string) $request->jam_mulai, 0, 5)]);
        }
        if ($request->filled('jam_selesai')) {
            $request->merge(['jam_selesai' => substr((string) $request->jam_selesai, 0, 5)]);
        }
    }

    /**
     * Mendukung input 1 tanggal (string) maupun banyak tanggal (array).
     *
     * @return array<int, string>
     */
    private function extractValidatedDates(Request $request): array
    {
        $rawTanggal = $request->input('tanggal');

        $rawList = is_array($rawTanggal)
            ? $rawTanggal
            : (is_string($rawTanggal) && trim($rawTanggal) !== '' ? explode(',', $rawTanggal) : []);

        $dates = collect($rawList)
            ->map(fn ($v) => trim((string) $v))
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();

        if (empty($dates)) {
            throw ValidationException::withMessages([
                'tanggal' => 'Pilih minimal satu tanggal untuk harga khusus.',
            ]);
        }

        $todayWib = Carbon::now('Asia/Jakarta')->toDateString();

        validator(['tanggal' => $dates], [
            'tanggal' => ['required', 'array', 'min:1'],
            'tanggal.*' => ['required', 'date', 'after_or_equal:' . $todayWib],
        ], [
            'tanggal.required' => 'Pilih minimal satu tanggal untuk harga khusus.',
            'tanggal.*.date' => 'Format tanggal tidak valid.',
            'tanggal.*.after_or_equal' => 'Tanggal harga khusus tidak boleh di masa lampau.',
        ])->validate();

        return $dates;
    }

    /**
     * @return array<string, string>
     */
    private function validationMessages(): array
    {
        return [
            'lapangan_id.required' => 'Lapangan wajib dipilih.',
            'lapangan_id.uuid' => 'Pilihan lapangan tidak valid.',
            'lapangan_id.exists' => 'Lapangan yang dipilih tidak ditemukan.',
            'tanggal.required' => 'Tanggal harga khusus wajib diisi.',
            'tanggal.date' => 'Format tanggal tidak valid.',
            'tanggal.after_or_equal' => 'Tanggal harga khusus tidak boleh di masa lampau.',
            'jam_mulai.required' => 'Jam mulai wajib diisi.',
            'jam_mulai.date_format' => 'Format jam mulai harus HH:MM (contoh: 07:00).',
            'jam_selesai.required' => 'Jam selesai wajib diisi.',
            'jam_selesai.date_format' => 'Format jam selesai harus HH:MM (contoh: 23:00).',
            'jam_selesai.after' => 'Jam selesai harus lebih besar dari jam mulai.',
            'harga.required' => 'Tarif per jam wajib diisi.',
            'harga.integer' => 'Tarif harus berupa bilangan bulat tanpa koma atau desimal.',
            'harga.min' => 'Tarif per jam minimal Rp 1.',
            'harga.max' => 'Tarif melebihi batas maksimum yang diizinkan.',
            'keterangan.max' => 'Keterangan maksimal 150 karakter.',
        ];
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $hargaKhusus = HargaKhusus::findOrFail($id);

        $validated = $this->validateHargaKhusus($request);

        $this->pastikanTidakBentrok($validated, $hargaKhusus->id);

        // Jika request tidak membawa field is_active, pertahankan nilai sebelumnya
        if (! $request->has('is_active')) {
            $validated['is_active'] = $hargaKhusus->is_active;
        }

        $hargaKhusus->update($validated);

        return redirect()
            ->route('admin.harga-khusus.index')
            ->with('success', 'Harga khusus berhasil diperbarui.');
    }

    public function toggleStatus(string $id): RedirectResponse
    {
        $hargaKhusus = HargaKhusus::findOrFail($id);

        $hargaKhusus->is_active = ! $hargaKhusus->is_active;
        $hargaKhusus->save();

        return redirect()
            ->route('admin.harga-khusus.index')
            ->with('success', 'Status harga khusus berhasil diperbarui.');
    }

    public function destroy(string $id): RedirectResponse
    {
        $hargaKhusus = HargaKhusus::findOrFail($id);
        $hargaKhusus->delete();

        return redirect()
            ->route('admin.harga-khusus.index')
            ->with('success', 'Harga khusus berhasil dihapus.');
    }

    private function validateHargaKhusus(Request $request): array
    {
        if ($request->filled('jam_mulai')) {
            $request->merge(['jam_mulai' => substr((string) $request->jam_mulai, 0, 5)]);
        }
        if ($request->filled('jam_selesai')) {
            $request->merge(['jam_selesai' => substr((string) $request->jam_selesai, 0, 5)]);
        }

        $todayWib = Carbon::now('Asia/Jakarta')->toDateString();

        $validated = $request->validate([
            'lapangan_id' => [
                'required',
                'uuid',
                'exists:lapangans,id',
            ],
            'tanggal' => [
                'required',
                'date',
                'after_or_equal:' . $todayWib,
            ],
            'jam_mulai' => [
                'required',
                'date_format:H:i',
            ],
            'jam_selesai' => [
                'required',
                'date_format:H:i',
                'after:jam_mulai',
            ],
            'harga' => [
                'required',
                'integer',
                'min:1',
                'max:9999999999',
            ],
            'keterangan' => [
                'nullable',
                'string',
                'max:150',
            ],
        ], $this->validationMessages());

        $validated['is_active'] = $request->boolean('is_active', true);

        return $validated;
    }

    private function pastikanTidakBentrok(
        array $data,
        ?string $kecualiId = null
    ): void {
        $query = HargaKhusus::query()
            ->where('lapangan_id', $data['lapangan_id'])
            ->whereDate('tanggal', $data['tanggal'])
            ->where('is_active', true)
            ->where('jam_mulai', '<', $data['jam_selesai'])
            ->where('jam_selesai', '>', $data['jam_mulai']);

        if ($kecualiId !== null) {
            $query->where('id', '!=', $kecualiId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'jam_mulai' => 'Jadwal harga khusus bertumpang tindih dengan aturan aktif lain untuk lapangan dan tanggal yang sama.',
            ]);
        }
    }
}