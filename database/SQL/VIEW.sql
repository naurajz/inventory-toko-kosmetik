
-- 1. View Data Barang (TIDAK BERUBAH)
CREATE OR REPLACE VIEW v_data_barang AS
SELECT
    b.idbarang AS barang_id,
    b.jenis AS kode_jenis,
    CASE b.jenis
        WHEN 'S' THEN 'Skincare'
        WHEN 'M' THEN 'Make-up'
        WHEN 'B' THEN 'Body Care'
        WHEN 'H' THEN 'Hair Care'
        ELSE 'Lainnya'
    END AS kategori_barang,
    b.nama AS nama_barang,
    b.idsatuan AS unit_id,
    s.nama_satuan AS nama_unit,
    b.status AS status_data,
    CASE b.status
        WHEN 1 THEN 'Aktif'
        ELSE 'Nonaktif'
    END AS keterangan_status,
    b.harga AS harga_barang,
    COALESCE(k.jumlah_stok, 0) AS jumlah_stok
FROM barang b
JOIN satuan s ON s.idsatuan = b.idsatuan
LEFT JOIN (
    SELECT
        idbarang AS barang_id,
        CAST(SUM(masuk) - SUM(keluar) AS SIGNED) AS jumlah_stok
    FROM kartu_stok
    GROUP BY idbarang
) k ON k.barang_id = b.idbarang;


-- 2. View Data Satuan (TIDAK BERUBAH)
CREATE OR REPLACE VIEW v_data_satuan AS
SELECT
    idsatuan AS unit_id,
    nama_satuan AS nama_unit,
    status AS status_data,
    CASE status
        WHEN 1 THEN 'Aktif'
        ELSE 'Nonaktif'
    END AS keterangan_status
FROM satuan;


-- 3. View Data Vendor (TIDAK BERUBAH)
CREATE OR REPLACE VIEW v_data_vendor AS
SELECT
    idvendor AS vendor_id,
    nama_vendor AS nama_perusahaan,
    badan_hukum AS kode_badan_usaha,
    CASE badan_hukum
        WHEN 'P' THEN 'PT'
        WHEN 'C' THEN 'CV'
        WHEN 'U' THEN 'UD'
        ELSE 'Non Badan Hukum'
    END AS jenis_badan_usaha,
    status AS status_data,
    CASE status
        WHEN 'A' THEN 'Aktif'
        ELSE 'Nonaktif'
    END AS keterangan_status
FROM vendor;


-- 4. View Data User (TIDAK BERUBAH)
CREATE OR REPLACE VIEW v_data_user AS
SELECT
    u.iduser AS user_id,
    u.username AS nama_pengguna,
    u.password AS kata_sandi,
    u.idrole AS role_id,
    r.nama_role AS role_name
FROM user u
JOIN role r ON r.idrole = u.idrole;


-- 5. View Data Role (TIDAK BERUBAH)
CREATE OR REPLACE VIEW v_data_role AS
SELECT
    idrole AS role_id,
    nama_role AS nama_hak_akses
FROM role;


-- 6. View Data Margin Penjualan (TIDAK BERUBAH)
CREATE OR REPLACE VIEW v_data_margin AS
SELECT
    m.idmargin_penjualan AS margin_id,
    m.persen AS persentase_margin,
    m.status AS status_data,
    CASE m.status
        WHEN 1 THEN 'Aktif'
        ELSE 'Nonaktif'
    END AS keterangan_status,
    m.iduser AS pembuat_id,
    u.username AS nama_pembuat,
    m.created_at AS waktu_dibuat,
    m.updated_at AS waktu_diperbarui
FROM margin_penjualan m
JOIN user u ON u.iduser = m.iduser;


-- =====================================================
-- B. VIEW TRANSAKSI PENGADAAN
-- =====================================================

