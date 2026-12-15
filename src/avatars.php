<?php
declare(strict_types=1);
/** Persistencia fuera del document root: en producción se aloja junto a src/ fuera del directorio público. */
function avatar_dir(): string {
    global $config;
    return rtrim((string)($config['avatar_storage_dir'] ?? (dirname(__DIR__).'/private/avatars')),'/');
}
function avatar_filename_valid($s): bool {return is_string($s)&&preg_match('/^[a-f0-9]{32}\.jpg$/D',$s)===1;}
/** EXIF: los teléfonos pueden guardar JPEG verticales con los píxeles girados.
 * Se aplica la orientación ANTES del recorte y se elimina al generar el JPEG final.
 */
function avatar_jpeg_orientation(string $path): int {
    if (function_exists('exif_read_data')) {
        $exif=@exif_read_data($path, 'IFD0', true, false);
        $val=is_array($exif)?($exif['IFD0']['Orientation']??$exif['Orientation']??null):null;
        if(is_numeric($val)&&$val>=1&&$val<=8)return (int)$val;
    }
    // Alternativa pequeña por si EXIF no está habilitado en el alojamiento.
    $f=@fopen($path,'rb');if(!$f)return 1;
    try {
        if(fread($f,2)!=="\xFF\xD8")return 1;
        for($i=0;$i<32;$i++){
            $start=fread($f,2);if(strlen($start)!==2||ord($start[0])!==255)break;
            $marker=ord($start[1]);if($marker===217||$marker===218)break;
            $len=unpack('n',fread($f,2))[1]??0;
            if($len<2||$len>65535)break;
            $body=fread($f,$len-2);
            if($marker!==225||substr($body,0,6)!=="Exif\0\0")continue;
            $tiff=substr($body,6);if(strlen($tiff)<8)return 1;
            $byteOrder=substr($tiff,0,2);if(!in_array($byteOrder,['II','MM'],true))return 1;
            $le=$byteOrder==='II';
            $short=static function(string $bytes,int $at)use($le): int {
                if($at<0||$at+2>strlen($bytes))return 0;
                return unpack($le?'v':'n',substr($bytes,$at,2))[1];
            };
            $long=static function(string $bytes,int $at)use($le): int {
                if($at<0||$at+4>strlen($bytes))return 0;
                return unpack($le?'V':'N',substr($bytes,$at,4))[1];
            };
            $off=$long($tiff,4);if($off<8||$off+2>strlen($tiff))return 1;
            $count=min(256,$short($tiff,$off));
            for($j=0;$j<$count;$j++){
                $at=$off+2+$j*12;if($at+12>strlen($tiff))break;
                if($short($tiff,$at)===0x0112 && $short($tiff,$at+2)===3){
                    $orientation=$short($tiff,$at+8);
                    return ($orientation>=1&&$orientation<=8)?$orientation:1;
                }
            }
            return 1;
        }
    } finally {fclose($f);}
    return 1;
}
function avatar_apply_orientation(\GdImage $src,int $orientation): \GdImage {
    if(in_array($orientation,[2,4,5,7],true))imageflip($src,$orientation===4?IMG_FLIP_VERTICAL:IMG_FLIP_HORIZONTAL);
    $degrees=match($orientation){3=>180,5,8=>90,6,7=>270,default=>0};
    if($degrees){$rotated=imagerotate($src,$degrees,0);if($rotated!==false){imagedestroy($src);return $rotated;}}
    return $src;
}
function avatar_upload(PDO $pdo,int $user,array $upload): void {
    if(($upload['error']??UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_INI_SIZE || ($upload['error']??UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_FORM_SIZE)fail('El avatar no puede superar 10 MB.',413);
    if(($upload['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK || !isset($upload['tmp_name']) || !is_uploaded_file($upload['tmp_name']))fail('No se ha recibido correctamente la imagen.');
    $size=(int)($upload['size']??0);
    if($size<1 || $size>10485760)fail('El avatar no puede superar 10 MB.',413);
    $info=@getimagesize($upload['tmp_name']);
    if(!$info || !in_array($info[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG,IMAGETYPE_WEBP],true) || $info[0]<1 || $info[1]<1 || $info[0]>6500 || $info[1]>6500 || ($info[0]*$info[1])>16000000)fail('Utiliza una imagen JPEG, PNG o WebP válida (máximo 10 MB).');
    if(!function_exists('imagecreatetruecolor')||!function_exists('imagecreatefromstring'))fail('Se requiere la extensión GD de PHP para procesar avatares.',503);
    $bytes=file_get_contents($upload['tmp_name']);$src=$bytes!==false?@imagecreatefromstring($bytes):false;
    if(!$src)fail('No se pudo procesar la imagen.');
    if($info[2]===IMAGETYPE_JPEG){$src=avatar_apply_orientation($src,avatar_jpeg_orientation($upload['tmp_name']));}
    $dim=256;$dst=imagecreatetruecolor($dim,$dim);
    $white=imagecolorallocate($dst,255,255,255);imagefill($dst,0,0,$white);
    // Recorte cuadrado centrado igual al marco circular mostrado por la cámara.
    $w=imagesx($src);$h=imagesy($src);$side=min($w,$h);
    imagecopyresampled($dst,$src,0,0,(int)(($w-$side)/2),(int)(($h-$side)/2),$dim,$dim,$side,$side);
    imagedestroy($src);
    $dir=avatar_dir();if(!is_dir($dir)&&!@mkdir($dir,0700,true)) {imagedestroy($dst);fail('No se pudo preparar el almacenamiento privado de avatares.',503);}
    $filename=bin2hex(random_bytes(16)).'.jpg';$path=$dir.'/'.$filename;
    $saved=@imagejpeg($dst,$path,85);imagedestroy($dst);
    if(!$saved)fail('No se pudo guardar la imagen en el directorio privado.',503);
    @chmod($path,0600);
    try {
        $pdo->beginTransaction();
        $s=$pdo->prepare('SELECT avatar_archivo FROM usuarios WHERE id=? AND eliminado_en IS NULL FOR UPDATE');$s->execute([$user]);$old=$s->fetchColumn();
        $pdo->prepare('UPDATE usuarios SET avatar_archivo=? WHERE id=? AND eliminado_en IS NULL')->execute([$filename,$user]);
        $pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();@unlink($path);throw $e;}
    if(avatar_filename_valid($old)&&$old!==$filename)@unlink($dir.'/'.$old);
}
function avatar_remove(PDO $pdo,int $user): void {
    $pdo->beginTransaction();try{
      $s=$pdo->prepare('SELECT avatar_archivo FROM usuarios WHERE id=? FOR UPDATE');$s->execute([$user]);$old=$s->fetchColumn();
      $pdo->prepare('UPDATE usuarios SET avatar_archivo=NULL WHERE id=?')->execute([$user]);$pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
    if(avatar_filename_valid($old))@unlink(avatar_dir().'/'.$old);
}
