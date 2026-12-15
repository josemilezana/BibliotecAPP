<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/lookup.php';
function check_bne(bool $ok, string $label): void {
    if (!$ok) { fwrite(STDERR, "ERROR $label\n"); exit(1); }
}
check_bne(marc020_isbn('978-84-16280-35-3 (rústica)')==='9788416280353', 'ISBN 13 con guiones y soporte');
check_bne(marc020_isbn('84-16280-35-3')==='8416280353', 'ISBN 10 con guiones');
check_bne(marc020_isbn('849000000000123456789')==='', 'Rechaza ISBN excesivamente largo');
if (!class_exists('DOMDocument')) {
    echo "OK · pruebas de ISBN MARC superadas; parser XML pendiente de probar en PHP MAMP (ext-dom no está instalada en este entorno).\n";
    exit(0);
}

// Fixtures MARC21/SRU simulados, NO son respuestas obtenidas de la BNE.
$record = static function(string $isbn, string $title, string $author, string $publisher, string $year, string $synopsis): string {
    return '<record xmlns="http://www.loc.gov/MARC21/slim">'
        .'<datafield tag="020"><subfield code="a">'.htmlspecialchars($isbn,ENT_XML1).'</subfield></datafield>'
        .'<datafield tag="100"><subfield code="a">'.htmlspecialchars($author,ENT_XML1).'</subfield></datafield>'
        .'<datafield tag="245"><subfield code="a">'.htmlspecialchars($title,ENT_XML1).'</subfield></datafield>'
        .'<datafield tag="264"><subfield code="b">'.htmlspecialchars($publisher,ENT_XML1).'</subfield>'
        .'<subfield code="c">'.htmlspecialchars($year,ENT_XML1).'</subfield></datafield>'
        .'<datafield tag="520"><subfield code="a">'.htmlspecialchars($synopsis,ENT_XML1).'</subfield></datafield>'
        .'</record>';
};
$wrap=static fn(string $r): string=>'<searchRetrieveResponse xmlns="http://www.loc.gov/zing/srw/">'
    .'<records><record><recordData>'.$r.'</recordData></record></records></searchRetrieveResponse>';
$bad=$wrap($record('9789999999999','Título equivocado','Autor X','Editorial X','2000','Error'));
check_bne(bne_marc_from_xml($bad,'9788433948090','8433948090')===null, 'Rechazar ISBN ajeno');
$rob=$wrap($record('978-84-16280-35-3 (rústica)','Robinson Crusoe /','Defoe, Daniel,','Siruela,','[2015]','Aventuras en una isla.'));
$one=bne_marc_from_xml($rob,'9788416280353','8416280353');
check_bne($one!==null && $one['titulo']==='Robinson Crusoe' && $one['editorial']==='Siruela' && $one['anio_publicacion']==='2015' && $one['fuente']==='bne','Robinson Crusoe fixture');
$mag=$wrap($record('9788433948090','El mago /','Fowles, John,','Anagrama,','2025','Una novela.'));
$two=bne_marc_from_xml($mag,'9788433948090','8433948090');
check_bne($two!==null && $two['titulo']==='El mago' && $two['editorial']==='Anagrama' && $two['anio_publicacion']==='2025' && $two['autores']==='John Fowles' && $two['paginas']===680,'El mago fixture');
// El mago: registro de ejemplo sin 100 ni 264/260$c. MARC 245$c y 008
// permiten rescatar autor y año si el catálogo los publica.
$fixed = '251013s2025    xx          000 0 spa  '; // 008: 07-10 = 2025
$alt = '<record xmlns="http://www.loc.gov/MARC21/slim">'
     .'<controlfield tag="008">'.$fixed.'</controlfield>'
     .'<datafield tag="020"><subfield code="a">9788433948090</subfield></datafield>'
     .'<datafield tag="245"><subfield code="a">El mago</subfield><subfield code="c">John Fowles ; traducción de Ana</subfield></datafield>'
     .'<datafield tag="264"><subfield code="b">Anagrama</subfield></datafield>'
     .'</record>';
$enriched=bne_marc_from_xml($wrap($alt),'9788433948090','8433948090');
check_bne(($enriched['autores'] ?? '')==='John Fowles' && ($enriched['anio_publicacion'] ?? '')==='2025','MARC 245 c y 008');
$evil='<!DOCTYPE r [<!ENTITY xxe SYSTEM "file:///etc/passwd">]>' . $mag;
check_bne(bne_marc_from_xml($evil,'9788433948090','8433948090')===null,'Rechazar XML inválido/documentos mixtos');
echo "OK · 8 pruebas BNE (simuladas) superadas\n";
