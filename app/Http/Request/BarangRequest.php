<?php

namespace App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class BarangRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama'     => ['required', 'string', 'max:45'],
            'jenis'    => ['required', 'in:S,M,B,H'],
            'idsatuan' => ['required', 'integer', 'min:1', 'max:2147483647'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama.required'     => 'Nama barang wajib diisi.',
            'nama.max'          => 'Nama barang maksimal 45 karakter.',
            'jenis.required'    => 'Jenis barang wajib dipilih.',
            'jenis.in'          => 'Jenis barang tidak valid.',
            'idsatuan.required' => 'Satuan wajib dipilih.',
            'idsatuan.integer'  => 'Satuan tidak valid.',
            'idsatuan.min'      => 'Satuan tidak valid.',
            'idsatuan.max'      => 'Satuan tidak valid.',
        ];
    }
}
