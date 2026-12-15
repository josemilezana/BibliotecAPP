-- BibliotecAPP v0.2.27: buzón privado y conversaciones de solicitudes (MySQL 5.7).
-- Ejecutar UNA vez, después de migrar a v0.2.26 y con copia de seguridad.
-- No usa USE/CREATE DATABASE ni altera ejemplares, usuarios o préstamos.
CREATE TABLE IF NOT EXISTS comunidad_conversaciones (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 comunidad_id BIGINT UNSIGNED NOT NULL,
 ejemplar_id BIGINT UNSIGNED NOT NULL,
 solicitante_id BIGINT UNSIGNED NOT NULL,
 propietario_id BIGINT UNSIGNED NOT NULL,
 creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 actualizado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_conversacion_ejemplar (comunidad_id,ejemplar_id,solicitante_id,propietario_id),
 KEY idx_cc_solicitante (solicitante_id,actualizado_en),
 KEY idx_cc_propietario (propietario_id,actualizado_en),
 CONSTRAINT fk_cc_comunidad FOREIGN KEY (comunidad_id) REFERENCES comunidades(id) ON DELETE CASCADE,
 CONSTRAINT fk_cc_ejemplar FOREIGN KEY (ejemplar_id) REFERENCES ejemplares(id) ON DELETE CASCADE,
 CONSTRAINT fk_cc_solicitante FOREIGN KEY (solicitante_id) REFERENCES usuarios(id),
 CONSTRAINT fk_cc_propietario FOREIGN KEY (propietario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS comunidad_mensajes (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 conversacion_id BIGINT UNSIGNED NOT NULL,
 autor_id BIGINT UNSIGNED NOT NULL,
 mensaje TEXT NOT NULL,
 enviado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 leido_en DATETIME NULL,
 KEY idx_cm_conversacion (conversacion_id,id),
 KEY idx_cm_autor_fecha (autor_id,enviado_en),
 CONSTRAINT fk_cm_conversacion FOREIGN KEY (conversacion_id) REFERENCES comunidad_conversaciones(id) ON DELETE CASCADE,
 CONSTRAINT fk_cm_autor FOREIGN KEY (autor_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
