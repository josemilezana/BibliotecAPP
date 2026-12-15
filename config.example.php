<?php
// Copiar a config.php. El archivo config.php debe quedar FUERA de public/.
return [
    'db_host' => '127.0.0.1',
    'db_port' => 3306, // Ajusta a tu instalación; MAMP suele usar 8889
    'db_name' => 'biblioteca',
    'db_user' => 'biblioteca_app',
    'db_pass' => 'CAMBIAR_ESTA_CONTRASENA',
    // Datos identificativos para Open Library; sustituir por un correo válido.
    'app_user_agent' => 'BibliotecAPP/0.2.62 (contacto: admin@example.org)',
    // Si quieres activar Google Books con clave más adelante, ponerla aquí.
    'google_books_api_key' => '',
    // Crear la clave desde https://hardcover.app/account/api ; solo en config.php, nunca en public/.
    'hardcover_api_token' => '',
    // v0.2.21: solo esta cuenta puede invitar a darse de alta en la aplicación.
    'app_admin_user_id' => 0, // ID del usuario actual que administrará la aplicación (ver README).
    'app_admin_email' => '', // Si app_admin_user_id=0, correo del administrador de esta instancia.
    'app_user_manager_email' => '', // Debe coincidir con el correo de la cuenta administradora (obligatorio para invitar).
    // URL HTTPS pública de tu instancia para invitaciones (no usar localhost para terceros).
    'app_public_url' => 'https://biblioteca.example.org/',
    // Credenciales SMTP de tu proveedor; solo en config.php (no versionado).
    'smtp_host' => 'smtp.example.org',
    'smtp_port' => 465,
    'smtp_user' => 'notificaciones@example.org',
    'smtp_password' => 'INTRODUCE_LA_CONTRASENA_LOCALMENTE',
    'smtp_from' => 'notificaciones@example.org',
    'smtp_from_name' => 'BibliotecAPP',
];
