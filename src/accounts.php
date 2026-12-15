<?php
declare(strict_types=1);
/** BibliotecAPP 0.2.22: administración, suspensión y baja de cuentas.
 * Las referencias históricas apuntan a un usuario anónimo (tumba lógica);
 * la baja no borra las bibliotecas ni ejemplares de terceros.
 */
function account_is_manager(): bool {
    global $config;
    if (!app_admin()) return false;
    $expected=mb_strtolower(trim((string)($config['app_user_manager_email']??'')),'UTF-8');
    if ($expected==='') return false;
    $s=db()->prepare('SELECT email FROM usuarios WHERE id=? AND eliminado_en IS NULL AND bloqueado_en IS NULL');
    $s->execute([user_id()]);
    return hash_equals($expected,mb_strtolower((string)($s->fetchColumn() ?: ''),'UTF-8'));
}
function require_account_manager(): void {
    require_user();
    if(!account_is_manager())fail('No tienes permisos de administración de usuarios.',403);
}
function account_ownership(PDO $pdo,int $userId): array {
    $s=$pdo->prepare('SELECT b.id,b.nombre, (SELECT COUNT(*) FROM biblioteca_usuarios x JOIN usuarios u ON u.id=x.usuario_id WHERE x.biblioteca_id=b.id AND x.usuario_id<>? AND u.eliminado_en IS NULL) AS otros_miembros, (SELECT COUNT(*) FROM ejemplares e WHERE e.biblioteca_id=b.id AND e.propietario_usuario_id<>?) AS ejemplares_ajenos, (SELECT COUNT(*) FROM ejemplares e WHERE e.biblioteca_id=b.id AND e.eliminado_en IS NULL) AS ejemplares FROM bibliotecas b WHERE b.propietario_id=? AND b.eliminado_en IS NULL ORDER BY b.id');
    $s->execute([$userId,$userId,$userId]);
    $rows=$s->fetchAll();
    $eligible=$pdo->prepare('SELECT u.id,u.nombre,u.email FROM biblioteca_usuarios bu JOIN usuarios u ON u.id=bu.usuario_id WHERE bu.biblioteca_id=? AND bu.usuario_id<>? AND u.eliminado_en IS NULL AND u.bloqueado_en IS NULL ORDER BY u.nombre');
    foreach ($rows as &$lib) {
        $eligible->execute([(int)$lib['id'],$userId]);
        $lib['miembros_destino']=$eligible->fetchAll();
    }
    unset($lib);
    return $rows;
}
function account_info(PDO $pdo,int $id): ?array {
    $s=$pdo->prepare('SELECT id,nombre,email,creado_en,email_verificado_en,bloqueado_en,eliminado_en FROM usuarios WHERE id=?');
    $s->execute([$id]);$user=$s->fetch();
    if(!$user)return null;
    $user['bibliotecas_propias']=account_ownership($pdo,$id);
    $s=$pdo->prepare('SELECT COUNT(*) FROM biblioteca_usuarios WHERE usuario_id=?');$s->execute([$id]);$user['membresias']=(int)$s->fetchColumn();
    $s=$pdo->prepare('SELECT COUNT(*) FROM ejemplares WHERE propietario_usuario_id=? AND eliminado_en IS NULL');$s->execute([$id]);$user['ejemplares']=(int)$s->fetchColumn();
    $s=$pdo->prepare('SELECT COUNT(DISTINCT e.id) FROM ejemplares e JOIN prestamos p ON p.ejemplar_id=e.id AND p.fecha_devolucion IS NULL WHERE e.propietario_usuario_id=? AND e.eliminado_en IS NULL');$s->execute([$id]);$user['prestamos_activos']=(int)$s->fetchColumn();
    return $user;
}
function account_safe_delete(PDO $pdo,int $targetId): void {
    $pdo->beginTransaction();
    try {
        $st=$pdo->prepare('SELECT id,email,eliminado_en FROM usuarios WHERE id=? FOR UPDATE');$st->execute([$targetId]);$u=$st->fetch();
        if(!$u || $u['eliminado_en']!==null){$pdo->rollBack();fail('La cuenta ya se ha eliminado.',409);}
        $loans=$pdo->prepare('SELECT COUNT(DISTINCT e.id) FROM ejemplares e JOIN prestamos p ON p.ejemplar_id=e.id AND p.fecha_devolucion IS NULL WHERE e.propietario_usuario_id=? AND e.eliminado_en IS NULL');
        $loans->execute([$targetId]);
        if((int)$loans->fetchColumn()>0){$pdo->rollBack();fail('Devuelve o cierra los préstamos activos de esta cuenta antes de darla de baja.',409);}
        // Impide dejar comunidades con un administrador eliminado; las membresías
        // de bibliotecas sin administrador se deben desvincular antes de la baja.
        $s=$pdo->prepare('SELECT nombre FROM comunidades WHERE administrador_id=? LIMIT 1');$s->execute([$targetId]);
        if($s->fetchColumn()){$pdo->rollBack();fail('Transfiere o elimina las comunidades que administras antes de darte de baja.',409);}
        $s=$pdo->prepare('SELECT COUNT(*) FROM comunidad_bibliotecas WHERE usuario_id=?');$s->execute([$targetId]);
        if((int)$s->fetchColumn()>0){$pdo->rollBack();fail('Abandona tus comunidades antes de darte de baja.',409);}
        $libs=account_ownership($pdo,$targetId);
        foreach($libs as $lib){
            if((int)$lib['otros_miembros']>0 || (int)$lib['ejemplares_ajenos']>0){
                $pdo->rollBack();fail('Antes de eliminar la cuenta hay que transferir la administración de «'.$lib['nombre'].'» a otro miembro. No se han modificado datos.',409);
            }
        }
        // Sus bibliotecas exclusivas se eliminan deliberadamente junto con sus copias/préstamos.
        // No se toca ninguna biblioteca de otro usuario.
        $loanDelete=$pdo->prepare('DELETE p FROM prestamos p JOIN ejemplares e ON e.id=p.ejemplar_id WHERE e.biblioteca_id=?');
        $copyDelete=$pdo->prepare('DELETE FROM ejemplares WHERE biblioteca_id=?');
        $libraryDelete=$pdo->prepare('DELETE FROM bibliotecas WHERE id=?');
        foreach($libs as $lib){
            $id=(int)$lib['id'];$loanDelete->execute([$id]);$copyDelete->execute([$id]);$libraryDelete->execute([$id]);
        }
        // Si el usuario tenía copias propias en bibliotecas ajenas, desaparecen del catálogo,
        // pero se conservan los préstamos históricos por integridad referencial.
        $pdo->prepare('UPDATE ejemplares SET eliminado_en=NOW() WHERE propietario_usuario_id=? AND eliminado_en IS NULL')->execute([$targetId]);
        // v0.2.27: eliminar los mensajes privados del usuario que se da de baja.
        // Las conversaciones son privadas y no se conservan asociadas a cuentas anonimizadas.
        $pdo->prepare('DELETE FROM comunidad_conversaciones WHERE solicitante_id=? OR propietario_id=?')->execute([$targetId,$targetId]);
        // v0.2.46: una baja revoca inmediatamente todas las amistades y solicitudes.
        $pdo->prepare('DELETE FROM amistades WHERE usuario_a_id=? OR usuario_b_id=?')->execute([$targetId,$targetId]);
        // La valoración personal es privada: se borra al dar de baja la cuenta.
        $pdo->prepare('DELETE FROM valoraciones_usuario WHERE usuario_id=?')->execute([$targetId]);
        $pdo->prepare('DELETE FROM biblioteca_usuarios WHERE usuario_id=?')->execute([$targetId]);
        $pdo->prepare('DELETE FROM email_verificaciones WHERE usuario_id=?')->execute([$targetId]);
        $email=mb_strtolower((string)$u['email'],'UTF-8');
        $pdo->prepare('DELETE FROM app_invitaciones_registro WHERE usado_por IS NULL AND (creado_por=? OR email=?)')->execute([$targetId,$email]);
        $pdo->prepare('DELETE FROM biblioteca_invitaciones WHERE usado_por IS NULL AND creado_por=?')->execute([$targetId]);
        $anonymous='cuenta-eliminada-'.$targetId.'@example.invalid';
        $pdo->prepare('UPDATE app_invitaciones_registro SET email=? WHERE email=?')->execute([$anonymous,$email]);
        $hash=password_hash(bin2hex(random_bytes(32)),PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE usuarios SET nombre='Cuenta eliminada',email=?,password_hash=?,email_verificado_en=NULL,bloqueado_en=NULL,newsletter_actualizaciones=0,newsletter_token_hash=NULL,amigos_visible=0,eliminado_en=NOW() WHERE id=?")
            ->execute([$anonymous,$hash,$targetId]);
        $pdo->commit();
    } catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