-- 7. View Data Pengadaan (MODIFIED)
-- Buang pengadaan soft-delete.
-- memiliki_penerimaan mengabaikan penerimaan soft-delete
-- (penerimaan Pending tetap dihitung).
CREATE OR REPLACE VIEW v_data_pengadaan AS
SELECT
    p.idpengadaan AS pengadaan_id,
    p.timestamp AS waktu_pengadaan,
    p.user_iduser AS petugas_id,
    u.username AS nama_petugas,
    p.vendor_idvendor AS pemasok_id,
    v.nama_vendor AS nama_pemasok,
    p.status AS status_transaksi,
    CASE p.status
        WHEN 'P' THEN 'Proses'
        WHEN 'S' THEN 'Sebagian Diterima'
        WHEN 'F' THEN 'Selesai Diterima'
        ELSE 'Batal'
    END AS keterangan_status,
    p.subtotal_nilai AS nilai_subtotal,
    p.ppn AS nilai_pajak,
    p.total_nilai AS nilai_total,
    EXISTS (
        SELECT 1
        FROM penerimaan pn
        WHERE pn.idpengadaan = p.idpengadaan
          AND pn.deleted_at IS NULL
    ) AS memiliki_penerimaan
FROM pengadaan p
JOIN user u ON u.iduser = p.user_iduser
JOIN vendor v ON v.idvendor = p.vendor_idvendor
WHERE p.deleted_at IS NULL;


-- 8. View Detail Pengadaan (MODIFIED)
-- Buang detail/pengadaan soft-delete.
-- kuantitas_diterima hanya dari penerimaan Confirmed.
CREATE OR REPLACE VIEW v_detail_pengadaan AS
SELECT
    dp.iddetail_pengadaan AS detail_pengadaan_id,
    dp.idpengadaan AS pengadaan_id,
    dp.idbarang AS barang_id,
    b.nama AS nama_barang,
    s.nama_satuan AS nama_unit,
    dp.harga_satuan AS harga_per_unit,
    dp.jumlah AS kuantitas_pesan,
    dp.sub_total AS nilai_subtotal,
    (
        SELECT COALESCE(SUM(dn.jumlah_terima), 0)
        FROM detail_penerimaan dn
        JOIN penerimaan pn ON pn.idpenerimaan = dn.idpenerimaan
        WHERE pn.idpengadaan = dp.idpengadaan
          AND dn.barang_idbarang = dp.idbarang
          AND pn.status_konfirmasi = 'C'
          AND pn.deleted_at IS NULL
          AND dn.deleted_at IS NULL
    ) AS kuantitas_diterima,
    dp.jumlah - (
        SELECT COALESCE(SUM(dn.jumlah_terima), 0)
        FROM detail_penerimaan dn
        JOIN penerimaan pn ON pn.idpenerimaan = dn.idpenerimaan
        WHERE pn.idpengadaan = dp.idpengadaan
          AND dn.barang_idbarang = dp.idbarang
          AND pn.status_konfirmasi = 'C'
          AND pn.deleted_at IS NULL
          AND dn.deleted_at IS NULL
    ) AS kuantitas_tersisa
FROM detail_pengadaan dp
JOIN pengadaan pg ON pg.idpengadaan = dp.idpengadaan
JOIN barang b ON b.idbarang = dp.idbarang
JOIN satuan s ON s.idsatuan = b.idsatuan
WHERE dp.deleted_at IS NULL
  AND pg.deleted_at IS NULL;


-- =====================================================
-- C. VIEW TRANSAKSI PENERIMAAN
-- =====================================================

-- 9. View Data Penerimaan (MODIFIED)
-- Tambah kode_konfirmasi (P/C) dan keterangan_konfirmasi.
-- Buang header soft-delete.
-- Total hanya dari detail yang belum soft-delete.
CREATE OR REPLACE VIEW v_data_penerimaan AS
SELECT
    pn.idpenerimaan AS penerimaan_id,
    pn.created_at AS waktu_penerimaan,
    pn.status AS status_transaksi,
    CASE pn.status
        WHEN 'S' THEN 'Sebagian'
        ELSE 'Selesai'
    END AS keterangan_status,
    pn.status_konfirmasi AS kode_konfirmasi,
    CASE pn.status_konfirmasi
        WHEN 'P' THEN 'Pending'
        ELSE 'Terkonfirmasi'
    END AS keterangan_konfirmasi,
    pn.idpengadaan AS pengadaan_id,
    pg.vendor_idvendor AS pemasok_id,
    v.nama_vendor AS nama_pemasok,
    pn.iduser AS petugas_id,
    u.username AS nama_petugas,
    (
        SELECT COALESCE(SUM(dn.sub_total_terima), 0)
        FROM detail_penerimaan dn
        WHERE dn.idpenerimaan = pn.idpenerimaan
          AND dn.deleted_at IS NULL
    ) AS nilai_total_penerimaan
