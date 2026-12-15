<?php
/** Ejecutar desde Terminal con PHP 8.3 de MAMP. No imprime el token. */
declare(strict_types=1);
$configPath=dirname(__DIR__).'/config.php';
if (!is_file($configPath)) {fwrite(STDERR,"Falta config.php en la instalación.\n");exit(2);}
$config=require $configPath;
require dirname(__DIR__).'/src/ratings.php';
$isbn=(string)($argv[1]??'9788478884957');
if (!preg_match('/^(978|979)[0-9]{10}$/',$isbn)) {fwrite(STDERR,"ISBN-13 incorrecto.\n");exit(2);}
if (hardcover_api_token()==='') {echo "Hardcover: falta configurar hardcover_api_token en config.php.\n";exit(1);}
// API: ninguna credencial aparece en pantalla; motivo de error es sanitizado.
$check=hardcover_rating_by_isbn($isbn,'');
echo "Hardcover para ISBN $isbn: ".($check['estado']??'error')."\n";
if (($check['estado']??'')==='ok') {
    echo 'Puntuación: '.($check['puntuacion']??'').'/5; votos: '.($check['votos']??'')."\n";
} elseif (($check['estado']??'')==='error') {
    echo 'Diagnóstico: '.($check['referencia']??'Error sin detalle')."\n";
} else echo "La API respondió sin una valoración válida para ese ISBN.\n";
