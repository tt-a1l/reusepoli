-- Migrasi tambahan fitur Lupa Password untuk database ReUsePoli yang sudah ada
USE penggunaanbarangkembali;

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