FROM penerimaan pn
JOIN pengadaan pg ON pg.idpengadaan = pn.idpengadaan
JOIN vendor v ON v.idvendor = pg.vendor_idvendor
JOIN user u ON u.iduser = pn.iduser
WHERE pn.deleted_at IS NULL;


-- 10. View Detail Penerimaan (MODIFIED)
-- Buang detail/header soft-delete.
-- Tambah kode_konfirmasi (P = bisa diedit, C = riwayat).
CREATE OR REPLACE VIEW v_detail_penerimaan AS
SELECT
    dn.iddetail_penerimaan AS detail_penerimaan_id,
    dn.idpenerimaan AS penerimaan_id,
    pn.idpengadaan AS pengadaan_id,
    pn.status_konfirmasi AS kode_konfirmasi,
    dn.barang_idbarang AS barang_id,
    b.nama AS nama_barang,
    s.nama_satuan AS nama_unit,
    dn.jumlah_terima AS kuantitas_diterima,
    dn.harga_satuan_terima AS harga_per_unit,
    dn.sub_total_terima AS nilai_subtotal,
    (
        SELECT COALESCE(SUM(dr.jumlah), 0)
        FROM detail_retur dr
        WHERE dr.iddetail_penerimaan = dn.iddetail_penerimaan
    ) AS kuantitas_diretur,
    dn.jumlah_terima - (
        SELECT COALESCE(SUM(dr.jumlah), 0)
        FROM detail_retur dr
        WHERE dr.iddetail_penerimaan = dn.iddetail_penerimaan
    ) AS kuantitas_bisa_diretur
FROM detail_penerimaan dn
JOIN penerimaan pn ON pn.idpenerimaan = dn.idpenerimaan
JOIN barang b ON b.idbarang = dn.barang_idbarang
JOIN satuan s ON s.idsatuan = b.idsatuan
WHERE dn.deleted_at IS NULL
  AND pn.deleted_at IS NULL;


-- =====================================================
-- D. VIEW TRANSAKSI PENJUALAN
-- =====================================================

-- 11. View Data Penjualan (MODIFIED)
-- Tambah status_transaksi (P/C) dan keterangan_status.
-- Buang header soft-delete.
CREATE OR REPLACE VIEW v_data_penjualan AS
SELECT
    pj.idpenjualan AS penjualan_id,
    pj.created_at AS waktu_penjualan,
    pj.status AS status_transaksi,
    CASE pj.status
        WHEN 'P' THEN 'Pending'
        ELSE 'Terkonfirmasi'
    END AS keterangan_status,
    pj.iduser AS kasir_id,
    u.username AS nama_kasir,
    pj.idmargin_penjualan AS margin_id,
    m.persen AS persentase_margin,
    pj.subtotal_nilai AS nilai_subtotal,
    pj.ppn AS nilai_pajak,
    pj.total_nilai AS nilai_total
FROM penjualan pj
JOIN user u ON u.iduser = pj.iduser
JOIN margin_penjualan m
    ON m.idmargin_penjualan = pj.idmargin_penjualan
WHERE pj.deleted_at IS NULL;


-- 12. View Detail Penjualan (MODIFIED)
-- Buang detail/header soft-delete.
CREATE OR REPLACE VIEW v_detail_penjualan AS
SELECT
    dj.iddetail_penjualan AS detail_penjualan_id,
    dj.penjualan_idpenjualan AS penjualan_id,
    dj.idbarang AS barang_id,
    b.nama AS nama_barang,
    s.nama_satuan AS nama_unit,
    dj.harga_satuan AS harga_per_unit,
    dj.jumlah AS kuantitas_jual,
    dj.subtotal AS nilai_subtotal
