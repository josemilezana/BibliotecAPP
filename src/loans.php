<?php
declare(strict_types=1);

/**
 * Panel de préstamos v0.2.44. Una consulta independiente del catálogo y su
 * paginación: el usuario ve solo ejemplares que actualmente puede gestionar.
 * Sin nuevas tablas y sin exponer préstamos de bibliotecas ajenas.
 */
function loans_overview_route(string $method): never {
    if ($method !== 'GET') fail('Método no permitido.',405);
    $user = require_user();
    header('Cache-Control: private, no-store, max-age=0');
    $mode = (string)($_GET['estado'] ?? 'active');
    if (!in_array($mode,['active','history'],true)) fail('Tipo de préstamos no válido.',400);
    $rawPage=(string)($_GET['pagina']??'1');
    if (!preg_match('/^[1-9][0-9]{0,5}$/', $rawPage)) fail('Página no válida.',400);
    $page = min(100000,(int)$rawPage);
    $limit=24;
    $pdo=db();

    // Nunca se muestran préstamos de bibliotecas de las que ya no se es miembro.
    // La regla de acceso replica copy_can_manage(): administrador de biblioteca
    // o editor que es propietario de ese ejemplar.
    $access=' FROM prestamos p
        JOIN ejemplares e ON e.id=p.ejemplar_id
        JOIN biblioteca_usuarios bu ON bu.biblioteca_id=e.biblioteca_id AND bu.usuario_id=:user_id
        WHERE (bu.rol=\'propietario\' OR (bu.rol=\'editor\' AND e.propietario_usuario_id=:owner_id))';
    $counts=$pdo->prepare('SELECT
        COUNT(CASE WHEN p.fecha_devolucion IS NULL THEN 1 END) AS activos,
        COUNT(CASE WHEN p.fecha_devolucion IS NULL AND p.fecha_prevista<CURRENT_DATE() THEN 1 END) AS vencidos,
        COUNT(CASE WHEN p.fecha_devolucion IS NOT NULL THEN 1 END) AS devueltos'.$access);
    $counts->execute(['user_id'=>$user,'owner_id'=>$user]);
    $summary=$counts->fetch()?:[];
    $active=(int)($summary['activos']??0);
    $history=(int)($summary['devueltos']??0);
    $total=$mode==='active'?$active:$history;
    $pages=max(1,(int)ceil($total/$limit));
    $page=min($page,$pages);
    $offset=($page-1)*$limit;

    $where=$mode==='active'?' AND p.fecha_devolucion IS NULL':' AND p.fecha_devolucion IS NOT NULL';
    $order=$mode==='active'
        ? ' ORDER BY (p.fecha_prevista IS NULL),p.fecha_prevista ASC,p.fecha_prestamo DESC,p.id DESC'
        : ' ORDER BY p.fecha_devolucion DESC,p.id DESC';
    $query='SELECT p.id,p.ejemplar_id,e.biblioteca_id,e.edicion_id,
        p.prestado_a,p.fecha_prestamo,p.fecha_prevista,p.fecha_devolucion,
        (p.fecha_devolucion IS NULL AND p.fecha_prevista<CURRENT_DATE()) AS vencido,
        b.nombre AS biblioteca_nombre,
        COALESCE(NULLIF(f.titulo,\'\'),o.titulo) AS titulo,
        COALESCE(NULLIF(bp.portada_url,\'\'),d.portada_url,\'\') AS portada_url
        FROM prestamos p
        JOIN ejemplares e ON e.id=p.ejemplar_id
        JOIN biblioteca_usuarios bu ON bu.biblioteca_id=e.biblioteca_id AND bu.usuario_id=:user_id
        JOIN bibliotecas b ON b.id=e.biblioteca_id AND b.eliminado_en IS NULL
        JOIN ediciones d ON d.id=e.edicion_id
        JOIN obras o ON o.id=d.obra_id
        LEFT JOIN biblioteca_fichas f ON f.biblioteca_id=e.biblioteca_id AND f.edicion_id=e.edicion_id
        LEFT JOIN biblioteca_portadas bp ON bp.biblioteca_id=e.biblioteca_id AND bp.edicion_id=e.edicion_id
        WHERE (bu.rol=\'propietario\' OR (bu.rol=\'editor\' AND e.propietario_usuario_id=:owner_id))'
        .$where.$order.' LIMIT '.$limit.' OFFSET '.$offset;
    $st=$pdo->prepare($query);
    $st->execute(['user_id'=>$user,'owner_id'=>$user]);
    json_out([
        'ok'=>true,
        'counts'=>['active'=>$active,'overdue'=>(int)($summary['vencidos']??0),'history'=>$history],
        'items'=>$st->fetchAll(),
        'total'=>$total,'page'=>$page,'pages'=>$pages,
    ]);
}
