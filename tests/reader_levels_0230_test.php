<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/reader_levels.php';
foreach ([[0,0,'Lector curioso',50],[49,0,'Lector curioso',50],[50,1,'Pasapáginas',100],[499,9,'Cartógrafo de novelas',500],[999,19,'Ilustrado',1000],[1000,20,'Erudito',null],[1200,20,'Erudito',null]] as [$copies,$level,$name,$next]){
    $actual=reader_level($copies);
    if($actual['nivel']!==$level || $actual['nombre']!==$name || $actual['siguiente']!==$next)throw new RuntimeException('Nivel incorrecto para '.$copies);
}
echo "Niveles de lector: OK\n";
