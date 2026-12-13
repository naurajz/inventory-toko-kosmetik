<?php

namespace App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class PenerimaanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // hak akses dijaga middleware + Service
    }

    protected function prepareForValidation(): void
    {
        $jumlah = [];

        foreach ((array) $this->input('jumlah', []) as $idbarang => $nilai) {
            $jumlah[$idbarang] = ($nilai === null || $nilai === '') ? 0 : $nilai;
        }

        $this->merge(['jumlah' => $jumlah]);
    }

    public function rules(): array
    {
        $aturan = [
            'jumlah'   => ['required', 'array', 'min:1'],
            'jumlah.*' => ['integer', 'min:0', 'max:2147483647'],
        ];

        // idpengadaan hanya dikirim saat membuat baru (POST).
        if ($this->isMethod('post')) {
            $aturan['idpengadaan'] = ['required', 'integer', 'min:1'];
        }

        return $aturan;
    }

    public function messages(): array
    {
        return [
            'idpengadaan.required' => 'Pengadaan wajib dipilih.',
            'idpengadaan.integer'  => 'Pengadaan tidak valid.',
            'jumlah.required'      => 'Isi jumlah terima minimal satu barang.',
            'jumlah.*.integer'     => 'Jumlah terima harus berupa bilangan bulat.',
            'jumlah.*.min'         => 'Jumlah terima tidak boleh negatif.',
            'jumlah.*.max'         => 'Jumlah terima terlalu besar.',
        ];
    }
}
