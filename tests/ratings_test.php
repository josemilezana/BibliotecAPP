<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/ratings.php';
function eq($a,$b,string $msg):void {if($a!==$b){fwrite(STDERR,"ERROR $msg: ".var_export($a,true)." != ".var_export($b,true)."\n");exit(1);}}
$items=['items'=>[
 ['id'=>'wrong','volumeInfo'=>['industryIdentifiers'=>[['identifier'=>'9780000000002']],'averageRating'=>5,'ratingsCount'=>900]],
 ['id'=>'empty','volumeInfo'=>['industryIdentifiers'=>[['identifier'=>'9788433948090']]]],
 ['id'=>'valid','volumeInfo'=>['industryIdentifiers'=>[['identifier'=>'9788433948090']],'averageRating'=>3.5,'ratingsCount'=>157]],
 ['id'=>'weak','volumeInfo'=>['industryIdentifiers'=>[['identifier'=>'9788433948090']],'averageRating'=>4.8,'ratingsCount'=>2]],
]];
$x=google_rating_from_json($items,'9788433948090','8433948090');
eq($x['puntuacion'],3.5,'Google acepta nota 3.5');eq($x['votos'],157,'Google selecciona más votos');eq($x['referencia'],'valid','Google no elige otra edición');
eq(google_rating_from_json(['items'=>[['volumeInfo'=>['averageRating'=>4.9,'ratingsCount'=>500]]]],'9788433948090','8433948090'),null,'Sin ISBN comprobable no inventar puntuación');
eq(rating_valid(5.1),null,'No validar nota >5');eq(rating_valid(0),null,'Sin puntuación no usar cero estrellas');
$edition=['isbn_13'=>['9788433948090'],'works'=>[['key'=>'/works/OL104030W']]];
eq(openlibrary_work_key_from_json($edition,'9788433948090','8433948090'),'OL104030W','identificar obra exacta');
eq(openlibrary_work_key_from_json($edition,'9788416280353','8416280358'),null,'Rechazar otra edición');
$ol=['summary'=>['average'=>3.72,'count'=>109]];
eq(openlibrary_rating_from_json($ol)['votos'],109,'votos obra');
eq(openlibrary_rating_from_json(['summary'=>['average'=>null,'count'=>0]]),null,'sin votos = sin valoraciones');
$urls=[];$fetch=function($url) use (&$urls,$edition,$ol){$urls[]=$url;return str_contains($url,'/ratings.json')?$ol:$edition;};
$r=openlibrary_rating_by_isbn('9788433948090','8433948090',$fetch);
eq($r['estado'],'ok','openlibrary obtiene valoración');eq(count($urls),2,'dos endpoints OL');
$g=google_rating_by_isbn('9788433948090','8433948090',fn($url)=>$items);
eq($g['estado'],'ok','google obtiene valoración');eq($g['puntuacion'],3.5,'valor preciso');
$no=google_rating_by_isbn('9788433948090','8433948090',fn($url)=>['items'=>[]]);eq($no['estado'],'sin_datos','sin resultados');
$err=openlibrary_rating_by_isbn('9788433948090','8433948090',fn($url)=>null);eq($err['estado'],'error','fallo de API');
echo "OK rating parser Google/Open Library exact ISBN + work + missing\n";
