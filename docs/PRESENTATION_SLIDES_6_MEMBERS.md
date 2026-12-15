# โค้ดและบทอธิบาย FixFlow KKU ตามสไลด์สำหรับสมาชิก 6 คน

จับคู่จาก FixFlow_KKU.pdf ทั้ง 35 หน้า กับโค้ด FixFlow ปัจจุบัน เอกสาร Lab 1–12 และตัวอย่าง Lab บนเครื่อง ตรวจเนื้อหาเมื่อ 6 ตุลาคม 2569 สไลด์เรียนที่พบในเครื่องและอ่านเพิ่มเติมได้คือบท 12 ส่วนบทอื่นอ้างอิงเอกสาร Lab และโค้ดตัวอย่าง Lab ไม่ยืนยันว่าเครื่องมือเสริมทุกตัวอยู่ในสไลด์เรียนเดิม

เอกสารนี้ใช้เตรียมอธิบายการทำงาน ไม่ได้เปลี่ยนซอร์สโปรแกรมหรือแก้ PDF ตัวอย่างโค้ดดึงจากไฟล์จริง บางตัวอย่างเป็นเพียงช่วงหนึ่งในฟังก์ชัน ไม่ใช่โปรแกรมที่นำไปรันเดี่ยว ๆ ได้

## วิธีใช้คำว่าฟังก์ชันให้ถูกต้อง

- **ฟังก์ชัน PHP:** เช่น `password_hash()`, `password_verify()`, `htmlspecialchars()`, `session_start()`, `hash_equals()`, `random_bytes()`, `readfile()` ใช้ชื่อเดียวกับ PHP ใน Lab
- **เมธอด MySQLi:** เช่น `prepare()`, `bind_param()`, `execute()`, `get_result()`, `fetch_assoc()` และ `begin_transaction()` เรียกผ่าน object
- **ฟังก์ชันที่ระบบเขียนครอบไว้:** เช่น `query()`, `require_user()`, `request_record()`, `verify_csrf()`, `audit()` ชื่อบางตัวต่างจาก Lab แต่ใช้แนวคิดเดียวกัน ไม่ใช่ฟังก์ชันสำเร็จรูปของ PHP
- **คำสั่ง SQL:** เช่น CREATE TABLE, PRIMARY KEY, FOREIGN KEY, GRANT, SELECT, INSERT, UPDATE ไม่ใช่ฟังก์ชัน PHP
- **ส่วนขยายของ FixFlow:** row lock/version, `GET_LOCK()`, การ decode/re-encode ภาพด้วย GD, กราฟและ dialog อย่าอ้างว่าทุกส่วนเป็นโค้ดที่อาจารย์ให้ตรง ๆ

## แผนเปิดโค้ดตามสไลด์

| คน | สไลด์ | จุดเปิดโค้ดหลัก | Lab ที่เชื่อมโยง |
|---|---|---|---|
| 1 | 1–6 | `public/index.php`, `require_admin()`, เส้นทางสถานะ, Compose | 1–3, 6, 11 |
| 2 | 7–12 | Schema, สมัคร/Login, `request_scope()`, `requests_page()`, `request_form()` | 2, 4–6, 8, 12 |
| 3 | 13–18 | `request_record()`, soft delete, รูป, error handler, Session | 5–7, 9–12 |
| 4 | 19–24 | GRANT, `query()`, `h()`, `audit()`, upload, transaction | 8–12 |
| 5 | 25–30 | CSRF, owner/status check, Login lock, timeout, Logout | 7, 10–12 |
| 6 | 31–35 | INSERT Role User, ตรวจไฟล์จริง, สรุปมาตรการ | 6, 9, 11–12 |

## คนที่ 1 สไลด์ 1–6

### ลำดับพูดและโค้ดประกอบ

| สไลด์ | เนื้อหา | เปิดอะไรเมื่ออาจารย์ถาม |
|---|---|---|
| 1 | ปก ชื่อระบบและสมาชิก | แนะนำปัญหาและชื่อระบบ ไม่จำเป็นต้องเปิดโค้ด |
| 2 | ลำดับนำเสนอ | อธิบายภาพรวม → ข้อมูล → หน้าจอ → Security → Demo |
| 3 | วัตถุประสงค์ | [จุดเริ่มเว็บ](C:/dbwebsec-lab/fixflow-kku/public/index.php:9) และ [การเลือกหน้าจอ](C:/dbwebsec-lab/fixflow-kku/app/pages.php:3) |
| 4 | ฟังก์ชัน User/Admin | [Role helper](C:/dbwebsec-lab/fixflow-kku/app/core.php:71) และ [การจำกัดหน้า Admin](C:/dbwebsec-lab/fixflow-kku/public/index.php:20) |
| 5 | สิทธิ์และเส้นทางสถานะ | [request_status](C:/dbwebsec-lab/fixflow-kku/app/actions.php:67) |
| 6 | ขอบเขตและเทคโนโลยี | [Dockerfile](C:/dbwebsec-lab/fixflow-kku/Dockerfile:1), [Compose](C:/dbwebsec-lab/fixflow-kku/compose.yaml:1) |

### โค้ด A แยกสิทธิ์ User และ Admin

แนวคิดจาก Lab 6 และ 11: ตรวจว่ามีผู้ใช้ที่ Login แล้ว และตรวจ Role ก่อนเข้าถึงข้อมูลหรือคำสั่ง

**แหล่งโค้ด:** [app/core.php](C:/dbwebsec-lab/fixflow-kku/app/core.php:71) · บรรทัด 71–73

```php
function is_admin(): bool { return ($GLOBALS['user']['role'] ?? '') === 'admin'; }
function require_user(): void { if (!$GLOBALS['user']) { redirect('login'); } }
function require_admin(): void { require_user(); if (!is_admin()) { deny(); } }
```

**อธิบายฟังก์ชัน:** `is_admin()` คืน boolean ว่า Role ปัจจุบันเป็น admin หรือไม่; `require_user()` ถ้าไม่มีผู้ใช้จะ redirect ไป Login; `require_admin()` ตรวจ Login ก่อน แล้วถ้าไม่ใช่ Admin เรียก `deny()` ให้ตอบ 403 ฟังก์ชันเหล่านี้เป็น helper ของ FixFlow ส่วน Lab 12 ใช้ชื่อ `require_login()` และ `is_admin($currentRole)`

Role อ่านจากฐานข้อมูลผ่าน `current_user()` ไม่ใช้ค่า role ที่ผู้ใช้ส่งในฟอร์ม และไม่ได้ตัดสินสิทธิ์จากการมีหรือไม่มีเมนูในหน้าจอ

**บทพูด:** “ระบบมีสองบทบาท โดย User ดูและจัดการงานของตนเอง ส่วน Admin ดูภาพรวมและจัดการงานซ่อม โค้ดตรวจ Login และ Role ที่ Server จึงพิมพ์ URL หน้า Admin เองก็ข้ามสิทธิ์ไม่ได้ครับ”

### โค้ด B กฎการเปลี่ยนสถานะ

**แหล่งโค้ด:** [app/actions.php](C:/dbwebsec-lab/fixflow-kku/app/actions.php:67) · บรรทัด 67–73

```php
            require_admin();
            $status=choice(input('status'),STATUSES);
            $allowed=['pending'=>['in_progress','cancelled'],'in_progress'=>['resolved','cancelled'],'resolved'=>[],'cancelled'=>[]];
            if (!in_array($status,$allowed[$r['status']],true)) { throw new HttpError(409,'ไม่สามารถเปลี่ยนเป็นสถานะนี้ได้'); }
            $result=length_rule(input('repair_result'),in_array($status,['resolved','cancelled'])?5:0,5000,'บันทึกการดำเนินงาน');
            query("UPDATE repair_requests SET status=?,repair_result=?,resolved_at=IF(?='resolved',NOW(),NULL),version=version+1 WHERE request_id=?",[$status,$result,$status,$id]);
            audit('status_changed',STATUSES[$r['status']].' → '.STATUSES[$status].($result!==''?' | '.$result:''),$id);
```

