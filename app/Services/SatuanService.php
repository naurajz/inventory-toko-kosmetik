<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class SatuanService extends Service
{
    public function daftar(string $q, int $halaman)
    {
        $this->pastikanAdmin();

        $baris = DB::select(
            'SELECT * FROM v_data_satuan ORDER BY nama_unit'
        );

        return $this->paginasi(
            $this->cari($baris, $q, ['nama_unit']),
            $halaman,
            $q
        );
    }

    public function ambil(int $id): object
    {
        $this->pastikanAdmin();

        return $this->ambilSatu('v_data_satuan', 'unit_id', $id);
    }

    public function simpan(array $data): void
    {
        $this->pastikanAdmin();
        $nama = trim($data['nama_satuan']);

        $this->tulis(function () use ($nama) {
            $ada = DB::select(
                'SELECT * FROM v_data_satuan WHERE nama_unit = ?',
                [$nama]
            );

            if ($ada) {
                $this->tolak('nama_satuan', "Nama satuan \"{$nama}\" sudah ada.");
            }

            DB::statement(
                'INSERT INTO satuan (nama_satuan, status) VALUES (?, ?)',
                [$nama, 1]
            );
        });
    }

    public function ubah(int $id, array $data): int
    {
        $this->pastikanAdmin();

        $lama = $this->ambilSatu('v_data_satuan', 'unit_id', $id);
        $nama = trim($data['nama_satuan']);

        return $this->tulis(function () use ($id, $lama, $nama) {
            $ada = DB::select(
                'SELECT * FROM v_data_satuan WHERE nama_unit = ? AND unit_id <> ?',
                [$nama, $id]
            );

            if ($ada) {
                $this->tolak('nama_satuan', "Nama satuan \"{$nama}\" sudah ada.");
            }

            // Petakan alias VIEW ke nama kolom tabel asli.
            $dataLama = [
                'nama_satuan' => $lama->nama_unit,
            ];

            return $this->ubahKolom(
                'satuan',
                'idsatuan',
                $id,
                $dataLama,
                ['nama_satuan' => $nama],
                ['nama_satuan']
            );
        });
    }

    // Mengembalikan true jika sekarang aktif.
    public function ubahStatus(int $id): bool
    {
        $this->pastikanAdmin();

        $lama = $this->ambilSatu('v_data_satuan', 'unit_id', $id);
        $baru = ((int) $lama->status_data === 1) ? 0 : 1;

        $this->tulis(
            fn () => DB::statement(
                'UPDATE satuan SET status = ? WHERE idsatuan = ?',
                [$baru, $id]
            )
        );

        return $baru === 1;
    }
}
