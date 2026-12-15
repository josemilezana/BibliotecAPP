-- Biblioteca v0.2: aplicar UNA sola vez sobre la base de datos de v0.1.
-- ANTES: exportar copia de seguridad completa. Conserva registros y préstamos.
-- No crea/elimina la base; seleccionar expresamente la base correspondiente.
-- Seleccionar previamente la base de datos de esta instancia (sin USE fijo).

ALTER TABLE ejemplares
  ADD COLUMN propietario_usuario_id BIGINT UNSIGNED NULL AFTER edicion_id,
  ADD COLUMN registrado_por_usuario_id BIGINT UNSIGNED NULL AFTER propietario_usuario_id;

-- Atribuir ejemplares históricos al creador de su biblioteca original.
UPDATE ejemplares e JOIN bibliotecas b ON b.id=e.biblioteca_id
SET e.propietario_usuario_id=b.propietario_id,
    e.registrado_por_usuario_id=b.propietario_id
WHERE e.propietario_usuario_id IS NULL OR e.registrado_por_usuario_id IS NULL;

ALTER TABLE ejemplares
  MODIFY propietario_usuario_id BIGINT UNSIGNED NOT NULL,
  MODIFY registrado_por_usuario_id BIGINT UNSIGNED NOT NULL,
  ADD KEY idx_ej_propietario (biblioteca_id, propietario_usuario_id),
  ADD CONSTRAINT fk_ej_propietario_usuario FOREIGN KEY (propietario_usuario_id) REFERENCES usuarios(id),
  ADD CONSTRAINT fk_ej_registrado_por FOREIGN KEY (registrado_por_usuario_id) REFERENCES usuarios(id);

CREATE TABLE IF NOT EXISTS biblioteca_invitaciones (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 biblioteca_id BIGINT UNSIGNED NOT NULL,
 token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 creado_por BIGINT UNSIGNED NOT NULL,
 creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 expira_en DATETIME NOT NULL,
 usado_por BIGINT UNSIGNED NULL,
 usado_en DATETIME NULL,
 UNIQUE KEY uq_inv_token (token_hash),
 KEY idx_inv_biblioteca (biblioteca_id, expira_en),
 CONSTRAINT fk_inv_biblioteca FOREIGN KEY (biblioteca_id) REFERENCES bibliotecas(id) ON DELETE CASCADE,
 CONSTRAINT fk_inv_creador FOREIGN KEY (creado_por) REFERENCES usuarios(id),
 CONSTRAINT fk_inv_usado FOREIGN KEY (usado_por) REFERENCES usuarios(id)
) ENGINE=InnoDB;

-- Correcciones de metadatos por biblioteca: jamás alteran fichas de otras bibliotecas.
CREATE TABLE IF NOT EXISTS biblioteca_fichas (
 biblioteca_id BIGINT UNSIGNED NOT NULL,
 edicion_id BIGINT UNSIGNED NOT NULL,
 titulo VARCHAR(350) NOT NULL,
 autores_texto VARCHAR(500) NULL,
 descripcion TEXT NULL,
 editorial VARCHAR(250) NULL,
 anio_publicacion VARCHAR(40) NULL,
 modificado_por BIGINT UNSIGNED NOT NULL,
 actualizado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY (biblioteca_id, edicion_id),
 CONSTRAINT fk_ficha_biblioteca FOREIGN KEY (biblioteca_id) REFERENCES bibliotecas(id) ON DELETE CASCADE,
 CONSTRAINT fk_ficha_edicion FOREIGN KEY (edicion_id) REFERENCES ediciones(id),
 CONSTRAINT fk_ficha_usuario FOREIGN KEY (modificado_por) REFERENCES usuarios(id)
) ENGINE=InnoDB;
