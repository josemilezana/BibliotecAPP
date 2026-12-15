-- Biblioteca v0.2.1 -> v0.2.2 (MySQL 5.7)
-- EJECUTAR SOLO UNA VEZ, con MAMP detenido para nuevas escrituras
-- y después de crear copia de seguridad de la base de datos.
-- Preserva todos los valores antiguos y añade "bne" al final del ENUM.
-- No elimina tablas, ejemplares, préstamos ni usuarios.
-- Seleccionar previamente la base de datos de esta instancia (sin USE fijo).
ALTER TABLE ediciones
    MODIFY COLUMN fuente ENUM('openlibrary','googlebooks','manual','bne')
    NOT NULL DEFAULT 'manual';
