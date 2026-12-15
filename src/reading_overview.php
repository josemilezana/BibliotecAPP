<?php
declare(strict_types=1);
/** v0.2.53 · Estadísticas por biblioteca accesible y novedades globales por usuario. */
function reading_overview_route(string $action, string $method): never {
    $me=require_user();
    $pdo=db();
    if ($action==='reading_overview' && $method==='GET') {
        $lib=library_context();
        $libId=(int)$lib['id'];
        $s=$pdo->prepare("SELECT COUNT(*) AS total,
            COALESCE(SUM(estado_lectura='leido'),0) AS leidos,
            COALESCE(SUM(estado_lectura='leyendo'),0) AS leyendo,
            COALESCE(SUM(estado_lectura='pendiente'),0) AS pendientes
            FROM ejemplares WHERE biblioteca_id=? AND eliminado_en IS NULL");
        $s->execute([$libId]);
        $stats=$s->fetch();
        // Cada ejemplar se cuenta una vez: si una ficha tiene varios géneros se utiliza el primero.
        $s=$pdo->prepare("SELECT COALESCE(g.nombre,'Sin género') AS nombre,COALESCE(g.color,'#859188') AS color,COUNT(*) AS cantidad
            FROM ejemplares e
            LEFT JOIN biblioteca_ficha_generos fg ON fg.biblioteca_id=e.biblioteca_id
                AND fg.edicion_id=e.edicion_id AND fg.genero_id=(
                    SELECT fg2.genero_id FROM biblioteca_ficha_generos fg2
                    WHERE fg2.biblioteca_id=e.biblioteca_id AND fg2.edicion_id=e.edicion_id
                    ORDER BY fg2.posicion ASC,fg2.genero_id ASC LIMIT 1)
            LEFT JOIN biblioteca_generos g ON g.biblioteca_id=fg.biblioteca_id AND g.id=fg.genero_id
            WHERE e.biblioteca_id=? AND e.eliminado_en IS NULL
            GROUP BY COALESCE(g.nombre,'Sin género'),COALESCE(g.color,'#859188') ORDER BY cantidad DESC,nombre ASC");
        $s->execute([$libId]);$genres=$s->fetchAll();
        $all=[];
        foreach($genres as $genre)$all[]=['nombre'=>(string)$genre['nombre'],
            'color'=>(string)$genre['color'],'cantidad'=>(int)$genre['cantidad']];
        json_out(['ok'=>true,'total'=>(int)$stats['total'],'leidos'=>(int)$stats['leidos'],
            'leyendo'=>(int)$stats['leyendo'],'pendientes'=>(int)$stats['pendientes'],'generos'=>$all]);
    }
    if ($action==='community_updates' && $method==='GET') {
        // Usar ID de ejemplar en lugar de un reloj: no perdemos altas simultáneas en el mismo segundo.
        $s=$pdo->prepare('SELECT ultimo_ejemplar_comunidad_visto_id FROM usuarios WHERE id=?');
        $s->execute([$me]);$last=$s->fetchColumn();
        $highest=(int)$pdo->query('SELECT COALESCE(MAX(id),0) FROM ejemplares')->fetchColumn();
        // Corrección v0.2.54: primera visita NO significa que el usuario ya haya visto
        // todos los ejemplares existentes. No conocemos su última visita anterior
        // a la activación de esta función, así que mostramos los últimos 7 días.
        // Después se conserva el cursor por usuario para contar novedades exactas.
        $first=($last===null);
        $since=$first?0:(int)$last;
        if(!$first && $highest<=$since){unset($_SESSION['community_updates_snapshot']);json_out(['ok'=>true,'total'=>0,'items'=>[]]);}
        $from=' FROM ejemplares e JOIN bibliotecas b ON b.id=e.biblioteca_id AND b.eliminado_en IS NULL AND b.propietario_id=e.propietario_usuario_id
            JOIN usuarios u ON u.id=e.propietario_usuario_id AND u.bloqueado_en IS NULL
                AND u.eliminado_en IS NULL AND u.email_verificado_en IS NOT NULL
            WHERE e.id>? AND e.id<=? AND e.compartido_global=1 AND e.eliminado_en IS NULL
                AND e.propietario_usuario_id<>?';
        // El filtro temporal SOLO se aplica cuando aún no hay cursor histórico.
        if($first)$from.=' AND e.creado_en>=DATE_SUB(NOW(), INTERVAL 7 DAY)';
        $params=[$since,$highest,$me];
        $s=$pdo->prepare('SELECT COUNT(DISTINCT e.edicion_id)'.$from);
        $s->execute($params);$total=(int)$s->fetchColumn();
        if($total===0){
            // Avanzar incluso si solo han aparecido ejemplares privados o propios.
            $pdo->prepare('UPDATE usuarios SET ultimo_ejemplar_comunidad_visto_id=GREATEST(COALESCE(ultimo_ejemplar_comunidad_visto_id,0),?) WHERE id=?')
                ->execute([$highest,$me]);
            unset($_SESSION['community_updates_snapshot']);json_out(['ok'=>true,'total'=>0,'items'=>[]]);
        }
        $s=$pdo->prepare('SELECT MAX(e.id) AS ultimo_id'.$from.' GROUP BY e.edicion_id ORDER BY ultimo_id DESC LIMIT 12');
        $s->execute($params);$ids=array_map('intval',$s->fetchAll(PDO::FETCH_COLUMN));
        $items=[];
        if($ids){
            $marks=implode(',',array_fill(0,count($ids),'?'));
            $sql="SELECT e.id,COALESCE(NULLIF(f.titulo,''),o.titulo) AS titulo,
                COALESCE(NULLIF(f.autores_texto,''),o.autores_texto) AS autores,
                COALESCE(NULLIF(bp.portada_url,''),d.portada_url) AS portada,u.nombre AS aportado_por
                FROM ejemplares e JOIN bibliotecas b ON b.id=e.biblioteca_id AND b.eliminado_en IS NULL AND b.propietario_id=e.propietario_usuario_id
                JOIN usuarios u ON u.id=e.propietario_usuario_id AND u.bloqueado_en IS NULL AND u.eliminado_en IS NULL AND u.email_verificado_en IS NOT NULL
                JOIN ediciones d ON d.id=e.edicion_id JOIN obras o ON o.id=d.obra_id
                LEFT JOIN biblioteca_fichas f ON f.biblioteca_id=e.biblioteca_id AND f.edicion_id=e.edicion_id
                LEFT JOIN biblioteca_portadas bp ON bp.biblioteca_id=e.biblioteca_id AND bp.edicion_id=e.edicion_id
                WHERE e.id IN ($marks) AND e.compartido_global=1 AND e.eliminado_en IS NULL";
            $st=$pdo->prepare($sql);$st->execute($ids);
            $byId=[];foreach($st->fetchAll() as $row)$byId[(int)$row['id']]=$row;
            foreach($ids as $id){if(isset($byId[$id])){
                $r=$byId[$id];$items[]=['titulo'=>$r['titulo'],'autores'=>$r['autores'],
                    'portada'=>$r['portada'],'aportado_por'=>$r['aportado_por']];
            }}
        }
        $_SESSION['community_updates_snapshot']=['user'=>$me,'hasta'=>$highest];
        json_out(['ok'=>true,'primera_visita'=>$first,'total'=>$total,'items'=>$items]);
    }
    if($action==='community_updates_ack' && $method==='POST') {
        $snapshot=$_SESSION['community_updates_snapshot']??null;
        if(is_array($snapshot) && (int)($snapshot['user']??0)===$me){
            $upto=(int)($snapshot['hasta']??0);
            $pdo->prepare('UPDATE usuarios SET ultimo_ejemplar_comunidad_visto_id=GREATEST(COALESCE(ultimo_ejemplar_comunidad_visto_id,0),?) WHERE id=?')
                ->execute([$upto,$me]);
            unset($_SESSION['community_updates_snapshot']);
        }
        json_out(['ok'=>true]);
    }
    fail('Operación de lectura no disponible.',404);
}
