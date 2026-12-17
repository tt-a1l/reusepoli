-- Sinkronisasi struktur database ReUsePoli (MariaDB / XAMPP).
-- Tidak menghapus tabel atau data. Aman dijalankan berulang.
CREATE DATABASE IF NOT EXISTS penggunaanbarangkembali;
USE penggunaanbarangkembali;

CREATE TABLE IF NOT EXISTS admin (
    id_admin INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(200) NOT NULL,
    password VARCHAR(255) NOT NULL
);
ALTER TABLE admin ADD COLUMN IF NOT EXISTS email VARCHAR(200) NOT NULL DEFAULT '';
ALTER TABLE admin ADD COLUMN IF NOT EXISTS password VARCHAR(255) NOT NULL DEFAULT '';

CREATE TABLE IF NOT EXISTS barang (
    id_barang INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    namabarang VARCHAR(200) NOT NULL,
    kategori VARCHAR(200) NOT NULL,
    kondisibarang VARCHAR(200) NOT NULL,
    statusbarang VARCHAR(200) NOT NULL,
    pemilik VARCHAR(200) NOT NULL,
    deskripsi TEXT NOT NULL,
    foto VARCHAR(200) NOT NULL DEFAULT ''
);
ALTER TABLE barang ADD COLUMN IF NOT EXISTS namabarang VARCHAR(200) NOT NULL DEFAULT '';
ALTER TABLE barang ADD COLUMN IF NOT EXISTS kategori VARCHAR(200) NOT NULL DEFAULT '';
ALTER TABLE barang ADD COLUMN IF NOT EXISTS kondisibarang VARCHAR(200) NOT NULL DEFAULT '';
ALTER TABLE barang ADD COLUMN IF NOT EXISTS statusbarang VARCHAR(200) NOT NULL DEFAULT '';
ALTER TABLE barang ADD COLUMN IF NOT EXISTS pemilik VARCHAR(200) NOT NULL DEFAULT '';
ALTER TABLE barang ADD COLUMN IF NOT EXISTS deskripsi TEXT NOT NULL DEFAULT '';
ALTER TABLE barang ADD COLUMN IF NOT EXISTS foto VARCHAR(200) NOT NULL DEFAULT '';

CREATE TABLE IF NOT EXISTS civitas (
    id_civitas INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    namalengkap VARCHAR(200) NOT NULL,
    email VARCHAR(200) NOT NULL,
    password VARCHAR(255) NOT NULL,
    ulangipassword VARCHAR(255) NOT NULL,
    nohp VARCHAR(20) NOT NULL,
    foto VARCHAR(200) NOT NULL DEFAULT ''
);
ALTER TABLE civitas ADD COLUMN IF NOT EXISTS namalengkap VARCHAR(200) NOT NULL DEFAULT '';
ALTER TABLE civitas ADD COLUMN IF NOT EXISTS email VARCHAR(200) NOT NULL DEFAULT '';
ALTER TABLE civitas ADD COLUMN IF NOT EXISTS password VARCHAR(255) NOT NULL DEFAULT '';
ALTER TABLE civitas ADD COLUMN IF NOT EXISTS ulangipassword VARCHAR(255) NOT NULL DEFAULT '';
ALTER TABLE civitas ADD COLUMN IF NOT EXISTS nohp VARCHAR(20) NOT NULL DEFAULT '';
ALTER TABLE civitas ADD COLUMN IF NOT EXISTS foto VARCHAR(200) NOT NULL DEFAULT '';

