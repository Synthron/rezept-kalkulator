-- 003_add_username_status.sql
-- Erweitert die users-Tabelle um Username, Freischalt-Status und Admin-Flag.
-- Bestehende Nutzer werden als 'active' übernommen; ihr Username wird nachträglich
-- über phpMyAdmin vergeben (die Spalte bleibt dafür zunächst NULL-fähig).

ALTER TABLE users
    ADD COLUMN username VARCHAR(255) NULL AFTER id,
    ADD COLUMN status ENUM('pending','active') NOT NULL DEFAULT 'active' AFTER password_hash,
    ADD COLUMN is_admin TINYINT(1) NOT NULL DEFAULT 0 AFTER status,
    ADD UNIQUE KEY uq_users_username (username);
