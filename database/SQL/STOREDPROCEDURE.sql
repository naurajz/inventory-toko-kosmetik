
DELIMITER $$

-- 1. SIMPAN HEADER PENGADAAN
CREATE PROCEDURE sp_simpan_pengadaan(
    IN p_iduser INT,
    IN p_idvendor INT
)
BEGIN
    INSERT INTO pengadaan (
        user_iduser, status, vendor_idvendor,
        subtotal_nilai, ppn, total_nilai
    )
    VALUES (p_iduser, 'P', p_idvendor, 0, 0, 0);

    SELECT LAST_INSERT_ID() AS idpengadaan;
END$$


-- 2. SIMPAN DETAIL PENGADAAN
CREATE PROCEDURE sp_simpan_detail_pengadaan(
    IN p_idpengadaan BIGINT,
    IN p_idbarang INT,
    IN p_jumlah INT,
    IN p_harga_satuan INT
)
BEGIN
    DECLARE v_sub BIGINT DEFAULT 0;
    DECLARE v_ppn BIGINT DEFAULT 0;

    START TRANSACTION;

    INSERT INTO detail_pengadaan (
        harga_satuan, jumlah, sub_total, idbarang, idpengadaan
    )
    VALUES (
        p_harga_satuan, p_jumlah,
        fn_hitung_subtotal(p_jumlah, p_harga_satuan),
        p_idbarang, p_idpengadaan
    );

    SELECT COALESCE(SUM(sub_total), 0)
    INTO v_sub
    FROM detail_pengadaan
    WHERE idpengadaan = p_idpengadaan
      AND deleted_at IS NULL;

    SET v_ppn = fn_hitung_ppn(v_sub);

    UPDATE pengadaan
    SET subtotal_nilai = v_sub,
        ppn = v_ppn,
        total_nilai = v_sub + v_ppn
    WHERE idpengadaan = p_idpengadaan;

    COMMIT;
END$$


-- 3. KOREKSI HEADER PENGADAAN
CREATE PROCEDURE sp_koreksi_pengadaan(
    IN p_idpengadaan BIGINT,
    IN p_idvendor INT
)
BEGIN
    DECLARE v_lock BIGINT DEFAULT 0;

    START TRANSACTION;

    SELECT idpengadaan
    INTO v_lock
    FROM pengadaan
    WHERE idpengadaan = p_idpengadaan
    FOR UPDATE;

    UPDATE pengadaan
    SET vendor_idvendor = p_idvendor
    WHERE idpengadaan = p_idpengadaan
      AND vendor_idvendor <> p_idvendor;

    COMMIT;
END$$


-- 4. KOREKSI DETAIL PENGADAAN
CREATE PROCEDURE sp_koreksi_detail_pengadaan(
    IN p_idpengadaan BIGINT,
    IN p_idbarang INT,
    IN p_jumlah INT,
    IN p_harga_satuan INT
)
BEGIN
    DECLARE v_lock BIGINT DEFAULT 0;
    DECLARE v_id BIGINT DEFAULT 0;
    DECLARE v_sub BIGINT DEFAULT 0;
    DECLARE v_ppn BIGINT DEFAULT 0;

    START TRANSACTION;

    SELECT idpengadaan
    INTO v_lock
    FROM pengadaan
    WHERE idpengadaan = p_idpengadaan
    FOR UPDATE;

    SELECT COALESCE(MAX(iddetail_pengadaan), 0)
    INTO v_id
    FROM detail_pengadaan
    WHERE idpengadaan = p_idpengadaan
      AND idbarang = p_idbarang
      AND deleted_at IS NULL;

    IF v_id = 0 THEN
        INSERT INTO detail_pengadaan (
            harga_satuan, jumlah, sub_total, idbarang, idpengadaan
        )
        VALUES (
            p_harga_satuan, p_jumlah,
            fn_hitung_subtotal(p_jumlah, p_harga_satuan),
            p_idbarang, p_idpengadaan
        );
    ELSE
        UPDATE detail_pengadaan
        SET jumlah = p_jumlah,
            harga_satuan = p_harga_satuan,
            sub_total = fn_hitung_subtotal(p_jumlah, p_harga_satuan)
        WHERE iddetail_pengadaan = v_id;
    END IF;

    SELECT COALESCE(SUM(sub_total), 0)
    INTO v_sub
    FROM detail_pengadaan
    WHERE idpengadaan = p_idpengadaan
      AND deleted_at IS NULL;

    SET v_ppn = fn_hitung_ppn(v_sub);

    UPDATE pengadaan
    SET subtotal_nilai = v_sub,
        ppn = v_ppn,
        total_nilai = v_sub + v_ppn
    WHERE idpengadaan = p_idpengadaan;

    COMMIT;
