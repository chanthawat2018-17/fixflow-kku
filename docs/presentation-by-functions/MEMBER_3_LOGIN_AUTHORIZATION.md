# บทพูดคนที่ 3: Login, Role และสิทธิ์เจ้าของงาน

แบ่งตามฟังก์ชันจาก Lab และโค้ดจริง ไม่เรียงตามสไลด์ ตรวจเมื่อ 6 ตุลาคม 2569

## คนที่ 3 — Login, Role และสิทธิ์เจ้าของงาน

### เปิดโค้ดและเทียบกับ Lab

- FixFlow: [สมัคร](C:/dbwebsec-lab/fixflow-kku/app/actions.php:19), [Login](C:/dbwebsec-lab/fixflow-kku/app/actions.php:35), [Role](C:/dbwebsec-lab/fixflow-kku/app/core.php:68), [owner/status](C:/dbwebsec-lab/fixflow-kku/app/core.php:106)
- Lab: [password_hash](C:/dbwebsec-lab/www/Lab06/Lab06_create_user.php:41), [password_verify](C:/dbwebsec-lab/www/Lab06/Lab06_login_process.php:28), [is_admin/can_modify_comment](C:/dbwebsec-lab/www/Lab11/Lab11_config.php:55)

### โค้ดที่ชี้ตอนพูด

**แหล่งโค้ด:** [app/actions.php](C:/dbwebsec-lab/fixflow-kku/app/actions.php:19) · บรรทัด 19–19

```php
            query("INSERT INTO users (username,email,display_name,password_hash,role) VALUES (?,?,?,?,'user')",[$username,$email,$name,password_hash($password,PASSWORD_DEFAULT)]);
```

**แหล่งโค้ด:** [app/actions.php](C:/dbwebsec-lab/fixflow-kku/app/actions.php:35) · บรรทัด 35–42

```php
            $u=one('SELECT * FROM users WHERE username=?',[$username]);
            $hash=$u['password_hash'] ?? '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
            if (!password_verify($password,$hash) || !$u) {
                audit('login_failed','ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง',null,null,$username);
                if ((int)$failed['n']+1>=5) { audit('login_locked','ระงับการลองเข้าสู่ระบบ 5 นาที',null,null,$username); }
                throw new HttpError(422,'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง');
            }
            audit('login_success','เข้าสู่ระบบสำเร็จ',null,(int)$u['user_id'],$username);
```

**แหล่งโค้ด:** [app/core.php](C:/dbwebsec-lab/fixflow-kku/app/core.php:68) · บรรทัด 68–73

```php
function current_user(): ?array {
    return isset($_SESSION['user_id']) ? one('SELECT user_id,username,email,display_name,role FROM users WHERE user_id=?',[(int)$_SESSION['user_id']]) : null;
}
function is_admin(): bool { return ($GLOBALS['user']['role'] ?? '') === 'admin'; }
function require_user(): void { if (!$GLOBALS['user']) { redirect('login'); } }
function require_admin(): void { require_user(); if (!is_admin()) { deny(); } }
```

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

### ความหมายของฟังก์ชัน

| ตัวที่ต้องอธิบาย | รับอะไร/ทำอะไร/คืนอะไร |
|---|---|
| password_hash($password,PASSWORD_DEFAULT) | สร้าง hash พร้อมข้อมูลที่ต้องใช้ตรวจรหัสผ่าน ไม่เก็บรหัสผ่านตรง ๆ ไม่ต้องสร้าง salt เอง |
| password_verify($password,$hash) | คืน boolean ว่ารหัสผ่านตรงกับ hash หรือไม่ ไม่ใช่การถอดรหัส |
| current_user() | อ่าน user_id จาก Session แล้วอ่านข้อมูล/Role ปัจจุบันจาก DB คืนแถวผู้ใช้หรือ null |
| is_admin() | คืน boolean ว่า Role จาก DB เป็น admin |
| require_user() / require_admin() | helper บังคับ Login/Role ถ้าไม่มีสิทธิ์ redirect หรือ deny |
| request_record($id,$lock,$modify) | อ่านงาน ตรวจ owner/Role/สถานะ แล้วคืนงานที่เข้าถึงได้ ไม่ผ่านจะ throw |
| deny() | บันทึก access_denied แล้วส่ง HttpError 403 |

### บทพูดต่อเนื่อง

“ส่วนของผมคือ Authentication กับ Authorization ครับ Authentication คือพิสูจน์ว่าเป็นผู้ใช้คนใด ส่วน Authorization คือผู้ใช้คนนั้นทำอะไรกับข้อมูลนี้ได้บ้าง แนวคิดมาจาก Lab Login และ Lab ตรวจเจ้าของข้อมูลครับ

