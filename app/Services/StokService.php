<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class StokService extends Service
{
    private const JENIS = [
        'S' => 'Skincare',
        'M' => 'Make-up',
        'B' => 'Body Care',
        'H' => 'Hair Care',
    ];

    private function pastikanRole(): void
    {
        if (!in_array(session('nama_role'), ['Administrator', 'Kasir', 'Staf Gudang'], true)) {
            abort(403);
        }
    }

    public static function labelJenis(?string $jenis): string
    {
        return self::JENIS[$jenis] ?? (string) $jenis;
    }

    // Samakan nama kolom dan hitung kategori stok di PHP.
    private function normalisasi(object $r): object
    {
        $stok = (int) ($r->jumlah_stok ?? 0);

        if ($stok <= 0) {
            $kategori = 'Habis';
        } elseif ($stok <= 5) {
            $kategori = 'Menipis';
        } else {
            $kategori = 'Aman';
        }

        return (object) [
            'idbarang' => (int) $r->barang_id,
            'nama'     => (string) ($r->nama_barang ?? ''),
            'jenis'    => (string) ($r->kode_jenis ?? ''),
            'satuan'   => (string) ($r->nama_unit ?? ''),
            'harga'    => (int) ($r->harga_barang ?? 0),
            'stok'     => $stok,
            'aktif'    => (int) ($r->status_data ?? 1) === 1,
            'kategori' => $kategori,
        ];
    }

    private function semuaBarang(): array
    {
        $baris = DB::select(
            'SELECT * FROM v_stok_barang ORDER BY barang_id'
        );

        return array_map(fn ($r) => $this->normalisasi($r), $baris);
    }

    // Barang untuk dropdown kartu stok (nonaktif tetap ada).
    public function opsiBarang(): array
    {
        $this->pastikanRole();

        $daftar = $this->semuaBarang();

        usort($daftar, fn ($a, $b) => strcasecmp($a->nama, $b->nama));

        return $daftar;
    }

    public function daftar(int $halaman, array $f)
    {
        $this->pastikanRole();

        $hasil = array_filter($this->semuaBarang(), function ($b) use ($f) {
            if ($f['kategori'] !== null && $b->kategori !== $f['kategori']) {
                return false;
            }

            if ($f['jenis'] !== null) {
                $cocok = $b->jenis === $f['jenis']
                    || strcasecmp($b->jenis, self::JENIS[$f['jenis']]) === 0;

                if (!$cocok) {
                    return false;
                }
            }

            if ($f['cari'] !== '' && mb_stripos($b->nama, $f['cari']) === false) {
                return false;
            }

            return true;
        });

        $hasil = array_values($hasil);

        usort($hasil, fn ($a, $b) => strcasecmp($a->nama, $b->nama));

        return $this->paginasi($hasil, $halaman);
    }

    // Kartu stok satu barang. Filter tanggal di SQL dengan binding.
    public function kartu(int $idbarang, ?string $dari, ?string $sampai): array
    {
        $this->pastikanRole();

        $s = DB::select(
            'SELECT * FROM v_stok_barang WHERE barang_id = ?',
            [$idbarang]
        );

        if (count($s) === 0) {
            abort(404);
        }

        $sql = 'SELECT * FROM v_kartu_stok WHERE barang_id = ?';
        $bind = [$idbarang];

        if ($dari !== null) {
            $sql .= ' AND waktu_pencatatan >= ?';
            $bind[] = $dari . ' 00:00:00';
        }

        if ($sampai !== null) {
            $sql .= ' AND waktu_pencatatan < DATE_ADD(?, INTERVAL 1 DAY)';
            $bind[] = $sampai;
        }

        $sql .= ' ORDER BY waktu_pencatatan ASC, kartu_stok_id ASC';

        $baris = DB::select($sql, $bind);

        return [
            'barang'     => $this->normalisasi($s[0]),
            'baris'      => $baris,
            'saldoAkhir' => count($baris) > 0 ? (int) end($baris)->saldo_stok : null,
        ];
    }
}
