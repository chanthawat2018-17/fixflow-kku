# คู่มือคนที่ 1: สไลด์ 1–6

ชุดอ่านโค้ดและซ้อมนำเสนอ FixFlow KKU ตรวจจากซอร์สจริงเมื่อ 6 ตุลาคม 2569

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

---

อ่านข้อแก้ไขและแหล่งอ้างอิงร่วมใน `SHARED_NOTES.md` ก่อนซ้อม ดูภาพแต่ละหน้าจาก FixFlow_KKU.pdf ของกลุ่ม ตัวอย่างโค้ดเป็นช่วงจากฟังก์ชันจริง ไม่ใช่ไฟล์ที่นำไปรันเดี่ยว ๆ ได้
