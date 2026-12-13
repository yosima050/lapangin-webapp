<?php

namespace App\Services;

use App\Models\HargaKhusus;
use App\Models\Jadwal;
use App\Models\Lapangan;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use JsonException;

class JadwalService
{
    /**
     * Return hourly availability and exact pricing for a field on a given date.
     *
     * @return array<string, mixed>
     */
    public function getSlotStatus(string $lapanganId, string $tanggal): array
    {
        $lapangan = Lapangan::with('hargaMasters')->findOrFail($lapanganId);
        Jadwal::autoCancelExpiredPendingBookings();

        $baseDate = Carbon::parse($tanggal, 'Asia/Jakarta')->startOfDay();
        $normalizedTanggal = $baseDate->toDateString();

        $daftarJadwal = Jadwal::query()
            ->where('lapangan_id', $lapanganId)
            ->whereDate('tanggal', $normalizedTanggal)
            ->whereNotIn('status', ['dibatalkan', 'cancelled', 'rejected'])
            ->get();

        $hargaKhususAktif = HargaKhusus::query()
            ->where('lapangan_id', $lapanganId)
            ->whereDate('tanggal', $normalizedTanggal)
            ->where('is_active', true)
            ->get();

        return $this->computeSlotStatusForLapangan($lapangan, $normalizedTanggal, $baseDate, $daftarJadwal, $hargaKhususAktif);
    }

    /**
     * Batch-compute hourly availability and exact pricing for multiple fields in constant queries (eliminates N+1).
     *
     * @param  Collection<int, Lapangan>  $lapangans
     * @return array<string, array<string, mixed>>
     */
    public function getBulkSlotStatus(Collection $lapangans, string $tanggal): array
    {
        if ($lapangans->isEmpty()) {
            return [];
        }

        Jadwal::autoCancelExpiredPendingBookings();

        $baseDate = Carbon::parse($tanggal, 'Asia/Jakarta')->startOfDay();
        $normalizedTanggal = $baseDate->toDateString();
        $lapanganIds = $lapangans->pluck('id')->all();

        $jadwalsByLapangan = Jadwal::query()
            ->whereIn('lapangan_id', $lapanganIds)
            ->whereDate('tanggal', $normalizedTanggal)
            ->whereNotIn('status', ['dibatalkan', 'cancelled', 'rejected'])
            ->get()
            ->groupBy('lapangan_id');

        $hargaKhususByLapangan = HargaKhusus::query()
            ->whereIn('lapangan_id', $lapanganIds)
            ->whereDate('tanggal', $normalizedTanggal)
            ->where('is_active', true)
            ->get()
            ->groupBy('lapangan_id');

        $results = [];
        foreach ($lapangans as $lapangan) {
            $id = (string) $lapangan->id;
            $results[$id] = $this->computeSlotStatusForLapangan(
                $lapangan,
                $normalizedTanggal,
                $baseDate,
                $jadwalsByLapangan->get($id, collect()),
                $hargaKhususByLapangan->get($id, collect())
            );
        }

        return $results;
    }

