USE PROJECTPBD;

DROP FUNCTION IF EXISTS fn_hitung_subtotal;
DROP FUNCTION IF EXISTS fn_hitung_ppn;
DROP FUNCTION IF EXISTS fn_hitung_harga_jual;

DELIMITER $$
-- jumlah x harga satuan
CREATE FUNCTION fn_hitung_subtotal(p_jumlah INT, p_harga_satuan INT)
RETURNS INT
DETERMINISTIC
BEGIN
    RETURN p_jumlah * p_harga_satuan;
END$$

-- PPN 11% dari subtotal transaksi, dibulatkan ke rupiah terdekat
CREATE FUNCTION fn_hitung_ppn(p_subtotal INT)
RETURNS INT
DETERMINISTIC
BEGIN
    RETURN ROUND(p_subtotal * 11 / 100);
END$$

-- harga beli + margin (p_persen dalam satuan persen, 10 = 10%), dibulatkan
CREATE FUNCTION fn_hitung_harga_jual(p_harga_beli INT, p_persen DOUBLE)
RETURNS INT
DETERMINISTIC
BEGIN
    RETURN ROUND(CAST(p_harga_beli AS DECIMAL(20,4))
                 * (100 + CAST(p_persen AS DECIMAL(10,4))) / 100);
END$$
DELIMITER ;
