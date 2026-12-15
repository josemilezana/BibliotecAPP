<?php
declare(strict_types=1);
/** Mensajería de solicitudes entre cualquier usuario registrado, sin grupos privados. */
function global_mailbox_unread(PDO $pdo,int $user): int {
    $s=$pdo->prepare('SELECT COUNT(*) FROM global_mensajes m JOIN global_conversaciones c ON c.id=m.conversacion_id WHERE (c.solicitante_id=? OR c.propietario_id=?) AND m.autor_id<>? AND m.leido_en IS NULL');
    $s->execute([$user,$user,$user]);return (int)$s->fetchColumn();
}
function global_mailbox_list(PDO $pdo,int $user,int $take): array {
    $sql="SELECT -co.id AS id,0 AS comunidad_id,'Comunidad BibliotecAPP' AS comunidad,COALESCE(NULLIF(f.titulo,''),o.titulo) AS libro,ou.nombre AS interlocutor,co.actualizado_en,
        (SELECT COUNT(*) FROM global_mensajes m WHERE m.conversacion_id=co.id AND m.autor_id<>? AND m.leido_en IS NULL) AS no_leidos,
        (SELECT LEFT(mm.mensaje,140) FROM global_mensajes mm WHERE mm.conversacion_id=co.id ORDER BY mm.id DESC LIMIT 1) AS ultimo_mensaje
        FROM global_conversaciones co JOIN ejemplares e ON e.id=co.ejemplar_id JOIN ediciones d ON d.id=e.edicion_id JOIN obras o ON o.id=d.obra_id
        LEFT JOIN biblioteca_fichas f ON f.biblioteca_id=e.biblioteca_id AND f.edicion_id=e.edicion_id
        JOIN usuarios ou ON ou.id=IF(co.solicitante_id=?,co.propietario_id,co.solicitante_id)
        WHERE co.solicitante_id=? OR co.propietario_id=? ORDER BY co.actualizado_en DESC,co.id DESC LIMIT ".(int)$take;
    $s=$pdo->prepare($sql);$s->execute([$user,$user,$user,$user]);return $s->fetchAll();
}
function global_mailbox_total(PDO $pdo,int $user): int {
    $s=$pdo->prepare('SELECT COUNT(*) FROM global_conversaciones WHERE solicitante_id=? OR propietario_id=?');$s->execute([$user,$user]);return (int)$s->fetchColumn();
}
function global_mailbox_conversation(PDO $pdo,int $id,int $user): array {
    $s=$pdo->prepare("SELECT co.id,0 AS comunidad_id,co.ejemplar_id,co.solicitante_id,co.propietario_id,'Comunidad BibliotecAPP' AS comunidad,COALESCE(NULLIF(f.titulo,''),o.titulo) AS libro,d.isbn13,us.nombre AS solicitante,up.nombre AS propietario,co.actualizado_en
        FROM global_conversaciones co JOIN ejemplares e ON e.id=co.ejemplar_id JOIN ediciones d ON d.id=e.edicion_id JOIN obras o ON o.id=d.obra_id
        LEFT JOIN biblioteca_fichas f ON f.biblioteca_id=e.biblioteca_id AND f.edicion_id=e.edicion_id
        JOIN usuarios us ON us.id=co.solicitante_id JOIN usuarios up ON up.id=co.propietario_id
        WHERE co.id=? AND (co.solicitante_id=? OR co.propietario_id=?)");
    $s->execute([$id,$user,$user]);$r=$s->fetch();if(!$r)fail('Conversación no disponible.',404);
    $r['puede_responder']=global_copy_access($pdo,(int)$r['ejemplar_id'],(int)$r['propietario_id']);
    return $r;
}
function global_mailbox_thread(PDO $pdo,int $id,int $user): never {
    $c=global_mailbox_conversation($pdo,$id,$user);
    $pdo->prepare('UPDATE global_mensajes SET leido_en=NOW() WHERE conversacion_id=? AND autor_id<>? AND leido_en IS NULL')->execute([$id,$user]);
    $s=$pdo->prepare('SELECT m.id,m.autor_id,u.nombre AS autor,m.mensaje,m.enviado_en FROM global_mensajes m JOIN usuarios u ON u.id=m.autor_id WHERE m.conversacion_id=? ORDER BY m.id DESC LIMIT 100');$s->execute([$id]);
    json_out(['ok'=>true,'conversation'=>$c,'messages'=>array_reverse($s->fetchAll())]);
}
function global_mailbox_notice(PDO $pdo,int $id,int $sender): void {
    global $config;
    try{
        $s=$pdo->prepare('SELECT co.solicitante_id,co.propietario_id,o.titulo,u.nombre AS emisor FROM global_conversaciones co JOIN ejemplares e ON e.id=co.ejemplar_id JOIN ediciones d ON d.id=e.edicion_id JOIN obras o ON o.id=d.obra_id JOIN usuarios u ON u.id=? WHERE co.id=?');$s->execute([$sender,$id]);$r=$s->fetch();if(!$r)return;
        $recipient=(int)$r['solicitante_id']===$sender?(int)$r['propietario_id']:(int)$r['solicitante_id'];
        if(!$recipient||$recipient===$sender)return;
        $s=$pdo->prepare('SELECT email FROM usuarios WHERE id=? AND avisos_email_mensajes=1 AND email_verificado_en IS NOT NULL AND bloqueado_en IS NULL AND eliminado_en IS NULL');$s->execute([$recipient]);$email=$s->fetchColumn();if(!$email)return;
        $pdo->prepare("INSERT IGNORE INTO global_avisos_email (conversacion_id,usuario_id,ultimo_envio) VALUES (?,?,'2000-01-01 00:00:00')")->execute([$id,$recipient]);
        $s=$pdo->prepare('UPDATE global_avisos_email SET ultimo_envio=NOW() WHERE conversacion_id=? AND usuario_id=? AND ultimo_envio<DATE_SUB(NOW(),INTERVAL 15 MINUTE)');$s->execute([$id,$recipient]);if($s->rowCount()!==1)return;
        $root=trim((string)($config['app_public_url']??''));$url=preg_match('~^https://[^/]+/~i',$root)?rtrim($root,'/').'/':'';
        $body="Hola,\n\nHas recibido un mensaje de ".$r['emisor']." sobre «".$r['titulo']."» en BibliotecAPP.\n\nEntra en Mensajes para leerlo y responder.".($url?"\n\n".$url:'')."\n\nPuedes desactivar estos avisos desde Mi cuenta.\n";
        send_registration_mail((string)$email,'Tienes un mensaje nuevo en BibliotecAPP',$body);
    }catch(Throwable $e){error_log('BibliotecAPP: aviso de comunidad global no disponible ('.get_class($e).').');}
}
function global_mailbox_send(PDO $pdo,int $user,array $data,string $body): never {
    // Sumamos ambas tablas para mantener el límite incluso con conversaciones antiguas.
    $s=$pdo->prepare('SELECT COUNT(*) FROM global_mensajes WHERE autor_id=? AND enviado_en>DATE_SUB(NOW(),INTERVAL 1 HOUR)');$s->execute([$user]);$sent=(int)$s->fetchColumn();
    $s=$pdo->prepare('SELECT COUNT(*) FROM comunidad_mensajes WHERE autor_id=? AND enviado_en>DATE_SUB(NOW(),INTERVAL 1 HOUR)');$s->execute([$user]);
    if($sent+(int)$s->fetchColumn()>=40)fail('Demasiados mensajes enviados. Vuelve más tarde.',429);
    $pdo->beginTransaction();try{
        if(isset($data['conversacion_id'])){
            $id=abs((int)$data['conversacion_id']);if(!$id)fail('Conversación incorrecta.');
            $r=global_mailbox_conversation($pdo,$id,$user);
            if(!$r['puede_responder'])fail('Este ejemplar ya no se comparte. La conversación se conserva como historial.',409);
        }else{
            $copy=global_positive_id($data['ejemplar_id']??0);
            $s=$pdo->prepare('SELECT e.propietario_usuario_id FROM ejemplares e JOIN bibliotecas b ON b.id=e.biblioteca_id AND b.eliminado_en IS NULL AND b.propietario_id=e.propietario_usuario_id JOIN usuarios u ON u.id=e.propietario_usuario_id AND u.bloqueado_en IS NULL AND u.eliminado_en IS NULL AND u.email_verificado_en IS NOT NULL WHERE e.id=? AND e.compartido_global=1 AND e.eliminado_en IS NULL FOR UPDATE');$s->execute([$copy]);$owner=(int)$s->fetchColumn();
            if(!$owner||$owner===$user)fail('No puedes solicitar este ejemplar.',403);
            $s=$pdo->prepare('INSERT INTO global_conversaciones (ejemplar_id,solicitante_id,propietario_id) VALUES (?,?,?) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)');$s->execute([$copy,$user,$owner]);$id=(int)$pdo->lastInsertId();
        }
        $s=$pdo->prepare('SELECT COUNT(*) FROM global_mensajes WHERE conversacion_id=?');$s->execute([$id]);
        if((int)$s->fetchColumn()>=500)fail('Esta conversación ha alcanzado el límite.',409);
        $pdo->prepare('INSERT INTO global_mensajes (conversacion_id,autor_id,mensaje) VALUES (?,?,?)')->execute([$id,$user,$body]);
        $pdo->prepare('UPDATE global_conversaciones SET actualizado_en=NOW() WHERE id=?')->execute([$id]);
        $pdo->commit();global_mailbox_notice($pdo,$id,$user);json_out(['ok'=>true,'conversacion_id'=>-$id]);
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
