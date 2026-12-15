<?php
declare(strict_types=1);
class UploadValidationError extends HttpError {
    public function __construct(string $message,public string $reason) { parent::__construct(422,$message); }
}
function prepare_uploads(): array {
    if (!isset($_FILES['photos'])) { return []; }
    $f=$_FILES['photos'];
    if (!is_array($f['name'] ?? null) || count($f['name'])>5) { throw new UploadValidationError('แนบรูปได้สูงสุด 5 รูป','file_count'); }
    $prepared=[];
    try {
        foreach ($f['name'] as $i=>$name) {
            $error=$f['error'][$i] ?? UPLOAD_ERR_NO_FILE;
            if ($error===UPLOAD_ERR_NO_FILE) { continue; }
            if (!is_string($name) || $error!==UPLOAD_ERR_OK || ($f['size'][$i] ?? 0)>5*1024*1024) { throw new UploadValidationError('อัปโหลดไม่สำเร็จ รูปแต่ละไฟล์ต้องไม่เกิน 5 MB','upload_size_or_error'); }
            $original=basename(str_replace('\\','/',$name));
            $extension=strtolower(pathinfo($original,PATHINFO_EXTENSION));
            if (!in_array($extension,['jpg','jpeg','png','webp'],true) || preg_match('/(?:^|\.)(?:php\d*|phtml|pht|phar)(?:\.|$)/i',$original)) { throw new UploadValidationError('ชื่อไฟล์ต้องเป็น JPG, JPEG, PNG หรือ WebP และไม่มีนามสกุล PHP ซ้อน','filename_extension'); }
            $tmp=$f['tmp_name'][$i] ?? '';
            if (!is_string($tmp) || !is_uploaded_file($tmp)) { throw new UploadValidationError('ไฟล์อัปโหลดไม่ถูกต้อง','upload_source'); }
            $bytes=file_get_contents($tmp);
            if ($bytes===false) { throw new UploadValidationError('ไม่สามารถอ่านไฟล์อัปโหลดได้','unreadable_file'); }
            if (preg_match('/<\?(?:php\b|=)/i',$bytes)) { throw new UploadValidationError('ไม่รับไฟล์ที่มีโค้ด PHP แม้เปลี่ยนนามสกุลเป็นรูปภาพ','php_content'); }
            $mime=(new finfo(FILEINFO_MIME_TYPE))->file($tmp);
            $extensions=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
            $info=@getimagesize($tmp);
            if (!isset($extensions[$mime]) || !$info || $info['mime']!==$mime || $info[0]*$info[1]>12000000) { throw new UploadValidationError('รับเฉพาะภาพ JPEG, PNG หรือ WebP ขนาดไม่เกิน 12 ล้านพิกเซล','image_type_or_dimensions'); }
            $image=@imagecreatefromstring($bytes);
            if (!$image) { throw new UploadValidationError('ไฟล์นี้ไม่ใช่รูปภาพที่สมบูรณ์','image_decode'); }
            $stored=bin2hex(random_bytes(24)).'.'.$extensions[$mime];
            $target=UPLOAD_DIR.'/'.$stored;
            imagesavealpha($image,true);
            $ok=match($mime) { 'image/jpeg'=>imagejpeg($image,$target,88), 'image/png'=>imagepng($image,$target,7), 'image/webp'=>imagewebp($image,$target,88) };
            imagedestroy($image);
            if (!$ok || filesize($target)>5*1024*1024) { @unlink($target); throw new UploadValidationError('ไม่สามารถจัดเก็บรูปนี้ได้ กรุณาลดขนาดรูป','image_storage'); }
            $prepared[]=['stored_name'=>$stored,'original_name'=>mb_substr($original,0,255),'mime_type'=>$mime,'file_size'=>filesize($target)];
        }
    } catch (Throwable $e) { cleanup_uploads($prepared); throw $e; }
    return $prepared;
}
function cleanup_uploads(array $files): void { foreach ($files as $f) { @unlink(UPLOAD_DIR.'/'.$f['stored_name']); } }
function save_uploads(int $id,array $files): void {
    foreach ($files as $f) { query('INSERT INTO attachments (request_id,original_name,stored_name,mime_type,file_size) VALUES (?,?,?,?,?)',[$id,$f['original_name'],$f['stored_name'],$f['mime_type'],$f['file_size']]); }
}
