-- Biblioteca v0.2.2 -> v0.2.3 (MySQL 5.7, MAMP)
-- Ejecutar tras respaldar la BD, una sola vez, antes de copiar el código nuevo.
-- Las portadas elegidas afectan únicamente a la biblioteca activa.
-- Cadena vacía = decisión explícita de no mostrar portada.
-- Seleccionar previamente la base de datos de esta instancia (sin USE fijo).
CREATE TABLE IF NOT EXISTS biblioteca_portadas (
 biblioteca_id BIGINT UNSIGNED NOT NULL,
 edicion_id BIGINT UNSIGNED NOT NULL,
 portada_url VARCHAR(900) NOT NULL DEFAULT '',
 modificado_por BIGINT UNSIGNED NOT NULL,
 actualizado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY (biblioteca_id,edicion_id),
 CONSTRAINT fk_portada_biblioteca FOREIGN KEY (biblioteca_id) REFERENCES bibliotecas(id) ON DELETE CASCADE,
 CONSTRAINT fk_portada_edicion FOREIGN KEY (edicion_id) REFERENCES ediciones(id),
 CONSTRAINT fk_portada_usuario FOREIGN KEY (modificado_por) REFERENCES usuarios(id)
) ENGINE=InnoDB;
