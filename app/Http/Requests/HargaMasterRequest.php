<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class HargaMasterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'lapangan_id' => ['required', 'uuid', 'exists:lapangans,id'],
            'jenis_hari' => ['required', 'in:weekday,weekend'],
            'tanggal_khusus' => ['nullable', 'date'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => [
                'required',
                'date_format:H:i',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $mulai = (string) $this->input('jam_mulai', '');
                    $selesai = (string) $value;
                    if (! preg_match('/^\d{2}:\d{2}$/', $mulai) || ! preg_match('/^\d{2}:\d{2}$/', $selesai)) {
                        return;
                    }
                    [$mh, $mm] = array_map('intval', explode(':', $mulai));
                    [$sh, $sm] = array_map('intval', explode(':', $selesai));
                    $mulaiMin = ($mh * 60) + $mm;
                    $selesaiMin = in_array($selesai, ['00:00', '24:00'], true) ? 1440 : (($sh * 60) + $sm);
                    if ($selesaiMin <= $mulaiMin) {
                        $fail('Jam selesai harus lebih besar dari jam mulai.');
                    }
                },
            ],
            'harga' => ['required', 'integer', 'min:1', 'max:9999999999'],
        ];
    }

    public function messages(): array
    {
        return [
            'lapangan_id.required' => 'Lapangan wajib dipilih.',
            'lapangan_id.exists' => 'Lapangan tidak ditemukan di database.',
            'jenis_hari.required' => 'Jenis hari wajib dipilih.',
            'jenis_hari.in' => 'Jenis hari harus berupa weekday atau weekend.',
            'jam_mulai.required' => 'Jam mulai wajib diisi.',
            'jam_selesai.required' => 'Jam selesai wajib diisi.',
            'harga.required' => 'Tarif harga wajib diisi.',
            'harga.integer' => 'Tarif harga harus berupa bilangan bulat tanpa desimal.',
            'harga.min' => 'Tarif harga harus lebih dari Rp 0.',
            'harga.max' => 'Tarif harga melebihi batas maksimum yang diizinkan.',
        ];
    }
}
