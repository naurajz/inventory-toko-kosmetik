<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class BarangService extends Service
{
    public const JENIS = [
        'S' => 'Skincare',
        'M' => 'Make-up',
        'B' => 'Body Care',
        'H' => 'Hair Care'
    ];

    public function daftar(string $q, int $halaman)
    {
        $this->pastikanAdmin();

        $baris = DB::select('SELECT * FROM v_data_barang ORDER BY nama_barang');

        return $this->paginasi(
            $this->cari($baris, $q, ['nama_barang', 'nama_unit']),
            $halaman,
            $q
        );
    }

    public function ambil(int $id): object
    {
        $this->pastikanAdmin();

        return $this->ambilSatu('v_data_barang', 'barang_id', $id);
    }

    // Satuan aktif untuk pilihan form; satuan barang saat ini tetap ditampilkan walau nonaktif.
    public function opsiSatuan(?int $idSaatIni): array
    {
        $this->pastikanAdmin();

        $opsi = DB::select(
            'SELECT * FROM v_data_satuan WHERE status_data = 1 ORDER BY nama_unit'
        );

        if ($idSaatIni) {
            foreach ($opsi as $s) {
                if ((int) $s->unit_id === $idSaatIni) {
                    return $opsi;
                }
            }

            $saatIni = DB::select(
                'SELECT * FROM v_data_satuan WHERE unit_id = ?',
                [$idSaatIni]
            );

            $opsi = array_merge($opsi, $saatIni);
        }

        return $opsi;
    }

    public function simpan(array $data): void
    {
        $this->pastikanAdmin();

        $nama     = trim($data['nama']);
        $idsatuan = (int) $data['idsatuan'];

        $this->tulis(function () use ($nama, $data, $idsatuan) {
            $this->pastikanSatuanAktif($idsatuan);

            // Tetap INSERT ke tabel barang, bukan ke VIEW.
            // Harga awal 0 (diatur trigger saat penerimaan), status awal 1.
            DB::statement(
                'INSERT INTO barang (jenis, nama, idsatuan, status, harga) VALUES (?, ?, ?, ?, ?)',
                [$data['jenis'], $nama, $idsatuan, 1, 0]
            );
        });
    }

    public function ubah(int $id, array $data): int
    {
        $this->pastikanAdmin();

        $lama = $this->ambilSatu('v_data_barang', 'barang_id', $id);

        $idsatuan = (int) $data['idsatuan'];

        $baru = [
            'nama'     => trim($data['nama']),
            'jenis'    => $data['jenis'],
            'idsatuan' => $idsatuan,
        ];

        return $this->tulis(function () use ($id, $lama, $baru, $idsatuan) {

            // Satuan wajib aktif hanya jika satuannya diganti.
            if ($idsatuan !== (int) $lama->unit_id) {
                $this->pastikanSatuanAktif($idsatuan);
            }

            // Alias VIEW dipetakan kembali ke nama kolom tabel asli.
            $dataLama = [
                'nama'     => $lama->nama_barang,
                'jenis'    => $lama->kode_jenis,
                'idsatuan' => $lama->unit_id,
            ];

            return $this->ubahKolom(
                'barang',
                'idbarang',
                $id,
                $dataLama,
                $baru,
                ['nama', 'jenis', 'idsatuan']
            );
        });
    }

    // Mengembalikan true jika sekarang aktif.
    public function ubahStatus(int $id): bool
    {
        $this->pastikanAdmin();

        $lama = $this->ambilSatu('v_data_barang', 'barang_id', $id);

        $baru = ((int) $lama->status_data === 1) ? 0 : 1;

        // UPDATE tetap dilakukan pada tabel barang.
        $this->tulis(fn () => DB::statement(
            'UPDATE barang SET status = ? WHERE idbarang = ?',
            [$baru, $id]
        ));

        return $baru === 1;
    }

    private function pastikanSatuanAktif(int $idsatuan): void
    {
        $ada = DB::select(
            'SELECT * FROM v_data_satuan WHERE unit_id = ? AND status_data = 1',
            [$idsatuan]
        );

        if (! $ada) {
            $this->tolak('idsatuan', 'Satuan tidak ditemukan atau sudah nonaktif.');
        }
    }
}
