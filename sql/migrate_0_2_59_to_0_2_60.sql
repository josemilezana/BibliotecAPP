-- BibliotecAPP v0.2.60: baja lógica de bibliotecas. Ejecutar una sola vez tras respaldo SQL.
ALTER TABLE bibliotecas ADD COLUMN eliminado_en TIMESTAMP NULL DEFAULT NULL;
