-- Database schema for the q4 login/registration app.
--
-- Fresh install:   run this whole file.
-- Existing table:  run only the ALTER TABLE statements at the bottom.

CREATE DATABASE IF NOT EXISTS q4
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE q4;

CREATE TABLE IF NOT EXISTS q4t (
    sno        INT UNSIGNED NOT NULL AUTO_INCREMENT,
    username   VARCHAR(30)  NOT NULL,
    fullname   VARCHAR(100) NOT NULL,
    email      VARCHAR(255) NOT NULL,
    phone      VARCHAR(20)  NOT NULL,
    -- Holds a password_hash() result, never a plain-text password.
    -- 255 chars leaves room for future, longer hashing algorithms.
    passwo     VARCHAR(255) NOT NULL,
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (sno),
    -- UNIQUE keys stop duplicate accounts even if two sign-ups race each other.
    UNIQUE KEY uq_q4t_username (username),
    UNIQUE KEY uq_q4t_email (email)
) ENGINE = InnoDB;

-- Upgrading an existing q4t table (uncomment and run once):
-- ALTER TABLE q4t MODIFY passwo VARCHAR(255) NOT NULL;
-- ALTER TABLE q4t ADD UNIQUE KEY uq_q4t_username (username);
-- ALTER TABLE q4t ADD UNIQUE KEY uq_q4t_email (email);
--
-- Note: accounts created before this upgrade stored plain-text passwords,
-- which password_verify() will reject. Delete them and register again:
-- DELETE FROM q4t WHERE passwo NOT LIKE '$2y$%' AND passwo NOT LIKE '$argon2%';
