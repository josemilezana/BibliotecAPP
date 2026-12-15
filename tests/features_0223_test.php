<?php
declare(strict_types=1);
// Pruebas de validación y formato, sin MySQL ni datos reales.
function fail(string $message,int $code=400): never {throw new InvalidArgumentException($message);}
require dirname(__DIR__).'/src/genres.php';
foreach(['0.5','1','1.5','2.5','3.5','4','4.5','5'] as $n){
 $v=personal_rating_value(['valoracion_personal'=>$n]);
 assert($v===(float)$n,"Valoración $n");
}
foreach(['','6','5.5','-1','0','1.7','abc'] as $n){
 if($n===''){assert(personal_rating_value(['valoracion_personal'=>$n])===null);continue;}
 try{personal_rating_value(['valoracion_personal'=>$n]);throw new Exception('Aceptado incorrectamente: '.$n);}catch(InvalidArgumentException $e){}
}
assert(count(genre_ids_input(['generos'=>[1,2,3]]))===3);
foreach([[1,2,3,4],[1,1],[-1],['x']] as $bad){
 try{genre_ids_input(['generos'=>$bad]);throw new Exception('Géneros incorrectos permitidos');}catch(InvalidArgumentException $e){}
}
echo "OK: valoración en medias estrellas, límites de géneros y duplicados.\n";
