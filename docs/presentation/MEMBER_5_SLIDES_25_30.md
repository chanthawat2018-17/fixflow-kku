# คู่มือคนที่ 5: สไลด์ 25–30

ชุดอ่านโค้ดและซ้อมนำเสนอ FixFlow KKU ตรวจจากซอร์สจริงเมื่อ 6 ตุลาคม 2569

## คนที่ 5 สไลด์ 25–30

### ลำดับพูดและโค้ดประกอบ

| สไลด์ | สาธิต | โค้ดที่ใช้ตอบว่าทำไมป้องกันได้ |
|---|---|---|
| 25 | CSRF token หาย/ผิด | [verify_csrf](C:/dbwebsec-lab/fixflow-kku/app/core.php:75), [ตรวจทุก action](C:/dbwebsec-lab/fixflow-kku/app/actions.php:6) |
| 26 | เปลี่ยน ID งาน/รูปของผู้อื่น | [request_record](C:/dbwebsec-lab/fixflow-kku/app/core.php:106), [รูปเรียกตรวจงาน](C:/dbwebsec-lab/fixflow-kku/public/attachment.php:9) |
| 27 | ส่งฟอร์มเก่าหลัง Admin รับงาน | [lock/version](C:/dbwebsec-lab/fixflow-kku/app/actions.php:58), [ตรวจ pending](C:/dbwebsec-lab/fixflow-kku/app/core.php:111) |
| 28 | Login ผิดถี่ | [นับ Login และล็อก](C:/dbwebsec-lab/fixflow-kku/app/actions.php:29) |
| 29 | Session timeout | [bootstrap](C:/dbwebsec-lab/fixflow-kku/app/core.php:95) |
| 30 | Logout หลายแท็บ | [destroy_login](C:/dbwebsec-lab/fixflow-kku/app/core.php:79), [logout action](C:/dbwebsec-lab/fixflow-kku/app/actions.php:49) |

ใช้บัญชีทดสอบสอง User และ Admin ใน Browser profile/Incognito แยกกัน การใช้แท็บใน profile เดียวไม่ใช่ Login คนละบัญชี เพราะใช้ cookie ร่วมกัน แต่ใช้แท็บร่วมกันได้สำหรับ demo Logout

### โค้ด A CSRF จาก Lab 11

**แหล่งโค้ด:** [app/core.php](C:/dbwebsec-lab/fixflow-kku/app/core.php:74) · บรรทัด 74–78

```php
function csrf_field(): string { return '<input type="hidden" name="csrf_token" value="'.h($_SESSION['csrf_token']).'">'; }
function verify_csrf(): void {
    $token = $_POST['csrf_token'] ?? null;
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'],$token)) { audit('csrf_rejected'); throw new HttpError(403,'คำขอหมดอายุหรือไม่ถูกต้อง กรุณาโหลดหน้าใหม่แล้วลองอีกครั้ง'); }
}
```

**อธิบายฟังก์ชัน:** `csrf_field()` สร้าง hidden field ที่มี token ของ Session; `verify_csrf()` อ่าน token จาก POST และตรวจเป็น string; `hash_equals($known,$submitted)` เปรียบเทียบ token อย่างปลอดภัยด้าน timing; ถ้าหายหรือผิด `audit('csrf_rejected')` แล้วตอบ 403 ทั้งคู่เป็น helper ของ FixFlow ตรงแนวคิด `csrf_input()`/`verify_csrf_token()` ใน Lab 12 และ `verify_csrf_token()` ใน Lab 11

token สร้างด้วย `bin2hex(random_bytes(32))` ได้ 64 ตัวอักษร hex ที่ [core.php](C:/dbwebsec-lab/fixflow-kku/app/core.php:103) และสร้างใหม่หลัง Login `handle_action()` ตรวจ token ก่อนแยก action การใช้ POST เพียงอย่างเดียวไม่ป้องกัน CSRF

**สาธิตสไลด์ 25:** เปิดฟอร์มแก้งาน pending ของบัญชีทดสอบ กด F12 → Elements หา `input[name="csrf_token"]` เปลี่ยน value เป็น `test123` แล้วบันทึก เปิด Network ดู response 403 ตรวจว่างานไม่เปลี่ยน จากนั้นโหลดหน้าใหม่และลบ input token ทั้งตัวเพื่อทดสอบกรณีหาย ห้ามพิมพ์ token จริงในสไลด์/Log

**บทพูด:** “แม้ Browser มี Session ที่ Login อยู่ คำขอเปลี่ยนข้อมูลต้องมี token ที่ตรงกับ Session ครับ ถ้า token หายหรือแก้ค่า Server ปฏิเสธก่อนบันทึก ข้อมูลจึงยังเหมือนเดิม”

