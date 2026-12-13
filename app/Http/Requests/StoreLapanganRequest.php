<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreLapanganRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:255'],
            'kategori' => ['required', 'string', 'max:100'],
            'jam_buka' => ['required', 'date_format:H:i'],
            'jam_tutup' => [
                'required',
                'date_format:H:i',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $buka = (string) $this->input('jam_buka', '');
                    $tutup = (string) $value;
                    if (! preg_match('/^\d{2}:\d{2}$/', $buka) || ! preg_match('/^\d{2}:\d{2}$/', $tutup)) {
                        return;
                    }
                    [$bh, $bm] = array_map('intval', explode(':', $buka));
                    [$th, $tm] = array_map('intval', explode(':', $tutup));
                    $bukaMin = ($bh * 60) + $bm;
                    $tutupMin = in_array($tutup, ['00:00', '24:00'], true) ? 1440 : (($th * 60) + $tm);
                    if ($tutupMin <= $bukaMin) {
                        $fail('Jam tutup harus lebih besar dari jam buka operasional.');
                    }
                },
            ],
            'deskripsi' => ['nullable', 'string'],
            'foto' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:3072'],
            'harga_weekday' => ['required', 'integer', 'min:1', 'max:9999999999'],
            'harga_weekday_malam' => ['nullable', 'integer', 'min:1', 'max:9999999999'],
            'harga_weekend' => ['required', 'integer', 'min:1', 'max:9999999999'],
            'harga_weekend_malam' => ['nullable', 'integer', 'min:1', 'max:9999999999'],
            'harga_tanggal_merah' => ['nullable', 'integer', 'min:1', 'max:9999999999'],
            'tanggal_khusus' => ['nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama.required' => 'Nama lapangan wajib diisi.',
            'kategori.required' => 'Kategori lapangan wajib diisi.',
            'jam_buka.required' => 'Jam buka operasional wajib diisi.',
            'jam_tutup.required' => 'Jam tutup operasional wajib diisi.',
            'foto.image' => 'File foto harus berupa gambar.',
            'foto.mimes' => 'Format foto harus jpeg, png, jpg, atau webp.',
            'foto.max' => 'Ukuran file foto maksimal 3MB.',
            'harga_weekday.required' => 'Tarif dasar weekday wajib diisi.',
            'harga_weekday.integer' => 'Tarif dasar weekday harus berupa bilangan bulat tanpa desimal.',
            'harga_weekday.min' => 'Tarif dasar weekday harus lebih dari Rp 0.',
            'harga_weekday_malam.integer' => 'Tarif malam weekday harus berupa bilangan bulat tanpa desimal.',
            'harga_weekday_malam.min' => 'Tarif malam weekday harus lebih dari Rp 0.',
            'harga_weekend.required' => 'Tarif dasar weekend wajib diisi.',
            'harga_weekend.integer' => 'Tarif dasar weekend harus berupa bilangan bulat tanpa desimal.',
            'harga_weekend.min' => 'Tarif dasar weekend harus lebih dari Rp 0.',
            'harga_weekend_malam.integer' => 'Tarif malam weekend harus berupa bilangan bulat tanpa desimal.',
            'harga_weekend_malam.min' => 'Tarif malam weekend harus lebih dari Rp 0.',
            'harga_tanggal_merah.integer' => 'Tarif khusus tanggal merah harus berupa bilangan bulat tanpa desimal.',
            'harga_tanggal_merah.min' => 'Tarif khusus tanggal merah harus lebih dari Rp 0.',
            'tanggal_khusus.date' => 'Format tanggal merah / tanggal khusus tidak valid.',
        ];
    }
}
