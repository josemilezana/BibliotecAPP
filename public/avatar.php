<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/bootstrap.php';
require dirname(__DIR__).'/src/avatars.php';
// La foto solo se muestra con sesión y si el propietario participa activamente
// en el catálogo global. No se expone ningún dato privado del usuario.
$viewer=require_user();$target=(int)($_GET['usuario_id']??0);
if($target<1)fail('Avatar no disponible.',404);
$pdo=db();
if($target!==$viewer){
  $visible=$pdo->prepare('SELECT 1 FROM usuarios u JOIN bibliotecas b ON b.propietario_id=u.id AND b.eliminado_en IS NULL JOIN ejemplares e ON e.biblioteca_id=b.id AND e.propietario_usuario_id=u.id AND e.compartido_global=1 AND e.eliminado_en IS NULL WHERE u.id=? AND u.eliminado_en IS NULL AND u.bloqueado_en IS NULL AND u.email_verificado_en IS NOT NULL LIMIT 1');
  $visible->execute([$target]);if(!$visible->fetchColumn())fail('Avatar no disponible.',404);
}
$s=$pdo->prepare('SELECT avatar_archivo FROM usuarios WHERE id=? AND eliminado_en IS NULL AND bloqueado_en IS NULL');$s->execute([$target]);$filename=$s->fetchColumn();
if(!avatar_filename_valid($filename))fail('Avatar no disponible.',404);
$file=avatar_dir().'/'.$filename;
if(!is_file($file)||!is_readable($file))fail('Avatar no disponible.',404);
header('Content-Type: image/jpeg');header('X-Content-Type-Options: nosniff');header('Cache-Control: private, no-store');
header('Content-Length: '.filesize($file));readfile($file);
