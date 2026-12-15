<?php
declare(strict_types=1);
/** Opcional para despliegues por CLI: ejecutar SOLO al terminar de validar producción.
 * php tools/enviar_boletin_despliegue.php --confirmar
 * Mantiene exactamente la misma idempotencia y exclusiones que el panel web.
 */
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
if(!in_array('--confirmar',$argv,true)){
    fwrite(STDERR,"Este script envía correos reales. Requiere --confirmar tras validar el despliegue.\n");exit(2);
}
require dirname(__DIR__).'/src/bootstrap.php';
require dirname(__DIR__).'/src/registration.php';
require dirname(__DIR__).'/src/newsletter.php';
try{
    $total=0;
    do {
        $result=newsletter_dispatch(db());
        $total+=(int)$result['sent_now'];
        echo 'Versión '.$result['version'].': lote enviados='.$result['sent_now'].', pendientes='.$result['pending'].', errores='.$result['failed']."\n";
        if($result['pending']>0 && $result['sent_now']===0 && $result['failed_now']===0)break;
    }while($result['pending']>0);
    echo "Enviados en esta ejecución: {$total}.\n";
}catch(Throwable $e){fwrite(STDERR,'No se pudo completar el boletín: '.$e->getMessage()."\n");exit(1);}
