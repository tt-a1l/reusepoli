CREATE DATABASE penggunaanbarangkembali;
USE penggunaanbarangkembali;
CREATE TABLE `tbl_admin` (
    `id_admin` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `email` VARCHAR(200) NOT NULL,
    `password` VARCHAR(255) NOT NULL
);

INSERT INTO `tbl_admin` (`id_admin`, `email`, `password`) 
VALUES (1, 'admin@reusepoli.com', '123');

CREATE TABLE `tbl_barang` (
    `id_barang` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `namabarang` VARCHAR(200) NOT NULL,
    `kategori` VARCHAR(200) NOT NULL,
    `kondisibarang` VARCHAR(200) NOT NULL,
    `statusbarang` VARCHAR(200) NOT NULL,
    `pemilik` VARCHAR(200) NOT NULL,
    `deskripsi` TEXT NOT NULL,
    `foto` VARCHAR(200) NOT NULL
);


CREATE TABLE `tbl_users` (
    `id_user` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `namalengkap` VARCHAR(200) NOT NULL,
    `email` VARCHAR(200) NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `ulangipassword` VARCHAR(255) NOT NULL,
    `nohp` VARCHAR(20) NOT NULL,
    `foto` VARCHAR(200) NOT NULL
);

INSERT INTO `tbl_users` (`id_user`, `namalengkap`, `email`, `password`, `ulangipassword`, `nohp`, `foto`)


CREATE TABLE IF NOT EXISTS `tbl_checkout` (
  `id_checkout` int(11) NOT NULL AUTO_INCREMENT,
  `id_user` int(11) NOT NULL,
  `id_barang` int(11) DEFAULT NULL,
  `namabarang` varchar(200) NOT NULL,
  `pemilik` varchar(200) NOT NULL,
  `waktucheckout` datetime NOT NULL,
  PRIMARY KEY (`id_checkout`),
  KEY `idx_user_waktu` (`id_user`, `waktucheckout`),
  KEY `idx_barang` (`id_barang`),
  CONSTRAINT `fk_checkout_user`
    FOREIGN KEY (`id_user`) REFERENCES `tbl_users` (`id_user`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_checkout_barang`
    FOREIGN KEY (`id_barang`) REFERENCES `tbl_barang` (`id_barang`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;