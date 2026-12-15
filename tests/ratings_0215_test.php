<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/ratings.php';
function ck15($good, $label): void {if (!$good){fwrite(STDERR,"FAIL $label\n");exit(1);}}
$code='9788478884957';$ten='8478884955';
$one=['isbn_13'=>[$code],'works'=>[['key'=>'/works/OL82563W']]];
$ratings=['summary'=>['average'=>4.2,'count'=>460]];
$r=openlibrary_rating_by_isbn($code,$ten,fn($url)=>str_contains($url,'/ratings.json')?$ratings:$one);
ck15($r['estado']==='ok' && $r['votos']===460,'respuesta tras redirección resuelta');
$r=google_rating_by_isbn($code,$ten,fn($url)=>null);
ck15($r['estado']==='error' && $r['referencia']==='Error de consulta','Google error informativo');
ck15(rating_error('HTTP 429: límite temporal de consultas')['referencia']==='HTTP 429: límite temporal de consultas','referencia 429');
ck15(rating_error('cURL 60')['referencia']==='cURL 60','certificados');
ck15(google_rating_from_json(['items'=>[['volumeInfo'=>['averageRating'=>4.5,'ratingsCount'=>30,'industryIdentifiers'=>[['identifier'=>$code]]]]]],$code,$ten)['votos']===30,'ISBN exacto Google');
ck15(openlibrary_work_key_from_search(['docs'=>[['key'=>'/works/OL82563W','isbn'=>[$code]]]],$code,$ten)==='OL82563W','alternativa ISBN exacto');
echo "OK v0.2.15 parse, fallback, errores 429 y cURL\n";
