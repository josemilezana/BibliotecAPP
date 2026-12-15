<?php
declare(strict_types=1);
/** Valoraciones públicas: Open Library y Hardcover (ambas puntuaciones de obra). */

function rating_valid($value): ?float {
    if (!is_numeric($value)) return null;
    $score=(float)$value;
    return is_finite($score) && $score >= 1 && $score <= 5 ? round($score,2) : null;
}
function rating_count($value): ?int {
    if (!is_int($value) && !(is_string($value) && ctype_digit($value))) return null;
    $count=(int)$value;
    return $count>=0 && $count<=100000000 ? $count : null;
}
/** Obtiene JSON y un motivo de error inocuo, visible sin exponer información privada. */
function rating_fetch(string $url, ?callable $fetch=null): array {
    if ($fetch !== null) {
        $json = $fetch($url);
        return [is_array($json) ? $json : null, 'Error de consulta'];
    }
    $diag=[];
    $json=remote_json($url,$diag);
    if ($json !== null) return [$json,''];
    if ((int)($diag['http']??0) === 429) return [null,'HTTP 429: límite temporal de consultas'];
    if ((int)($diag['http']??0) >= 400) return [null,'HTTP '.(int)$diag['http']];
    if ((int)($diag['curl']??0) > 0) return [null,'cURL '.(int)$diag['curl']];
    return [null,'Sin respuesta JSON válida'];
}
function rating_error(string $reason='Error de consulta'): array {
    return ['estado'=>'error','puntuacion'=>null,'votos'=>null,'referencia'=>substr($reason,0,100)];
}
/** La clave se lee exclusivamente en PHP (fuera de public/) y jamás se devuelve al navegador. */
function hardcover_api_token(): string {
    global $config;
    $raw=(string)($config['hardcover_api_token'] ?? getenv('HARDCOVER_API_TOKEN') ?: '');
    return trim(preg_replace('/^Bearer\s+/i','',trim($raw)));
}
/** Petición GraphQL autenticada, con TLS verificado y límites. */
function hardcover_graphql_request(string $query, array $variables, ?callable $transport=null): array {
    $token=hardcover_api_token();
    if ($token==='') return [null,'Hardcover sin configurar: falta token API'];
    if ($transport !== null) {
        $reply=$transport($query,$variables,$token);
        return is_array($reply) ? [$reply,''] : [null,'Error de consulta'];
    }
    if (!function_exists('curl_init')) return [null,'Extensión cURL no disponible'];
    $payload=json_encode(['query'=>$query,'variables'=>$variables],JSON_UNESCAPED_SLASHES);
    $curl=curl_init('https://api.hardcover.app/v1/graphql');
    if (!$curl) return [null,'Error de consulta'];
    global $config;
    $agent=(string)($config['app_user_agent']??'Biblioteca/0.2.16 (localhost)');
    curl_setopt_array($curl,[
        CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$payload,
        CURLOPT_HTTPHEADER=>['Content-Type: application/json','Accept: application/json','Authorization: Bearer '.$token],
        CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>6,CURLOPT_TIMEOUT=>15,
        CURLOPT_FOLLOWLOCATION=>false,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,
        CURLOPT_USERAGENT=>$agent,
    ]);
    $raw=curl_exec($curl);$status=(int)curl_getinfo($curl,CURLINFO_HTTP_CODE);
    $error=(int)curl_errno($curl);
    curl_close($curl);
    if ($error) return [null,'cURL '.$error];
    if ($status===401 || $status===403) return [null,'Hardcover: token no autorizado (HTTP '.$status.')'];
    if ($status===429) return [null,'HTTP 429: límite temporal de consultas'];
    if ($status!==200) return [null,'HTTP '.$status];
    if (!is_string($raw) || strlen($raw)>1048576) return [null,'Respuesta demasiado grande'];
    $json=json_decode($raw,true);
    if (!is_array($json)) return [null,'Respuesta JSON inválida'];
    if (!empty($json['errors'])) return [null,'Hardcover: error GraphQL'];
    return [$json,''];
}
/** Nunca extrapolar una puntuación a un ISBN que Hardcover no identifica. */
function hardcover_rating_from_json(?array $json, string $isbn13, string $isbn10): ?array {
    foreach (($json['data']['editions']??[]) as $edition) {
        if (!is_array($edition)) continue;
        $i13=preg_replace('/[^0-9X]/i','',(string)($edition['isbn_13']??''));
        $i10=strtoupper(preg_replace('/[^0-9X]/i','',(string)($edition['isbn_10']??'')));
        if ($i13!==$isbn13 && ($isbn10==='' || $i10!==$isbn10)) continue;
        $book=$edition['book']??null;
        if (!is_array($book)) continue;
        $score=rating_valid($book['rating']??null);
        $votes=rating_count($book['ratings_count']??null);
        if ($score===null || $votes===null || $votes<1) continue;
        return ['puntuacion'=>$score,'votos'=>$votes,
                'referencia'=>substr('book:'.(string)($book['id']??''),0,100)];
    }
    return null;
}
function hardcover_rating_by_isbn(string $isbn13,string $isbn10,?callable $transport=null): array {
    if (hardcover_api_token()==='') return rating_error('Hardcover sin configurar: falta token API');
    // Lookup directo de edición: la valoración es de su obra enlazada.
    // Una única consulta al proveedor, sin búsqueda genérica por título.
    $query='query BibliotecaRating($isbn: String!) { editions(where: {isbn_13: {_eq: $isbn}}, limit: 5) { isbn_13 isbn_10 book { id rating ratings_count } } }';
    [$json,$reason]=hardcover_graphql_request($query,['isbn'=>$isbn13],$transport);
    if ($json===null) return rating_error($reason);
    $rating=hardcover_rating_from_json($json,$isbn13,$isbn10);
    // Las ediciones antiguas pueden estar indizadas solo por ISBN-10.
    if (!$rating && $isbn10!=='') {
        $query10='query BibliotecaRating10($isbn: String!) { editions(where: {isbn_10: {_eq: $isbn}}, limit: 5) { isbn_13 isbn_10 book { id rating ratings_count } } }';
        [$j10,$r10]=hardcover_graphql_request($query10,['isbn'=>$isbn10],$transport);
        if ($j10===null) return rating_error($r10);
        $rating=hardcover_rating_from_json($j10,$isbn13,$isbn10);
    }
    return $rating ? ['estado'=>'ok']+$rating : ['estado'=>'sin_datos','puntuacion'=>null,'votos'=>null,'referencia'=>null];
}
function openlibrary_work_key_from_json(?array $edition,string $isbn13,string $isbn10): ?string {
    if (!$edition) return null;
    // Solo aceptar ISBN que corresponda al registro recuperado.
    $values=array_merge((array)($edition['isbn_13']??[]),(array)($edition['isbn_10']??[]));
    if ($values) {
        $matches=false;
        foreach ($values as $v) {
            $v=strtoupper(preg_replace('/[^0-9X]/i','',(string)$v));
            if ($v===$isbn13 || ($isbn10!=='' && $v===$isbn10)) { $matches=true; break; }
        }
        if (!$matches) return null;
    }
    foreach (($edition['works']??[]) as $work) {
        $key=(string)($work['key']??'');
        if (preg_match('~^/works/(OL[0-9]+W)$~',$key,$m)) return $m[1];
    }
    return null;
}
/**
 * Plan B documentado por Open Library: su Search API permite resolver la obra
 * a partir del ISBN aun cuando /isbn/<isbn>.json no sea accesible.
 * No aceptamos un resultado sin uno de los ISBN de la edición.
 */
