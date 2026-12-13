<?php

namespace App\Services;

use App\Exceptions\GagalSimpan;
use Illuminate\Support\Facades\DB;
use Throwable;

class PenjualanService extends Service
{
    private const MAX_INT = 2147483647;

    private function pastikanRole(array $role): void
    {
        if (!in_array(session('nama_role'), $role, true)) {
            abort(403);
        }
    }

    // $status: '' (semua), 'P' (Pending), 'C' (Selesai). $cari: no. penjualan atau nama kasir.
    public function daftar(int $halaman, string $status = '', string $cari = '')
    {
        $this->pastikanRole(['Administrator', 'Kasir']);

        $where = [];
        $param = [];

        if ($status !== '') {
            $where[] = 'status_transaksi = ?';
            $param[] = $status;
        }

        $cari = ltrim($cari, '#');

        if ($cari !== '') {
            $where[] = '(penjualan_id LIKE ? OR nama_kasir LIKE ?)';
            $param[] = "%{$cari}%";
            $param[] = "%{$cari}%";
        }

        $sql = 'SELECT * FROM v_data_penjualan'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY penjualan_id DESC';

        return $this->paginasi(DB::select($sql, $param), $halaman);
    }

    // Barang yang boleh dijual: aktif, stok > 0, harga > 0.
    public function barangTersedia(): array
    {
        $this->pastikanRole(['Administrator', 'Kasir']);

        return DB::select(
            'SELECT * FROM v_stok_barang
             WHERE status_data = ? AND jumlah_stok > ? AND harga_barang > ?
             ORDER BY nama_barang',
            [1, 0, 0]
        );
    }

    // ------------------------------------------------------------
    // Helper
    // ------------------------------------------------------------

    private function ambilHeader(int $idpenjualan): object
    {
        $header = DB::select(
            'SELECT * FROM v_data_penjualan WHERE penjualan_id = ?',
            [$idpenjualan]
        );

        if (count($header) === 0) {
            abort(404);
        }

        return $header[0];
    }

    private function pastikanPending(object $header): void
    {
        if ($header->status_transaksi !== 'P') {
            throw new GagalSimpan(
                'Penjualan yang sudah dikonfirmasi tidak bisa diubah atau dihapus.'
            );
        }
    }

    private function ambilDetail(int $idpenjualan): array
    {
        return DB::select(
            'SELECT * FROM v_detail_penjualan
             WHERE penjualan_id = ?
             ORDER BY detail_penjualan_id',
            [$idpenjualan]
        );
    }

    // Peta barang_id => baris v_detail_penjualan.
    private function petaDetail(int $idpenjualan): array
    {
        $peta = [];

        foreach ($this->ambilDetail($idpenjualan) as $d) {
            $peta[(int) $d->barang_id] = $d;
        }

        return $peta;
    }

    // ------------------------------------------------------------
    // Ringkasan (validasi + hitung total, belum menulis ke database)
    // ------------------------------------------------------------

    // $rows = [['idbarang' => x, 'jumlah' => y], ...]
    public function ringkasan(array $rows): array
    {
        $this->pastikanRole(['Administrator', 'Kasir']);

        $margin = DB::select(
            'SELECT * FROM v_data_margin WHERE status_data = ?',
            [1]
        );

        if (count($margin) === 0) {
            throw new GagalSimpan('Belum ada margin aktif. Hubungi administrator.');
        }

        $items = [];

        foreach ($rows as $r) {
            $idbarang = (int) $r['idbarang'];
            $jumlah   = (int) $r['jumlah'];

            if (isset($items[$idbarang])) {
                throw new GagalSimpan('Barang yang sama tidak boleh dipilih dua kali.');
            }

            $b = DB::select(
                'SELECT * FROM v_stok_barang WHERE barang_id = ?',
                [$idbarang]
            );

            if (count($b) === 0) {
                throw new GagalSimpan("Barang #{$idbarang} tidak ditemukan.");
            }

            $b = $b[0];

            if ((int) $b->status_data !== 1) {
                throw new GagalSimpan("Barang {$b->nama_barang} nonaktif dan tidak bisa dijual.");
            }

            if ((int) $b->harga_barang <= 0) {
                throw new GagalSimpan("Barang {$b->nama_barang} belum punya harga jual.");
            }

            if ((int) $b->jumlah_stok <= 0) {
                throw new GagalSimpan("Stok {$b->nama_barang} habis.");
            }

            if ($jumlah > (int) $b->jumlah_stok) {
                throw new GagalSimpan("Jumlah {$b->nama_barang} melebihi stok (tersedia {$b->jumlah_stok}).");
            }

            $items[$idbarang] = [
                'idbarang'    => $idbarang,
                'nama_barang' => $b->nama_barang,
                'nama_satuan' => $b->nama_unit,
                'harga'       => (int) $b->harga_barang,
                'jumlah'      => $jumlah,
                'subtotal'    => (int) $b->harga_barang * $jumlah,
            ];
        }

        if (count($items) === 0) {
            throw new GagalSimpan('Pilih minimal satu barang.');
        }

        ksort($items); // Urut idbarang, hindari deadlock.

        $subtotal = array_sum(array_column($items, 'subtotal'));
        $ppn      = (int) round($subtotal * 11 / 100);
        $total    = $subtotal + $ppn;

        if ($total > self::MAX_INT) {
            throw new GagalSimpan('Total transaksi melebihi batas yang diizinkan.');
        }

        return [
            'items'    => $items,
            'subtotal' => $subtotal,
            'ppn'      => $ppn,
            'total'    => $total,
        ];
    }

