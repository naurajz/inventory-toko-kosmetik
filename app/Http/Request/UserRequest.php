<?php

namespace App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $tambah = $this->isMethod('post');

        return [
            'username' => ['required', 'string', 'max:45'],
            'password' => $tambah
                ? ['required', 'string', 'min:8', 'max:72']
                : ['nullable', 'string', 'min:8', 'max:72'],
            'idrole'   => ['required', 'integer', 'min:1', 'max:2147483647'],
        ];
    }

    public function messages(): array
    {
        return [
            'username.required' => 'Username wajib diisi.',
            'username.max'      => 'Username maksimal 45 karakter.',
            'password.required' => 'Password wajib diisi.',
            'password.min'      => 'Password minimal 8 karakter.',
            'password.max'      => 'Password maksimal 72 karakter.',
            'idrole.required'   => 'Role wajib dipilih.',
            'idrole.integer'    => 'Role tidak valid.',
            'idrole.min'        => 'Role tidak valid.',
            'idrole.max'        => 'Role tidak valid.',
        ];
    }
}
