<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/bootstrap.php';
$token=(string)($_POST['token']??$_GET['token']??'');
$valid=preg_match('/^[a-f0-9]{64}$/D',$token)===1;
$success=false;
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!$valid){$error='El enlace no es válido.';}
    else{
        try{
            $stmt=db()->prepare('UPDATE usuarios SET newsletter_actualizaciones=0,newsletter_token_hash=NULL WHERE newsletter_token_hash=? AND eliminado_en IS NULL');
            $stmt->execute([hash('sha256',$token)]);
            $success=$stmt->rowCount()===1;
            if(!$success)$error='Este enlace ya no está disponible. Puedes cambiar la preferencia desde Mi cuenta.';
        } catch(Throwable $e){error_log('BibliotecAPP newsletter unsubscribe: '.get_class($e));$error='No se pudo completar la operación.';}
    }
}
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Boletín de BibliotecAPP</title>
<style>body{font:16px system-ui,sans-serif;max-width:540px;margin:10vh auto;padding:24px;color:#20352b}main{border:1px solid #dce4dc;border-radius:16px;padding:28px;box-shadow:0 6px 28px #0001}button{border:0;background:#2b6450;color:white;padding:12px 20px;border-radius:9px;cursor:pointer}a{color:#2b6450}</style></head>
<body><main><h1>BibliotecAPP</h1>
<?php if($success): ?><p>Has dejado de recibir el boletín de novedades. Puedes volver a activarlo desde «Mi cuenta».</p>
<?php elseif($error!==''): ?><p><?=htmlspecialchars($error,ENT_QUOTES,'UTF-8')?></p>
<?php elseif($valid): ?><p>¿Quieres dejar de recibir los correos sobre actualizaciones de BibliotecAPP?</p>
<form method="post"><input type="hidden" name="token" value="<?=htmlspecialchars($token,ENT_QUOTES,'UTF-8')?>"><button type="submit">Dar de baja del boletín</button></form>
<?php else: ?><p>Enlace no válido. Puedes gestionar tus avisos desde «Mi cuenta».</p><?php endif; ?>
<p><a href="./">Volver a BibliotecAPP</a></p></main></body></html>
