
DROP DATABASE IF EXISTS PROJECTPBD;

CREATE DATABASE PROJECTPBD;
USE PROJECTPBD;

CREATE TABLE satuan (
    idsatuan INT NOT NULL AUTO_INCREMENT,
    nama_satuan VARCHAR(45) NOT NULL,
    status TINYINT NOT NULL DEFAULT 1,

    PRIMARY KEY (idsatuan),
    UNIQUE KEY uq_satuan_nama (nama_satuan)
);

CREATE TABLE role (
    idrole INT NOT NULL AUTO_INCREMENT,
    nama_role VARCHAR(100) NOT NULL,

    PRIMARY KEY (idrole),
    UNIQUE KEY uq_role_nama (nama_role)
);

CREATE TABLE vendor (
    idvendor INT NOT NULL AUTO_INCREMENT,
    nama_vendor VARCHAR(100) NOT NULL,
    badan_hukum CHAR(1) NOT NULL,
    status CHAR(1) NOT NULL DEFAULT 'A',

    PRIMARY KEY (idvendor)
);

CREATE TABLE user (
    iduser INT NOT NULL AUTO_INCREMENT,
    username VARCHAR(45) NOT NULL,
    password VARCHAR(255) NOT NULL,
    idrole INT NOT NULL,

    PRIMARY KEY (iduser),
    UNIQUE KEY uq_user_username (username),

    CONSTRAINT fk_user_role
        FOREIGN KEY (idrole)
        REFERENCES role(idrole)
);

CREATE TABLE margin_penjualan (
    idmargin_penjualan INT NOT NULL AUTO_INCREMENT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    persen DOUBLE NOT NULL,
    status TINYINT NOT NULL DEFAULT 1,
    iduser INT NOT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,

    PRIMARY KEY (idmargin_penjualan),

    CONSTRAINT fk_margin_user
        FOREIGN KEY (iduser)
        REFERENCES user(iduser)
);

CREATE TABLE barang (
    idbarang INT NOT NULL AUTO_INCREMENT,
    jenis CHAR(1) NOT NULL,
    nama VARCHAR(45) NOT NULL,
    idsatuan INT NOT NULL,
    status TINYINT NOT NULL DEFAULT 1,
    harga INT NOT NULL DEFAULT 0,

    PRIMARY KEY (idbarang),

    CONSTRAINT fk_barang_satuan
        FOREIGN KEY (idsatuan)
        REFERENCES satuan(idsatuan)
);

CREATE TABLE pengadaan (
    idpengadaan BIGINT NOT NULL AUTO_INCREMENT,
    timestamp TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    user_iduser INT NOT NULL,
    status CHAR(1) NOT NULL DEFAULT 'P',
    vendor_idvendor INT NOT NULL,
    subtotal_nilai INT NOT NULL DEFAULT 0,
    ppn INT NOT NULL DEFAULT 0,
    total_nilai INT NOT NULL DEFAULT 0,
    deleted_at TIMESTAMP NULL DEFAULT NULL,

    PRIMARY KEY (idpengadaan),

    CONSTRAINT fk_pengadaan_user
        FOREIGN KEY (user_iduser)
        REFERENCES user(iduser),

    CONSTRAINT fk_pengadaan_vendor
        FOREIGN KEY (vendor_idvendor)
        REFERENCES vendor(idvendor)
);

CREATE TABLE detail_pengadaan (
    iddetail_pengadaan BIGINT NOT NULL AUTO_INCREMENT,
    harga_satuan INT NOT NULL,
    jumlah INT NOT NULL,
    sub_total INT NOT NULL,
    idbarang INT NOT NULL,
    idpengadaan BIGINT NOT NULL,
    deleted_at TIMESTAMP NULL DEFAULT NULL,

    PRIMARY KEY (iddetail_pengadaan),

    CONSTRAINT fk_detail_pengadaan_barang
        FOREIGN KEY (idbarang)
        REFERENCES barang(idbarang),

    CONSTRAINT fk_detail_pengadaan_header
        FOREIGN KEY (idpengadaan)
        REFERENCES pengadaan(idpengadaan)
);

CREATE TABLE penerimaan (
    idpenerimaan BIGINT NOT NULL AUTO_INCREMENT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status CHAR(1) NOT NULL DEFAULT 'S',
    status_konfirmasi CHAR(1) NOT NULL DEFAULT 'P',
    idpengadaan BIGINT NOT NULL,
    iduser INT NOT NULL,
    deleted_at TIMESTAMP NULL DEFAULT NULL,

    PRIMARY KEY (idpenerimaan),

    CONSTRAINT fk_penerimaan_pengadaan
        FOREIGN KEY (idpengadaan)
        REFERENCES pengadaan(idpengadaan),

    CONSTRAINT fk_penerimaan_user
        FOREIGN KEY (iduser)
        REFERENCES user(iduser)
);

