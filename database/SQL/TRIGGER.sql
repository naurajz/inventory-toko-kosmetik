
DELIMITER $$

-- Ini tuh trigger buat stok penerimaan. Jadi waktu kita nerima barang hasil pengadaan,
-- stoknya akan nambah kalau dia dikonfirmasi (dia trigger after update)

CREATE TRIGGER trg_stok_penerimaan
AFTER UPDATE ON penerimaan
FOR EACH ROW
BEGIN

    DECLARE v_persen DOUBLE DEFAULT 0;
    DECLARE v_dummy INT DEFAULT 0;

    IF OLD.status_konfirmasi = 'P'
       AND NEW.status_konfirmasi = 'C'
       AND NEW.deleted_at IS NULL THEN

        SET v_persen = COALESCE(
            (
                SELECT persen
                FROM margin_penjualan
                WHERE status = 1
                ORDER BY idmargin_penjualan DESC
                LIMIT 1
            ), 0
        );

        SELECT COUNT(*)
        INTO v_dummy
        FROM barang b
        JOIN detail_penerimaan dp ON dp.barang_idbarang = b.idbarang
        WHERE dp.idpenerimaan = NEW.idpenerimaan
          AND dp.deleted_at IS NULL
        FOR UPDATE;

        INSERT INTO kartu_stok (
            jenis_transaksi,
            masuk,
            keluar,
            stock,
            idtransaksi,
            idbarang
        )
        SELECT
            'P',
            dp.jumlah_terima,
            0,
            COALESCE(ks.saldo_lama, 0) + dp.jumlah_terima,
            dp.iddetail_penerimaan,
            dp.barang_idbarang
        FROM detail_penerimaan dp
        LEFT JOIN (
            SELECT idbarang, SUM(masuk) - SUM(keluar) AS saldo_lama
            FROM kartu_stok
            GROUP BY idbarang
        ) ks ON ks.idbarang = dp.barang_idbarang
        WHERE dp.idpenerimaan = NEW.idpenerimaan
          AND dp.deleted_at IS NULL
        ORDER BY dp.iddetail_penerimaan;

        UPDATE barang b
        JOIN detail_penerimaan dp ON dp.barang_idbarang = b.idbarang
        SET b.harga = fn_hitung_harga_jual(dp.harga_satuan_terima, v_persen)
        WHERE dp.idpenerimaan = NEW.idpenerimaan
          AND dp.deleted_at IS NULL;

    END IF;

END$$


-- 2. Trigger stok penjualan
CREATE TRIGGER trg_stok_penjualan
AFTER UPDATE ON penjualan
FOR EACH ROW
BEGIN

    DECLARE v_dummy INT DEFAULT 0;

    IF OLD.status = 'P'
       AND NEW.status = 'C'
       AND NEW.deleted_at IS NULL THEN

        SELECT COUNT(*)
        INTO v_dummy
        FROM barang b
        JOIN detail_penjualan dp ON dp.idbarang = b.idbarang
        WHERE dp.penjualan_idpenjualan = NEW.idpenjualan
          AND dp.deleted_at IS NULL
        FOR UPDATE;

        INSERT INTO kartu_stok (
            jenis_transaksi,
            masuk,
            keluar,
            stock,
            idtransaksi,
            idbarang
        )
        SELECT
            'J',
            0,
            dp.jumlah,
            COALESCE(ks.saldo_lama, 0) - dp.jumlah,
            dp.iddetail_penjualan,
            dp.idbarang
        FROM detail_penjualan dp
        LEFT JOIN (
            SELECT idbarang, SUM(masuk) - SUM(keluar) AS saldo_lama
            FROM kartu_stok
            GROUP BY idbarang
        ) ks ON ks.idbarang = dp.idbarang
        WHERE dp.penjualan_idpenjualan = NEW.idpenjualan
          AND dp.deleted_at IS NULL
        ORDER BY dp.iddetail_penjualan;

    END IF;

END$$

-- Triger Kartu Stok
CREATE TRIGGER trg_stok_retur
AFTER INSERT ON detail_retur
FOR EACH ROW
BEGIN

    DECLARE v_idbarang INT DEFAULT 0;
    DECLARE v_saldo_lama INT DEFAULT 0;
    DECLARE v_lock INT DEFAULT 0;

    SELECT barang_idbarang
    INTO v_idbarang
    FROM detail_penerimaan
    WHERE iddetail_penerimaan = NEW.iddetail_penerimaan;

    SELECT idbarang
    INTO v_lock
    FROM barang
    WHERE idbarang = v_idbarang
    FOR UPDATE;

    SELECT COALESCE(SUM(masuk) - SUM(keluar), 0)
    INTO v_saldo_lama
    FROM kartu_stok
    WHERE idbarang = v_idbarang;

    INSERT INTO kartu_stok (
        jenis_transaksi,
        masuk,
        keluar,
        stock,
        idtransaksi,
        idbarang
    )
    VALUES (
        'R',
        0,
        NEW.jumlah,
        v_saldo_lama - NEW.jumlah,
        NEW.iddetail_retur,
        v_idbarang
    );

END$$

DELIMITER ;
