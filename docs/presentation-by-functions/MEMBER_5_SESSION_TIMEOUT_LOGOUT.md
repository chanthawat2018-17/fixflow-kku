# บทพูดคนที่ 5: Session, Timeout และ Logout

แบ่งตามฟังก์ชันจาก Lab และโค้ดจริง ไม่เรียงตามสไลด์ ตรวจเมื่อ 6 ตุลาคม 2569

## คนที่ 5 — Session, Timeout และ Logout

### เปิดโค้ดและเทียบกับ Lab

- FixFlow: [ตั้ง cookie/เริ่ม Session](C:/dbwebsec-lab/fixflow-kku/app/core.php:92), [หลัง Login](C:/dbwebsec-lab/fixflow-kku/app/actions.php:43), [Timeout](C:/dbwebsec-lab/fixflow-kku/app/core.php:95), [destroy_login](C:/dbwebsec-lab/fixflow-kku/app/core.php:79), [logout action](C:/dbwebsec-lab/fixflow-kku/app/actions.php:49)
- Lab: [Session cookie](C:/dbwebsec-lab/www/Lab07/Lab07_config.php:21), [destroy_session_safely](C:/dbwebsec-lab/www/Lab07/Lab07_config.php:51), [Idle/Absolute Timeout](C:/dbwebsec-lab/www/Lab07/Lab07_auth_check.php:14)

### โค้ดที่ชี้ตอนพูด

**แหล่งโค้ด:** [app/core.php](C:/dbwebsec-lab/fixflow-kku/app/core.php:92) · บรรทัด 92–94

```php
    session_name('FIXFLOWSESSID');
    session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>getenv('COOKIE_SECURE')==='1' || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off'),'httponly'=>true,'samesite'=>'Lax']);
    session_start();
```

**แหล่งโค้ด:** [app/actions.php](C:/dbwebsec-lab/fixflow-kku/app/actions.php:43) · บรรทัด 43–44

```php
            session_regenerate_id(true);
            $_SESSION=['user_id'=>(int)$u['user_id'],'login_at'=>time(),'last_activity'=>time(),'csrf_token'=>bin2hex(random_bytes(32))];
```

**แหล่งโค้ด:** [app/core.php](C:/dbwebsec-lab/fixflow-kku/app/core.php:95) · บรรทัด 95–102

```php
    if (isset($_SESSION['user_id'])) {
        $now=time();
        if ($now-($_SESSION['last_activity'] ?? 0)>=(int)(getenv('IDLE_TIMEOUT') ?: 1800) || $now-($_SESSION['login_at'] ?? 0)>=(int)(getenv('ABSOLUTE_TIMEOUT') ?: 28800)) {
            audit('session_expired');
            destroy_login(); session_start(); session_regenerate_id(true);
            flash('หมดเวลาใช้งาน กรุณาเข้าสู่ระบบอีกครั้ง');
        } else { $_SESSION['last_activity']=$now; }
    }
```

**แหล่งโค้ด:** [app/core.php](C:/dbwebsec-lab/fixflow-kku/app/core.php:79) · บรรทัด 79–84

```php
function destroy_login(): void {
    $_SESSION=[];
    $p=session_get_cookie_params();
    setcookie(session_name(),'', ['expires'=>time()-42000,'path'=>$p['path'],'secure'=>$p['secure'],'httponly'=>true,'samesite'=>'Lax']);
    session_destroy();
}
```

### ความหมายของฟังก์ชัน

| ตัวที่ต้องอธิบาย | รับอะไร/ทำอะไร/คืนอะไร |
|---|---|
| session_name('FIXFLOWSESSID') | ตั้งชื่อ cookie Session ของเว็บก่อนเริ่ม Session |
| session_set_cookie_params([...]) | ตั้ง path/lifetime/HttpOnly/SameSite/Secure ก่อน session_start |
| session_start() | เปิดอ่าน Session เดิมตาม cookie หรือเริ่ม Session ใหม่ ให้ใช้ $_SESSION ได้ |
| session_regenerate_id(true) | เปลี่ยน Session ID และลบข้อมูล Session ของ ID เก่า ไม่ใช่เปลี่ยน user_id |
| $_SESSION | ข้อมูลฝั่ง Server เช่น user_id/login_at/last_activity; cookie เก็บ ID สำหรับอ้าง Session |
| time() | คืน Unix timestamp เป็นจำนวนวินาที ใช้ลบกันเพื่อหาเวลาที่ผ่านไป |
| getenv('IDLE_TIMEOUT') | อ่านค่ากำหนดเวลา ตัวอย่าง FixFlow เก็บใน environment; Lab ใช้ constants |
| session_get_cookie_params() | คืน array ค่าของ Session cookie เพื่อนำ path/secure มาใช้ตอนลบ cookie |
| setcookie(...) | ส่ง header ไปให้ Browser ตั้ง cookie หมดอายุ ไม่ใช่ลบข้อมูล Session ฝั่ง Server |
| session_destroy() | ทำลายข้อมูล Session ฝั่ง Server; ต้องล้าง $_SESSION และหมดอายุ cookie ด้วย |
| destroy_login() | helper ของระบบที่รวมขั้นตอน Logout; แนวคิดเดียวกับ destroy_session_safely ใน Lab 7 |

### บทพูดต่อเนื่อง

“ส่วนของผมรวม Session, Timeout และ Logout ครับ เพราะทั้งหมดจัดการอายุของการ Login และใช้ข้อมูลใน Session เดียวกัน แนวคิดมาจาก Lab 6 และ Lab 7

