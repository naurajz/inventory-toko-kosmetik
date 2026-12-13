<?php

namespace App\Services;

use App\Exceptions\GagalSimpan;
use Illuminate\Support\Facades\DB;
use Throwable;

class PenerimaanService extends Service
{
    private const INT_MAX = 2147483647;

    private function pastikanRole(array $role): void
    {
        if (!in_array(session('nama_role'), $role, true)) {
            abort(403);
        }
    }

    public function daftar(int $halaman)
    {
        $this->pastikanRole(['Administrator', 'Staf Gudang']);

        $baris = DB::select(
            'SELECT * FROM v_data_penerimaan ORDER BY penerimaan_id DESC'
        );

        return $this->paginasi($baris, $halaman);
    }

    // Pengadaan yang masih bisa diterima (status P atau S).
    public function pengadaanTersedia(): array
    {
        $this->pastikanRole(['Administrator', 'Staf Gudang']);

        return DB::select(
            'SELECT * FROM v_data_pengadaan
             WHERE status_transaksi IN (?, ?)
             ORDER BY pengadaan_id DESC',
            ['P', 'S']
        );
    }

    // Barang pengadaan yang masih punya sisa.
    public function opsiBarang(int $idpengadaan): array
    {
        $this->pastikanRole(['Administrator', 'Staf Gudang']);

        return DB::select(
            'SELECT * FROM v_opsi_penerimaan_pengadaan
             WHERE pengadaan_id = ?
             ORDER BY barang_id',
            [$idpengadaan]
        );
    }

    //helper

    private function ambilHeader(int $idpenerimaan): object
    {
        $header = DB::select(
            'SELECT * FROM v_data_penerimaan WHERE penerimaan_id = ?',
            [$idpenerimaan]
        );

        if (count($header) === 0) {
            abort(404);
        }

        return $header[0];
    }

    private function pastikanPending(object $header): void
    {
        if ($header->kode_konfirmasi !== 'P') {
            throw new GagalSimpan(
                'Penerimaan yang sudah dikonfirmasi tidak bisa diubah atau dihapus.'
            );
        }
    }

    private function pastikanPengadaanAktif(int $idpengadaan): void
    {
        $pengadaan = DB::select(
            'SELECT * FROM v_data_pengadaan WHERE pengadaan_id = ?',
            [$idpengadaan]
        );

        if (count($pengadaan) === 0) {
            throw new GagalSimpan('Pengadaan tidak ditemukan.');
        }

        if (!in_array($pengadaan[0]->status_transaksi, ['P', 'S'], true)) {
            throw new GagalSimpan('Pengadaan ini tidak bisa menerima barang lagi.');
        }
    }

    private function pastikanTidakOverflow(int $jumlah, int $harga, string $nama): void
    {
        if ($jumlah * $harga > self::INT_MAX) {
            throw new GagalSimpan("Nilai subtotal {$nama} terlalu besar.");
        }
    }

    // Peta barang_id => baris v_detail_pengadaan (sisa dari penerimaan Confirmed).
    private function petaSisa(int $idpengadaan): array
    {
        $peta = [];

        $baris = DB::select(
            'SELECT * FROM v_detail_pengadaan
             WHERE pengadaan_id = ?
             ORDER BY barang_id',
            [$idpengadaan]
        );

        foreach ($baris as $b) {
            $peta[(int) $b->barang_id] = $b;
        }

        return $peta;
    }

    // Peta barang_id => baris v_detail_penerimaan milik satu penerimaan.
    private function petaDetail(int $idpenerimaan): array
    {
        $peta = [];

        $baris = DB::select(
            'SELECT * FROM v_detail_penerimaan
             WHERE penerimaan_id = ?
             ORDER BY detail_penerimaan_id',
            [$idpenerimaan]
        );

        foreach ($baris as $b) {
            $peta[(int) $b->barang_id] = $b;
        }

        return $peta;
    }

    // ------------------------------------------------------------
    // Buat penerimaan baru (status Pending)
    // ------------------------------------------------------------

    // Validasi aturan bisnis; harga selalu dari VIEW, bukan dari form.
    private function susunItem(int $idpengadaan, array $jumlah): array
    {
        $this->pastikanPengadaanAktif($idpengadaan);

        $opsi = [];

        foreach ($this->opsiBarang($idpengadaan) as $o) {
            $opsi[(int) $o->barang_id] = $o;
        }

        $items = [];

        foreach ($jumlah as $idbarang => $j) {
            $idbarang = (int) $idbarang;
            $j = (int) $j;

            if ($j <= 0) {
                continue;
            }

            if (!isset($opsi[$idbarang])) {
                throw new GagalSimpan(
                    "Barang #{$idbarang} tidak ada di pengadaan ini atau sudah tidak punya sisa."
                );
            }

            $o = $opsi[$idbarang];

            if ((int) $o->status_barang !== 1) {
                throw new GagalSimpan(
                    "Barang {$o->nama_barang} nonaktif dan tidak bisa diterima."
                );
            }

            if ($j > (int) $o->kuantitas_tersisa) {
                throw new GagalSimpan(
                    "Jumlah terima {$o->nama_barang} melebihi sisa ({$o->kuantitas_tersisa})."
                );
            }

            $this->pastikanTidakOverflow($j, (int) $o->harga_per_unit, $o->nama_barang);

            $items[$idbarang] = [
                'jumlah' => $j,
                'harga'  => (int) $o->harga_per_unit
            ];
        }

        if (count($items) === 0) {
            throw new GagalSimpan(
                'Isi jumlah terima minimal satu barang lebih dari 0.'
            );
        }

        ksort($items);

        return $items;
    }