    // ------------------------------------------------------------
    // Buat penjualan baru (status Pending, stok belum berubah)
    // ------------------------------------------------------------

    // Transaksi dikelola di dalam stored procedure.
    public function simpan(array $rows): int
    {
        $this->pastikanRole(['Administrator', 'Kasir']);

        $hitung = $this->ringkasan($rows); // Validasi ulang di server.
        $iduser = (int) session('iduser');

        try {
            $hasil       = DB::select('CALL sp_simpan_penjualan(?)', [$iduser]);
            $idpenjualan = (int) $hasil[0]->idpenjualan;

            // $hitung['items'] sudah urut idbarang.
            foreach ($hitung['items'] as $idbarang => $i) {
                DB::statement(
                    'CALL sp_simpan_detail_penjualan(?, ?, ?)',
                    [$idpenjualan, $idbarang, $i['jumlah']]
                );
            }
        } catch (Throwable $e) {
            report($e);

            throw new GagalSimpan('Penjualan gagal disimpan.');
        }

        return $idpenjualan;
    }

    // ------------------------------------------------------------
    // Detail
    // ------------------------------------------------------------

    public function detail(int $idpenjualan): array
    {
        $this->pastikanRole(['Administrator', 'Kasir']);

        return [
            'header' => $this->ambilHeader($idpenjualan),
            'detail' => $this->ambilDetail($idpenjualan),
        ];
    }

    // ------------------------------------------------------------
    // Edit (hanya Pending)
    // ------------------------------------------------------------

    public function dataEdit(int $idpenjualan): array
    {
        $this->pastikanRole(['Administrator', 'Kasir']);

        $header = $this->ambilHeader($idpenjualan);
        $this->pastikanPending($header);

        $detail = $this->ambilDetail($idpenjualan);

        // Daftar barang: yang tersedia + barang yang sudah ada di penjualan ini.
        $barang = [];

        foreach ($this->barangTersedia() as $b) {
            $barang[(int) $b->barang_id] = $b;
        }

        foreach ($detail as $d) {
            $id = (int) $d->barang_id;

            if (!isset($barang[$id])) {
                $s = DB::select(
                    'SELECT * FROM v_stok_barang WHERE barang_id = ?',
                    [$id]
                );

                if (count($s) > 0) {
                    $barang[$id] = $s[0];
                }
            }
        }

        $awal = [];

        foreach ($detail as $d) {
            $awal[] = [
                'idbarang' => (int) $d->barang_id,
                'jumlah'   => (int) $d->kuantitas_jual,
            ];
        }

        return [
            'header' => $header,
            'barang' => array_values($barang),
            'awal'   => $awal,
        ];
    }