### โค้ด B IDOR จาก Lab 10–11

**แหล่งโค้ด:** [app/core.php](C:/dbwebsec-lab/fixflow-kku/app/core.php:108) · บรรทัด 108–111

```php
    $r=one('SELECT r.*,u.display_name,u.email FROM repair_requests r JOIN users u ON u.user_id=r.user_id WHERE r.request_id=?'.($lock?' FOR UPDATE':''),[$id]);
    if (!$r || $r['deleted_at']) { throw new HttpError(404,'ไม่พบรายการแจ้งซ่อม'); }
    if (!is_admin() && (int)$r['user_id'] !== (int)$GLOBALS['user']['user_id']) { deny(); }
    if ($modify && ((int)$r['user_id'] !== (int)$GLOBALS['user']['user_id'] || $r['status']!=='pending')) { deny('แก้ไขหรือลบได้เฉพาะงานของคุณที่ยังรอตรวจสอบ'); }
```

**อธิบาย:** ID ที่รู้หรือเดาได้ไม่ได้แปลว่ามีสิทธิ์ `request_id=?` แค่ค้นหาแถว ส่วนเงื่อนไขถัดไปตรวจ user_id และ Role; endpoint รูปใช้ `request_record()` เดียวกันจึงครอบคลุมงานและรูป ไม่ใช่แก้เฉพาะลิงก์หน้ารายการ

**สาธิตสไลด์ 26:** User A สร้างงานพร้อมรูป จด ID งานและรูปสำหรับทดสอบ จาก Browser ที่ Login User B เปิด `index.php?page=request&id=<ID ของ A>` และ `attachment.php?id=<ID รูปของ A>` ต้องตอบ 403 และไม่เห็นรายละเอียด/bytes รูป จากนั้นลอง `page=edit` และส่ง POST แก้/ลบของ A โดยใช้ CSRF ของ B เอง ต้องปฏิเสธเช่นกัน ID ที่ไม่มีอยู่หรือ soft delete จะตอบ 404 ซึ่งเป็นคนละกรณี

**บทพูด:** “ทดสอบด้วย ID ที่มีอยู่จริงของอีกคนครับ โดยใช้ Session ของ B และแม้ใช้ token ที่ถูกต้องของ B ก็ยังไม่มีสิทธิ์ เพราะ CSRF ไม่ได้ทดแทนการตรวจเจ้าของงาน”

### โค้ด C ส่งแก้หลังรับงาน และฟอร์ม version เก่า

**แหล่งโค้ด:** [app/actions.php](C:/dbwebsec-lab/fixflow-kku/app/actions.php:56) · บรรทัด 56–61

```php
    db()->begin_transaction();
    try {
        $id=$action==='request_create'?0:integer($_POST['request_id'] ?? null);
        if ($id) {
            $r=request_record($id,true,in_array($action,['request_update','request_delete'],true));
            if (integer($_POST['version'] ?? null)!==(int)$r['version']) { throw new HttpError(409,'รายการนี้เพิ่งถูกแก้ไข กรุณาโหลดหน้าใหม่ก่อนบันทึก'); }
```

**อธิบายเมธอด/คำสั่ง:** `begin_transaction()` เริ่ม transaction; `request_record(...,true,...)` ใช้ `SELECT ... FOR UPDATE` ล็อกแถวและตรวจสถานะปัจจุบัน; version ในฟอร์มต้องตรงกับ version ปัจจุบัน ระบบเพิ่ม version ทุกครั้งที่แก้งาน ความคิดเรื่อง row lock/version เป็นส่วนขยายของโครงการจากพื้นฐาน CRUD ไม่อ้างว่าเป็นฟังก์ชันของ Lab 5

**สาธิตสไลด์ 27:** User เปิดหน้าแก้งาน pending ค้างไว้ Admin รับงานเป็น in_progress ใน Browser อีก profile แล้ว User ส่งฟอร์มเดิม ต้องปฏิเสธ 403 จากกฎ pending และรายละเอียดเดิมไม่เปลี่ยน ถ้าทดสอบฟอร์มสองหน้าที่ยัง pending แต่หน้าแรกบันทึกไปแล้ว หน้าที่สองส่ง version เก่าจะตอบ 409 แทน ไม่ควรพูดว่าเหตุการณ์ทั้งสองต้องได้ code เดียวกัน

