<?php
declare(strict_types=1);
/** Boletín informativo de cambios del servicio: sin publicidad.
 * Requiere confirmación del administrador DESPUÉS de validar el despliegue.
 * Una fila (versión, usuario) impide duplicaciones; 2 emails por lote.
 */
const BIB_NEWSLETTER_VERSION='0.2.47';
function newsletter_release_lines(): array {
    $path=dirname(__DIR__).'/RELEASE_NOTES_0_2_47.md';
    $text=is_file($path)?file_get_contents($path):false;
    if($text===false) throw new RuntimeException('No se encuentran las notas de la versión que se desea notificar.');
    $lines=[];
    foreach(explode("\n",$text) as $line){
        if(preg_match('/^\s*[-*] (.+)$/u',$line,$m)){
            $clean=trim(preg_replace('/[`*#]/u','',$m[1]));
            if($clean!=='')$lines[]=substr($clean,0,220);
        }
    }
    return array_slice($lines,0,12);
}
function newsletter_status(PDO $pdo): array {
    $v=BIB_NEWSLETTER_VERSION;
    $st=$pdo->prepare("SELECT COUNT(*) FROM usuarios u WHERE u.newsletter_actualizaciones=1 AND u.email_verificado_en IS NOT NULL AND u.bloqueado_en IS NULL AND u.eliminado_en IS NULL");
    $st->execute();$eligible=(int)$st->fetchColumn();
    $s=$pdo->prepare('SELECT COUNT(*) FROM newsletter_envios WHERE version=? AND enviado_en IS NOT NULL');$s->execute([$v]);$sent=(int)$s->fetchColumn();
    $s=$pdo->prepare('SELECT COUNT(*) FROM newsletter_envios WHERE version=? AND enviado_en IS NULL AND intentos>=3');$s->execute([$v]);$failed=(int)$s->fetchColumn();
    $s=$pdo->prepare("SELECT COUNT(*) FROM usuarios u LEFT JOIN newsletter_envios ne ON ne.usuario_id=u.id AND ne.version=? WHERE u.newsletter_actualizaciones=1 AND u.email_verificado_en IS NOT NULL AND u.bloqueado_en IS NULL AND u.eliminado_en IS NULL AND ne.enviado_en IS NULL AND (ne.intentos IS NULL OR ne.intentos<3)");
    $s->execute([$v]);$pending=(int)$s->fetchColumn();
    return ['version'=>$v,'eligible'=>$eligible,'sent'=>$sent,'pending'=>$pending,'failed'=>$failed,'release_lines'=>newsletter_release_lines()];
}
function newsletter_dispatch(PDO $pdo): array {
    global $config;
    $url=rtrim((string)($config['app_public_url']??''),'/');
    if(!preg_match('~^https://[^/]+~i',$url))throw new RuntimeException('Configura app_public_url como HTTPS público para enviar el boletín.');
    $lines=newsletter_release_lines();
    if(!$lines)throw new RuntimeException('El boletín requiere notas de versión con al menos una novedad.');
    $lock=(int)$pdo->query("SELECT GET_LOCK('bibliotecapp_newsletter_dispatch',0)")->fetchColumn();
    if($lock!==1)throw new RuntimeException('Ya hay un envío en curso.');
    $sentNow=0;$failedNow=0;
    try {
        $st=$pdo->prepare("SELECT u.id,u.email FROM usuarios u LEFT JOIN newsletter_envios ne ON ne.usuario_id=u.id AND ne.version=? WHERE u.newsletter_actualizaciones=1 AND u.email_verificado_en IS NOT NULL AND u.bloqueado_en IS NULL AND u.eliminado_en IS NULL AND ne.enviado_en IS NULL AND (ne.intentos IS NULL OR ne.intentos<3) ORDER BY u.id LIMIT 2");
        $st->execute([BIB_NEWSLETTER_VERSION]);$users=$st->fetchAll();
        foreach($users as $user){
            $id=(int)$user['id'];
            $pdo->prepare('INSERT IGNORE INTO newsletter_envios(version,usuario_id) VALUES(?,?)')->execute([BIB_NEWSLETTER_VERSION,$id]);
            $pdo->prepare('UPDATE newsletter_envios SET intentos=intentos+1,ultimo_intento=NOW() WHERE version=? AND usuario_id=? AND enviado_en IS NULL')->execute([BIB_NEWSLETTER_VERSION,$id]);
            $token=bin2hex(random_bytes(32));
            $pdo->prepare('UPDATE usuarios SET newsletter_token_hash=? WHERE id=?')->execute([hash('sha256',$token),$id]);
            $body="BibliotecAPP se ha actualizado a la versión v".BIB_NEWSLETTER_VERSION.".\n\n";
            $body.="Novedades de esta actualización:\n";
            foreach($lines as $line)$body.="- {$line}\n";
            $body.="\nAccede a BibliotecAPP: {$url}/\n\n";
            $body.="Para dejar de recibir estas novedades: {$url}/newsletter_unsubscribe.php?token={$token}\n\n";
            $body.="Este boletín contiene exclusivamente información sobre cambios en BibliotecAPP, sin publicidad.\n";
            try{
                send_registration_mail((string)$user['email'],'BibliotecAPP v'.BIB_NEWSLETTER_VERSION.' · Novedades',$body);
                $pdo->prepare('UPDATE newsletter_envios SET enviado_en=NOW() WHERE version=? AND usuario_id=?')->execute([BIB_NEWSLETTER_VERSION,$id]);
                $sentNow++;
            } catch(Throwable $e) {
                $failedNow++;
                error_log('BibliotecAPP newsletter: SMTP fallido, usuario #'.$id.', version '.BIB_NEWSLETTER_VERSION);
            }
        }
    } finally {
        $pdo->query("SELECT RELEASE_LOCK('bibliotecapp_newsletter_dispatch')");
    }
    return ['sent_now'=>$sentNow,'failed_now'=>$failedNow]+newsletter_status($pdo);
}