    // $rows = keranjang baru. Dibandingkan dengan detail lama.
    public function perbarui(int $idpenjualan, array $rows): void
    {
        $this->pastikanRole(['Administrator', 'Kasir']);

        $header = $this->ambilHeader($idpenjualan);
        $this->pastikanPending($header);

        $hitung = $this->ringkasan($rows);
        $ada    = $this->petaDetail($idpenjualan);

        // Susun rencana dulu; belum ada yang ditulis ke database.
        $rencana = [];

        foreach ($hitung['items'] as $idbarang => $i) { // urut idbarang
            if (isset($ada[$idbarang])) {
                $d = $ada[$idbarang];

                if (
                    (int) $d->kuantitas_jual !== $i['jumlah']
                    || (int) $d->harga_per_unit !== $i['harga']
                ) {
                    $rencana[] = [
                        'aksi'   => 'koreksi',
                        'detail' => (int) $d->detail_penjualan_id,
                        'jumlah' => $i['jumlah'],
                    ];
                }
            } else {
                $rencana[] = [
                    'aksi'   => 'tambah',
                    'barang' => $idbarang,
                    'jumlah' => $i['jumlah'],
                ];
            }
        }

        foreach ($ada as $idbarang => $d) {
            if (!isset($hitung['items'][$idbarang])) {
                $rencana[] = [
                    'aksi'   => 'hapus',
                    'detail' => (int) $d->detail_penjualan_id,
                ];
            }
        }

        if (count($rencana) === 0) {
            return; // tidak ada perubahan
        }

        // Transaksi dikelola di dalam stored procedure.
        try {
            foreach ($rencana as $r) {
                if ($r['aksi'] === 'koreksi') {
                    DB::statement(
                        'CALL sp_koreksi_detail_penjualan(?, ?)',
                        [$r['detail'], $r['jumlah']]
                    );
                } elseif ($r['aksi'] === 'tambah') {
                    DB::statement(
                        'CALL sp_simpan_detail_penjualan(?, ?, ?)',
                        [$idpenjualan, $r['barang'], $r['jumlah']]
                    );
                } else {
                    DB::statement(
                        'CALL sp_hapus_detail_penjualan(?)',
                        [$r['detail']]
                    );
                }
            }
        } catch (Throwable $e) {
            report($e);

            throw new GagalSimpan('Penjualan gagal diperbarui.');
        }
    }

    // ------------------------------------------------------------
    // Konfirmasi (Pending -> Confirmed, stok berkurang lewat Trigger)
    // ------------------------------------------------------------

    public function konfirmasi(int $idpenjualan): void
    {
        $this->pastikanRole(['Administrator', 'Kasir']);

        $header = $this->ambilHeader($idpenjualan);
        $this->pastikanPending($header);

        $detail = $this->ambilDetail($idpenjualan);

        if (count($detail) === 0) {
            throw new GagalSimpan('Penjualan tanpa barang tidak bisa dikonfirmasi.');
        }

        // Cek awal supaya pesan error ramah.
        foreach ($detail as $d) {
            $s = DB::select(
                'SELECT * FROM v_stok_barang WHERE barang_id = ?',
                [$d->barang_id]
            );

            if (count($s) === 0) {
                throw new GagalSimpan("Barang {$d->nama_barang} tidak ditemukan.");
            }

            if ((int) $s[0]->status_data !== 1) {
                throw new GagalSimpan("Barang {$d->nama_barang} nonaktif dan tidak bisa dijual.");
            }

            if ((int) $d->kuantitas_jual > (int) $s[0]->jumlah_stok) {
                throw new GagalSimpan(
                    "Stok {$d->nama_barang} tidak cukup (tersedia {$s[0]->jumlah_stok}). Koreksi penjualan dulu."
                );
            }
        }

        // Transaksi dan pengecekan stok saat konfirmasi dikelola di stored procedure / trigger.
        try {
            DB::statement('CALL sp_konfirmasi_penjualan(?)', [$idpenjualan]);
        } catch (Throwable $e) {
            report($e);

            throw new GagalSimpan('Penjualan gagal dikonfirmasi. Tidak ada perubahan stok.');
        }

        // Pastikan status benar-benar berubah.
        if ($this->ambilHeader($idpenjualan)->status_transaksi !== 'C') {
            throw new GagalSimpan('Penjualan gagal dikonfirmasi.');
        }
    }

    // ------------------------------------------------------------
    // Hapus (soft delete, hanya Pending)
    // ------------------------------------------------------------

    public function hapus(int $idpenjualan): void
    {
        $this->pastikanRole(['Administrator', 'Kasir']);

        $header = $this->ambilHeader($idpenjualan);
        $this->pastikanPending($header);

        DB::statement('CALL sp_hapus_penjualan(?)', [$idpenjualan]);
    }
}