**บทพูด:** “Server ไม่เชื่อสถานะตอนเปิดฟอร์มครับ ตอนบันทึกจะอ่านงานใหม่ภายใต้ lock หาก Admin รับแล้วจะห้าม User แก้ ส่วน version ช่วยตรวจฟอร์มที่ค้างหลังมีคนบันทึกก่อน”

### โค้ด D Brute Force จากแนวคิด Lab 7

**แหล่งโค้ด:** [app/actions.php](C:/dbwebsec-lab/fixflow-kku/app/actions.php:29) · บรรทัด 29–40

```php
        $key='login:'.substr(hash('sha256',$username.'|'.ip()),0,56);
        if ((int)one('SELECT GET_LOCK(?,5) AS acquired',[$key])['acquired']!==1) { throw new HttpError(429,'มีคำขอมากเกินไป กรุณาลองใหม่ภายหลัง'); }
        try {
            $failed=one("SELECT COUNT(*) AS n, MAX(created_at) AS latest FROM activity_logs WHERE username_attempt=? AND ip_address=? AND action='login_failed' AND created_at>=DATE_SUB(NOW(), INTERVAL 5 MINUTE)",[$username,ip()]);
            $locked=one("SELECT log_id FROM activity_logs WHERE username_attempt=? AND ip_address=? AND action='login_locked' AND created_at>DATE_SUB(NOW(), INTERVAL 5 MINUTE) LIMIT 1",[$username,ip()]);
            if ($locked) { audit('login_blocked','จำกัดการเข้าสู่ระบบ',null,null,$username); throw new HttpError(429,'เข้าสู่ระบบผิดหลายครั้ง กรุณารอ 5 นาทีแล้วลองใหม่'); }
            $u=one('SELECT * FROM users WHERE username=?',[$username]);
            $hash=$u['password_hash'] ?? '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
            if (!password_verify($password,$hash) || !$u) {
                audit('login_failed','ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง',null,null,$username);
                if ((int)$failed['n']+1>=5) { audit('login_locked','ระงับการลองเข้าสู่ระบบ 5 นาที',null,null,$username); }
                throw new HttpError(422,'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง');
```

**อธิบาย:** SQL COUNT นับ `login_failed` ของคู่ชื่อผู้ใช้กับ IP ใน 5 นาที; เมื่อครบ 5 ครั้งเพิ่ม `login_locked`; ถ้ามี lock อายุไม่เกิน 5 นาทีจะบันทึก `login_blocked` และตอบ 429 ใช้ตาราง activity_logs เดิม ไม่เพิ่ม Entity

`GET_LOCK($key,5)`/`RELEASE_LOCK()` เป็นคำสั่ง SQL ที่ FixFlow เพิ่มเพื่อให้คำขอคู่ชื่อผู้ใช้/IP เดียวกันตรวจและเพิ่ม Log ทีละชุด ป้องกันคำขอพร้อมกันหลุดจากการนับ `hash('sha256',...)` ใช้ทำชื่อ lock ไม่ใช่ hash เก็บรหัสผ่าน ตัวอย่าง Lab 7 มีการนับการ Login ล้มเหลว แต่รายละเอียด key และ SQL lock นี้เป็นของโครงการ

**สาธิตสไลด์ 28:** ใช้ username ทดสอบที่รูปแบบถูกต้องและ password ผิด 5 ครั้ง ครั้งที่ 1–5 ปกติได้ 422 และครั้งที่ 5 สร้าง login_locked ครั้งถัดไปได้ 429 แม้ส่งรหัสผ่านถูกในช่วงถูกล็อก ดู Log ฝั่ง Admin ให้เห็น action และเวลา ครบระยะพักจึงลองใหม่ อย่าใช้บัญชีหลักที่จะนำเสนอหน้าต่อไป

**บทพูด:** “เมื่อ Login ผิดห้าครั้งในห้านาที ระบบพักคู่ username กับ IP นั้นห้านาทีครับ Log เก็บจำนวนและเวลาได้โดยไม่ต้องเก็บรหัสผ่านที่ลอง”

### โค้ด E Timeout จาก Lab 7

**แหล่งโค้ด:** [app/core.php](C:/dbwebsec-lab/fixflow-kku/app/core.php:95) · บรรทัด 95–103

```php
    if (isset($_SESSION['user_id'])) {
        $now=time();
        if ($now-($_SESSION['last_activity'] ?? 0)>=(int)(getenv('IDLE_TIMEOUT') ?: 1800) || $now-($_SESSION['login_at'] ?? 0)>=(int)(getenv('ABSOLUTE_TIMEOUT') ?: 28800)) {
            audit('session_expired');
            destroy_login(); session_start(); session_regenerate_id(true);
            flash('หมดเวลาใช้งาน กรุณาเข้าสู่ระบบอีกครั้ง');
        } else { $_SESSION['last_activity']=$now; }
    }
    $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
```

