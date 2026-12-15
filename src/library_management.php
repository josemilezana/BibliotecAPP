<?php
declare(strict_types=1);
/** Bibliotecas v0.2.60: eliminación lógica para conservar trazabilidad de préstamos y mensajes. */
function library_management_route(string $action,string $method): never {
    if($method!=='POST')fail('Método no permitido.',405);
    $a=input();$id=(int)($a['biblioteca_id']??0);
    if($id<=0)fail('Biblioteca no válida.',400);
    $user=require_user();$pdo=db();
    $password=(string)($a['password']??'');
    if($password===''||strlen($password)>200)fail('Introduce tu contraseña actual.',403);
    // Reutiliza la protección frente a intentos reiterados del acceso normal.
    $st=$pdo->prepare('SELECT email FROM usuarios WHERE id=? AND eliminado_en IS NULL AND bloqueado_en IS NULL');
    $st->execute([$user]);$email=$st->fetchColumn();
    if(!$email)fail('Cuenta no disponible.',403);
    $verified=login_guard_authenticate($pdo,(string)$email,$password);
    if((int)($verified['id']??0)!==$user)fail('No se pudo verificar la cuenta.',403);
    if(($action==='library_reset' && ($a['confirmacion']??'')!=='RESETEAR') || ($action==='library_delete' && ($a['confirmacion']??'')!=='BORRAR'))fail('Confirmación incorrecta.',400);
    $pdo->beginTransaction();
    try{
        $s=$pdo->prepare('SELECT id,nombre FROM bibliotecas WHERE id=? AND propietario_id=? AND eliminado_en IS NULL FOR UPDATE');
        $s->execute([$id,$user]);$lib=$s->fetch();
        if(!$lib){$pdo->rollBack();fail('Solo puedes administrar tus bibliotecas activas.',403);}
        // No permitir eliminar ejemplares de otros propietarios ni bibliotecas administradas conjuntamente.
        $s=$pdo->prepare('SELECT COUNT(*) FROM biblioteca_usuarios WHERE biblioteca_id=? AND usuario_id<>?');$s->execute([$id,$user]);
        if((int)$s->fetchColumn()>0){$pdo->rollBack();fail('Esta biblioteca tiene otros miembros. Se necesita resolver la membresía antes de borrarla.',409);}
        $s=$pdo->prepare('SELECT COUNT(*) FROM ejemplares WHERE biblioteca_id=? AND propietario_usuario_id<>?');$s->execute([$id,$user]);
        if((int)$s->fetchColumn()>0){$pdo->rollBack();fail('Existen ejemplares de otros propietarios. No pueden eliminarse desde tu cuenta.',409);}
        $s=$pdo->prepare('SELECT COUNT(*) FROM prestamos p JOIN ejemplares e ON e.id=p.ejemplar_id WHERE e.biblioteca_id=? AND p.fecha_devolucion IS NULL');$s->execute([$id]);
        if((int)$s->fetchColumn()>0){$pdo->rollBack();fail('Hay préstamos activos. Registra sus devoluciones antes de continuar.',409);}
        if($action==='library_delete'){
            $s=$pdo->prepare('UPDATE bibliotecas SET eliminado_en=NOW() WHERE id=? AND propietario_id=? AND eliminado_en IS NULL');$s->execute([$id,$user]);
        }
        // Mantener registros históricos, pero revocar inmediatamente la visibilidad global.
        $s=$pdo->prepare('UPDATE ejemplares SET eliminado_en=NOW(),compartido_global=0 WHERE biblioteca_id=? AND eliminado_en IS NULL');$s->execute([$id]);$count=$s->rowCount();
        $pdo->commit();json_out(['ok'=>true,'ejemplares_ocultados'=>$count,'message'=>$action==='library_delete'?'Biblioteca retirada de tus bibliotecas activas.':'Biblioteca reseteada.']);
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