    /**
     * Batch-compute hourly availability and exact pricing for ONE field across multiple dates
     * in constant queries (eliminates 7x duplicate queries on /lapangan/{id}).
     *
     * @param  array<int, string>  $dates  Array of Y-m-d date strings
     * @return array<string, array<string, mixed>>
     */
    public function getBulkSlotStatusForDates(Lapangan $lapangan, array $dates): array
    {
        if (empty($dates)) {
            return [];
        }

        $lapangan->loadMissing('hargaMasters');
        Jadwal::autoCancelExpiredPendingBookings();

        $normalizedDates = array_values(array_unique(array_map(
            fn (string $d) => Carbon::parse($d, 'Asia/Jakarta')->toDateString(),
            $dates
        )));
        sort($normalizedDates);

        $minDate = $normalizedDates[0];
        $maxDate = $normalizedDates[count($normalizedDates) - 1];

        $jadwalsByDate = Jadwal::query()
            ->where('lapangan_id', $lapangan->id)
            ->whereDate('tanggal', '>=', $minDate)
            ->whereDate('tanggal', '<=', $maxDate)
            ->whereNotIn('status', ['dibatalkan', 'cancelled', 'rejected'])
            ->get()
            ->groupBy(fn (Jadwal $j) => is_string($j->tanggal)
                ? substr($j->tanggal, 0, 10)
                : $j->tanggal->toDateString());

        $hargaKhususByDate = HargaKhusus::query()
            ->where('lapangan_id', $lapangan->id)
            ->whereDate('tanggal', '>=', $minDate)
            ->whereDate('tanggal', '<=', $maxDate)
            ->where('is_active', true)
            ->get()
            ->groupBy(fn (HargaKhusus $hk) => is_string($hk->tanggal)
                ? substr($hk->tanggal, 0, 10)
                : $hk->tanggal->toDateString());

        $results = [];
        foreach ($normalizedDates as $dateStr) {
            $baseDate = Carbon::parse($dateStr, 'Asia/Jakarta')->startOfDay();
            $results[$dateStr] = $this->computeSlotStatusForLapangan(
                $lapangan,
                $dateStr,
                $baseDate,
                $jadwalsByDate->get($dateStr, collect()),
                $hargaKhususByDate->get($dateStr, collect())
            );
        }

        return $results;
    }

