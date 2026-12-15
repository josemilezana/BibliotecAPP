<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/ratings.php';
function ck16($test,$message): void {if(!$test){fwrite(STDERR,"ERROR $message\n");exit(1);}}
putenv('HARDCOVER_API_TOKEN=TEST_TOKEN_FOR_FIXTURES');
$valid=[
 'data'=>['editions'=>[
   ['isbn_13'=>'9789999999999','isbn_10'=>'','book'=>['id'=>1,'rating'=>4.9,'ratings_count'=>9999]],
   ['isbn_13'=>'9788478884957','isbn_10'=>'8478884955','book'=>['id'=>45,'rating'=>4.25,'ratings_count'=>1248]]
 ]]
];
$fetch=fn($query,$vars,$token)=>($token==='TEST_TOKEN_FOR_FIXTURES' && $vars['isbn']==='9788478884957')?$valid:null;
$r=hardcover_rating_by_isbn('9788478884957','8478884955',$fetch);
ck16($r['estado']==='ok' && $r['puntuacion']===4.25 && $r['votos']===1248 && $r['referencia']==='book:45','ISBN exacto, votos y obra');
ck16(hardcover_rating_from_json($valid,'9781234567897','')===null,'no confundir ISBN');
ck16(hardcover_rating_from_json(['data'=>['editions'=>[['isbn_13'=>'9788478884957','book'=>['rating'=>null,'ratings_count'=>0]]]]],'9788478884957','8478884955')===null,'no confundir ausencia con cero');
$r=hardcover_rating_by_isbn('9788478884957','8478884955',fn()=>null);
ck16($r['estado']==='error','error de API distinguible');
$via10=['data'=>['editions'=>[['isbn_13'=>'','isbn_10'=>'8478884955','book'=>['id'=>55,'rating'=>4.1,'ratings_count'=>10]]]]];
$calls=[];
$test=fn($query,$vars)=>$vars['isbn']==='8478884955'?$via10:['data'=>['editions'=>[]]];
$r=hardcover_rating_by_isbn('9788478884957','8478884955',$test);
ck16($r['estado']==='ok' && $r['puntuacion']===4.1,'respaldo ISBN10');
// Verificar que no se expone la credencial por los mensajes de error.
ck16(!str_contains(json_encode(rating_error('Hardcover: token no autorizado (HTTP 401)')),'TEST_TOKEN'),'no filtrar clave');
$r=openlibrary_rating_by_isbn('9788478884957','8478884955',fn($url)=>str_contains($url,'/ratings.json')?['summary'=>['average'=>4.2,'count'=>460]]:['isbn_13'=>['9788478884957'],'works'=>[['key'=>'/works/OL82563W']]]);
ck16($r['estado']==='ok','Open Library sigue funcionando');
echo "OK v0.2.16 parser Hardcover ISBN exacto/10, respuestas vacías y Open Library\n";
