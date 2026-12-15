# คู่มือคนที่ 3: สไลด์ 13–18

ชุดอ่านโค้ดและซ้อมนำเสนอ FixFlow KKU ตรวจจากซอร์สจริงเมื่อ 6 ตุลาคม 2569

## คนที่ 3 สไลด์ 13–18

### ลำดับพูดและโค้ดประกอบ

| สไลด์ | เนื้อหา | เปิดโค้ด |
|---|---|---|
| 13 | แก้ไข/ลบรายการ 6.8–6.9 | [ตรวจเจ้าของและสถานะ](C:/dbwebsec-lab/fixflow-kku/app/core.php:106), [บันทึกและ soft delete](C:/dbwebsec-lab/fixflow-kku/app/actions.php:58) |
| 14 | รูปแนบ/เปลี่ยนสถานะ 6.10–6.11 | [attachment endpoint](C:/dbwebsec-lab/fixflow-kku/public/attachment.php:5), [สถานะ](C:/dbwebsec-lab/fixflow-kku/app/actions.php:67) |
| 15 | สถานที่/อุปกรณ์/Security Log 6.12–6.14 | [หน้า Admin](C:/dbwebsec-lab/fixflow-kku/app/pages.php:92), [บันทึกทะเบียน](C:/dbwebsec-lab/fixflow-kku/app/actions.php:119), [หน้า Log](C:/dbwebsec-lab/fixflow-kku/app/pages.php:105) |
| 16 | ตัวอย่างปฏิเสธสิทธิ์/หน้าข้อผิดพลาด | [error handler](C:/dbwebsec-lab/fixflow-kku/public/index.php:29) |
| 17 | ภาพรวม Security | เชื่อม helper ตรวจ input, SQL, output, สิทธิ์, CSRF และ Session |
| 18 | Authentication/Authorization/Session | [Login](C:/dbwebsec-lab/fixflow-kku/app/actions.php:35), [Session](C:/dbwebsec-lab/fixflow-kku/app/core.php:92) |

### โค้ด A ตรวจเจ้าของที่ Server

จาก Lab 10–11 เรื่องแก้ไข/ลบข้อมูลของตนเอง นำมาเพิ่มกฎสถานะงานของ FixFlow

**แหล่งโค้ด:** [app/core.php](C:/dbwebsec-lab/fixflow-kku/app/core.php:106) · บรรทัด 106–113

```php
function request_record(int $id,bool $lock=false,bool $modify=false): array {
    require_user();
    $r=one('SELECT r.*,u.display_name,u.email FROM repair_requests r JOIN users u ON u.user_id=r.user_id WHERE r.request_id=?'.($lock?' FOR UPDATE':''),[$id]);
    if (!$r || $r['deleted_at']) { throw new HttpError(404,'ไม่พบรายการแจ้งซ่อม'); }
    if (!is_admin() && (int)$r['user_id'] !== (int)$GLOBALS['user']['user_id']) { deny(); }
    if ($modify && ((int)$r['user_id'] !== (int)$GLOBALS['user']['user_id'] || $r['status']!=='pending')) { deny('แก้ไขหรือลบได้เฉพาะงานของคุณที่ยังรอตรวจสอบ'); }
    return $r;
}
```

**อธิบายฟังก์ชัน:** `request_record($id,$lock,$modify)` อ่านงานแล้วตรวจสิทธิ์; `one()` อ่านหนึ่งแถวแบบ Prepared Statement; `require_user()` บังคับ Login; `deny()` บันทึกเหตุการณ์และส่ง 403 ค่า `$lock=true` เพิ่ม `FOR UPDATE` ใช้ตอนอยู่ใน transaction ส่วน `$modify=true` บังคับว่าเป็นงานตนเองและยัง pending

Admin อ่านงานของทุกคนได้ แต่ไม่ได้รับสิทธิ์แก้รายละเอียดหรือลบงานของคนอื่นผ่านฟังก์ชันนี้ Admin ใช้ action เปลี่ยนสถานะโดยเฉพาะ ถ้าไม่พบงานหรือถูก soft delete ตอบ 404

**บทพูด:** “การเปลี่ยน ID ไม่ทำให้เป็นเจ้าของงานครับ Server อ่าน user_id ของงานมาเทียบกับผู้ใช้ที่ Login แล้ว และตรวจ pending อีกครั้งตอนแก้ไขหรือลบ จึงไม่ได้เชื่อค่าของผู้ใช้จาก URL หรือฟอร์ม”

### โค้ด B ลบแบบเก็บประวัติ

แนวคิด UPDATE/DELETE จาก Lab 5; FixFlow เลือก UPDATE สำหรับลบงานเพื่อรักษาประวัติ

**แหล่งโค้ด:** [app/actions.php](C:/dbwebsec-lab/fixflow-kku/app/actions.php:58) · บรรทัด 58–65

