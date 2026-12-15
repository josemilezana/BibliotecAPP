<?php
declare(strict_types=1);
/** Los niveles dependen de ejemplares FÍSICOS únicos actualmente compartidos. */
function reader_level(int $shared): array {
    $shared=max(0,$shared);
    $level=min(20,intdiv($shared,50));
    $names=[
      'Lector curioso','Pasapáginas','Cazahistorias','Explorador de letras',
      'Guardalibros','Trotabibliotecas','Tejedor de relatos','Narrador incansable',
      'Coleccionista de mundos','Cartógrafo de novelas','Custodio de estantes',
      'Cronista de papel','Guardián de historias','Maestro de capítulos',
      'Bibliotecario aventurero','Sabio entre páginas','Alquimista de libros',
      'Maestro de bibliotecas','Gran cronista','Ilustrado','Erudito'
    ];
    return ['nivel'=>$level,'nombre'=>$names[$level], 'compartidos'=>$shared,
        'siguiente'=>($level===20?null:($level+1)*50),
        'faltan'=>($level===20?0:($level+1)*50-$shared)];
}
/** Una edición puede aparecer varias veces, pero el ejemplar único cuenta una sola vez aunque aparezca en varios listados. */
function reader_shared_counts(PDO $pdo,array $ids): array {
    $ids=array_values(array_unique(array_filter(array_map('intval',$ids),static fn($id)=>$id>0)));
    if(!$ids)return [];
    $p=implode(',',array_fill(0,count($ids),'?'));
    $sql='SELECT e.propietario_usuario_id AS usuario_id,COUNT(DISTINCT e.id) AS total FROM ejemplares e'
      .' JOIN bibliotecas b ON b.id=e.biblioteca_id AND b.eliminado_en IS NULL AND b.propietario_id=e.propietario_usuario_id'
      .' JOIN usuarios u ON u.id=e.propietario_usuario_id AND u.bloqueado_en IS NULL AND u.eliminado_en IS NULL AND u.email_verificado_en IS NOT NULL'
      .' WHERE e.eliminado_en IS NULL AND e.compartido_global=1 AND e.propietario_usuario_id IN ('.$p.') GROUP BY e.propietario_usuario_id';
    $st=$pdo->prepare($sql);$st->execute($ids);
    $out=[];foreach($st->fetchAll() as $row)$out[(int)$row['usuario_id']]=(int)$row['total'];
    return $out;
}
