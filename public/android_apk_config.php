<?php
/**
 * BibliotecAPP Android: único punto de configuración de la descarga del APK.
 * La ruta es relativa a /public/ en desarrollo y a la raíz pública de la instancia desplegada.
 * No incluir aquí claves, contraseñas ni certificados de firma.
 *
 * La tarjeta de descarga solo aparece si enabled=true Y existe el archivo
 * con ese nombre en la carpeta indicada. El APK NO se incluye en el ZIP web.
 */
return [
    'enabled' => true,
    'version' => '1.0.0-beta1',
    'filename' => 'BibliotecAPP-Android-v1.0.0-beta1.apk',
    'public_subdirectory' => 'downloads',
];
