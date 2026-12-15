<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/bootstrap.php';
require dirname(__DIR__).'/src/avatars.php';
$user=require_user();$s=db()->prepare('SELECT avatar_archivo FROM usuarios WHERE id=? AND eliminado_en IS NULL');$s->execute([$user]);$name=$s->fetchColumn();
if(!avatar_filename_valid($name))fail('Foto no disponible.',404);
$file=avatar_dir().'/'.$name;if(!is_file($file))fail('Foto no disponible.',404);
header('Content-Type: image/jpeg');header('X-Content-Type-Options: nosniff');header('Cache-Control: private, no-store');readfile($file);
