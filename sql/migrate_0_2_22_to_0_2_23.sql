-- BibliotecAPP v0.2.22 -> v0.2.23. MySQL 5.7; ejecutar UNA vez tras backup.
-- Exclusivamente aditiva: NO borra libros, usuarios, ejemplares ni categorías actuales.
-- Seleccionar previamente la base de datos de esta instancia (sin USE fijo).
CREATE TABLE biblioteca_generos (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 biblioteca_id BIGINT UNSIGNED NOT NULL,
 nombre VARCHAR(60) NOT NULL,
 color CHAR(7) NOT NULL DEFAULT '#527968',
 es_predeterminado TINYINT(1) NOT NULL DEFAULT 0,
 creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (id),
 UNIQUE KEY uq_genero_biblioteca_nombre (biblioteca_id,nombre),
 UNIQUE KEY uq_genero_biblioteca_id (biblioteca_id,id),
 CONSTRAINT fk_generos_biblioteca FOREIGN KEY (biblioteca_id) REFERENCES bibliotecas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE biblioteca_ficha_generos (
 biblioteca_id BIGINT UNSIGNED NOT NULL,
 edicion_id BIGINT UNSIGNED NOT NULL,
 genero_id BIGINT UNSIGNED NOT NULL,
 posicion TINYINT UNSIGNED NOT NULL DEFAULT 1,
 PRIMARY KEY (biblioteca_id,edicion_id,genero_id),
 KEY idx_bfg_genero (biblioteca_id,genero_id,edicion_id),
 CONSTRAINT fk_bfg_biblioteca FOREIGN KEY (biblioteca_id) REFERENCES bibliotecas(id) ON DELETE CASCADE,
 CONSTRAINT fk_bfg_edicion FOREIGN KEY (edicion_id) REFERENCES ediciones(id),
 CONSTRAINT fk_bfg_genero FOREIGN KEY (biblioteca_id,genero_id) REFERENCES biblioteca_generos(biblioteca_id,id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE valoraciones_usuario (
 biblioteca_id BIGINT UNSIGNED NOT NULL,
 edicion_id BIGINT UNSIGNED NOT NULL,
 usuario_id BIGINT UNSIGNED NOT NULL,
 puntuacion DECIMAL(2,1) NOT NULL,
 modificado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY (biblioteca_id,edicion_id,usuario_id),
 CONSTRAINT fk_vu_biblioteca FOREIGN KEY (biblioteca_id) REFERENCES bibliotecas(id) ON DELETE CASCADE,
 CONSTRAINT fk_vu_edicion FOREIGN KEY (edicion_id) REFERENCES ediciones(id),
 CONSTRAINT fk_vu_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Crear los cinco géneros iniciales para TODAS las bibliotecas preexistentes.
INSERT IGNORE INTO biblioteca_generos (biblioteca_id,nombre,color,es_predeterminado)
SELECT b.id,g.nombre,g.color,1 FROM bibliotecas b CROSS JOIN (
 SELECT 'Novela' AS nombre,'#387F5A' AS color UNION ALL
 SELECT 'Ensayo','#5273AE' UNION ALL
 SELECT 'Poesía','#9A5AA8' UNION ALL
 SELECT 'Cómic','#C37B33' UNION ALL
 SELECT 'Otro','#697781'
) g;

-- Migrar las clasificaciones originales preservando el resto de la ficha.
INSERT IGNORE INTO biblioteca_ficha_generos (biblioteca_id,edicion_id,genero_id,posicion)
SELECT f.biblioteca_id,f.edicion_id,g.id,1
FROM biblioteca_fichas f JOIN biblioteca_generos g ON g.biblioteca_id=f.biblioteca_id
AND g.nombre = CASE f.genero WHEN 'novela' THEN 'Novela' WHEN 'ensayo' THEN 'Ensayo'
 WHEN 'poesia' THEN 'Poesía' WHEN 'comic' THEN 'Cómic' WHEN 'otro' THEN 'Otro' ELSE '' END
WHERE f.genero IS NOT NULL;
