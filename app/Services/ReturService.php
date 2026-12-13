<?php

namespace App\Services;

use App\Exceptions\GagalSimpan;
use Illuminate\Support\Facades\DB;
use Throwable;

class ReturService extends Service
{
    private function pastikanRole(array $role): void
    {
        if (!in_array(session('nama_role'), $role, true)) {
            abort(403);
        }
    }

    public function daftar(int $halaman, ?string $status = null)
    {
        $this->pastikanRole(['Administrator', 'Staf Gudang']);

        if (in_array($status, ['P', 'S'], true)) {
            $baris = DB::select(
                'SELECT * FROM v_data_retur WHERE status_transaksi = ? ORDER BY retur_id DESC',
                [$status]
            );
        } else {
            $baris = DB::select(
                'SELECT * FROM v_data_retur ORDER BY retur_id DESC'
            );
        }

        return $this->paginasi($baris, $halaman);
    }

    // Penerimaan yang bisa dipilih untuk retur: hanya yang sudah Confirmed.
    // Penerimaan Pending belum menambah stok, jadi tidak boleh diretur.
    public function penerimaanTersedia(): array
    {
        $this->pastikanRole(['Administrator', 'Staf Gudang']);

        return DB::select(
            'SELECT * FROM v_data_penerimaan
             WHERE kode_konfirmasi = ?
             ORDER BY penerimaan_id DESC',
            ['C']
        );
    }

    // Barang penerimaan + stok saat ini.
    // Barang nonaktif tetap tampil (boleh diretur jika ada stok).
    // Penerimaan yang belum Confirmed menghasilkan daftar kosong.
    public function opsiBarang(int $idpenerimaan): array
    {
        $this->pastikanRole(['Administrator', 'Staf Gudang']);

        $header = DB::select(
            'SELECT * FROM v_data_penerimaan WHERE penerimaan_id = ?',
            [$idpenerimaan]
        );

        if (count($header) === 0 || $header[0]->kode_konfirmasi !== 'C') {
            return [];
        }

        $detail = DB::select(
            'SELECT * FROM v_detail_penerimaan WHERE penerimaan_id = ? ORDER BY detail_penerimaan_id',
            [$idpenerimaan]
        );

        foreach ($detail as $d) {
            $s = DB::select(
                'SELECT * FROM v_stok_barang WHERE barang_id = ?',
                [$d->barang_id]
            );

            $d->stok = (int) ($s[0]->jumlah_stok ?? 0);
        }

        return $detail;
    }

    // Validasi aturan bisnis.
    // Mengembalikan ['detail' => string p_detail, 'barang' => [idbarang, ...]].
    private function susunDetail(int $idpenerimaan, array $input): array
    {
        $penerimaan = DB::select(
            'SELECT * FROM v_data_penerimaan WHERE penerimaan_id = ?',
            [$idpenerimaan]
        );

        if (count($penerimaan) === 0) {
            throw new GagalSimpan('Penerimaan tidak ditemukan.');
        }

        if ($penerimaan[0]->kode_konfirmasi !== 'C') {
            throw new GagalSimpan('Retur hanya bisa dibuat dari penerimaan yang sudah dikonfirmasi.');
        }

        $opsi = [];

        foreach ($this->opsiBarang($idpenerimaan) as $o) {
            $opsi[(int) $o->detail_penerimaan_id] = $o;
        }

        $baris = [];

        foreach ($input as $iddetail => $isi) {
            $iddetail = (int) $iddetail;
            $jumlah   = (int) ($isi['jumlah'] ?? 0);
            $alasan   = trim((string) ($isi['alasan'] ?? ''));

            if ($jumlah <= 0) {
                continue;
            }

            if (!isset($opsi[$iddetail])) {
                throw new GagalSimpan("Detail penerimaan #{$iddetail} tidak ada di penerimaan ini.");
            }

            $o = $opsi[$iddetail];

            if ($alasan === '') {
                throw new GagalSimpan("Alasan retur {$o->nama_barang} wajib diisi.");
            }

            if (mb_strlen($alasan) > 200) {
                throw new GagalSimpan("Alasan retur {$o->nama_barang} maksimal 200 karakter.");
            }

            if (strpbrk($alasan, '|;') !== false) {
                throw new GagalSimpan("Alasan retur {$o->nama_barang} tidak boleh mengandung karakter | atau ;.");
            }

            if ($jumlah > (int) $o->kuantitas_bisa_diretur) {
                throw new GagalSimpan("Jumlah retur {$o->nama_barang} melebihi sisa yang bisa diretur ({$o->kuantitas_bisa_diretur}).");
            }

            if ($jumlah > (int) $o->stok) {
                throw new GagalSimpan("Jumlah retur {$o->nama_barang} melebihi stok ({$o->stok}).");
            }

            $baris[] = [
                'barang' => (int) $o->barang_id,
                'detail' => $iddetail,
                'teks'   => $iddetail . ';' . $jumlah . ';' . $alasan,
            ];
        }

        if (count($baris) === 0) {
            throw new GagalSimpan('Isi jumlah retur minimal satu barang lebih dari 0.');
        }

        // Urut idbarang (lalu detail) supaya urutan kunci barang selalu sama.
        usort($baris, fn ($a, $b) => [$a['barang'], $a['detail']] <=> [$b['barang'], $b['detail']]);

        return [
            'detail' => implode('|', array_column($baris, 'teks')),
            'barang' => array_values(array_unique(array_column($baris, 'barang'))),
        ];
    }

    // Simpan retur (header + semua detail) lewat satu SP. Mengembalikan id retur.
    // Transaksi dan pengecekan stok dikelola di dalam stored procedure / trigger.
    public function simpan(int $idpenerimaan, array $input): int
    {
        $this->pastikanRole(['Administrator', 'Staf Gudang']);

        // Semua validasi sebelum ada yang ditulis.
        $susun  = $this->susunDetail($idpenerimaan, $input);
        $iduser = (int) session('iduser');

        try {
            $hasil = DB::select(
                'CALL sp_simpan_retur(?, ?, ?)',
                [$idpenerimaan, $iduser, $susun['detail']]
            );
        } catch (Throwable $e) {
            report($e);

            throw new GagalSimpan('Retur gagal disimpan. Tidak ada data yang tersimpan.');
        }

        return (int) $hasil[0]->idretur;
    }

    public function selesaikan(int $idretur): void
    {
        $this->pastikanRole(['Administrator', 'Staf Gudang']);

        $retur = DB::select(
            'SELECT * FROM v_data_retur WHERE retur_id = ?',
            [$idretur]
        );

        if (count($retur) === 0) {
            abort(404);
        }

        if ($retur[0]->status_transaksi !== 'P') {
            throw new GagalSimpan('Hanya retur berstatus Belum Selesai yang bisa diselesaikan.');
        }

        try {
            DB::statement('CALL sp_selesaikan_retur(?)', [$idretur]);
        } catch (Throwable $e) {
            report($e);
            throw new GagalSimpan('Retur gagal diselesaikan karena terjadi error.');
        }
    }

    public function detail(int $idretur): array
    {
        $this->pastikanRole(['Administrator', 'Staf Gudang']);

        $header = DB::select(
            'SELECT * FROM v_data_retur WHERE retur_id = ?',
            [$idretur]
        );

        if (count($header) === 0) {
            abort(404);
        }

        $detail = DB::select(
            'SELECT * FROM v_detail_retur WHERE retur_id = ? ORDER BY detail_retur_id',
            [$idretur]
        );

        return [
            'header' => $header[0],
            'detail' => $detail
        ];
    }
}
