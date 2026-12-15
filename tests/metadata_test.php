<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/lookup.php';
function assertion(bool $condition, string $message): void {
    if (!$condition) { fwrite(STDERR,"FALLO: $message\n");exit(1); }
}
$google=['items'=>[
    ['volumeInfo'=>['title'=>'Edición equivocada','industryIdentifiers'=>[['type'=>'ISBN_13','identifier'=>'9781111111111']]]],
    ['volumeInfo'=>['title'=>'Edición correcta','industryIdentifiers'=>[['type'=>'ISBN_13','identifier'=>'9780140328721']],
        'authors'=>['Roald Dahl'],'publisher'=>'Puffin','publishedDate'=>'1988']]
]];
assertion(google_book_from_json($google,'9780140328721','0140328726')['titulo']==='Edición correcta','Google debe descartar ISBN ajenos');
assertion(google_book_from_json($google,'9789999999999','')===null,'Google no puede aceptar título similar');
$books=['ISBN:0140328726'=>['title'=>'Test','authors'=>[['name'=>'Autor A']],'publishers'=>[['name'=>'Editorial A']]]];
assertion(openlibrary_books_from_json($books,'0140328726')['autores']==='Autor A','Open Library books API');
$edition=['title'=>'Edición exacta','isbn_13'=>['9780140328721'],'isbn_10'=>['0140328726'], 'covers'=>[1024], 'publishers'=>['Editorial B']];
assertion(openlibrary_edition_from_json($edition,'9780140328721','0140328726')['editorial']==='Editorial B','Open Library edición exacta');
assertion(openlibrary_edition_from_json($edition,'9789999999999','')===null,'No mezclar ediciones');
echo "OK · 5 pruebas de proveedores bibliográficos superadas\n";