```php
        $id=$action==='request_create'?0:integer($_POST['request_id'] ?? null);
        if ($id) {
            $r=request_record($id,true,in_array($action,['request_update','request_delete'],true));
            if (integer($_POST['version'] ?? null)!==(int)$r['version']) { throw new HttpError(409,'รายการนี้เพิ่งถูกแก้ไข กรุณาโหลดหน้าใหม่ก่อนบันทึก'); }
        }
        if ($action==='request_delete') {
            query('UPDATE repair_requests SET deleted_at=NOW(),version=version+1 WHERE request_id=?',[$id]);
            audit('request_deleted','ผู้แจ้งลบรายการ',$id);
```

**อธิบาย:** `integer()` ตรวจ ID/version เป็นจำนวนเต็มบวก; `request_record(...,true,...)` อ่านพร้อมล็อกแถว; version ไม่ตรงตอบ 409; `UPDATE ... deleted_at=NOW()` ซ่อนงานโดยไม่ลบแถว; `audit('request_deleted',...)` เก็บผู้ดำเนินการ หน้า Dashboard/รายการมีเงื่อนไข `deleted_at IS NULL`

Dialog ยืนยันที่ [app.js](C:/dbwebsec-lab/fixflow-kku/public/assets/app.js:63) ใช้ `showModal()` เพื่อช่วยไม่ให้กดพลาด การยืนยันใน Browser ไม่ใช่การตรวจสิทธิ์หรือ CSRF

### โค้ด C รูปเปิดผ่าน endpoint ที่ตรวจสิทธิ์

แนวคิดจาก Lab 12 `require_login()` → ตรวจเจ้าของ → `header()` → `readfile()`

**แหล่งโค้ด:** [public/attachment.php](C:/dbwebsec-lab/fixflow-kku/public/attachment.php:5) · บรรทัด 5–16

```php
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
```

**อธิบายฟังก์ชัน:** `bootstrap()` เปิด Session/ตั้งค่า; `require_user()` ตรวจ Login; `integer()` ตรวจ attachment ID; `request_record()` ตรวจสิทธิ์งานที่รูปอ้างถึง; `is_file()` ตรวจว่ามีไฟล์; `session_write_close()` ปิดการเขียน Session เพื่อไม่ค้างล็อกระหว่างส่งไฟล์; `header()` บอก MIME/ขนาด/การแสดง inline; `readfile()` ส่ง bytes หลังผ่านสิทธิ์แล้ว

ผู้ใช้เปิด `/attachment.php?id=...` ไม่ส่ง path ของไฟล์โดยตรง รูปอยู่ใน `uploads_fixflow/` บนเครื่อง ซึ่ง mount เป็น `/var/www/storage/uploads` นอกรากเว็บ `public/` ชื่อสุ่มช่วยหลีกเลี่ยงชื่อชน แต่ตัวป้องกันการอ่านรูปของผู้อื่นคือการตรวจสิทธิ์

**บทพูด:** “ถึงรู้ ID ของรูป Server ก็ตรวจงานเจ้าของรูปก่อนส่ง bytes ครับ ผู้แจ้งและ Admin เปิดได้ ส่วนคนอื่นถูกปฏิเสธ รูปไม่ได้อยู่ในโฟลเดอร์ที่เปิดผ่าน URL โดยตรง”

### หน้าจอ Admin และ Error Handling

หน้า locations/equipment/logs ผ่าน `require_admin()` ใน [index.php](C:/dbwebsec-lab/fixflow-kku/public/index.php:20) การบันทึกทะเบียนก็ตรวจซ้ำใน `handle_catalog_action()` ข้อมูลสถานที่/อุปกรณ์ใช้ปิดใช้งานแทนลบเพื่อไม่ทำลายงานเก่า สถานะอุปกรณ์กับสถานะงานเป็นคนละฟิลด์

แนวคิด Lab 9: ให้ผู้ใช้เห็นข้อความที่เข้าใจได้ และเก็บรายละเอียดข้อผิดพลาดภายใน

**แหล่งโค้ด:** [public/index.php](C:/dbwebsec-lab/fixflow-kku/public/index.php:29) · บรรทัด 29–36

```php
} catch (Throwable $e) {
    ob_clean();
    $rendered=false;
    $status=$e instanceof HttpError?$e->status:500;
    if(!headers_sent()) { http_response_code($status); }
    if(!($e instanceof HttpError)) { error_log('FixFlow error: '.$e->getMessage()); }
    if(!$rendered) { page_start('ไม่สามารถดำเนินการได้','error'); }
    error_box($e instanceof HttpError?$e->getMessage():'ระบบไม่สามารถดำเนินการได้ในขณะนี้ กรุณาลองใหม่ภายหลัง');
```

