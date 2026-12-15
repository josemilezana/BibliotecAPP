-- BibliotecAPP v0.2.46 · Amistades. Ejecutar UNA sola vez sobre la BD existente.
-- MySQL 5.7+ / MariaDB · Sin recrear tablas ni alterar datos de las comunidades previas.
-- Hacer copia de seguridad de producción ANTES de ejecutar.
CREATE TABLE IF NOT EXISTS amistades (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 usuario_a_id BIGINT UNSIGNED NOT NULL,
 usuario_b_id BIGINT UNSIGNED NOT NULL,
 solicitante_id BIGINT UNSIGNED NOT NULL,
 estado ENUM('pendiente','aceptada','rechazada','cancelada') NOT NULL DEFAULT 'pendiente',
 creada_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 actualizada_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_amistad_par (usuario_a_id,usuario_b_id),
 KEY idx_amistades_b_estado (usuario_b_id,estado),
 KEY idx_amistades_solicitante (solicitante_id,estado),
 CONSTRAINT fk_amistad_a FOREIGN KEY (usuario_a_id) REFERENCES usuarios(id) ON DELETE CASCADE,
 CONSTRAINT fk_amistad_b FOREIGN KEY (usuario_b_id) REFERENCES usuarios(id) ON DELETE CASCADE,
 CONSTRAINT fk_amistad_solicitante FOREIGN KEY (solicitante_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- El backend siempre guarda usuario_a_id < usuario_b_id.

-- Los perfiles existentes NO aparecen en búsquedas hasta que lo autoricen desde Amigos.
ALTER TABLE usuarios ADD COLUMN amigos_visible TINYINT(1) NOT NULL DEFAULT 0;
