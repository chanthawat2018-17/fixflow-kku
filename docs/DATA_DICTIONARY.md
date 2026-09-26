# Data Dictionary

ฐานข้อมูล `fixflow`, MariaDB 10.11, InnoDB ทุกตาราง, `utf8mb4_unicode_ci`, เวลา Asia/Bangkok (+07:00) PK เป็น AUTO_INCREMENT; FK เป็น UNSIGNED INT ยกเว้น PK ของ Log เป็น UNSIGNED BIGINT

## 1. users

| ฟิลด์ | ชนิด | กฎ/ความหมาย |
|---|---|---|
| user_id | INT UNSIGNED | PK |
| username | VARCHAR(50) | NOT NULL, UNIQUE; a–z, ตัวเลข, underscore 3–50 ตัว; แปลงเป็นตัวพิมพ์เล็ก |
| email | VARCHAR(150) | NOT NULL, UNIQUE; ตรวจรูปแบบอีเมล |
| display_name | VARCHAR(100) | NOT NULL; 2–100 ตัวอักษร |
| password_hash | VARCHAR(255) | NOT NULL; password_hash(PASSWORD_DEFAULT); ไม่กำหนด UNIQUE |
| role | ENUM(user,admin) | NOT NULL, default user; ฝั่งสมัครไม่รับ Role จากผู้ใช้ |
| created_at | DATETIME | NOT NULL, default CURRENT_TIMESTAMP |

รหัสผ่านที่รับต้องอย่างน้อย 12 ตัวอักษรและไม่เกิน 72 ไบต์ เพื่อไม่ให้ bcrypt ตัดข้อมูลเกินขอบเขต ไม่มีการบันทึกรหัสผ่านจริง

## 2. locations

| ฟิลด์ | ชนิด | กฎ/ความหมาย |
|---|---|---|
| location_id | INT UNSIGNED | PK |
| building | VARCHAR(100) | NOT NULL; ชื่ออาคาร 2–100 ตัวอักษร |
| floor | VARCHAR(20) | NOT NULL; ชั้น เช่น 1, G, B1 |
| room | VARCHAR(50) | NOT NULL; ห้องหรือชื่อพื้นที่ |
| description | VARCHAR(500) | NOT NULL, default empty string |
| is_active | TINYINT(1) | NOT NULL, default 1; allowlist 0/1 |
| created_at | DATETIME | NOT NULL, default CURRENT_TIMESTAMP |

UNIQUE แบบร่วม `(building, floor, room)` ป้องกันสถานที่ซ้ำ

## 3. equipment

| ฟิลด์ | ชนิด | กฎ/ความหมาย |
|---|---|---|
| equipment_id | INT UNSIGNED | PK |
| asset_code | VARCHAR(40) | NOT NULL, UNIQUE; 2–40 ตัวอักษร |
| name | VARCHAR(150) | NOT NULL; 2–150 ตัวอักษร |
| type | ENUM | projector / computer / aircon / furniture / network / other |
| location_id | INT UNSIGNED | NOT NULL, FK → locations.location_id |
| status | ENUM | working / broken / maintenance; default working |
| is_active | TINYINT(1) | NOT NULL, default 1; allowlist 0/1 |
| created_at | DATETIME | NOT NULL, default CURRENT_TIMESTAMP |

ประเภทเป็นค่าตายตัว; การปิดใช้งานไม่เปลี่ยนประวัติเดิมและไม่เปลี่ยนสถานะรายการซ่อมอัตโนมัติ

## 4. repair_requests

| ฟิลด์ | ชนิด | กฎ/ความหมาย |
|---|---|---|
| request_id | INT UNSIGNED | PK; แสดงเลขงานด้วย FF- ตามด้วย ID เติม 0 อย่างน้อย 5 หลัก |
| user_id | INT UNSIGNED | NOT NULL, FK → users.user_id; ได้จาก Session เท่านั้น |
| equipment_id | INT UNSIGNED | NOT NULL, FK → equipment.equipment_id |
| title | VARCHAR(150) | NOT NULL; 5–150 ตัวอักษร |
| description | TEXT | NOT NULL; 10–5,000 ตัวอักษร; เก็บข้อความดิบและ encode ตอนแสดง |
| equipment_snapshot | VARCHAR(200) | NOT NULL; รหัสและชื่ออุปกรณ์ ณ เวลาแจ้ง |
| location_snapshot | VARCHAR(200) | NOT NULL; อาคาร ชั้น ห้อง ณ เวลาแจ้ง |
| type_snapshot | ENUM | NOT NULL; ค่าเดียวกับ equipment.type |
| priority | ENUM | low / medium / high / urgent; default medium |
| status | ENUM | pending / in_progress / resolved / cancelled; default pending |
| repair_result | TEXT | NOT NULL; สูงสุด 5,000 ตัวอักษร; บังคับอย่างน้อย 5 เมื่อ resolved/cancelled |
| created_at | DATETIME | NOT NULL, default CURRENT_TIMESTAMP |
| updated_at | DATETIME | NOT NULL, default CURRENT_TIMESTAMP, ON UPDATE CURRENT_TIMESTAMP |
| resolved_at | DATETIME NULL | เวลาปิดงาน resolved |
| deleted_at | DATETIME NULL | เวลาที่เจ้าของซ่อนรายการ pending |
| version | INT UNSIGNED | NOT NULL, default 1; เพิ่มเมื่อแก้ไข เปลี่ยนสถานะ หรือลบ |

