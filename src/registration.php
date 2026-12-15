<?php
declare(strict_types=1);
/** Invitaciones de alta y verificación de correo; sin mezclar bibliotecas. */
function app_admin(): bool {
    global $config;
    if (!user_id()) return false;
    // El remitente SMTP puede ser distinto del correo empleado para entrar a BibliotecAPP.
    $adminId=(int)($config['app_admin_user_id']??0);
    if($adminId>0) return user_id()===$adminId;
    $admin=mb_strtolower(trim((string)($config['app_admin_email']??'')),'UTF-8');
    if (!$admin) return false;
    $s=db()->prepare('SELECT email FROM usuarios WHERE id=?'); $s->execute([user_id()]);
    return hash_equals($admin,mb_strtolower((string)$s->fetchColumn(),'UTF-8'));
}
function require_app_admin(): void { require_user(); if (!app_admin()) fail('Esta acción requiere ser administrador de BibliotecAPP.',403); }
function registration_email(string $raw): string {
    $email=mb_strtolower(trim($raw),'UTF-8');
    if(strlen($email)>190 || !filter_var($email,FILTER_VALIDATE_EMAIL))fail('Introduce una dirección de correo válida.');
    return $email;
}
function registration_public_url(string $token): string {
    global $config;
    $url=trim((string)($config['app_public_url']??''));
    if(!$url || !preg_match('~^https://[^/]+/~i',$url)) throw new RuntimeException('Configura app_public_url con la dirección HTTPS accesible por las personas invitadas.');
    return rtrim($url,'/').'/?signup='.rawurlencode($token);
}
function send_registration_mail(string $email,string $subject,string $body): void {
    global $config;
    $base=dirname(__DIR__).'/vendor/phpmailer/src/';
    foreach(['Exception.php','PHPMailer.php','SMTP.php'] as $name) {
        if (!is_file($base.$name)) throw new RuntimeException('Falta PHPMailer: ejecuta tools/instalar_phpmailer_mac.command o composer install.');
        require_once $base.$name;
    }
    $host=(string)($config['smtp_host']??'');$user=(string)($config['smtp_user']??'');
    $pass=(string)($config['smtp_password']??'');$from=(string)($config['smtp_from']??$user);
    if (!$host||!$user||!$pass || str_contains($pass,'INTRODUCE_')) throw new RuntimeException('Configura las credenciales SMTP de tu servidor en config.php.');
    $mail=new \PHPMailer\PHPMailer\PHPMailer(true);
    try {
        $mail->isSMTP();$mail->Host=$host;$mail->Port=(int)($config['smtp_port']??465);
        $mail->SMTPAuth=true;$mail->Username=$user;$mail->Password=$pass;
        $mail->SMTPSecure=\PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
        $mail->Timeout=15;$mail->CharSet='UTF-8';$mail->isHTML(false);
        $mail->setFrom($from,(string)($config['smtp_from_name']??'BibliotecAPP'));
        $mail->addAddress($email);$mail->Subject=$subject;$mail->Body=$body;
        $mail->send();
    } catch (Throwable $e) {
        error_log('BibliotecAPP fallo de envio SMTP: '.get_class($e));
        throw new RuntimeException('No se pudo enviar el correo. Revisa la configuración SMTP y el registro de errores del servidor.');
    }
}
function send_verification_code(PDO $pdo,int $userId,string $email): void {
    $pdo->beginTransaction();
    try {
        $st=$pdo->prepare('SELECT codigo_hash,ultimo_envio,envios_ventana,ventana_inicio FROM email_verificaciones WHERE usuario_id=? FOR UPDATE');
        $st->execute([$userId]);$row=$st->fetch();$now=time();
        if ($row && strtotime($row['ultimo_envio'])>$now-60) { $pdo->rollBack();fail('Espera un minuto antes de solicitar otro código.',429); }
        $window=$row&&strtotime($row['ventana_inicio'])>$now-3600;
        $sent=$window?(int)$row['envios_ventana']:0;
        if($sent>=5){$pdo->rollBack();fail('Has alcanzado el límite de códigos. Vuelve a intentarlo más tarde.',429);}
        $code=(string)random_int(100000,999999);
        $hash=password_hash($code,PASSWORD_DEFAULT);
        $pdo->prepare('INSERT INTO email_verificaciones (usuario_id,codigo_hash,expira_en,intentos,ultimo_envio,envios_ventana,ventana_inicio) VALUES (?,?,DATE_ADD(NOW(),INTERVAL 10 MINUTE),0,NOW(),?,NOW()) ON DUPLICATE KEY UPDATE codigo_hash=VALUES(codigo_hash),expira_en=VALUES(expira_en),intentos=0,ultimo_envio=NOW(),envios_ventana=?,ventana_inicio=IF(ventana_inicio<DATE_SUB(NOW(),INTERVAL 1 HOUR),NOW(),ventana_inicio)')
            ->execute([$userId,$hash,$sent+1,$sent+1]);
        $pdo->commit();
    } catch(Throwable $e) {if($pdo->inTransaction())$pdo->rollBack();throw $e;}
    send_registration_mail($email,'Tu código de verificación de BibliotecAPP',
        "Tu código de verificación de BibliotecAPP es: {$code}\n\nCaduca en 10 minutos y solo puede utilizarse una vez.\n\nSi no has solicitado este registro, ignora este mensaje.");
}
function verify_registration_code(PDO $pdo,string $email,string $code): array {
    if(!preg_match('/^[0-9]{6}$/',$code)) fail('Introduce las seis cifras del código.');
    $pdo->beginTransaction();
    try {
        $s=$pdo->prepare('SELECT id,nombre,email,email_verificado_en FROM usuarios WHERE email=? FOR UPDATE');
        $s->execute([$email]);$user=$s->fetch();
        if(!$user || $user['email_verificado_en']!==null) { $pdo->rollBack();fail('El código es incorrecto o ha caducado.',400); }
        $s=$pdo->prepare('SELECT codigo_hash,expira_en,intentos FROM email_verificaciones WHERE usuario_id=? FOR UPDATE');
        $s->execute([$user['id']]);$row=$s->fetch();
        if(!$row || strtotime($row['expira_en'])<time() || (int)$row['intentos']>=5) {
            $pdo->rollBack(); fail('Código caducado o demasiados intentos. Solicita uno nuevo.',429);
        }
        if(!password_verify($code,$row['codigo_hash'])) {
            $pdo->prepare('UPDATE email_verificaciones SET intentos=intentos+1 WHERE usuario_id=?')->execute([$user['id']]);
            $pdo->commit(); fail('El código no es correcto.',400);
        }
        $pdo->prepare('UPDATE usuarios SET email_verificado_en=NOW() WHERE id=?')->execute([$user['id']]);
        $pdo->prepare('DELETE FROM email_verificaciones WHERE usuario_id=?')->execute([$user['id']]);
        $pdo->commit();return $user;
    } catch(Throwable $e) {if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
