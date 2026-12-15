-- BibliotecAPP v0.2.21 -> v0.2.22 (MySQL 5.7 y MariaDB).
-- Ejecutar UNA sola vez tras respaldar BD; no elimina datos existentes.
ALTER TABLE usuarios
    ADD COLUMN bloqueado_en DATETIME NULL DEFAULT NULL,
    ADD COLUMN eliminado_en DATETIME NULL DEFAULT NULL;
CREATE INDEX idx_usuarios_estado ON usuarios (eliminado_en, bloqueado_en);
