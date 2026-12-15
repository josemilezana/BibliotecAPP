<?php
declare(strict_types=1);
// El PHP CLI del entorno de empaquetado puede no incluir mbstring.
// Estas funciones de respaldo son SOLO de tests; MAMP tiene mbstring.
if(!function_exists('mb_strtolower')) { function mb_strtolower(string $s,string $enc='UTF-8'):string{return strtolower($s);} }
require dirname(__DIR__).'/src/lookup.php';
function check_e(bool $yes,string $message):void{if(!$yes){fwrite(STDERR,"FALLO: $message\n");exit(1);}}
check_e(marc_page_count('680 p. : ilustraciones ; 23 cm')===680,'MARC 680 p.');
check_e(marc_page_count('XVI, 336 páginas ; 24 cm')===336,'MARC romanos + 336 páginas');
check_e(marc_page_count('2 volúmenes')===null,'MARC no interpretar volúmenes');
check_e(edition_page_count(680)===680 && edition_page_count('0')===null,'rango páginas');
check_e(edition_year('2025-11-19')==='2025','año desde fecha Google');
$exact=[
 ['fuente'=>'googlebooks','titulo'=>'El mago','autores'=>'','editorial'=>'Anagrama','anio_publicacion'=>'','paginas'=>null,'descripcion'=>''],
 ['fuente'=>'bne','titulo'=>'El mago','autores'=>'','editorial'=>'Anagrama','anio_publicacion'=>'2025','paginas'=>680,'descripcion'=>''],
];
$merged=merge_exact_editions($exact);
check_e($merged['anio_publicacion']==='2025' && $merged['paginas']===680 && $merged['fuentes_campos']['paginas']==='bne','mezcla campos ISBN exacto');
$secondaryGoogle=['items'=>[
 ['volumeInfo'=>['title'=>'El mago de Oz','authors'=>['L. Frank Baum'],'publisher'=>'Anagrama','pageCount'=>200]],
 ['volumeInfo'=>['title'=>'El mago','authors'=>['John Fowles'],'publisher'=>'Anagrama','publishedDate'=>'1965','pageCount'=>550,'description'=>'Novela de John Fowles']],
 ]];
$secondaryOL=['docs'=>[['title'=>'El mago','author_name'=>['Autor falso'],'publisher'=>['Otra editorial'],'first_publish_year'=>1965]]];
$work=supplemental_work_fields($secondaryGoogle,$secondaryOL,'El mago','Anagrama','', '');
check_e($work['autores']['valor']==='John Fowles','completar autor de obra concordante');
check_e(!isset($work['anio_publicacion']) && !isset($work['paginas']),'no tomar fecha ni páginas de otra edición');
$noMatch=supplemental_work_fields($secondaryGoogle,$secondaryOL,'El mago','Editorial inexistente','','');
check_e(!isset($noMatch['autores']),'no aceptar obra con editorial contradictoria');
$fetch=function(string $url) use($secondaryGoogle):?array {
 if(str_contains($url,'q=isbn%3A9788433948090')) return ['items'=>[['volumeInfo'=>[
    'title'=>'El mago','industryIdentifiers'=>[['identifier'=>'9788433948090']],
    'publisher'=>'Anagrama']]]];
 if(str_contains($url,'q=intitle%3A')) return $secondaryGoogle;
 return [];
};
$bne=static fn(string $isbn13,string $isbn10):array => ['titulo'=>'El mago','autores'=>'','editorial'=>'Anagrama','anio_publicacion'=>'2025','paginas'=>680,'fuente'=>'bne','descripcion'=>''];
$book=lookup_external('9788433948090','8433948090',$fetch,$bne);
check_e($book!==null && $book['autores']==='John Fowles' && $book['anio_publicacion']==='2025' && $book['paginas']===680,'búsqueda escalonada El mago');
check_e($book['fuentes_campos']['autores']==='Google Books (obra)' && $book['fuentes_campos']['paginas']==='bne','procedencia por campo');
$wrong=static fn(string $url):array=>['items'=>[['volumeInfo'=>['title'=>'El mago','authors'=>['Otro autor'],'industryIdentifiers'=>[['identifier'=>'9781111111111']]]]]];
$missing=lookup_external('9788433948090','8433948090',$wrong,static fn()=>null);
check_e($missing===null,'ISBN erróneo no se acepta por título');
echo "OK · 11 pruebas enriquecimiento sin red\n";
