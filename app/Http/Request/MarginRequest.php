<?php

namespace App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class MarginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'persen' => ['required', 'numeric', 'gt:0', 'lte:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'persen.required' => 'Persen margin wajib diisi.',
            'persen.numeric'  => 'Persen harus berupa angka (gunakan titik untuk desimal, contoh 12.5).',
            'persen.gt'       => 'Persen harus lebih dari 0.',
            'persen.lte'      => 'Persen maksimal 100.',
        ];
    }
}
