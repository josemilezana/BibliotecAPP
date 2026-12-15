<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/bootstrap.php';
require dirname(__DIR__).'/src/avatars.php';
header('X-Content-Type-Options: nosniff');
try {
  if(($_SERVER['REQUEST_METHOD']??'')!=='POST')fail('Método no permitido.',405);
  csrf_check();$id=require_user();
  if((int)($_SERVER['CONTENT_LENGTH']??0)>11000000)fail('El avatar no puede superar 10 MB.',413);
  avatar_upload(db(),$id,$_FILES['avatar']??[]);
  json_out(['ok'=>true,'message'=>'Foto de perfil actualizada.']);
} catch(Throwable $e){
  if($e instanceof RuntimeException && $e->getCode()===413)fail('La imagen no puede superar 10 MB.',413);
  error_log('BibliotecAPP avatar upload error: '.get_class($e).' '. $e->getMessage());
  fail('No se ha podido guardar el avatar. Comprueba el archivo y los permisos del servidor.',500);
}
