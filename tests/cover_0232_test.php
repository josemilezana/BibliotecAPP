<?php
declare(strict_types=1);
// Tests aislados de servidores externos; sin base de datos ni credenciales reales.
if (!function_exists('mb_substr')) {function mb_substr(string $s,int $a,int $b=9999,string $e='UTF-8'):string{return substr($s,$a,$b);}}
if (!function_exists('mb_strtolower')) {function mb_strtolower(string $s,string $e='UTF-8'):string{return strtolower($s);}}
require __DIR__.'/../src/lookup.php';
function hardcover_api_token(): string {return 'token-de-prueba';}
function hardcover_graphql_request(string $query,array $variables,?callable $transport=null):array {
    if (!str_contains($query,'isbn_13')||!str_contains($query,'cached_image'))return [null,'query inválida'];
    return [['data'=>['editions'=>[
        ['isbn_13'=>'9788433948090','isbn_10'=>'8433948091','title'=>'El mago','cached_image'=>'https://assets.hardcover.app/edition/1234/content.jpeg', 'book'=>['contributions'=>[['author'=>['name'=>'John Fowles']]]]],
        ['isbn_13'=>'9780000000000','title'=>'Otro libro','cached_image'=>'https://assets.hardcover.app/edition/999/content.jpeg'],
        ['isbn_13'=>'9788433948090','title'=>'El mago','cached_image'=>'https://evil.example.net/evil.jpg'],
    ]]],''];
}
function ok(bool $passed,string $message):void {if(!$passed){fwrite(STDERR,"FAIL $message\n");exit(1);}}
$details=lookup_hardcover_cover_candidates_detail('9788433948090','8433948091','El mago','John Fowles');
ok(count($details['candidates'])>=1,'Al menos una portada Hardcover segura');
ok($details['candidates'][0]['fuente']==='Hardcover' && $details['candidates'][0]['isbn_exacto'],'La coincidencia ISBN tiene prioridad');
ok($details['candidates'][0]['url']==='https://assets.hardcover.app/edition/1234/content.jpeg','URL comprobada');
ok($details['searches'][0]['estado']==='ok' && count($details['searches'])===2,'Diagnóstico de ISBN y búsqueda por título');
$google=['items'=>[]];for($i=0;$i<8;$i++)$google['items'][]=['volumeInfo'=>['title'=>'El mago','authors'=>['John Fowles'],'publisher'=>'Anagrama','industryIdentifiers'=>[['identifier'=>'9788433948090']],'imageLinks'=>['thumbnail'=>'https://books.google.com/books/content?id='.$i]]];
$ol=['docs'=>[]];for($i=0;$i<8;$i++)$ol['docs'][]=['title'=>'El mago','cover_i'=>100000+$i,'author_name'=>['John Fowles']];
$all=cover_candidates_from_results($google,$ol,'9788433948090','8433948091','El mago','John Fowles','Anagrama',false,['data'=>['editions'=>[['isbn_13'=>'9788433948090','title'=>'El mago','cached_image'=>'https://assets.hardcover.app/edition/1234/content.jpeg']]]],12);
$counts=array_count_values(array_column($all,'fuente'));
ok(($counts['Google Books']??0)===4 && ($counts['Open Library']??0)===4 && ($counts['Hardcover']??0)===1,'Cupos por fuente para mostrar variedad');
$legacy=cover_candidates_from_results($google,$ol,'9788433948090','8433948091','El mago','John Fowles','Anagrama');
ok(count($legacy)===5,'Interfaz anterior de cinco opciones conservada');
$record=['ISBN:9788433948090'=>['title'=>'El mago','cover'=>['medium'=>'https://covers.openlibrary.org/b/id/111-M.jpg']]];
$parsed=openlibrary_books_from_json($record,'9788433948090');
ok(str_ends_with($parsed['portada_url'],'?default=false'),'Portada Open Library nunca devuelve blanco por defecto');
echo "OK v0.2.33: 3 proveedores, ISBN exacto, rescate por título, seguridad y Open Library.\n";
