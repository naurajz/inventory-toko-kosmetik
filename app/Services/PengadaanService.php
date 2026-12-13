<?php

namespace App\Services;

use App\Exceptions\GagalSimpan;
use Illuminate\Support\Facades\DB;
use Throwable;

class PengadaanService extends Service
{
    public const STATUS = ['P' => 'Proses', 'S' => 'Sebagian', 'F' => 'Selesai', 'B' => 'Batal'];

    private const MAKS_INT   = 2147483647;
    private const PPN_PERSEN = 11;

    // ---------------------------------------------------------------- daftar & detail

    public function daftar(string $status, int $halaman): array
    {
        $this->pastikanPeran();

        $boleh = array_merge(array_keys(self::STATUS), ['BS']);
        if (! in_array($status, $boleh, true)) {
            $status = '';
        }

        $baris = DB::select(
            'SELECT * FROM v_data_pengadaan ORDER BY pengadaan_id DESC'
        );

        if ($status === 'BS') {
            $baris = array_values(
                array_filter(
                    $baris,
                    fn ($p) => in_array($p->status_transaksi, ['P', 'S'], true)
                )
            );
        } elseif ($status !== '') {
            $baris = array_values(
                array_filter($baris, fn ($p) => $p->status_transaksi === $status)
            );
        }

        $paginator = $this->paginasi($baris, $halaman);

        if ($status !== '') {
            $paginator->appends(['status' => $status]);
        }

        return [
            'data'    => $paginator,
            'status'  => $status,
            'vendor'  => $this->petaVendor(),
            'pembuat' => $this->petaUser(),
        ];
    }

    public function detail(int $id): array
    {
        $this->pastikanPeran();

        $p      = $this->ambilPengadaan($id);
        $milik  = $this->milikBerhak($p);
        $alasan = $milik
            ? $this->alasanTolak($p)
            : 'Hanya pembuat pengadaan atau Administrator yang dapat mengubahnya.';

        return [
            'p'       => $p,
            'detail'  => $this->detailBaris($id),
            'vendor'  => $this->petaVendor()[(int) $p->pemasok_id] ?? '-',
            'pembuat' => $this->petaUser()[(int) $p->petugas_id] ?? '-',
            'barang'  => $this->petaBarang(),
            'boleh'   => $milik && $alasan === null,
            'alasan'  => $alasan,
        ];
    }

    // ---------------------------------------------------------------- data untuk form

    public function opsiBuat(): array
    {
        $this->pastikanPeran();

        return [
            'vendor' => $this->opsiVendor(null),
            'barang' => $this->opsiBarang([]),
        ];
    }

    public function dataKoreksi(int $id): array
    {
        $this->pastikanPeran();

        $p     = $this->pastikanBolehUbah($id, 'dikoreksi');
        $baris = [];

        foreach ($this->detailBaris($id) as $d) {
            $baris[] = [
                'idbarang'     => (int) $d->barang_id,
                'jumlah'       => (int) $d->kuantitas_pesan,
                'harga_satuan' => (int) $d->harga_per_unit,
            ];
        }

        return [
            'item'      => $p,
            'barisAwal' => $baris,
            'vendor'    => $this->opsiVendor((int) $p->pemasok_id),
            'barang'    => $this->opsiBarang(array_column($baris, 'idbarang')),
        ];
    }

    // ---------------------------------------------------------------- buat

    // Header + semua detail. Transaksi dikelola di dalam stored procedure.
    public function simpan(array $data): array
    {
        $this->pastikanPeran();

        $idvendor = (int) $data['idvendor'];
        $items    = $this->rapikan($data['items']);
        [$sub, $ppn, $total] = $this->hitung($items);

        $this->pastikanVendorAktif($idvendor);
        $this->pastikanBarangAktif(array_column($items, 'idbarang'));

        $iduser = (int) session('iduser');

        $id = $this->tulis(function () use ($iduser, $idvendor, $items) {
            $baris = DB::select('CALL sp_simpan_pengadaan(?, ?)', [$iduser, $idvendor]);
            $id    = (int) array_values((array) $baris[0])[0];

            foreach ($items as $it) {
                DB::statement(
                    'CALL sp_simpan_detail_pengadaan(?, ?, ?, ?)',
                    [$id, $it['idbarang'], $it['jumlah'], $it['harga_satuan']]
                );
            }

            return $id;
        });

        return [
            'id'    => $id,
            'cocok' => $this->totalCocok($id, $sub, $ppn, $total)
        ];
    }

    // ---------------------------------------------------------------- koreksi

