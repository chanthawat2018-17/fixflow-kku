<?php
declare(strict_types=1);
function prepare_uploads(): array {
    if (!isset($_FILES['photos'])) { return []; }
    $f=$_FILES['photos'];
    if (!is_array($f['name'] ?? null) || count($f['name'])>5) { throw new HttpError(422,'แนบรูปได้สูงสุด 5 รูป'); }
    $prepared=[];
    try {
        foreach ($f['name'] as $i=>$name) {
            $error=$f['error'][$i] ?? UPLOAD_ERR_NO_FILE;
            if ($error===UPLOAD_ERR_NO_FILE) { continue; }
            if (!is_string($name) || $error!==UPLOAD_ERR_OK || ($f['size'][$i] ?? 0)>5*1024*1024) { throw new HttpError(422,'อัปโหลดไม่สำเร็จ รูปแต่ละไฟล์ต้องไม่เกิน 5 MB'); }
            $tmp=$f['tmp_name'][$i] ?? '';
            if (!is_string($tmp) || !is_uploaded_file($tmp)) { throw new HttpError(422,'ไฟล์อัปโหลดไม่ถูกต้อง'); }
            $mime=(new finfo(FILEINFO_MIME_TYPE))->file($tmp);
            $extensions=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
            $info=@getimagesize($tmp);
            if (!isset($extensions[$mime]) || !$info || $info['mime']!==$mime || $info[0]*$info[1]>12000000) { throw new HttpError(422,'รับเฉพาะภาพ JPEG, PNG หรือ WebP ขนาดไม่เกิน 12 ล้านพิกเซล'); }
            $image=@imagecreatefromstring(file_get_contents($tmp));
            if (!$image) { throw new HttpError(422,'ไฟล์นี้ไม่ใช่รูปภาพที่สมบูรณ์'); }
            $stored=bin2hex(random_bytes(24)).'.'.$extensions[$mime];
            $target=UPLOAD_DIR.'/'.$stored;
            imagesavealpha($image,true);
            $ok=match($mime) { 'image/jpeg'=>imagejpeg($image,$target,88), 'image/png'=>imagepng($image,$target,7), 'image/webp'=>imagewebp($image,$target,88) };
            imagedestroy($image);
            if (!$ok || filesize($target)>5*1024*1024) { @unlink($target); throw new HttpError(422,'ไม่สามารถจัดเก็บรูปนี้ได้ กรุณาลดขนาดรูป'); }
            $prepared[]=['stored_name'=>$stored,'original_name'=>mb_substr(basename(str_replace('\\','/',$name)),0,255),'mime_type'=>$mime,'file_size'=>filesize($target)];
        }
    } catch (Throwable $e) { cleanup_uploads($prepared); throw $e; }
    return $prepared;
}
function cleanup_uploads(array $files): void { foreach ($files as $f) { @unlink(UPLOAD_DIR.'/'.$f['stored_name']); } }
function save_uploads(int $id,array $files): void {
    foreach ($files as $f) { query('INSERT INTO attachments (request_id,original_name,stored_name,mime_type,file_size) VALUES (?,?,?,?,?)',[$id,$f['original_name'],$f['stored_name'],$f['mime_type'],$f['file_size']]); }
}
