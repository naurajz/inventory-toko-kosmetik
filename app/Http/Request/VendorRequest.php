<?php

namespace App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class VendorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama_vendor' => ['required', 'string', 'max:100'],
            'badan_hukum' => ['required', 'in:P,C,U,N'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_vendor.required' => 'Nama vendor wajib diisi.',
            'nama_vendor.max'      => 'Nama vendor maksimal 100 karakter.',
            'badan_hukum.required' => 'Badan hukum wajib dipilih.',
            'badan_hukum.in'       => 'Badan hukum tidak valid.',
        ];
    }
}
