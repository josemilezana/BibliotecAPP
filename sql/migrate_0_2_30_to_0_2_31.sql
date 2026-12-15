-- BibliotecAPP v0.2.30 -> v0.2.31, MySQL 5.7.
-- EJECUTAR UNA VEZ, con backup, sobre la base ya seleccionada. Sin USE/CREATE DATABASE.
-- Nota: se activan los avisos de mensajes en todas las cuentas activas, incluso si
-- habían desactivado la opción anteriormente. Podrán desactivarla desde Mi cuenta.
ALTER TABLE usuarios MODIFY COLUMN avisos_email_mensajes TINYINT(1) NOT NULL DEFAULT 1;
UPDATE usuarios SET avisos_email_mensajes=1 WHERE eliminado_en IS NULL;
-- Solo se utilizará como boletín operativo de versiones, sin publicidad.
ALTER TABLE usuarios ADD COLUMN newsletter_actualizaciones TINYINT(1) NOT NULL DEFAULT 1;
ALTER TABLE usuarios ADD COLUMN newsletter_token_hash CHAR(64) NULL DEFAULT NULL;
CREATE TABLE IF NOT EXISTS newsletter_envios (
 version VARCHAR(30) NOT NULL,
 usuario_id BIGINT UNSIGNED NOT NULL,
 intentos TINYINT UNSIGNED NOT NULL DEFAULT 0,
 ultimo_intento DATETIME NULL DEFAULT NULL,
 enviado_en DATETIME NULL DEFAULT NULL,
 PRIMARY KEY (version,usuario_id),
 CONSTRAINT fk_newsletter_usuario FOREIGN KEY(usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Etiquetado anterior: archivar las clasificaciones personalizadas antes de retirarlas.
-- Permite recuperar los nombres originales si se desea reorganizar manualmente.
CREATE TABLE IF NOT EXISTS biblioteca_generos_anteriores (
 biblioteca_id BIGINT UNSIGNED NOT NULL,
 edicion_id BIGINT UNSIGNED NOT NULL,
 nombre_original VARCHAR(60) NOT NULL,
 posicion TINYINT UNSIGNED NOT NULL,
 PRIMARY KEY (biblioteca_id,edicion_id,nombre_original)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT IGNORE INTO biblioteca_generos_anteriores(biblioteca_id,edicion_id,nombre_original,posicion)
 SELECT bg.biblioteca_id,bg.edicion_id,g.nombre,bg.posicion
 FROM biblioteca_ficha_generos bg JOIN biblioteca_generos g ON g.id=bg.genero_id
 WHERE g.nombre NOT IN ('Novela','Ensayo','Poesía','Cómic','Cuentos','Teatro','Infantil','Otro');

-- Asegurar exactamente los ocho géneros oficiales para todas las bibliotecas.
INSERT IGNORE INTO biblioteca_generos(biblioteca_id,nombre,color,es_predeterminado)
 SELECT id,'Novela','#387F5A',1 FROM bibliotecas;
INSERT IGNORE INTO biblioteca_generos(biblioteca_id,nombre,color,es_predeterminado)
 SELECT id,'Ensayo','#5273AE',1 FROM bibliotecas;
INSERT IGNORE INTO biblioteca_generos(biblioteca_id,nombre,color,es_predeterminado)
 SELECT id,'Poesía','#9A5AA8',1 FROM bibliotecas;
INSERT IGNORE INTO biblioteca_generos(biblioteca_id,nombre,color,es_predeterminado)
 SELECT id,'Cómic','#C37B33',1 FROM bibliotecas;
INSERT IGNORE INTO biblioteca_generos(biblioteca_id,nombre,color,es_predeterminado)
 SELECT id,'Cuentos','#B67B50',1 FROM bibliotecas;
INSERT IGNORE INTO biblioteca_generos(biblioteca_id,nombre,color,es_predeterminado)
 SELECT id,'Teatro','#9172B5',1 FROM bibliotecas;
INSERT IGNORE INTO biblioteca_generos(biblioteca_id,nombre,color,es_predeterminado)
 SELECT id,'Infantil','#2D94A0',1 FROM bibliotecas;
INSERT IGNORE INTO biblioteca_generos(biblioteca_id,nombre,color,es_predeterminado)
 SELECT id,'Otro','#697781',1 FROM bibliotecas;

-- Eliminar asociaciones antiguas SOLO después de archivar sus nombres.
DELETE bg FROM biblioteca_ficha_generos bg
 JOIN biblioteca_generos g ON g.id=bg.genero_id
 WHERE g.nombre NOT IN ('Novela','Ensayo','Poesía','Cómic','Cuentos','Teatro','Infantil','Otro');
-- Si había géneros personalizados y hay menos de tres géneros vigentes, añadir Otro.
INSERT IGNORE INTO biblioteca_ficha_generos (biblioteca_id,edicion_id,genero_id,posicion)
SELECT a.biblioteca_id,a.edicion_id,g.id,3
FROM (SELECT DISTINCT biblioteca_id,edicion_id FROM biblioteca_generos_anteriores) a
JOIN biblioteca_generos g ON g.biblioteca_id=a.biblioteca_id AND g.nombre='Otro'
LEFT JOIN (SELECT biblioteca_id,edicion_id,COUNT(*) AS n
           FROM biblioteca_ficha_generos GROUP BY biblioteca_id,edicion_id) cuenta
       ON cuenta.biblioteca_id=a.biblioteca_id AND cuenta.edicion_id=a.edicion_id
WHERE COALESCE(cuenta.n,0)<3;
DELETE FROM biblioteca_generos
WHERE nombre NOT IN ('Novela','Ensayo','Poesía','Cómic','Cuentos','Teatro','Infantil','Otro');
UPDATE biblioteca_generos SET es_predeterminado=1
WHERE nombre IN ('Novela','Ensayo','Poesía','Cómic','Cuentos','Teatro','Infantil','Otro');

-- Calificaciones ya existentes: marcar como leídos los ejemplares que son propiedad del autor de la valoración.
-- No cambiar el estado de ejemplares propiedad de terceros.
UPDATE ejemplares e
 JOIN valoraciones_usuario v ON v.biblioteca_id=e.biblioteca_id
   AND v.edicion_id=e.edicion_id AND v.usuario_id=e.propietario_usuario_id
 SET e.estado_lectura='leido'
 WHERE e.eliminado_en IS NULL AND e.estado_lectura<>'leido';
