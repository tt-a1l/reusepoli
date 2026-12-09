CREATE DATABASE IF NOT EXISTS penggunaanbarangkembali;
USE penggunaanbarangkembali;

-- TABEL ADMIN
CREATE TABLE IF NOT EXISTS tbl_admin (
    id_admin INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(200) NOT NULL,
    password VARCHAR(255) NOT NULL
);

INSERT INTO tbl_admin (id_admin, email, password)
VALUES (1, 'admin@reusepoli.com', '123');

-- TABEL BARANG
CREATE TABLE IF NOT EXISTS tbl_barang (
    id_barang INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    namabarang VARCHAR(200) NOT NULL,
    kategori VARCHAR(200) NOT NULL,
    kondisibarang VARCHAR(200) NOT NULL,
    statusbarang VARCHAR(200) NOT NULL,
    pemilik VARCHAR(200) NOT NULL,
    deskripsi TEXT NOT NULL,
    foto VARCHAR(200) NOT NULL
);

-- TABEL USERS
CREATE TABLE IF NOT EXISTS tbl_users (
    id_user INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    namalengkap VARCHAR(200) NOT NULL,
    email VARCHAR(200) NOT NULL,
    password VARCHAR(255) NOT NULL,
    ulangipassword VARCHAR(255) NOT NULL,
    nohp VARCHAR(20) NOT NULL,
    foto VARCHAR(200) NOT NULL
);

-- TABEL CHECKOUT
CREATE TABLE IF NOT EXISTS tbl_checkout (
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
        FOREIGN KEY (id_user) REFERENCES tbl_users (id_user)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_checkout_barang
        FOREIGN KEY (id_barang) REFERENCES tbl_barang (id_barang)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- TABEL PASSWORD RESETS
CREATE TABLE IF NOT EXISTS tbl_password_resets (
    id_reset INT(11) NOT NULL AUTO_INCREMENT,
    id_user INT(11) NOT NULL,
    token_hash VARCHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    used_at DATETIME DEFAULT NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id_reset),
    UNIQUE KEY uq_token_hash (token_hash),
    KEY idx_user_expires (id_user, expires_at),
    CONSTRAINT fk_password_reset_user
        FOREIGN KEY (id_user) REFERENCES tbl_users (id_user)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- TABEL NOTIFIKASI (flyout notification)
CREATE TABLE IF NOT EXISTS tbl_notifikasi (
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
        FOREIGN KEY (id_user) REFERENCES tbl_users (id_user)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;