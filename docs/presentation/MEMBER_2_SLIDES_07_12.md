# คู่มือคนที่ 2: สไลด์ 7–12

ชุดอ่านโค้ดและซ้อมนำเสนอ FixFlow KKU ตรวจจากซอร์สจริงเมื่อ 6 ตุลาคม 2569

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

---

อ่านข้อแก้ไขและแหล่งอ้างอิงร่วมใน `SHARED_NOTES.md` ก่อนซ้อม ดูภาพแต่ละหน้าจาก FixFlow_KKU.pdf ของกลุ่ม ตัวอย่างโค้ดเป็นช่วงจากฟังก์ชันจริง ไม่ใช่ไฟล์ที่นำไปรันเดี่ยว ๆ ได้