END$$


-- 5. HAPUS DETAIL PENGADAAN (SOFT DELETE)
CREATE PROCEDURE sp_hapus_detail_pengadaan(
    IN p_idpengadaan BIGINT,
    IN p_idbarang INT
)
BEGIN
    DECLARE v_lock BIGINT DEFAULT 0;
    DECLARE v_sub BIGINT DEFAULT 0;
    DECLARE v_ppn BIGINT DEFAULT 0;

    START TRANSACTION;

    SELECT idpengadaan
    INTO v_lock
    FROM pengadaan
    WHERE idpengadaan = p_idpengadaan
    FOR UPDATE;

    UPDATE detail_pengadaan
    SET deleted_at = CURRENT_TIMESTAMP
    WHERE idpengadaan = p_idpengadaan
      AND idbarang = p_idbarang
      AND deleted_at IS NULL;

    SELECT COALESCE(SUM(sub_total), 0)
    INTO v_sub
    FROM detail_pengadaan
    WHERE idpengadaan = p_idpengadaan
      AND deleted_at IS NULL;

    SET v_ppn = fn_hitung_ppn(v_sub);

    UPDATE pengadaan
    SET subtotal_nilai = v_sub,
        ppn = v_ppn,
        total_nilai = v_sub + v_ppn
    WHERE idpengadaan = p_idpengadaan;

    COMMIT;
END$$


-- 6. BATALKAN PENGADAAN
CREATE PROCEDURE sp_batalkan_pengadaan(
    IN p_idpengadaan BIGINT
)
BEGIN
    DECLARE v_id BIGINT DEFAULT 0;

    START TRANSACTION;

    SELECT idpengadaan
    INTO v_id
    FROM pengadaan
    WHERE idpengadaan = p_idpengadaan
    FOR UPDATE;

    UPDATE pengadaan
    SET status = 'B'
    WHERE idpengadaan = p_idpengadaan;

    COMMIT;
END$$


-- 7. SIMPAN HEADER PENERIMAAN
CREATE PROCEDURE sp_simpan_penerimaan(
    IN p_idpengadaan BIGINT,
    IN p_iduser INT
)
BEGIN
    DECLARE v_id BIGINT DEFAULT 0;

    START TRANSACTION;

    SELECT idpengadaan
    INTO v_id
    FROM pengadaan
    WHERE idpengadaan = p_idpengadaan
    FOR UPDATE;

    INSERT INTO penerimaan (
        status, status_konfirmasi, idpengadaan, iduser
    )
    VALUES ('S', 'P', p_idpengadaan, p_iduser);

    SELECT LAST_INSERT_ID() AS idpenerimaan;
    COMMIT;
END$$


-- 8. SIMPAN DETAIL PENERIMAAN
CREATE PROCEDURE sp_simpan_detail_penerimaan(
    IN p_idpenerimaan BIGINT,
    IN p_idbarang INT,
    IN p_jumlah_terima INT,
    IN p_harga_satuan_terima INT
)
BEGIN
    DECLARE v_lock INT DEFAULT 0;

    SELECT idbarang
    INTO v_lock
    FROM barang
    WHERE idbarang = p_idbarang
    FOR UPDATE;

    INSERT INTO detail_penerimaan (
        idpenerimaan, barang_idbarang, jumlah_terima,
        harga_satuan_terima, sub_total_terima
    )
    VALUES (
        p_idpenerimaan, p_idbarang, p_jumlah_terima,
        p_harga_satuan_terima,
        fn_hitung_subtotal(p_jumlah_terima, p_harga_satuan_terima)
    );
END$$


