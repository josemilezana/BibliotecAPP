-- BibliotecAPP v0.2.47: comunidad GLOBAL; MySQL 5.7 / MariaDB.
-- RESPALDAR la base de datos antes de aplicar. Ejecutar UNA sola vez.
-- También se puede aplicar directamente desde v0.2.45 (no requiere la migración de amistades).
-- Todos los ejemplares actuales pasan a ser compartidos por defecto. No se publican notas,
-- ubicación ni destinatarios de préstamos. Después cada propietario puede descompartir.
ALTER TABLE ejemplares ADD COLUMN compartido_global TINYINT(1) NOT NULL DEFAULT 1;
CREATE INDEX idx_ej_global ON ejemplares (compartido_global,eliminado_en,edicion_id);

CREATE TABLE IF NOT EXISTS global_conversaciones (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  ejemplar_id BIGINT UNSIGNED NOT NULL,
  solicitante_id BIGINT UNSIGNED NOT NULL,
  propietario_id BIGINT UNSIGNED NOT NULL,
  creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_global_hilo (ejemplar_id,solicitante_id,propietario_id),
  KEY idx_global_solicitante (solicitante_id,actualizado_en),
  KEY idx_global_propietario (propietario_id,actualizado_en),
  CONSTRAINT fk_glob_ejemplar FOREIGN KEY (ejemplar_id) REFERENCES ejemplares(id),
  CONSTRAINT fk_glob_solicitante FOREIGN KEY (solicitante_id) REFERENCES usuarios(id),
  CONSTRAINT fk_glob_propietario FOREIGN KEY (propietario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS global_mensajes (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  conversacion_id BIGINT UNSIGNED NOT NULL,
  autor_id BIGINT UNSIGNED NOT NULL,
  mensaje TEXT NOT NULL,
  enviado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  leido_en DATETIME NULL,
  KEY idx_global_mensaje_conv (conversacion_id,id),
  KEY idx_global_mensaje_autor (autor_id,enviado_en),
  CONSTRAINT fk_global_msg_conv FOREIGN KEY (conversacion_id) REFERENCES global_conversaciones(id) ON DELETE CASCADE,
  CONSTRAINT fk_global_msg_author FOREIGN KEY (autor_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS global_avisos_email (
  conversacion_id BIGINT UNSIGNED NOT NULL,
  usuario_id BIGINT UNSIGNED NOT NULL,
  ultimo_envio DATETIME NOT NULL,
  PRIMARY KEY (conversacion_id,usuario_id),
  CONSTRAINT fk_global_aviso_conv FOREIGN KEY (conversacion_id) REFERENCES global_conversaciones(id) ON DELETE CASCADE,
  CONSTRAINT fk_global_aviso_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- Las tablas antiguas de amistades/comunidades se CONSERVAN para no perder datos
-- ni mensajes previos. Ya no se utilizan para compartir nuevos libros.