Indexes: `(user_id, deleted_at, status)` และ `(status, created_at)` เพิ่มจาก FK indexes

## 5. attachments

| ฟิลด์ | ชนิด | กฎ/ความหมาย |
|---|---|---|
| attachment_id | INT UNSIGNED | PK |
| request_id | INT UNSIGNED | NOT NULL, FK → repair_requests.request_id |
| original_name | VARCHAR(255) | NOT NULL; ชื่อแสดงผล ไม่ใช้ต่อ path |
| stored_name | VARCHAR(80) | NOT NULL, UNIQUE; random 24 bytes เป็น hex + extension ที่ตรวจสอบแล้ว |
| mime_type | VARCHAR(40) | NOT NULL; image/jpeg, image/png, image/webp |
| file_size | INT UNSIGNED | NOT NULL; ไบต์หลัง re-encode สูงสุด 5 MB |
| uploaded_at | DATETIME | NOT NULL, default CURRENT_TIMESTAMP |

เสิร์ฟไฟล์จาก `attachment.php` เฉพาะเจ้าของงานและ Admin เมื่อรายการยังไม่ถูกลบ ไม่รับ path จาก request

## 6. activity_logs

| ฟิลด์ | ชนิด | กฎ/ความหมาย |
|---|---|---|
| log_id | BIGINT UNSIGNED | PK |
| user_id | INT UNSIGNED NULL | FK → users.user_id; NULL หากยังยืนยันตัวตนไม่ได้ |
| request_id | INT UNSIGNED NULL | FK → repair_requests.request_id; NULL สำหรับเหตุการณ์ที่ไม่ใช่งานซ่อม |
| action | VARCHAR(50) | NOT NULL; รหัสเหตุการณ์ที่ระบบกำหนด |
| detail | VARCHAR(2000) | NOT NULL, default empty string; ข้อความประกอบไม่เกิน 2,000 ตัว |
| username_attempt | VARCHAR(50) | NOT NULL, default empty string; ใช้นับ Login attempts |
| ip_address | VARCHAR(45) | NOT NULL; REMOTE_ADDR รองรับ IPv4/IPv6 ไม่เชื่อ X-Forwarded-For โดยอัตโนมัติ |
| created_at | DATETIME | NOT NULL, default CURRENT_TIMESTAMP |

Indexes: `(username_attempt, ip_address, action, created_at)`, `(request_id, log_id)`, `(action, created_at)`

เหตุการณ์: registered, login_success, login_failed, login_locked, login_blocked, logout, session_expired, csrf_rejected, access_denied, request_created, request_updated, request_deleted, status_changed, location_save, equipment_save

Log เก็บรายละเอียดสถานะไม่เกิน 2,000 ตัว ส่วนผลล่าสุดฉบับเต็มยังอยู่ใน `repair_requests.repair_result` หน้าประวัติของ User แสดงเฉพาะกิจกรรมของรายการตนเอง ไม่แสดง IP หรือ Security events

## สิทธิ์บัญชีฐานข้อมูลเว็บ

| ตาราง | SELECT | INSERT | UPDATE | DELETE |
|---|---|---|---|---|
| users | ✓ | ✓ | — | — |
| locations | ✓ | ✓ | ✓ | — |
| equipment | ✓ | ✓ | ✓ | — |
| repair_requests | ✓ | ✓ | ✓ | — |
| attachments | ✓ | ✓ | — | ✓ |
| activity_logs | ✓ | ✓ | — | — |

ไม่มี DDL, GRANT OPTION หรือสิทธิ์ฐานข้อมูลอื่น การจำกัด Role/Ownership ยังต้องทำในแอปพลิเคชัน เพราะ MySQL grants ไม่ได้แยกข้อมูลตาม User ของเว็บ
