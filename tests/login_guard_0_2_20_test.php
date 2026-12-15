<?php
declare(strict_types=1);
// Pruebas funcionales aisladas, sin conexión real a MySQL ni credenciales.
require dirname(__DIR__) . '/src/login_guard.php';
function fail(string $m, int $status=400): never { throw new RuntimeException($m,$status); }
final class FakePDO extends PDO {
    public array $rows=[];
    public array $users=[];
    public bool $tx=false;
    public function __construct() {}
    public function beginTransaction(): bool {$this->tx=true;return true;}
    public function commit(): bool {$this->tx=false;return true;}
    public function rollBack(): bool {$this->tx=false;return true;}
    public function inTransaction(): bool {return $this->tx;}
    public function prepare(string $query, array $options=[]): PDOStatement|false {return new FakeStmt($this,$query);}
}
final class FakeStmt extends PDOStatement {
    public function __construct(private FakePDO $db, private string $sql){}
    private array $result=[];
    public function execute(?array $params=null): bool {
        $p=$params??[];$sql=$this->sql;
        if(str_starts_with($sql,'INSERT IGNORE INTO login_rate_limits')) {
            if(!isset($this->db->rows[$p[0]]))$this->db->rows[$p[0]]=['limiter_key'=>$p[0],'attempts'=>0,'window_start'=>$p[1],'blocked_until'=>0,'updated_at'=>$p[2]];
        } elseif(str_starts_with($sql,'SELECT limiter_key, attempts, window_start')) {
            foreach($p as $key){if(isset($this->db->rows[$key]))$this->result[]=$this->db->rows[$key];}
        } elseif(str_starts_with($sql,'SELECT id,nombre,email,password_hash')) {
            $user=$this->db->users[$p[0]]??null;
            $this->result=$user?[$user]:[];
        } elseif(str_starts_with($sql,'UPDATE login_rate_limits SET')) {
            $this->db->rows[$p[4]]=['limiter_key'=>$p[4],'attempts'=>$p[0],'window_start'=>$p[1],'blocked_until'=>$p[2],'updated_at'=>$p[3]];
        } elseif(str_starts_with($sql,'DELETE FROM login_rate_limits WHERE limiter_key')) {
            unset($this->db->rows[$p[0]]);
        } elseif(str_starts_with($sql,'DELETE FROM login_rate_limits WHERE updated_at')) {
            foreach($this->db->rows as $k=>$r)if($r['updated_at']<$p[0])unset($this->db->rows[$k]);
        } else throw new RuntimeException('Unexpected SQL '.$sql);
        return true;
    }
    public function fetchAll(int $mode=PDO::FETCH_DEFAULT, mixed ...$args): array {return $this->result;}
    public function fetch(int $mode=PDO::FETCH_DEFAULT, int $cursorOrientation=PDO::FETCH_ORI_NEXT,int $cursorOffset=0): mixed {return $this->result[0]??false;}
}
function assert_that(bool $condition,string $message):void {if(!$condition)throw new RuntimeException('FAIL: '.$message);}
function invoke(FakePDO $pdo,string $email,string $password): int {
    try {login_guard_authenticate($pdo,$email,$password);return 200;}
    catch(RuntimeException $e) {return $e->getCode();}
}
$pdo=new FakePDO;
$pdo->users['user@example.org']=['id'=>1,'nombre'=>'Test','email'=>'user@example.org','password_hash'=>password_hash('correcthorse!',PASSWORD_BCRYPT)];
$_SERVER['REMOTE_ADDR']='203.0.113.42';
assert_that(invoke($pdo,'user@example.org','correcthorse!')===200,'login correcto');
assert_that(invoke($pdo,'nouser@example.org','mal')===401,'usuario inexistente');
for($i=1;$i<=7;$i++)assert_that(invoke($pdo,'user@example.org','mal')===401,'fallo '.$i);
assert_that(invoke($pdo,'user@example.org','mal')===429,'octavo fallo bloquea');
assert_that(invoke($pdo,'user@example.org','correcthorse!')===429,'bloqueado aun con clave correcta');
$acct=hash('sha256','bibliotecapp-account:user@example.org');
assert_that($pdo->rows[$acct]['attempts']===8,'cuenta con 8 fallos');
$pdo->rows[$acct]['blocked_until']=time()-1;
$pdo->rows[$acct]['window_start']=time()-1000;
assert_that(invoke($pdo,'user@example.org','correcthorse!')===200,'desbloqueo tras ventana');
assert_that(!isset($pdo->rows[$acct]),'éxito limpia fallos de cuenta');
$ip=hash('sha256','bibliotecapp-ip:203.0.113.42');
assert_that(isset($pdo->rows[$ip]),'éxito no limpia IP');
// Política de ventana y bloqueo, sin base de datos.
$n=login_guard_next_failure(['attempts'=>7,'window_start'=>time(),'blocked_until'=>0],time(),8);
assert_that($n['attempts']===8 && $n['blocked_until']>time(),'umbral');
$n=login_guard_next_failure(['attempts'=>7,'window_start'=>time()-901,'blocked_until'=>0],time(),8);
assert_that($n['attempts']===1 && $n['blocked_until']===0,'reseteo de ventana');
// Aunque el atacante alterne cuentas, el límite por IP se alcanza.
$other=new FakePDO;
$_SERVER['REMOTE_ADDR']='203.0.113.99';
for($i=1;$i<60;$i++)assert_that(invoke($other,'inexistente'.$i.'@example.org','erronea')===401,'IP fallo '.$i);
assert_that(invoke($other,'inexistente60@example.org','erronea')===429,'umbral IP');
assert_that(invoke($other,'inexistente61@example.org','erronea')===429,'IP bloqueada');
echo "OK login guard v0.2.20: acceso, fallos, bloqueo, expiración, cuenta e IP (60 intentos)\n";