    // Simpan header + detail; mengembalikan ID penerimaan.
    // Transaksi dikelola di dalam stored procedure.
    public function simpan(int $idpengadaan, array $jumlah): int
    {
        $this->pastikanRole(['Administrator', 'Staf Gudang']);

        // Semua validasi dilakukan sebelum ada yang ditulis ke database.
        $items  = $this->susunItem($idpengadaan, $jumlah);
        $iduser = (int) session('iduser');

        try {
            $hasil = DB::select(
                'CALL sp_simpan_penerimaan(?, ?)',
                [$idpengadaan, $iduser]
            );

            $idpenerimaan = (int) $hasil[0]->idpenerimaan;

            foreach ($items as $idbarang => $i) {
                DB::statement(
                    'CALL sp_simpan_detail_penerimaan(?, ?, ?, ?)',
                    [$idpenerimaan, $idbarang, $i['jumlah'], $i['harga']]
                );
            }
        } catch (Throwable $e) {
            report($e);

            throw new GagalSimpan('Penerimaan gagal disimpan.');
        }

        return $idpenerimaan;
    }

    // ------------------------------------------------------------
    // Detail
    // ------------------------------------------------------------

    public function detail(int $idpenerimaan): array
    {
        $this->pastikanRole(['Administrator', 'Staf Gudang']);

        $header = $this->ambilHeader($idpenerimaan);

        $detail = DB::select(
            'SELECT * FROM v_detail_penerimaan
             WHERE penerimaan_id = ?
             ORDER BY detail_penerimaan_id',
            [$idpenerimaan]
        );

        $pengadaan = DB::select(
            'SELECT * FROM v_data_pengadaan WHERE pengadaan_id = ?',
            [$header->pengadaan_id]
        );

        $stok = [];

        foreach ($detail as $d) {
            $s = DB::select(
                'SELECT * FROM v_stok_barang WHERE barang_id = ?',
                [$d->barang_id]
            );

            $stok[(int) $d->barang_id] = $s[0] ?? null;
        }

        return [
            'header'    => $header,
            'detail'    => $detail,
            'pengadaan' => $pengadaan[0] ?? null,
            'stok'      => $stok,
        ];
    }

    // ------------------------------------------------------------
    // Edit (hanya Pending)
    // ------------------------------------------------------------

    public function dataEdit(int $idpenerimaan): array
    {
        $this->pastikanRole(['Administrator', 'Staf Gudang']);

        $header = $this->ambilHeader($idpenerimaan);
        $this->pastikanPending($header);

        return [
            'header' => $header,
            'sisa'   => $this->petaSisa((int) $header->pengadaan_id),
            'ada'    => $this->petaDetail($idpenerimaan),
        ];
    }

