<?php
declare(strict_types=1);
if(!function_exists('mb_strtolower')){function mb_strtolower(string $s,?string $encoding=null):string{return strtolower($s);}}
require __DIR__.'/../src/registration.php';
$config=['app_public_url'=>'https://imac-de-pruebas.example.ts.net/biblioteca/'];
$url=registration_public_url(str_repeat('a',64));
if($url!=='https://imac-de-pruebas.example.ts.net/biblioteca/?signup='.str_repeat('a',64))throw new RuntimeException('URL inválida');
if(registration_email('  PRUEBA@EXAMPLE.ORG  ')!=='prueba@example.org')throw new RuntimeException('Normalización email incorrecta');
$config['app_public_url']='http://localhost:8888/biblioteca/';
try{registration_public_url(str_repeat('a',64));throw new RuntimeException('Se permitió HTTP sin TLS');}
catch(RuntimeException $e){if($e->getMessage()==='Se permitió HTTP sin TLS')throw $e;}
$hash=password_hash('123456',PASSWORD_DEFAULT);
if(!password_verify('123456',$hash) || password_verify('123457',$hash))throw new RuntimeException('Hash de códigos incorrecto');
echo "OK v0.2.21 URL HTTPS, email normalizado, código verificado.\n";
