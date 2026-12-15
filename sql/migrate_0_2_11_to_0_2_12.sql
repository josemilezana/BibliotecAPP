-- Biblioteca v0.2.11 -> v0.2.12 (MySQL 5.7+). Ejecutar UNA sola vez tras copia de seguridad.
-- Clasificación por biblioteca + edición; los libros existentes quedan sin clasificar.
-- No altera, elimina ni reubica ejemplares o préstamos.
-- Seleccionar previamente la base de datos de esta instancia (sin USE fijo).
ALTER TABLE biblioteca_fichas
  ADD COLUMN genero ENUM('novela','ensayo','poesia','comic','otro') NULL DEFAULT NULL AFTER paginas;
