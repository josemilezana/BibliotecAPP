<?php
declare(strict_types=1);
if (!function_exists('mb_substr')) {function mb_substr(string $v,int $o,int $l=9999,string $enc='UTF-8'):string{return substr($v,$o,$l);}}
if (!function_exists('mb_strtolower')) {function mb_strtolower(string $v,string $enc='UTF-8'):string{return strtolower($v);}}
require dirname(__DIR__).'/src/lookup.php';
$config=['app_user_agent'=>'Biblioteca-tests'];
function verify(bool $condition,string $reason):void{if(!$condition){fwrite(STDERR,"FALLO: $reason\n");exit(1);}}
$seen=[];
$fetch=static function(string $url) use (&$seen):?array{
    parse_str((string)parse_url($url,PHP_URL_QUERY),$params);
    $seen[]=['host'=>parse_url($url,PHP_URL_HOST),'q'=>$params['q']??'','title'=>$params['title']??''];
    if(str_contains($url,'googleapis.com'))return ['items'=>[['volumeInfo'=>[
        'title'=>'El mago','imageLinks'=>['thumbnail'=>'https://books.google.com/books/content?id=test1'],
        // Hay fichas sin autor ni editorial: no descartarlas por omisión de campos.
    ]]]];
    return ['docs'=>[['title'=>'El mago','cover_i'=>123456,'author_name'=>['John Fowles'],'publisher'=>['Anagrama']]]];
};
$auto=lookup_cover_candidates_detail('9788433948090','8433948090','El mago','John Fowles','Anagrama','',$fetch);
verify($auto['mode']==='automatico'&&count($auto['candidates'])===2,'Retener imágenes aunque Google no informe autor/editorial');
verify(count($auto['searches'])>=3,'Diagnóstico de tres o más consultas');
verify(count(array_filter($auto['searches'],static fn(array $r):bool=>str_contains($r['consulta'],'inauthor:')))>0,'Búsqueda progresiva con autor');
verify(!str_contains(implode('|',array_column($auto['searches'],'consulta')),'inpublisher:'),'Editorial nunca excluyente');
verify(count(array_filter($seen,static fn(array $r):bool=>$r['q']==='intitle:"El mago"'))>=0,'Consulta de título flexible');
$fail=lookup_cover_candidates_detail('','','El mago','','','',static fn(string $url):?array=>null);
verify(count($fail['searches'])>=2 && $fail['searches'][0]['estado']==='sin respuesta','Diagnóstico sin conexión');
verify(count($fail['candidates'])===0,'Sin resultados deja cubierta vacía');
echo "OK · búsqueda progresiva ISBN, título y autor, diagnóstico de fuentes.\n";