เริ่มจาก bootstrap ตั้งชื่อ Session เป็น FIXFLOWSESSID จากนั้น session_set_cookie_params กำหนด cookie ก่อน session_start ครับ HttpOnly ช่วยไม่ให้ JavaScript อ่าน cookie นี้ SameSite เป็น Lax ลดการส่ง cookie ในบางคำขอข้ามไซต์ และ Secure เปิดเมื่อเป็น HTTPS หรือกำหนด configuration ไม่ได้เปิดตายตัวบน localhost ที่เป็น HTTP ส่วน strict mode เปิดไว้ใน php.ini ครับ

เมื่อ session_start ทำงาน PHP จะอ่าน Session เดิมหรือสร้างใหม่ ข้อมูลอย่าง user_id เก็บใน Session ฝั่ง Server ส่วน Browser ถือ cookie ที่อ้าง Session หลังตรวจรหัสผ่านผ่านแล้ว เราเรียก session_regenerate_id โดยส่ง true เพื่อเปลี่ยน ID และลบข้อมูล ID เก่า ลดความเสี่ยงจาก Session Fixation ครับ มันเปลี่ยน Session ID ไม่ได้เปลี่ยนหมายเลขผู้ใช้

หลัง Login จะเก็บ login_at กับ last_activity ด้วย time ซึ่งเป็นวินาที จากนั้นทุก request ที่ยัง Login จะเอาเวลาปัจจุบันลบ last_activity เพื่อตรวจ idle timeout และลบ login_at เพื่อตรวจ absolute timeout ค่าเริ่มต้นของระบบคือไม่ใช้งานสามสิบนาที หรือตั้งแต่ Login ครบแปดชั่วโมงครับ

สองเวลานี้ต่างกันตรงที่ last_activity อัปเดตเมื่อมี request แต่ login_at ไม่อัปเดต ดังนั้นการใช้งานต่อเนื่องช่วยไม่ให้หมด idle แต่ไม่ได้ต่ออายุ absolute ไปเรื่อย ๆ เมื่อถึงขีดจำกัด จะบันทึก session_expired เรียก destroy_login แล้วเริ่ม Session ใหม่พร้อมข้อความให้ Login อีกครั้งครับ การตรวจเกิดตอนมีคำขอถึง Server ไม่ใช่มีตัวจับเวลาล้างหน้าจอทันที

สุดท้าย Logout ใช้ destroy_login เริ่มจากล้าง array SESSION แล้วอ่าน cookie parameters เพื่อกำหนด path ให้ตรง ใช้ setcookie ตั้งวันหมดอายุย้อนหลัง และ session_destroy ลบข้อมูล Session ฝั่ง Server ต้องทำทั้งสองฝั่ง ไม่ใช่แค่ redirect ไป Login ครับ

ถ้ามีหลายแท็บใน Browser profile เดียวกันก็ใช้ Session ร่วมกัน Logout จากแท็บแรกแล้วแท็บที่สองส่งคำขอใหม่จะใช้งานต่อไม่ได้ แต่ HTML ที่เปิดค้างอาจยังเห็นอยู่ก่อน reload จึงต้องสาธิตด้วยการ reload หรือกดเปิดงานใหม่ครับ”

### สาธิตและคำถามเตรียมตอบ

สำหรับระบบทดสอบแยก ตั้ง idle timeout สั้น เช่น 30 วินาที รอโดยไม่ส่ง request แล้วเปิดหน้าที่ต้อง Login ต้องถูกส่งไป Login; ทดสอบ Logout ด้วยสองแท็บ profile เดียวกันและ reload แท็บที่สอง ไม่ต้องเปลี่ยนค่าเว็บหลักระหว่างนำเสนอ ถ้าดู Session ID ก่อน/หลัง Login ให้ดูเฉพาะในเครื่อง ไม่ใส่ค่าจริงในภาพเผยแพร่

**ถ้าอาจารย์ถาม “idle กับ absolute ต่างกันอย่างไร?”** ตอบว่า “idle นับจากคำขอล่าสุดและอัปเดตได้ ส่วน absolute นับจากเวลา Login และไม่ต่ออายุแม้ใช้งานอยู่ครับ”

**ถ้าถาม “session_destroy พอไหม?”** ตอบว่า “มันลบข้อมูล Server ครับ เราล้างตัวแปร SESSION และทำ cookie หมดอายุด้วย เพื่อไม่เหลือสถานะ Login ที่ฝั่ง Browser”

**ถ้าถาม “Lab มีตรวจ User-Agent ด้วย ทำไมไม่พูด?”** ตอบว่า “ตัวอย่าง Lab มีครับ แต่ FixFlow ไม่ได้บังคับตรวจแบบเดียวกัน จึงอธิบายเฉพาะที่ระบบใช้งานจริง”

**ส่งต่อ:** “สุดท้ายเป็นฟังก์ชันตรวจไฟล์ เปิดรูปผ่านสิทธิ์ และบันทึกเหตุการณ์ตาม Lab 12 ครับ”

---

อ่าน `SHARED_NOTES.md` เพื่อดูการแบ่งหน้าที่ แหล่ง Lab และหมายเหตุร่วม ตัวอย่างเป็นช่วงของโค้ด ให้เปิดไฟล์เต็มตามลิงก์เพื่อดูบริบทก่อนซ้อม
