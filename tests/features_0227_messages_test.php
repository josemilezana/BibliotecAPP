<?php
declare(strict_types=1);
if(!function_exists('mb_strlen')){function mb_strlen(string $s,?string $encoding=null): int {return strlen($s);}} // ASCII-only test stub for minimal CLI environments.
function fail(string $message,int $status=400): never {throw new RuntimeException($message,$status);}
require dirname(__DIR__).'/src/messages.php';
function expect_error(callable $callback): void {try{$callback();}catch(RuntimeException){return;}throw new RuntimeException('Expected validation error');}
assert(mailbox_body(['mensaje'=>'  Hola vecina  '])==='Hola vecina');
assert(mb_strlen(mailbox_body(['mensaje'=>str_repeat('x',2000)]))===2000);
expect_error(static fn()=>mailbox_body(['mensaje'=>'']));
expect_error(static fn()=>mailbox_body(['mensaje'=>str_repeat('x',2001)]));
expect_error(static fn()=>mailbox_body(['mensaje'=>['improper']]));
echo "PASS mailbox body validation\n";