-- 9. KOREKSI DETAIL PENERIMAAN
CREATE PROCEDURE sp_koreksi_detail_penerimaan(
    IN p_iddetail_penerimaan BIGINT,
    IN p_jumlah_terima INT,
    IN p_harga_satuan_terima INT
)
BEGIN
    UPDATE detail_penerimaan
    SET jumlah_terima = p_jumlah_terima,
        harga_satuan_terima = p_harga_satuan_terima,
        sub_total_terima = fn_hitung_subtotal(
            p_jumlah_terima, p_harga_satuan_terima
        )
    WHERE iddetail_penerimaan = p_iddetail_penerimaan
      AND deleted_at IS NULL;
END$$


-- 10. HAPUS DETAIL PENERIMAAN (SOFT DELETE)
CREATE PROCEDURE sp_hapus_detail_penerimaan(
    IN p_iddetail_penerimaan BIGINT
)
BEGIN
    UPDATE detail_penerimaan
    SET deleted_at = CURRENT_TIMESTAMP
    WHERE iddetail_penerimaan = p_iddetail_penerimaan
      AND deleted_at IS NULL;
END$$


-- 11. KONFIRMASI PENERIMAAN
CREATE PROCEDURE sp_konfirmasi_penerimaan(
    IN p_idpenerimaan BIGINT
)
BEGIN
    DECLARE v_idpengadaan BIGINT DEFAULT 0;
    DECLARE v_sisa BIGINT DEFAULT 0;

    START TRANSACTION;

    SELECT idpengadaan
    INTO v_idpengadaan
    FROM penerimaan
    WHERE idpenerimaan = p_idpenerimaan
    FOR UPDATE;

    UPDATE penerimaan
    SET status_konfirmasi = 'C'
    WHERE idpenerimaan = p_idpenerimaan
      AND status_konfirmasi = 'P'
      AND deleted_at IS NULL;

    SELECT COALESCE(
        SUM(GREATEST(pesan.jumlah - COALESCE(terima.jumlah, 0), 0)), 0
    )
    INTO v_sisa
    FROM (
        SELECT idbarang, SUM(jumlah) AS jumlah
        FROM detail_pengadaan
        WHERE idpengadaan = v_idpengadaan
          AND deleted_at IS NULL
        GROUP BY idbarang
    ) pesan
    LEFT JOIN (
        SELECT dp.barang_idbarang, SUM(dp.jumlah_terima) AS jumlah
        FROM detail_penerimaan dp
        JOIN penerimaan p
          ON p.idpenerimaan = dp.idpenerimaan
        WHERE p.idpengadaan = v_idpengadaan
          AND p.status_konfirmasi = 'C'
          AND p.deleted_at IS NULL
          AND dp.deleted_at IS NULL
        GROUP BY dp.barang_idbarang
    ) terima
      ON terima.barang_idbarang = pesan.idbarang;

    UPDATE penerimaan
    SET status = IF(v_sisa <= 0, 'F', 'S')
    WHERE idpenerimaan = p_idpenerimaan;

    UPDATE pengadaan
    SET status = IF(v_sisa <= 0, 'F', 'S')
    WHERE idpengadaan = v_idpengadaan;

    COMMIT;
END$$


-- 12. HAPUS HEADER PENERIMAAN (SOFT DELETE)
CREATE PROCEDURE sp_hapus_penerimaan(
    IN p_idpenerimaan BIGINT
)
BEGIN
    UPDATE penerimaan
    SET deleted_at = CURRENT_TIMESTAMP
    WHERE idpenerimaan = p_idpenerimaan
      AND status_konfirmasi = 'P'
      AND deleted_at IS NULL;
END$$


-- 13. SIMPAN HEADER PENJUALAN
CREATE PROCEDURE sp_simpan_penjualan(
    IN p_iduser INT
)
BEGIN
    DECLARE v_margin INT DEFAULT 0;

    SELECT idmargin_penjualan
    INTO v_margin
    FROM margin_penjualan
    WHERE status = 1
    ORDER BY idmargin_penjualan DESC
    LIMIT 1;

    INSERT INTO penjualan (
        subtotal_nilai, ppn, total_nilai, iduser, idmargin_penjualan
    )
    VALUES (0, 0, 0, p_iduser, v_margin);

    SELECT LAST_INSERT_ID() AS idpenjualan;