FROM detail_penjualan dj
JOIN penjualan pj ON pj.idpenjualan = dj.penjualan_idpenjualan
JOIN barang b ON b.idbarang = dj.idbarang
JOIN satuan s ON s.idsatuan = b.idsatuan
WHERE dj.deleted_at IS NULL
  AND pj.deleted_at IS NULL;


-- =====================================================
-- E. VIEW TRANSAKSI RETUR
-- =====================================================

-- 13. View Data Retur (TIDAK BERUBAH)
CREATE OR REPLACE VIEW v_data_retur AS
SELECT
    r.idretur AS retur_id,
    r.created_at AS waktu_retur,
    r.status AS status_transaksi,
    CASE r.status
        WHEN 'P' THEN 'Proses'
        ELSE 'Selesai'
    END AS keterangan_status,
    r.idpenerimaan AS penerimaan_id,
    pn.idpengadaan AS pengadaan_id,
    v.nama_vendor AS nama_pemasok,
    r.iduser AS petugas_id,
    u.username AS nama_petugas,
    (
        SELECT COALESCE(SUM(dr.jumlah), 0)
        FROM detail_retur dr
        WHERE dr.idretur = r.idretur
    ) AS total_kuantitas_retur
FROM retur r
JOIN penerimaan pn ON pn.idpenerimaan = r.idpenerimaan
JOIN pengadaan pg ON pg.idpengadaan = pn.idpengadaan
JOIN vendor v ON v.idvendor = pg.vendor_idvendor
JOIN user u ON u.iduser = r.iduser;


-- 14. View Detail Retur (TIDAK BERUBAH)
CREATE OR REPLACE VIEW v_detail_retur AS
SELECT
    dr.iddetail_retur AS detail_retur_id,
    dr.idretur AS retur_id,
    dr.iddetail_penerimaan AS detail_penerimaan_id,
    dn.barang_idbarang AS barang_id,
    b.nama AS nama_barang,
    s.nama_satuan AS nama_unit,
    dr.jumlah AS kuantitas_retur,
    dn.harga_satuan_terima AS harga_per_unit,
    dr.jumlah * dn.harga_satuan_terima AS nilai_retur,
    dr.alasan AS alasan_retur
FROM detail_retur dr
JOIN detail_penerimaan dn
    ON dn.iddetail_penerimaan = dr.iddetail_penerimaan
JOIN barang b ON b.idbarang = dn.barang_idbarang
JOIN satuan s ON s.idsatuan = b.idsatuan;


-- =====================================================
-- F. VIEW PERSEDIAAN DAN KARTU STOK
-- =====================================================

-- 15. View Kartu Stok (TIDAK BERUBAH)
CREATE OR REPLACE VIEW v_kartu_stok AS
SELECT
    ks.idkartu_stok AS kartu_stok_id,
    ks.created_at AS waktu_pencatatan,
    ks.idbarang AS barang_id,
    b.nama AS nama_barang,
    s.nama_satuan AS nama_unit,
    ks.jenis_transaksi AS kode_transaksi,
    CASE ks.jenis_transaksi
        WHEN 'P' THEN 'Penerimaan'
        WHEN 'J' THEN 'Penjualan'
        ELSE 'Retur'
    END AS jenis_pergerakan,
    ks.idtransaksi AS referensi_transaksi,
    ks.masuk AS jumlah_barang_masuk,
    ks.keluar AS jumlah_barang_keluar,
    ks.stock AS saldo_stok
FROM kartu_stok ks
JOIN barang b ON b.idbarang = ks.idbarang
JOIN satuan s ON s.idsatuan = b.idsatuan;


-- 16. View Stok Barang (TIDAK BERUBAH)
CREATE OR REPLACE VIEW v_stok_barang AS
SELECT
    b.idbarang AS barang_id,
    b.nama AS nama_barang,
    b.jenis AS kode_jenis,
    s.nama_satuan AS nama_unit,
    b.status AS status_data,
    b.harga AS harga_barang,
    COALESCE((
        SELECT CAST(SUM(ks.masuk) - SUM(ks.keluar) AS SIGNED)
        FROM kartu_stok ks
        WHERE ks.idbarang = b.idbarang
    ), 0) AS jumlah_stok
FROM barang b
JOIN satuan s ON s.idsatuan = b.idsatuan;


