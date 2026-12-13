<?php

namespace App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class FilterKartuStokRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // hak akses dicek di middleware dan Service
    }

    public function rules(): array
    {
        return [
            'idbarang' => ['required_with:dari,sampai', 'nullable', 'integer', 'min:1', 'max:2147483647'],
            'dari'     => ['nullable', 'date_format:Y-m-d'],
            'sampai'   => ['nullable', 'date_format:Y-m-d', 'after_or_equal:dari'],
        ];
    }

    public function messages(): array
    {
        return [
            'idbarang.required_with'  => 'Barang wajib dipilih.',
            'idbarang.integer'        => 'Barang tidak valid.',
            'dari.date_format'        => 'Tanggal awal tidak valid.',
            'sampai.date_format'      => 'Tanggal akhir tidak valid.',
            'sampai.after_or_equal'   => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
        ];
    }
}