CREATE TABLE detail_penerimaan (
    iddetail_penerimaan BIGINT NOT NULL AUTO_INCREMENT,
    idpenerimaan BIGINT NOT NULL,
    barang_idbarang INT NOT NULL,
    jumlah_terima INT NOT NULL,
    harga_satuan_terima INT NOT NULL,
    sub_total_terima INT NOT NULL,
    deleted_at TIMESTAMP NULL DEFAULT NULL,

    PRIMARY KEY (iddetail_penerimaan),

    CONSTRAINT fk_detail_penerimaan_header
        FOREIGN KEY (idpenerimaan)
        REFERENCES penerimaan(idpenerimaan),

    CONSTRAINT fk_detail_penerimaan_barang
        FOREIGN KEY (barang_idbarang)
        REFERENCES barang(idbarang)
);

CREATE TABLE kartu_stok (
    idkartu_stok BIGINT NOT NULL AUTO_INCREMENT,
    jenis_transaksi CHAR(1) NOT NULL,
    masuk INT NOT NULL DEFAULT 0,
    keluar INT NOT NULL DEFAULT 0,
    stock INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    idtransaksi BIGINT NOT NULL,
    idbarang INT NOT NULL,

    PRIMARY KEY (idkartu_stok),

    CONSTRAINT fk_kartu_stok_barang
        FOREIGN KEY (idbarang)
        REFERENCES barang(idbarang)
);

CREATE TABLE penjualan (
    idpenjualan INT NOT NULL AUTO_INCREMENT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    subtotal_nilai INT NOT NULL DEFAULT 0,
    ppn INT NOT NULL DEFAULT 0,
    total_nilai INT NOT NULL DEFAULT 0,
    iduser INT NOT NULL,
    idmargin_penjualan INT NOT NULL,
    status CHAR(1) NOT NULL DEFAULT 'P',
    deleted_at TIMESTAMP NULL DEFAULT NULL,

    PRIMARY KEY (idpenjualan),

    CONSTRAINT fk_penjualan_user
        FOREIGN KEY (iduser)
        REFERENCES user(iduser),

    CONSTRAINT fk_penjualan_margin
        FOREIGN KEY (idmargin_penjualan)
        REFERENCES margin_penjualan(idmargin_penjualan)
);

CREATE TABLE detail_penjualan (
    iddetail_penjualan BIGINT NOT NULL AUTO_INCREMENT,
    harga_satuan INT NOT NULL,
    jumlah INT NOT NULL,
    subtotal INT NOT NULL,
    penjualan_idpenjualan INT NOT NULL,
    idbarang INT NOT NULL,
    deleted_at TIMESTAMP NULL DEFAULT NULL,

    PRIMARY KEY (iddetail_penjualan),

    CONSTRAINT fk_detail_penjualan_header
        FOREIGN KEY (penjualan_idpenjualan)
        REFERENCES penjualan(idpenjualan),

    CONSTRAINT fk_detail_penjualan_barang
        FOREIGN KEY (idbarang)
        REFERENCES barang(idbarang)
);

CREATE TABLE retur (
    idretur BIGINT NOT NULL AUTO_INCREMENT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    idpenerimaan BIGINT NOT NULL,
    iduser INT NOT NULL,
    status CHAR(1) NOT NULL DEFAULT 'P',

    PRIMARY KEY (idretur),

    CONSTRAINT fk_retur_penerimaan
        FOREIGN KEY (idpenerimaan)
        REFERENCES penerimaan(idpenerimaan),

    CONSTRAINT fk_retur_user
        FOREIGN KEY (iduser)
        REFERENCES user(iduser)
);

CREATE TABLE detail_retur (
    iddetail_retur INT NOT NULL AUTO_INCREMENT,
    jumlah INT NOT NULL,
    alasan VARCHAR(200) NOT NULL,
    idretur BIGINT NOT NULL,
    iddetail_penerimaan BIGINT NOT NULL,

    PRIMARY KEY (iddetail_retur),

    CONSTRAINT fk_detail_retur_header
        FOREIGN KEY (idretur)
        REFERENCES retur(idretur),

    CONSTRAINT fk_detail_retur_penerimaan
        FOREIGN KEY (iddetail_penerimaan)
        REFERENCES detail_penerimaan(iddetail_penerimaan)
);

