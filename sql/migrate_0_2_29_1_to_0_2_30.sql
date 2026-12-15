-- BibliotecAPP 0.2.29.1 -> 0.2.30 (MySQL 5.7 / MariaDB)
-- Aplicar UNA SOLA VEZ sobre la base seleccionada tras backup.
-- No hace USE, CREATE DATABASE, DROP ni altera registros antiguos.
ALTER TABLE usuarios ADD COLUMN avatar_archivo VARCHAR(90) NULL DEFAULT NULL;
ALTER TABLE usuarios ADD COLUMN session_version INT UNSIGNED NOT NULL DEFAULT 1;
