-- BibliotecAPP v0.2.54 -> v0.2.55 · MySQL 5.7 / MariaDB
-- Hacer copia de seguridad antes; ejecutar UNA SOLA VEZ.
-- Permite generar invitaciones individuales de registro compartibles por WhatsApp
-- sin conocer previamente la dirección de correo del invitado.
-- Invitaciones anteriores siguen ligadas a su email y conservan la caducidad y el uso único.
ALTER TABLE app_invitaciones_registro
    MODIFY COLUMN email VARCHAR(190) NULL DEFAULT NULL;
