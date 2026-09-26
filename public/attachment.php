<?php
declare(strict_types=1);
require __DIR__.'/../app/core.php';
try {
    bootstrap(); require_user();
    if ($_SERVER['REQUEST_METHOD']!=='GET') { header('Allow: GET'); throw new HttpError(405,'Method not allowed'); }
    $a=one('SELECT * FROM attachments WHERE attachment_id=?',[integer($_GET['id'] ?? null)]);
    if (!$a) { throw new HttpError(404,'ไม่พบรูปภาพ'); }
    request_record((int)$a['request_id']);
    $path=UPLOAD_DIR.'/'.$a['stored_name'];
    if (!is_file($path)) { throw new HttpError(404,'ไม่พบรูปภาพ'); }
    session_write_close();
    header('Content-Type: '.$a['mime_type']);
    header('Content-Length: '.filesize($path));
    header('Content-Disposition: inline; filename="'.$a['stored_name'].'"');
    readfile($path);
} catch(Throwable $e) {
    http_response_code($e instanceof HttpError?$e->status:500);
    header('Content-Type: text/plain; charset=utf-8');
    if(!($e instanceof HttpError)) { error_log('Attachment error: '.$e->getMessage()); }
    echo $e instanceof HttpError?$e->getMessage():'ไม่สามารถเปิดรูปภาพได้';
}
