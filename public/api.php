<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';
require dirname(__DIR__) . '/src/lookup.php';
require dirname(__DIR__) . '/src/ratings.php';
require dirname(__DIR__) . '/src/login_guard.php';
require dirname(__DIR__) . '/src/registration.php';
require dirname(__DIR__) . '/src/accounts.php';
require dirname(__DIR__) . '/src/reader_levels.php';
require dirname(__DIR__) . '/src/avatars.php';
require dirname(__DIR__) . '/src/genres.php';
require dirname(__DIR__) . '/src/communities.php';
require dirname(__DIR__) . '/src/messages.php';
require dirname(__DIR__) . '/src/newsletter.php';
require dirname(__DIR__) . '/src/loans.php';
require dirname(__DIR__) . '/src/global_community.php';
require dirname(__DIR__) . '/src/global_messages.php';
require dirname(__DIR__) . '/src/reading_overview.php';
require dirname(__DIR__) . '/src/library_management.php';

$action=(string)($_GET['action'] ?? '');
$method=$_SERVER['REQUEST_METHOD'] ?? 'GET';
/** Acepta portadas de proveedores bibliográficos y URLs de imágenes HTTPS pegadas por un miembro. */
function selected_cover(array $a): ?string {
    if (!array_key_exists('portada_elegida', $a)) return null;
    $url=value($a,'portada_elegida',900);
    if ($url !== '' && cover_safe_provider_url($url) !== $url && cover_safe_user_url($url) !== $url) fail('La URL de portada no es válida. Usa una imagen HTTPS pública.');
    return $url;
}
/** Páginas de esta edición: vacías = desconocidas. */
/** Género elegido por miembros de esta biblioteca, no un atributo global de la edición. */
function submitted_genre(array $data): ?string {
    $genre=value($data,'genero',32);
    if ($genre==='') return null;
    if (!in_array($genre,['novela','ensayo','poesia','comic','otro'],true)) fail('Género no válido.');
    return $genre;
}
function submitted_pages(array $data): ?int {
    $raw=trim((string)($data['paginas']??''));
    if($raw==='')return null;
    $pages=edition_page_count($raw);
    if($pages===null)fail('Número de páginas no válido (1-20000).');
    return $pages;
}
function store_library_cover(PDO $pdo,int $library,int $edition,int $user,string $url): void {
    $pdo->prepare('INSERT INTO biblioteca_portadas (biblioteca_id,edicion_id,portada_url,modificado_por) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE portada_url=VALUES(portada_url),modificado_por=VALUES(modificado_por)')
        ->execute([$library,$edition,$url,$user]);
}
try {
    if ($method==='POST') csrf_check();
    if ($action==='notification_settings' && $method==='GET') {
        $id=require_user();$s=db()->prepare('SELECT avisos_email_mensajes,newsletter_actualizaciones FROM usuarios WHERE id=?');$s->execute([$id]);
        $prefs=$s->fetch();json_out(['ok'=>true,'avisos_email_mensajes'=>(bool)$prefs['avisos_email_mensajes'],'newsletter_actualizaciones'=>(bool)$prefs['newsletter_actualizaciones']]);
    }
    if ($action==='notification_settings_set' && $method==='POST') {
        $id=require_user();$a=input();
        if(!array_key_exists('avisos_email_mensajes',$a) || !is_bool($a['avisos_email_mensajes']))fail('Indica si quieres recibir avisos por correo.');
        if(!array_key_exists('newsletter_actualizaciones',$a)||!is_bool($a['newsletter_actualizaciones']))fail('Indica la preferencia del boletín.');
        db()->prepare('UPDATE usuarios SET avisos_email_mensajes=?, newsletter_actualizaciones=? WHERE id=?')->execute([(int)$a['avisos_email_mensajes'],(int)$a['newsletter_actualizaciones'],$id]);
        json_out(['ok'=>true,'avisos_email_mensajes'=>$a['avisos_email_mensajes'],'newsletter_actualizaciones'=>$a['newsletter_actualizaciones']]);
    }
    // Boletín de cambios: publicación manual por administrador tras verificar el despliegue.
    if($action==='newsletter_status' && $method==='GET') {require_account_manager();json_out(['ok'=>true]+newsletter_status(db()));}
    if($action==='newsletter_dispatch' && $method==='POST') {require_account_manager();$a=input();if(($a['confirmar']??null)!==true)fail('Confirma el envío de novedades.');json_out(['ok'=>true]+newsletter_dispatch(db()));}
    if ($action==='me' && $method==='GET') {
        if (!user_id()) json_out(['ok'=>true,'user'=>null]);
        $st=db()->prepare('SELECT id,nombre,email,session_version FROM usuarios WHERE id=? AND bloqueado_en IS NULL AND eliminado_en IS NULL');
        $st->execute([user_id()]);$active=$st->fetch();
        if (!$active || (int)$active['session_version']!==(int)($_SESSION['session_version']??1)) {unset($_SESSION['user_id'],$_SESSION['session_version']);json_out(['ok'=>true,'user'=>null,'es_admin_app'=>false,'es_admin_usuarios'=>false]);}
        unset($active['session_version']);
        json_out(['ok'=>true,'user'=>$active,'es_admin_app'=>app_admin(),'es_admin_usuarios'=>account_is_manager()]);
    }
    // v0.2.21: las altas requieren invitación GLOBAL ligada a una dirección de correo.
    if ($action==='registration_invite_info' && $method==='GET') {
        $token=(string)($_GET['token']??'');
        if(!preg_match('/^[a-f0-9]{64}$/',$token)) fail('Invitación no válida.',404);
        $st=db()->prepare('SELECT email,expira_en FROM app_invitaciones_registro WHERE token_hash=? AND usado_en IS NULL AND expira_en>NOW()');
        $st->execute([hash('sha256',$token)]);$inv=$st->fetch();
        if(!$inv) fail('La invitación ha caducado o ya se ha utilizado.',410);
        json_out(['ok'=>true,'invitation'=>$inv]);
    }
    if ($action==='register' && $method==='POST') {
        if(user_id()) fail('Cierra sesión antes de registrar otra cuenta.');
        $a=input();$token=(string)($a['token']??'');
        if(!preg_match('/^[a-f0-9]{64}$/',$token)) fail('Necesitas una invitación de registro válida.',403);
        $nombre=value($a,'nombre',120);$email=registration_email(value($a,'email',190));
        $password=(string)($a['password']??'');
        if(!$nombre||mb_strlen($password)<10||strlen($password)>200) fail('Introduce nombre y contraseña de al menos 10 caracteres.');
        $pdo=db();$pdo->beginTransaction();
        try {
            $st=$pdo->prepare('SELECT id,email,usado_en FROM app_invitaciones_registro WHERE token_hash=? AND expira_en>NOW() FOR UPDATE');
            $st->execute([hash('sha256',$token)]);$inv=$st->fetch();
            if(!$inv || $inv['usado_en']!==null || ($inv['email']!==null && !hash_equals($inv['email'],$email))) {
                $pdo->rollBack();fail('La invitación no es válida para esta dirección de correo.',410);
            }
            $pdo->prepare('INSERT INTO usuarios (nombre,email,password_hash,email_verificado_en) VALUES (?,?,?,NULL)')
                ->execute([$nombre,$email,password_hash($password,PASSWORD_DEFAULT)]);
            $user=(int)$pdo->lastInsertId();
            $pdo->prepare('INSERT INTO bibliotecas (nombre,propietario_id) VALUES (?,?)')->execute(['Mi biblioteca',$user]);
            $personal=(int)$pdo->lastInsertId();
            $pdo->prepare("INSERT INTO biblioteca_usuarios (biblioteca_id,usuario_id,rol) VALUES (?,?,'propietario')")->execute([$personal,$user]);
            $pdo->prepare('UPDATE app_invitaciones_registro SET usado_por=?,usado_en=NOW() WHERE id=?')->execute([$user,$inv['id']]);
            $pdo->commit();
        } catch(Throwable $e) {
            if($pdo->inTransaction())$pdo->rollBack();
            if($e instanceof PDOException && $e->getCode()==='23000')fail('Este correo ya está registrado.',409);
            throw $e;
        }
        try {send_verification_code($pdo,$user,$email);$delivered=true;}
        catch(Throwable $e){error_log('BibliotecAPP registro: correo no enviado '.get_class($e));$delivered=false;}
        json_out(['ok'=>true,'verification_required'=>true,'email'=>$email,'email_sent'=>$delivered]);
    }
    if ($action==='verify_email' && $method==='POST') {
        if(user_id()) fail('La cuenta actual ya tiene una sesión activa.');
        $a=input();$email=registration_email(value($a,'email',190));$code=value($a,'code',6);
        $user=verify_registration_code(db(),$email,$code);
        session_regenerate_id(true);$_SESSION['user_id']=(int)$user['id'];$_SESSION['session_version']=1;
        unset($user['email_verificado_en']);
        json_out(['ok'=>true,'user'=>$user]);
    }
    if ($action==='resend_verification' && $method==='POST') {
        $email=registration_email(value(input(),'email',190));
        $st=db()->prepare('SELECT id,email_verificado_en FROM usuarios WHERE email=? LIMIT 1');
        $st->execute([$email]);$user=$st->fetch();
        if($user && $user['email_verificado_en']===null) {
            try {send_verification_code(db(),(int)$user['id'],$email);}
            catch(Throwable $e) {
                if($e instanceof RuntimeException && str_starts_with($e->getMessage(),'Espera ')) throw $e;
                if($e instanceof RuntimeException && str_starts_with($e->getMessage(),'Has alcanzado')) throw $e;
                error_log('BibliotecAPP reenvio: '.get_class($e));
                fail('No se pudo enviar el código. Revisa SMTP y vuelve a intentarlo.',503);
            }
        }
        json_out(['ok'=>true,'message'=>'Si hay una cuenta pendiente para ese correo, recibirás un código.']);
    }
    if ($action==='login' && $method==='POST') {
        $a=input();
        $email=mb_strtolower(value($a,'email',190),'UTF-8');
        $password=(string)($a['password']??'');
        $user=login_guard_authenticate(db(), $email, $password);
        $status=db()->prepare('SELECT bloqueado_en,eliminado_en FROM usuarios WHERE id=?');
        $status->execute([$user['id']]);$active=$status->fetch();
        if(!$active || $active['eliminado_en']!==null || $active['bloqueado_en']!==null)fail('Esta cuenta está desactivada.',403);
        if($user['email_verificado_en']===null)
            json_out(['ok'=>false,'error'=>'Debes verificar tu correo antes de entrar.','code'=>'EMAIL_NOT_VERIFIED'],403);
        unset($user['email_verificado_en']);
        session_regenerate_id(true); $_SESSION['user_id']=(int)$user['id'];
        $sv=db()->prepare('SELECT session_version FROM usuarios WHERE id=?');$sv->execute([(int)$user['id']]);$_SESSION['session_version']=(int)$sv->fetchColumn();
        unset($user['password_hash']); json_out(['ok'=>true,'user'=>$user]);
    }
    if ($action==='logout' && $method==='POST') {
        $_SESSION=[];session_regenerate_id(true);json_out(['ok'=>true]);
    }
    if ($action==='invite_info' && $method==='GET') {
        $token=(string)($_GET['token']??'');
        if (!preg_match('/^[a-f0-9]{64}$/',$token)) fail('Invitación inválida.',404);
        $st=db()->prepare('SELECT b.nombre,i.expira_en FROM biblioteca_invitaciones i JOIN bibliotecas b ON b.id=i.biblioteca_id WHERE i.token_hash=? AND i.usado_en IS NULL AND i.expira_en>NOW()');
        $st->execute([hash('sha256',$token)]);$info=$st->fetch();
        if (!$info) fail('La invitación ha caducado o ya se ha utilizado.',410);
        json_out(['ok'=>true,'invitation'=>$info]);
    }
    // v0.2.55: enlace individual para compartir por WhatsApp, sin fijar un email
    // (el registro exige email propio y verificación, como cualquier alta).
    if ($action==='registration_invite_whatsapp_create' && $method==='POST') {
        require_account_manager();
        // require_account_manager() validates the current instance's configured administrator.
        if (!account_is_manager()) fail('Sólo la cuenta administradora autorizada puede generar invitaciones.',403);
        $count=db()->prepare('SELECT COUNT(*) FROM app_invitaciones_registro WHERE creado_por=? AND email IS NULL AND creado_en>DATE_SUB(NOW(), INTERVAL 1 HOUR)');
        $count->execute([user_id()]);
        if((int)$count->fetchColumn()>=15)fail('Has generado demasiadas invitaciones. Inténtalo dentro de una hora.',429);
        $token=bin2hex(random_bytes(32));$url=registration_public_url($token);
        db()->prepare('INSERT INTO app_invitaciones_registro (email,token_hash,creado_por,expira_en) VALUES (NULL,?,?,DATE_ADD(NOW(),INTERVAL 7 DAY))')
            ->execute([hash('sha256',$token),user_id()]);
        json_out(['ok'=>true,'url'=>$url,'message'=>'Enlace generado para compartir por WhatsApp.']);
    }
    if ($action==='registration_invite_create' && $method==='POST') {
        require_account_manager(); // Permiso de administración y comprobación adicional de identidad.
        if (!account_is_manager()) fail('Sólo la cuenta administradora autorizada puede invitar a registrarse.',403);
        $a=input();$email=registration_email(value($a,'email',190));
        $st=db()->prepare('SELECT id FROM usuarios WHERE email=? LIMIT 1');$st->execute([$email]);
        if($st->fetchColumn())fail('Ya existe una cuenta con ese correo.',409);
        // Evita envíos ilimitados a una dirección concreta.
        $st=db()->prepare('SELECT COUNT(*) FROM app_invitaciones_registro WHERE email=? AND creado_en>DATE_SUB(NOW(),INTERVAL 1 HOUR)');
        $st->execute([$email]);if((int)$st->fetchColumn()>=3)fail('Espera antes de volver a invitar a esta dirección.',429);
        $token=bin2hex(random_bytes(32));$url=registration_public_url($token);
        $pdo=db();$pdo->prepare('INSERT INTO app_invitaciones_registro (email,token_hash,creado_por,expira_en) VALUES (?,?,?,DATE_ADD(NOW(),INTERVAL 7 DAY))')
            ->execute([$email,hash('sha256',$token),user_id()]);
        $invId=(int)$pdo->lastInsertId();
        try {
            send_registration_mail($email,'Invitación para registrarte en BibliotecAPP',
                "Te han invitado a crear una cuenta en BibliotecAPP.\n\nAbre este enlace para registrarte:\n{$url}\n\nCaduca en 7 días y es de un solo uso.\nSi no lo esperabas, ignora el mensaje.");
        } catch(Throwable $e) {
            $pdo->prepare('DELETE FROM app_invitaciones_registro WHERE id=? AND usado_en IS NULL')->execute([$invId]);
            fail($e->getMessage(),503);
        }
        json_out(['ok'=>true,'message'=>'Invitación enviada por correo electrónico.']);
    }
    require_user();

    // v0.2.30: cambio de contraseña; se invalida cualquier otra sesión previa.
    if ($action==='password_change' && $method==='POST') {
        $id=require_user();$a=input();$old=(string)($a['actual']??'');$fresh=(string)($a['nueva']??'');
        if(strlen($fresh)<10 || strlen($fresh)>200)fail('La contraseña nueva debe tener entre 10 y 200 caracteres.');
        if($fresh!==(string)($a['confirmar']??''))fail('Las contraseñas nuevas no coinciden.');
        if(hash_equals($old,$fresh))fail('La nueva contraseña debe ser distinta de la anterior.');
        $pdo=db();$s=$pdo->prepare('SELECT email FROM usuarios WHERE id=? AND eliminado_en IS NULL');$s->execute([$id]);$email=$s->fetchColumn();
        if(!$email)fail('Cuenta no disponible.',403);
        $verified=login_guard_authenticate($pdo,(string)$email,$old);
        if((int)$verified['id']!==$id)fail('La contraseña actual no es correcta.',403);
        $pdo->prepare('UPDATE usuarios SET password_hash=?,session_version=session_version+1 WHERE id=?')->execute([password_hash($fresh,PASSWORD_DEFAULT),$id]);
        $s=$pdo->prepare('SELECT session_version FROM usuarios WHERE id=?');$s->execute([$id]);
        session_regenerate_id(true);$_SESSION['session_version']=(int)$s->fetchColumn();
        json_out(['ok'=>true,'message'=>'Contraseña actualizada. Las otras sesiones dejarán de estar autorizadas.']);
    }
    if ($action==='avatar_remove' && $method==='POST') {
        avatar_remove(db(),require_user());json_out(['ok'=>true,'message'=>'Foto eliminada.']);
    }
    if ($action==='reader_profile' && $method==='GET') {
        $id=require_user();$counts=reader_shared_counts(db(),[$id]);
        $st=db()->prepare('SELECT avatar_archivo FROM usuarios WHERE id=?');$st->execute([$id]);
        json_out(['ok'=>true,'lector'=>reader_level($counts[$id]??0),'tiene_avatar'=>avatar_filename_valid($st->fetchColumn())]);
    }
    // v0.2.22: permisos de administración de cuentas verificados en el servidor.
    if ($action==='admin_users' && $method==='GET') {
        require_account_manager();
        $st=db()->query('SELECT u.id,u.nombre,u.email,u.creado_en,u.email_verificado_en,u.bloqueado_en,u.eliminado_en,(SELECT COUNT(*) FROM bibliotecas b WHERE b.propietario_id=u.id) AS bibliotecas_propias,(SELECT COUNT(*) FROM biblioteca_usuarios bu WHERE bu.usuario_id=u.id) AS membresias,(SELECT COUNT(*) FROM ejemplares e WHERE e.propietario_usuario_id=u.id AND e.eliminado_en IS NULL) AS ejemplares FROM usuarios u ORDER BY (u.eliminado_en IS NOT NULL),u.id');
        json_out(['ok'=>true,'users'=>$st->fetchAll()]);
    }
    if ($action==='account_info' && $method==='GET') {
        $target=(int)($_GET['usuario_id']??user_id());
        if($target!==user_id()) require_account_manager();
        $data=account_info(db(),$target);
        if(!$data)fail('Usuario no encontrado.',404);
        json_out(['ok'=>true,'account'=>$data,'es_admin_usuarios'=>account_is_manager()]);
    }
    if ($action==='admin_account_block' && $method==='POST') {
        require_account_manager();$a=input();$target=(int)($a['usuario_id']??0);$block=(bool)($a['bloquear']??false);
        if($target<=0 || $target===user_id())fail('No puedes bloquear tu propia cuenta administradora.',403);
        $st=db()->prepare('UPDATE usuarios SET bloqueado_en=IF(?,NOW(),NULL) WHERE id=? AND eliminado_en IS NULL');
        $st->execute([$block?1:0,$target]);
        if(!$st->rowCount()) {
            $s=db()->prepare('SELECT id FROM usuarios WHERE id=? AND eliminado_en IS NULL');$s->execute([$target]);
            if(!$s->fetchColumn())fail('Cuenta inexistente o dada de baja.',404);
        }
        json_out(['ok'=>true,'message'=>$block?'Acceso bloqueado.':'Acceso reactivado.']);
    }
    if ($action==='account_delete' && $method==='POST') {
        $a=input();$target=(int)($a['usuario_id']??user_id());$asManager=$target!==user_id();
        if($asManager)require_account_manager();
        if(!$asManager && account_is_manager())fail('Primero debes designar otro administrador de la aplicación.',403);
        if(value($a,'confirmacion',20)!=='ELIMINAR')fail('Escribe ELIMINAR para confirmar.');
        $st=db()->prepare('SELECT email FROM usuarios WHERE id=? AND eliminado_en IS NULL');$st->execute([$target]);$targetEmail=$st->fetchColumn();
        if(!$targetEmail)fail('La cuenta no existe o ya está eliminada.',404);
        if($asManager && mb_strtolower((string)($a['email_confirmado']??''),'UTF-8')!==mb_strtolower((string)$targetEmail,'UTF-8'))fail('Escribe el correo de la cuenta que quieres eliminar.');
        // Reutilizar los límites de intentos del login para esta acción sensible.
        $st=db()->prepare('SELECT email FROM usuarios WHERE id=?');$st->execute([user_id()]);
        login_guard_authenticate(db(),(string)$st->fetchColumn(),(string)($a['password']??''));
        account_safe_delete(db(),$target);
        // La baja también borra la imagen privada de su perfil.
        avatar_remove(db(),$target);
        if(!$asManager){unset($_SESSION['user_id'],$_SESSION['session_version']);session_regenerate_id(true);}
        json_out(['ok'=>true,'message'=>'Cuenta dada de baja y datos personales anonimizados.']);
    }
    if ($action==='library_transfer' && $method==='POST') {
        $a=input();$libId=(int)($a['biblioteca_id']??0);$target=(int)($a['usuario_id']??0);
        if($libId<=0 || $target<=0)fail('Selecciona una biblioteca y un miembro de destino.');
        $pdo=db();$pdo->beginTransaction();
        try{
            $s=$pdo->prepare('SELECT propietario_id FROM bibliotecas WHERE id=? FOR UPDATE');$s->execute([$libId]);$owner=(int)$s->fetchColumn();
            if(!$owner){$pdo->rollBack();fail('Biblioteca no encontrada.',404);}
            if($owner!==user_id() && !account_is_manager()){$pdo->rollBack();fail('No tienes permisos para transferir esta biblioteca.',403);}
            if($owner===$target){$pdo->rollBack();fail('El destinatario ya es propietario.');}
            $s=$pdo->prepare('SELECT u.id FROM biblioteca_usuarios bu JOIN usuarios u ON u.id=bu.usuario_id WHERE bu.biblioteca_id=? AND bu.usuario_id=? AND u.bloqueado_en IS NULL AND u.eliminado_en IS NULL');
            $s->execute([$libId,$target]);
            if(!$s->fetchColumn()){$pdo->rollBack();fail('El destinatario debe ser un miembro activo de la biblioteca.',403);}
            $fed=$pdo->prepare('SELECT COUNT(*) FROM comunidad_bibliotecas WHERE biblioteca_id=?');$fed->execute([$libId]);
            if((int)$fed->fetchColumn()>0){$pdo->rollBack();fail('Desvincula primero esta biblioteca de sus comunidades antes de transferirla.',409);}
            $pdo->prepare('UPDATE bibliotecas SET propietario_id=? WHERE id=?')->execute([$target,$libId]);
            $pdo->prepare("UPDATE biblioteca_usuarios SET rol='editor' WHERE biblioteca_id=? AND usuario_id=?")->execute([$libId,$owner]);
            $pdo->prepare("UPDATE biblioteca_usuarios SET rol='propietario' WHERE biblioteca_id=? AND usuario_id=?")->execute([$libId,$target]);
            $pdo->commit();
        }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
        json_out(['ok'=>true,'message'=>'Administración de la biblioteca transferida.']);
    }

    if (in_array($action,['library_reset','library_delete'],true))library_management_route($action,$method);
    if ($action==='libraries' && $method==='GET') {
        $st=db()->prepare('SELECT b.id,b.nombre,bu.rol,b.propietario_id FROM bibliotecas b JOIN biblioteca_usuarios bu ON bu.biblioteca_id=b.id WHERE bu.usuario_id=? AND b.eliminado_en IS NULL ORDER BY b.id');
        $st->execute([user_id()]);
        json_out(['ok'=>true,'libraries'=>$st->fetchAll()]);
    }
    if ($action==='library_create' && $method==='POST') {
        $a=input(); $name=value($a,'nombre',150);
        if (!$name) fail('Pon un nombre a la biblioteca.');
        $pdo=db();$pdo->beginTransaction();
        try {
            $pdo->prepare('INSERT INTO bibliotecas (nombre,propietario_id) VALUES (?,?)')->execute([$name,user_id()]);
            $id=(int)$pdo->lastInsertId();
            $pdo->prepare("INSERT INTO biblioteca_usuarios (biblioteca_id,usuario_id,rol) VALUES (?,?,'propietario')")->execute([$id,user_id()]);
            $pdo->commit();
        }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
        json_out(['ok'=>true,'id'=>$id]);
    }
    if ($action==='invite_accept' && $method==='POST') {
        $a=input();$token=value($a,'token',64);
        if (!preg_match('/^[a-f0-9]{64}$/',$token)) fail('Enlace de invitación inválido.',404);
        $pdo=db();$pdo->beginTransaction();
        try{
            $st=$pdo->prepare('SELECT id,biblioteca_id,usado_en FROM biblioteca_invitaciones WHERE token_hash=? AND expira_en>NOW() FOR UPDATE');
            $st->execute([hash('sha256',$token)]);$inv=$st->fetch();
            if (!$inv || $inv['usado_en']!==null) {
                $pdo->rollBack();fail('La invitación ha caducado o ya se ha utilizado.',410);
            }
            $lib=(int)$inv['biblioteca_id'];
            if (!user_is_member($lib,user_id())) {
                $pdo->prepare("INSERT INTO biblioteca_usuarios (biblioteca_id,usuario_id,rol) VALUES (?,?,'editor')")->execute([$lib,user_id()]);
            }
            $pdo->prepare('UPDATE biblioteca_invitaciones SET usado_por=?,usado_en=NOW() WHERE id=?')->execute([user_id(),$inv['id']]);
            $pdo->commit();
        }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
        json_out(['ok'=>true,'biblioteca_id'=>$lib]);
    }

    // Amistades retiradas del producto. No se autoriza acceso al catálogo antiguo.
    if (str_starts_with($action,'friend_')) fail('Las amistades se han sustituido por la comunidad global.',410);
    if (in_array($action,['reading_overview','community_updates','community_updates_ack'],true)) reading_overview_route($action,$method);
    if (str_starts_with($action,'global_')) global_route($action,$method);
    if ($action==='loans_overview') loans_overview_route($method);
    // Los grupos antiguos siguen almacenados para poder consultar el historial,
    // pero ya no se permite compartir, buscar ni administrar comunidades privadas.
    if (str_starts_with($action,'community_')) fail('Las comunidades privadas ya no están disponibles.',410);
    if (str_starts_with($action,'mailbox_')) mailbox_route($action,$method);

    $lib=library_context();$libId=(int)$lib['id'];
    if ($action==='genres' && $method==='GET') json_out(['ok'=>true,'genres'=>genre_catalog(db(),$libId)]);
    if ($action==='genre_create' && $method==='POST') fail('Los géneros personalizados ya no están disponibles.',403);
    if ($action==='personal_rating_set' && $method==='POST') {
        $a=input();$edition=(int)($a['edicion_id']??0);
        $st=db()->prepare('SELECT 1 FROM ejemplares WHERE biblioteca_id=? AND edicion_id=? AND eliminado_en IS NULL LIMIT 1');
        $st->execute([$libId,$edition]);if(!$st->fetchColumn())fail('Libro no disponible en esta biblioteca.',404);
        $rating=personal_rating_value($a);
        $pdo=db();$pdo->beginTransaction();
        try{save_personal_rating($pdo,$libId,$edition,user_id(),$rating);$pdo->commit();}
        catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
        json_out(['ok'=>true,'valoracion_personal'=>$rating]);
    }
    if ($action==='members' && $method==='GET') {
        $st=db()->prepare('SELECT u.id,u.nombre,u.email,bu.rol FROM biblioteca_usuarios bu JOIN usuarios u ON u.id=bu.usuario_id WHERE bu.biblioteca_id=? ORDER BY FIELD(bu.rol,\'propietario\',\'editor\',\'lector\'),u.nombre,u.id');
        $st->execute([$libId]);
        json_out(['ok'=>true,'members'=>$st->fetchAll(),'library'=>$lib]);
    }
    if ($action==='library_rename' && $method==='POST') {
        require_owner_role($lib); $a=input(); $name=value($a,'nombre',150);
        if (!$name) fail('El nombre no puede estar vacío.');
        db()->prepare('UPDATE bibliotecas SET nombre=? WHERE id=?')->execute([$name,$libId]);
        json_out(['ok'=>true]);
    }
    if ($action==='member_remove' && $method==='POST') {
        require_owner_role($lib);$a=input();$target=(int)($a['usuario_id']??0);
        if ($target<=0 || $target===(int)$lib['propietario_id']) fail('No puedes retirar al propietario de la biblioteca.');
        $st=db()->prepare('DELETE FROM biblioteca_usuarios WHERE biblioteca_id=? AND usuario_id=? AND rol<>\'propietario\'');
        $st->execute([$libId,$target]);
        if (!$st->rowCount()) fail('No se ha encontrado a ese miembro.',404);
        json_out(['ok'=>true]);
    }
    // La invitación de biblioteca sirve ÚNICAMENTE para cuentas existentes.
    if ($action==='invite_create' && $method==='POST') {
        require_owner_role($lib);
        $token=bin2hex(random_bytes(32));
        db()->prepare('INSERT INTO biblioteca_invitaciones (biblioteca_id,token_hash,creado_por,expira_en) VALUES (?,?,?,DATE_ADD(NOW(),INTERVAL 7 DAY))')
            ->execute([$libId,hash('sha256',$token),user_id()]);
        json_out(['ok'=>true,'token'=>$token,'expires_in_days'=>7]);
    }
    if ($action==='cover_hardcover_candidates' && $method==='GET') {
        // Autenticación y permisos de biblioteca ya validados por library_context().
        $raw=value($_GET,'isbn',30);[$i13,$i10]=isbn_parts($raw);
        $coverTitle=value($_GET,'titulo',350);
        if ($raw!=='' && !$i13)fail('El ISBN no es válido.');
        if ($i13==='' && $coverTitle==='')fail('Indica un ISBN o un título.');
        $details=lookup_hardcover_cover_candidates_detail($i13,$i10,$coverTitle,value($_GET,'autores',500),value($_GET,'editorial',300));
        json_out(['ok'=>true]+$details);
    }
    if ($action==='cover_candidates' && $method==='GET') {
        // La biblioteca se verifica antes de consultar fuentes externas.
        $title=value($_GET,'titulo',350);
        $authors=value($_GET,'autores',500);
        $publisher=value($_GET,'editorial',300);
        $raw=value($_GET,'isbn',30);
        $i13='';$i10='';
        if ($raw!=='') {[$i13,$i10]=isbn_parts($raw);if(!$i13)fail('El ISBN no es válido.');}
        if ($title==='' && $i13==='')fail('Indica un título o ISBN.');
        $details=lookup_cover_candidates_detail($i13,$i10,$title,$authors,$publisher);
        json_out(['ok'=>true]+$details);
    }
    if ($action==='lookup' && $method==='GET') {
        $raw=trim((string)($_GET['isbn']??''));[$isbn13,$isbn10]=isbn_parts($raw);
        if (!$isbn13) fail('ISBN-10 o ISBN-13 no válido (comprueba el dígito de control).');
        $forceExternal = ($_GET['external'] ?? '') === '1';
        $book = $forceExternal ? null : catalog_match($isbn13,$isbn10,$libId);
        $cached=(bool)$book;
        if ($book) unset($book['id']);
        else $book=lookup_external($isbn13,$isbn10);
        $st=db()->prepare('SELECT e.propietario_usuario_id,u.nombre AS propietario,COUNT(*) AS cantidad FROM ejemplares e JOIN ediciones d ON d.id=e.edicion_id JOIN usuarios u ON u.id=e.propietario_usuario_id WHERE e.biblioteca_id=? AND d.isbn13=? AND e.eliminado_en IS NULL GROUP BY e.propietario_usuario_id,u.nombre ORDER BY u.nombre');
        $st->execute([$libId,$isbn13]);$owners=$st->fetchAll();
        if($book && $owners && !$forceExternal){
            // En búsquedas normales aplicamos las correcciones locales.
            // En una reconsulta externa NO ocultamos los datos recién recuperados.
            $st=db()->prepare('SELECT f.titulo,f.autores_texto AS autores,f.descripcion,f.editorial,f.anio_publicacion,f.paginas,f.genero FROM biblioteca_fichas f JOIN ediciones d ON d.id=f.edicion_id WHERE f.biblioteca_id=? AND d.isbn13=? LIMIT 1');
            $st->execute([$libId,$isbn13]);$override=$st->fetch();
            if($override) $book=array_merge($book,$override);
        }
        json_out(['ok'=>true,'found'=>(bool)$book,'isbn13'=>$isbn13,'isbn10'=>$isbn10,'book'=>$book,'cached'=>$cached,'existing'=>$owners]);
    }
    if ($action==='ratings' && $method==='GET') {
        $edition=(int)($_GET['edicion_id']??0);
        if ($edition<=0) fail('Edición no válida.');
        // Seguridad: solo consultar puntuaciones de libros de una biblioteca de la que es miembro.
        $st=db()->prepare('SELECT d.isbn13,d.isbn10 FROM ediciones d JOIN ejemplares e ON e.edicion_id=d.id WHERE d.id=? AND e.biblioteca_id=? AND e.eliminado_en IS NULL LIMIT 1');
        $st->execute([$edition,$libId]);$entry=$st->fetch();
        if (!$entry) fail('Libro no accesible.',404);
        if (!$entry['isbn13']) json_out(['ok'=>true,'valoraciones'=>[]]);
        try {
            $force=($_GET['forzar']??'')==='1';
            $ratings=edition_external_ratings(db(),$edition,(string)$entry['isbn13'],(string)($entry['isbn10']??''),null,null,$force);
        }catch(PDOException $e){
            if (str_contains($e->getMessage(),'valoraciones_externas'))
                fail('Falta la tabla de valoraciones. Ejecuta la migración SQL de la v0.2.13.',503);
            if (str_contains($e->getMessage(),'fuente') || str_contains($e->getMessage(),'Data truncated'))
                fail('Actualiza el ENUM de valoraciones con la migración SQL v0.2.16.',503);
            throw $e;
        }
        json_out(['ok'=>true,'valoraciones'=>$ratings]);
    }
    if ($action==='list' && $method==='GET') {
        $query=mb_substr(trim((string)($_GET['q']??'')),0,120);
        $page=max(1,min(100000,(int)($_GET['page']??1)));$limit=24;
        $genreRaw=trim((string)($_GET['generos']??''));
        $genreIds=[];
        if($genreRaw!=='') {
            if(!preg_match('/^[0-9]+(?:,[0-9]+)*$/',$genreRaw))fail('Filtro de géneros incorrecto.');
            $genreIds=array_values(array_unique(array_map('intval',explode(',',$genreRaw))));
            if(count($genreIds)>100||in_array(0,$genreIds,true))fail('Filtro de géneros incorrecto.');
        }
        $unclassified=($_GET['sin_clasificar']??'')==='1';
        $reading=trim((string)($_GET['lectura']??''));
        if(!in_array($reading,['','pendiente','leyendo','leido'],true))fail('Estado de lectura incorrecto.');
        $order=(string)($_GET['orden']??'recent');
        if(!in_array($order,['recent','title','author','rating'],true))fail('Ordenación incorrecta.');
        $focusId=max(0,(int)($_GET['focus_id']??0));
        $filter='e.biblioteca_id=:lib AND e.eliminado_en IS NULL';$params=['lib'=>$libId];
        if($genreIds || $unclassified){
            $clauses=[];
            if($genreIds){
                $ph=[];
                foreach($genreIds as $i=>$gid){$name='genre'.$i;$params[$name]=$gid;$ph[]=':'.$name;}
                $clauses[]='EXISTS (SELECT 1 FROM biblioteca_ficha_generos bg WHERE bg.biblioteca_id=e.biblioteca_id AND bg.edicion_id=e.edicion_id AND bg.genero_id IN ('.implode(',',$ph).'))';
            }
            if($unclassified)$clauses[]='NOT EXISTS (SELECT 1 FROM biblioteca_ficha_generos bg2 WHERE bg2.biblioteca_id=e.biblioteca_id AND bg2.edicion_id=e.edicion_id)';
            $filter.=' AND ('.implode(' OR ',$clauses).')';
        }
        if($reading!==''){
            $filter.=' AND EXISTS (SELECT 1 FROM ejemplares re WHERE re.biblioteca_id=e.biblioteca_id AND re.edicion_id=e.edicion_id AND re.eliminado_en IS NULL AND re.estado_lectura=:lectura)';
            $params['lectura']=$reading;
        }
        if ($query!=='') {
            $filter.=' AND (COALESCE(f.titulo,o.titulo) LIKE :q1 OR COALESCE(f.autores_texto,o.autores_texto) LIKE :q2 OR d.isbn13 LIKE :q3 OR d.isbn10 LIKE :q4)';
            $term='%'.$query.'%';$params += ['q1'=>$term,'q2'=>$term,'q3'=>$term,'q4'=>$term];
        }
        // Ordenación de toda la colección en SQL, ANTES de LIMIT/OFFSET.
        // La combinación usa MIN/MAX para funcionar también con ONLY_FULL_GROUP_BY en MySQL 5.7.
        $ratingJoin=$order==='rating'?' LEFT JOIN valoraciones_usuario vs ON vs.biblioteca_id=e.biblioteca_id AND vs.edicion_id=e.edicion_id AND vs.usuario_id=:sort_user':'';
        if($order==='rating')$params['sort_user']=user_id();
        $from=' FROM ejemplares e JOIN ediciones d ON d.id=e.edicion_id JOIN obras o ON o.id=d.obra_id LEFT JOIN biblioteca_fichas f ON f.biblioteca_id=e.biblioteca_id AND f.edicion_id=e.edicion_id'.$ratingJoin.' WHERE '.$filter;
        $sortSql=match($order){
            'title'=>'MIN(COALESCE(f.titulo,o.titulo)) ASC,e.edicion_id ASC',
            'author'=>'MIN(COALESCE(f.autores_texto,o.autores_texto)) ASC,MIN(COALESCE(f.titulo,o.titulo)) ASC,e.edicion_id ASC',
            'rating'=>'(MAX(vs.puntuacion) IS NULL) ASC,MAX(vs.puntuacion) DESC,MAX(e.creado_en) DESC,e.edicion_id DESC',
            default=>'MAX(e.creado_en) DESC,e.edicion_id DESC'
        };
        $st=db()->prepare('SELECT COUNT(DISTINCT e.edicion_id)'.$from);$st->execute($params);$total=(int)$st->fetchColumn();
        $pages=max(1,(int)ceil($total/$limit));$page=min($page,$pages);
        $focusFound=null;
        if($focusId>0){
            // Tras guardar una ficha buscamos su nueva página bajo el orden vigente.
            $positionStmt=db()->prepare('SELECT e.edicion_id'.$from.' GROUP BY e.edicion_id ORDER BY '.$sortSql);
            $positionStmt->execute($params);$position=0;$focusFound=false;
            while(($found=$positionStmt->fetchColumn())!==false){
                if((int)$found===$focusId){$page=(int)floor($position/$limit)+1;$focusFound=true;break;}
                $position++;
            }
            $positionStmt->closeCursor();
        }
        $st=db()->prepare('SELECT e.edicion_id,COUNT(*) AS num_ejemplares,MAX(e.creado_en) AS ultima_alta'.$from.' GROUP BY e.edicion_id ORDER BY '.$sortSql.' LIMIT :lim OFFSET :off');
        foreach($params as $k=>$v)$st->bindValue(':'.$k,$v,($k==='lib'||$k==='sort_user'||str_starts_with($k,'genre'))?PDO::PARAM_INT:PDO::PARAM_STR);
        $st->bindValue(':lim',$limit,PDO::PARAM_INT);$st->bindValue(':off',($page-1)*$limit,PDO::PARAM_INT);$st->execute();
        $rows=$st->fetchAll();$ids=array_map('intval',array_column($rows,'edicion_id'));
        if (!$ids) json_out(['ok'=>true,'items'=>[],'total'=>$total,'page'=>$page,'pages'=>$pages,'focus_found'=>$focusFound]);
        $marks=implode(',',array_fill(0,count($ids),'?'));
        $st=db()->prepare('SELECT d.id AS edicion_id,COALESCE(f.titulo,o.titulo) AS titulo,COALESCE(f.autores_texto,o.autores_texto) AS autores,COALESCE(f.descripcion,o.descripcion) AS descripcion,COALESCE(f.editorial,d.editorial) AS editorial,COALESCE(f.anio_publicacion,d.anio_publicacion) AS anio_publicacion,COALESCE(f.paginas,d.paginas) AS paginas,f.genero,vu.puntuacion AS valoracion_personal,CASE WHEN cp.edicion_id IS NOT NULL THEN cp.portada_url ELSE d.portada_url END AS portada_url,d.isbn13,d.isbn10 FROM ediciones d JOIN obras o ON o.id=d.obra_id LEFT JOIN biblioteca_fichas f ON f.biblioteca_id=? AND f.edicion_id=d.id LEFT JOIN biblioteca_portadas cp ON cp.biblioteca_id=? AND cp.edicion_id=d.id LEFT JOIN valoraciones_usuario vu ON vu.biblioteca_id=? AND vu.edicion_id=d.id AND vu.usuario_id=? WHERE d.id IN ('.$marks.')');
        $st->execute(array_merge([$libId,$libId,$libId,user_id()],$ids));$metadata=[];foreach($st->fetchAll() as $m)$metadata[(int)$m['edicion_id']]=$m;
        // Cargar primero los ejemplares como en v0.2.27.1: el catalogo nunca debe depender
        // de una consulta correlacionada de la federacion, que puede fallar en MySQL 5.7.
        $st=db()->prepare('SELECT e.id,e.edicion_id,e.notas,e.ubicacion,e.estado_lectura,e.compartido_global,e.creado_en,e.propietario_usuario_id,e.registrado_por_usuario_id,up.nombre AS propietario_nombre,ur.nombre AS registrado_por_nombre,p.id AS prestamo_id,p.prestado_a,p.fecha_prestamo,p.fecha_prevista FROM ejemplares e JOIN usuarios up ON up.id=e.propietario_usuario_id JOIN usuarios ur ON ur.id=e.registrado_por_usuario_id LEFT JOIN prestamos p ON p.id=(SELECT MAX(p2.id) FROM prestamos p2 WHERE p2.ejemplar_id=e.id AND p2.fecha_devolucion IS NULL) WHERE e.biblioteca_id=? AND e.edicion_id IN ('.$marks.') AND e.eliminado_en IS NULL ORDER BY e.creado_en DESC,e.id DESC');
        $st->execute(array_merge([$libId],$ids));$copies=[];
        foreach($st->fetchAll() as $c){
            // null = estado aun no disponible; 0/1 = confirmado.
            $c['compartido_en_comunidad']=null;
            $copies[(int)$c['edicion_id']][]=$c;
        }
        // Visibilidad global procede directamente de cada ejemplar; nunca del grupo privado.
        foreach($copies as &$editionCopies){
            foreach($editionCopies as &$copy){$copy['compartido_en_comunidad']=(int)$copy['compartido_global'];}
            unset($copy);
        }
        unset($editionCopies);
        $genreStmt=db()->prepare('SELECT bg.edicion_id,g.id,g.nombre,g.color FROM biblioteca_ficha_generos bg JOIN biblioteca_generos g ON g.id=bg.genero_id AND g.biblioteca_id=bg.biblioteca_id WHERE bg.biblioteca_id=? AND bg.edicion_id IN ('.$marks.') ORDER BY bg.posicion,g.id');
        $genreStmt->execute(array_merge([$libId],$ids));$genresByEdition=[];
        foreach($genreStmt->fetchAll() as $g){$eid=(int)$g['edicion_id'];unset($g['edicion_id']);$genresByEdition[$eid][]=$g;}
        $items=[];foreach($rows as $r){$id=(int)$r['edicion_id'];$items[]=array_merge($metadata[$id],['generos'=>$genresByEdition[$id]??[],'num_ejemplares'=>(int)$r['num_ejemplares'],'ejemplares'=>$copies[$id]??[]]);}
        $ratingStmt=db()->prepare('SELECT edicion_id,fuente,puntuacion,votos,estado,referencia,consultado_en FROM valoraciones_externas WHERE edicion_id IN ('.$marks.')');
        $ratingStmt->execute($ids);$ratingMap=[];
        foreach ($ratingStmt->fetchAll() as $r) {
            // Misma caducidad que src/ratings.php: no bloquear 12 h errores de Open Library.
            $is429=$r['estado']==='error' && str_starts_with((string)($r['referencia']??''),'HTTP 429');
            $ttl=$is429 ? 900 : ($r['estado']==='error' ? 3600 : ($r['estado']==='sin_datos' ? 86400 : 30*86400));
            $legacyError=$r['estado']==='error' && (empty($r['referencia']) || str_starts_with((string)$r['referencia'],'Hardcover sin configurar'));
            $fresh=!$legacyError && strtotime((string)$r['consultado_en'])>time()-$ttl;
            $ratingMap[(int)$r['edicion_id']][$r['fuente']]=[
                'puntuacion'=>$r['puntuacion'],'votos'=>$r['votos'],'estado'=>$r['estado'],
                'referencia'=>$r['referencia'],'actualizado'=>$fresh
            ];
        }
        foreach ($items as &$entry) {
            $stored=$ratingMap[(int)$entry['edicion_id']]??[];
            $entry['valoraciones']=array_intersect_key($stored,array_flip(['openlibrary','hardcover']));
        }
        unset($entry);
        json_out(['ok'=>true,'items'=>$items,'total'=>$total,'page'=>$page,'pages'=>$pages,'focus_found'=>$focusFound]);
    }
    if ($action==='add' && $method==='POST') {
        library_context(true);$a=input();
        $title=value($a,'titulo',350);if(!$title)fail('Es obligatorio introducir el título.');
        $authors=value($a,'autores',500);$publisher=value($a,'editorial',250);
        $year=value($a,'anio_publicacion',40);$description=value($a,'descripcion',15000);$pages=submitted_pages($a);$genreIds=genre_ids_input($a);validate_genres(db(),$libId,$genreIds);$genre=legacy_first_genre(db(),$libId,$genreIds);$personalRating=personal_rating_value($a);
        $cover=value($a,'portada_url',900);
        if ($cover && (!filter_var($cover,FILTER_VALIDATE_URL) || !str_starts_with($cover,'https://'))) $cover='';
        $source=value($a,'fuente',20);if(!in_array($source,['openlibrary','googlebooks','bne','manual'],true))$source='manual';
        $raw=value($a,'isbn',30);$isbn13=null;$isbn10=null;
        if ($raw!=='') {[$i13,$i10]=isbn_parts($raw);if(!$i13)fail('ISBN no válido.');$isbn13=$i13;$isbn10=$i10?:null;}
        $notes=value($a,'notas',5000);$loc=value($a,'ubicacion',180);
        $owner=(int)($a['propietario_usuario_id']??user_id());
        if ($owner<=0 || !user_is_member($libId,$owner)) fail('El propietario debe ser un miembro de esta biblioteca.',403);
        $confirm=($a['confirmar_segundo_ejemplar']??false)===true;
        $chosenCover=selected_cover($a);
        $existingEdition=(int)($a['edicion_id']??0);
        $pdo=db();$pdo->beginTransaction();
        try {
            // Bloquea el alta en la biblioteca: dos sesiones no omiten la comprobación de copias.
            $st=$pdo->prepare('SELECT id FROM bibliotecas WHERE id=? FOR UPDATE');$st->execute([$libId]);
            $edition=null;
            if($existingEdition>0){
                // Una copia de una ficha sin ISBN debe reutilizar esa edición, no crear otra.
                $st=$pdo->prepare('SELECT d.id,d.isbn13 FROM ediciones d JOIN ejemplares e ON e.edicion_id=d.id WHERE d.id=? AND e.biblioteca_id=? AND e.eliminado_en IS NULL LIMIT 1 FOR UPDATE');
                $st->execute([$existingEdition,$libId]);$selected=$st->fetch();
                if(!$selected) {$pdo->rollBack();fail('La ficha original ya no está disponible en esta biblioteca.',404);}
                if (($selected['isbn13']??null)!==$isbn13) {$pdo->rollBack();fail('El ISBN no coincide con la ficha seleccionada.',400);}
                $edition=(int)$selected['id'];
            }
            if(!$edition && $isbn13!==null){
                $st=$pdo->prepare('SELECT id FROM ediciones WHERE isbn13=? LIMIT 1 FOR UPDATE');$st->execute([$isbn13]);
                $edition=$st->fetchColumn();
            }
            if (!$edition) {
                $pdo->exec('SAVEPOINT edition_insert');
                try {
                    $pdo->prepare('INSERT INTO obras (titulo,autores_texto,descripcion) VALUES (?,?,?)')->execute([$title,$authors?:null,$description?:null]);
                    $work=(int)$pdo->lastInsertId();
                    $pdo->prepare('INSERT INTO ediciones (obra_id,isbn13,isbn10,editorial,anio_publicacion,paginas,portada_url,fuente) VALUES (?,?,?,?,?,?,?,?)')->execute([$work,$isbn13,$isbn10,$publisher?:null,$year?:null,$pages,$cover?:null,$source]);
                    $edition=(int)$pdo->lastInsertId();
                }catch(PDOException $e){
                    if($isbn13===null || $e->getCode()!=='23000')throw $e;
                    $pdo->exec('ROLLBACK TO SAVEPOINT edition_insert');
                    $st=$pdo->prepare('SELECT id FROM ediciones WHERE isbn13=? LIMIT 1 FOR UPDATE');$st->execute([$isbn13]);
                    $edition=$st->fetchColumn();if(!$edition)throw $e;
                }
            }
            $st=$pdo->prepare('SELECT COUNT(*) FROM ejemplares WHERE biblioteca_id=? AND edicion_id=? AND propietario_usuario_id=? AND eliminado_en IS NULL');
            $st->execute([$libId,$edition,$owner]);
            if ((int)$st->fetchColumn()>0 && !$confirm) {
                $pdo->rollBack();json_out(['ok'=>false,'error'=>'Esa persona ya tiene un ejemplar registrado. Confirma si realmente tiene otro.','code'=>'duplicate_owner'],409);
            }
            $pdo->prepare('INSERT INTO ejemplares (biblioteca_id,edicion_id,propietario_usuario_id,registrado_por_usuario_id,notas,ubicacion) VALUES (?,?,?,?,?,?)')
                ->execute([$libId,$edition,$owner,user_id(),$notes?:null,$loc?:null]);
            $id=(int)$pdo->lastInsertId();
            if ($genre!==null) {
                // La clasificación es local. Si existe ficha previa no se pisan las
                // correcciones bibliográficas ni el género elegido anteriormente.
                $pdo->prepare('INSERT INTO biblioteca_fichas (biblioteca_id,edicion_id,titulo,autores_texto,descripcion,editorial,anio_publicacion,paginas,genero,modificado_por) VALUES (?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE genero=COALESCE(genero,VALUES(genero))')
                    ->execute([$libId,$edition,$title,$authors,$description?:null,$publisher?:null,$year?:null,$pages,$genre,user_id()]);
            }
            // Añadir un segundo ejemplar no debe reemplazar la clasificación existente.
            if($genreIds){
                $s=$pdo->prepare('SELECT COUNT(*) FROM biblioteca_ficha_generos WHERE biblioteca_id=? AND edicion_id=?');
                $s->execute([$libId,$edition]);
                if((int)$s->fetchColumn()===0)replace_book_genres($pdo,$libId,(int)$edition,$genreIds);
            }
            if($personalRating!==null)save_personal_rating($pdo,$libId,(int)$edition,user_id(),$personalRating);
            if ($chosenCover!==null) store_library_cover($pdo,$libId,(int)$edition,user_id(),$chosenCover);
            $pdo->commit();
        }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
        json_out(['ok'=>true,'id'=>$id,'edicion_id'=>(int)$edition]);
    }
    if ($action==='owner_change' && $method==='POST') {
        require_owner_role($lib);
        $a=input();$copy=(int)($a['id']??0);$owner=(int)($a['propietario_usuario_id']??0);
        if($copy<=0||$owner<=0||!user_is_member($libId,$owner)) fail('Selecciona un propietario que pertenezca a esta biblioteca.',403);
        $pdo=db();$pdo->beginTransaction();
        try{
            $s=$pdo->prepare('SELECT propietario_usuario_id FROM ejemplares WHERE id=? AND biblioteca_id=? AND eliminado_en IS NULL FOR UPDATE');
            $s->execute([$copy,$libId]);$oldOwner=$s->fetchColumn();
            if($oldOwner===false){$pdo->rollBack();fail('Ejemplar no encontrado.',404);}
            if((int)$oldOwner!==$owner)$pdo->prepare('DELETE FROM comunidad_ejemplares WHERE ejemplar_id=?')->execute([$copy]);
            $pdo->prepare('UPDATE ejemplares SET propietario_usuario_id=?,compartido_global=1 WHERE id=? AND biblioteca_id=? AND eliminado_en IS NULL')->execute([$owner,$copy,$libId]);
            $pdo->commit();
        }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
        // Sin cambios también es válido. El registrado_por_usuario_id es inmutable.
        json_out(['ok'=>true]);
    }
    if ($action==='edition_update' && $method==='POST') {
        library_context(true);$a=input();$edition=(int)($a['edicion_id']??0);
        $st=db()->prepare('SELECT 1 FROM ejemplares WHERE biblioteca_id=? AND edicion_id=? AND eliminado_en IS NULL LIMIT 1');
        $st->execute([$libId,$edition]);if(!$st->fetchColumn())fail('Ficha no disponible en esta biblioteca.',404);
        $title=value($a,'titulo',350);if(!$title)fail('El título es obligatorio.');
        $authors=value($a,'autores',500);$desc=value($a,'descripcion',15000);
        $publisher=value($a,'editorial',250);$year=value($a,'anio_publicacion',40);$pages=submitted_pages($a);$genreIds=genre_ids_input($a);validate_genres(db(),$libId,$genreIds);$genre=legacy_first_genre(db(),$libId,$genreIds);
        $chosenCover=selected_cover($a);
        $pdo=db();$pdo->beginTransaction();
        try {
            $pdo->prepare('INSERT INTO biblioteca_fichas (biblioteca_id,edicion_id,titulo,autores_texto,descripcion,editorial,anio_publicacion,paginas,genero,modificado_por) VALUES (?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE titulo=VALUES(titulo),autores_texto=VALUES(autores_texto),descripcion=VALUES(descripcion),editorial=VALUES(editorial),anio_publicacion=VALUES(anio_publicacion),paginas=VALUES(paginas),genero=VALUES(genero),modificado_por=VALUES(modificado_por)')->execute([$libId,$edition,$title,$authors,$desc,$publisher,$year,$pages,$genre,user_id()]);
            replace_book_genres($pdo,$libId,$edition,$genreIds);
            if ($chosenCover!==null) store_library_cover($pdo,$libId,$edition,user_id(),$chosenCover);
            $pdo->commit();
        }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
        json_out(['ok'=>true]);
    }
    // v0.2.11: guarda en una transacción la ficha de la biblioteca y los ejemplares modificados.
    if ($action==='record_save' && $method==='POST') {
        library_context(true);$a=input();$edition=(int)($a['edicion_id']??0);
        if($edition<=0)fail('Falta la edición del libro.');
        $title=value($a,'titulo',350);if(!$title)fail('El título es obligatorio.');
        $authors=value($a,'autores',500);$desc=value($a,'descripcion',15000);
        $publisher=value($a,'editorial',250);$year=value($a,'anio_publicacion',40);
        $pages=submitted_pages($a);$genreIds=genre_ids_input($a);validate_genres(db(),$libId,$genreIds);$genre=legacy_first_genre(db(),$libId,$genreIds);$personalRating=personal_rating_value($a);$chosenCover=selected_cover($a);
        $updates=$a['ejemplares']??[];
        if(!is_array($updates) || count($updates)>100)fail('Listado de ejemplares incorrecto.');
        $pdo=db();$pdo->beginTransaction();
        try {
            $st=$pdo->prepare('SELECT id FROM ejemplares WHERE biblioteca_id=? AND edicion_id=? AND eliminado_en IS NULL LIMIT 1 FOR UPDATE');
            $st->execute([$libId,$edition]);
            if(!$st->fetchColumn()){$pdo->rollBack();fail('Esta ficha ya no está disponible en la biblioteca.',404);}
            $seen=[];
            $get=$pdo->prepare('SELECT id,propietario_usuario_id FROM ejemplares WHERE id=? AND biblioteca_id=? AND edicion_id=? AND eliminado_en IS NULL FOR UPDATE');
            $write=$pdo->prepare('UPDATE ejemplares SET notas=?,ubicacion=?,estado_lectura=?,propietario_usuario_id=?,compartido_global=IF(propietario_usuario_id<>?,1,compartido_global) WHERE id=? AND biblioteca_id=? AND edicion_id=? AND eliminado_en IS NULL');
            foreach($updates as $item){
                if(!is_array($item)){$pdo->rollBack();fail('Datos de ejemplar incorrectos.');}
                $id=(int)($item['id']??0);
                if($id<=0 || isset($seen[$id])){$pdo->rollBack();fail('Identificador de ejemplar incorrecto o repetido.');}
                $seen[$id]=true;
                $get->execute([$id,$libId,$edition]);$copy=$get->fetch();
                if(!$copy){$pdo->rollBack();fail('El ejemplar no pertenece a esta ficha.',404);}
                $oldOwner=(int)$copy['propietario_usuario_id'];
                if(!copy_can_manage($lib,$oldOwner)){$pdo->rollBack();fail('No tienes permiso para editar uno de esos ejemplares.',403);}
                $newOwner=(int)($item['propietario_usuario_id']??$oldOwner);
                if($newOwner!==$oldOwner){
                    if($lib['rol']!=='propietario'){$pdo->rollBack();fail('Solo el administrador puede cambiar propietarios.',403);}
                    if(!user_is_member($libId,$newOwner)){$pdo->rollBack();fail('El nuevo propietario debe ser miembro de la biblioteca.',403);}
                }
                $reading=value($item,'estado_lectura',30);
                if(!in_array($reading,['pendiente','leyendo','leido'],true)){$pdo->rollBack();fail('Estado de lectura no válido.');}
                // Los ejemplares ajenos no heredan las valoraciones personales del editor.
                if($newOwner===user_id() && user_has_rating($pdo,$libId,$edition,user_id()))$reading='leido';
                $write->execute([value($item,'notas',5000),value($item,'ubicacion',180),$reading,$newOwner,$newOwner,$id,$libId,$edition]);
                if($newOwner!==$oldOwner)$pdo->prepare('DELETE FROM comunidad_ejemplares WHERE ejemplar_id=?')->execute([$id]);
                // Nunca modificar registrado_por_usuario_id.
            }
            $pdo->prepare('INSERT INTO biblioteca_fichas (biblioteca_id,edicion_id,titulo,autores_texto,descripcion,editorial,anio_publicacion,paginas,genero,modificado_por) VALUES (?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE titulo=VALUES(titulo),autores_texto=VALUES(autores_texto),descripcion=VALUES(descripcion),editorial=VALUES(editorial),anio_publicacion=VALUES(anio_publicacion),paginas=VALUES(paginas),genero=VALUES(genero),modificado_por=VALUES(modificado_por)')
                ->execute([$libId,$edition,$title,$authors,$desc,$publisher,$year,$pages,$genre,user_id()]);
            replace_book_genres($pdo,$libId,$edition,$genreIds);
            save_personal_rating($pdo,$libId,$edition,user_id(),$personalRating);
            if($personalRating!==null)mark_user_copies_read($pdo,$libId,$edition,user_id());
            if($chosenCover!==null)store_library_cover($pdo,$libId,$edition,user_id(),$chosenCover);
            $pdo->commit();
        }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
        json_out(['ok'=>true]);
    }
    // v0.2.25 · Cambia solo el estado de lectura; conserva notas, ubicación y titular.
    if($action==='copy_reading_set' && $method==='POST'){
        library_context(true);$a=input();$id=(int)($a['id']??0);
        $reading=value($a,'estado_lectura',30);
        if($id<=0 || !in_array($reading,['pendiente','leyendo','leido'],true))fail('Ejemplar o estado de lectura incorrecto.');
        $pdo=db();$pdo->beginTransaction();
        try{
            $st=$pdo->prepare('SELECT propietario_usuario_id FROM ejemplares WHERE id=? AND biblioteca_id=? AND eliminado_en IS NULL FOR UPDATE');
            $st->execute([$id,$libId]);$copy=$st->fetch();
            if(!$copy){$pdo->rollBack();fail('El ejemplar no existe en esta biblioteca.',404);}
            if(!copy_can_manage($lib,(int)$copy['propietario_usuario_id'])){
                $pdo->rollBack();fail('No tienes permiso para cambiar el estado de este ejemplar.',403);
            }
            if($reading!=='leido' && (int)$copy['propietario_usuario_id']===user_id()){
                $ed=$pdo->prepare('SELECT edicion_id FROM ejemplares WHERE id=?');$ed->execute([$id]);
                if(user_has_rating($pdo,$libId,(int)$ed->fetchColumn(),user_id())){$pdo->rollBack();fail('Este libro ya está calificado. Elimina tu nota antes de cambiarlo a Pendiente o Leyendo.',409);}
            }
            $pdo->prepare('UPDATE ejemplares SET estado_lectura=? WHERE id=? AND biblioteca_id=? AND eliminado_en IS NULL')->execute([$reading,$id,$libId]);
            $pdo->commit();
        }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
        json_out(['ok'=>true,'id'=>$id,'estado_lectura'=>$reading]);
    }
    if (in_array($action,['update','delete','loan_start','loan_end'],true) && $method==='POST') {
        library_context(true);$a=input();$id=(int)($a['id']??0);if($id<=0)fail('Falta el identificador del ejemplar.');
        $pdo=db();$pdo->beginTransaction();
        try{
            $st=$pdo->prepare('SELECT id,propietario_usuario_id FROM ejemplares WHERE id=? AND biblioteca_id=? AND eliminado_en IS NULL FOR UPDATE');
            $st->execute([$id,$libId]);$copy=$st->fetch();
            if(!$copy){$pdo->rollBack();fail('No se encontró el ejemplar.',404);}
            if(!copy_can_manage($lib,(int)$copy['propietario_usuario_id'])){$pdo->rollBack();fail('Solo el propietario del ejemplar o el administrador pueden modificarlo.',403);}
            if($action==='update'){
                $reading=value($a,'estado_lectura',30);
                if(!in_array($reading,['pendiente','leyendo','leido'],true)){$pdo->rollBack();fail('Estado de lectura desconocido.');}
                if($reading!=='leido' && (int)$copy['propietario_usuario_id']===user_id()){
                    $ed=$pdo->prepare('SELECT edicion_id FROM ejemplares WHERE id=?');$ed->execute([$id]);
                    if(user_has_rating($pdo,$libId,(int)$ed->fetchColumn(),user_id())){$pdo->rollBack();fail('Elimina tu calificación antes de cambiar el libro a Pendiente o Leyendo.',409);}
                }
                $pdo->prepare('UPDATE ejemplares SET notas=?,ubicacion=?,estado_lectura=? WHERE id=?')->execute([value($a,'notas',5000),value($a,'ubicacion',180),$reading,$id]);
            }elseif($action==='delete'){
                $pdo->prepare('DELETE FROM comunidad_ejemplares WHERE ejemplar_id=?')->execute([$id]);
                $pdo->prepare('UPDATE ejemplares SET eliminado_en=NOW() WHERE id=?')->execute([$id]);
            }else{
                $st=$pdo->prepare('SELECT id FROM prestamos WHERE ejemplar_id=? AND fecha_devolucion IS NULL FOR UPDATE');$st->execute([$id]);$active=$st->fetchColumn();
                if($action==='loan_start'){
                    if($active){$pdo->rollBack();fail('Este ejemplar ya está prestado.',409);}
                    $person=value($a,'prestado_a',180);$due=value($a,'fecha_prevista',10);
                    if(!$person||($due&&!required_date($due))){$pdo->rollBack();fail('Indica una persona y una fecha válida.');}
                    $pdo->prepare('INSERT INTO prestamos (ejemplar_id,prestado_a,fecha_prestamo,fecha_prevista) VALUES (?,?,CURRENT_DATE(),?)')->execute([$id,$person,$due?:null]);
                }else{
                    if(!$active){$pdo->rollBack();fail('Este ejemplar no tiene préstamos activos.',409);}
                    $pdo->prepare('UPDATE prestamos SET fecha_devolucion=CURRENT_DATE() WHERE id=?')->execute([$active]);
                }
            }
            $pdo->commit();
        }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
        json_out(['ok'=>true]);
    }
    fail('Operación desconocida.',404);
}catch(Throwable $e){
    error_log('Biblioteca API error: '.$e->getMessage());
    fail('Se ha producido un error interno. Revisa el registro de PHP.',500);
}
