<?php
declare(strict_types=1);

$configFile = dirname(__DIR__) . '/config.php';
if (!is_file($configFile)) {
    http_response_code(503);
    exit('Falta config.php. Copia config.example.php y ajusta la configuración.');
}
$config = require $configFile;
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
$isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
session_name('biblioteca_sid');
session_set_cookie_params([
    'lifetime' => 0, 'path' => '/', 'secure' => $isHttps,
    'httponly' => true, 'samesite' => 'Lax'
]);
session_start();
if (!isset($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(24));
}

function db(): PDO {
    global $config;
    static $db = null;
    if ($db === null) {
        $db = new PDO(
            sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                $config['db_host'], (int)$config['db_port'], $config['db_name']),
            $config['db_user'], $config['db_pass'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
             PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
             PDO::ATTR_EMULATE_PREPARES => false]
        );
    }
    return $db;
}
function json_out(array $data, int $status = 200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
function fail(string $message, int $status = 400): never { json_out(['ok'=>false,'error'=>$message], $status); }
function user_id(): int { return (int)($_SESSION['user_id'] ?? 0); }
function require_user(): int {
    $id = user_id();
    if (!$id) fail('Inicia sesión para continuar.', 401);
    // No basta con que la cookie siga siendo válida: un bloqueo o baja
    // administrativa debe invalidar también sesiones antiguas.
    $st=db()->prepare('SELECT session_version FROM usuarios WHERE id=? AND bloqueado_en IS NULL AND eliminado_en IS NULL');
    $st->execute([$id]);
    $currentVersion=$st->fetchColumn();
    if (!$currentVersion || (int)$currentVersion!==(int)($_SESSION['session_version']??1)) {
        unset($_SESSION['user_id'],$_SESSION['session_version']);
        fail('La cuenta está desactivada. Inicia sesión con una cuenta activa.',401);
    }
    return $id;
}
function my_library(bool $write = false): int {
    $stmt = db()->prepare('SELECT biblioteca_id FROM biblioteca_usuarios WHERE usuario_id=? AND rol IN (\'propietario\',\'editor\',\'lector\') ' .
        ($write ? 'AND rol IN (\'propietario\',\'editor\') ' : '') .
        'ORDER BY biblioteca_id ASC LIMIT 1');
    $stmt->execute([require_user()]);
    $id = $stmt->fetchColumn();
    if (!$id) fail('No tienes una biblioteca accesible.', 403);
    return (int)$id;
}
function input(): array {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw ?: '{}', true);
    if (!is_array($data)) fail('El JSON recibido no es válido.');
    return $data;
}
function value(array $a, string $key, int $max = 255): string {
    $v = trim((string)($a[$key] ?? ''));
    if (mb_strlen($v, 'UTF-8') > $max) fail('Campo demasiado largo: '.$key);
    return $v;
}
function csrf_check(): void {
    $token = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!$token || !hash_equals((string)($_SESSION['csrf'] ?? ''), $token)) fail('Token CSRF no válido. Recarga la página.', 403);
}
function isbn_parts(string $isbn): array {
    $clean = strtoupper(preg_replace('/[^0-9X]/i', '', $isbn));
    if (strlen($clean) === 10) {
        $sum = 0;
        for ($i = 0; $i < 10; $i++) {
            $digit = $clean[$i] === 'X' ? 10 : (int)$clean[$i];
            if ($clean[$i] === 'X' && $i !== 9) return ['', ''];
            $sum += (10 - $i) * $digit;
        }
        if ($sum % 11 !== 0) return ['', ''];
        $stem = '978' . substr($clean, 0, 9);
        $cs = 0;
        for ($i=0; $i<12; $i++) $cs += (int)$stem[$i] * ($i % 2 === 0 ? 1 : 3);
        return [$stem . ((10 - $cs % 10) % 10), $clean];
    }
    if (strlen($clean) !== 13 || preg_match('/\D/', $clean)) return ['', ''];
    $sum = 0;
    for ($i=0; $i<13; $i++) $sum += (int)$clean[$i] * ($i % 2 === 0 ? 1 : 3);
    if ($sum % 10 !== 0 || !preg_match('/^(978|979)/', $clean)) return ['', ''];
    $isbn10 = '';
    if (str_starts_with($clean, '978')) {
        $body = substr($clean, 3, 9);
        $sum = 0;
        for ($i=0; $i<9; $i++) $sum += (10-$i)*(int)$body[$i];
        $check = (11 - ($sum % 11)) % 11;
        $isbn10 = $body . ($check === 10 ? 'X' : (string)$check);
    }
    return [$clean, $isbn10];
}
function required_date(string $v): bool {
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $v);
    return $d !== false && $d->format('Y-m-d') === $v;
}

// v0.2: nunca usar la primera biblioteca implícita para operaciones de catálogo.
// El servidor valida la pertenencia en CADA petición, incluso con ID manipulado.
function library_context(bool $write = false): array {
    $raw = (string)($_GET['biblioteca_id'] ?? '');
    if (!preg_match('/^[1-9][0-9]{0,18}$/', $raw)) fail('Selecciona una biblioteca válida.', 400);
    $st = db()->prepare('SELECT b.id,b.nombre,b.propietario_id,bu.rol FROM bibliotecas b JOIN biblioteca_usuarios bu ON bu.biblioteca_id=b.id WHERE b.id=? AND bu.usuario_id=? AND b.eliminado_en IS NULL');
    $st->execute([(int)$raw, require_user()]);
    $row = $st->fetch();
    if (!$row) fail('No tienes acceso a esa biblioteca.', 403);
    if ($write && $row['rol']==='lector') fail('No tienes permiso para modificar esta biblioteca.', 403);
    return $row;
}
function require_owner_role(array $lib): void {
    if ($lib['rol'] !== 'propietario' || (int)$lib['propietario_id'] !== require_user())
        fail('Solo quien administra la biblioteca puede realizar esta operación.', 403);
}
function user_is_member(int $lib, int $user): bool {
    $st=db()->prepare('SELECT 1 FROM biblioteca_usuarios WHERE biblioteca_id=? AND usuario_id=?');
    $st->execute([$lib,$user]);
    return (bool)$st->fetchColumn();
}
function copy_can_manage(array $lib, int $ownerId): bool {
    return $lib['rol']==='propietario' || ($lib['rol']==='editor' && $ownerId === require_user());
}
