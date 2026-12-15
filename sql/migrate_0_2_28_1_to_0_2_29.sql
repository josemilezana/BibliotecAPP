-- BibliotecAPP 0.2.29 · Ejecutar una sola vez, tras 0.2.27, con respaldo previo.
-- Ejecutar en la base ya seleccionada (sin USE/CREATE DATABASE).
-- Por privacidad, todas las preferencias comienzan DESACTIVADAS.
ALTER TABLE usuarios ADD COLUMN avisos_email_mensajes TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE comunidad_ejemplares ADD COLUMN mostrar_notas TINYINT(1) NOT NULL DEFAULT 0;
CREATE TABLE IF NOT EXISTS comunidad_avisos_email (
 conversacion_id BIGINT UNSIGNED NOT NULL,
 usuario_id BIGINT UNSIGNED NOT NULL,
 ultimo_envio DATETIME NOT NULL,
 PRIMARY KEY(conversacion_id,usuario_id),
 CONSTRAINT fk_cae_conversacion FOREIGN KEY(conversacion_id) REFERENCES comunidad_conversaciones(id) ON DELETE CASCADE,
 CONSTRAINT fk_cae_usuario FOREIGN KEY(usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