    // $jumlah = [barang_id => jumlah terima baru]; 0 berarti hapus item.
    public function perbarui(int $idpenerimaan, array $jumlah): void
    {
        $this->pastikanRole(['Administrator', 'Staf Gudang']);

        $header = $this->ambilHeader($idpenerimaan);
        $this->pastikanPending($header);

        $idpengadaan = (int) $header->pengadaan_id;
        $this->pastikanPengadaanAktif($idpengadaan);

        $sisa = $this->petaSisa($idpengadaan);
        $ada  = $this->petaDetail($idpenerimaan);

        $opsi = [];
        foreach ($this->opsiBarang($idpengadaan) as $o) {
            $opsi[(int) $o->barang_id] = $o;
        }

        // Susun rencana dulu; belum ada yang ditulis ke database.
        $rencana = [];
        $jumlahItem = 0;

        foreach ($sisa as $idbarang => $s) {
            $j = (int) ($jumlah[$idbarang] ?? 0);

            if ($j > (int) $s->kuantitas_tersisa) {
                throw new GagalSimpan(
                    "Jumlah terima {$s->nama_barang} melebihi sisa ({$s->kuantitas_tersisa})."
                );
            }

            if ($j > 0) {
                $this->pastikanTidakOverflow($j, (int) $s->harga_per_unit, $s->nama_barang);
                $jumlahItem++;

                if (isset($ada[$idbarang])) {
                    if (
                        (int) $ada[$idbarang]->kuantitas_diterima !== $j
                        || (int) $ada[$idbarang]->harga_per_unit !== (int) $s->harga_per_unit
                    ) {
                        $rencana[] = [
                            'aksi'   => 'koreksi',
                            'detail' => (int) $ada[$idbarang]->detail_penerimaan_id,
                            'jumlah' => $j,
                            'harga'  => (int) $s->harga_per_unit,
                        ];
                    }
                } else {
                    if (!isset($opsi[$idbarang]) || (int) $opsi[$idbarang]->status_barang !== 1) {
                        throw new GagalSimpan(
                            "Barang {$s->nama_barang} nonaktif atau sudah tidak punya sisa."
                        );
                    }

                    $rencana[] = [
                        'aksi'   => 'tambah',
                        'barang' => $idbarang,
                        'jumlah' => $j,
                        'harga'  => (int) $s->harga_per_unit,
                    ];
                }
            } elseif (isset($ada[$idbarang])) {
                $rencana[] = [
                    'aksi'   => 'hapus',
                    'detail' => (int) $ada[$idbarang]->detail_penerimaan_id,
                ];
            }
        }

        // Detail lama yang barangnya sudah tidak ada di pengadaan ikut dihapus.
        foreach ($ada as $idbarang => $d) {
            if (!isset($sisa[$idbarang])) {
                $rencana[] = [
                    'aksi'   => 'hapus',
                    'detail' => (int) $d->detail_penerimaan_id,
                ];
            }
        }

        if ($jumlahItem === 0) {
            throw new GagalSimpan(
                'Penerimaan harus punya minimal satu barang. Untuk membatalkan, gunakan tombol Hapus.'
            );
        }

        if (count($rencana) === 0) {
            return; // tidak ada perubahan
        }

        // Transaksi dikelola di dalam stored procedure.
        try {
            foreach ($rencana as $r) {
                if ($r['aksi'] === 'koreksi') {
                    DB::statement(
                        'CALL sp_koreksi_detail_penerimaan(?, ?, ?)',
                        [$r['detail'], $r['jumlah'], $r['harga']]
                    );
                } elseif ($r['aksi'] === 'tambah') {
                    DB::statement(
                        'CALL sp_simpan_detail_penerimaan(?, ?, ?, ?)',
                        [$idpenerimaan, $r['barang'], $r['jumlah'], $r['harga']]
                    );
                } else {
                    DB::statement(
                        'CALL sp_hapus_detail_penerimaan(?)',
                        [$r['detail']]
                    );
                }
            }
        } catch (Throwable $e) {
            report($e);

            throw new GagalSimpan('Penerimaan gagal diperbarui.');
        }
    }

    // ------------------------------------------------------------
    // Konfirmasi (Pending -> Confirmed, stok bertambah lewat Trigger)
    // ------------------------------------------------------------

    public function konfirmasi(int $idpenerimaan): void
    {
        $this->pastikanRole(['Administrator', 'Staf Gudang']);

        $header = $this->ambilHeader($idpenerimaan);
        $this->pastikanPending($header);

        $idpengadaan = (int) $header->pengadaan_id;
        $this->pastikanPengadaanAktif($idpengadaan);

        $detail = $this->petaDetail($idpenerimaan);

        if (count($detail) === 0) {
            throw new GagalSimpan('Penerimaan tanpa barang tidak bisa dikonfirmasi.');
        }

        // Cek ulang sisa: penerimaan Pending lain mungkin sudah dikonfirmasi lebih dulu.
        $sisa = $this->petaSisa($idpengadaan);

        foreach ($detail as $idbarang => $d) {
            if (!isset($sisa[$idbarang])) {
                throw new GagalSimpan(
                    "Barang {$d->nama_barang} sudah tidak ada di pengadaan. Koreksi penerimaan dulu."
                );
            }

            if ((int) $d->kuantitas_diterima > (int) $sisa[$idbarang]->kuantitas_tersisa) {
                throw new GagalSimpan(
                    "Jumlah {$d->nama_barang} melebihi sisa pengadaan ({$sisa[$idbarang]->kuantitas_tersisa}). Koreksi penerimaan dulu."
                );
            }
        }

        // Transaksi dikelola di dalam stored procedure.
        try {
            DB::statement('CALL sp_konfirmasi_penerimaan(?)', [$idpenerimaan]);
        } catch (Throwable $e) {
            report($e);

            throw new GagalSimpan('Penerimaan gagal dikonfirmasi. Tidak ada perubahan stok.');
        }
    }

    // ------------------------------------------------------------
    // Hapus (soft delete, hanya Pending)
    // ------------------------------------------------------------

    public function hapus(int $idpenerimaan): void
    {
        $this->pastikanRole(['Administrator', 'Staf Gudang']);

        $header = $this->ambilHeader($idpenerimaan);
        $this->pastikanPending($header);

        DB::statement('CALL sp_hapus_penerimaan(?)', [$idpenerimaan]);
    }
}