**อธิบายฟังก์ชัน:** `require_admin()` จำกัดผู้เปลี่ยนสถานะ; `input()` อ่าน POST แบบ string; `choice()` ตรวจค่าอยู่ใน allowlist; `in_array(..., true)` ตรวจเส้นทางสถานะด้วยชนิดค่าตรงกัน; `length_rule()` ตรวจผลซ่อม/เหตุผล `query()` บันทึก และ `audit()` เพิ่มประวัติ ทั้งหมดอยู่ใน transaction ของ `handle_request_action()`

`pending` ไป `in_progress` หรือ `cancelled`; `in_progress` ไป `resolved` หรือ `cancelled`; ปิดงานและยกเลิกต้องมีข้อความอย่างน้อย 5 ตัวอักษร เมื่อ resolved บันทึก `resolved_at` ข้อมูล version เพิ่มหนึ่งเพื่อให้ตรวจฟอร์มเก่าได้

**บทพูด:** “Admin รับงานจากรอตรวจสอบเป็นกำลังดำเนินการ แล้วปิดงานพร้อมผลซ่อม ส่วน User แก้หรือลบได้เฉพาะงานตัวเองที่ยัง pending กฎนี้ตรวจซ้ำตอนบันทึก ไม่ได้มีแค่ dropdown บนหน้าเว็บครับ”

### ขอบเขตที่ควรอธิบาย

PHP 8.2 กับ Apache สร้าง HTML ฝั่ง Server; MariaDB 10.11 เก็บข้อมูล; MySQLi ติดต่อฐานข้อมูล; JavaScript เสริม Preview/dialog/เมนู ไม่ต้อง build Frontend เว็บพอร์ต 8090 และ phpMyAdmin 8091 ผูกกับ localhost แยก Compose project จาก Lab เดิม รุ่นนี้ไม่มี KKU SSO, อีเมลแจ้งเตือน หรือ Public API

ข้อควรขยายจากสไลด์ 3: Log แก้ไม่ได้ผ่านบัญชีเว็บ `fixflow_app` แต่ผู้ดูแลฐานข้อมูลที่มีสิทธิ์สูงยังแก้ได้ ไม่ใช่หลักฐานว่า Log ไม่มีใครแก้ได้เลย

**คำถามที่ต้องตอบได้:** Authentication ตรวจว่าใคร Login; Authorization ตรวจว่าคนนั้นทำสิ่งนั้นได้ไหม การเรียก `require_admin()` เป็น Authorization ไม่ใช่การตรวจรหัสผ่าน

**ส่งต่อ:** “ต่อไปเป็นโครงสร้างหกตารางและหน้าจอที่ใช้ทำงานกับข้อมูลเหล่านี้ครับ”

## คนที่ 2 สไลด์ 7–12

### ลำดับพูดและโค้ดประกอบ

| สไลด์ | เนื้อหา | เปิดโค้ด |
|---|---|---|
| 7 | ER Model | [Schema](C:/dbwebsec-lab/fixflow-kku/database/01-schema.sql:1), [ER ที่ปรับแล้ว](C:/dbwebsec-lab/fixflow-kku/docs/ER.md) |
| 8 | Data Dictionary | [users](C:/dbwebsec-lab/fixflow-kku/database/01-schema.sql:2), [equipment](C:/dbwebsec-lab/fixflow-kku/database/01-schema.sql:21), [attachments](C:/dbwebsec-lab/fixflow-kku/database/01-schema.sql:54) |
| 9 | Login/สมัคร | [auth_page](C:/dbwebsec-lab/fixflow-kku/app/pages.php:15), [register](C:/dbwebsec-lab/fixflow-kku/app/actions.php:8), [login](C:/dbwebsec-lab/fixflow-kku/app/actions.php:25) |
| 10 | Dashboard User/Admin | [request_scope/dashboard_page](C:/dbwebsec-lab/fixflow-kku/app/pages.php:29) |
| 11 | รายการ ค้นหา กรอง แบ่งหน้า | [requests_page](C:/dbwebsec-lab/fixflow-kku/app/pages.php:47), [pagination](C:/dbwebsec-lab/fixflow-kku/app/pages.php:63) |
| 12 | ฟอร์มแจ้งซ่อม รายละเอียด Timeline | [request_form](C:/dbwebsec-lab/fixflow-kku/app/pages.php:66), [request_page](C:/dbwebsec-lab/fixflow-kku/app/pages.php:80), [บันทึกงาน](C:/dbwebsec-lab/fixflow-kku/app/actions.php:75) |

### โค้ด A ER กับ Foreign Key

แนวคิดฐานข้อมูล/CRUD จาก Lab 4–5 อธิบายความสัมพันธ์จาก SQL จริง ไม่ต้องเรียก CREATE TABLE ว่าฟังก์ชัน PHP

**แหล่งโค้ด:** [database/01-schema.sql](C:/dbwebsec-lab/fixflow-kku/database/01-schema.sql:54) · บรรทัด 54–63

