<?php
declare(strict_types=1);
if(!function_exists('mb_substr')) {function mb_substr(string $v,int $offset,int $length=9999,string $encoding='UTF-8'):string{return substr($v,$offset,$length);}}
if(!function_exists('mb_strtolower')) {function mb_strtolower(string $v,string $encoding='UTF-8'):string{return strtolower($v);}}
require dirname(__DIR__).'/src/lookup.php';
$config=['app_user_agent'=>'BibliotecAPP-tests'];
function t(bool $c,string $why){if(!$c)throw new RuntimeException($why);}
$calls=[];
$fetch=function(string $url)use(&$calls):?array {
    $calls[]=$url;
    parse_str((string)parse_url($url,PHP_URL_QUERY),$params);
    if(str_contains($url,'/isbn/9788433948090.json'))return ['title'=>'El mago','covers'=>[1345],'works'=>[['key'=>'/works/OL123W']]];
    if(str_contains($url,'googleapis.com'))return ['items'=>[
        ['volumeInfo'=>['title'=>'El mago','authors'=>['John Fowles'],'industryIdentifiers'=>[['identifier'=>'9788433948090']], 'imageLinks'=>['thumbnail'=>'https://books.google.com/books/content?id=exact']]],
        ['volumeInfo'=>['title'=>'El mago','authors'=>['John Fowles'],'imageLinks'=>['thumbnail'=>'https://books.google.com/books/content?id=another']]],
        ['volumeInfo'=>['title'=>'El mago de Oz','authors'=>['L. Frank Baum'],'imageLinks'=>['thumbnail'=>'https://books.google.com/books/content?id=falsepositive']]]
    ]];
    if(str_contains($url,'openlibrary.org/search'))return ['docs'=>[['title'=>'El mago','cover_i'=>432,'author_name'=>['John Fowles']],['title'=>'El mago de Oz','cover_i'=>123,'author_name'=>['L. Frank Baum']]]];
    if(str_contains($url,'/works/OL123W.json'))return ['description'=>['type'=>'/type/text','value'=>'Una novela con sinopsis en la ficha de obra.']];
    return [];
};
$out=lookup_cover_candidates_detail('9788433948090','8433948090','El mago','John Fowles','Anagrama','',$fetch);
t($out['mode']==='automatico','Una sola búsqueda automática');
t(count($out['candidates'])>=5,'Portadas de múltiples coincidencias');
t(count($out['candidates'])<=12,'Máximo 12');
t(in_array('https://books.google.com/books/content?id=falsepositive',array_column($out['candidates'],'url'),true),'Falsos positivos visibles, no eliminados');
t(count(array_filter($out['candidates'],fn($v)=>$v['isbn_exacto']))>=2,'Coincidencias ISBN identificadas');
t(count(array_filter($out['candidates'],fn($v)=>$v['fuente']==='Open Library'))<=4,'Equilibrio Open Library');
t((bool)array_filter($calls,fn($url)=>str_contains($url,'inauthor%3A')),'Primera búsqueda título y autor');
t((bool)array_filter($calls,fn($url)=>str_contains($url,'/isbn/9788433948090.json')),'Portada por edición Open Library');
$ol=lookup_ol_work_description(['works'=>[['key'=>'/works/OL123W']]],$fetch);
t($ol['descripcion']==='Una novela con sinopsis en la ficha de obra.','Sinopsis desde obra verificada');
t(lookup_ol_work_description(['works'=>[['key'=>'https://malicious.example/']]],$fetch)===[],'No URL arbitraria');
$google=['items'=>[['volumeInfo'=>['title'=>'El mago','authors'=>['John Fowles'],'publisher'=>'Otra editorial','description'=>'Sinopsis verificada por título y autor']]]];
$enriched=supplemental_work_fields($google,null,'El mago','Anagrama','','','John Fowles');
t($enriched['descripcion']['valor']==='Sinopsis verificada por título y autor','Sinopsis obra con editorial diferente y autor coincidente');
$bad=supplemental_work_fields($google,null,'El mago','Anagrama','','','Otro autor');
t(!isset($bad['descripcion']),'No importar sinopsis con autor contradictorio');
echo "OK v0.2.33 · búsqueda progresiva, ISBN exacto, alternativas, sinopsis, seguridad\n";
