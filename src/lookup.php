<?php
declare(strict_types=1);

/** Consulta pública HTTPS con límites de tiempo/tamaño; nunca acepta URL aportadas por usuarios. */
function remote_json(string $url, ?array &$diagnostico = null, int $timeout=15): ?array {
    global $config;
    $diagnostico = ['http'=>0, 'curl'=>0, 'error'=>''];
    if (!function_exists('curl_init')) {
        $diagnostico['error'] = 'Extensión cURL no instalada';
        return null;
    }
    $ch = curl_init($url);
    $buffer = '';
    curl_setopt_array($ch, [
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 3,
        CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_CONNECTTIMEOUT => min(5,max(2,$timeout)),
        CURLOPT_TIMEOUT => max(2,min(15,$timeout)),
        CURLOPT_USERAGENT => $config['app_user_agent'] ?? 'Biblioteca/0.2.15 (PHP)',
        CURLOPT_HTTPHEADER => ['Accept: application/json'],
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_WRITEFUNCTION => static function ($ch, string $part) use (&$buffer): int {
            if (strlen($buffer)+strlen($part)>1500000) return 0;
            $buffer.=$part;
            return strlen($part);
        },
    ]);
    $ok = curl_exec($ch);
    $diagnostico['http'] = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $diagnostico['curl'] = (int) curl_errno($ch);
    $diagnostico['error'] = (string) curl_error($ch);
    curl_close($ch);
    if ($ok !== true || $diagnostico['http'] !== 200 || $buffer === '') return null;
    $data = json_decode($buffer,true);
    if (!is_array($data)) $diagnostico['error'] = 'Respuesta JSON inválida';
    return is_array($data) ? $data : null;
}

/**
 * Descarga XML de un proveedor preconfigurado, con TLS y límites.
 * El cliente nunca puede inyectar URLs: el ISBN se valida en api.php.
 */
function remote_xml(string $url): ?string {
    global $config;
    if (!function_exists('curl_init')) return null;
    $ch = curl_init($url);
    $buffer = '';
    curl_setopt_array($ch, [
        // La BNE puede redirigir a su infraestructura Alma; solo se permiten HTTPS.
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 2,
        CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 5,
        CURLOPT_USERAGENT => $config['app_user_agent'] ?? 'Biblioteca/0.2.4',
        CURLOPT_HTTPHEADER => ['Accept: application/xml, text/xml;q=0.9'],
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_WRITEFUNCTION => static function ($ch, string $part) use (&$buffer): int {
            if (strlen($buffer) + strlen($part) > 1200000) return 0;
            $buffer .= $part;
            return strlen($part);
        },
    ]);
    $success = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return $success === true && $status === 200 && $buffer !== '' ? $buffer : null;
}

/** Solo acepta el ISBN de inicio de 020$a, sin notas de encuadernación. */
function marc020_isbn(string $value): string {
    if (!preg_match('/^\s*([0-9Xx][0-9Xx\s-]{8,23})/', $value, $m)) return '';
    $number = strtoupper(preg_replace('/[^0-9X]/i', '', trim($m[1])));
    return in_array(strlen($number), [10, 13], true) ? $number : '';
}

/** Paginación de MARC 300$a: sólo descripción de UN volumen con páginas concretas.
 * Evita confundir 2 volúmenes, preliminares romanos o dimensiones con páginas.
 */
function marc_page_count(string $extent): ?int {
    $part=trim(explode(';',explode(':',$extent,2)[0],2)[0]);
    if (preg_match('/\b(?:volúmenes|volumenes|volumes|v\.)\b/iu',$part)) return null;
    if (preg_match('/(?:^|[,\s(])([1-9][0-9]{0,4})\s*(?:p\.|páginas?|pages?)(?:$|\b|\s|\))/iu',$part,$m)) {
        $count=(int)$m[1];return $count>=1&&$count<=20000?$count:null;
    }
    // MARC también puede registrar la paginación como "XV, 680" sin unidad explícita.
    if (preg_match('/^(?:[IVXLCDM]+\s*,\s*)?([1-9][0-9]{1,4})$/iu',$part,$m))return (int)$m[1];
    return null;
}
function edition_page_count($value): ?int {
    if (!is_int($value) && !is_string($value)) return null;
    if (!preg_match('/^[0-9]{1,5}$/',(string)$value))return null;
    $n=(int)$value;return $n>=1&&$n<=20000?$n:null;
}
function edition_year(string $date): string {
    return preg_match('/(?<![0-9])(1[5-9][0-9]{2}|20[0-9]{2}|21[0-9]{2})(?![0-9])/', $date, $m)?$m[1]:'';
}

