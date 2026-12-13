<?php

namespace App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class PenjualanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // hak akses dijaga middleware + Service
    }

    protected function prepareForValidation(): void
    {
        $rows = array_filter(
            (array) $this->input('rows', []),
            fn ($r) => is_array($r) && (!empty($r['idbarang']) || !empty($r['jumlah']))
        );

        $this->merge(['rows' => array_values($rows)]);
    }

    public function rules(): array
    {
        return [
            'rows'            => ['required', 'array', 'min:1'],
            'rows.*.idbarang' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'rows.*.jumlah'   => ['required', 'integer', 'min:1', 'max:2147483647'],
        ];
    }

    public function messages(): array
    {
        return [
            'rows.required'            => 'Pilih minimal satu barang.',
            'rows.min'                 => 'Pilih minimal satu barang.',
            'rows.*.idbarang.required' => 'Barang wajib dipilih di setiap baris.',
            'rows.*.idbarang.integer'  => 'Barang tidak valid.',
            'rows.*.jumlah.required'   => 'Jumlah wajib diisi di setiap baris.',
            'rows.*.jumlah.integer'    => 'Jumlah harus bilangan bulat.',
            'rows.*.jumlah.min'        => 'Jumlah minimal 1.',
            'rows.*.jumlah.max'        => 'Jumlah terlalu besar.',
        ];
    }
}
