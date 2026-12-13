<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class RoleService extends Service
{
    public function daftar(): array
    {
        $this->pastikanAdmin();

        return DB::select('SELECT * FROM v_data_role ORDER BY role_id');
    }

    public function simpan(array $data): void
    {
        $this->pastikanAdmin();
        $nama = trim($data['nama_role']);

        $this->tulis(function () use ($nama) {
            $ada = DB::select(
                'SELECT * FROM v_data_role WHERE nama_hak_akses = ?',
                [$nama]
            );

            if ($ada) {
                $this->tolak('nama_role', "Role \"{$nama}\" sudah ada.");
            }

            DB::statement('INSERT INTO role (nama_role) VALUES (?)', [$nama]);
        });
    }
}
