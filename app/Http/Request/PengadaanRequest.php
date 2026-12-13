<?php

namespace App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class PengadaanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'idvendor'             => ['required', 'integer', 'min:1', 'max:2147483647'],
            'items'                => ['required', 'array', 'min:1'],
            'items.*.idbarang'     => ['required', 'integer', 'min:1', 'max:2147483647', 'distinct'],
            'items.*.jumlah'       => ['required', 'integer', 'min:1', 'max:2147483647'],
            'items.*.harga_satuan' => ['required', 'integer', 'min:1', 'max:2147483647'],
        ];
    }

    public function messages(): array
    {
        return [
            'idvendor.required' => 'Vendor wajib dipilih.',
            'idvendor.integer'  => 'Vendor tidak valid.',
            'idvendor.min'      => 'Vendor tidak valid.',
            'idvendor.max'      => 'Vendor tidak valid.',

            'items.required' => 'Tambahkan minimal satu barang.',
            'items.array'    => 'Data barang tidak valid.',
            'items.min'      => 'Tambahkan minimal satu barang.',

            'items.*.idbarang.required' => 'Barang wajib dipilih pada setiap baris.',
            'items.*.idbarang.integer'  => 'Barang tidak valid.',
            'items.*.idbarang.min'      => 'Barang tidak valid.',
            'items.*.idbarang.max'      => 'Barang tidak valid.',
            'items.*.idbarang.distinct' => 'Barang yang sama tidak boleh dipilih lebih dari sekali.',

            'items.*.jumlah.required' => 'Jumlah wajib diisi pada setiap baris.',
            'items.*.jumlah.integer'  => 'Jumlah harus berupa bilangan bulat.',
            'items.*.jumlah.min'      => 'Jumlah minimal 1.',
            'items.*.jumlah.max'      => 'Jumlah maksimal 2.147.483.647.',

            'items.*.harga_satuan.required' => 'Harga satuan wajib diisi pada setiap baris.',
            'items.*.harga_satuan.integer'  => 'Harga satuan harus berupa bilangan bulat.',
            'items.*.harga_satuan.min'      => 'Harga satuan minimal 1.',
            'items.*.harga_satuan.max'      => 'Harga satuan maksimal 2.147.483.647.',
        ];
    }
}
