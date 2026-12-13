<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class VendorService extends Service
{
    public const BADAN = [
        'P' => 'PT',
        'C' => 'CV',
        'U' => 'UD',
        'N' => 'Non Badan Hukum',
    ];

    public function daftar(string $q, int $halaman)
    {
        $this->pastikanAdmin();

        $baris = DB::select(
            'SELECT * FROM v_data_vendor ORDER BY nama_perusahaan'
        );

        return $this->paginasi(
            $this->cari($baris, $q, ['nama_perusahaan']),
            $halaman,
            $q
        );
    }

    public function ambil(int $id): object
    {
        $this->pastikanAdmin();

        return $this->ambilSatu('v_data_vendor', 'vendor_id', $id);
    }

    public function simpan(array $data): void
    {
        $this->pastikanAdmin();

        $this->tulis(fn () => DB::statement(
            'INSERT INTO vendor (nama_vendor, badan_hukum, status) VALUES (?, ?, ?)',
            [trim($data['nama_vendor']), $data['badan_hukum'], 'A']
        ));
    }

    public function ubah(int $id, array $data): int
    {
        $this->pastikanAdmin();

        $lama = $this->ambilSatu('v_data_vendor', 'vendor_id', $id);

        $baru = [
            'nama_vendor' => trim($data['nama_vendor']),
            'badan_hukum' => $data['badan_hukum'],
        ];

        // Petakan alias VIEW ke nama kolom tabel asli.
        $dataLama = [
            'nama_vendor' => $lama->nama_perusahaan,
            'badan_hukum' => $lama->kode_badan_usaha,
        ];

        return $this->tulis(fn () => $this->ubahKolom(
            'vendor',
            'idvendor',
            $id,
            $dataLama,
            $baru,
            ['nama_vendor', 'badan_hukum']
        ));
    }

    // Mengembalikan true jika sekarang aktif (A).
    public function ubahStatus(int $id): bool
    {
        $this->pastikanAdmin();

        $lama = $this->ambilSatu('v_data_vendor', 'vendor_id', $id);
        $baru = ($lama->status_data === 'A') ? 'N' : 'A';

        $this->tulis(fn () => DB::statement(
            'UPDATE vendor SET status = ? WHERE idvendor = ?',
            [$baru, $id]
        ));

        return $baru === 'A';
    }
}