END$$


-- 14. SIMPAN DETAIL PENJUALAN
CREATE PROCEDURE sp_simpan_detail_penjualan(
    IN p_idpenjualan BIGINT,
    IN p_idbarang INT,
    IN p_jumlah INT
)
BEGIN
    DECLARE v_harga BIGINT DEFAULT 0;
    DECLARE v_sub BIGINT DEFAULT 0;
    DECLARE v_ppn BIGINT DEFAULT 0;

    START TRANSACTION;

    SELECT harga
    INTO v_harga
    FROM barang
    WHERE idbarang = p_idbarang
    FOR UPDATE;

    INSERT INTO detail_penjualan (
        harga_satuan, jumlah, subtotal, penjualan_idpenjualan, idbarang
    )
    VALUES (
        v_harga, p_jumlah,
        fn_hitung_subtotal(p_jumlah, v_harga),
        p_idpenjualan, p_idbarang
    );

    SELECT COALESCE(SUM(subtotal), 0)
    INTO v_sub
    FROM detail_penjualan
    WHERE penjualan_idpenjualan = p_idpenjualan
      AND deleted_at IS NULL;

    SET v_ppn = fn_hitung_ppn(v_sub);

    UPDATE penjualan
    SET subtotal_nilai = v_sub,
        ppn = v_ppn,
        total_nilai = v_sub + v_ppn
    WHERE idpenjualan = p_idpenjualan;

    COMMIT;
END$$


-- 15. KOREKSI DETAIL PENJUALAN
CREATE PROCEDURE sp_koreksi_detail_penjualan(
    IN p_iddetail_penjualan BIGINT,
    IN p_jumlah INT
)
BEGIN
    DECLARE v_idbarang INT DEFAULT 0;
    DECLARE v_harga BIGINT DEFAULT 0;
    DECLARE v_idpenjualan BIGINT DEFAULT 0;
    DECLARE v_sub BIGINT DEFAULT 0;
    DECLARE v_ppn BIGINT DEFAULT 0;

    START TRANSACTION;

    SELECT idbarang, penjualan_idpenjualan
    INTO v_idbarang, v_idpenjualan
    FROM detail_penjualan
    WHERE iddetail_penjualan = p_iddetail_penjualan
    FOR UPDATE;

    SELECT harga
    INTO v_harga
    FROM barang
    WHERE idbarang = v_idbarang
    FOR UPDATE;

    UPDATE detail_penjualan
    SET jumlah = p_jumlah,
        harga_satuan = v_harga,
        subtotal = fn_hitung_subtotal(p_jumlah, v_harga)
    WHERE iddetail_penjualan = p_iddetail_penjualan
      AND deleted_at IS NULL;

    SELECT COALESCE(SUM(subtotal), 0)
    INTO v_sub
    FROM detail_penjualan
    WHERE penjualan_idpenjualan = v_idpenjualan
      AND deleted_at IS NULL;

    SET v_ppn = fn_hitung_ppn(v_sub);

    UPDATE penjualan
    SET subtotal_nilai = v_sub,
        ppn = v_ppn,
        total_nilai = v_sub + v_ppn
    WHERE idpenjualan = v_idpenjualan;

    COMMIT;
END$$


-- 16. HAPUS DETAIL PENJUALAN (SOFT DELETE)
CREATE PROCEDURE sp_hapus_detail_penjualan(
    IN p_iddetail_penjualan BIGINT
)
BEGIN
    DECLARE v_idpenjualan BIGINT DEFAULT 0;
    DECLARE v_sub BIGINT DEFAULT 0;
    DECLARE v_ppn BIGINT DEFAULT 0;

    START TRANSACTION;

    SELECT penjualan_idpenjualan
    INTO v_idpenjualan
    FROM detail_penjualan
    WHERE iddetail_penjualan = p_iddetail_penjualan;

    UPDATE detail_penjualan
    SET deleted_at = CURRENT_TIMESTAMP
    WHERE iddetail_penjualan = p_iddetail_penjualan
      AND deleted_at IS NULL;

    SELECT COALESCE(SUM(subtotal), 0)
    INTO v_sub
    FROM detail_penjualan
    WHERE penjualan_idpenjualan = v_idpenjualan
      AND deleted_at IS NULL;

    SET v_ppn = fn_hitung_ppn(v_sub);

    UPDATE penjualan
    SET subtotal_nilai = v_sub,
        ppn = v_ppn,
        total_nilai = v_sub + v_ppn
    WHERE idpenjualan = v_idpenjualan;

    COMMIT;
