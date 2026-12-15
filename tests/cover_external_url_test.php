<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/lookup.php';
$cases=[
 'https://cms.anagrama-ed.es/uploads/media/portadas/0001/30/01adaa2632fe4953af50863a2090dded4230745c.jpeg'=>true,
 'https://covers.openlibrary.org/b/id/12345-M.jpg'=>true,
 'https://img1.example-press.com/images/front.webp?size=500'=>true,
 'http://cms.anagrama-ed.es/uploads/media/p.jpg'=>false,
 'javascript:alert(1)'=>false,
 'https://127.0.0.1/foo.jpg'=>false,
 'https://localhost/foo.jpg'=>false,
 'https://dev.intranet.local/book.jpg'=>false,
 'https://someone:password@static.example.invalid/book.jpg'=>false,
 'https://static.example.com:8889/book.jpg'=>false,
 'https://internal.test/book.jpg'=>false,
 'https://foo.example.invalid/book.jpg'=>false,
 'https://google.com/search?tbm=isch&q=foo'=>true, // HTTPS puede ser valido sintácticamente, pero la previsualización del navegador rechazará HTML.
];
foreach ($cases as $url=>$valid){
 $actual=cover_safe_user_url($url);
 if (($actual!=='' )!==$valid){fwrite(STDERR,"FAIL valid=$valid URL=$url resultado=$actual\n");exit(1);}
}
assert(cover_safe_provider_url('https://cms.anagrama-ed.es/a.jpeg')==='');
echo "OK · URLs HTTPS de portadas manuales válidas y exclusión de destinos internos.\n";
