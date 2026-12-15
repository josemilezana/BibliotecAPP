<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/ratings.php';
function check14($ok, $msg) {if (!$ok) {fwrite(STDERR,"FAIL: $msg\n");exit(1);}}
$code='9788478884957'; $isbn10='8478884955';
$edition=null;
$search=['numFound'=>1,'docs'=>[['key'=>'/works/OL82563W','isbn'=>[$code,$isbn10],'title'=>'Harry Potter and the Chamber of Secrets']]];
$ratings=['summary'=>['average'=>4.2,'count'=>460]];
$urls=[];
$fetch=function(string $url)use(&$urls,$search,$ratings){$urls[]=$url;
 if(str_contains($url,'/isbn/'))return null; // simula redirección HTTP o caída del endpoint
 if(str_contains($url,'search.json'))return $search;
 if(str_contains($url,'/ratings.json'))return $ratings;
 return null;
};
$r=openlibrary_rating_by_isbn($code,$isbn10,$fetch);
check14($r['estado']==='ok','fallback works');
check14($r['puntuacion']===4.2&&$r['votos']===460,'rating OK');
check14(count($urls)===3,'one edition one search one rating');
check14(str_contains($urls[1],'isbn=9788478884957'),'search by ISBN');
$bad=['docs'=>[['key'=>'/works/OL82563W','isbn'=>['9788433979230']]]];
check14(openlibrary_work_key_from_search($bad,$code,$isbn10)===null,'reject unrelated ISBN');
check14(openlibrary_work_key_from_search(['docs'=>[['key'=>'/works/OL82563W']]],$code,$isbn10)===null,'reject absent ISBN');
check14(openlibrary_work_key_from_search(['docs'=>[['key'=>'/works/OL82563W','isbn'=>[$isbn10]]]],$code,$isbn10)==='OL82563W','accept isbn10');
// Si la ficha ISBN funciona, el plan B no se ejecuta.
$direct=['isbn_13'=>[$code],'works'=>[['key'=>'/works/OL82563W']]];
$seen=[];
$fetch=function($url) use (&$seen,$direct,$ratings){$seen[]=$url;return str_contains($url,'/isbn/')?$direct:$ratings;};
$r=openlibrary_rating_by_isbn($code,$isbn10,$fetch);
check14($r['estado']==='ok'&&count($seen)===2,'direct two calls');
echo "OK v0.2.14 Open Library fallback ISBN exact + no false match\n";
