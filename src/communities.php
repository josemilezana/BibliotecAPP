<?php
declare(strict_types=1);
/** v0.2.26. Comunidad = unión consentida de bibliotecas propias; compartir es por ejemplar. */
function community_owned_libraries(PDO $pdo, int $user): array {
    $s=$pdo->prepare("SELECT b.id,b.nombre FROM bibliotecas b JOIN usuarios u ON u.id=b.propietario_id WHERE b.propietario_id=? AND u.eliminado_en IS NULL ORDER BY b.nombre,b.id");
    $s->execute([$user]);return $s->fetchAll();
}
function community_own_library(PDO $pdo,int $library,int $user): void {
    $s=$pdo->prepare('SELECT 1 FROM bibliotecas WHERE id=? AND propietario_id=?');$s->execute([$library,$user]);
    if(!$s->fetchColumn()) fail('Solo puedes federar una biblioteca de la que seas propietario.',403);
}
function community_access(PDO $pdo,int $community,int $user,bool $admin=false): array {
    $s=$pdo->prepare('SELECT c.id,c.nombre,c.descripcion,c.administrador_id,cb.biblioteca_id,cb.usuario_id FROM comunidades c JOIN comunidad_bibliotecas cb ON cb.comunidad_id=c.id JOIN bibliotecas b ON b.id=cb.biblioteca_id AND b.propietario_id=cb.usuario_id WHERE c.id=? AND cb.usuario_id=?');
    $s->execute([$community,$user]);$row=$s->fetch();
    if(!$row)fail('No perteneces a esta comunidad.',403);
    if($admin&&(int)$row['administrador_id']!==$user)fail('Solo quien administra la comunidad puede invitar o gestionarla.',403);
    return $row;
}
function community_positive_id($v): int {
    if(!is_scalar($v)||!preg_match('/^[1-9][0-9]{0,17}$/',(string)$v))fail('Identificador no válido.');
    return (int)$v;
}
function community_route(string $action,string $method): never {
    $user=require_user();$pdo=db();
    if($action==='community_list'&&$method==='GET') {
        $s=$pdo->prepare('SELECT c.id,c.nombre,c.descripcion,c.administrador_id,cb.biblioteca_id,cb.usuario_id, b.nombre AS biblioteca_nombre,(SELECT COUNT(*) FROM comunidad_bibliotecas m JOIN bibliotecas mb ON mb.id=m.biblioteca_id AND mb.propietario_id=m.usuario_id JOIN usuarios mu ON mu.id=m.usuario_id AND mu.eliminado_en IS NULL WHERE m.comunidad_id=c.id) AS miembros,(SELECT COUNT(*) FROM comunidad_ejemplares ce JOIN ejemplares e ON e.id=ce.ejemplar_id AND e.eliminado_en IS NULL JOIN comunidad_bibliotecas m2 ON m2.comunidad_id=ce.comunidad_id AND m2.biblioteca_id=e.biblioteca_id AND m2.usuario_id=e.propietario_usuario_id JOIN bibliotecas b2 ON b2.id=m2.biblioteca_id AND b2.propietario_id=m2.usuario_id WHERE ce.comunidad_id=c.id) AS copias FROM comunidades c JOIN comunidad_bibliotecas cb ON cb.comunidad_id=c.id JOIN bibliotecas b ON b.id=cb.biblioteca_id AND b.propietario_id=cb.usuario_id WHERE cb.usuario_id=? ORDER BY c.nombre,c.id');
        $s->execute([$user]);json_out(['ok'=>true,'communities'=>$s->fetchAll(),'owned_libraries'=>community_owned_libraries($pdo,$user)]);
    }
    if($action==='community_create'&&$method==='POST') {
        $a=input();$name=value($a,'nombre',150);$description=value($a,'descripcion',500);
        $library=community_positive_id($a['biblioteca_id']??0);
        if(!$name)fail('Introduce un nombre para la comunidad.');
        community_own_library($pdo,$library,$user);
        $pdo->beginTransaction();try{
            $pdo->prepare('INSERT INTO comunidades (nombre,descripcion,administrador_id) VALUES (?,?,?)')->execute([$name,$description?:null,$user]);
            $id=(int)$pdo->lastInsertId();
            $pdo->prepare('INSERT INTO comunidad_bibliotecas (comunidad_id,biblioteca_id,usuario_id) VALUES (?,?,?)')->execute([$id,$library,$user]);
            $pdo->commit();
        }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
        json_out(['ok'=>true,'id'=>$id]);
    }
    if($action==='community_invite_info'&&$method==='GET') {
        $token=(string)($_GET['token']??'');
        if(!preg_match('/^[a-f0-9]{64}$/',$token))fail('Enlace de invitación inválido.',404);
        $s=$pdo->prepare('SELECT c.nombre,c.descripcion,i.expira_en FROM comunidad_invitaciones i JOIN comunidades c ON c.id=i.comunidad_id WHERE i.token_hash=? AND i.usado_en IS NULL AND i.expira_en>NOW()');
        $s->execute([hash('sha256',$token)]);$invite=$s->fetch();if(!$invite)fail('La invitación ya no está disponible.',410);
        json_out(['ok'=>true,'invitation'=>$invite]);
    }
    if($action==='community_invite_create'&&$method==='POST') {
        $a=input();$id=community_positive_id($a['comunidad_id']??0);community_access($pdo,$id,$user,true);
        $pdo->beginTransaction();try{
            $s=$pdo->prepare('SELECT administrador_id FROM comunidades WHERE id=? FOR UPDATE');$s->execute([$id]);
            if((int)$s->fetchColumn()!==$user){$pdo->rollBack();fail('Ya no administras esta comunidad.',403);}
            $s=$pdo->prepare('SELECT COUNT(*) FROM comunidad_invitaciones WHERE comunidad_id=? AND creado_en>DATE_SUB(NOW(),INTERVAL 1 HOUR)');
            $s->execute([$id]);if((int)$s->fetchColumn()>=30){$pdo->rollBack();fail('Demasiadas invitaciones en la última hora.',429);}
            $token=bin2hex(random_bytes(32));
            $pdo->prepare('INSERT INTO comunidad_invitaciones (comunidad_id,token_hash,creado_por,expira_en) VALUES (?,?,?,DATE_ADD(NOW(),INTERVAL 7 DAY))')->execute([$id,hash('sha256',$token),$user]);
            $pdo->commit();
        }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
        json_out(['ok'=>true,'token'=>$token,'expires_in_days'=>7]);
    }
    if($action==='community_join'&&$method==='POST') {
        $a=input();$library=community_positive_id($a['biblioteca_id']??0);$token=(string)($a['token']??'');
        if(!preg_match('/^[a-f0-9]{64}$/',$token))fail('Invitación no válida.');
        $pdo->beginTransaction();try{
            $s=$pdo->prepare('SELECT id,comunidad_id FROM comunidad_invitaciones WHERE token_hash=? AND usado_en IS NULL AND expira_en>NOW() FOR UPDATE');
            $s->execute([hash('sha256',$token)]);$inv=$s->fetch();if(!$inv){$pdo->rollBack();fail('Invitación caducada o ya utilizada.',410);}
            community_own_library($pdo,$library,$user);
            $s=$pdo->prepare('SELECT 1 FROM comunidad_bibliotecas WHERE comunidad_id=? AND (usuario_id=? OR biblioteca_id=?)');
            $s->execute([(int)$inv['comunidad_id'],$user,$library]);if($s->fetchColumn()){$pdo->rollBack();fail('Tu biblioteca o tu cuenta ya pertenece a la comunidad.',409);}
            $pdo->prepare('INSERT INTO comunidad_bibliotecas (comunidad_id,biblioteca_id,usuario_id) VALUES (?,?,?)')->execute([(int)$inv['comunidad_id'],$library,$user]);
            $pdo->prepare('UPDATE comunidad_invitaciones SET usado_por=?,usado_en=NOW() WHERE id=? AND usado_en IS NULL')->execute([$user,$inv['id']]);
            $pdo->commit();
        }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
        $nm=$pdo->prepare('SELECT nombre FROM comunidades WHERE id=?');$nm->execute([(int)$inv['comunidad_id']]);
        json_out(['ok'=>true,'comunidad_id'=>(int)$inv['comunidad_id'],'comunidad_nombre'=>(string)$nm->fetchColumn()]);
    }
    if($action==='community_members'&&$method==='GET') {
        $id=community_positive_id($_GET['comunidad_id']??0);community_access($pdo,$id,$user);
        $s=$pdo->prepare('SELECT cb.usuario_id,cb.biblioteca_id,u.nombre,b.nombre AS biblioteca_nombre,CASE WHEN c.administrador_id=cb.usuario_id THEN 1 ELSE 0 END es_admin FROM comunidad_bibliotecas cb JOIN comunidades c ON c.id=cb.comunidad_id JOIN bibliotecas b ON b.id=cb.biblioteca_id AND b.propietario_id=cb.usuario_id JOIN usuarios u ON u.id=cb.usuario_id AND u.eliminado_en IS NULL WHERE cb.comunidad_id=? ORDER BY es_admin DESC,u.nombre');
        $s->execute([$id]);json_out(['ok'=>true,'members'=>$s->fetchAll()]);
    }
    if($action==='community_admin_transfer'&&$method==='POST') {
        $a=input();$id=community_positive_id($a['comunidad_id']??0);$target=community_positive_id($a['usuario_id']??0);community_access($pdo,$id,$user,true);
        if($target===$user)fail('Ya administras esta comunidad.');
        $s=$pdo->prepare('SELECT 1 FROM comunidad_bibliotecas cb JOIN bibliotecas b ON b.id=cb.biblioteca_id AND b.propietario_id=cb.usuario_id JOIN usuarios u ON u.id=cb.usuario_id AND u.bloqueado_en IS NULL AND u.eliminado_en IS NULL WHERE cb.comunidad_id=? AND cb.usuario_id=?');
        $s->execute([$id,$target]);if(!$s->fetchColumn())fail('El nuevo administrador debe pertenecer a la comunidad y estar activo.',403);
        $pdo->beginTransaction();try{
            $update=$pdo->prepare('UPDATE comunidades SET administrador_id=? WHERE id=? AND administrador_id=?');
            $update->execute([$target,$id,$user]);
            if($update->rowCount()!==1){$pdo->rollBack();fail('La administración de la comunidad ha cambiado.',409);}
            // Los enlaces creados por el antiguo administrador ya no dan nuevas altas.
            $pdo->prepare('DELETE FROM comunidad_invitaciones WHERE comunidad_id=? AND usado_en IS NULL')->execute([$id]);
            $pdo->commit();
        }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
        json_out(['ok'=>true]);
    }
    if($action==='community_member_remove'&&$method==='POST') {
        $a=input();$id=community_positive_id($a['comunidad_id']??0);$target=community_positive_id($a['usuario_id']??0);
        community_access($pdo,$id,$user,true);
        if($target===$user)fail('No puedes retirarte como administrador; transfiere antes la administración.');
        $pdo->beginTransaction();try{
            $s=$pdo->prepare('SELECT administrador_id FROM comunidades WHERE id=? FOR UPDATE');$s->execute([$id]);
            if((int)$s->fetchColumn()!==$user){$pdo->rollBack();fail('Ya no administras esta comunidad.',403);}
            $s=$pdo->prepare('SELECT biblioteca_id FROM comunidad_bibliotecas WHERE comunidad_id=? AND usuario_id=? FOR UPDATE');
            $s->execute([$id,$target]);$library=$s->fetchColumn();
            if($library===false){$pdo->rollBack();fail('No se ha encontrado ese miembro.',404);}
            $pdo->prepare('DELETE ce FROM comunidad_ejemplares ce JOIN ejemplares e ON e.id=ce.ejemplar_id WHERE ce.comunidad_id=? AND e.biblioteca_id=?')->execute([$id,(int)$library]);
            $pdo->prepare('DELETE FROM comunidad_bibliotecas WHERE comunidad_id=? AND usuario_id=?')->execute([$id,$target]);
            $pdo->commit();
        }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
        json_out(['ok'=>true]);
    }
    if($action==='community_leave'&&$method==='POST') {
        $id=community_positive_id(input()['comunidad_id']??0);$membership=community_access($pdo,$id,$user);
        $admin=(int)$membership['administrador_id']===$user;
        $pdo->beginTransaction();try{
            $s=$pdo->prepare('SELECT administrador_id FROM comunidades WHERE id=? FOR UPDATE');$s->execute([$id]);
            if((int)$s->fetchColumn()!== (int)$membership['administrador_id']){$pdo->rollBack();fail('La administración ha cambiado; vuelve a intentarlo.',409);}
            if($admin){
                $s=$pdo->prepare('SELECT COUNT(*) FROM comunidad_bibliotecas WHERE comunidad_id=?');$s->execute([$id]);
                if((int)$s->fetchColumn()>1){$pdo->rollBack();fail('Transfiere antes la administración de la comunidad.',409);}
                $pdo->prepare('DELETE FROM comunidades WHERE id=?')->execute([$id]);
            }else{
                $pdo->prepare('DELETE ce FROM comunidad_ejemplares ce JOIN ejemplares e ON e.id=ce.ejemplar_id WHERE ce.comunidad_id=? AND e.biblioteca_id=?')->execute([$id,(int)$membership['biblioteca_id']]);
                $pdo->prepare('DELETE FROM comunidad_bibliotecas WHERE comunidad_id=? AND usuario_id=?')->execute([$id,$user]);
            }
            $pdo->commit();
        }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
        json_out(['ok'=>true]);
    }
    if($action==='community_copy_shares'&&$method==='GET') {
        $copy=community_positive_id($_GET['ejemplar_id']??0);
        $s=$pdo->prepare('SELECT e.biblioteca_id,e.propietario_usuario_id FROM ejemplares e JOIN bibliotecas b ON b.id=e.biblioteca_id AND b.propietario_id=? WHERE e.id=? AND e.propietario_usuario_id=? AND e.eliminado_en IS NULL');
        $s->execute([$user,$copy,$user]);$row=$s->fetch();if(!$row)fail('Este ejemplar no es tuyo o no pertenece a una biblioteca propia.',403);
        $s=$pdo->prepare('SELECT cb.comunidad_id,c.nombre,IF(ce.ejemplar_id IS NULL,0,1) AS compartido,COALESCE(ce.mostrar_notas,0) AS mostrar_notas FROM comunidad_bibliotecas cb JOIN comunidades c ON c.id=cb.comunidad_id LEFT JOIN comunidad_ejemplares ce ON ce.comunidad_id=cb.comunidad_id AND ce.ejemplar_id=? WHERE cb.usuario_id=? AND cb.biblioteca_id=? ORDER BY c.nombre');
        $s->execute([$copy,$user,$row['biblioteca_id']]);json_out(['ok'=>true,'communities'=>$s->fetchAll()]);
    }
    if($action==='community_copy_share_set'&&$method==='POST') {
        $a=input();$copy=community_positive_id($a['ejemplar_id']??0);
        if(!is_array($a['comunidades']??null)||count($a['comunidades'])>100)fail('Selección de comunidades incorrecta.');
        $selected=[];foreach($a['comunidades'] as $raw){$id=community_positive_id($raw);$selected[$id]=true;}
        if(!is_array($a['mostrar_notas_en']??null)||count($a['mostrar_notas_en'])>100)fail('Selección de notas incorrecta.');
        $publicNotes=[];foreach($a['mostrar_notas_en'] as $raw){$id=community_positive_id($raw);if(!isset($selected[$id]))fail('Solo puedes publicar notas donde compartes el ejemplar.');$publicNotes[$id]=true;}
        $pdo->beginTransaction();try{
            $s=$pdo->prepare('SELECT e.biblioteca_id,e.propietario_usuario_id FROM ejemplares e JOIN bibliotecas b ON b.id=e.biblioteca_id AND b.propietario_id=? WHERE e.id=? AND e.propietario_usuario_id=? AND e.eliminado_en IS NULL FOR UPDATE');
            $s->execute([$user,$copy,$user]);$row=$s->fetch();if(!$row){$pdo->rollBack();fail('Solo el propietario puede compartir este ejemplar desde su biblioteca propia.',403);}
            $s=$pdo->prepare('SELECT comunidad_id FROM comunidad_bibliotecas WHERE biblioteca_id=? AND usuario_id=? FOR UPDATE');$s->execute([$row['biblioteca_id'],$user]);
            $allowed=array_map('intval',$s->fetchAll(PDO::FETCH_COLUMN));
            foreach($selected as $id=>$v){if(!in_array($id,$allowed,true)){$pdo->rollBack();fail('No perteneces a una de las comunidades indicadas.',403);}}
            $insert=$pdo->prepare('INSERT IGNORE INTO comunidad_ejemplares (comunidad_id,ejemplar_id,compartido_por) VALUES (?,?,?)');
            $notesUpdate=$pdo->prepare('UPDATE comunidad_ejemplares SET mostrar_notas=? WHERE comunidad_id=? AND ejemplar_id=? AND compartido_por=?');
            $delete=$pdo->prepare('DELETE FROM comunidad_ejemplares WHERE comunidad_id=? AND ejemplar_id=? AND compartido_por=?');
            foreach($allowed as $id){if(isset($selected[$id])){$insert->execute([$id,$copy,$user]);$notesUpdate->execute([isset($publicNotes[$id])?1:0,$id,$copy,$user]);}else $delete->execute([$id,$copy,$user]);}
            $pdo->commit();
        }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
        json_out(['ok'=>true,'compartidas'=>array_keys($selected)]);
    }
    // Los géneros del catálogo federado se agrupan por NOMBRE, ya que los IDs son locales a cada biblioteca.
    if($action==='community_genres'&&$method==='GET') {
        $id=community_positive_id($_GET['comunidad_id']??0);community_access($pdo,$id,$user);
        $hideOwn=(string)($_GET['ocultar_propios']??'')==='1';
        $s=$pdo->prepare('SELECT g.nombre,MIN(g.color) AS color FROM comunidad_ejemplares ce JOIN ejemplares e ON e.id=ce.ejemplar_id AND e.eliminado_en IS NULL JOIN comunidad_bibliotecas cb ON cb.comunidad_id=ce.comunidad_id AND cb.biblioteca_id=e.biblioteca_id AND cb.usuario_id=e.propietario_usuario_id JOIN bibliotecas b ON b.id=cb.biblioteca_id AND b.propietario_id=cb.usuario_id JOIN usuarios u ON u.id=cb.usuario_id AND u.eliminado_en IS NULL AND u.bloqueado_en IS NULL JOIN biblioteca_ficha_generos fg ON fg.biblioteca_id=e.biblioteca_id AND fg.edicion_id=e.edicion_id JOIN biblioteca_generos g ON g.biblioteca_id=fg.biblioteca_id AND g.id=fg.genero_id WHERE ce.comunidad_id=?'.($hideOwn?' AND e.propietario_usuario_id<>?':'').' GROUP BY g.nombre ORDER BY g.nombre LIMIT 150');
        $s->execute($hideOwn?[$id,$user]:[$id]);json_out(['ok'=>true,'genres'=>$s->fetchAll()]);
    }
    if($action==='community_catalog'&&$method==='GET') {
        $id=community_positive_id($_GET['comunidad_id']??0);community_access($pdo,$id,$user);
        $q=mb_substr(trim((string)($_GET['q']??'')),0,120);
        $sort=(string)($_GET['orden']??'recent');if(!in_array($sort,['recent','title','author'],true))$sort='recent';
        $hideOwn=(string)($_GET['ocultar_propios']??'')==='1';
        $availability=(string)($_GET['disponibilidad']??'');if(!in_array($availability,['','disponible','prestado'],true))$availability='';
        $rawGenres=(string)($_GET['generos_json']??'[]');
        if(strlen($rawGenres)>4000)fail('Demasiados géneros seleccionados.');
        $genres=json_decode($rawGenres,true);
        if(!is_array($genres)||count($genres)>40)fail('Filtro de géneros incorrecto.');
        $genres=array_values(array_unique(array_filter($genres,static fn($g)=>is_string($g)&&mb_strlen($g,'UTF-8')>0&&mb_strlen($g,'UTF-8')<=60)));
        // Visibilidad comprobada tanto para encontrar títulos como para devolver aportaciones.
        $from=' FROM comunidad_ejemplares ce JOIN ejemplares e ON e.id=ce.ejemplar_id AND e.eliminado_en IS NULL JOIN comunidad_bibliotecas cb ON cb.comunidad_id=ce.comunidad_id AND cb.biblioteca_id=e.biblioteca_id AND cb.usuario_id=e.propietario_usuario_id JOIN bibliotecas b ON b.id=cb.biblioteca_id AND b.propietario_id=cb.usuario_id JOIN usuarios u ON u.id=cb.usuario_id AND u.bloqueado_en IS NULL AND u.eliminado_en IS NULL JOIN ediciones d ON d.id=e.edicion_id JOIN obras o ON o.id=d.obra_id LEFT JOIN biblioteca_fichas f ON f.biblioteca_id=e.biblioteca_id AND f.edicion_id=e.edicion_id WHERE ce.comunidad_id=:com';
        $args=['com'=>$id];
        if($hideOwn){$from.=' AND e.propietario_usuario_id<>:exclude_user';$args['exclude_user']=$user;}
        if($q!==''){$from.=' AND (COALESCE(NULLIF(f.titulo,\'\'),o.titulo) LIKE :q1 OR COALESCE(NULLIF(f.autores_texto,\'\'),o.autores_texto) LIKE :q2 OR d.isbn13 LIKE :q3)';$args+=['q1'=>'%'.$q.'%','q2'=>'%'.$q.'%','q3'=>'%'.$q.'%'];}
        if($genres){
            $place=[];foreach($genres as $i=>$g){$name='g'.$i;$place[]=':'.$name;$args[$name]=$g;}
            $from.=' AND EXISTS (SELECT 1 FROM biblioteca_ficha_generos fg JOIN biblioteca_generos g ON g.biblioteca_id=fg.biblioteca_id AND g.id=fg.genero_id WHERE fg.biblioteca_id=e.biblioteca_id AND fg.edicion_id=e.edicion_id AND g.nombre IN ('.implode(',',$place).'))';
        }
        if($availability==='disponible')$from.=' AND NOT EXISTS(SELECT 1 FROM prestamos p WHERE p.ejemplar_id=e.id AND p.fecha_devolucion IS NULL)';
        if($availability==='prestado')$from.=' AND EXISTS(SELECT 1 FROM prestamos p WHERE p.ejemplar_id=e.id AND p.fecha_devolucion IS NULL)';
        $s=$pdo->prepare('SELECT COUNT(DISTINCT e.edicion_id)'.$from);$s->execute($args);$total=(int)$s->fetchColumn();
        $page=max(1,min(100000,(int)($_GET['page']??1)));$limit=24;$pages=max(1,(int)ceil($total/$limit));$page=min($page,$pages);
        $order=['recent'=>'ultimo DESC,e.edicion_id DESC','title'=>'sort_title ASC,e.edicion_id DESC','author'=>'sort_author ASC,sort_title ASC,e.edicion_id DESC'][$sort];
        $st=$pdo->prepare('SELECT e.edicion_id,MAX(ce.compartido_en) AS ultimo,MIN(COALESCE(NULLIF(f.titulo,\'\'),o.titulo)) AS sort_title,MIN(COALESCE(NULLIF(f.autores_texto,\'\'),o.autores_texto)) AS sort_author'.$from.' GROUP BY e.edicion_id ORDER BY '.$order.' LIMIT '.$limit.' OFFSET '.(($page-1)*$limit));$st->execute($args);
        $ids=array_map('intval',$st->fetchAll(PDO::FETCH_COLUMN));$items=[];
        if($ids){
            $p=implode(',',array_fill(0,count($ids),'?'));
            $s=$pdo->prepare('SELECT e.id AS ejemplar_id,e.propietario_usuario_id,e.edicion_id,d.isbn13,COALESCE(NULLIF(bp.portada_url,\'\'),d.portada_url) AS portada,COALESCE(NULLIF(f.titulo,\'\'),o.titulo) AS titulo,COALESCE(NULLIF(f.autores_texto,\'\'),o.autores_texto) AS autores,COALESCE(NULLIF(f.editorial,\'\'),d.editorial) AS editorial,COALESCE(NULLIF(f.anio_publicacion,\'\'),d.anio_publicacion) AS anio_publicacion,COALESCE(f.paginas,d.paginas) AS paginas,COALESCE(NULLIF(f.descripcion,\'\'),o.descripcion) AS descripcion,IF(ce.mostrar_notas=1,NULLIF(e.notas,\'\'),NULL) AS notas_publicas,IF(ce.mostrar_notas=1,vu.puntuacion,NULL) AS valoracion_propietario,ce.mostrar_notas AS publica_opinion,b.nombre AS biblioteca,u.nombre AS aportado_por,IF(u.avatar_archivo IS NOT NULL,1,0) AS tiene_avatar,EXISTS (SELECT 1 FROM prestamos p WHERE p.ejemplar_id=e.id AND p.fecha_devolucion IS NULL) AS prestado FROM comunidad_ejemplares ce JOIN ejemplares e ON e.id=ce.ejemplar_id AND e.eliminado_en IS NULL JOIN comunidad_bibliotecas cb ON cb.comunidad_id=ce.comunidad_id AND cb.biblioteca_id=e.biblioteca_id AND cb.usuario_id=e.propietario_usuario_id JOIN bibliotecas b ON b.id=cb.biblioteca_id AND b.propietario_id=cb.usuario_id JOIN usuarios u ON u.id=cb.usuario_id AND u.bloqueado_en IS NULL AND u.eliminado_en IS NULL JOIN ediciones d ON d.id=e.edicion_id JOIN obras o ON o.id=d.obra_id LEFT JOIN biblioteca_fichas f ON f.biblioteca_id=e.biblioteca_id AND f.edicion_id=e.edicion_id LEFT JOIN biblioteca_portadas bp ON bp.biblioteca_id=e.biblioteca_id AND bp.edicion_id=e.edicion_id LEFT JOIN valoraciones_usuario vu ON vu.biblioteca_id=e.biblioteca_id AND vu.edicion_id=e.edicion_id AND vu.usuario_id=e.propietario_usuario_id WHERE ce.comunidad_id=? AND e.edicion_id IN ('.$p.')'.($hideOwn?' AND e.propietario_usuario_id<>?':'').' ORDER BY ce.compartido_en DESC,e.id DESC');
            $s->execute(array_merge([$id],$ids,$hideOwn?[$user]:[]));
            foreach($s->fetchAll() as $row){$edition=(int)$row['edicion_id'];
                if(!isset($items[$edition]))$items[$edition]=['edicion_id'=>$edition,'titulo'=>$row['titulo'],'autores'=>$row['autores'],'isbn13'=>$row['isbn13'],'portada'=>$row['portada'],'editorial'=>$row['editorial'],'anio_publicacion'=>$row['anio_publicacion'],'paginas'=>$row['paginas'],'descripcion'=>$row['descripcion'],'valoraciones'=>[],'copias'=>[],'generos'=>[]];
                $items[$edition]['copias'][]=['ejemplar_id'=>(int)$row['ejemplar_id'],'propietario_id'=>(int)$row['propietario_usuario_id'],'aportado_por'=>$row['aportado_por'],'biblioteca'=>$row['biblioteca'],'disponible'=>!(bool)$row['prestado'],'notas_publicas'=>$row['notas_publicas'],'valoracion_propietario'=>$row['valoracion_propietario'],'publica_opinion'=>(int)$row['publica_opinion'],'tiene_avatar'=>(bool)$row['tiene_avatar']];
            }
            // Valoraciones externas cacheadas: datos públicos, sin ejecutar llamadas a proveedores.
            $external=$pdo->prepare('SELECT edicion_id,fuente,puntuacion,votos FROM valoraciones_externas WHERE edicion_id IN ('.$p.') AND fuente IN (\'hardcover\',\'openlibrary\') AND estado=\'ok\' AND puntuacion IS NOT NULL');
            $external->execute($ids);
            foreach($external->fetchAll() as $rating){$edition=(int)$rating['edicion_id'];if(isset($items[$edition]))$items[$edition]['valoraciones'][]=$rating;}
            // Mostrar las categorías de todas las aportaciones visibles, sin exponer otros datos privados.
            $s=$pdo->prepare('SELECT DISTINCT e.edicion_id,g.nombre,g.color FROM comunidad_ejemplares ce JOIN ejemplares e ON e.id=ce.ejemplar_id AND e.eliminado_en IS NULL JOIN comunidad_bibliotecas cb ON cb.comunidad_id=ce.comunidad_id AND cb.biblioteca_id=e.biblioteca_id AND cb.usuario_id=e.propietario_usuario_id JOIN bibliotecas b ON b.id=cb.biblioteca_id AND b.propietario_id=cb.usuario_id JOIN usuarios u ON u.id=cb.usuario_id AND u.eliminado_en IS NULL AND u.bloqueado_en IS NULL JOIN biblioteca_ficha_generos fg ON fg.biblioteca_id=e.biblioteca_id AND fg.edicion_id=e.edicion_id JOIN biblioteca_generos g ON g.biblioteca_id=fg.biblioteca_id AND g.id=fg.genero_id WHERE ce.comunidad_id=? AND e.edicion_id IN ('.$p.')'.($hideOwn?' AND e.propietario_usuario_id<>?':'').' ORDER BY g.nombre');
            $s->execute(array_merge([$id],$ids,$hideOwn?[$user]:[]));
            foreach($s->fetchAll() as $genre){$edition=(int)$genre['edicion_id'];if(isset($items[$edition])&&!in_array($genre['nombre'],array_column($items[$edition]['generos'],'nombre'),true))$items[$edition]['generos'][]=['nombre'=>$genre['nombre'],'color'=>$genre['color']];}
        }
        // Una sola agregación de ejemplares distintos para todos los aportantes visibles.
        $contributors=[];foreach($items as $editionItem)foreach($editionItem['copias'] as $cp)$contributors[]=(int)$cp['propietario_id'];
        $levelCounts=reader_shared_counts($pdo,$contributors);
        foreach($items as &$editionItem)foreach($editionItem['copias'] as &$cp)$cp['lector']=reader_level($levelCounts[(int)$cp['propietario_id']]??0);
        unset($editionItem,$cp);
        $ordered=[];foreach($ids as $edition){if(isset($items[$edition]))$ordered[]=$items[$edition];}
        json_out(['ok'=>true,'items'=>$ordered,'total'=>$total,'page'=>$page,'pages'=>$pages]);
    }
    fail('Operación de comunidades no disponible.',404);
}
