<?php
/**
 * Biblioteca v0.2.18 · Informe LOCAL de cobertura de fuentes (solo CLI).
 * Uso (MAMP): php tools/comparar_fuentes.php [--literal] [--limit=20] [--demo]
 * No modifica MySQL. No extrae datos de Quelibroleo/Lecturalia/Goodreads.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Solo CLI'); }
$options = getopt('', ['literal', 'limit::', 'demo', 'output::']);
$limit = isset($options['limit']) ? max(1, min(50, (int)$options['limit'])) : 20;
$out = isset($options['output']) && is_string($options['output']) && $options['output'] !== ''
    ? $options['output'] : rtrim((string)(getenv('HOME') ?: sys_get_temp_dir()), '/') . '/Downloads/Biblioteca_comparativa_fuentes.html';
function html(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
// Solo rutas verificadas de buscadores oficiales, sin Google site:.
function literal_search(string $query): string {
    return 'https://literal.club/search/' . rawurlencode(trim($query));
}
$books=[];
if (array_key_exists('demo', $options)) {
    $books = [
       ['isbn13'=>'9788478884957','titulo'=>'Harry Potter y la cámara secreta','autores'=>'J. K. Rowling'],
       ['isbn13'=>'9788418173158','titulo'=>'Harry Potter y el misterio del príncipe','autores'=>'J. K. Rowling'],
       ['isbn13'=>'9788433979230','titulo'=>'Sumisión','autores'=>'Michel Houellebecq'],
    ];
} else {
    $file=dirname(__DIR__) . '/config.php';
    if(!is_file($file)){fwrite(STDERR, "Falta config.php en la raíz de Biblioteca.\n");exit(2);}
    $config = require $file;
    try {
        $pdo=new PDO(sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $config['db_host'], (int)$config['db_port'], $config['db_name']),
            $config['db_user'], $config['db_pass'], [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
        // Una fila por ISBN, sin incluir préstamos, correos ni información personal.
        $sql = "SELECT d.isbn13, MAX(COALESCE(NULLIF(f.titulo,''),o.titulo)) AS titulo,
                       MAX(COALESCE(NULLIF(f.autores_texto,''),o.autores_texto)) AS autores,
                       MAX(e.creado_en) AS ultima_alta
                FROM ejemplares e
                JOIN ediciones d ON d.id=e.edicion_id
                JOIN obras o ON o.id=d.obra_id
                LEFT JOIN biblioteca_fichas f ON f.biblioteca_id=e.biblioteca_id AND f.edicion_id=d.id
                WHERE e.eliminado_en IS NULL AND d.isbn13 REGEXP '^(978|979)[0-9]{10}$'
                GROUP BY d.id,d.isbn13
                ORDER BY ultima_alta DESC LIMIT " . $limit;
        $books = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        fwrite(STDERR, "No se ha podido leer MySQL: ".$e->getMessage()."\n"); exit(3);
    }
}
function literal_by_isbn(string $isbn): array {
    // Consulta pública documentada, sin token. NO supone que exista una nota media en la API.
    if (!extension_loaded('curl')) return ['estado'=>'error','detalle'=>'cURL no instalado'];
    $query = 'query($isbn: String!) { bookByIsbn(isbn: $isbn) { id title slug isbn13 isbn10 } }';
    $ch=curl_init('https://literal.club/graphql/');
    curl_setopt_array($ch, [CURLOPT_POST=>true,
        CURLOPT_POSTFIELDS=>json_encode(['query'=>$query,'variables'=>['isbn'=>$isbn]]),
        CURLOPT_HTTPHEADER=>['Content-Type: application/json','Accept: application/json','User-Agent: BibliotecaLocal/0.2.17'],
        CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>true,CURLOPT_MAXREDIRS=>3,
        CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>12]);
    $body=curl_exec($ch);$http=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);
    $err=curl_error($ch);curl_close($ch);
    if ($body===false || $http!==200) return ['estado'=>'error','detalle'=>'HTTP '.$http.($err?' · '.$err:'')];
    $json=json_decode((string)$body,true);
    if(!is_array($json) || !empty($json['errors']))return ['estado'=>'error','detalle'=>'API no proporcionó una respuesta verificable'];
    $record=$json['data']['bookByIsbn']??null;
    if (!is_array($record))return ['estado'=>'no_encontrado','detalle'=>''];
    if ((string)($record['isbn13']??'')!==$isbn)
        return ['estado'=>'no_verificado','detalle'=>'La respuesta no confirma ISBN13 exacto'];
    return ['estado'=>'encontrado','detalle'=>(string)($record['title']??''),'slug'=>(string)($record['slug']??'')];
}
$literal=[];
if (array_key_exists('literal',$options)) {
    foreach($books as $i=>$book) {
        $isbn=(string)$book['isbn13'];
        $literal[$isbn]=literal_by_isbn($isbn);
        echo 'Literal ',($i+1),'/',count($books),' · ',$isbn,' · ',$literal[$isbn]['estado'],"\n";
        if ($i<count($books)-1)usleep(1000000); // Máximo 1 consulta/s
        if (str_contains((string)($literal[$isbn]['detalle']??''),'HTTP 429')){
            fwrite(STDERR,"Literal está limitando consultas. No se realizarán más peticiones.\n");break;
        }
    }
}
$sourceNames=['Goodreads','Quelibroleo','Lecturalia','Literal'];
$rows='';
foreach ($books as $index=>$book) {
  $isbn=trim((string)$book['isbn13']);
  $title=trim((string)$book['titulo']);
  $author=trim((string)($book['autores']??''));
  $terms=trim($title.' '.$author)?:$isbn;
  $links=[
      'Goodreads'=>'https://www.goodreads.com/search?q='.rawurlencode($isbn),
      'Quelibroleo'=>'https://quelibroleo.com/buscador-avanzado',
      'Lecturalia'=>'https://www.lecturalia.com/',
      'Literal'=>literal_search($isbn),
  ];
  $result=$literal[$isbn]??null;
  if ($result && ($result['estado']??'')==='encontrado' && preg_match('/^[a-zA-Z0-9-]{2,160}$/',(string)($result['slug']??''))) {
      $links['Literal']='https://literal.club/book/'.$result['slug'];
  }
  $rows.='<tr><td>'.($index+1).'</td><td class="book"><b>'.html($title).'</b><small>'.html($author).'</small><code>'.html($isbn).'</code><button type="button" class="copy-query" data-copy-query="'.html($terms).'">Copiar título y autor</button></td>';
  foreach($sourceNames as $name) {
    $stamp=$name==='Literal'&&$result ? '<small class="api-status">API: '.html($result['estado']).($result['detalle']?' — '.html($result['detalle']):'').'</small>' : '';
    $selected=$name==='Literal'&&($result['estado']??'')==='encontrado'?'localizado':'';
    $rows.='<td><a href="'.html($links[$name]).'" target="_blank" rel="noopener noreferrer">Abrir ↗</a>'.$stamp.
      '<select data-estado aria-label="Resultado de '.html($name).' para '.html($title).'" data-fuente="'.html($name).'" data-isbn="'.html($isbn).'">'
       . '<option value="">Pendiente</option><option value="con_nota">Con valoración</option>'
       . '<option value="localizado"'.($selected==='localizado'?' selected':'').'>Está, sin nota confirmada</option>'
       . '<option value="no_encontrado">No encontrado</option><option value="error">Error</option></select></td>';
  }
  $rows.='</tr>';
}
$head='<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
 .'<title>Biblioteca · Comparativa de fuentes</title><style>body{font:14px system-ui,-apple-system,sans-serif;color:#203d2f;margin:24px auto;padding:0 18px;max-width:1400px;background:#f8faf7}h1{margin-bottom:5px}p{line-height:1.5}.sub{color:#607368}.wrap{overflow:auto;background:#fff;border:1px solid #dce7df;border-radius:12px}table{border-collapse:collapse;width:100%;min-width:910px}th,td{padding:10px;border-bottom:1px solid #e7ede8;vertical-align:top;text-align:left}th{background:#e9f0e9}td.book{min-width:185px}small,code{display:block;color:#6e7a70;margin-top:4px;overflow-wrap:anywhere}small.api-status{font-size:10px}td a{color:#236b4a;font-size:12px}select{display:block;max-width:180px;width:100%;font-size:12px;padding:7px;margin-top:7px;border:1px solid #c4d9c8;border-radius:6px;background:#fff}.actions{display:flex;flex-wrap:wrap;gap:10px;margin:15px 0}button{background:#275b43;color:white;border:0;border-radius:8px;padding:10px 16px;cursor:pointer}.copy-query{background:#f0f6f0;color:#275b43;border:1px solid #c9dacc;font-size:11px;padding:5px 7px;margin-top:6px}.note{background:#eef5ee;padding:12px;border-radius:8px}.counter{font-weight:bold}</style></head><body>';
$intro='<h1>Comparativa de fuentes de valoraciones</h1><p class="sub">Biblioteca v0.2.17 · '.count($books).' ISBN del catálogo · Generado '.date('Y-m-d H:i').'</p>'
 .'<p>Los enlaces se abren en los <strong>buscadores oficiales</strong>. Para Quelibroleo y Lecturalia, usa «Copiar título y autor» y pega la búsqueda en la web. Literal se busca por ISBN; si usaste <code>--literal</code> y se localizó su ficha, el enlace irá directamente a ella. No se importan valoraciones.</p>'
 .'<div class="note">La API de Literal confirma únicamente si encuentra el <strong>ISBN exacto</strong> cuando se ejecuta con <code>--literal</code>. No se ha confirmado un campo oficial de media y número de votos. «Encontrado» no equivale a «con valoración».</div>'
 .'<div class="actions"><button id="export">Exportar resultados a CSV</button><span id="count" class="counter"></span></div>';
$thead='<div class="wrap"><table><thead><tr><th>#</th><th>Libro</th>'.implode('',array_map(fn($n)=>'<th>'.html($n).'</th>',$sourceNames)).'</tr></thead><tbody>';
$tail='</tbody></table></div><p class="sub">El informe se guarda en tu iMac y no contiene contraseñas ni datos de usuarios. La selección se exporta a CSV; no se escribe en MySQL.</p>';
$script=<<<'JS'
<script>
const selectors=[...document.querySelectorAll('[data-estado]')];
document.querySelectorAll('[data-copy-query]').forEach(btn=>btn.addEventListener('click',async()=>{
 const query=btn.dataset.copyQuery||'';
 try{await navigator.clipboard.writeText(query);btn.textContent='¡Copiado!';setTimeout(()=>btn.textContent='Copiar título y autor',1800);}
 catch(_e){window.prompt('Copia esta búsqueda y pégala en el portal:',query);}
}));
const count=()=>{const done=selectors.filter(s=>s.value).length;document.querySelector('#count').textContent=`${done}/${selectors.length} comprobaciones registradas`;};
selectors.forEach(s=>s.addEventListener('change',count));count();
document.querySelector('#export').addEventListener('click',()=>{
 const quote=s=>'"'+String(s??'').replaceAll('"','""')+'"';
 let csv='ISBN;Fuente;Resultado\n';
 for(const s of selectors)csv += [s.dataset.isbn,s.dataset.fuente,s.value||'pendiente'].map(quote).join(';')+'\n';
 const blob=new Blob(['\uFEFF'+csv],{type:'text/csv;charset=utf-8'});
 const href=URL.createObjectURL(blob),a=document.createElement('a');a.href=href;a.download='Biblioteca_cobertura_fuentes.csv';a.click();setTimeout(()=>URL.revokeObjectURL(href),1500);
});
</script></body></html>
JS;
$html=$head.$intro.$thead.$rows.$tail.$script;
if(@file_put_contents($out,$html)===false){fwrite(STDERR,"No se puede escribir el informe en ".$out."\n");exit(4);}
echo "Informe generado: ".$out."\n";
echo "No se han modificado libros, usuarios ni tablas SQL.\n";
