<?php
declare(strict_types=1);
/** v0.2.47. Comunidad global de ejemplares, sin amistades ni grupos privados.
 * Solo se publica la metadata bibliográfica, el nombre del aportador, disponibilidad
 * y su valoración. Notas, ubicaciones, prestatarios y emails NUNCA salen.
 */
function global_positive_id($raw): int {
    if ((!is_int($raw) && (!is_string($raw) || !preg_match('/^[1-9][0-9]{0,17}$/',$raw))) || (int)$raw<1)
        fail('Identificador inválido.');
    return (int)$raw;
}
function global_copy_access(PDO $pdo,int $copy,int $owner): bool {
    $s=$pdo->prepare('SELECT 1 FROM ejemplares e JOIN bibliotecas b ON b.id=e.biblioteca_id AND b.eliminado_en IS NULL AND b.propietario_id=e.propietario_usuario_id JOIN usuarios u ON u.id=e.propietario_usuario_id AND u.eliminado_en IS NULL AND u.bloqueado_en IS NULL AND u.email_verificado_en IS NOT NULL WHERE e.id=? AND e.propietario_usuario_id=? AND e.compartido_global=1 AND e.eliminado_en IS NULL');
    $s->execute([$copy,$owner]);return (bool)$s->fetchColumn();
}
function global_route(string $action,string $method): never {
    $me=require_user();$pdo=db();
    if($action==='global_user_suggest'&&$method==='GET'){
        $term=mb_substr(trim((string)($_GET['q']??'')),0,70,'UTF-8');
        if(mb_strlen($term,'UTF-8')<2)json_out(['ok'=>true,'users'=>[]]);
        $like='%'.str_replace(['!','%','_'],['!!','!%','!_'],$term).'%';
        $sql="SELECT DISTINCT u.id,u.nombre FROM usuarios u JOIN bibliotecas b ON b.propietario_id=u.id AND b.eliminado_en IS NULL JOIN ejemplares e ON e.biblioteca_id=b.id AND e.propietario_usuario_id=u.id AND e.eliminado_en IS NULL AND e.compartido_global=1 WHERE u.eliminado_en IS NULL AND u.bloqueado_en IS NULL AND u.email_verificado_en IS NOT NULL AND u.nombre LIKE ? ESCAPE '!' ORDER BY u.nombre,u.id LIMIT 8";
        $s=$pdo->prepare($sql);$s->execute([$like]);json_out(['ok'=>true,'users'=>$s->fetchAll()]);
    }
    if($action==='global_share_get'&&$method==='GET'){
        $copy=global_positive_id($_GET['ejemplar_id']??0);
        $s=$pdo->prepare('SELECT e.compartido_global FROM ejemplares e JOIN bibliotecas b ON b.id=e.biblioteca_id AND b.eliminado_en IS NULL AND b.propietario_id=? WHERE e.id=? AND e.propietario_usuario_id=? AND e.eliminado_en IS NULL');
        $s->execute([$me,$copy,$me]);$shared=$s->fetchColumn();if($shared===false)fail('Solo puedes gestionar ejemplares propios de tu biblioteca.',403);
        json_out(['ok'=>true,'compartido'=>(bool)$shared]);
    }
    if($action==='global_share_set'&&$method==='POST'){
        $data=input();$copy=global_positive_id($data['ejemplar_id']??0);
        if(!isset($data['compartido'])||!is_bool($data['compartido']))fail('Indica si quieres compartir el ejemplar.');
        $s=$pdo->prepare('UPDATE ejemplares e JOIN bibliotecas b ON b.id=e.biblioteca_id AND b.eliminado_en IS NULL AND b.propietario_id=? SET e.compartido_global=? WHERE e.id=? AND e.propietario_usuario_id=? AND e.eliminado_en IS NULL');
        $s->execute([$me,$data['compartido']?1:0,$copy,$me]);
        $check=$pdo->prepare('SELECT e.id FROM ejemplares e JOIN bibliotecas b ON b.id=e.biblioteca_id AND b.eliminado_en IS NULL AND b.propietario_id=? WHERE e.id=? AND e.propietario_usuario_id=? AND e.eliminado_en IS NULL');
        $check->execute([$me,$copy,$me]);if(!$check->fetchColumn())fail('No puedes modificar la visibilidad de este ejemplar.',403);
        json_out(['ok'=>true,'compartido'=>$data['compartido']]);
    }
    $base=" FROM ejemplares e JOIN bibliotecas b ON b.id=e.biblioteca_id AND b.eliminado_en IS NULL AND b.propietario_id=e.propietario_usuario_id
        JOIN usuarios u ON u.id=e.propietario_usuario_id AND u.eliminado_en IS NULL AND u.bloqueado_en IS NULL AND u.email_verificado_en IS NOT NULL
        JOIN ediciones d ON d.id=e.edicion_id JOIN obras o ON o.id=d.obra_id
        LEFT JOIN biblioteca_fichas f ON f.biblioteca_id=e.biblioteca_id AND f.edicion_id=e.edicion_id
        WHERE e.compartido_global=1 AND e.eliminado_en IS NULL";
    if($action==='global_overview'&&$method==='GET'){
        // Summary ignores search filters; the only choice it shares with the catalogue
        // is whether to hide the user's own copies. No private information is returned.
        $own=(string)($_GET['ocultar_propios']??'1')==='1';
        $where=$base.($own?' AND e.propietario_usuario_id<>?':'');
        $params=$own?[$me]:[];
        $s=$pdo->prepare('SELECT COUNT(*) AS ejemplares,COUNT(DISTINCT e.edicion_id) AS titulos,COUNT(DISTINCT e.propietario_usuario_id) AS usuarios'.$where);
        $s->execute($params);$counts=$s->fetch();
        // Same rule as the personal summary: each physical copy contributes once,
        // using only its first assigned genre; unclassified copies are included.
        $genresSql="SELECT COALESCE(g.nombre,'Sin género') AS nombre,
            COALESCE(MIN(g.color),'#859188') AS color,COUNT(*) AS cantidad
            FROM ejemplares e
            JOIN bibliotecas b ON b.id=e.biblioteca_id AND b.eliminado_en IS NULL AND b.propietario_id=e.propietario_usuario_id
            JOIN usuarios u ON u.id=e.propietario_usuario_id AND u.eliminado_en IS NULL
                AND u.bloqueado_en IS NULL AND u.email_verificado_en IS NOT NULL
            LEFT JOIN biblioteca_ficha_generos fg ON fg.biblioteca_id=e.biblioteca_id
                AND fg.edicion_id=e.edicion_id AND fg.genero_id=(
                    SELECT fg2.genero_id FROM biblioteca_ficha_generos fg2
                    WHERE fg2.biblioteca_id=e.biblioteca_id AND fg2.edicion_id=e.edicion_id
                    ORDER BY fg2.posicion ASC,fg2.genero_id ASC LIMIT 1)
            LEFT JOIN biblioteca_generos g ON g.biblioteca_id=fg.biblioteca_id AND g.id=fg.genero_id
            WHERE e.compartido_global=1 AND e.eliminado_en IS NULL";
        if($own)$genresSql.=' AND e.propietario_usuario_id<>?';
        $genresSql.=" GROUP BY COALESCE(g.nombre,'Sin género') ORDER BY cantidad DESC,nombre ASC";
        $s=$pdo->prepare($genresSql);$s->execute($params);
        $genres=[];
        foreach($s->fetchAll() as $genre)$genres[]=['nombre'=>(string)$genre['nombre'],
            'color'=>(string)$genre['color'],'cantidad'=>(int)$genre['cantidad']];
        json_out(['ok'=>true,'titulos'=>(int)$counts['titulos'],
            'ejemplares'=>(int)$counts['ejemplares'],'usuarios'=>(int)$counts['usuarios'],
            'generos'=>$genres]);
    }
    if($action==='global_genres'&&$method==='GET'){
        $own=(string)($_GET['ocultar_propios']??'0')==='1';
        $sql='SELECT g.nombre,MIN(g.color) AS color FROM ejemplares e JOIN bibliotecas b ON b.id=e.biblioteca_id AND b.eliminado_en IS NULL AND b.propietario_id=e.propietario_usuario_id JOIN usuarios u ON u.id=e.propietario_usuario_id AND u.eliminado_en IS NULL AND u.bloqueado_en IS NULL AND u.email_verificado_en IS NOT NULL JOIN biblioteca_ficha_generos fg ON fg.biblioteca_id=e.biblioteca_id AND fg.edicion_id=e.edicion_id JOIN biblioteca_generos g ON g.biblioteca_id=fg.biblioteca_id AND g.id=fg.genero_id WHERE e.compartido_global=1 AND e.eliminado_en IS NULL';
        if($own)$sql.=' AND e.propietario_usuario_id<>?';
        $sql.=' GROUP BY g.nombre ORDER BY g.nombre LIMIT 150';
        $s=$pdo->prepare($sql);$s->execute($own?[$me]:[]);json_out(['ok'=>true,'genres'=>$s->fetchAll()]);
    }
    if($action==='global_catalog'&&$method==='GET'){
        $q=mb_substr(trim((string)($_GET['q']??'')),0,120,'UTF-8');
        $sort=(string)($_GET['orden']??'title');if(!in_array($sort,['recent','title','author','rating'],true))$sort='title';
        $own=(string)($_GET['ocultar_propios']??'1')==='1';
        $availability=(string)($_GET['disponibilidad']??'');if(!in_array($availability,['','disponible','prestado'],true))$availability='';
        $reading=(string)($_GET['lectura']??'');if(!in_array($reading,['','pendiente','leyendo','leido'],true))$reading='';
        $ownerName=mb_substr(trim((string)($_GET['usuario_nombre']??'')),0,100,'UTF-8');
        $ownerId=isset($_GET['usuario_id'])&&preg_match('/^[1-9][0-9]{0,17}$/',(string)$_GET['usuario_id'])?(int)$_GET['usuario_id']:0;
        $raw=(string)($_GET['generos_json']??'[]');if(strlen($raw)>4000)fail('Demasiados géneros seleccionados.');
        $genres=json_decode($raw,true);if(!is_array($genres)||count($genres)>40)fail('Filtro de géneros incorrecto.');
        $genres=array_values(array_unique(array_filter($genres,static fn($g)=>is_string($g)&&mb_strlen($g,'UTF-8')>0&&mb_strlen($g,'UTF-8')<=60)));
        $where=$base;$args=[];
        if($own){$where.=' AND e.propietario_usuario_id<>:exclude_me';$args['exclude_me']=$me;}
        if($ownerId>0){$where.=' AND e.propietario_usuario_id=:owner_id';$args['owner_id']=$ownerId;}
        elseif($ownerName!==''){$ownerTerm='%'.str_replace(['!','%','_'],['!!','!%','!_'],$ownerName).'%';$where.=" AND u.nombre LIKE :owner_name ESCAPE '!'";$args['owner_name']=$ownerTerm;}
        if($q!==''){
            $term='%'.str_replace(['!','%','_'],['!!','!%','!_'],$q).'%';
            $where.=" AND (COALESCE(NULLIF(f.titulo,''),o.titulo) LIKE :q1 ESCAPE '!' OR COALESCE(NULLIF(f.autores_texto,''),o.autores_texto) LIKE :q2 ESCAPE '!' OR d.isbn13 LIKE :q3 ESCAPE '!')";
            $args+=['q1'=>$term,'q2'=>$term,'q3'=>$term];
        }
        if($genres){$keys=[];foreach($genres as $i=>$g){$key='g'.$i;$keys[]=':'.$key;$args[$key]=$g;}
            $where.=' AND EXISTS (SELECT 1 FROM biblioteca_ficha_generos fg JOIN biblioteca_generos g ON g.biblioteca_id=fg.biblioteca_id AND g.id=fg.genero_id WHERE fg.biblioteca_id=e.biblioteca_id AND fg.edicion_id=e.edicion_id AND g.nombre IN ('.implode(',',$keys).'))';
        }
        if($availability==='disponible')$where.=' AND NOT EXISTS(SELECT 1 FROM prestamos p WHERE p.ejemplar_id=e.id AND p.fecha_devolucion IS NULL)';
        elseif($availability==='prestado')$where.=' AND EXISTS(SELECT 1 FROM prestamos p WHERE p.ejemplar_id=e.id AND p.fecha_devolucion IS NULL)';
        if($reading!==''){$where.=' AND e.estado_lectura=:reading';$args['reading']=$reading;}
        $s=$pdo->prepare('SELECT COUNT(DISTINCT e.edicion_id)'.$where);$s->execute($args);$total=(int)$s->fetchColumn();
        $page=max(1,min(10000,(int)($_GET['page']??1)));$limit=24;$pages=max(1,(int)ceil($total/$limit));$page=min($page,$pages);
        $orders=['recent'=>'ultimo DESC,e.edicion_id DESC','title'=>'sort_title ASC,e.edicion_id DESC','author'=>'sort_author ASC,sort_title ASC,e.edicion_id DESC','rating'=>'sort_rating DESC,e.edicion_id DESC'];
        // LEFT JOIN before WHERE is required: the query used for list only adds this join before the WHERE clause.
        $whereList=str_replace(' WHERE e.compartido_global=1', ' LEFT JOIN valoraciones_usuario vu ON vu.biblioteca_id=e.biblioteca_id AND vu.edicion_id=e.edicion_id AND vu.usuario_id=e.propietario_usuario_id WHERE e.compartido_global=1',$where);
        $sql="SELECT e.edicion_id,MAX(e.creado_en) AS ultimo,MIN(COALESCE(NULLIF(f.titulo,''),o.titulo)) AS sort_title,MIN(COALESCE(NULLIF(f.autores_texto,''),o.autores_texto)) AS sort_author,MAX(vu.puntuacion) AS sort_rating".$whereList.' GROUP BY e.edicion_id ORDER BY '.$orders[$sort].' LIMIT '.$limit.' OFFSET '.(($page-1)*$limit);
        $st=$pdo->prepare($sql);$st->execute($args);$ids=array_map('intval',$st->fetchAll(PDO::FETCH_COLUMN));$items=[];
        if($ids){
            $p=implode(',',array_fill(0,count($ids),'?'));
            $details="SELECT e.id AS ejemplar_id,e.propietario_usuario_id,e.edicion_id,d.isbn13,COALESCE(NULLIF(bp.portada_url,''),d.portada_url) AS portada,COALESCE(NULLIF(f.titulo,''),o.titulo) AS titulo,COALESCE(NULLIF(f.autores_texto,''),o.autores_texto) AS autores,COALESCE(NULLIF(f.editorial,''),d.editorial) AS editorial,COALESCE(NULLIF(f.anio_publicacion,''),d.anio_publicacion) AS anio_publicacion,COALESCE(f.paginas,d.paginas) AS paginas,COALESCE(NULLIF(f.descripcion,''),o.descripcion) AS descripcion,vu.puntuacion AS valoracion_propietario,b.nombre AS biblioteca,u.nombre AS aportado_por, (u.avatar_archivo IS NOT NULL) AS tiene_avatar,EXISTS(SELECT 1 FROM prestamos p WHERE p.ejemplar_id=e.id AND p.fecha_devolucion IS NULL) AS prestado FROM ejemplares e JOIN bibliotecas b ON b.id=e.biblioteca_id AND b.eliminado_en IS NULL AND b.propietario_id=e.propietario_usuario_id JOIN usuarios u ON u.id=e.propietario_usuario_id AND u.bloqueado_en IS NULL AND u.eliminado_en IS NULL AND u.email_verificado_en IS NOT NULL JOIN ediciones d ON d.id=e.edicion_id JOIN obras o ON o.id=d.obra_id LEFT JOIN biblioteca_fichas f ON f.biblioteca_id=e.biblioteca_id AND f.edicion_id=e.edicion_id LEFT JOIN biblioteca_portadas bp ON bp.biblioteca_id=e.biblioteca_id AND bp.edicion_id=e.edicion_id LEFT JOIN valoraciones_usuario vu ON vu.biblioteca_id=e.biblioteca_id AND vu.edicion_id=e.edicion_id AND vu.usuario_id=e.propietario_usuario_id WHERE e.compartido_global=1 AND e.eliminado_en IS NULL AND e.edicion_id IN ($p)";
            $params=$ids;if($own){$details.=' AND e.propietario_usuario_id<>?';$params[]=$me;}
            if($ownerId>0){$details.=' AND e.propietario_usuario_id=?';$params[]=$ownerId;}
            elseif($ownerName!==''){$details.=" AND u.nombre LIKE ? ESCAPE '!'";$params[]=$ownerTerm;}
            if($reading!==''){$details.=' AND e.estado_lectura=?';$params[]=$reading;}
            if($availability==='disponible')$details.=' AND NOT EXISTS(SELECT 1 FROM prestamos p WHERE p.ejemplar_id=e.id AND p.fecha_devolucion IS NULL)';
            elseif($availability==='prestado')$details.=' AND EXISTS(SELECT 1 FROM prestamos p WHERE p.ejemplar_id=e.id AND p.fecha_devolucion IS NULL)';
            if($genres){$details.=' AND EXISTS(SELECT 1 FROM biblioteca_ficha_generos fg JOIN biblioteca_generos g ON g.biblioteca_id=fg.biblioteca_id AND g.id=fg.genero_id WHERE fg.biblioteca_id=e.biblioteca_id AND fg.edicion_id=e.edicion_id AND g.nombre IN ('.implode(',',array_fill(0,count($genres),'?')).'))';$params=array_merge($params,$genres);}
            if($q!==''){$details.=" AND (COALESCE(NULLIF(f.titulo,''),o.titulo) LIKE ? ESCAPE '!' OR COALESCE(NULLIF(f.autores_texto,''),o.autores_texto) LIKE ? ESCAPE '!' OR d.isbn13 LIKE ? ESCAPE '!')";$params=array_merge($params,[$term,$term,$term]);}
            $details.=' ORDER BY e.creado_en DESC,e.id DESC';
            $st=$pdo->prepare($details);$st->execute($params);
            foreach($st->fetchAll() as $r){$eid=(int)$r['edicion_id'];
                if(!isset($items[$eid]))$items[$eid]=['edicion_id'=>$eid,'titulo'=>$r['titulo'],'autores'=>$r['autores'],'isbn13'=>$r['isbn13'],'portada'=>$r['portada'],'editorial'=>$r['editorial'],'anio_publicacion'=>$r['anio_publicacion'],'paginas'=>$r['paginas'],'descripcion'=>$r['descripcion'],'valoraciones'=>[],'copias'=>[],'generos'=>[]];
                $items[$eid]['copias'][]=['ejemplar_id'=>(int)$r['ejemplar_id'],'propietario_id'=>(int)$r['propietario_usuario_id'],'aportado_por'=>$r['aportado_por'],'biblioteca'=>'Biblioteca personal','disponible'=>!(bool)$r['prestado'],'notas_publicas'=>null,'valoracion_propietario'=>$r['valoracion_propietario']===null?null:(float)$r['valoracion_propietario'],'publica_opinion'=>1,'tiene_avatar'=>(bool)$r['tiene_avatar']];
            }
            $s=$pdo->prepare('SELECT edicion_id,fuente,puntuacion,votos FROM valoraciones_externas WHERE edicion_id IN ('.$p.") AND fuente IN ('hardcover','openlibrary') AND estado='ok' AND puntuacion IS NOT NULL");
            $s->execute($ids);foreach($s->fetchAll() as $r)if(isset($items[(int)$r['edicion_id']]))$items[(int)$r['edicion_id']]['valoraciones'][]=$r;
            $genreSql='SELECT DISTINCT e.edicion_id,g.nombre,g.color FROM ejemplares e JOIN bibliotecas b ON b.id=e.biblioteca_id AND b.eliminado_en IS NULL AND b.propietario_id=e.propietario_usuario_id JOIN usuarios u ON u.id=e.propietario_usuario_id AND u.bloqueado_en IS NULL AND u.eliminado_en IS NULL AND u.email_verificado_en IS NOT NULL JOIN biblioteca_ficha_generos fg ON fg.biblioteca_id=e.biblioteca_id AND fg.edicion_id=e.edicion_id JOIN biblioteca_generos g ON g.biblioteca_id=fg.biblioteca_id AND g.id=fg.genero_id WHERE e.compartido_global=1 AND e.eliminado_en IS NULL AND e.edicion_id IN ('.$p.')';
            $params=$ids;if($own){$genreSql.=' AND e.propietario_usuario_id<>?';$params[]=$me;}
            if($ownerId>0){$genreSql.=' AND e.propietario_usuario_id=?';$params[]=$ownerId;}
            elseif($ownerName!==''){$genreSql.=" AND u.nombre LIKE ? ESCAPE '!'";$params[]=$ownerTerm;}
            $s=$pdo->prepare($genreSql.' ORDER BY g.nombre');$s->execute($params);
            foreach($s->fetchAll() as $r){$eid=(int)$r['edicion_id'];if(isset($items[$eid])&&!in_array($r['nombre'],array_column($items[$eid]['generos'],'nombre'),true))$items[$eid]['generos'][]=['nombre'=>$r['nombre'],'color'=>$r['color']];}
        }
        $contributorIds=[];foreach($items as $item)foreach($item['copias'] as $copy)$contributorIds[]=$copy['propietario_id'];
        $levels=reader_shared_counts($pdo,$contributorIds);
        foreach($items as &$item)foreach($item['copias'] as &$copy)$copy['lector']=reader_level($levels[$copy['propietario_id']]??0);
        unset($item,$copy);
        $ordered=[];foreach($ids as $id)if(isset($items[$id]))$ordered[]=$items[$id];
        json_out(['ok'=>true,'items'=>$ordered,'total'=>$total,'page'=>$page,'pages'=>$pages]);
    }
    fail('Operación de comunidad global no disponible.',404);
}