    public function koreksi(int $id, array $data): array
    {
        $this->pastikanPeran();

        $p        = $this->pastikanBolehUbah($id, 'dikoreksi');
        $idvendor = (int) $data['idvendor'];
        $items    = $this->rapikan($data['items']);
        [$sub, $ppn, $total] = $this->hitung($items);

        // Data lama (dari VIEW) dan data baru (dari form), dipetakan per barang.
        $lama = [];
        foreach ($this->detailBaris($id) as $d) {
            $lama[(int) $d->barang_id] = [
                'jumlah'       => (int) $d->kuantitas_pesan,
                'harga_satuan' => (int) $d->harga_per_unit
            ];
        }

        $baru = [];
        foreach ($items as $it) {
            $baru[$it['idbarang']] = [
                'jumlah'       => $it['jumlah'],
                'harga_satuan' => $it['harga_satuan']
            ];
        }

        $vendorBerubah = ($idvendor !== (int) $p->pemasok_id);

        $ubah = [];   // Barang baru atau jumlah/harga berubah.
        foreach ($baru as $idb => $b) {
            if (! isset($lama[$idb])
                || $lama[$idb]['jumlah'] !== $b['jumlah']
                || $lama[$idb]['harga_satuan'] !== $b['harga_satuan']) {
                $ubah[$idb] = $b;
            }
        }

        $hapus = array_keys(array_diff_key($lama, $baru));   // Barang yang dihilangkan.

        if (! $vendorBerubah && ! $ubah && ! $hapus) {
            return ['berubah' => false, 'cocok' => true];
        }

        if ($vendorBerubah) {
            $this->pastikanVendorAktif($idvendor);
        }

        if ($ubah) {
            $this->pastikanBarangAktif(array_keys($ubah));
        }

        // Transaksi dikelola di dalam stored procedure.
        $this->tulis(function () use ($id, $idvendor, $vendorBerubah, $ubah, $hapus) {
            if ($vendorBerubah) {
                DB::statement('CALL sp_koreksi_pengadaan(?, ?)', [$id, $idvendor]);
            }

            foreach ($ubah as $idb => $b) {
                DB::statement(
                    'CALL sp_koreksi_detail_pengadaan(?, ?, ?, ?)',
                    [$id, $idb, $b['jumlah'], $b['harga_satuan']]
                );
            }

            // Hapus dikerjakan terakhir, jadi detail tidak pernah kosong di tengah proses.
            foreach ($hapus as $idb) {
                DB::statement('CALL sp_hapus_detail_pengadaan(?, ?)', [$id, $idb]);
            }
        });

        return [
            'berubah' => true,
            'cocok'   => $this->totalCocok($id, $sub, $ppn, $total)
        ];
    }

    // ---------------------------------------------------------------- batal

    // Satu UPDATE saja (sp_batalkan_pengadaan), jadi tidak perlu transaksi.
    public function batal(int $id): void
    {
        $this->pastikanPeran();
        $this->pastikanBolehUbah($id, 'dibatalkan');

        try {
            DB::statement('CALL sp_batalkan_pengadaan(?)', [$id]);
        } catch (Throwable $e) {
            report($e);

            throw new GagalSimpan('Pengadaan gagal dibatalkan. Silakan coba lagi.');
        }
    }

    // ---------------------------------------------------------------- aturan & pemeriksaan

    private function pastikanPeran(): void
    {
        if (! in_array(session('nama_role'), ['Administrator', 'Staf Gudang'], true)) {
            abort(403, 'Anda tidak berhak mengakses halaman ini.');
        }
    }

    private function milikBerhak(object $p): bool
    {
        return session('nama_role') === 'Administrator'
            || (int) $p->petugas_id === (int) session('iduser');
    }

    // null = boleh diubah; selain itu berisi alasan penolakan.
    private function alasanTolak(object $p): ?string
    {
        if ($p->status_transaksi === 'B') {
            return 'Pengadaan sudah dibatalkan.';
        }

        if ((int) ($p->memiliki_penerimaan ?? 0) !== 0) {
            return 'Pengadaan ini sudah memiliki penerimaan.';
        }

        if ($p->status_transaksi !== 'P') {
            return 'Hanya pengadaan berstatus Proses yang dapat diubah.';
        }

        return null;
    }

    private function pastikanBolehUbah(int $id, string $aksi): object
    {
        $p = $this->ambilPengadaan($id);

        if (! $this->milikBerhak($p)) {
            abort(403, 'Anda hanya dapat mengubah pengadaan milik sendiri.');
        }

        $alasan = $this->alasanTolak($p);

        if ($alasan !== null) {
            throw new GagalSimpan("Pengadaan tidak dapat {$aksi}. {$alasan}");
        }

        return $p;
    }

    private function ambilPengadaan(int $id): object
    {
        return $this->ambilSatu('v_data_pengadaan', 'pengadaan_id', $id);
    }

    private function detailBaris(int $id): array
    {
        $baris = DB::select(
            'SELECT * FROM v_detail_pengadaan WHERE pengadaan_id = ?',
            [$id]
        );

        usort(
            $baris,
            fn ($a, $b) => (int) $a->barang_id <=> (int) $b->barang_id
        );

        return $baris;
    }

