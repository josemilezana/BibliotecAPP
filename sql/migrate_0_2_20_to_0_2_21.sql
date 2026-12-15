-- BibliotecAPP v0.2.20 -> v0.2.21 (MySQL 5.7).
-- EJECUTAR UNA SOLA VEZ después de respaldo de producción.
-- No elimina ni cambia usuarios, miembros, libros, préstamos o invitaciones anteriores.
ALTER TABLE usuarios ADD COLUMN email_verificado_en DATETIME NULL DEFAULT NULL;
-- Las cuentas anteriores ya estaban habilitadas: mantener su acceso intacto.
UPDATE usuarios SET email_verificado_en = NOW() WHERE email_verificado_en IS NULL;

CREATE TABLE app_invitaciones_registro (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 email VARCHAR(190) NOT NULL,
 token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 creado_por BIGINT UNSIGNED NOT NULL,
 creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 expira_en DATETIME NOT NULL,
 usado_por BIGINT UNSIGNED DEFAULT NULL,
 usado_en DATETIME DEFAULT NULL,
 UNIQUE KEY uq_air_token (token_hash),
 KEY idx_air_email (email,expira_en),
 CONSTRAINT fk_air_creador FOREIGN KEY (creado_por) REFERENCES usuarios(id),
 CONSTRAINT fk_air_usado FOREIGN KEY (usado_por) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE email_verificaciones (
 usuario_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
 codigo_hash VARCHAR(255) NOT NULL,
 expira_en DATETIME NOT NULL,
 intentos TINYINT UNSIGNED NOT NULL DEFAULT 0,
 ultimo_envio DATETIME NOT NULL,
 envios_ventana SMALLINT UNSIGNED NOT NULL DEFAULT 1,
 ventana_inicio DATETIME NOT NULL,
 CONSTRAINT fk_ev_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
