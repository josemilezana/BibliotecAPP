<?php
declare(strict_types=1);
// Fixtures aislados; no acceden a Internet ni a MySQL.
if (!function_exists('mb_substr')) {function mb_substr(string $v,int $offset,int $length=9999,string $encoding='UTF-8'):string {return substr($v,$offset,$length);}}
if (!function_exists('mb_strtolower')) {function mb_strtolower(string $v,string $encoding='UTF-8'):string {return strtolower($v);}}
require dirname(__DIR__).'/src/lookup.php';
function check_cover(bool $ok,string $msg):void {if(!$ok){fwrite(STDERR,"ERROR $msg\n");exit(1);}}
check_cover(cover_safe_provider_url('https://covers.openlibrary.org/b/id/12345-M.jpg?default=false')!=='','Open Library cover');
check_cover(cover_safe_provider_url('https://books.google.com/books/content?id=1234')!=='','Google Books cover');
check_cover(cover_safe_provider_url('https://malicious.example/evil')==='','host desconocido');
check_cover(cover_safe_provider_url('https://covers.openlibrary.org.evil.example/b/id/1-M.jpg')==='','host parecido');
check_cover(cover_safe_provider_url('https://covers.openlibrary.org@evil.example/b/id/1-M.jpg')==='','URL con usuario en host');
check_cover(cover_title_relevance('El mago','El mago de Oz')===0,'No confundir títulos cortos');
check_cover(cover_author_match('John Fowles',['Fowles, John'])===1,'Autor invertido');
check_cover(cover_author_match('John Fowles',['J. Fowles'])===1,'Autor con inicial');
check_cover(cover_author_match('John Fowles',['Frank Baum'])===-1,'Autor diferente');
check_cover(cover_publisher_match('Anagrama',['Editorial Anagrama, S. A.'])===1,'Editorial normalizada');
check_cover(cover_publisher_match('Anagrama',['Alianza Editorial'])===-1,'Editorial distinta');
$q=cover_google_query('El mago','John Fowles','Anagrama');
check_cover(str_contains($q,'intitle:"El mago"') && str_contains($q,'inauthor:"John Fowles"') && str_contains($q,'inpublisher:"Anagrama"'),'La consulta principal utiliza título, autor y editorial');
$google=['items'=>[
 ['volumeInfo'=>['title'=>'El mago','authors'=>['John Fowles'],'publisher'=>'Anagrama','industryIdentifiers'=>[['identifier'=>'9788433948090']], 'imageLinks'=>['thumbnail'=>'http://books.google.com/books/content?id=isbnExact']]],
 ['volumeInfo'=>['title'=>'El mago','authors'=>['John Fowles'],'publisher'=>'Anagrama', 'imageLinks'=>['thumbnail'=>'https://books.google.com/books/content?id=candidato2']]],
 ['volumeInfo'=>['title'=>'El mago','authors'=>['Fowles, John'],'publisher'=>'Alianza Editorial', 'imageLinks'=>['thumbnail'=>'https://books.google.com/books/content?id=candidato3']]],
 ['volumeInfo'=>['title'=>'El mago','authors'=>['John Fowles'],'imageLinks'=>['thumbnail'=>'https://books.google.com/books/content?id=candidato4']]],
 ['volumeInfo'=>['title'=>'El mago','authors'=>['Frank Baum'],'publisher'=>'Anagrama','imageLinks'=>['thumbnail'=>'https://books.google.com/books/content?id=autorIncorrecto']]],
 ['volumeInfo'=>['title'=>'El mago de Oz','authors'=>['John Fowles'],'publisher'=>'Anagrama','imageLinks'=>['thumbnail'=>'https://books.google.com/books/content?id=tituloIncorrecto']]],
 ['volumeInfo'=>['title'=>'El mago','authors'=>['John Fowles'],'publisher'=>'Anagrama','imageLinks'=>['thumbnail'=>'https://books.google.com/books/content?id=candidato2']]],
 ['volumeInfo'=>['title'=>'El mago','authors'=>['John Fowles'],'publisher'=>'Anagrama','imageLinks'=>['thumbnail'=>'https://books.google.com/books/content?id=candidato5']]],
 ['volumeInfo'=>['title'=>'El mago','authors'=>['John Fowles'],'publisher'=>'Anagrama','imageLinks'=>['thumbnail'=>'https://books.google.com/books/content?id=candidato6']]],
]];
$ol=['docs'=>[
 ['title'=>'El mago','cover_i'=>2222222,'author_name'=>['John Fowles'],'publisher'=>['Anagrama'],'isbn'=>['9788433948090']],
 ['title'=>'El mago de Oz','cover_i'=>1111111,'author_name'=>['Frank Baum']],
]];
$out=cover_candidates_from_results($google,$ol,'9788433948090','8433948090','El mago','John Fowles','Anagrama');
check_cover(count($out)===5,'Cinco candidatos únicos como máximo');
check_cover($out[0]['isbn_exacto'] && $out[0]['url']==='https://books.google.com/books/content?id=isbnExact','Coincidencia ISBN prioritaria');
check_cover(!in_array('https://books.google.com/books/content?id=autorIncorrecto',array_column($out,'url'),true),'No proponer autor distinto');
check_cover(!in_array('https://books.google.com/books/content?id=tituloIncorrecto',array_column($out,'url'),true),'No proponer El mago de Oz');
check_cover(count(array_unique(array_column($out,'url')))===5,'No repetir URLs');
check_cover($out[0]['editorial']==='Anagrama','La editorial se informa al usuario');
$onlyOl=cover_candidates_from_results(null,$ol,'9788433948090','8433948090','El mago','John Fowles','Anagrama');
check_cover(count($onlyOl)===2 && !array_filter($onlyOl,static fn(array $c):bool=>$c['isbn_exacto']),'Las imágenes de la búsqueda por obra no acreditan el ISBN de edición');
$blank=cover_candidates_from_results(null,null,'9788433948090','8433948090','El mago','John Fowles','Anagrama');
check_cover($blank===[],'Permitir dejar sin portada');
echo "OK · 5 portadas como límite del helper antiguo, relevancia, ISBN y seguridad.\n";