    // Susun ulang baris form, tolak barang ganda.
    private function rapikan(array $items): array
    {
        $hasil = [];
        $lihat = [];

        foreach (array_values($items) as $it) {
            $idb = (int) $it['idbarang'];

            if (isset($lihat[$idb])) {
                $this->tolak('items', 'Barang yang sama tidak boleh dipilih lebih dari sekali.');
            }

            $lihat[$idb] = true;
            $hasil[] = [
                'idbarang'     => $idb,
                'jumlah'       => (int) $it['jumlah'],
                'harga_satuan' => (int) $it['harga_satuan'],
            ];
        }

        return $hasil;
    }

    // Mengembalikan [subtotal, ppn, total]; menolak jika melebihi batas INT.
    private function hitung(array $items): array
    {
        $sub = 0;

        foreach ($items as $it) {
            $baris = $it['jumlah'] * $it['harga_satuan'];

            if ($baris > self::MAKS_INT) {
                $this->tolak('items', 'Subtotal salah satu barang melebihi batas 2.147.483.647. Kurangi jumlah atau harga.');
            }

            $sub += $baris;
        }

        if ($sub > self::MAKS_INT) {
            $this->tolak('items', 'Subtotal melebihi batas 2.147.483.647. Kurangi jumlah atau harga.');
        }

        $ppn   = (int) round($sub * self::PPN_PERSEN / 100);
        $total = $sub + $ppn;

        if ($total > self::MAKS_INT) {
            $this->tolak('items', 'Total (subtotal + PPN) melebihi batas 2.147.483.647. Kurangi jumlah atau harga.');
        }

        return [$sub, $ppn, $total];
    }

    private function pastikanVendorAktif(int $idvendor): void
    {
        $v = DB::select(
            'SELECT * FROM v_data_vendor WHERE vendor_id = ?',
            [$idvendor]
        );

        if (! $v) {
            $this->tolak('idvendor', 'Vendor tidak ditemukan.');
        }

        if ($v[0]->status_data !== 'A') {
            $this->tolak('idvendor', 'Vendor tidak aktif dan tidak dapat dipakai pada pengadaan.');
        }
    }

    private function pastikanBarangAktif(array $idBarang): void
    {
        $peta = $this->petaBarang();

        foreach ($idBarang as $idb) {
            if (! isset($peta[$idb])) {
                $this->tolak('items', 'Ada barang yang tidak ditemukan.');
            }

            if ((int) $peta[$idb]->status_data !== 1) {
                $this->tolak(
                    'items',
                    "Barang \"{$peta[$idb]->nama_barang}\" tidak aktif dan tidak dapat dipakai pada pengadaan."
                );
            }
        }
    }

    // Membandingkan total header di database dengan hitungan form.
    private function totalCocok(int $id, int $sub, int $ppn, int $total): bool
    {
        $p = DB::select(
            'SELECT * FROM v_data_pengadaan WHERE pengadaan_id = ?',
            [$id]
        );

        return $p
            && (int) $p[0]->nilai_subtotal === $sub
            && (int) $p[0]->nilai_pajak === $ppn
            && (int) $p[0]->nilai_total === $total;
    }

    // ---------------------------------------------------------------- peta & opsi

    private function petaVendor(): array
    {
        $peta = [];

        foreach (DB::select('SELECT * FROM v_data_vendor') as $v) {
            $peta[(int) $v->vendor_id] = $v->nama_perusahaan;
        }

        return $peta;
    }

    private function petaUser(): array
    {
        $peta = [];

        foreach (DB::select('SELECT * FROM v_data_user') as $u) {
            $peta[(int) $u->user_id] = $u->nama_pengguna;
        }

        return $peta;
    }

    private function petaBarang(): array
    {
        $peta = [];

        foreach (DB::select('SELECT * FROM v_data_barang') as $b) {
            $peta[(int) $b->barang_id] = $b;
        }

        return $peta;
    }

    // Vendor aktif; vendor saat ini ikut tampil walau nonaktif (untuk form koreksi).
    private function opsiVendor(?int $idSaatIni): array
    {
        $hasil = [];

        foreach (DB::select('SELECT * FROM v_data_vendor ORDER BY nama_perusahaan') as $v) {
            if ($v->status_data === 'A'
                || ($idSaatIni !== null && (int) $v->vendor_id === $idSaatIni)) {
                $hasil[] = $v;
            }
        }

        return $hasil;
    }

    // Barang aktif; barang yang sudah ada di pengadaan ikut tampil walau nonaktif.
    private function opsiBarang(array $idTambahan): array
    {
        $hasil = [];

        foreach (DB::select('SELECT * FROM v_data_barang ORDER BY nama_barang') as $b) {
            if ((int) $b->status_data === 1
                || in_array((int) $b->barang_id, $idTambahan, true)) {
                $hasil[] = $b;
            }
        }

        return $hasil;
    }
}