**อธิบายฟังก์ชัน:** `try/catch` รับ exception; `HttpError` เป็น class ของระบบพร้อม status/message ที่ตั้งใจให้ผู้ใช้เห็น; `http_response_code()` กำหนดสถานะ HTTP; `error_log()` เก็บ unexpected error ที่ Server; `ob_clean()` ล้าง output ที่อาจแสดงไปบางส่วน; `error_box()` แสดงข้อความโดย encode ภายใน ข้อผิดพลาดทั่วไปแสดงข้อความกลาง ไม่ echo SQL exception หรือ stack trace

ภาพหน้า error ไม่ใช่หลักฐานของ HTTP status โดยตัวมันเอง ถ้าสาธิตให้เปิด Network ดู 403/404/422 ตามกรณี

### โค้ด D Login และ Session

Lab 6 สอน hash/verify; Lab 7 สอน cookie, Session ID และเวลาใช้งาน

**แหล่งโค้ด:** [app/actions.php](C:/dbwebsec-lab/fixflow-kku/app/actions.php:35) · บรรทัด 35–44

```php
            $u=one('SELECT * FROM users WHERE username=?',[$username]);
            $hash=$u['password_hash'] ?? '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
            if (!password_verify($password,$hash) || !$u) {
                audit('login_failed','ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง',null,null,$username);
                if ((int)$failed['n']+1>=5) { audit('login_locked','ระงับการลองเข้าสู่ระบบ 5 นาที',null,null,$username); }
                throw new HttpError(422,'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง');
            }
            audit('login_success','เข้าสู่ระบบสำเร็จ',null,(int)$u['user_id'],$username);
            session_regenerate_id(true);
            $_SESSION=['user_id'=>(int)$u['user_id'],'login_at'=>time(),'last_activity'=>time(),'csrf_token'=>bin2hex(random_bytes(32))];
```

**อธิบายฟังก์ชัน:** `password_verify($password,$hash)` คืน true เมื่อรหัสผ่านตรงกับ hash ไม่ใช่การถอดรหัส; `session_regenerate_id(true)` เปลี่ยน Session ID หลัง Login และลบข้อมูล ID เก่า; `time()` บันทึกเวลา Login/ใช้งานล่าสุด; `random_bytes(32)` สร้างข้อมูลสุ่มเพื่อทำ CSRF token ใหม่ ค่า hash สำรองเมื่อไม่พบผู้ใช้ช่วยให้มีขั้นตอน verify แต่ไม่ควรอ้างว่าเวลาตอบเท่ากันทุกกรณี

**แหล่งโค้ด:** [app/core.php](C:/dbwebsec-lab/fixflow-kku/app/core.php:92) · บรรทัด 92–94

```php
    session_name('FIXFLOWSESSID');
    session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>getenv('COOKIE_SECURE')==='1' || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off'),'httponly'=>true,'samesite'=>'Lax']);
    session_start();
```

**อธิบายฟังก์ชัน:** `session_name()` ตั้งชื่อ cookie; `session_set_cookie_params()` ตั้ง HttpOnly, SameSite=Lax และ Secure เมื่อใช้ HTTPS/ตั้ง configuration; `session_start()` อ่านหรือเริ่ม Session ส่วน `session.use_strict_mode=1` กำหนดใน [php.ini](C:/dbwebsec-lab/fixflow-kku/docker/php.ini:9)

HttpOnly ลดการเข้าถึง cookie จาก JavaScript; SameSite=Lax จำกัดการส่ง cookie ในบางคำขอข้ามไซต์ แต่ยังต้องมี CSRF token; Secure ส่ง cookie ผ่าน HTTPS เท่านั้น จึงไม่ได้เปิดตายตัวสำหรับ localhost HTTP

**บทพูด:** “Authentication ใช้ verify รหัสผ่าน ส่วน Authorization ใช้ Role และเจ้าของงาน หลัง Login จะเปลี่ยน Session ID และกำหนดอายุ Session โดยคนที่ 5 จะสาธิต timeout และ logout ให้เห็นครับ”

**คำถามที่ต้องตอบได้:** `htmlspecialchars()` ป้องกัน XSS ขณะแสดงผล ไม่ได้ตรวจเจ้าของงาน; CSRF token ไม่ใช่ Role และไม่ทดแทนการตรวจ owner; การมี Session ไม่ได้แปลว่ามีสิทธิ์อ่านงานทุกคน

**ส่งต่อ:** “ต่อไปจะเปิด Prepared Statement, Output Encoding และสิทธิ์ฐานข้อมูล พร้อมสาธิต SQLi และ XSS ครับ”

---

อ่านข้อแก้ไขและแหล่งอ้างอิงร่วมใน `SHARED_NOTES.md` ก่อนซ้อม ดูภาพแต่ละหน้าจาก FixFlow_KKU.pdf ของกลุ่ม ตัวอย่างโค้ดเป็นช่วงจากฟังก์ชันจริง ไม่ใช่ไฟล์ที่นำไปรันเดี่ยว ๆ ได้
