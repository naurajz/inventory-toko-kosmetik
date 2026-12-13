<?php

namespace App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class SimpanReturRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // hak akses dicek di middleware dan Service
    }

    public function rules(): array
    {
        return [
            'idpenerimaan'     => ['required', 'integer', 'min:1', 'max:2147483647'],
            'item'             => ['required', 'array'],
            'item.*.jumlah'    => ['nullable', 'integer', 'min:0', 'max:2147483647'],
            'item.*.alasan'    => ['nullable', 'string', 'max:200', 'not_regex:/[|;]/'],
        ];
    }

    public function messages(): array
    {
        return [
            'idpenerimaan.required'  => 'Penerimaan wajib dipilih.',
            'item.required'          => 'Isi minimal satu barang yang diretur.',
            'item.*.jumlah.integer'  => 'Jumlah retur harus berupa angka bulat.',
            'item.*.jumlah.min'      => 'Jumlah retur tidak boleh negatif.',
            'item.*.jumlah.max'      => 'Jumlah retur terlalu besar.',
            'item.*.alasan.max'      => 'Alasan maksimal 200 karakter.',
            'item.*.alasan.not_regex'=> 'Alasan tidak boleh mengandung karakter | atau ;.',
        ];
    }
}