    /**
     * @return array<string, mixed>
     */
    private function computeSlotStatusForLapangan(
        Lapangan $lapangan,
        string $normalizedTanggal,
        Carbon $baseDate,
        Collection $daftarJadwal,
        Collection $hargaKhususAktif
    ): array {
        $isWeekend = in_array($baseDate->dayOfWeek, [0, 6], true);

        // Cek master harga tanggal khusus (jika ada) — baca raw YYYY-MM-DD agar kebal pergeseran timezone
        $hargaMasterKhusus = $lapangan->hargaMasters
            ->filter(function ($hm) use ($normalizedTanggal) {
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

                return $tglStr === $normalizedTanggal;
            });

        $jenisHari = $isWeekend ? 'weekend' : 'weekday';

        $mastersJenisHari = $lapangan->hargaMasters
            ->whereNull('tanggal_khusus')
            ->where('jenis_hari', $jenisHari);

        // Cari master yang spesifik malam (>= 18:00) jika ada
        $nightMaster = $mastersJenisHari->first(function ($hm) {
            return ! empty($hm->jam_mulai) && substr($hm->jam_mulai, 0, 2) >= '18';
        });

        // Cari master yang pagi / umum (< 18:00 atau flat)
        $dayMaster = $mastersJenisHari->first(function ($hm) {
            return empty($hm->jam_mulai) || substr($hm->jam_mulai, 0, 2) < '18';
        }) ?? $mastersJenisHari->first();

        $defaultBaseRate = (float) ($dayMaster?->harga ?? ($isWeekend ? 175000 : 125000));
        $defaultPrimeRate = (float) ($nightMaster?->harga ?? $defaultBaseRate);

        $jamBuka = $baseDate->copy()->setTimeFromTimeString(substr($lapangan->jam_buka, 0, 5));
        $jamTutupStr = substr($lapangan->jam_tutup, 0, 5);
        $jamTutup = in_array($jamTutupStr, ['24:00', '00:00'], true)
            ? $baseDate->copy()->addDay()->startOfDay()
            : $baseDate->copy()->setTimeFromTimeString($jamTutupStr);
        $slots = [];

        $now = Carbon::now('Asia/Jakarta');
        $isToday = $normalizedTanggal === $now->toDateString();
        $isPastDate = $normalizedTanggal < $now->toDateString();
        $currentTime = $now->format('H:i');

        for ($slotMulai = $jamBuka->copy(); $slotMulai->lt($jamTutup); $slotMulai->addHour()) {
            $slotSelesai = $slotMulai->copy()->addHour();

            if ($slotSelesai->gt($jamTutup)) {
                break;
            }

            $jadwalCocok = $daftarJadwal->first(function (Jadwal $jadwal) use ($baseDate, $slotMulai, $slotSelesai): bool {
                $jadwalMulai = $baseDate->copy()->setTimeFromTimeString(substr($jadwal->jam_mulai, 0, 5));
                $jSelesaiStr = substr($jadwal->jam_selesai, 0, 5);
                $jadwalSelesai = in_array($jSelesaiStr, ['24:00', '00:00'], true)
                    ? $baseDate->copy()->addDay()->startOfDay()
                    : $baseDate->copy()->setTimeFromTimeString($jSelesaiStr);

                return $slotMulai->lt($jadwalSelesai) && $slotSelesai->gt($jadwalMulai);
            });

            $slotMulaiStr = $slotMulai->format('H:i');
            $slotSelesaiStr = $slotSelesai->format('H:i');
            $isPastSlot = $isPastDate || ($isToday && $slotMulaiStr <= $currentTime);

            $status = $jadwalCocok === null
                ? 'tersedia'
                : $this->resolveStatus($jadwalCocok);

            if ($isPastSlot) {
                if ($status === 'tersedia') {
                    $status = 'lewat_jam';
                }
                $isTersedia = false;
            } else {
                $isTersedia = ($status === 'tersedia');
            }

            // Hitung harga slot: cek apakah ada HargaKhusus aktif yang mencakup jam ini
            $customPrice = $hargaKhususAktif->first(function (HargaKhusus $hk) use ($baseDate, $slotMulai, $slotSelesai): bool {
                $hkMulai = $baseDate->copy()->setTimeFromTimeString(substr($hk->jam_mulai, 0, 5));
                $hkSelesaiStr = substr($hk->jam_selesai, 0, 5);
                $hkSelesai = in_array($hkSelesaiStr, ['24:00', '00:00', '23:59'], true)
                    ? $baseDate->copy()->addDay()->startOfDay()
                    : $baseDate->copy()->setTimeFromTimeString($hkSelesaiStr);

                return $slotMulai->gte($hkMulai) && $slotSelesai->lte($hkSelesai);
            });

            // Prioritas 2: Master tarif dengan tanggal_khusus
            $masterKhusus = null;
            if ($customPrice === null && $hargaMasterKhusus->isNotEmpty()) {
                $masterKhusus = $hargaMasterKhusus->first(function ($hm) use ($baseDate, $slotMulai, $slotSelesai): bool {
                    $matchesStart = true;
                    if (! empty($hm->jam_mulai)) {
                        $hmMulai = $baseDate->copy()->setTimeFromTimeString(substr($hm->jam_mulai, 0, 5));
                        $matchesStart = $slotMulai->gte($hmMulai);
                    }

                    $matchesEnd = true;
                    if (! empty($hm->jam_selesai)) {
                        $hmSelesaiStr = substr($hm->jam_selesai, 0, 5);
                        $hmSelesai = in_array($hmSelesaiStr, ['24:00', '00:00', '23:59'], true)
                            ? $baseDate->copy()->addDay()->startOfDay()
                            : $baseDate->copy()->setTimeFromTimeString($hmSelesaiStr);
                        $matchesEnd = $slotSelesai->lte($hmSelesai);
                    }

                    return $matchesStart && $matchesEnd;
                });
            }

            if ($customPrice !== null) {
                $slotHarga = (float) $customPrice->harga;
                $isHargaKhusus = true;
                $keteranganHarga = $customPrice->keterangan ?: 'Tarif Khusus Tanggal Merah';
            } elseif ($masterKhusus !== null) {
                $slotHarga = (float) $masterKhusus->harga;
                $isHargaKhusus = true;
                $keteranganHarga = 'Tarif Khusus Tanggal Merah';
            } else {
                // Prioritas 3: Cari master tarif reguler (weekday/weekend) yang mencakup jam ini
                $regularMaster = $lapangan->hargaMasters
                    ->whereNull('tanggal_khusus')
                    ->where('jenis_hari', $jenisHari)
                    ->sortByDesc(function ($hm) {
                        return $hm->jam_mulai ?: '00:00:00';
                    })
                    ->first(function ($hm) use ($baseDate, $slotMulai, $slotSelesai): bool {
                        $matchesStart = true;
                        if (! empty($hm->jam_mulai)) {
                            $hmMulai = $baseDate->copy()->setTimeFromTimeString(substr($hm->jam_mulai, 0, 5));
                            $matchesStart = $slotMulai->gte($hmMulai);
                        }

                        $matchesEnd = true;
                        if (! empty($hm->jam_selesai)) {
                            $hmSelesaiStr = substr($hm->jam_selesai, 0, 5);
                            $hmSelesai = in_array($hmSelesaiStr, ['24:00', '00:00'], true)
                                ? $baseDate->copy()->addDay()->startOfDay()
                                : $baseDate->copy()->setTimeFromTimeString($hmSelesaiStr);
                            $matchesEnd = $slotSelesai->lte($hmSelesai);
                        }

                        return $matchesStart && $matchesEnd;
                    });

                if ($regularMaster !== null) {
                    $slotHarga = (float) $regularMaster->harga;
                } else {
                    $hour = (int) $slotMulai->format('H');
                    $slotHarga = (float) ($hour >= 18 ? $defaultPrimeRate : $defaultBaseRate);
                }
                $isHargaKhusus = false;
                $keteranganHarga = null;
            }

            $slots[] = [
                'jam_mulai' => $slotMulaiStr,
                'jam_selesai' => $slotSelesaiStr,
                'jam_label' => $slotMulaiStr.' - '.$slotSelesaiStr,
                'status' => $status,
                'is_tersedia' => $isTersedia,
                'jadwal_id' => $jadwalCocok?->id,
                'nama_penyewa' => $jadwalCocok?->nama_tamu,
                'harga' => $slotHarga,
                'is_harga_khusus' => $isHargaKhusus,
                'keterangan_harga' => $keteranganHarga,
            ];
        }

        $firstSpecialSlot = collect($slots)->first(fn ($s) => ! empty($s['is_harga_khusus']));

        return [
            'lapangan_id' => $lapangan->id,
            'lapangan_nama' => $lapangan->nama,
            'kategori' => $lapangan->kategori,
            'tanggal' => $normalizedTanggal,
            'jam_operasional' => [
                'jam_buka' => $jamBuka->format('H:i'),
                'jam_tutup' => $jamTutup->format('H:i'),
            ],
            'slots' => $slots,
            'has_harga_khusus' => $firstSpecialSlot !== null,
            'special_price_label' => $firstSpecialSlot['keterangan_harga'] ?? null,
            'harga_termurah' => count($slots) > 0 ? collect($slots)->min('harga') : $defaultBaseRate,
            'base_rate' => $defaultBaseRate,
            'prime_rate' => $defaultPrimeRate,
        ];
    }

    /**
     * @throws JsonException
     */
    public function getSlotStatusJson(string $lapanganId, string $tanggal): string
    {
        return json_encode($this->getSlotStatus($lapanganId, $tanggal), JSON_THROW_ON_ERROR);
    }

    private function resolveStatus(Jadwal $jadwal): string
    {
        $status = strtolower((string) $jadwal->status);
        $statusPembayaran = strtolower((string) $jadwal->status_pembayaran);

        if (in_array($status, ['dibatalkan', 'cancelled', 'rejected'], true)) {
            return 'tersedia';
        }

        return in_array($status, ['pending', 'menunggu_pembayaran'], true)
            || $statusPembayaran === 'belum_bayar'
            ? 'pending'
            : 'dibooking';
    }

    private function parseTime(mixed $time): Carbon
    {
        return Carbon::createFromFormat('H:i', substr((string) $time, 0, 5), 'Asia/Jakarta');
    }
}