```sql
CREATE TABLE attachments (
 attachment_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 request_id INT UNSIGNED NOT NULL,
 original_name VARCHAR(255) NOT NULL,
 stored_name VARCHAR(80) NOT NULL UNIQUE,
 mime_type VARCHAR(40) NOT NULL,
 file_size INT UNSIGNED NOT NULL,
 uploaded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (request_id) REFERENCES repair_requests(request_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

**อธิบาย:** `attachment_id` เป็น Primary Key ของรูป; `request_id` เป็น Foreign Key ไปงานซ่อม งานหนึ่งมีหลายแถวรูปได้; `original_name` ไว้แสดงชื่อที่ผู้ใช้ส่ง; `stored_name` เป็นชื่อสุ่มจริงและ UNIQUE; MIME/ขนาด/เวลาคือ metadata ฐานข้อมูลไม่ได้เก็บ bytes ภาพในตาราง

| ตาราง | เชื่อมกับอะไรและเก็บอะไร |
|---|---|
| users | ผู้ใช้หนึ่งคนแจ้งหลายงาน เก็บ hash และ Role |
| locations | สถานที่หนึ่งมีอุปกรณ์หลายชิ้น |
| equipment | อ้าง locations และถูกอ้างในหลายงานซ่อม |
| repair_requests | อ้าง users/equipment และเก็บ snapshot สามฟิลด์ |
| attachments | อ้างงานซ่อม เก็บชื่อ/ชนิด/ขนาดรูป |
| activity_logs | อ้างผู้ใช้และงานเมื่อมีข้อมูล ค่า FK เป็น NULL ได้ |

**ต้องแก้คำพูดให้ตรงโค้ด:** ภาพ ER สไลด์ 7 ยังเป็นร่างเก่า เช่น password_hash UNIQUE และเวลาเป็น INT บางจุด ระบบจริง password_hash ไม่เป็น UNIQUE และใช้ DATETIME สไลด์ 8 ใช้ `equipment_code` แต่ชื่อจริงคือ `asset_code`; รูปใช้ `original_name`/`stored_name` ไม่ได้มีคอลัมน์ `file_path` ให้ชี้ Schema จริงเพื่ออธิบายฉบับใช้งาน

**บทพูด:** “รูปจริงอยู่ในที่เก็บไฟล์ ส่วน attachments เก็บข้อมูลอ้างอิง เช่นชื่อเดิม ชื่อสุ่ม และ request_id การมี Foreign Key ทำให้รูปต้องอ้างงานที่มีอยู่ และงานหนึ่งมีรูปหลายรูปได้ครับ”

### โค้ด B สมัครสมาชิกและ Login

จาก Lab 6 ใช้ `password_hash()` ตอนสร้างบัญชี และ `password_verify()` ตอน Login

**แหล่งโค้ด:** [app/actions.php](C:/dbwebsec-lab/fixflow-kku/app/actions.php:17) · บรรทัด 17–21

```php
        db()->begin_transaction();
        try {
            query("INSERT INTO users (username,email,display_name,password_hash,role) VALUES (?,?,?,?,'user')",[$username,$email,$name,password_hash($password,PASSWORD_DEFAULT)]);
            audit('registered','สร้างบัญชีผู้ใช้',null,(int)db()->insert_id);
            db()->commit();
```

**อธิบาย:** `begin_transaction()` เริ่มชุดบันทึก; `password_hash($password, PASSWORD_DEFAULT)` สร้าง hash ไม่เก็บรหัสผ่านตรง ๆ INSERT กำหนด `'user'` ตายตัว; `audit()` บันทึกเหตุการณ์สมัคร; `commit()` ยืนยันทั้งชุด ส่วน Login ใช้ `password_verify($password,$hash)` ที่ [actions.php](C:/dbwebsec-lab/fixflow-kku/app/actions.php:37) คนที่ 3 จะอธิบาย Authn และ Session ต่อ

### โค้ด C Dashboard ตามผู้ใช้

**แหล่งโค้ด:** [app/pages.php](C:/dbwebsec-lab/fixflow-kku/app/pages.php:29) · บรรทัด 29–35

```php
function request_scope(): array { return is_admin()?['r.deleted_at IS NULL',[]]:['r.deleted_at IS NULL AND r.user_id=?',[(int)$GLOBALS['user']['user_id']]]; }
function dashboard_page(): void {
    [$where,$params]=request_scope();
    $counts=array_fill_keys(array_keys(STATUSES),0);
    foreach(rows("SELECT r.status,COUNT(*) AS n FROM repair_requests r WHERE $where GROUP BY r.status",$params) as $r) { $counts[$r['status']]=(int)$r['n']; }
    $total=array_sum($counts);
    $recent=rows("SELECT r.* FROM repair_requests r WHERE $where ORDER BY r.created_at DESC,r.request_id DESC LIMIT 5",$params);
```

**อธิบายฟังก์ชัน:** `request_scope()` คืนเงื่อนไข SQL กับค่าที่ bind แยกกัน Admin อ่านงานที่ไม่ถูกลบทั้งหมด User เพิ่ม `r.user_id=?`; `rows()` อ่านหลายแถว; `array_fill_keys()` เตรียมค่าศูนย์สำหรับทุกสถานะ; SQL COUNT/GROUP BY นับจริง; `array_sum()` รวมจำนวน ไม่ได้ฝังตัวเลขตัวอย่างไว้ใน UI

**บทพูด:** “Dashboard ใช้คำสั่งนับจากงานจริง แต่ใช้ขอบเขตต่างกัน User มีเงื่อนไข user_id ของตนเอง ส่วน Admin ไม่มีเงื่อนไขนั้น จึงเห็นภาพรวมทั้งหมดครับ”

### โค้ด D ค้นหาและแบ่งหน้า

**แหล่งโค้ด:** [app/pages.php](C:/dbwebsec-lab/fixflow-kku/app/pages.php:48) · บรรทัด 48–59

```php
    [$where,$params]=request_scope();
    $search=length_rule(get_value('q'),0,150,'คำค้นหา');
    $status=get_value('status');
    if($status!=='') { choice($status,STATUSES); $where.=' AND r.status=?'; $params[]=$status; }
    if($search!=='') {
        $like='%'.str_replace(['!','%','_'],['!!','!%','!_'],$search).'%';
        $where.=" AND (r.title LIKE ? ESCAPE '!' OR r.description LIKE ? ESCAPE '!' OR r.equipment_snapshot LIKE ? ESCAPE '!' OR CONCAT('FF-',LPAD(r.request_id,5,'0')) LIKE ? ESCAPE '!')";
        array_push($params,$like,$like,$like,$like);
    }
    $count=(int)one("SELECT COUNT(*) AS n FROM repair_requests r WHERE $where",$params)['n'];
    $p=max(1,min(max(1,(int)ceil($count/10)),(int)get_value('p','1')));
    $list=rows("SELECT r.* FROM repair_requests r WHERE $where ORDER BY r.created_at DESC,r.request_id DESC LIMIT ? OFFSET ?",[...$params,10,($p-1)*10]);
```

**อธิบายฟังก์ชัน:** `get_value()` อ่าน GET; `length_rule()` จำกัดคำค้น 150 ตัวอักษร; `choice()` ตรวจสถานะ; `str_replace()` escape wildcard `!`, `%`, `_` ของ LIKE; `array_push()` ใส่คำค้นสี่ตำแหน่ง; `one()` อ่านจำนวนรวม; `ceil()` หาจำนวนหน้า; LIMIT/OFFSET อ่านครั้งละ 10 งาน ทั้งคำค้นและเลขแบ่งหน้าผ่าน Prepared Statement ใน `query()`

`$where` ต่อจากเงื่อนไข SQL ที่โปรแกรมกำหนด ไม่เอาข้อความผู้ใช้มาต่อในโครงสร้าง SQL โดยตรง Person 4 จะชี้ `prepare()` และ `bind_param()` ใน helper ให้เห็น

### ฟอร์มและ Timeline

Form ใช้ POST และ `enctype="multipart/form-data"` เมื่อส่งรูป แนวคิด Form/GET/POST จาก Lab 2; การสร้างแถวงานเป็น INSERT ตาม Lab 4 เพิ่ม validation/security จากบทหลัง `request_page()` อ่านรูปด้วย request_id และอ่าน Log เฉพาะ `request_created`, `request_updated`, `status_changed` มาเรียงตาม log_id เป็น Timeline

การกรองอุปกรณ์ตามสถานที่ใน JavaScript ช่วยหน้าจอ แต่ PHP ยังต้องตรวจ equipment_id อยู่ใน location_id นั้นจริง `URL.createObjectURL()` ทำ Preview รูปใน Browser เป็นส่วน UI ที่เพิ่มในโครงการ ไม่ใช่การอัปโหลดสำเร็จบน Server

**คำถามที่ต้องตอบได้:** Snapshot เก็บชื่ออุปกรณ์/สถานที่/ประเภท ณ เวลาของงาน เพื่อไม่ให้ประวัติเปลี่ยนเมื่อ Admin แก้ทะเบียน ส่วน FK ยังอ้างข้อมูลต้นทางอยู่ด้วย

**ส่งต่อ:** “ถัดไปเป็นการแก้ไข ลบ และการบังคับสิทธิ์ของผู้ใช้ที่ Server ครับ”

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

## คนที่ 4 สไลด์ 19–24

### ลำดับพูดและโค้ดประกอบ

| สไลด์ | เนื้อหา | เปิดโค้ด |
|---|---|---|
| 19 | Least Privilege/SQLi/XSS | [GRANT](C:/dbwebsec-lab/fixflow-kku/database/02-permissions.sh:8), [query/h](C:/dbwebsec-lab/fixflow-kku/app/core.php:20) |
| 20 | Logging/Upload/Transaction | [audit](C:/dbwebsec-lab/fixflow-kku/app/core.php:58), [uploads](C:/dbwebsec-lab/fixflow-kku/app/uploads.php:3), [transaction](C:/dbwebsec-lab/fixflow-kku/app/actions.php:109) |
| 21 | ภาพรวมการสาธิต | อธิบายสิ่งที่ส่ง → สิ่งที่คาด → หลักฐาน Server |
| 22 | สาธิต SQL Injection | [ค้นหา](C:/dbwebsec-lab/fixflow-kku/app/pages.php:52), [prepare/bind/execute](C:/dbwebsec-lab/fixflow-kku/app/core.php:20) |
| 23 | สาธิต Stored/Reflected XSS | [h](C:/dbwebsec-lab/fixflow-kku/app/core.php:31), [รายละเอียด](C:/dbwebsec-lab/fixflow-kku/app/pages.php:86) |
| 24 | แสดงผลและตรวจ HTML ของ XSS | ดู DOM/source ว่าข้อความถูก encode |

### โค้ด A สิทธิ์ฐานข้อมูลเท่าที่เว็บต้องใช้

จาก Lab 8: แยกบัญชีฐานข้อมูลเว็บ ไม่เชื่อมต่อด้วย root

**แหล่งโค้ด:** [database/02-permissions.sh](C:/dbwebsec-lab/fixflow-kku/database/02-permissions.sh:8) · บรรทัด 8–13

```sql
GRANT SELECT, INSERT ON fixflow.users TO 'fixflow_app'@'%';
GRANT SELECT, INSERT, UPDATE ON fixflow.locations TO 'fixflow_app'@'%';
GRANT SELECT, INSERT, UPDATE ON fixflow.equipment TO 'fixflow_app'@'%';
GRANT SELECT, INSERT, UPDATE ON fixflow.repair_requests TO 'fixflow_app'@'%';
GRANT SELECT, INSERT, DELETE ON fixflow.attachments TO 'fixflow_app'@'%';
GRANT SELECT, INSERT ON fixflow.activity_logs TO 'fixflow_app'@'%';
```

**อธิบายคำสั่ง:** `GRANT` ให้สิทธิ์ระดับตาราง; users อ่าน/เพิ่มได้ แต่เว็บไม่มี UPDATE role; งานใช้ UPDATE เพื่อเปลี่ยนสถานะ/soft delete; รูปใช้ DELETE สำหรับถอดรูป; activity_logs อ่าน/เพิ่มได้แต่ UPDATE/DELETE ไม่ได้ ไม่มี CREATE/DROP/ALTER/GRANT สำหรับบัญชีเว็บ

ไฟล์นี้รันตอนติดตั้งโดยบัญชีติดตั้ง ส่วนเว็บอ่าน `DB_USER`/`DB_PASSWORD` จาก environment ใน [db()](C:/dbwebsec-lab/fixflow-kku/app/core.php:14) ต้องแยก “Admin ของเว็บ” กับ “root ของฐานข้อมูล” ให้ชัด เป็นสิทธิ์คนละระบบ

**สาธิต:** Login phpMyAdmin ด้วย `fixflow_app` แล้วดู `SHOW GRANTS FOR CURRENT_USER;` ถ้าจะทดลองปฏิเสธ DELETE โดยไม่แตะข้อมูล ใช้ `DELETE FROM activity_logs WHERE log_id=0;` ซึ่งไม่มีสิทธิ์ DELETE อยู่แล้ว อย่าใช้บัญชี root สาธิตสิทธิ์จำกัด ภาพในสไลด์ 19 ที่พยายาม DELETE users แสดงว่าบัญชีไม่มีสิทธิ์ DELETE users; ยังไม่ใช่หลักฐานเฉพาะเรื่องห้ามแก้ Log

**บทพูด:** “เว็บใช้บัญชี fixflow_app ที่มีสิทธิ์ต่างกันตามตาราง เช่น Log เพิ่มและอ่านได้ แต่แก้หรือลบไม่ได้ จึงลดผลกระทบจากเว็บได้อีกชั้นครับ”

### โค้ด B Prepared Statement

เทียบ Lab 8 `prepare()` → `bind_param()` → `execute()` โดย FixFlow รวมไว้ใน helper

**แหล่งโค้ด:** [app/core.php](C:/dbwebsec-lab/fixflow-kku/app/core.php:20) · บรรทัด 20–28

```php
function query(string $sql, array $params = []): mysqli_stmt {
    $stmt = db()->prepare($sql);
    if ($params) {
        $types = implode('', array_map(fn($x)=>is_int($x) ? 'i' : 's', $params));
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    return $stmt;
}
```

**อธิบายฟังก์ชัน/เมธอด:** `prepare($sql)` เตรียมโครงสร้าง SQL ที่มี `?`; `bind_param($types,...$params)` ผูกข้อมูลแยกจาก SQL; `i` ใช้จำนวนเต็ม `s` ใช้ string ใน helper นี้; `execute()` รันคำสั่ง; `array_map()` สร้างรายการชนิด; `implode()` ต่อชนิดเป็น string; `...` กระจาย array เป็น arguments ไม่เอาเครื่องหมาย quote ของผู้ใช้มาต่อ SQL

`rows()`/`one()` เรียก `get_result()` แล้ว `fetch_all(MYSQLI_ASSOC)`/`fetch_assoc()` คืนข้อมูลเป็น associative array แนวคิดอ่านข้อมูลตรงกับ Lab 4 และ Lab 8

**สาธิตสไลด์ 22:**

1. Login เป็น User ที่มีงานของตนเอง และค้นหาคำปกติเพื่อให้เห็นผลตั้งต้น
2. ใส่ `' OR '1'='1' -- ` ในช่องค้นหางาน แล้วส่ง GET
3. ผลต้องไม่ขยายเป็นงานทั้งหมดและไม่เห็นงานของคนอื่น; เปิดโค้ด LIKE ที่ใช้ `?` และค่า params ที่ [pages.php](C:/dbwebsec-lab/fixflow-kku/app/pages.php:53)
4. ระบบยังใช้เงื่อนไข owner เดิม แม้คำค้นมี quote; การเห็น “ไม่พบข้อมูล” อย่างเดียวไม่พอ ควรแสดง Prepared Statement ประกอบ

ภาพ SQLi ที่ Login ในสไลด์ใช้เป็นตัวอย่างระบบปฏิเสธได้ แต่ชื่อผู้ใช้ของ FixFlow มี regex ซึ่งปฏิเสธอักขระ SQLi ก่อน query ที่ [actions.php](C:/dbwebsec-lab/fixflow-kku/app/actions.php:28) ถ้าต้องการอธิบายผลของ Prepared Statement โดยตรง ช่องค้นหาเหมาะกว่า การบันทึก payload เป็นข้อความในงานพิสูจน์การจัดการ INSERT ไม่ใช่หลักฐาน Login bypass

**บทพูด:** “เครื่องหมาย quote กับ OR ที่ส่งมาเป็นค่าของ parameter จึงไม่กลายเป็นเงื่อนไข SQL ครับ คำสั่งยังมีขอบเขตงานของผู้ใช้เดิม และไม่มีการต่อคำค้นลงใน SQL โดยตรง”

### โค้ด C Output Encoding ป้องกัน XSS

จาก Lab 10 ใช้ `htmlspecialchars()` ขณะนำข้อมูลไปแสดงใน HTML

**แหล่งโค้ด:** [app/core.php](C:/dbwebsec-lab/fixflow-kku/app/core.php:31) · บรรทัด 31–31

```php
function h(mixed $value): string { return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
```

**อธิบายฟังก์ชัน:** `htmlspecialchars()` แปลงอักขระพิเศษ HTML เช่น `<`, `>`, `&`, quote; `ENT_QUOTES` ครอบคลุม quote ทั้งสองแบบ; `ENT_SUBSTITUTE` แทนข้อมูล encoding ผิด; UTF-8 กำหนด encoding; `h()` เป็น helper เรียกสั้น ๆ ใช้กับชื่อ รายละเอียด คำค้น และข้อความ Log ในบริบท HTML/attribute ที่ใส่ quote ไม่ใช่ encoder สำหรับทุกบริบท JavaScript/CSS/URL

JavaScript ที่เติมข้อความ feedback/caption ใช้ `textContent` ใน [app.js](C:/dbwebsec-lab/fixflow-kku/public/assets/app.js:48) ไม่สร้าง HTML จากชื่อไฟล์ ข้อมูลที่เก็บใน DB อาจเป็นข้อความ payload เดิม จุดป้องกันนี้อยู่ที่การแสดงผล

**สาธิตสไลด์ 23–24:** สร้างงานของตนเองแล้วใส่ `<script>alert(1)</script>` ในรายละเอียด บันทึกและเปิดหน้ารายละเอียด ข้อความต้องแสดงเป็นตัวอักษร ต่อด้วยนำข้อความเดียวกันค้นหาเพื่อดู Reflected XSS เปิด Elements หรือ HTML response ดู `&lt;script&gt;...&lt;/script&gt;` และไม่มี script element ที่เกิดจากข้อความนี้ ระบบมี CSP เสริมด้วย จึงอย่าสรุปว่าไม่ขึ้น alert เป็นหลักฐานของ encoding เพียงอย่างเดียว

**บทพูด:** “ข้อมูลที่มีแท็ก script ถูกแสดงเป็นข้อความผ่าน htmlspecialchars ครับ Browser จึงไม่ตีความให้เป็นแท็กที่รันได้ โดยเราตรวจ HTML ประกอบ ไม่ดูแค่ว่ามี alert หรือไม่มี”

### โค้ด D Security Logging

จาก Lab 12 `security_log()` ที่ใช้ INSERT แบบ Prepared Statement ระบบนี้ตั้งชื่อ `audit()`

**แหล่งโค้ด:** [app/core.php](C:/dbwebsec-lab/fixflow-kku/app/core.php:58) · บรรทัด 58–60

```php
function audit(string $action,string $detail='',?int $request=null,?int $actor=null,string $attempt=''): void {
    query('INSERT INTO activity_logs (user_id,request_id,action,detail,username_attempt,ip_address) VALUES (?,?,?,?,?,?)', [$actor ?? ($_SESSION['user_id'] ?? null),$request,$action,mb_substr($detail,0,2000),substr($attempt,0,50),ip()]);
}
```

**อธิบายฟังก์ชัน:** รับ action/detail/request/actor/username_attempt; ใช้ user_id จาก Session เมื่อไม่ได้ส่ง actor; Log ที่ยังไม่ทราบผู้ใช้เก็บ user_id เป็น NULL ได้; `mb_substr()`/`substr()` จำกัดความยาว; `ip()` อ่าน REMOTE_ADDR; `query()` bind ค่าลงตาราง วันเวลาเป็น default ของตาราง ห้ามใส่รหัสผ่าน Session ID หรือ CSRF token ใน detail

ตัวอย่างชื่อ event จริง: `login_success`, `login_failed`, `login_locked`, `login_blocked`, `csrf_rejected`, `access_denied`, `session_expired`, `request_created`, `request_updated`, `request_deleted`, `status_changed` ส่วนหน้า Security Log ต้องผ่าน Admin และแสดงข้อความด้วย `h()` เช่นเดียวกับหน้าอื่น

### โค้ด E Upload และ Transaction

**แหล่งโค้ด:** [app/uploads.php](C:/dbwebsec-lab/fixflow-kku/app/uploads.php:14) · บรรทัด 14–24

```php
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
```

**อธิบายฟังก์ชันที่เชื่อม Lab 12:** `is_uploaded_file()` ยืนยันไฟล์ชั่วคราวมาจาก HTTP upload; `(new finfo(FILEINFO_MIME_TYPE))->file()` อ่าน MIME จากเนื้อหาไฟล์; `random_bytes()`/`bin2hex()` สร้างชื่อสุ่ม ฝั่ง Server เก็บนอก public และเปิดผ่าน endpoint

**ส่วนเพิ่มใน FixFlow:** `getimagesize()` ตรวจขนาดภาพ/ชนิด; `imagecreatefromstring()` decode ภาพจริง; `imagejpeg()`/`imagepng()`/`imagewebp()` เขียนภาพใหม่ตาม MIME ที่อนุญาต เป็นการ re-encode ด้วย GD แทน `move_uploaded_file()` ใน Lab 12 ซึ่งย้ายไฟล์ต้นฉบับโดยตรง คนที่ 6 จะสาธิตไฟล์ปลอมและข้อจำกัดจำนวน/ขนาด

**แหล่งโค้ด:** [app/actions.php](C:/dbwebsec-lab/fixflow-kku/app/actions.php:105) · บรรทัด 105–113

```php
            foreach ($removed as $a) { query('DELETE FROM attachments WHERE attachment_id=?',[(int)$a['attachment_id']]); }
            save_uploads($id,$files);
            audit($action==='request_create'?'request_created':'request_updated',$action==='request_create'?'ส่งรายการแจ้งซ่อม':'แก้ไขรายละเอียดรายการ',$id);
        }
        db()->commit();
    } catch (Throwable $e) {
        db()->rollback(); cleanup_uploads($files);
        if ($e instanceof HttpError && $e->status===403) { audit('access_denied','ปฏิเสธการแก้ไขรายการ'); }
        throw $e;
```

**อธิบายเมธอด:** `begin_transaction()` ที่บรรทัด 56 เริ่มชุดงาน; `commit()` ยืนยันข้อมูลและ Log พร้อมกัน; ถ้าผิดพลาด `rollback()` ยกเลิกการเปลี่ยนฐานข้อมูล แล้ว `cleanup_uploads()` ลบไฟล์ใหม่ที่เตรียมไว้ การ rollback ไม่ได้ย้อน filesystem อัตโนมัติ จึงต้องมี cleanup แยก และไม่ควรอ้างว่าไฟดับทุกจังหวะจะไม่มีไฟล์ตกค้างได้แน่นอน

**ข้อจำกัดที่ควรพูดตามจริง:** ปัจจุบันไม่มี event แยก `upload_rejected`/`download_success` ทุกกรณี การแนบรูปสำเร็จมี metadata ใน attachments และมี `request_created`/`request_updated` ของงาน อย่าอ้างว่าคำขอรูปทุกครั้งและการปฏิเสธไฟล์ทุกครั้งถูกบันทึกเป็น Log แยกแล้ว

**คำถามที่ต้องตอบได้:** Prepared Statement ไม่ป้องกัน XSS; `h()` ไม่ป้องกัน SQLi; validate MIME ไม่ตรวจ owner; transaction ไม่กำหนดสิทธิ์ ต้องใช้แต่ละมาตรการที่จุดของมัน

**ส่งต่อ:** “ต่อไปทดสอบการปลอมคำขอ เปลี่ยน ID งาน และมาตรการป้องกัน Login ถี่กับ Session ครับ”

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

## คนที่ 6 สไลด์ 31–35

### ลำดับพูดและโค้ดประกอบ

| สไลด์ | เนื้อหา | เปิดโค้ด |
|---|---|---|
| 31 | เตรียมปลอม Role ในฟอร์มสมัคร | [validation/register](C:/dbwebsec-lab/fixflow-kku/app/actions.php:8) |
| 32 | ผลสมัครยังเป็น User | [INSERT role ตายตัว](C:/dbwebsec-lab/fixflow-kku/app/actions.php:19), [อ่าน Role จาก DB](C:/dbwebsec-lab/fixflow-kku/app/core.php:68) |
| 33 | ไฟล์ PHP/ไฟล์ปลอม/เกินขนาด | [prepare_uploads](C:/dbwebsec-lab/fixflow-kku/app/uploads.php:3), [ชุดไฟล์ทดสอบ](C:/dbwebsec-lab/fixflow-kku/security-test-kit/README.md) |
| 34 | สรุป Security | ตารางเชื่อมมาตรการกับฟังก์ชันด้านล่าง |
| 35 | ขอบคุณ/ถามตอบ | สรุปผลและเปิดรับคำถาม ไม่ต้องเพิ่มโค้ดใหม่ |

### โค้ด A สมัครได้ Role User เท่านั้น

จาก Lab 6 การสร้างบัญชีใช้ `password_hash()`/Prepared Statement เพิ่มนโยบายว่า public registration กำหนด Role ที่ Server

**แหล่งโค้ด:** [app/actions.php](C:/dbwebsec-lab/fixflow-kku/app/actions.php:19) · บรรทัด 19–20

```php
            query("INSERT INTO users (username,email,display_name,password_hash,role) VALUES (?,?,?,?,'user')",[$username,$email,$name,password_hash($password,PASSWORD_DEFAULT)]);
            audit('registered','สร้างบัญชีผู้ใช้',null,(int)db()->insert_id);
```

**อธิบาย:** SQL ใส่ `'user'` ตายตัวและมี `?` สี่ตัวสำหรับ username/email/display_name/hash ไม่อ่าน `$_POST['role']` มา INSERT การแก้ HTML ไม่เปลี่ยน SQL ฝั่ง Server; `password_hash(...,PASSWORD_DEFAULT)` เก็บ hash; `db()->insert_id` รับ ID บัญชีใหม่เพื่อผูก Log

Role หลัง Login อ่านจาก users ด้วย `current_user()` ไม่เชื่อค่าฟอร์มหรือ query string `role=admin` และสมัครชื่อแสดงผลว่า “Admin” ก็ไม่ทำให้มี Role Admin บัญชี Admin เตรียมผ่านขั้นตอนติดตั้ง ไม่ใช่ฟอร์มสมัครทั่วไป

**สาธิตสไลด์ 31–32:** เปิดหน้าสมัคร F12 → Elements เพิ่ม hidden input ภายใน form: `<input type="hidden" name="role" value="admin">` ระบบจริงไม่มีช่อง role ให้แก้ จึงต้องเพิ่ม field สำหรับ demo สมัครด้วย username/email ใหม่และรหัสผ่านผ่านกฎ จากนั้น Login ตรวจไม่มีเมนู Admin และลองเปิด `index.php?page=logs` ต้องได้ 403 ตรวจเฉพาะ username ที่ใช้ทดสอบด้วย SQL ต่อไปนี้ ไม่เปิดเผย password_hash ในภาพที่ไม่จำเป็น

```sql
SELECT username, display_name, role
FROM users
WHERE username = 'role_demo';
```

ใช้ username `role_demo` เมื่อสมัคร หรือปรับค่าใน SELECT ให้ตรงบัญชีที่ทดสอบ ผล role ต้องเป็น user ภาพหน้าจอในสไลด์เป็นผลรอบเดิม ควรชี้ผลรอบที่กำลังสาธิตประกอบ

**บทพูด:** “ผมเพิ่ม role=admin ในคำขอสมัคร แต่ Server กำหนด user เองใน INSERT ครับ และตอนใช้งานอ่านสิทธิ์จากฐานข้อมูล จึงไม่สามารถเพิ่มสิทธิ์โดยแก้ฟอร์มได้”

### โค้ด B ตรวจไฟล์ที่ Server จากแนวคิด Lab 12

**แหล่งโค้ด:** [app/uploads.php](C:/dbwebsec-lab/fixflow-kku/app/uploads.php:4) · บรรทัด 4–20

```php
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
```

**อธิบายฟังก์ชันและข้อมูล:**

- `$_FILES` มีชื่อ, tmp_name, size, error ของรูปแต่ละไฟล์; `UPLOAD_ERR_OK` คืออัปโหลดสำเร็จ; ไม่เลือกไฟล์ใช้ `UPLOAD_ERR_NO_FILE` และข้ามได้
- `count()` จำกัดไฟล์ในคำขอสูงสุด 5; ระบบตรวจจำนวนรวมรูปเก่าหักรูปที่ลบแล้วบวกรูปใหม่อีกครั้งที่ [actions.php](C:/dbwebsec-lab/fixflow-kku/app/actions.php:98)
- `is_uploaded_file($tmp)` ตรวจไฟล์ชั่วคราวจาก upload จริง ไม่ใช่รับ path ที่ผู้ใช้ส่งมาแล้วเปิดเอง
- `finfo(...)->file($tmp)` ตรวจ MIME จาก bytes ไม่เชื่อ MIME จาก Browser; allowlist รับ image/jpeg, image/png, image/webp
- `getimagesize($tmp)` ตรวจข้อมูลภาพ และจำกัด 12 ล้านพิกเซล; ไม่ควรใช้ฟังก์ชันนี้เพียงตัวเดียวเป็นหลักฐานว่าไฟล์ปลอดภัย
- `file_get_contents()` อ่าน bytes แล้ว `imagecreatefromstring()` ให้ GD decode เป็นภาพ หากอ่านไม่ได้จะปฏิเสธ

**เงื่อนไขจริง:** สูงสุด 5 รูปต่อรายการ รูปละ `5*1024*1024` bytes (5 MiB; หน้าจอเรียก 5 MB) payload รวมจำกัด 28 MiB ที่ `handle_action()` และ PHP config ระบบไม่รับ PDF/SVG ต่างจากตัวอย่าง Lab 12 บางส่วนที่อนุญาต PDF ด้วย

**แหล่งโค้ด:** [app/uploads.php](C:/dbwebsec-lab/fixflow-kku/app/uploads.php:21) · บรรทัด 21–27

```php
            $stored=bin2hex(random_bytes(24)).'.'.$extensions[$mime];
            $target=UPLOAD_DIR.'/'.$stored;
            imagesavealpha($image,true);
            $ok=match($mime) { 'image/jpeg'=>imagejpeg($image,$target,88), 'image/png'=>imagepng($image,$target,7), 'image/webp'=>imagewebp($image,$target,88) };
            imagedestroy($image);
            if (!$ok || filesize($target)>5*1024*1024) { @unlink($target); throw new HttpError(422,'ไม่สามารถจัดเก็บรูปนี้ได้ กรุณาลดขนาดรูป'); }
            $prepared[]=['stored_name'=>$stored,'original_name'=>mb_substr(basename(str_replace('\\','/',$name)),0,255),'mime_type'=>$mime,'file_size'=>filesize($target)];
```

**อธิบายฟังก์ชัน:** `random_bytes(24)` + `bin2hex()` ได้ชื่อสุ่ม 48 ตัว hex; extension เลือกจาก MIME ที่ยืนยันแล้ว; `imagesavealpha()` รักษา alpha; `imagejpeg/png/webp()` เขียนภาพใหม่; `filesize()` ตรวจไฟล์ที่เขียนแล้ว; `basename()` ตัดส่วน directory จากชื่อเดิมเพื่อนำไปแสดง ชื่อเดิมไม่ใช่ path ที่ใช้จัดเก็บ

**ความต่างกับ Lab ที่ควรตอบได้:** Lab 12 ใช้ `pathinfo(...,PATHINFO_EXTENSION)` ตรวจนามสกุล, `finfo`, ชื่อสุ่ม และ `move_uploaded_file()`; FixFlow ตรวจ bytes/decode/re-encode และเลือกนามสกุลจัดเก็บจาก MIME **ไม่ได้มี allowlist ของนามสกุลเดิมโดยตรง** ดังนั้นไฟล์ภาพ PNG จริงที่ตั้งชื่อเดิมเป็น `.php` อาจผ่าน Server แล้วถูกเขียนใหม่เป็น `.png` ได้ แม้ Browser มักไม่ให้เลือกตาม accept; ส่วนโค้ด PHP ที่เปลี่ยนชื่อเป็น `.jpg` ต้องไม่ผ่าน เพราะไม่ใช่ภาพจริง อย่าอ้างว่า “ชื่อเดิมลงท้าย .php ทุกไฟล์ต้องถูกปฏิเสธ”

### สาธิตสไลด์ 33 ให้เห็นว่าตรวจจาก Server

ใช้ไฟล์จาก [security-test-kit](C:/dbwebsec-lab/fixflow-kku/security-test-kit/README.md) ซึ่งมีไฟล์ทดสอบแบบไม่ทำลายระบบ ทดสอบเฉพาะเว็บของกลุ่ม

1. อัปโหลด PNG/JPEG/WebP ที่ถูกต้องให้ผ่านเป็นตัวอย่างตั้งต้น
2. ลองไฟล์ PHP ธรรมดา และ PHP ที่เปลี่ยนชื่อเป็น jpg ต้องถูกปฏิเสธจาก MIME/decode ภาพ ถ้า file picker ไม่ให้เลือก ให้ใช้วิธีทดสอบใน README เพื่อส่ง multipart ไป Server ไม่สรุปจาก picker อย่างเดียว
3. ลอง text ที่ตั้งชื่อ png, SVG, ภาพเกิน 5 MiB และรูปเกิน 5 รูป ต้องปฏิเสธ ตรวจ HTTP response และกลับไปดูว่าไม่มีงาน/รูปเพิ่มบางส่วน
4. เปิดรูปที่ถูกต้องผ่าน `attachment.php?id=...` แล้วลองด้วยอีก User ต้องถูกปฏิเสธ การทดสอบนี้แยกเรื่อง validation ไฟล์กับสิทธิ์เปิดไฟล์

**บทพูด:** “ผมเปลี่ยนชื่อไฟล์ PHP ให้เป็น jpg แต่เนื้อหายังเป็น PHP ครับ Server ตรวจ MIME แล้วอ่านเป็นภาพจริง จึงไม่ผ่าน ถ้าผ่านจะสร้างชื่อสุ่มและเขียนภาพใหม่ไว้ภายนอก public ซึ่งเปิดได้หลังตรวจสิทธิ์เท่านั้น”

การแยก uploads นอกรากเว็บป้องกันการเปิดผ่าน URL โดยตรง ไม่ได้ป้องกันเจ้าของเครื่อง/root ที่มีสิทธิ์ filesystem จากการดูไฟล์ ในเครื่องผู้พัฒนาเห็นรูปใน File Explorer ได้ตามสิทธิ์เครื่อง การกำหนดสิทธิ์ระบบปฏิบัติการ/เข้ารหัสเป็นคนละเรื่อง

### สรุปสไลด์ 34

| มาตรการ | ฟังก์ชัน/จุดจริง | ทำหน้าที่ |
|---|---|---|
| Authentication | password_hash / password_verify | เก็บ hash และตรวจรหัสผ่าน |
| Authorization | require_admin / request_record | ตรวจ Role/เจ้าของ/สถานะ |
| Session | session_set_cookie_params / session_regenerate_id / destroy_login | ตั้ง cookie เปลี่ยน ID และยกเลิก Session |
| Timeout | time / getenv / bootstrap | idle 30 นาทีและ absolute 8 ชั่วโมง |
| SQLi | prepare / bind_param / execute | แยกข้อมูลจากโครงสร้าง SQL |
| XSS | htmlspecialchars / textContent | แสดงข้อมูลเป็นข้อความตามบริบท |
| CSRF | random_bytes / hash_equals / verify_csrf | ตรวจ token ของ Session ใน POST |
| Least Privilege | GRANT รายตาราง | จำกัดบัญชีเว็บ ไม่ใช้ root |
| Validation/Error | filter_var / length_rule / choice / error_log | ตรวจรูปแบบและแยก error ภายใน |
| Upload | is_uploaded_file / finfo / GD / attachment.php | ตรวจไฟล์ เก็บภาพใหม่นอก public และตรวจสิทธิ์อ่าน |
| Logging/บันทึกชนกัน | audit / begin_transaction / commit / rollback / FOR UPDATE / version | เก็บประวัติและตรวจข้อมูลปัจจุบันก่อนบันทึก |

**บทพูดสรุป:** “ระบบใช้แนวทางจาก Lab เชื่อมกันตลอดเส้นทางครับ ตรวจข้อมูลก่อนใช้งาน ผูก parameter ก่อน query ตรวจสิทธิ์ที่ Server แล้ว encode ตอนแสดงผล โดย Log กับ transaction ช่วยตรวจสอบเหตุการณ์และรักษาข้อมูลให้ตรงกัน”

### ปิดสไลด์ 35 และเตรียมตอบคำถาม

**บทพูด:** “ขอบคุณครับ กลุ่มพร้อมเปิดโค้ดและสาธิตเพิ่มเติมตามคำถามครับ”

**คำถามที่ต้องตอบได้:** เหตุใดตรวจทั้ง MIME และ decode? MIME ระบุชนิดแต่ไม่ได้รับรองว่าภาพสมบูรณ์ GD ช่วยอ่านและเขียนใหม่; เหตุใดชื่อสุ่มยังต้องตรวจ owner? ความลับของชื่อไม่ใช่สิทธิ์; ป้องกันทั้งหมดได้ด้วย JavaScript ไหม? ไม่ได้ เพราะผู้ใช้ส่งคำขอเองได้

## หมายเหตุร่วมสำหรับทุกคน

### จุดที่ควรพูดให้ตรงกับโค้ด ไม่ตามภาพอย่างเดียว

| จุดในสไลด์ | คำอธิบายที่ใช้กับระบบจริง |
|---|---|
| 3 Logging | บัญชีเว็บไม่มีสิทธิ์ UPDATE/DELETE Log; ไม่ใช่ Log ที่ root แก้ไม่ได้ |
| 7 ER | ใช้ Schema ที่แก้แล้ว: hash ไม่ UNIQUE, เวลา DATETIME, FK ของ Log เป็น NULL ได้ |
| 8 Dictionary | equipment ใช้ asset_code; รูปใช้ original_name/stored_name ไม่ใช้ file_path |
| 19 Least Privilege | ทดสอบด้วย fixflow_app; DELETE users ไม่ใช่การทดสอบ DELETE activity_logs |
| 20 Upload/Logging | FixFlow re-encode ด้วย GD; ยังไม่มี event upload_rejected/download_success แยกทุกครั้ง |
| 22 SQLi Login | regex ปฏิเสธ username ที่มี payload ก่อน SQL; ช่องค้นหาเหมาะสำหรับแสดง Prepared Statement |
| 23–24 XSS | ตรวจ HTML ที่ encode ด้วย เพราะ CSP ก็ช่วยบล็อก script ได้ |
| 27 ฟอร์มค้าง | หลังรับงาน → 403; version เก่าแต่ยัง pending → 409 |
| 29 Timeout | ต้องมี request หลังรอเพื่อให้ Server ตรวจหมดเวลา; ภาพ config อย่างเดียวไม่พิสูจน์ผล |
| 30 Logout | แท็บอื่นต้องส่ง request ใหม่จึงเห็น Login ไม่ล้าง HTML ทุกแท็บทันที |
| 31–32 Role | หน้าเดิมไม่มีช่อง Role ต้องเพิ่ม field ใน demo; Server INSERT user ตายตัว |
| 33 ไฟล์ปลอม | ปฏิเสธ bytes ที่ไม่ใช่ภาพ; ไม่มี allowlist นามสกุลเดิมทุกกรณี |

### เปิดโค้ด Lab เทียบได้ที่ไหน

เอกสาร Lab เป็นใบงานที่ใช้อ้างอิงแนวคิด โค้ดใน `www/Lab...` เป็นตัวอย่างที่มีอยู่บนเครื่อง ไม่ยืนยันว่าทุกบรรทัดเป็นซอร์สที่อาจารย์เขียนให้ตรง ๆ

| Lab | จุดเทียบและฟังก์ชัน |
|---|---|
| 1–3 | HTML/Form/GET/POST/PHP; [ใบงาน Lab 2](<C:/dbwebsec-lab/Lab1-12/Lab02-Form_GET_POST 2026.docx>) |
| 4–5 | CRUD SELECT/INSERT/UPDATE/DELETE; [ใบงาน Lab 4](<C:/dbwebsec-lab/Lab1-12/Lab04-PHP_MySQL - Create_Read 2026.docx>), [ใบงาน Lab 5](<C:/dbwebsec-lab/Lab1-12/Lab05-PHP_MySQL - Update_Delete 2026.docx>) |
| 6 | [สร้าง hash](C:/dbwebsec-lab/www/Lab06/Lab06_create_user.php:41), [verify/เปลี่ยน Session ID](C:/dbwebsec-lab/www/Lab06/Lab06_login_process.php:28) |
| 7 | [cookie/Session](C:/dbwebsec-lab/www/Lab07/Lab07_config.php:21), [timeout](C:/dbwebsec-lab/www/Lab07/Lab07_auth_check.php:17), [Login ที่นับการล้มเหลว](C:/dbwebsec-lab/www/Lab07/Lab07_login_process.php:30) |
| 8 | [ค้นหาด้วย prepare/bind_param](C:/dbwebsec-lab/www/Lab08/Lab08_search_secure.php:18), สิทธิ์บัญชีฐานข้อมูลในใบงาน |
| 9 | [validation/บันทึก](C:/dbwebsec-lab/www/Lab09/Lab09_add_book_secure.php:98), [h/text_length](C:/dbwebsec-lab/www/Lab09/Lab09_config.php:35) |
| 10 | [htmlspecialchars](C:/dbwebsec-lab/www/Lab10/Lab10_config.php:25), [CSRF ในการลบ](C:/dbwebsec-lab/www/Lab10/Lab10_delete_comment.php:15) |
| 11 | [is_admin/can_modify_comment/verify_csrf_token](C:/dbwebsec-lab/www/Lab11/Lab11_config.php:55) |
| 12 | [require_login/CSRF/security_log](C:/dbwebsec-lab/www/Lab12/Lab12_config.php:68), [ตรวจ MIME/ย้ายไฟล์](C:/dbwebsec-lab/www/Lab12/Lab12_upload_secure.php:65), [endpoint เปิดไฟล์](C:/dbwebsec-lab/www/Lab12/Lab12_download.php:5) |

อย่าอ้างว่า FixFlow ทำเหมือน Lab ทุกบรรทัด เช่น Lab 11 อาจให้ Admin แก้ comment ของทุกคน แต่ FixFlow กำหนด User แก้รายละเอียดเฉพาะงานตัวเอง pending ส่วน Admin เปลี่ยนสถานะ หรือ Lab 7 มีตัวอย่างตรวจ User-Agent/IP ของ Session ซึ่ง FixFlow ไม่ได้บังคับแบบเดียวกัน

### ผลทดสอบที่นำไปอ้างได้ และสิ่งที่ยังต้องทำก่อนขึ้นนำเสนอ

- [ผลชุดทดสอบ Security](C:/dbwebsec-lab/fixflow-kku/security-test-kit/VERIFICATION.md): 30/30 ผ่าน จากรอบทดสอบ HTTP ที่แยกระบบเมื่อ 2 ตุลาคม 2569
- [ผลทดสอบพื้นที่เก็บรูป](C:/dbwebsec-lab/fixflow-kku/docs/PRIVATE_UPLOADS_VERIFICATION.md): 14/14 ผ่าน จากรอบทดสอบ 2 ตุลาคม 2569
- รายงานข้างต้นเป็นผลที่บันทึกไว้ ไม่ใช่การรันทดสอบใหม่วันที่จัดคู่มือนี้ และจำนวนข้อไม่ได้หมายถึงจำนวน Demo บนสไลด์เดียว
- ก่อนนำเสนอให้ซ้อมตามขั้นตอนด้วยบัญชีทดสอบจริง ตั้งต้นงาน pending ใหม่ จด ID งาน/รูป ดู Network และตรวจข้อมูลหลังแต่ละคำขอ อย่าใช้รูปจากการทดสอบเก่าแทนหลักฐานรอบสด
- ข้อความในคู่มือนี้อธิบาย Security ที่พบในโค้ด ไม่รับรองว่าครบเกณฑ์ไฟล์ข้อกำหนดโครงงานฉบับปรับปรุงที่ยังไม่ได้ตรวจ

### แหล่งที่ใช้ตรวจเนื้อหา

1. [FixFlow_KKU.pdf 35 หน้า](C:/Users/Chant/Downloads/FixFlow_KKU.pdf) — ใช้กำหนดลำดับและภาพสาธิต
2. [เอกสาร Lab 1–12](C:/dbwebsec-lab/Lab1-12) และซอร์สตัวอย่างใน `C:/dbwebsec-lab/www/` — ใช้เทียบแนวคิดและฟังก์ชัน
3. [สไลด์สอนบท 12](<C:/Users/Chant/Downloads/12-Secure File Upload and Security Logging.pdf>) — ตรวจเรื่อง validation, MIME, ชื่อสุ่ม, storage นอกเว็บ, endpoint และ Logging; ไฟล์สไลด์สอนบท 1–11 ที่เคยระบุไม่พบใน Downloads ในรอบนี้
4. ซอร์ส FixFlow ปัจจุบัน — ตัวอย่างโค้ดและเลขบรรทัดในคู่มืออ้างจากไฟล์จริงเมื่อ 6 ตุลาคม 2569 เลขบรรทัดอาจเปลี่ยนหากแก้โปรแกรมภายหลัง

### ซ้อมตอบให้เป็นความเข้าใจของตนเอง

แต่ละคนควรตอบได้สี่ข้อ: ฟังก์ชันรับอะไร, ตรวจอะไร, คืนผลหรือบันทึกอะไร, ถ้าตัดออกจะเกิดอะไร จากนั้นเปลี่ยนข้อมูลตัวอย่างหนึ่งครั้งและอธิบายผล เช่นเปลี่ยน token, เปลี่ยน owner ID หรือใช้ version เก่า บทพูดเป็นแนวซ้อม ให้เล่าการทำงานและส่วนที่ตนตรวจ/ปรับจริง อย่าใช้บทพูดยืนยันประวัติการเขียนที่ไม่ได้เกิดขึ้น
