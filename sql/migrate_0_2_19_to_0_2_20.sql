-- BibliotecAPP 0.2.20 - protección de inicio de sesión
-- En phpMyAdmin: seleccionar primero la base de datos de la instalación
-- Compatible con MariaDB 11.8 y MySQL 5.7; no altera otras tablas.
CREATE TABLE IF NOT EXISTS `login_rate_limits` (
  `limiter_key` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `attempts` int unsigned NOT NULL DEFAULT 0,
  `window_start` bigint unsigned NOT NULL,
  `blocked_until` bigint unsigned NOT NULL DEFAULT 0,
  `updated_at` bigint unsigned NOT NULL,
  PRIMARY KEY (`limiter_key`),
  KEY `idx_login_limits_updated` (`updated_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
