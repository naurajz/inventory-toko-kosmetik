<?php

namespace App\Services;

use App\Exceptions\GagalSimpan;
use Illuminate\Support\Facades\DB;

class MarginService extends Service
{
    // Mengembalikan margin aktif (array) dan riwayat (paginator).
    public function daftar(int $halaman): array
    {
        $this->pastikanAdmin();

        $baris = DB::select(
            'SELECT * FROM v_data_margin ORDER BY margin_id DESC'
        );

        $aktif = array_values(
            array_filter($baris, fn ($m) => (int) $m->status_data === 1)
        );

        return [
            'aktif' => $aktif,
            'riwayat' => $this->paginasi($baris, $halaman)
        ];
    }

    // Ganti margin tanpa START TRANSACTION; selalu tepat satu margin aktif.
    public function ganti(float $persen): void
    {
        $this->pastikanAdmin();

        if ($persen <= 0 || $persen > 100) {
            throw new GagalSimpan('Persen margin harus lebih dari 0 dan maksimal 100.');
        }

        $iduser = (int) session('iduser');

        $this->tulis(function () use ($persen, $iduser) {
            // 1. Simpan margin baru dalam keadaan nonaktif.
            // Tetap menggunakan nama kolom asli tabel margin_penjualan.
            DB::statement(
                'INSERT INTO margin_penjualan (persen, status, iduser)
                 VALUES (?, ?, ?)',
                [$persen, 0, $iduser]
            );

            // 2. Ambil ID margin baru dari VIEW.
            $baru = DB::select(
                'SELECT * FROM v_data_margin
                 ORDER BY margin_id DESC
                 LIMIT 1'
            );

            $idbaru = (int) $baru[0]->margin_id;

            // 3. Satu UPDATE: margin baru menjadi aktif, margin lama nonaktif.
            // Tetap menggunakan nama kolom asli tabel margin_penjualan.
            DB::statement(
    'CALL sp_aktifkan_margin(?)',
    [$idbaru]
);

            // 4. Pastikan tepat satu margin aktif berdasarkan VIEW.
            $aktif = DB::select(
                'SELECT * FROM v_data_margin WHERE status_data = 1'
            );

            if (count($aktif) !== 1) {
                throw new GagalSimpan('Margin aktif harus tepat satu. Hubungi administrator.');
            }
        });
    }
}
