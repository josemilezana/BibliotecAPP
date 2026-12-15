-- Migración v0.2.6 -> v0.2.7. Ejecutar SOLO UNA VEZ tras respaldo.
-- No destruye ni altera valores actuales. MySQL 5.7+.
-- Seleccionar previamente la base de datos de esta instancia (sin USE fijo).
ALTER TABLE ediciones ADD COLUMN paginas INT UNSIGNED NULL AFTER anio_publicacion;
ALTER TABLE biblioteca_fichas ADD COLUMN paginas INT UNSIGNED NULL AFTER anio_publicacion;
