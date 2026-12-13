
-- 1. ROLE
INSERT INTO role (idrole, nama_role) VALUES
(1, 'Administrator'),
(2, 'Kasir'),
(3, 'Staf Gudang'),
(4, 'Supervisor'),
(5, 'Manajer');

-- 2. SATUAN
INSERT INTO satuan (idsatuan, nama_satuan, status) VALUES
(1, 'Pcs',   1),
(2, 'Botol', 1),
(3, 'Tube',  1),
(4, 'Jar',   1),
(5, 'Box',   1),
(6, 'Pack',  1),
(7, 'Set',   1);

-- 3. USER (password teks biasa, hanya untuk data uji)
INSERT INTO user (iduser, username, password, idrole) VALUES
(1, 'admin',  'admin123',  1),
(2, 'kasir',  'kasir123',  2),
(3, 'gudang', 'gudang123', 3);

-- 4. MARGIN PENJUALAN (10 = 10%), satu-satunya yang aktif
INSERT INTO margin_penjualan (idmargin_penjualan, persen, status, iduser) VALUES
(1, 10, 1, 1);

-- 5. VENDOR
-- badan_hukum: P=PT, C=CV, U=UD, N=Non badan hukum
-- status: A=aktif, N=nonaktif
INSERT INTO vendor (idvendor, nama_vendor, badan_hukum, status) VALUES
(1, 'PT Kosmetika Nusantara Jaya', 'P', 'A'),
(2, 'PT Cantik Sejahtera Abadi',   'P', 'A'),
(3, 'CV Mitra Kecantikan',         'C', 'A'),
(4, 'UD Sinar Beauty',             'U', 'A'),
(5, 'Toko Grosir Rina Kosmetik',   'N', 'A'),
(6, 'CV Pesona Lama',              'C', 'N');   -- nonaktif, untuk uji validasi

-- 6. BARANG
-- jenis: S=skincare, M=make-up, B=body care, H=hair care, L=lainnya
-- harga = 0, diisi oleh trg_stok_penerimaan setelah penerimaan pertama
INSERT INTO barang (idbarang, jenis, nama, idsatuan, status, harga) VALUES
(1,  'S', 'Facial Wash Tea Tree 100ml', 2, 1, 0),
(2,  'S', 'Serum Vitamin C 30ml',       2, 1, 0),
(3,  'S', 'Moisturizer Gel 50g',        4, 1, 0),
(4,  'S', 'Sunscreen SPF50 40ml',       3, 1, 0),
(5,  'M', 'Lipstik Matte Rose',         1, 1, 0),
(6,  'M', 'Bedak Padat Natural',        1, 1, 0),
(7,  'M', 'Maskara Waterproof',         1, 1, 0),
(8,  'B', 'Body Lotion Aloe 200ml',     2, 1, 0),
(9,  'H', 'Shampoo Anti Ketombe 170ml', 2, 1, 0),
(10, 'L', 'Paket Hampers Kosmetik',     7, 1, 0),
(11, 'M', 'Eyeshadow Palette Lama',     1, 0, 0);   -- nonaktif, untuk uji validasi