**อธิบายฟังก์ชัน:** `time()` ให้เวลาปัจจุบันเป็นวินาที; `getenv()` อ่านเวลาจาก configuration; idle เทียบกับ `last_activity`, absolute เทียบกับ `login_at`; เมื่อหมดเวลาบันทึก session_expired เรียก `destroy_login()` และเริ่ม Session ใหม่ค่าเริ่มต้น 1800 วินาที/30 นาที กับ 28800 วินาที/8 ชั่วโมง

**สาธิตสไลด์ 29:** สำหรับรอบทดสอบแยกตั้ง timeout ให้สั้น เช่น idle 30 วินาที รอโดยไม่ส่งคำขอ แล้วกดไปหน้าที่ต้อง Login ต้องถูกส่งไปหน้า Login พร้อมข้อความหมดเวลา การเห็นค่าใน .env เพียงอย่างเดียวไม่พิสูจน์ว่ามีการหมดเวลา ตรวจค่าที่ container ใช้งานจริงและทดสอบคำขอหลังรอด้วย เว็บตรวจเวลาเมื่อมี request ไม่ใช่ JavaScript นับแล้ว Logout ทันทีเมื่อถึงวินาที

**บทพูด:** “มีอายุสองแบบครับ idle จำกัดเวลาที่ไม่ได้ใช้งาน ส่วน absolute จำกัดเวลาตั้งแต่ Login แม้ยังใช้งานอยู่ เมื่อส่งคำขอหลังหมดเวลา Server จะยกเลิก Session และให้ Login ใหม่”

### โค้ด F Logout จาก Lab 6–7

**แหล่งโค้ด:** [app/core.php](C:/dbwebsec-lab/fixflow-kku/app/core.php:79) · บรรทัด 79–84

```php
function destroy_login(): void {
    $_SESSION=[];
    $p=session_get_cookie_params();
    setcookie(session_name(),'', ['expires'=>time()-42000,'path'=>$p['path'],'secure'=>$p['secure'],'httponly'=>true,'samesite'=>'Lax']);
    session_destroy();
}
```

**อธิบายฟังก์ชัน:** ล้าง `$_SESSION`; `session_get_cookie_params()` อ่านค่าของ cookie; `setcookie()` ทำ cookie หมดอายุ; `session_destroy()` ลบข้อมูล Session ฝั่ง Server ส่วน logout action ต้องเป็น POST และผ่าน CSRF แล้วบันทึก `logout` ก่อนทำลาย Session

**สาธิตสไลด์ 30:** เปิดสองแท็บใน Browser profile เดียวกัน Login และเปิดงาน แล้ว Logout ในแท็บแรก แท็บที่สองอาจยังเห็น HTML เก่าที่แสดงอยู่ ให้ reload/ส่งคำขอใหม่ ต้องถูกส่งไป Login ทดลองเปิดรูปใหม่ก็ต้อง Login เช่นกัน ไม่ควรพูดว่า DOM ของทุกแท็บล้างพร้อมกันอัตโนมัติ

**บทพูด:** “แท็บใช้ Session ร่วมกันครับ Logout ยกเลิก cookie และข้อมูล Session เมื่อแท็บอื่นส่งคำขอใหม่ Server ตรวจแล้วไม่ยอมให้ใช้ต่อ แม้หน้าจอเดิมยังค้างอยู่ก่อน reload”

**คำถามที่ต้องตอบได้:** 403 คือถูกปฏิเสธสิทธิ์/CSRF; 404 ไม่พบหรือถูกลบ; 409 ข้อมูล version/สถานะชนกัน; 422 ข้อมูลหรือไฟล์ไม่ผ่าน validation; 429 จำกัดการลอง ไม่ใช่ทุกกรณีต้องแสดงข้อความเดียวกัน

**ส่งต่อ:** “ท้ายสุดทดสอบสมัครสมาชิกโดยปลอม Role และอัปโหลดไฟล์ที่เปลี่ยนนามสกุล ก่อนสรุปมาตรการทั้งหมดครับ”

---

อ่านข้อแก้ไขและแหล่งอ้างอิงร่วมใน `SHARED_NOTES.md` ก่อนซ้อม ดูภาพแต่ละหน้าจาก FixFlow_KKU.pdf ของกลุ่ม ตัวอย่างโค้ดเป็นช่วงจากฟังก์ชันจริง ไม่ใช่ไฟล์ที่นำไปรันเดี่ยว ๆ ได้
