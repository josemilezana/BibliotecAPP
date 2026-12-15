-- BibliotecAPP v0.2.26 · Comunidades federadas (MySQL 5.7+)
-- Ejecutar SOLO UNA VEZ en la base de datos seleccionada en phpMyAdmin.
-- No usa USE, CREATE DATABASE ni modifica tablas existentes.
CREATE TABLE IF NOT EXISTS comunidades (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 nombre VARCHAR(150) NOT NULL,
 descripcion VARCHAR(500) NULL,
 administrador_id BIGINT UNSIGNED NOT NULL,
 creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_com_administrador (administrador_id),
 CONSTRAINT fk_com_admin FOREIGN KEY (administrador_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS comunidad_bibliotecas (
 comunidad_id BIGINT UNSIGNED NOT NULL,
 biblioteca_id BIGINT UNSIGNED NOT NULL,
 usuario_id BIGINT UNSIGNED NOT NULL,
 unido_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (comunidad_id,biblioteca_id),
 UNIQUE KEY uq_com_usuario (comunidad_id,usuario_id),
 KEY idx_cb_biblioteca (biblioteca_id),
 KEY idx_cb_usuario (usuario_id),
 CONSTRAINT fk_cb_com FOREIGN KEY (comunidad_id) REFERENCES comunidades(id) ON DELETE CASCADE,
 CONSTRAINT fk_cb_bib FOREIGN KEY (biblioteca_id) REFERENCES bibliotecas(id) ON DELETE CASCADE,
 CONSTRAINT fk_cb_user FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS comunidad_invitaciones (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 comunidad_id BIGINT UNSIGNED NOT NULL,
 token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 creado_por BIGINT UNSIGNED NOT NULL,
 creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 expira_en DATETIME NOT NULL,
 usado_por BIGINT UNSIGNED NULL,
 usado_en DATETIME NULL,
 UNIQUE KEY uq_ci_token (token_hash),
 KEY idx_ci_comunidad (comunidad_id,expira_en),
 CONSTRAINT fk_ci_com FOREIGN KEY (comunidad_id) REFERENCES comunidades(id) ON DELETE CASCADE,
 CONSTRAINT fk_ci_creador FOREIGN KEY (creado_por) REFERENCES usuarios(id),
 CONSTRAINT fk_ci_usado FOREIGN KEY (usado_por) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS comunidad_ejemplares (
 comunidad_id BIGINT UNSIGNED NOT NULL,
 ejemplar_id BIGINT UNSIGNED NOT NULL,
 compartido_por BIGINT UNSIGNED NOT NULL,
 compartido_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (comunidad_id,ejemplar_id),
 KEY idx_ce_ejemplar (ejemplar_id),
 CONSTRAINT fk_ce_com FOREIGN KEY (comunidad_id) REFERENCES comunidades(id) ON DELETE CASCADE,
 CONSTRAINT fk_ce_ej FOREIGN KEY (ejemplar_id) REFERENCES ejemplares(id) ON DELETE CASCADE,
 CONSTRAINT fk_ce_usuario FOREIGN KEY (compartido_por) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
