-- Biblioteca v0.2 · compatible con MySQL 5.7+ / MariaDB reciente · UTF8MB4
-- No elimina tablas ni datos existentes.
-- IMPORTANTE: crea/selecciona primero una base propia, no se crea ni se cambia aquí.
-- Para una instalación nueva; no importar sobre una instancia con datos.

CREATE TABLE IF NOT EXISTS usuarios (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 email VARCHAR(190) NOT NULL UNIQUE,
 nombre VARCHAR(120) NOT NULL,
 password_hash VARCHAR(255) NOT NULL,
 email_verificado_en DATETIME NULL DEFAULT NULL,
 bloqueado_en DATETIME NULL DEFAULT NULL,
 avisos_email_mensajes TINYINT(1) NOT NULL DEFAULT 1,
 newsletter_actualizaciones TINYINT(1) NOT NULL DEFAULT 1,
 newsletter_token_hash CHAR(64) NULL DEFAULT NULL,
 avatar_archivo VARCHAR(90) NULL DEFAULT NULL,
 session_version INT UNSIGNED NOT NULL DEFAULT 1,
 ultimo_ejemplar_comunidad_visto_id BIGINT UNSIGNED NULL DEFAULT NULL,
 eliminado_en DATETIME NULL DEFAULT NULL,
 KEY idx_usuarios_estado (eliminado_en,bloqueado_en),
 creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS bibliotecas (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 nombre VARCHAR(150) NOT NULL,
 propietario_id BIGINT UNSIGNED NOT NULL,
 eliminado_en TIMESTAMP NULL DEFAULT NULL,
 creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_biblioteca_propietario FOREIGN KEY (propietario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS biblioteca_usuarios (
 biblioteca_id BIGINT UNSIGNED NOT NULL,
 usuario_id BIGINT UNSIGNED NOT NULL,
 rol ENUM('propietario','editor','lector') NOT NULL DEFAULT 'lector',
 PRIMARY KEY (biblioteca_id, usuario_id),
 KEY idx_bu_usuario (usuario_id),
 CONSTRAINT fk_bu_biblioteca FOREIGN KEY (biblioteca_id) REFERENCES bibliotecas(id) ON DELETE CASCADE,
 CONSTRAINT fk_bu_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Una obra es independiente de su edición e ISBN.
CREATE TABLE IF NOT EXISTS obras (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 titulo VARCHAR(350) NOT NULL,
 autores_texto VARCHAR(500) DEFAULT NULL,
 descripcion TEXT NULL,
 creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_obra_titulo (titulo(120))
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS ediciones (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 obra_id BIGINT UNSIGNED NOT NULL,
 isbn13 CHAR(13) DEFAULT NULL,
 isbn10 CHAR(10) DEFAULT NULL,
 editorial VARCHAR(250) DEFAULT NULL,
 anio_publicacion VARCHAR(40) DEFAULT NULL,
 paginas INT UNSIGNED DEFAULT NULL,
 portada_url VARCHAR(900) DEFAULT NULL,
 fuente ENUM('openlibrary','googlebooks','manual','bne') NOT NULL DEFAULT 'manual',
 creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_edicion_isbn13 (isbn13),
 UNIQUE KEY uq_edicion_isbn10 (isbn10),
 KEY idx_edicion_obra (obra_id),
 CONSTRAINT fk_ediciones_obras FOREIGN KEY (obra_id) REFERENCES obras(id)
) ENGINE=InnoDB;

-- Cada ejemplar físico es privado de una biblioteca.
CREATE TABLE IF NOT EXISTS ejemplares (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 biblioteca_id BIGINT UNSIGNED NOT NULL,
 edicion_id BIGINT UNSIGNED NOT NULL,
 propietario_usuario_id BIGINT UNSIGNED NOT NULL,
 registrado_por_usuario_id BIGINT UNSIGNED NOT NULL,
 notas TEXT NULL,
 ubicacion VARCHAR(180) DEFAULT NULL,
 compartido_global TINYINT(1) NOT NULL DEFAULT 1,
 estado_lectura ENUM('pendiente','leyendo','leido') NOT NULL DEFAULT 'pendiente',
 creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 actualizado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 eliminado_en TIMESTAMP NULL DEFAULT NULL,
 KEY idx_ej_biblioteca (biblioteca_id, eliminado_en, creado_en),
 KEY idx_ej_edicion (edicion_id),
 KEY idx_ej_global (compartido_global,eliminado_en,edicion_id),
 KEY idx_ej_propietario (biblioteca_id, propietario_usuario_id),
 CONSTRAINT fk_ej_propietario_usuario FOREIGN KEY (propietario_usuario_id) REFERENCES usuarios(id),
 CONSTRAINT fk_ej_registrado_por FOREIGN KEY (registrado_por_usuario_id) REFERENCES usuarios(id),
 CONSTRAINT fk_ej_biblioteca FOREIGN KEY (biblioteca_id) REFERENCES bibliotecas(id),
 CONSTRAINT fk_ej_edicion FOREIGN KEY (edicion_id) REFERENCES ediciones(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS prestamos (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 ejemplar_id BIGINT UNSIGNED NOT NULL,
 prestado_a VARCHAR(180) NOT NULL,
 fecha_prestamo DATE NOT NULL,
 fecha_prevista DATE DEFAULT NULL,
 fecha_devolucion DATE DEFAULT NULL,
 comentario VARCHAR(500) DEFAULT NULL,
 creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_p_ejemplar (ejemplar_id, fecha_devolucion),
 CONSTRAINT fk_p_ejemplar FOREIGN KEY (ejemplar_id) REFERENCES ejemplares(id)
) ENGINE=InnoDB;

-- Invitaciones de un solo uso, con token almacenado como hash y caducidad.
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

CREATE TABLE IF NOT EXISTS biblioteca_fichas (
 biblioteca_id BIGINT UNSIGNED NOT NULL,
 edicion_id BIGINT UNSIGNED NOT NULL,
 titulo VARCHAR(350) NOT NULL,
 autores_texto VARCHAR(500) NULL,
 descripcion TEXT NULL,
 editorial VARCHAR(250) NULL,
 anio_publicacion VARCHAR(40) NULL,
 paginas INT UNSIGNED NULL,
 genero ENUM('novela','ensayo','poesia','comic','otro') NULL DEFAULT NULL,
 modificado_por BIGINT UNSIGNED NOT NULL,
 actualizado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY (biblioteca_id, edicion_id),
 CONSTRAINT fk_ficha_biblioteca FOREIGN KEY (biblioteca_id) REFERENCES bibliotecas(id) ON DELETE CASCADE,
 CONSTRAINT fk_ficha_edicion FOREIGN KEY (edicion_id) REFERENCES ediciones(id),
 CONSTRAINT fk_ficha_usuario FOREIGN KEY (modificado_por) REFERENCES usuarios(id)
) ENGINE=InnoDB;

-- Portadas elegidas de forma independiente para cada biblioteca.
CREATE TABLE IF NOT EXISTS biblioteca_portadas (
 biblioteca_id BIGINT UNSIGNED NOT NULL,
 edicion_id BIGINT UNSIGNED NOT NULL,
 portada_url VARCHAR(900) NOT NULL DEFAULT '',
 modificado_por BIGINT UNSIGNED NOT NULL,
 actualizado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY (biblioteca_id, edicion_id),
 CONSTRAINT fk_portada_biblioteca FOREIGN KEY (biblioteca_id) REFERENCES bibliotecas(id) ON DELETE CASCADE,
 CONSTRAINT fk_portada_edicion FOREIGN KEY (edicion_id) REFERENCES ediciones(id),
 CONSTRAINT fk_portada_usuario FOREIGN KEY (modificado_por) REFERENCES usuarios(id)
) ENGINE=InnoDB;

-- v0.2.13 · caché de valoraciones externas (sin valoraciones => NULL, nunca 0 estrellas).
-- Biblioteca v0.2.13: caché pública de valoraciones por edición, compartida entre bibliotecas.
-- Ejecutar UNA SOLA VEZ sobre la base de datos biblioteca después de respaldarla.
CREATE TABLE IF NOT EXISTS valoraciones_externas (
    edicion_id BIGINT UNSIGNED NOT NULL,
    fuente ENUM('googlebooks','openlibrary','hardcover') NOT NULL,
    puntuacion DECIMAL(3,2) NULL,
    votos INT UNSIGNED NULL,
    estado ENUM('ok','sin_datos','error') NOT NULL DEFAULT 'sin_datos',
    referencia VARCHAR(100) NULL,
    consultado_en DATETIME NOT NULL,
    PRIMARY KEY (edicion_id,fuente),
    KEY idx_valoracion_consulta (consultado_en),
    CONSTRAINT fk_valoraciones_edicion FOREIGN KEY (edicion_id) REFERENCES ediciones(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_invitaciones_registro (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 email VARCHAR(190) NULL DEFAULT NULL,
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

CREATE TABLE IF NOT EXISTS email_verificaciones (
 usuario_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
 codigo_hash VARCHAR(255) NOT NULL,
 expira_en DATETIME NOT NULL,
 intentos TINYINT UNSIGNED NOT NULL DEFAULT 0,
 ultimo_envio DATETIME NOT NULL,
 envios_ventana SMALLINT UNSIGNED NOT NULL DEFAULT 1,
 ventana_inicio DATETIME NOT NULL,
 CONSTRAINT fk_ev_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- v0.2.23 · Géneros múltiples por biblioteca y valoraciones personales
CREATE TABLE IF NOT EXISTS biblioteca_generos (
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

CREATE TABLE IF NOT EXISTS biblioteca_ficha_generos (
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

CREATE TABLE IF NOT EXISTS valoraciones_usuario (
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


-- v0.2.20: protección del acceso en instalación nueva
CREATE TABLE IF NOT EXISTS login_rate_limits (
  limiter_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  attempts INT UNSIGNED NOT NULL DEFAULT 0,
  window_start BIGINT UNSIGNED NOT NULL,
  blocked_until BIGINT UNSIGNED NOT NULL DEFAULT 0,
  updated_at BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY(limiter_key), KEY idx_login_limits_updated(updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- v0.2.26: comunidades federadas para instalaciones nuevas.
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
 mostrar_notas TINYINT(1) NOT NULL DEFAULT 0,
 compartido_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (comunidad_id,ejemplar_id),
 KEY idx_ce_ejemplar (ejemplar_id),
 CONSTRAINT fk_ce_com FOREIGN KEY (comunidad_id) REFERENCES comunidades(id) ON DELETE CASCADE,
 CONSTRAINT fk_ce_ej FOREIGN KEY (ejemplar_id) REFERENCES ejemplares(id) ON DELETE CASCADE,
 CONSTRAINT fk_ce_usuario FOREIGN KEY (compartido_por) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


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

-- 0.2.29: control de frecuencia de avisos por correo.
CREATE TABLE IF NOT EXISTS comunidad_avisos_email (
 conversacion_id BIGINT UNSIGNED NOT NULL,
 usuario_id BIGINT UNSIGNED NOT NULL,
 ultimo_envio DATETIME NOT NULL,
 PRIMARY KEY(conversacion_id,usuario_id),
 CONSTRAINT fk_cae_conversacion FOREIGN KEY(conversacion_id) REFERENCES comunidad_conversaciones(id) ON DELETE CASCADE,
 CONSTRAINT fk_cae_usuario FOREIGN KEY(usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- v0.2.31: historial de envío de notas de versión; una fila por usuario y versión.
CREATE TABLE IF NOT EXISTS newsletter_envios (
 version VARCHAR(30) NOT NULL,
 usuario_id BIGINT UNSIGNED NOT NULL,
 intentos TINYINT UNSIGNED NOT NULL DEFAULT 0,
 ultimo_intento DATETIME NULL DEFAULT NULL,
 enviado_en DATETIME NULL DEFAULT NULL,
 PRIMARY KEY (version,usuario_id),
 CONSTRAINT fk_newsletter_usuario FOREIGN KEY(usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- v0.2.47: comunidad global, esquema para instalaciones nuevas.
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
