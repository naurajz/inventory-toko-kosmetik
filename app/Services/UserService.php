<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserService extends Service
{
    public function daftar(string $q, int $halaman)
    {
        $this->pastikanAdmin();

        $baris = DB::select(
            'SELECT * FROM v_data_user ORDER BY nama_pengguna'
        );

        foreach ($baris as $b) {
            unset($b->kata_sandi); // Password tidak pernah dikirim ke tampilan
        }

        return $this->paginasi(
            $this->cari($baris, $q, ['nama_pengguna', 'role_name']),
            $halaman,
            $q
        );
    }

    public function daftarRole(): array
    {
        $this->pastikanAdmin();

        return DB::select(
            'SELECT * FROM v_data_role ORDER BY nama_hak_akses'
        );
    }

    public function ambil(int $id): object
    {
        $this->pastikanAdmin();

        $u = $this->ambilSatu('v_data_user', 'user_id', $id);
        $u->idrole = $this->idRoleDari((string) $u->role_name);

        unset($u->kata_sandi);

        return $u;
    }

    public function simpan(array $data): void
    {
        $this->pastikanAdmin();

        $username = trim($data['username']);
        $idrole   = (int) $data['idrole'];

        $this->tulis(function () use ($username, $idrole, $data) {
            if (DB::select(
                'SELECT * FROM v_data_user WHERE nama_pengguna = ?',
                [$username]
            )) {
                $this->tolak('username', "Username \"{$username}\" sudah dipakai.");
            }

            if (! DB::select(
                'SELECT * FROM v_data_role WHERE role_id = ?',
                [$idrole]
            )) {
                $this->tolak('idrole', 'Role yang dipilih tidak ditemukan.');
            }

            DB::statement(
                'INSERT INTO `user` (username, password, idrole) VALUES (?, ?, ?)',
                [$username, Hash::make($data['password']), $idrole]
            );
        });
    }

    public function ubah(int $id, array $data): int
    {
        $this->pastikanAdmin();

        $lama = $this->ambil($id);
        $username = trim($data['username']);
        $idrole = (int) $data['idrole'];
        $akunSendiri = ($id === (int) session('iduser'));

        if ($akunSendiri && $idrole !== (int) $lama->idrole) {
            $this->tolak('idrole', 'Role akun yang sedang login tidak boleh diubah.');
        }

        return $this->tulis(function () use ($id, $lama, $username, $idrole, $data, $akunSendiri) {
            if (DB::select(
                'SELECT * FROM v_data_user WHERE nama_pengguna = ? AND user_id <> ?',
                [$username, $id]
            )) {
                $this->tolak('username', "Username \"{$username}\" sudah dipakai.");
            }

            if (! DB::select(
                'SELECT * FROM v_data_role WHERE role_id = ?',
                [$idrole]
            )) {
                $this->tolak('idrole', 'Role yang dipilih tidak ditemukan.');
            }

            $baru = [
                'username' => $username,
                'idrole' => $idrole,
            ];

            if (! empty($data['password'])) {
                $baru['password'] = Hash::make($data['password']);
            }

            $jumlah = $this->ubahKolom(
                'user',
                'iduser',
                $id,
                [
                    'username' => $lama->nama_pengguna,
                    'idrole' => $lama->role_id,
                    'password' => null,
                ],
                $baru,
                ['username', 'idrole', 'password']
            );

            if ($akunSendiri && $username !== $lama->nama_pengguna) {
                session(['username' => $username]);
            }

            return $jumlah;
        });
    }

    private function idRoleDari(string $namaRole): ?int
    {
        $baris = DB::select(
            'SELECT * FROM v_data_role WHERE nama_hak_akses = ?',
            [$namaRole]
        );

        return $baris ? (int) $baris[0]->role_id : null;
    }
}
