<?php
declare(strict_types=1);
const BIB_GENRES = [
 ['Novela','#387F5A'],['Ensayo','#5273AE'],['Poesía','#9A5AA8'],
 ['Cómic','#C37B33'],['Cuentos','#B67B50'],['Teatro','#9172B5'],
 ['Infantil','#2D94A0'],['Otro','#697781']
];
function fixed_genre_names(): array {return array_column(BIB_GENRES,0);}
function ensure_genres(PDO $pdo,int $libraryId): void {
 $insert=$pdo->prepare('INSERT IGNORE INTO biblioteca_generos (biblioteca_id,nombre,color,es_predeterminado) VALUES (?,?,?,1)');
 foreach(BIB_GENRES as [$name,$color])$insert->execute([$libraryId,$name,$color]);
}
function genre_catalog(PDO $pdo,int $libraryId): array {
 ensure_genres($pdo,$libraryId);
 $marks=implode(',',array_fill(0,count(BIB_GENRES),'?'));
 $st=$pdo->prepare('SELECT id,nombre,color,es_predeterminado FROM biblioteca_generos WHERE biblioteca_id=? AND nombre IN ('.$marks.') ORDER BY FIELD(nombre,'.$marks.')');
 $names=fixed_genre_names();$st->execute(array_merge([$libraryId],$names,$names));return $st->fetchAll();
}
function genre_ids_input(array $a): array {
 $raw=$a['generos']??[];
 if(!is_array($raw)||count($raw)>3)fail('Selecciona un máximo de tres géneros.');
 $ids=[];
 foreach($raw as $v){if(!is_int($v)&&!(is_string($v)&&ctype_digit($v))) fail('Género incorrecto.');
  $id=(int)$v;if($id<=0||in_array($id,$ids,true))fail('Género incorrecto o duplicado.');$ids[]=$id;
 }
 return $ids;
}
function validate_genres(PDO $pdo,int $libId,array $ids): void {
 if (!$ids)return;
 $marks=implode(',',array_fill(0,count($ids),'?'));
 $s=$pdo->prepare('SELECT COUNT(*) FROM biblioteca_generos WHERE biblioteca_id=? AND nombre IN ('.implode(',',array_fill(0,count(BIB_GENRES),'?')).') AND id IN ('.$marks.')');
 $s->execute(array_merge([$libId],fixed_genre_names(),$ids));if((int)$s->fetchColumn()!==count($ids))fail('Alguno de los géneros no pertenece a esta biblioteca.',400);
}
function legacy_first_genre(PDO $pdo,int $libId,array $ids): ?string {
 if (!$ids)return null;
 $s=$pdo->prepare('SELECT nombre FROM biblioteca_generos WHERE biblioteca_id=? AND id=?');
 $s->execute([$libId,$ids[0]]);$name=(string)$s->fetchColumn();
 return ['Novela'=>'novela','Ensayo'=>'ensayo','Poesía'=>'poesia','Cómic'=>'comic'][$name]??'otro';
}
function replace_book_genres(PDO $pdo,int $libId,int $edition,array $ids): void {
 validate_genres($pdo,$libId,$ids);
 $pdo->prepare('DELETE FROM biblioteca_ficha_generos WHERE biblioteca_id=? AND edicion_id=?')->execute([$libId,$edition]);
 $st=$pdo->prepare('INSERT INTO biblioteca_ficha_generos (biblioteca_id,edicion_id,genero_id,posicion) VALUES (?,?,?,?)');
 foreach($ids as $pos=>$id)$st->execute([$libId,$edition,$id,$pos+1]);
}
function personal_rating_value(array $a): ?float {
 if(!array_key_exists('valoracion_personal',$a) || $a['valoracion_personal']==='' || $a['valoracion_personal']===null) return null;
 $s=(string)$a['valoracion_personal'];
 if(!preg_match('/^(?:[1-4](?:\.0|\.5)?|0\.5|5(?:\.0)?)$/',$s))fail('La valoración debe estar entre 0,5 y 5, en pasos de media estrella.');
 return (float)$s;
}
function save_personal_rating(PDO $pdo,int $libId,int $edition,int $user,?float $rating): void {
 if ($rating===null){$pdo->prepare('DELETE FROM valoraciones_usuario WHERE biblioteca_id=? AND edicion_id=? AND usuario_id=?')->execute([$libId,$edition,$user]);return;}
 $pdo->prepare('INSERT INTO valoraciones_usuario (biblioteca_id,edicion_id,usuario_id,puntuacion) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE puntuacion=VALUES(puntuacion)')->execute([$libId,$edition,$user,number_format($rating,1,'.','')]);
 mark_user_copies_read($pdo,$libId,$edition,$user);
}
function create_custom_genre(PDO $pdo,int $libId,string $name,int $limit=60): array {
 fail('Los géneros son ahora una lista fija. Puedes elegir hasta tres de los ocho disponibles.',403);
}
/** v0.2.31: una puntuación implica que el usuario ha leído sus propios ejemplares. */
function mark_user_copies_read(PDO $pdo,int $libId,int $edition,int $user): void {
 $pdo->prepare("UPDATE ejemplares SET estado_lectura='leido' WHERE biblioteca_id=? AND edicion_id=? AND propietario_usuario_id=? AND eliminado_en IS NULL AND estado_lectura<>'leido'")
    ->execute([$libId,$edition,$user]);
}
function user_has_rating(PDO $pdo,int $libId,int $edition,int $user): bool {
 $s=$pdo->prepare('SELECT 1 FROM valoraciones_usuario WHERE biblioteca_id=? AND edicion_id=? AND usuario_id=? LIMIT 1');
 $s->execute([$libId,$edition,$user]);return (bool)$s->fetchColumn();
}