-- 17. View Opsi Penerimaan Pengadaan (MODIFIED)
-- Buat ngecheck semuanya
CREATE OR REPLACE VIEW v_opsi_penerimaan_pengadaan AS
SELECT
    x.pengadaan_id,
    x.waktu_pengadaan,
    x.status_pengadaan,
    x.nama_pemasok,
    x.barang_id,
    x.nama_barang,
    x.status_barang,
    x.nama_unit,
    x.harga_per_unit,
    x.kuantitas_pesan,
    x.kuantitas_diterima,
    x.kuantitas_tersisa
FROM (
    SELECT
        pg.idpengadaan AS pengadaan_id,
        pg.timestamp AS waktu_pengadaan,
        pg.status AS status_pengadaan,
        v.nama_vendor AS nama_pemasok,
        dp.idbarang AS barang_id,
        b.nama AS nama_barang,
        b.status AS status_barang,
        s.nama_satuan AS nama_unit,
        dp.harga_satuan AS harga_per_unit,
        dp.jumlah AS kuantitas_pesan,
        (
            SELECT COALESCE(SUM(dn.jumlah_terima), 0)
            FROM detail_penerimaan dn
            JOIN penerimaan pn
                ON pn.idpenerimaan = dn.idpenerimaan
            WHERE pn.idpengadaan = dp.idpengadaan
              AND dn.barang_idbarang = dp.idbarang
              AND pn.status_konfirmasi = 'C'
              AND pn.deleted_at IS NULL
              AND dn.deleted_at IS NULL
        ) AS kuantitas_diterima,
        dp.jumlah - (
            SELECT COALESCE(SUM(dn.jumlah_terima), 0)
            FROM detail_penerimaan dn
            JOIN penerimaan pn
                ON pn.idpenerimaan = dn.idpenerimaan
            WHERE pn.idpengadaan = dp.idpengadaan
              AND dn.barang_idbarang = dp.idbarang
              AND pn.status_konfirmasi = 'C'
              AND pn.deleted_at IS NULL
              AND dn.deleted_at IS NULL
        ) AS kuantitas_tersisa
    FROM pengadaan pg
    JOIN vendor v ON v.idvendor = pg.vendor_idvendor
    JOIN detail_pengadaan dp ON dp.idpengadaan = pg.idpengadaan
    JOIN barang b ON b.idbarang = dp.idbarang
    JOIN satuan s ON s.idsatuan = b.idsatuan
    WHERE pg.status IN ('P', 'S')
      AND pg.deleted_at IS NULL
      AND dp.deleted_at IS NULL
) x
WHERE x.kuantitas_tersisa > 0;


-- =====================================================
-- G. VIEW DASHBOARD
-- =====================================================

-- 18. View Dashboard Admin (MODIFIED)
-- Penjualan hanya status 'C' dan belum soft-delete.
-- Pengadaan belum soft-delete. Nama kolom tidak berubah.
CREATE OR REPLACE VIEW v_dashboard_admin AS
SELECT
    (
        SELECT COUNT(*)
        FROM barang
        WHERE status = 1
    ) AS jumlah_barang_aktif,

    (
        SELECT COUNT(*)
        FROM vendor
        WHERE status = 'A'
    ) AS jumlah_vendor_aktif,

    (
        SELECT COUNT(*)
        FROM user
    ) AS jumlah_seluruh_pengguna,

    (
        SELECT COUNT(*)
        FROM pengadaan
        WHERE status IN ('P', 'S')
          AND deleted_at IS NULL
    ) AS jumlah_pengadaan_berjalan,

    (
        SELECT COUNT(*)
        FROM penjualan
        WHERE status = 'C'
          AND deleted_at IS NULL
          AND created_at >= CURDATE()
    ) AS transaksi_hari_ini,

    (
        SELECT COALESCE(SUM(total_nilai), 0)
        FROM penjualan
        WHERE status = 'C'
          AND deleted_at IS NULL
          AND created_at >= CURDATE()
    ) AS omzet_hari_ini,

    (
        SELECT COALESCE(SUM(total_nilai), 0)
        FROM penjualan
        WHERE status = 'C'
          AND deleted_at IS NULL
          AND created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')
    ) AS omzet_bulan_ini,

    (
        SELECT COUNT(*)
        FROM retur
        WHERE status = 'P'
    ) AS jumlah_retur_proses,

    (
        SELECT COUNT(*)
        FROM v_stok_barang
        WHERE status_data = 1
          AND jumlah_stok = 0
    ) AS jumlah_barang_stok_kosong;


