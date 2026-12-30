-- Bussinessmen.lk Google OAuth migration.
-- Select bussinessmen_db in phpMyAdmin before importing this file.
-- Existing tables and user data are preserved.

ALTER TABLE users
    ADD COLUMN google_sub VARCHAR(255) NULL DEFAULT NULL AFTER email,
    ADD UNIQUE KEY uq_users_google_sub (google_sub);
