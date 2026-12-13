<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class DashboardService extends Service
{
    // Mengambil nilai dari kolom VIEW.
    // Baris kosong menghasilkan 0, kolom tidak ditemukan menghasilkan null.
    private function ambil(?object $baris, array $kandidat): ?int
    {
        if ($baris === null) {
            return 0;
        }

        foreach ($kandidat as $k) {
            if (property_exists($baris, $k)) {
                return (int) round((float) $baris->$k);
            }
        }

        return null;
    }

    private function kartu(
        string $label,
        string $ikon,
        ?int $nilai,
        string $route,
        array $param = [],
        bool $rupiah = false
    ): array {
        return compact('label', 'ikon', 'nilai', 'route', 'param', 'rupiah');
    }

    private function barisPertama(string $sql, array $bind = []): ?object
    {
        $hasil = DB::select($sql, $bind);

        return $hasil[0] ?? null;
    }

    private function admin(): array
    {
        $b = $this->barisPertama('SELECT * FROM v_dashboard_admin');

        return [
            $this->kartu(
                'Barang Aktif',
                'tags',
                $this->ambil($b, ['jumlah_barang_aktif']),
                'admin.barang.index'
            ),

            $this->kartu(
                'Vendor Aktif',
                'shop',
                $this->ambil($b, ['jumlah_vendor_aktif']),
                'admin.vendor.index'
            ),

            $this->kartu(
                'User',
                'person-gear',
                $this->ambil($b, ['jumlah_seluruh_pengguna']),
                'admin.user.index'
            ),

            $this->kartu(
                'Pengadaan Berjalan',
                'cart-plus',
                $this->ambil($b, ['jumlah_pengadaan_berjalan']),
                'pengadaan.index'
            ),

            $this->kartu(
                'Penjualan Hari Ini',
                'receipt',
                $this->ambil($b, ['transaksi_hari_ini']),
                'penjualan.index'
            ),

            $this->kartu(
                'Omzet Hari Ini',
                'cash-coin',
                $this->ambil($b, ['omzet_hari_ini']),
                'penjualan.index',
                [],
                true
            ),

            $this->kartu(
                'Omzet Bulan Ini',
                'graph-up-arrow',
                $this->ambil($b, ['omzet_bulan_ini']),
                'penjualan.index',
                [],
                true
            ),

            $this->kartu(
                'Retur Proses',
                'arrow-return-left',
                $this->ambil($b, ['jumlah_retur_proses']),
                'retur.index',
                ['status' => 'P']
            ),

            $this->kartu(
                'Barang Stok Kosong',
                'box-seam',
                $this->ambil($b, ['jumlah_barang_stok_kosong']),
                'stok.index',
                ['kategori' => 'Habis']
            ),
        ];
    }

    private function kasir(): array
    {
        $b = $this->barisPertama(
            'SELECT * FROM v_dashboard_kasir WHERE user_id = ?',
            [(int) session('iduser')]
        );

        return [
            $this->kartu(
                'Transaksi Hari Ini',
                'receipt',
                $this->ambil($b, ['jumlah_transaksi_hari_ini']),
                'penjualan.index'
            ),

            $this->kartu(
                'Omzet Hari Ini',
                'cash-coin',
                $this->ambil($b, ['omzet_kasir_hari_ini']),
                'penjualan.index',
                [],
                true
            ),

            $this->kartu(
                'Barang Siap Jual',
                'bag-check',
                $this->ambil($b, ['jumlah_barang_siap_jual']),
                'penjualan.create'
            ),
        ];
    }

    private function gudang(): array
    {
        $b = $this->barisPertama('SELECT * FROM v_dashboard_gudang');

        return [
            $this->kartu(
                'Pengadaan Menunggu Penerimaan',
                'cart-plus',
                $this->ambil($b, ['jumlah_pengadaan_menunggu']),
                'pengadaan.index'
            ),

            $this->kartu(
                'Penerimaan Hari Ini',
                'box-arrow-in-down',
                $this->ambil($b, ['jumlah_penerimaan_hari_ini']),
                'penerimaan.index'
            ),

            $this->kartu(
                'Retur Proses',
                'arrow-return-left',
                $this->ambil($b, ['jumlah_retur_dalam_proses']),
                'retur.index',
                ['status' => 'P']
            ),

            $this->kartu(
                'Barang Stok Kosong',
                'box-seam',
                $this->ambil($b, ['jumlah_barang_stok_kosong']),
                'stok.index',
                ['kategori' => 'Habis']
            ),
        ];
    }

    // Tiap role hanya mendapat dashboard miliknya, dicek dari session.
    public function untukRole(): array
    {
        return match (session('nama_role')) {
            'Administrator' => [
                'judul' => 'Dashboard Administrator',
                'kartu' => $this->admin()
            ],

            'Kasir' => [
                'judul' => 'Dashboard Kasir',
                'kartu' => $this->kasir()
            ],

            'Staf Gudang' => [
                'judul' => 'Dashboard Staf Gudang',
                'kartu' => $this->gudang()
            ],

            default => abort(403),
        };
    }
}
