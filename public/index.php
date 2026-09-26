<?php
declare(strict_types=1);
ob_start();
require __DIR__.'/../app/core.php';
require __DIR__.'/../app/layout.php';
require __DIR__.'/../app/actions.php';
$rendered=false;
try {
    bootstrap();
    $page=get_value('page',$GLOBALS['user']?'dashboard':'login');
    $pages=['login'=>'เข้าสู่ระบบ','register'=>'สมัครสมาชิก','dashboard'=>'ภาพรวม','requests'=>'รายการแจ้งซ่อม','new'=>'แจ้งซ่อมใหม่','request'=>'รายละเอียดแจ้งซ่อม','edit'=>'แก้ไขรายการ','equipment'=>'จัดการอุปกรณ์','locations'=>'จัดการสถานที่','logs'=>'Security Log'];
    if (!isset($pages[$page])) { throw new HttpError(404,'ไม่พบหน้าที่ต้องการ'); }
    if (!in_array($_SERVER['REQUEST_METHOD'],['GET','POST'],true)) { header('Allow: GET, POST'); throw new HttpError(405,'ไม่รองรับวิธีส่งคำขอนี้'); }
    $error=null;
    if ($_SERVER['REQUEST_METHOD']==='POST') {
        try { handle_action(); } catch(HttpError $e) { http_response_code($e->status); $error=$e->getMessage(); }
    }
    if (!in_array($page,['login','register'])) { require_user(); }
    elseif ($GLOBALS['user']) { redirect('dashboard'); }
    if (in_array($page,['equipment','locations','logs'])) { require_admin(); }
    // Resolve private records before any page output, including on failed POSTs.
    $record=null;
    if (in_array($page,['request','edit'])) { $record=request_record(integer($_GET['id'] ?? null),false,$page==='edit'); }
    require __DIR__.'/../app/pages.php';
    page_start($pages[$page],$page); $rendered=true;
    if($error) { error_box($error); }
    render_page($page,$record);
    page_end();
} catch (Throwable $e) {
    ob_clean();
    $rendered=false;
    $status=$e instanceof HttpError?$e->status:500;
    if(!headers_sent()) { http_response_code($status); }
    if(!($e instanceof HttpError)) { error_log('FixFlow error: '.$e->getMessage()); }
    if(!$rendered) { page_start('ไม่สามารถดำเนินการได้','error'); }
    error_box($e instanceof HttpError?$e->getMessage():'ระบบไม่สามารถดำเนินการได้ในขณะนี้ กรุณาลองใหม่ภายหลัง');
    echo '<div class="error-page"><span class="error-code">'.h($status).'</span><h1>ขออภัย ไม่สามารถเปิดหน้านี้ได้</h1><p>ตรวจสอบรายการหรือกลับไปยังหน้าหลักของคุณ</p><a class="button" href="'.h(url(($GLOBALS['user']??null)?'dashboard':'login')).'">กลับหน้าหลัก</a></div>';
    page_end();
}
ob_end_flush();
