<?php
declare(strict_types=1);
/**
 * BibliotecAPP 0.2.20: limitación de intentos de acceso persistida en MariaDB.
 * No se confía en X-Forwarded-For: en hosting compartido puede venir de clientes.
 * El servidor MariaDB ha de contener login_rate_limits antes del despliegue.
 */
const LOGIN_GUARD_WINDOW_SECONDS = 900;     // 15 minutos
const LOGIN_GUARD_BLOCK_SECONDS = 900;      // 15 minutos
const LOGIN_GUARD_ACCOUNT_LIMIT = 8;        // fallos / cuenta / ventana
const LOGIN_GUARD_IP_LIMIT = 60;            // fallos / IP del servidor / ventana

/** @return array{attempts:int,window_start:int,blocked_until:int} */
function login_guard_next_failure(array $row, int $now, int $limit): array {
    $windowStart = (int)$row['window_start'];
    $attempts = (int)$row['attempts'];
    $blockedUntil = (int)$row['blocked_until'];
    // Una ventana agotada empieza de cero; no se acumulan fallos antiguos.
    if ($windowStart > $now || $now - $windowStart >= LOGIN_GUARD_WINDOW_SECONDS) {
        $windowStart = $now;
        $attempts = 0;
        $blockedUntil = 0;
    }
    ++$attempts;
    if ($attempts >= $limit) $blockedUntil = $now + LOGIN_GUARD_BLOCK_SECONDS;
    return ['attempts'=>$attempts,'window_start'=>$windowStart,'blocked_until'=>$blockedUntil];
}

/** Pequeña limpieza probabilística para no conservar indefinidamente identificadores antiguos. */
function login_guard_cleanup(PDO $pdo, int $now): void {
    if (random_int(1, 100) !== 1) return;
    try {
        $st=$pdo->prepare('DELETE FROM login_rate_limits WHERE updated_at < ? LIMIT 250');
        $st->execute([$now - 7 * 86400]);
    } catch (Throwable $e) {
        error_log('BibliotecAPP login guard cleanup failed: '.get_class($e));
    }
}

/**
 * Se bloquean las filas por cuenta e IP de forma atómica. No se revela si un
 * correo existe; los errores responden igual para cuentas reales o ficticias.
 * Se devuelve el usuario verificado; las sesiones las gestiona api.php.
 */
function login_guard_authenticate(PDO $pdo, string $email, string $password): array {
    $now=time();
    $remote=(string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    if (!filter_var($remote, FILTER_VALIDATE_IP)) $remote='unknown';
    $accountKey=hash('sha256', 'bibliotecapp-account:'.$email);
    $ipKey=hash('sha256', 'bibliotecapp-ip:'.$remote);
    $limits=[$accountKey=>LOGIN_GUARD_ACCOUNT_LIMIT, $ipKey=>LOGIN_GUARD_IP_LIMIT];
    ksort($limits, SORT_STRING);
    $pdo->beginTransaction();
    try {
        $insert=$pdo->prepare('INSERT IGNORE INTO login_rate_limits (limiter_key, attempts, window_start, blocked_until, updated_at) VALUES (?, 0, ?, 0, ?)');
        foreach ($limits as $key=>$limit) $insert->execute([$key,$now,$now]);
        $keys=array_keys($limits);
        $st=$pdo->prepare('SELECT limiter_key, attempts, window_start, blocked_until FROM login_rate_limits WHERE limiter_key IN (?,?) ORDER BY limiter_key FOR UPDATE');
        $st->execute($keys);
        $rows=[];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) $rows[$r['limiter_key']]=$r;
        if (count($rows)!==2) throw new RuntimeException('No se pudieron bloquear los límites de login');
        $wait=0;
        foreach ($rows as $r) $wait=max($wait, (int)$r['blocked_until']-$now);
        if ($wait>0) {
            $pdo->rollBack();
            header('Retry-After: '.min(LOGIN_GUARD_BLOCK_SECONDS,$wait));
            fail('Demasiados intentos de acceso. Vuelve a intentarlo en unos minutos.',429);
        }
        $st=$pdo->prepare('SELECT id,nombre,email,password_hash,email_verificado_en FROM usuarios WHERE email=? LIMIT 1');
        $st->execute([$email]);
        $user=$st->fetch(PDO::FETCH_ASSOC);
        // Una contraseña simulada evita que una cuenta inexistente se descarte
        // inmediatamente, dando información temporal sobre usuarios válidos.
        $dummyHash='$2y$10$wAKVNAkNyZ00zOlH6KoPKOlNKLFKyl0zyu.q0hl2x.1DLpKJDY/3.';
        $valid=password_verify($password, $user['password_hash']??$dummyHash);
        if (!$user || !$valid) {
            $update=$pdo->prepare('UPDATE login_rate_limits SET attempts=?, window_start=?, blocked_until=?, updated_at=? WHERE limiter_key=?');
            $newWait=0;
            foreach ($limits as $key=>$limit) {
                $n=login_guard_next_failure($rows[$key],$now,$limit);
                $update->execute([$n['attempts'],$n['window_start'],$n['blocked_until'],$now,$key]);
                $newWait=max($newWait,$n['blocked_until']-$now);
            }
            $pdo->commit();
            login_guard_cleanup($pdo,$now);
            if ($newWait>0) {
                header('Retry-After: '.min(LOGIN_GUARD_BLOCK_SECONDS,$newWait));
                fail('Demasiados intentos de acceso. Vuelve a intentarlo en unos minutos.',429);
            }
            fail('Credenciales incorrectas.',401);
        }
        // Un login legítimo restablece solo los fallos de su cuenta, no los
        // de la IP. Esto evita vaciar un contador global con otra cuenta.
        $pdo->prepare('DELETE FROM login_rate_limits WHERE limiter_key=?')->execute([$accountKey]);
        $pdo->commit();
        login_guard_cleanup($pdo,$now);
        return $user;
    } catch(Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}