/** En MARC 100$a el apellido puede ir primero y acompañado de fechas. */
function marc_personal_name(string $name): string {
    $name=trim($name, ' /:;=,.');
    $name=preg_replace('/,?\s*(?:ca?\.?\s*)?\d{4}\s*[-–]\s*\d{0,4}\.?$/u','',$name);
    if(preg_match('/^([^,]{2,90}),\s*([^,]{2,90})$/u',$name,$m)){
        return trim($m[2]).' '.trim($m[1]);
    }
    return trim($name, ' /:;=,.');
}
/** Extrae una ficha MARC21 solamente si 020$a coincide exactamente con el ISBN pedido. */
function bne_marc_from_xml(?string $xml, string $isbn13, string $isbn10): ?array {
    if (!$xml || !class_exists('DOMDocument')) return null;
    $doc = new DOMDocument();
    $old = libxml_use_internal_errors(true);
    try {
        if (!$doc->loadXML($xml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) return null;
        $xp = new DOMXPath($doc);
        $records = $xp->query('//*[local-name()="recordData"]/*[local-name()="record"]');
        if (!$records) return null;
        foreach ($records as $record) {
            $fieldValues = static function (string $tag, string $code) use ($xp, $record): array {
                $query = './*[local-name()="datafield" and @tag="'.$tag.'"]/*[local-name()="subfield" and @code="'.$code.'"]';
                $result = [];
                foreach ($xp->query($query, $record) as $node) {
                    $value = trim(preg_replace('/\s+/u', ' ', $node->textContent));
                    if ($value !== '') $result[] = $value;
                }
                return $result;
            };
            $accepted = false;
            foreach ($fieldValues('020', 'a') as $raw) {
                $num = marc020_isbn($raw);
                if ($num === $isbn13 || ($isbn10 !== '' && $num === $isbn10)) {
                    $accepted = true;
                    break;
                }
            }
            if (!$accepted) continue;
            $titles = $fieldValues('245', 'a');
            $title = rtrim(trim($titles[0] ?? ''), ' /:;=,.');
            if ($title === '') continue;
            $subtitles = $fieldValues('245', 'b');
            $subtitle = rtrim(trim($subtitles[0] ?? ''), ' /:;=,.');
            // 245$b puede incluir el resto de la mención de responsabilidad tras la barra.
            if ($subtitle !== '') {
                $subtitle = trim(explode(' / ', $subtitle, 2)[0]);
                if ($subtitle !== '') $title .= ': ' . $subtitle;
            }
            $authors = array_merge(array_map('marc_personal_name', $fieldValues('100','a')), $fieldValues('110','a'));
            // 245$c suele identificar al responsable incluso sin 100: "John Fowles ; traducción de ...".
            // No confundimos al traductor con el autor principal.
            if (!$authors) {
                $responsibility = $fieldValues('245', 'c');
                if ($responsibility) {
                    $main = trim(preg_split('/\s*;\s*|\s*\/\s*/u', $responsibility[0], 2)[0]);
                    $main = preg_replace('/^(?:por|de|by|escrito por)\s+/iu', '', $main);
                    if ($main !== '' && mb_strlen($main, 'UTF-8') < 110) $authors = [$main];
                }
            }
            if (!$authors) {
                foreach ($xp->query('./*[local-name()="datafield" and @tag="700"]', $record) as $entry) {
                    $role = '';
                    foreach ($xp->query('./*[local-name()="subfield" and (@code="e" or @code="4")]', $entry) as $roleNode) $role .= ' '.mb_strtolower($roleNode->textContent, 'UTF-8');
                    if (preg_match('/traduc|translator|\btrl\b|ilustr|illustrator|editor/u', $role)) continue;
                    foreach ($xp->query('./*[local-name()="subfield" and @code="a"]', $entry) as $node) {
                        $authors[] = marc_personal_name($node->textContent);break;
                    }
                    if ($authors) break;
                }
            }
            $authors = array_slice(array_unique(array_filter(array_map(
                static fn(string $name): string => trim($name, ' /:;=,.'), $authors
            ))), 0, 5);
            $publishers = $fieldValues('264', 'b');
            if (!$publishers) $publishers = $fieldValues('260', 'b');
            $dates = array_merge($fieldValues('264', 'c'), $fieldValues('260', 'c'));
            $year = '';
            foreach ($dates as $date) {
                if (preg_match('/(?<![0-9])(1[5-9][0-9]{2}|20[0-9]{2}|21[0-9]{2})(?![0-9])/', $date, $m)) { $year = $m[1]; break; }
            }
            // MARC 008 posiciones 07-10: fecha 1 de publicación; no confundir con
            // la fecha de catalogación de las posiciones 00-05.
            if ($year === '') {
                foreach ($xp->query('./*[local-name()="controlfield" and @tag="008"]', $record) as $ctrl) {
                    $fixed = $ctrl->textContent;
                    $part = substr($fixed, 7, 4);
                    if (preg_match('/^(1[5-9][0-9]{2}|20[0-9]{2}|21[0-9]{2})$/', $part)) { $year = $part; break; }
                }
            }
            $desc = $fieldValues('520', 'a');
            $pages=null;
            foreach ($fieldValues('300','a') as $extent) { $pages=marc_page_count($extent);if($pages!==null)break; }
            return [
                'titulo' => $title,
                'autores' => implode(', ', $authors),
                'editorial' => trim($publishers[0] ?? '', ' /:;=,.'),
                'anio_publicacion' => $year,
                'paginas' => $pages,
                'portada_url' => '',
                'descripcion' => implode(' ', array_slice($desc, 0, 2)),
                'fuente' => 'bne',
            ];
        }
        return null;
    } finally {
        libxml_clear_errors();
        libxml_use_internal_errors($old);
    }
}

/** Servicio oficial SRU de la Biblioteca Nacional de España. */
function bne_lookup(string $isbn13, string $isbn10): ?array {
    if (!class_exists('DOMDocument')) return null;
    foreach (array_values(array_unique(array_filter([$isbn13, $isbn10]))) as $number) {
        $url = 'https://catalogo.bne.es/view/sru/34BNE_INST?' . http_build_query([
            'version' => '1.2', 'operation' => 'searchRetrieve',
            'query' => 'alma.isbn=' . $number, 'recordSchema' => 'marcxml',
            'startRecord' => 1, 'maximumRecords' => 5,
        ], '', '&', PHP_QUERY_RFC3986);
        $book = bne_marc_from_xml(remote_xml($url), $isbn13, $isbn10);
        if ($book !== null) return $book;
    }
    return null;
}

function catalog_match(string $isbn13, string $isbn10, int $libraryId): ?array {
    $sql = 'SELECT e.id, COALESCE(f.titulo,o.titulo) AS titulo,
                   COALESCE(f.autores_texto,o.autores_texto) AS autores,
                   COALESCE(f.descripcion,o.descripcion) AS descripcion,
                   COALESCE(f.editorial,e.editorial) AS editorial,
                   COALESCE(f.anio_publicacion,e.anio_publicacion) AS anio_publicacion,
                   COALESCE(f.paginas,e.paginas) AS paginas, f.genero,
                   CASE WHEN cp.edicion_id IS NOT NULL THEN cp.portada_url ELSE e.portada_url END AS portada_url, e.fuente
            FROM ediciones e JOIN obras o ON o.id=e.obra_id
            LEFT JOIN biblioteca_fichas f ON f.biblioteca_id=? AND f.edicion_id=e.id
            LEFT JOIN biblioteca_portadas cp ON cp.biblioteca_id=? AND cp.edicion_id=e.id
            WHERE e.isbn13=?';
    $args = [$libraryId,$libraryId,$isbn13];
    if ($isbn10) { $sql .= ' OR e.isbn10=?'; $args[]=$isbn10; }
    $sql .= ' LIMIT 1';
    $st = db()->prepare($sql);
    $st->execute($args);
    $item = $st->fetch();
    return $item ?: null;
}
/** Valida que los identificadores devueltos por Google pertenecen a la edición escaneada. */
/** Todos los registros de Google Books correspondientes al ISBN solicitado.
 * Antes se devolvía sólo el primer resultado, que podía carecer de pageCount.
 * Recorremos todas las coincidencias y dejamos constancia del ID de volumen
 * para una segunda consulta a la ficha detallada si faltan páginas.
 */
function google_books_exact_from_json(?array $result,string $isbn13,string $isbn10):array {
    $books=[];
    foreach (($result['items'] ?? []) as $book) {
        if (!is_array($book)) continue;
        $v=$book['volumeInfo']??[];
        if (!is_array($v) || empty($v['title'])) continue;
        $ids=array_map(static fn($s)=>strtoupper(preg_replace('/[^0-9X]/i','',(string)($s['identifier']??''))),
            array_filter($v['industryIdentifiers']??[],'is_array'));
        if (!in_array($isbn13,$ids,true) && ($isbn10==='' || !in_array($isbn10,$ids,true))) continue;
        $cover=(string)($v['imageLinks']['thumbnail']??$v['imageLinks']['smallThumbnail']??'');
        $cover=preg_replace('~^http://~i','https://',$cover);
        $books[]=[
            'paginas'=>edition_page_count($v['pageCount']??null),
            'titulo'=>(string)$v['title'],
            'autores'=>implode(', ',array_filter($v['authors']??[],'is_string')),
            'editorial'=>(string)($v['publisher']??''),
            'anio_publicacion'=>(string)($v['publishedDate']??''),
            'portada_url'=>$cover,
            'descripcion'=>trim(strip_tags((string)($v['description']??''))),
            'fuente'=>'googlebooks',
            '_volumen_id'=>is_string($book['id']??null)?$book['id']:'',
        ];
    }
    return $books;
}
/** Conserva la interfaz del parser usado por las pruebas previas. */
function google_book_from_json(?array $result,string $isbn13,string $isbn10):?array {
    $books=google_books_exact_from_json($result,$isbn13,$isbn10);
    return $books[0]??null;
}

function openlibrary_books_from_json(?array $ol, string $requested): ?array {
    $record=$ol['ISBN:'.$requested]??null;
    if (!is_array($record) || empty($record['title'])) return null;
    $authors=implode(', ',array_values(array_filter(array_map(
        static fn($a)=>is_array($a)?(string)($a['name']??''):'', $record['authors']??[]))));
    $pub=(string)($record['publishers'][0]['name']??'');
    $cover=(string)($record['cover']['medium']??$record['cover']['small']??'');
    $cover=preg_replace('~^http://~i','https://',$cover);
    // Evita la imagen transparente que Open Library devuelve como HTTP 200 si falta la portada.
    if (str_starts_with($cover,'https://covers.openlibrary.org/')) {
        $cover .= (str_contains($cover,'?')?'&':'?').'default=false';
    }
    $description=$record['notes']??'';
    if (is_array($description)) $description=$description['value']??'';
    return [
        'paginas'=>(edition_page_count($record['number_of_pages']??null) ?? marc_page_count((string)($record['pagination']??''))),
        'titulo'=>(string)$record['title'],'autores'=>$authors,
        'editorial'=>$pub,'anio_publicacion'=>(string)($record['publish_date']??''),
        'portada_url'=>$cover,'descripcion'=>(string)$description,'fuente'=>'openlibrary'
    ];
}
function openlibrary_edition_from_json(?array $edition, string $isbn13, string $isbn10): ?array {
    if (!$edition || empty($edition['title'])) return null;
    // El endpoint /isbn/{...}.json resuelve una edición; comprobamos además su lista de ISBN.
    $ids=array_merge($edition['isbn_13']??[], $edition['isbn_10']??[]);
    $ids=array_map('strtoupper',array_filter($ids,'is_string'));
    if (!in_array($isbn13,$ids,true) && (!$isbn10 || !in_array($isbn10,$ids,true))) return null;
    $coverId=(int)($edition['covers'][0]??0);
    $desc=$edition['description']??$edition['notes']??'';
    if (is_array($desc)) $desc=$desc['value']??'';
    $pub=$edition['publishers'][0]??'';
    if (is_array($pub)) $pub=$pub['name']??'';
    return [
        'paginas'=>edition_page_count($edition['number_of_pages']??null),
        'titulo'=>(string)$edition['title'], 'autores'=>'',
        'editorial'=>(string)$pub, 'anio_publicacion'=>(string)($edition['publish_date']??''),
        'portada_url'=>$coverId>0?'https://covers.openlibrary.org/b/id/'.$coverId.'-M.jpg?default=false':'',
        'descripcion'=>(string)$desc,'fuente'=>'openlibrary'
    ];
}
/** Datos complementarios de autor de la obra, NO editorial/fecha de otras ediciones. */
function ol_search_authors(string $isbn): string {
    $url='https://openlibrary.org/search.json?isbn='.rawurlencode($isbn)
       .'&fields=isbn,author_name&limit=5';
    $response=remote_json($url);
    foreach ($response['docs']??[] as $doc) {
        if (!in_array($isbn,$doc['isbn']??[],true)) continue;
        return implode(', ',array_slice(array_filter($doc['author_name']??[],'is_string'),0,5));
    }
    return '';
}
/**
 * Unifica registros de LA MISMA EDICIÓN. Autor y sinopsis pueden complementarse
 * por identidad de obra; año y páginas JAMÁS por una edición de ISBN diferente.
 * $fetch permite fixtures deterministas, sin red.
 */
function merge_exact_editions(array $editions): ?array {
    if (!$editions) return null;
    $fields=['titulo','autores','editorial','anio_publicacion','paginas','descripcion','portada_url'];
    $out=['fuente'=>$editions[0]['fuente']??'manual','fuentes_campos'=>[]];
    foreach($fields as $field) {
        $out[$field]=$field==='paginas'?null:'';
        foreach($editions as $edition) {
            $val=$edition[$field]??null;
            if($field==='paginas')$val=edition_page_count($val);
            elseif(is_string($val))$val=trim($val);
            if($field==='anio_publicacion' && is_string($val))$val=edition_year($val);
            if ($val!==null && $val!=='') {
                $out[$field]=$val;
                $out['fuentes_campos'][$field]=$edition['fuente']??'externa';
                break;
            }
        }
    }
    return $out;
}
/** Autor/sinopsis de otras fuentes: exige título EXACTO normalizado y
 * editorial coincidente (o ISBN exacto). Sin importar año/páginas de otra edición.
 */
function supplemental_work_fields(?array $google, ?array $openLibrary, string $title, string $publisher, string $isbn13, string $isbn10, string $authors=''): array {
    $out=[];
    if($title==='')return $out;
    $matches=static function(string $candidate,array $publishers,array $ids,array $recordAuthors) use($title,$publisher,$isbn13,$isbn10,$authors):bool {
        $actual=cover_title_normalize($candidate);
        $wanted=cover_title_normalize($title);
        // Admitir que uno de los catálogos añada un subtítulo tras dos puntos.
        if($actual!==$wanted) {
            $mainA=cover_title_normalize(trim(explode(':',$candidate,2)[0]));
            $mainB=cover_title_normalize(trim(explode(':',$title,2)[0]));
            if($mainA!==$mainB || strlen($mainA)<7)return false;
        }
        $exact=in_array($isbn13,$ids,true) || ($isbn10!==''&&in_array($isbn10,$ids,true));
        // Para una sinopsis podemos usar la misma OBRA con autor verificado,
        // aunque la editorial sea otra. No importar año o páginas de otra edición.
        return $exact || ($authors!=='' && cover_author_match($authors,$recordAuthors)===1)
            || ($publisher!=='' && cover_publisher_match($publisher,$publishers)===1);
    };
    foreach($google['items']??[] as $item){
        $v=$item['volumeInfo']??[];if(!is_array($v))continue;
        $ids=[];foreach($v['industryIdentifiers']??[] as $id)if(is_array($id))$ids[]=(string)($id['identifier']??'');
        if(!$matches((string)($v['title']??''),[(string)($v['publisher']??'')],$ids,array_values(array_filter($v['authors']??[],'is_string'))))continue;
        $authors=implode(', ',array_slice(array_filter($v['authors']??[],'is_string'),0,5));
        if($authors!=='' && empty($out['autores']))$out['autores']=['valor'=>$authors,'fuente'=>'Google Books (obra)'];
        $desc=trim(strip_tags((string)($v['description']??'')));
        if($desc!=='' && empty($out['descripcion']))$out['descripcion']=['valor'=>$desc,'fuente'=>'Google Books (obra)'];
    }
    foreach($openLibrary['docs']??[] as $doc){
        if(!is_array($doc))continue;
        if(!$matches((string)($doc['title']??''),array_filter($doc['publisher']??[],'is_string'),array_filter($doc['isbn']??[],'is_string'),array_values(array_filter($doc['author_name']??[],'is_string'))))continue;
        $authors=implode(', ',array_slice(array_filter($doc['author_name']??[],'is_string'),0,5));
        if($authors!=='' && empty($out['autores']))$out['autores']=['valor'=>$authors,'fuente'=>'Open Library (obra)'];
    }
    return $out;
}
/** Se utiliza cuando el ISBN exacto deja vacíos autor o descripción. */
function lookup_supplemental_work(string $title,string $publisher,?callable $fetcher=null,string $authors=''):array {
    global $config;
    $fetcher=$fetcher??'remote_json';
    $query='intitle:"'.str_replace('"','',trim($title)).'"';
    if($authors!=='')$query.=' inauthor:"'.str_replace('"','',trim($authors)).'"';
    elseif($publisher!=='')$query.=' inpublisher:"'.str_replace('"','',trim($publisher)).'"';
    $url='https://www.googleapis.com/books/v1/volumes?'.http_build_query(['q'=>$query,'maxResults'=>20],'','&',PHP_QUERY_RFC3986);
    if(!empty($config['google_books_api_key']))$url.='&key='.rawurlencode($config['google_books_api_key']);
    $google=$fetcher($url);
    $params=['title'=>$title,'fields'=>'title,author_name,publisher,isbn','limit'=>20];
    if($authors!=='')$params['author']=$authors;
    elseif($publisher!=='')$params['publisher']=$publisher;
    $ol=$fetcher('https://openlibrary.org/search.json?'.http_build_query($params,'','&',PHP_QUERY_RFC3986));
    return supplemental_work_fields($google,$ol,$title,$publisher,'','',$authors);
}
/**
 * Consulta ISBN exacto en Google Books, Open Library y BNE; mezcla campos
 * faltantes y registra la fuente. Se llama la capa de obra SÓLO para autor y
 * descripción incompletos. Año y páginas proceden exclusivamente de ISBN exacto.
 */
function lookup_external(string $isbn13,string $isbn10,?callable $fetcher=null,?callable $bneFetcher=null): ?array {
    global $config;
    $fetcher=$fetcher??'remote_json';
    $numbers=array_values(array_unique(array_filter([$isbn13,$isbn10])));
    $editions=[];$diagnostic=[];$googleVolumeIds=[];$olEditionForWork=null;
    foreach($numbers as $number){
        $url='https://www.googleapis.com/books/v1/volumes?q='.rawurlencode('isbn:'.$number).'&maxResults=20';
        if(!empty($config['google_books_api_key']))$url.='&key='.rawurlencode($config['google_books_api_key']);
        $data=$fetcher($url);
        $matching=google_books_exact_from_json($data,$isbn13,$isbn10);
        foreach($matching as $item){
            $editions[]=$item;
            if($item['_volumen_id']!=='' && $item['paginas']===null) $googleVolumeIds[$item['_volumen_id']]=true;
        }
        $diagnostic[]=[
            'fuente'=>'Google Books', 'consulta'=>'ISBN '.$number,
            'estado'=>$data===null?'sin respuesta':'ok',
            'registros'=>count($data['items']??[]),
            'isbn_exacto'=>count($matching),
            'paginas'=>array_values(array_unique(array_filter(array_column($matching,'paginas'),static fn($n)=>$n!==null))),
        ];
    }
    // Una ficha de búsqueda puede omitir pageCount aunque la ficha completa del
    // volumen lo incluya. Máximo tres detalles, sin aceptar ISBN diferentes.
    $hasGooglePages=false;
    foreach($editions as $book)if($book['fuente']==='googlebooks' && $book['paginas']!==null){$hasGooglePages=true;break;}
    if(!$hasGooglePages){
        foreach(array_slice(array_keys($googleVolumeIds),0,3) as $volumeId){
            if(!preg_match('/^[A-Za-z0-9_-]{1,80}$/D',$volumeId)) continue;
            $url='https://www.googleapis.com/books/v1/volumes/'.rawurlencode($volumeId);
            if(!empty($config['google_books_api_key']))$url.='?key='.rawurlencode($config['google_books_api_key']);
            $detail=$fetcher($url);
            $found=google_books_exact_from_json($detail!==null?['items'=>[$detail]]:null,$isbn13,$isbn10);
            foreach($found as $item)$editions[]=$item;
            $diagnostic[]=[
                'fuente'=>'Google Books', 'consulta'=>'Detalle del volumen '.$volumeId,
                'estado'=>$detail===null?'sin respuesta':'ok', 'registros'=>$detail===null?0:1,
                'isbn_exacto'=>count($found),
                'paginas'=>array_values(array_unique(array_filter(array_column($found,'paginas'),static fn($n)=>$n!==null))),
            ];
            if(!empty($found[0]['paginas']))break;
        }
    }
    foreach($numbers as $number){
        $url='https://openlibrary.org/api/books?bibkeys='.rawurlencode('ISBN:'.$number).'&jscmd=data&format=json';
        $data=$fetcher($url);
        $book=openlibrary_books_from_json($data,$number);
        if($book)$editions[]=$book;
        $diagnostic[]=['fuente'=>'Open Library','consulta'=>'Books API ISBN '.$number,
            'estado'=>$data===null?'sin respuesta':'ok','registros'=>$book?1:0,
            'isbn_exacto'=>$book?1:0,'paginas'=>$book&&$book['paginas']!==null?[$book['paginas']]:[]];
    }
    foreach($numbers as $number){
        $data=$fetcher('https://openlibrary.org/isbn/'.rawurlencode($number).'.json');
        $book=openlibrary_edition_from_json($data,$isbn13,$isbn10);
        if($book){$editions[]=$book;if($olEditionForWork===null)$olEditionForWork=$data;}
        $diagnostic[]=['fuente'=>'Open Library','consulta'=>'Edition API ISBN '.$number,
            'estado'=>$data===null?'sin respuesta':'ok','registros'=>$data?1:0,
            'isbn_exacto'=>$book?1:0,'paginas'=>$book&&$book['paginas']!==null?[$book['paginas']]:[]];
    }
    $bne=$bneFetcher!==null?$bneFetcher($isbn13,$isbn10):bne_lookup($isbn13,$isbn10);
    if($bne)$editions[]=$bne;
    $diagnostic[]=['fuente'=>'BNE','consulta'=>'SRU ISBN '.$isbn13,
        'estado'=>$bne?'ok':'sin ficha válida / sin respuesta','registros'=>$bne?1:0,
        'isbn_exacto'=>$bne?1:0,'paginas'=>$bne&&($bne['paginas']??null)!==null?[$bne['paginas']]:[]];
    $out=merge_exact_editions($editions);
    if(!$out)return null;
    if($out['descripcion']===''){
        $work=lookup_ol_work_description($olEditionForWork,$fetcher);
        if($work){$out['descripcion']=$work['descripcion'];$out['fuentes_campos']['descripcion']=$work['fuente'];}
    }
    if($out['autores']==='' || $out['descripcion']===''){
        $supp=lookup_supplemental_work($out['titulo'],$out['editorial'],$fetcher,$out['autores']);
        foreach(['autores','descripcion'] as $key){
            if($out[$key]==='' && isset($supp[$key])){
                $out[$key]=$supp[$key]['valor'];
                $out['fuentes_campos'][$key]=$supp[$key]['fuente'];
            }
        }
    }
    $out['diagnostico_paginas']=$diagnostic;
    // Si dos proveedores aportan cantidades diferentes, lo dejamos visible;
    // nunca mezclamos páginas procedentes de ISBN distintos.
    return $out;
}

/** Sinopsis de la OBRA asociada a una edición con ISBN ya verificado.
 * No atribuye una sinopsis por coincidencia de título solamente.
 */
function lookup_ol_work_description(?array $edition, ?callable $fetcher=null):array {
    if (!is_array($edition))return [];
    $key=(string)($edition['works'][0]['key']??'');
    if(!preg_match('~^/works/OL[0-9]+W$~D',$key))return [];
    $fetcher=$fetcher??'remote_json';
    $work=$fetcher('https://openlibrary.org'.$key.'.json');
    if(!is_array($work))return [];
    $value=$work['description']??'';
    if(is_array($value))$value=$value['value']??'';
    if(!is_string($value))return [];
    $description=trim(strip_tags($value));
    $description=preg_replace('/\s+/u',' ',$description);
    return $description!==''?['descripcion'=>mb_substr($description,0,5000),'fuente'=>'Open Library (obra)']:[];
}

/** Candidatas de portada, nunca aplicadas automáticamente si no coinciden con el ISBN. */
function cover_safe_provider_url(string $url): string {
    $url = preg_replace('~^http://~i', 'https://', trim($url));
    if (strlen($url) > 900 || !filter_var($url, FILTER_VALIDATE_URL)) return '';
    $parts = parse_url($url);
    if (!is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) return '';
    $host = strtolower((string)($parts['host'] ?? ''));
    $path = (string)($parts['path'] ?? '');
    if ($host === 'covers.openlibrary.org' && preg_match('~^/b/(?:id|isbn|olid)/[A-Za-z0-9]+-[SML]\.jpg$~', $path)) return $url;
    if (in_array($host, ['books.google.com','books.google.es','books.googleusercontent.com'], true) && str_starts_with($path, '/books/content')) return $url;
    if ($host === 'assets.hardcover.app' && preg_match('~^/[A-Za-z0-9_./%-]+\.(?:jpe?g|png|webp)$~i', $path)) return $url;
    return '';
}

/** Valida la URL elegida manualmente. No se realizan descargas en el servidor.
 * Se excluyen IPs, nombres internos y URLs sin HTTPS para reducir imágenes inseguras.
 */
function cover_safe_user_url(string $url): string {
    $url=trim($url);
    if (strlen($url)<12 || strlen($url)>900 || !filter_var($url, FILTER_VALIDATE_URL)) return '';
    $parts=parse_url($url);
    if (!is_array($parts) || strtolower((string)($parts['scheme']??''))!=='https'
        || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) return '';
    $host=strtolower(rtrim((string)($parts['host']??''),'.'));
    if (!filter_var($host,FILTER_VALIDATE_DOMAIN,FILTER_FLAG_HOSTNAME)
        || !str_contains($host,'.') || filter_var($host,FILTER_VALIDATE_IP)
        || preg_match('/(?:^|\.)(?:localhost|local|lan|internal|home|test|invalid|example)$/',$host)) return '';
    return $url;
}

function cover_title_normalize(string $text): string {
    $plain = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
    $text = mb_strtolower($plain !== false ? $plain : $text, 'UTF-8');
    return trim(preg_replace('/\s+/', ' ', preg_replace('/[^a-z0-9]+/i', ' ', $text)));
}

function cover_title_relevance(string $expected, string $candidate): int {
    $left = cover_title_normalize($expected); $right = cover_title_normalize($candidate);
    if ($left === '' || $right === '') return 0;
    if ($left === $right) return 100;
    similar_text($left, $right, $pct);
    if ($pct >= 85) return 70;
    // La búsqueda de títulos cortos no debe ofrecer "El mago de Oz" para "El mago".
    return 0;
}

/** Compara autores ignorando tildes, orden apellido/nombre y puntos de iniciales. */
function cover_author_match(string $expected, array $candidates): int {
    if (trim($expected) === '') return 0;
    if (!$candidates) return 0;
    $want = cover_title_normalize($expected);
    $expectedTokens = array_values(array_filter(explode(' ', $want), static fn($t) => $t !== ''));
    $expectedSign = $expectedTokens; sort($expectedSign);
    foreach ($candidates as $candidate) {
        if (!is_string($candidate) || trim($candidate)==='') continue;
        $gotTokens = array_values(array_filter(explode(' ', cover_title_normalize($candidate))));
        $gotSign = $gotTokens; sort($gotSign);
        if ($expectedSign === $gotSign) return 1;
        // «John Fowles» vs «Fowles, J.» o «J. Fowles».
        $common = array_intersect($expectedTokens, $gotTokens);
        $longCommon = array_filter($common, static fn($t) => strlen($t) >= 4);
        if (count($longCommon) >= 1 && count($common) >= 2) return 1;
        if (count($longCommon) >= 1 && count($expectedTokens)===2 && count($gotTokens)===2) {
            $initialA = array_values(array_diff($expectedTokens,$common));
            $initialB = array_values(array_diff($gotTokens,$common));
            if ($initialA && $initialB && substr($initialA[0],0,1)===substr($initialB[0],0,1)) return 1;
        }
    }
    return -1;
}

/** Comparación flexible de editoriales («Editorial Anagrama, S. A.» = «Anagrama»). */
function cover_publisher_match(string $expected, array $publishers): int {
    if (trim($expected)==='' || !$publishers) return 0;
    $clean = static function (string $s): string {
        $s = cover_title_normalize($s);
        $s = preg_replace('/\b(?:editorial|ediciones|editora|publishing|publishers|s|a|l|sl|sa)\b/u', ' ', $s);
        return trim(preg_replace('/\s+/', ' ', $s));
    };
    $want=$clean($expected);
    if ($want==='') return 0;
    foreach ($publishers as $publisher) {
        if (!is_string($publisher)) continue;
        $got=$clean($publisher);
        if ($got!=='' && ($got===$want || str_contains(' '.$got.' ',' '.$want.' ') || str_contains(' '.$want.' ',' '.$got.' '))) return 1;
    }
    return -1;
}

/** Puro y comprobable con fixtures sin solicitar red. */
function cover_candidates_from_results(?array $google, ?array $openLibrary, string $isbn13, string $isbn10, string $title, string $authors='', string $publisher='', bool $flexible=false, ?array $hardcover=null, int $limit=5): array {
    $candidates = [];
    $insert = static function (string $url, string $bookTitle, array $bookAuthors, array $publishers, string $source, bool $exact) use (&$candidates,$title,$authors,$publisher,$flexible):void {
        $relevance=cover_title_relevance($title,$bookTitle);
        // La búsqueda presenta alternativas, NO asigna metadatos automáticamente.
        // Una portada de otra edición o un falso positivo puede verse y descartarse.
        $authorMatch=cover_author_match($authors,$bookAuthors);
        $pubMatch=cover_publisher_match($publisher,$publishers);
        $safe=cover_safe_provider_url($url); if($safe==='') return;
        $candidates[] = [
            'url'=>$safe,'titulo'=>mb_substr($bookTitle,0,190),
            'autores'=>mb_substr(implode(', ',array_filter($bookAuthors,'is_string')),0,200),
            'editorial'=>mb_substr((string)($publishers[0]??''),0,170),
            'fuente'=>$source,'isbn_exacto'=>$exact,
            'coincidencia'=>$exact?'ISBN exacto':($relevance>=70&&$authorMatch===1?'Título y autor':($relevance>=70?'Título':'Aproximada')),
            'score'=>($exact?1000:0)+$relevance+($authorMatch===1?180:0)+($pubMatch===1?110:0)+($pubMatch===-1?-10:0)+($authorMatch===-1?-35:0),
        ];
    };
    foreach (($google['items'] ?? []) as $item) {
        if (!is_array($item)) continue;
        $v = $item['volumeInfo'] ?? null;
        if (!is_array($v) || empty($v['title'])) continue;
        $ids=[];
        foreach (($v['industryIdentifiers']??[]) as $identifier) {
            if (is_array($identifier)) $ids[]=strtoupper(preg_replace('/[^0-9X]/i','',(string)($identifier['identifier']??'')));
        }
        $exact=($isbn13!=='' && in_array($isbn13,$ids,true)) || ($isbn10!=='' && in_array($isbn10,$ids,true));
        $url=(string)($v['imageLinks']['thumbnail']??$v['imageLinks']['smallThumbnail']??'');
        $pub=trim((string)($v['publisher']??''));
        $insert($url,(string)$v['title'],array_values(array_filter($v['authors']??[],'is_string')),$pub!==''?[$pub]:[],'Google Books',$exact);
    }
    // La cubierta de una EDICIÓN consultada por ISBN sí es una coincidencia exacta.
    foreach (($openLibrary['editions']??[]) as $edition) {
        if (!is_array($edition) || empty($edition['covers'][0])) continue;
        $id=(int)$edition['covers'][0];if($id<=0)continue;
        $pubs=[];
        foreach (($edition['publishers']??[]) as $p) {
            $name=is_array($p)?($p['name']??''):$p;
            if(is_string($name)&&$name!=='')$pubs[]=$name;
        }
        $insert('https://covers.openlibrary.org/b/id/'.$id.'-M.jpg?default=false',
            (string)($edition['title']??$title), [],$pubs,'Open Library',true);
    }
    foreach (($openLibrary['docs']??[]) as $doc) {
        if (!is_array($doc) || empty($doc['title']) || empty($doc['cover_i'])) continue;
        $id=(int)$doc['cover_i'];if($id<=0)continue;
        $bookAuthors=array_values(array_filter($doc['author_name']??[],'is_string'));
        $bookPublishers=array_values(array_filter($doc['publisher']??[],'is_string'));
        // «cover_i» en Search es normalmente de la OBRA y su campo isbn
        // agrupa numerosas ediciones: NO se puede certificar ISBN exacto de la imagen.
        $insert('https://covers.openlibrary.org/b/id/'.$id.'-M.jpg?default=false',
            (string)$doc['title'],$bookAuthors,$bookPublishers,'Open Library',false);
    }
    foreach (($hardcover['data']['editions']??[]) as $edition) {
        if (!is_array($edition)) continue;
        $i13=preg_replace('/[^0-9X]/i','',(string)($edition['isbn_13']??''));
        $i10=strtoupper(preg_replace('/[^0-9X]/i','',(string)($edition['isbn_10']??'')));
        $exact=($isbn13!=='' && $i13===$isbn13) || ($isbn10!=='' && $i10===$isbn10);
        $image=(string)($edition['cached_image']??'');
        if ($image==='') $image=(string)($edition['image']['url']??'');
        // Priorizar foto de la EDICIÓN con ISBN exacto; no usar la portada genérica de la obra.
        $authorsHC=[];
        foreach (($edition['book']['contributions']??[]) as $contribution) {
            $author=(string)($contribution['author']['name']??'');if($author!=='')$authorsHC[]=$author;
        }
        $bookTitle=(string)($edition['title']??$edition['book']['title']??$title);
        $pub=(string)($edition['publisher']['name']??'');
        $insert($image,$bookTitle,$authorsHC,$pub!==''?[$pub]:[],'Hardcover',$exact);
    }
    usort($candidates,static fn(array $a,array $b):int=>$b['score']<=>$a['score']);
    $out=[];$seen=[];$perProvider=[];
    $limit=max(1,min(12,$limit));
    foreach ($candidates as $c) {
        if (isset($seen[$c['url']])) continue;
        $source=$c['fuente'];
        // Para el selector ampliado, cada fuente puede contribuir hasta cuatro cubiertas.
        if ($limit>5 && ($perProvider[$source]??0)>=4) continue;
        $seen[$c['url']]=true;$perProvider[$source]=($perProvider[$source]??0)+1;
        unset($c['score']);$out[]=$c;
        if(count($out)===$limit) break;
    }
    return $out;
}

/** Consulta opcional a Hardcover para la EDICIÓN con ISBN exacto.
 * Reutiliza el token de valoraciones; no expone ningún secreto al navegador.
 * Se mantiene aislada de Google/Open Library: un error aquí no bloquea el selector.
 */
function cover_hardcover_by_isbn(string $isbn13, ?callable $transport=null): array {
    if ($isbn13==='' || !function_exists('hardcover_api_token') || hardcover_api_token()==='')
        return ['data'=>null,'estado'=>'no configurado'];
    $query='query BibCover($isbn: String!) { editions(where:{isbn_13:{_eq:$isbn}},limit:8) { isbn_13 isbn_10 title cached_image(path:"url") image { url } publisher { name } book { title contributions { author { name } } } } }';
    [$data,$reason]=hardcover_graphql_request($query,['isbn'=>$isbn13],$transport);
    return ['data'=>$data,'estado'=>$data!==null?'ok':($reason?:'sin respuesta')];
}

/** Alternativa Hardcover por título cuando la edición ISBN no ofrece cuatro portadas.
 * Solo usa variables GraphQL, nunca concatena el título dentro de la consulta.
 * Si el esquema del proveedor cambia, simplemente se omite esta fuente de rescate.
 */
function cover_hardcover_by_title(string $title, ?callable $transport=null):array {
    $title=trim($title);
    if ($title==='' || !function_exists('hardcover_api_token') || hardcover_api_token()==='')
        return ['data'=>null,'estado'=>'no configurado'];
    $title=mb_substr(str_replace(['%', '_', chr(92)], ' ', $title),0,110);
    $pattern='%'.$title.'%';
    $query='query BibCoverTitle($pattern: String!) { editions(where:{book:{title:{_ilike:$pattern}}},limit:18) { isbn_13 isbn_10 title cached_image(path:"url") image { url } publisher { name } book { title contributions { author { name } } } } }';
    [$data,$reason]=hardcover_graphql_request($query,['pattern'=>$pattern],$transport);
    return ['data'=>$data,'estado'=>$data!==null?'ok':($reason?:'sin respuesta')];
}

/** Consultas focalizadas por título + autor + editorial; segunda búsqueda solo si falta variedad. */
function cover_google_query(string $title,string $authors,string $publisher): string {
    $quote=static fn(string $part):string=>'"'.trim(preg_replace('/\s+/u',' ',str_replace('"',' ',$part))).'"';
    $terms=[];
    if ($title!=='')$terms[]='intitle:'.$quote($title);
    if ($authors!=='')$terms[]='inauthor:'.$quote($authors);
    if ($publisher!=='')$terms[]='inpublisher:'.$quote($publisher);
    return implode(' ',$terms);
}
/**
 * Devuelve candidatas y un registro de consultas SIN credenciales ni URLs de sesión.
 * Búsqueda automática: ISBN, título + autor, y variantes menos restrictivas.
 * Búsqueda manual: el texto escrito se usa tal cual en q y se deja elegir al usuario
 * entre resultados de otros títulos/ediciones (sin incorporarlos automáticamente).
 */
function lookup_cover_candidates_detail(string $isbn13,string $isbn10,string $title,string $authors,string $publisher='',string $customQuery='',?callable $fetcher=null):array {
    global $config;
    $title=trim($title);$authors=trim($authors);$publisher=trim($publisher);
    // Las portadas son opcionales: una fuente caída no puede bloquear la ficha.
    $fetcher=$fetcher??static function(string $url):?array {
        $diag=null;return remote_json($url,$diag,6);
    };
    if ($title==='' && $isbn13==='')return ['candidates'=>[],'searches'=>[],'received'=>0,'mode'=>'automatico'];
    $items=[];$docs=[];$editions=[];$searches=[];$received=0;
    $google=static function(string $query) use (&$items,&$searches,&$received,$config,$fetcher):void {
        if ($query==='')return;
        $url='https://www.googleapis.com/books/v1/volumes?'.http_build_query(['q'=>$query,'maxResults'=>30,'printType'=>'books'],'','&',PHP_QUERY_RFC3986);
        if(!empty($config['google_books_api_key']))$url.='&key='.rawurlencode($config['google_books_api_key']);
        $data=$fetcher!==null?$fetcher($url):remote_json($url);
        $found=is_array($data)&&isset($data['items'])&&is_array($data['items'])?count($data['items']):0;
        $received+=$found;
        $searches[]=['fuente'=>'Google Books','consulta'=>$query,'recibidos'=>$found,'estado'=>$data===null?'sin respuesta':'ok'];
        foreach($data['items']??[] as $item)if(is_array($item))$items[]=$item;
    };
    $openLibrary=static function(array $terms) use (&$docs,&$searches,&$received,$fetcher):void {
        $params=['fields'=>'key,title,author_name,cover_i,isbn,publisher','limit'=>30]+$terms;
        $data=$fetcher!==null?$fetcher('https://openlibrary.org/search.json?'.http_build_query($params,'','&',PHP_QUERY_RFC3986)):remote_json('https://openlibrary.org/search.json?'.http_build_query($params,'','&',PHP_QUERY_RFC3986));
        $found=is_array($data)&&isset($data['docs'])&&is_array($data['docs'])?count($data['docs']):0;
        $received+=$found;
        $parts=[];foreach($terms as $key=>$value)$parts[]=$key.'='.$value;
        $searches[]=['fuente'=>'Open Library','consulta'=>implode(' · ',$parts),'recibidos'=>$found,'estado'=>$data===null?'sin respuesta':'ok'];
        foreach($data['docs']??[] as $doc)if(is_array($doc))$docs[]=$doc;
    };
    // Escalonado: ISBN exacto -> título y autor -> título solo.
    // No exigimos editorial ni coincidencia exacta de título para mostrar candidatos.
    if($isbn13!==''){
        $google('isbn:'.$isbn13);
        $editionUrl='https://openlibrary.org/isbn/'.rawurlencode($isbn13).'.json';
        $data=$fetcher!==null?$fetcher($editionUrl):remote_json($editionUrl);
        if(is_array($data)&&!empty($data['covers']))$editions[]=$data;
        $searches[]=['fuente'=>'Open Library','consulta'=>'Edición ISBN '.$isbn13,
            'recibidos'=>count($data['covers']??[]),'estado'=>$data===null?'sin respuesta':'ok'];
        $openLibrary(['isbn'=>$isbn13]);
    }
    if($title!==''){
        $google(cover_google_query($title,$authors,''));
        $terms=['title'=>$title];if($authors!=='')$terms['author']=$authors;
        $openLibrary($terms);
        // Rescate menos restrictivo solo cuando todavía falta variedad en esa fuente.
        $partial=cover_candidates_from_results(['items'=>$items],['docs'=>$docs,'editions'=>$editions],$isbn13,$isbn10,$title,$authors,$publisher,true,null,12);
        if(count(array_filter($partial,static fn(array $v):bool=>$v['fuente']==='Google Books'))<4)
            $google(cover_google_query($title,'',''));
        if(count(array_filter($partial,static fn(array $v):bool=>$v['fuente']==='Open Library'))<4)
            $openLibrary(['title'=>$title]);
    }
    $candidates=cover_candidates_from_results(['items'=>$items],['docs'=>$docs,'editions'=>$editions],$isbn13,$isbn10,$title,$authors,$publisher,true,null,12);
    return ['candidates'=>$candidates,'searches'=>$searches,'received'=>$received,'mode'=>'automatico'];
}

/** Endpoint independiente para permitir dos solicitudes HTTP concurrentes desde el selector.
 * Si Hardcover no responde, Google Books y Open Library siguen disponibles.
 */
function lookup_hardcover_cover_candidates_detail(string $isbn13,string $isbn10,string $title,string $authors,string $publisher=''):array {
    $hc=cover_hardcover_by_isbn($isbn13);
    $data=is_array($hc['data']??null)?$hc['data']:null;
    $exactCount=count($data['data']['editions']??[]);
    $searches=[['fuente'=>'Hardcover','consulta'=>'ISBN '.$isbn13,'recibidos'=>$exactCount,'estado'=>$hc['estado']]];
    $combined=['data'=>['editions'=>$data['data']['editions']??[]]];
    if($title!=='' && $exactCount<4){
        $other=cover_hardcover_by_title($title);
        $others=is_array($other['data']['data']['editions']??null)?$other['data']['data']['editions']:[];
        array_push($combined['data']['editions'],...$others);
        $searches[]=['fuente'=>'Hardcover','consulta'=>'Título '.$title,'recibidos'=>count($others),'estado'=>$other['estado']];
    }
    $candidates=cover_candidates_from_results(null,null,$isbn13,$isbn10,$title,$authors,$publisher,true,$combined,4);
    return ['candidates'=>$candidates,'received'=>$exactCount+count($others??[]),'searches'=>$searches,'mode'=>'automatico'];
}

/** Mantiene compatibilidad con los consumidores de versiones anteriores. */
function lookup_cover_candidates(string $isbn13,string $isbn10,string $title,string $authors,string $publisher=''):array {
    return lookup_cover_candidates_detail($isbn13,$isbn10,$title,$authors,$publisher)['candidates'];
}
