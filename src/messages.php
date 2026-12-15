<?php
declare(strict_types=1);
/** v0.2.27 · Mensajería privada, acotada a una comunidad y un ejemplar aportado. */
function mailbox_active_members(PDO $pdo,int $community,int $a,int $b): bool {
    $s=$pdo->prepare('SELECT COUNT(DISTINCT cb.usuario_id) FROM comunidad_bibliotecas cb JOIN bibliotecas bib ON bib.id=cb.biblioteca_id AND bib.propietario_id=cb.usuario_id JOIN usuarios u ON u.id=cb.usuario_id AND u.eliminado_en IS NULL AND u.bloqueado_en IS NULL WHERE cb.comunidad_id=? AND cb.usuario_id IN (?,?)');
    $s->execute([$community,$a,$b]);return (int)$s->fetchColumn()===2;
}
function mailbox_shared_copy(PDO $pdo,int $community,int $copy,int $owner): bool {
    $s=$pdo->prepare('SELECT 1 FROM comunidad_ejemplares ce JOIN ejemplares e ON e.id=ce.ejemplar_id AND e.eliminado_en IS NULL AND e.propietario_usuario_id=? JOIN comunidad_bibliotecas cb ON cb.comunidad_id=ce.comunidad_id AND cb.biblioteca_id=e.biblioteca_id AND cb.usuario_id=e.propietario_usuario_id JOIN bibliotecas b ON b.id=cb.biblioteca_id AND b.propietario_id=cb.usuario_id WHERE ce.comunidad_id=? AND ce.ejemplar_id=? AND ce.compartido_por=?');
    $s->execute([$owner,$community,$copy,$owner]);return (bool)$s->fetchColumn();
}
function mailbox_conversation(PDO $pdo,int $id,int $user): array {
    $s=$pdo->prepare('SELECT co.id,co.comunidad_id,co.ejemplar_id,co.solicitante_id,co.propietario_id,c.nombre AS comunidad,COALESCE(NULLIF(f.titulo,\'\'),o.titulo) AS libro, d.isbn13, us.nombre AS solicitante,up.nombre AS propietario,co.actualizado_en FROM comunidad_conversaciones co JOIN comunidades c ON c.id=co.comunidad_id JOIN ejemplares e ON e.id=co.ejemplar_id JOIN ediciones d ON d.id=e.edicion_id JOIN obras o ON o.id=d.obra_id LEFT JOIN biblioteca_fichas f ON f.biblioteca_id=e.biblioteca_id AND f.edicion_id=e.edicion_id JOIN usuarios us ON us.id=co.solicitante_id JOIN usuarios up ON up.id=co.propietario_id WHERE co.id=? AND (co.solicitante_id=? OR co.propietario_id=?)');
    $s->execute([$id,$user,$user]);$row=$s->fetch();if(!$row)fail('Conversación no disponible.',404);
    if(!mailbox_active_members($pdo,(int)$row['comunidad_id'],(int)$row['solicitante_id'],(int)$row['propietario_id']))fail('Esta conversación ya no está disponible: uno de los participantes ha abandonado la comunidad.',403);
    $row['puede_responder']=mailbox_shared_copy($pdo,(int)$row['comunidad_id'],(int)$row['ejemplar_id'],(int)$row['propietario_id']);
    return $row;
}
function mailbox_body(array $data): string {
    if(!isset($data['mensaje'])||!is_string($data['mensaje']))fail('El mensaje debe ser texto.');
    $body=trim($data['mensaje']);
    if($body===''||mb_strlen($body,'UTF-8')>2000)fail('El mensaje debe tener entre 1 y 2000 caracteres.');
    return $body;
}
function mailbox_rate(PDO $pdo,int $user): void {
    $s=$pdo->prepare('SELECT COUNT(*) FROM comunidad_mensajes WHERE autor_id=? AND enviado_en>DATE_SUB(NOW(),INTERVAL 1 HOUR)');$s->execute([$user]);
    if((int)$s->fetchColumn()>=40)fail('Demasiados mensajes enviados. Vuelve a intentarlo más tarde.',429);
}
/** Envío opcional posterior al COMMIT. No se envía el contenido privado del mensaje. */
function mailbox_email_notice(PDO $pdo,int $thread,int $author): void {
    global $config;
    try {
        $s=$pdo->prepare('SELECT co.id,co.solicitante_id,co.propietario_id,c.nombre AS comunidad,COALESCE(NULLIF(f.titulo,\'\'),o.titulo) AS libro,us.nombre AS emisor FROM comunidad_conversaciones co JOIN comunidades c ON c.id=co.comunidad_id JOIN ejemplares e ON e.id=co.ejemplar_id JOIN ediciones d ON d.id=e.edicion_id JOIN obras o ON o.id=d.obra_id JOIN usuarios us ON us.id=? LEFT JOIN biblioteca_fichas f ON f.biblioteca_id=e.biblioteca_id AND f.edicion_id=e.edicion_id WHERE co.id=?');
        $s->execute([$author,$thread]);$row=$s->fetch();if(!$row)return;
        $recipient=(int)$row['solicitante_id']===$author?(int)$row['propietario_id']:(int)$row['solicitante_id'];
        if(!$recipient||$recipient===$author)return;
        $s=$pdo->prepare('SELECT email FROM usuarios WHERE id=? AND avisos_email_mensajes=1 AND email_verificado_en IS NOT NULL AND bloqueado_en IS NULL AND eliminado_en IS NULL');
        $s->execute([$recipient]);$email=$s->fetchColumn();if(!$email)return;
        // Un máximo de un aviso por conversación y destinatario cada 15 minutos.
        $pdo->prepare("INSERT IGNORE INTO comunidad_avisos_email (conversacion_id,usuario_id,ultimo_envio) VALUES (?,?,'2000-01-01 00:00:00')")->execute([$thread,$recipient]);
        $update=$pdo->prepare('UPDATE comunidad_avisos_email SET ultimo_envio=NOW() WHERE conversacion_id=? AND usuario_id=? AND ultimo_envio<DATE_SUB(NOW(),INTERVAL 15 MINUTE)');
        $update->execute([$thread,$recipient]);if($update->rowCount()!==1)return;
        $root=trim((string)($config['app_public_url']??''));
        $url=preg_match('~^https://[^/]+/~i',$root)?rtrim($root,'/').'/':'';
        $subject='Tienes un mensaje nuevo en BibliotecAPP';
        $body="Hola,\n\nHas recibido un mensaje de ".$row['emisor']." sobre «".$row['libro']."» en la comunidad «".$row['comunidad']."».\n\nEntra en BibliotecAPP y abre Mensajes para leerlo y responder.".($url?"\n\n".$url:'')."\n\nPuedes desactivar estos avisos desde Mi cuenta.\n";
        send_registration_mail((string)$email,$subject,$body);
    }catch(Throwable $e){error_log('BibliotecAPP: aviso opcional por email no disponible ('.get_class($e).').');}
}
function mailbox_route(string $action,string $method): never {
    $user=require_user();$pdo=db();
    if($action==='mailbox_unread'&&$method==='GET'){
        $s=$pdo->prepare('SELECT COUNT(*) FROM comunidad_mensajes m JOIN comunidad_conversaciones co ON co.id=m.conversacion_id JOIN comunidad_bibliotecas cb ON cb.comunidad_id=co.comunidad_id AND cb.usuario_id=? JOIN bibliotecas b ON b.id=cb.biblioteca_id AND b.propietario_id=cb.usuario_id JOIN comunidad_bibliotecas other_cb ON other_cb.comunidad_id=co.comunidad_id AND other_cb.usuario_id=IF(co.solicitante_id=?,co.propietario_id,co.solicitante_id) JOIN bibliotecas other_b ON other_b.id=other_cb.biblioteca_id AND other_b.propietario_id=other_cb.usuario_id JOIN usuarios u ON u.id=other_cb.usuario_id AND u.bloqueado_en IS NULL AND u.eliminado_en IS NULL WHERE (co.solicitante_id=? OR co.propietario_id=?) AND m.autor_id<>? AND m.leido_en IS NULL');
        $s->execute([$user,$user,$user,$user,$user]);json_out(['ok'=>true,'unread'=>(int)$s->fetchColumn()+global_mailbox_unread($pdo,$user)]);
    }
    if($action==='mailbox_list'&&$method==='GET'){
        $page=max(1,min(100,(int)($_GET['page']??1)));$limit=25;$offset=($page-1)*$limit;
        $from=' FROM comunidad_conversaciones co JOIN comunidades c ON c.id=co.comunidad_id JOIN comunidad_bibliotecas cb ON cb.comunidad_id=co.comunidad_id AND cb.usuario_id=:me1 JOIN bibliotecas b ON b.id=cb.biblioteca_id AND b.propietario_id=cb.usuario_id JOIN comunidad_bibliotecas ob ON ob.comunidad_id=co.comunidad_id AND ob.usuario_id=IF(co.solicitante_id=:me2,co.propietario_id,co.solicitante_id) JOIN bibliotecas bb ON bb.id=ob.biblioteca_id AND bb.propietario_id=ob.usuario_id JOIN usuarios ou ON ou.id=ob.usuario_id AND ou.eliminado_en IS NULL AND ou.bloqueado_en IS NULL JOIN ejemplares e ON e.id=co.ejemplar_id JOIN ediciones d ON d.id=e.edicion_id JOIN obras o ON o.id=d.obra_id LEFT JOIN biblioteca_fichas f ON f.biblioteca_id=e.biblioteca_id AND f.edicion_id=e.edicion_id WHERE (co.solicitante_id=:me3 OR co.propietario_id=:me4)';
        $args=['me1'=>$user,'me2'=>$user,'me3'=>$user,'me4'=>$user];
        $s=$pdo->prepare('SELECT COUNT(*)'.$from);$s->execute($args);$total=(int)$s->fetchColumn();
        $fetchCount=$page*$limit;
        $s=$pdo->prepare('SELECT co.id,co.comunidad_id,c.nombre AS comunidad,COALESCE(NULLIF(f.titulo,\'\'),o.titulo) AS libro,ou.nombre AS interlocutor,co.actualizado_en,(SELECT COUNT(*) FROM comunidad_mensajes m WHERE m.conversacion_id=co.id AND m.autor_id<>:me5 AND m.leido_en IS NULL) AS no_leidos,(SELECT LEFT(mm.mensaje,140) FROM comunidad_mensajes mm WHERE mm.conversacion_id=co.id ORDER BY mm.id DESC LIMIT 1) AS ultimo_mensaje'.$from.' ORDER BY co.actualizado_en DESC,co.id DESC LIMIT '.$fetchCount);
        $s->execute(['me5'=>$user]+$args);
        $all=array_merge($s->fetchAll(),global_mailbox_list($pdo,$user,$fetchCount));
        usort($all,static fn($a,$b)=>strcmp((string)$b['actualizado_en'],(string)$a['actualizado_en'])?:((int)$b['id']<=>(int)$a['id']));
        $total+=global_mailbox_total($pdo,$user);
        json_out(['ok'=>true,'items'=>array_slice($all,$offset,$limit),'total'=>$total,'page'=>$page,'pages'=>max(1,(int)ceil($total/$limit))]);
    }
    if($action==='mailbox_thread'&&$method==='GET'){
        $rawId=(int)($_GET['conversacion_id']??0);if($rawId<0)global_mailbox_thread($pdo,abs($rawId),$user);
        $id=community_positive_id($rawId);$conversation=mailbox_conversation($pdo,$id,$user);$conversation['puede_responder']=false;
        $pdo->prepare('UPDATE comunidad_mensajes SET leido_en=NOW() WHERE conversacion_id=? AND autor_id<>? AND leido_en IS NULL')->execute([$id,$user]);
        $s=$pdo->prepare('SELECT m.id,m.autor_id,u.nombre AS autor,m.mensaje,m.enviado_en FROM comunidad_mensajes m JOIN usuarios u ON u.id=m.autor_id WHERE m.conversacion_id=? ORDER BY m.id DESC LIMIT 100');$s->execute([$id]);
        json_out(['ok'=>true,'conversation'=>$conversation,'messages'=>array_reverse($s->fetchAll())]);
    }
    if($action==='mailbox_send'&&$method==='POST'){
        $a=input();$body=mailbox_body($a);
        if(isset($a['conversacion_id']) && (int)$a['conversacion_id']<0)global_mailbox_send($pdo,$user,$a,$body);
        if(!isset($a['conversacion_id']) && !isset($a['comunidad_id']))global_mailbox_send($pdo,$user,$a,$body);
        fail('Las conversaciones de comunidades privadas anteriores son de solo lectura.',410);
    }
    fail('Operación de mensajería no disponible.',404);
}
