<?php
declare(strict_types=1);
if (!function_exists('mb_strtolower')) { function mb_strtolower(string $s,string $enc='UTF-8'):string{return strtolower($s);} }
require dirname(__DIR__).'/src/lookup.php';
function ok_pages(bool $value,string $message):void {if(!$value){fwrite(STDERR,"ERROR: $message\n");exit(1);}}
$isbn='9788478884957';$short='8478884955';
$google=['items'=>[
 ['id'=>'withoutPages','volumeInfo'=>['title'=>'Harry Potter y la cámara secreta','authors'=>['J. K. Rowling'],'publisher'=>'Salamandra','description'=>'Prueba','industryIdentifiers'=>[['identifier'=>$isbn]]]],
 ['id'=>'withPages','volumeInfo'=>['title'=>'Harry Potter y la cámara secreta','authors'=>['J. K. Rowling'],'publisher'=>'Salamandra','description'=>'Prueba','pageCount'=>286,'industryIdentifiers'=>[['identifier'=>$short]]]],
 ['id'=>'otherBook','volumeInfo'=>['title'=>'Edición incorrecta','pageCount'=>999,'industryIdentifiers'=>[['identifier'=>'9780000000002']]]],
]];
$found=google_books_exact_from_json($google,$isbn,$short);
ok_pages(count($found)===2 && $found[0]['paginas']===null && $found[1]['paginas']===286,'leer todos los resultados ISBN');
$fetch=static function(string $url)use($google):?array{
 if(str_contains($url,'googleapis.com/books/v1/volumes?q=isbn%3A9788478884957')) return $google;
 return [];
};
$book=lookup_external($isbn,$short,$fetch,static fn()=>null);
ok_pages($book!==null && $book['paginas']===286,'recuperar paginas del segundo registro Google');
ok_pages($book['fuentes_campos']['paginas']==='googlebooks','registrar procedencia');
$diag=$book['diagnostico_paginas'];
ok_pages($diag[0]['isbn_exacto']===2 && $diag[0]['paginas']===[286],'diagnóstico Google');
$googleOne=['items'=>[$google['items'][0]]];
$fetchDetail=static function(string $url)use($googleOne,$isbn):?array{
 if(str_contains($url,'googleapis.com/books/v1/volumes?q=isbn%3A9788478884957')) return $googleOne;
 if(str_contains($url,'googleapis.com/books/v1/volumes/withoutPages')) return [
  'id'=>'withoutPages',
  'volumeInfo'=>['title'=>'Harry Potter y la cámara secreta','pageCount'=>286,
     'industryIdentifiers'=>[['identifier'=>$isbn]]]
 ];
 return [];
};
$book2=lookup_external($isbn,$short,$fetchDetail,static fn()=>null);
ok_pages($book2!==null && $book2['paginas']===286,'consultar detalle del volumen cuando el listado carezca de páginas');
$fetchWrong=static function(string $url)use($googleOne):?array{
 if(str_contains($url,'googleapis.com/books/v1/volumes?q=isbn%3A9788478884957')) return $googleOne;
 if(str_contains($url,'googleapis.com/books/v1/volumes/withoutPages')) return [
  'id'=>'withoutPages','volumeInfo'=>['title'=>'Edición ajena','pageCount'=>999,
   'industryIdentifiers'=>[['identifier'=>'9780000000002']]]
 ];
 return [];
};
$book3=lookup_external($isbn,$short,$fetchWrong,static fn()=>null);
ok_pages($book3!==null && $book3['paginas']===null,'no importar páginas de ISBN distinto');
echo "OK · múltiples resultados, detalle, ISBN exacto, procedencia y diagnóstico de páginas\n";