-- 19. View Dashboard Kasir (MODIFIED)
-- Hanya penjualan Confirmed dan belum soft-delete.
-- Nama kolom tidak berubah.
CREATE OR REPLACE VIEW v_dashboard_kasir AS
SELECT
    u.iduser AS user_id,
    u.username AS nama_kasir,

    (
        SELECT COUNT(*)
        FROM penjualan pj
        WHERE pj.iduser = u.iduser
          AND pj.status = 'C'
          AND pj.deleted_at IS NULL
          AND pj.created_at >= CURDATE()
    ) AS jumlah_transaksi_hari_ini,

    (
        SELECT COALESCE(SUM(pj.total_nilai), 0)
        FROM penjualan pj
        WHERE pj.iduser = u.iduser
          AND pj.status = 'C'
          AND pj.deleted_at IS NULL
          AND pj.created_at >= CURDATE()
    ) AS omzet_kasir_hari_ini,

    (
        SELECT COUNT(*)
        FROM v_stok_barang
        WHERE status_data = 1
          AND jumlah_stok > 0
          AND harga_barang > 0
    ) AS jumlah_barang_siap_jual
FROM user u;


-- 20. View Dashboard Gudang (MODIFIED)
-- Pengadaan belum soft-delete.
-- Penerimaan hari ini hanya yang Confirmed dan belum
-- soft-delete. Nama kolom tidak berubah.
CREATE OR REPLACE VIEW v_dashboard_gudang AS
SELECT
    (
        SELECT COUNT(*)
        FROM pengadaan
        WHERE status IN ('P', 'S')
          AND deleted_at IS NULL
    ) AS jumlah_pengadaan_menunggu,

    (
        SELECT COUNT(*)
        FROM penerimaan
        WHERE status_konfirmasi = 'C'
          AND deleted_at IS NULL
          AND created_at >= CURDATE()
    ) AS jumlah_penerimaan_hari_ini,

    (
        SELECT COUNT(*)
        FROM retur
        WHERE status = 'P'
    ) AS jumlah_retur_dalam_proses,

    (
        SELECT COUNT(*)
        FROM v_stok_barang
        WHERE status_data = 1
          AND jumlah_stok = 0
    ) AS jumlah_barang_stok_kosong,

    (
        SELECT COUNT(*)
        FROM v_stok_barang
        WHERE status_data = 1
          AND jumlah_stok > 0
          AND jumlah_stok <= 5
    ) AS jumlah_barang_stok_menipis,

    (
        SELECT COUNT(*)
        FROM v_stok_barang
        WHERE status_data = 1
    ) AS jumlah_barang_aktif,

    (
        SELECT COALESCE(SUM(jumlah_stok), 0)
        FROM v_stok_barang
        WHERE status_data = 1
    ) AS total_unit_persediaan;


    -- View sisa pengadaan
    CREATE OR REPLACE VIEW v_sisa_pengadaan AS
SELECT dp.idpengadaan AS pengadaan_id,
       dp.idbarang    AS barang_id,
       dp.jumlah      AS kuantitas_pesan,
       COALESCE(t.total_terima, 0) AS kuantitas_diterima,
       GREATEST(dp.jumlah - COALESCE(t.total_terima, 0), 0) AS kuantitas_sisa
FROM detail_pengadaan dp
LEFT JOIN (
    SELECT pn.idpengadaan,
           dpn.barang_idbarang     AS idbarang,
           SUM(dpn.jumlah_terima)  AS total_terima
    FROM penerimaan pn
    JOIN detail_penerimaan dpn ON dpn.idpenerimaan = pn.idpenerimaan
    GROUP BY pn.idpengadaan, dpn.barang_idbarang
) t ON t.idpengadaan = dp.idpengadaan
   AND t.idbarang    = dp.idbarang;