END$$


-- 17. KONFIRMASI PENJUALAN
CREATE PROCEDURE sp_konfirmasi_penjualan(
    IN p_idpenjualan BIGINT
)
BEGIN
    UPDATE penjualan
    SET status = 'C'
    WHERE idpenjualan = p_idpenjualan
      AND status = 'P'
      AND deleted_at IS NULL;
END$$


-- 18. HAPUS HEADER PENJUALAN (SOFT DELETE)
CREATE PROCEDURE sp_hapus_penjualan(
    IN p_idpenjualan BIGINT
)
BEGIN
    UPDATE penjualan
    SET deleted_at = CURRENT_TIMESTAMP
    WHERE idpenjualan = p_idpenjualan
      AND status = 'P'
      AND deleted_at IS NULL;
END$$

-- 19. Simpan Retur
DELIMITER $$

CREATE PROCEDURE sp_simpan_retur(
    IN p_idpenerimaan BIGINT,
    IN p_iduser INT,
    IN p_detail TEXT          -- iddetail;jumlah;alasan|iddetail;jumlah;alasan
)
BEGIN
    DECLARE v_idretur BIGINT;
    DECLARE v_sisa TEXT;
    DECLARE v_item TEXT;
    DECLARE v_iddetail BIGINT;
    DECLARE v_jumlah INT;
    DECLARE v_alasan VARCHAR(200);
    DECLARE v_idbarang INT;

    START TRANSACTION;

    INSERT INTO retur (idpenerimaan, iduser, status)
    VALUES (p_idpenerimaan, p_iduser, 'P');

    SET v_idretur = LAST_INSERT_ID();
    SET v_sisa = p_detail;

    WHILE v_sisa <> '' DO
        SET v_item = SUBSTRING_INDEX(v_sisa, '|', 1);
        SET v_sisa = IF(LOCATE('|', v_sisa) > 0,
                        SUBSTRING(v_sisa, LOCATE('|', v_sisa) + 1), '');

        SET v_iddetail = SUBSTRING_INDEX(v_item, ';', 1);
        SET v_jumlah   = SUBSTRING_INDEX(SUBSTRING_INDEX(v_item, ';', 2), ';', -1);
        SET v_alasan   = SUBSTRING_INDEX(v_item, ';', -1);

        SET v_idbarang = NULL;

        SELECT barang_idbarang INTO v_idbarang
        FROM detail_penerimaan
        WHERE iddetail_penerimaan = v_iddetail
          AND idpenerimaan = p_idpenerimaan
          AND deleted_at IS NULL;

        IF v_idbarang IS NOT NULL THEN
            SELECT idbarang INTO v_idbarang
            FROM barang
            WHERE idbarang = v_idbarang
            FOR UPDATE;

            INSERT INTO detail_retur (jumlah, alasan, idretur, iddetail_penerimaan)
            VALUES (v_jumlah, v_alasan, v_idretur, v_iddetail);
        END IF;
    END WHILE;

    COMMIT;

    SELECT v_idretur AS idretur;
END$$

DELIMITER ;


-- 21. SELESAIKAN RETUR
CREATE PROCEDURE sp_selesaikan_retur(
    IN p_idretur BIGINT
)
BEGIN
    UPDATE retur
    SET status = 'S'
    WHERE idretur = p_idretur
      AND status = 'P';
END$$


-- 22. AKTIFKAN MARGIN
CREATE PROCEDURE sp_aktifkan_margin(
    IN p_idmargin INT
)
BEGIN
    UPDATE margin_penjualan
    SET
        status = CASE
            WHEN idmargin_penjualan = p_idmargin THEN 1
            ELSE 0
        END,
        updated_at = CASE
            WHEN idmargin_penjualan = p_idmargin THEN NULL
            ELSE NOW()
        END
    WHERE status = 1
       OR idmargin_penjualan = p_idmargin;
END$$

DELIMITER ;