CREATE TABLE IF NOT EXISTS checkout (
    id_checkout INT(11) NOT NULL AUTO_INCREMENT,
    id_user INT(11) NOT NULL,
    id_barang INT(11) DEFAULT NULL,
    namabarang VARCHAR(200) NOT NULL,
    pemilik VARCHAR(200) NOT NULL,
    waktucheckout DATETIME NOT NULL,
    dikonfirmasi_at DATETIME DEFAULT NULL,
    PRIMARY KEY (id_checkout),
    KEY idx_user_waktu (id_user, waktucheckout),
    KEY idx_barang (id_barang),
    CONSTRAINT fk_checkout_user
        FOREIGN KEY (id_user) REFERENCES civitas (id_civitas)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_checkout_barang
        FOREIGN KEY (id_barang) REFERENCES barang (id_barang)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
ALTER TABLE checkout CHANGE COLUMN IF EXISTS id_civitas id_user INT(11) NOT NULL;
ALTER TABLE checkout ADD COLUMN IF NOT EXISTS id_user INT(11) NOT NULL DEFAULT 0;
ALTER TABLE checkout ADD COLUMN IF NOT EXISTS id_barang INT(11) DEFAULT NULL;
ALTER TABLE checkout ADD COLUMN IF NOT EXISTS namabarang VARCHAR(200) NOT NULL DEFAULT '';
ALTER TABLE checkout ADD COLUMN IF NOT EXISTS pemilik VARCHAR(200) NOT NULL DEFAULT '';
ALTER TABLE checkout ADD COLUMN IF NOT EXISTS waktucheckout DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;
ALTER TABLE checkout ADD COLUMN IF NOT EXISTS dikonfirmasi_at DATETIME DEFAULT NULL;

CREATE TABLE IF NOT EXISTS password_reset (
    id_reset INT(11) NOT NULL AUTO_INCREMENT,
    id_civitas INT(11) NOT NULL,
    token_hash VARCHAR(64) NOT NULL,
    berakhir_pada DATETIME NOT NULL,
    digunakan_pada DATETIME DEFAULT NULL,
    dibuat_pada DATETIME NOT NULL,
    PRIMARY KEY (id_reset),
    UNIQUE KEY uq_token_hash (token_hash),
    KEY idx_user_expires (id_civitas, berakhir_pada),
    CONSTRAINT fk_password_reset_user
        FOREIGN KEY (id_civitas) REFERENCES civitas (id_civitas)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
ALTER TABLE password_reset ADD COLUMN IF NOT EXISTS id_civitas INT(11) NOT NULL DEFAULT 0;
ALTER TABLE password_reset ADD COLUMN IF NOT EXISTS token_hash VARCHAR(64) NOT NULL DEFAULT '';
ALTER TABLE password_reset ADD COLUMN IF NOT EXISTS berakhir_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;
ALTER TABLE password_reset ADD COLUMN IF NOT EXISTS digunakan_pada DATETIME DEFAULT NULL;
ALTER TABLE password_reset ADD COLUMN IF NOT EXISTS dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;
ALTER TABLE password_reset ADD UNIQUE KEY IF NOT EXISTS uq_token_hash (token_hash);

CREATE TABLE IF NOT EXISTS notifikasi (
    id_notifikasi INT(11) NOT NULL AUTO_INCREMENT,
    id_user       INT(11) NOT NULL,
    tipe          VARCHAR(30)  NOT NULL,
    judul         VARCHAR(120) NOT NULL,
    pesan         VARCHAR(300) NOT NULL,
    tautan        VARCHAR(200) DEFAULT NULL,
    dedupe_key    VARCHAR(120) NOT NULL,
    dibaca_at     DATETIME DEFAULT NULL,
    dibuat_at     DATETIME NOT NULL,
    PRIMARY KEY (id_notifikasi),
    UNIQUE KEY uq_notif_dedupe (dedupe_key),
    KEY idx_notif_user (id_user, id_notifikasi),
    KEY idx_notif_unread (id_user, dibaca_at),
    CONSTRAINT fk_notif_user
        FOREIGN KEY (id_user) REFERENCES civitas (id_civitas)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
ALTER TABLE notifikasi CHANGE COLUMN IF EXISTS id_civitas id_user INT(11) NOT NULL;
ALTER TABLE notifikasi ADD COLUMN IF NOT EXISTS id_user INT(11) NOT NULL DEFAULT 0;
ALTER TABLE notifikasi ADD COLUMN IF NOT EXISTS tipe VARCHAR(30) NOT NULL DEFAULT '';
ALTER TABLE notifikasi ADD COLUMN IF NOT EXISTS judul VARCHAR(120) NOT NULL DEFAULT '';
ALTER TABLE notifikasi ADD COLUMN IF NOT EXISTS pesan VARCHAR(300) NOT NULL DEFAULT '';
ALTER TABLE notifikasi ADD COLUMN IF NOT EXISTS tautan VARCHAR(200) DEFAULT NULL;
ALTER TABLE notifikasi ADD COLUMN IF NOT EXISTS dedupe_key VARCHAR(120) NOT NULL DEFAULT '';
ALTER TABLE notifikasi ADD COLUMN IF NOT EXISTS dibaca_at DATETIME DEFAULT NULL;
ALTER TABLE notifikasi ADD COLUMN IF NOT EXISTS dibuat_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;
ALTER TABLE notifikasi ADD UNIQUE KEY IF NOT EXISTS uq_notif_dedupe (dedupe_key);

-- foto boleh kosong saat registrasi (penting jika MariaDB memakai strict mode)
ALTER TABLE civitas MODIFY foto VARCHAR(200) NOT NULL DEFAULT '';

-- akun admin bawaan (dilewati jika id 1 sudah ada)
INSERT IGNORE INTO admin (id_admin, email, password) VALUES (1, 'admin@reusepoli.com', '123');