function openlibrary_work_key_from_search(?array $json,string $isbn13,string $isbn10): ?string {
    if (!$json) return null;
    foreach (($json['docs']??[]) as $entry) {
        if (!is_array($entry)) continue;
        $found=false;
        foreach ((array)($entry['isbn']??[]) as $v) {
            $code=strtoupper(preg_replace('/[^0-9X]/i','',(string)$v));
            if ($code===$isbn13 || ($isbn10!=='' && $code===$isbn10)) {$found=true;break;}
        }
        if (!$found) continue;
        $key=(string)($entry['key']??'');
        if (preg_match('~^(?:/works/)?(OL[0-9]+W)$~',$key,$m)) return $m[1];
    }
    return null;
}
function openlibrary_rating_from_json(?array $json): ?array {
    if (!$json) return null;
    $summary=$json['summary']??null;
    if (!is_array($summary)) return null;
    $score=rating_valid($summary['average']??null);
    $count=rating_count($summary['count']??null);
    if ($score===null || $count===null || $count===0) return null;
    return ['puntuacion'=>$score,'votos'=>$count];
}
function openlibrary_rating_by_isbn(string $isbn13,string $isbn10,?callable $fetch=null): array {
    // /isbn/<ISBN>.json suele devolver HTTP 302 hacia /books/<ID>.json.
    // remote_json sigue la redirección HTTPS, pero conservamos la búsqueda alternativa.
    [$edition,$editionReason]=rating_fetch('https://openlibrary.org/isbn/'.rawurlencode($isbn13).'.json',$fetch);
    $key=openlibrary_work_key_from_json($edition,$isbn13,$isbn10);
    $searchOk=true;
    $searchReason='';
    if (!$key) {
        $url='https://openlibrary.org/search.json?'.http_build_query([
            'isbn'=>$isbn13,'fields'=>'key,isbn','limit'=>10
        ],'', '&',PHP_QUERY_RFC3986);
        [$search,$searchReason]=rating_fetch($url,$fetch);
        $searchOk=($search!==null);
        $key=openlibrary_work_key_from_search($search,$isbn13,$isbn10);
    }
    if (!$key) {
        if ($edition===null && !$searchOk) return rating_error($searchReason ?: $editionReason);
        return ['estado'=>'sin_datos','puntuacion'=>null,'votos'=>null,'referencia'=>null];
    }
    [$response,$ratingReason]=rating_fetch('https://openlibrary.org/works/'.$key.'/ratings.json',$fetch);
    if ($response===null) return rating_error($ratingReason);
    $rating=openlibrary_rating_from_json($response);
    return $rating ? ['estado'=>'ok','referencia'=>$key]+$rating : ['estado'=>'sin_datos','puntuacion'=>null,'votos'=>null,'referencia'=>$key];
}
/** Evita insistir durante el enfriamiento de Hardcover si ya ha comunicado HTTP 429. */
function hardcover_rating_backoff(PDO $pdo): bool {
    $st=$pdo->query("SELECT 1 FROM valoraciones_externas WHERE fuente='hardcover' AND estado='error' AND referencia LIKE 'HTTP 429%' AND consultado_en>DATE_SUB(NOW(),INTERVAL 15 MINUTE) LIMIT 1");
    return (bool)$st->fetchColumn();
}
/** Caché pública por ISBN/edición; se preservan registros Google antiguos por si hay que volver atrás. */
function edition_external_ratings(PDO $pdo,int $edition,string $isbn13,string $isbn10,?callable $hardcover=null,?callable $openlibrary=null,bool $force=false): array {
    $st=$pdo->prepare('SELECT fuente,puntuacion,votos,estado,referencia,consultado_en FROM valoraciones_externas WHERE edicion_id=?');
    $st->execute([$edition]);
    $rows=[];foreach($st->fetchAll() as $row)$rows[$row['fuente']]=$row;
    $hardcoverLimited=hardcover_rating_backoff($pdo);
    $result=[];
    foreach (['openlibrary','hardcover'] as $source) {
        $old=$rows[$source]??null;
        $age=$old ? time()-strtotime((string)$old['consultado_en']) : PHP_INT_MAX;
        $reference=(string)($old['referencia']??'');
        $is429=$old && $old['estado']==='error' && str_starts_with($reference,'HTTP 429');
        $ttl=$is429 ? 900 : ($old && $old['estado']==='error' ? 3600 : ($old && $old['estado']==='sin_datos' ? 86400 : 30*86400));
        // Tras configurar un token antes ausente, no hay que esperar a caducar.
        $legacy=$old && $old['estado']==='error' && ($reference==='' || str_starts_with($reference,'Hardcover sin configurar'));
        $fresh=$old && !$legacy && $age<$ttl;
        if ($force && $age>=300 && !$is429) $fresh=false;
        if ($source==='hardcover' && $hardcoverLimited && !$fresh) {
            $result[$source]=[
                'puntuacion'=>($old['estado']??'')==='ok'?($old['puntuacion']??null):null,
                'votos'=>($old['estado']??'')==='ok'?($old['votos']??null):null,
                'estado'=>($old['estado']??'')==='ok'?'ok':'error',
                'referencia'=>($old['estado']??'')==='ok'?($old['referencia']??null):'HTTP 429: Hardcover en pausa temporal'
            ];
            continue;
        }
        if (!$fresh) {
            try {
                $data=$source==='hardcover'
                    ? ($hardcover ? $hardcover($isbn13,$isbn10) : hardcover_rating_by_isbn($isbn13,$isbn10))
                    : ($openlibrary ? $openlibrary($isbn13,$isbn10) : openlibrary_rating_by_isbn($isbn13,$isbn10));
            } catch (Throwable $ignored) { $data=rating_error(); }
            if (!is_array($data) || !in_array($data['estado']??'',['ok','sin_datos','error'],true))
                $data=rating_error();
            $pdo->prepare('INSERT INTO valoraciones_externas (edicion_id,fuente,puntuacion,votos,estado,referencia,consultado_en) VALUES (?,?,?,?,?,?,NOW()) ON DUPLICATE KEY UPDATE puntuacion=VALUES(puntuacion),votos=VALUES(votos),estado=VALUES(estado),referencia=VALUES(referencia),consultado_en=NOW()')
                ->execute([$edition,$source,$data['puntuacion']??null,$data['votos']??null,$data['estado'],$data['referencia']??null]);
            $old=['puntuacion'=>$data['puntuacion']??null,'votos'=>$data['votos']??null,'estado'=>$data['estado'],'referencia'=>$data['referencia']??null];
        }
        $result[$source]=['puntuacion'=>$old['puntuacion']??null,'votos'=>$old['votos']??null,'estado'=>$old['estado']??'sin_datos','referencia'=>$old['referencia']??null];
    }
    return $result;
}
