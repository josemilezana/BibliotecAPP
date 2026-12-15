-- Biblioteca v0.2.13: caché pública de valoraciones por edición, compartida entre bibliotecas.
-- Ejecutar UNA SOLA VEZ sobre la base de datos biblioteca después de respaldarla.
CREATE TABLE IF NOT EXISTS valoraciones_externas (
    edicion_id BIGINT UNSIGNED NOT NULL,
    fuente ENUM('googlebooks','openlibrary') NOT NULL,
    puntuacion DECIMAL(3,2) NULL,
    votos INT UNSIGNED NULL,
    estado ENUM('ok','sin_datos','error') NOT NULL DEFAULT 'sin_datos',
    referencia VARCHAR(100) NULL,
    consultado_en DATETIME NOT NULL,
    PRIMARY KEY (edicion_id,fuente),
    KEY idx_valoracion_consulta (consultado_en),
    CONSTRAINT fk_valoraciones_edicion FOREIGN KEY (edicion_id) REFERENCES ediciones(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
