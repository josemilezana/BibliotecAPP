-- BibliotecAPP 0.2.53 · Ejecutar UNA sola vez tras respaldo de MySQL local.
-- El campo NULL distingue a quienes aún no han abierto la aplicación tras activar la función.
-- No se altera ningún libro ni se cambian los permisos o la visibilidad global.
ALTER TABLE usuarios
 ADD COLUMN ultimo_ejemplar_comunidad_visto_id BIGINT UNSIGNED NULL DEFAULT NULL;