ตอนสมัครใช้ password_hash กับ PASSWORD_DEFAULT เพื่อเก็บ hash แทนรหัสผ่านจริง ฟังก์ชันจัดการ salt ให้แล้ว ตอน Login อ่าน hash ของบัญชีแล้วส่งรหัสผ่านที่กรอกกับ hash เข้า password_verify ถ้าตรงจะได้ true เราไม่ได้ถอดรหัส hash กลับมาเป็นรหัสผ่านครับ

INSERT ตอนสมัครกำหนด role เป็น user ตายตัว ไม่ได้อ่าน role จาก POST ดังนั้นผู้ใช้เพิ่ม role เท่ากับ admin ใน HTML ก็ไม่ทำให้เป็น Admin ส่วนตอนใช้งาน current_user อ่าน user_id จาก Session แล้วอ่าน Role จากฐานข้อมูล ไม่เชื่อ Role ที่ส่งมาเองครับ

สำหรับหน้า Admin มี require_admin ซึ่งเรียก require_user ตรวจ Login ก่อน แล้วใช้ is_admin ตรวจ Role ถ้าไม่ใช่ Admin จะปฏิเสธ การซ่อนเมนูช่วยหน้าจอ แต่ที่ป้องกันจริงคือการตรวจ PHP ตรงนี้ครับ

ระดับงานใช้ request_record อ่านงานตาม ID แล้วเปรียบเทียบ user_id ของงานกับ user_id ที่ Login User จึงดูงานของตนเอง ส่วน Admin ดูได้ทุกงาน หากเป็นการแก้ไขหรือลบจะต้องเป็นงานตนเองและสถานะ pending ด้วย ไม่ใช่แค่เป็นเจ้าของแล้วแก้ได้ตลอดครับ

เพราะฉะนั้นการเปลี่ยน ID ใน URL หรือส่งฟอร์มเองจะไม่ข้ามสิทธิ์ Server อ่านเจ้าของและสถานะจริงจากฐานข้อมูลก่อน รูปแนบก็เรียกการตรวจงานเดียวกันก่อนส่งไฟล์ โดยคนที่หกจะชี้ endpoint รูปอีกครั้งครับ”

### สาธิตและคำถามเตรียมตอบ

User B เปิด ID งานของ A ต้องได้ 403; B เปิดหน้า logs ต้องได้ 403 สมัครบัญชีทดสอบใหม่แล้วเพิ่ม `role=admin` ใน POST ผล role ใน DB ต้องเป็น user

เปิดฟอร์มแก้งาน pending ค้างไว้ แล้ว Admin รับงาน จากนั้น User ส่งฟอร์มเก่า ต้องปฏิเสธ 403 เพราะไม่ pending ส่วนฟอร์ม version เก่าขณะที่งานยัง pending จะได้ 409; lock/version เป็นส่วนที่เพิ่มในโครงการ ที่ [actions.php](C:/dbwebsec-lab/fixflow-kku/app/actions.php:58)

**ส่วนเสริม Login ถี่จากแนวคิด Lab 7:** [โค้ดนับครั้ง](C:/dbwebsec-lab/fixflow-kku/app/actions.php:32) นับ login_failed ของคู่ username/IP ใน 5 นาที ครบ 5 ครั้งสร้าง login_locked และพัก 5 นาที ครั้งที่ห้าปกติตอบ 422 ครั้งถัดไปตอบ 429 ส่วน GET_LOCK/RELEASE_LOCK เป็น SQL ที่เพิ่มเพื่อจัดคำขอพร้อมกัน ไม่ใช่ฟังก์ชัน PHP ที่อาจารย์ให้ทุกบรรทัด

**ถ้าอาจารย์ถาม “Admin แก้รายละเอียดงานทุกคนได้ไหม?”** ตอบว่า “ระบบนี้ Admin เปลี่ยนสถานะและบันทึกผลซ่อมครับ การแก้รายละเอียดหรือลบผ่าน request_record แบบ modify ยังจำกัดงานตนเองที่ pending ไม่เหมือนตัวอย่าง comment บาง Lab ที่ให้ Admin แก้ทั้งหมด”

**ส่งต่อ:** “นอกจากสิทธิ์แล้ว คำขอและข้อความที่ผู้ใช้ส่งมาต้องไม่ถูกนำไปรันเป็น HTML หรือยอมรับคำขอปลอม คนต่อไปจะอธิบาย XSS กับ CSRF ครับ”

---

อ่าน `SHARED_NOTES.md` เพื่อดูการแบ่งหน้าที่ แหล่ง Lab และหมายเหตุร่วม ตัวอย่างเป็นช่วงของโค้ด ให้เปิดไฟล์เต็มตามลิงก์เพื่อดูบริบทก่อนซ้อม
