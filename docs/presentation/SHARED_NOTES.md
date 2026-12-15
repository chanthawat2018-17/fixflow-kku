# หมายเหตุและแหล่งอ้างอิงร่วมของทั้ง 6 คน

ชุดอ่านโค้ดและซ้อมนำเสนอ FixFlow KKU ตรวจจากซอร์สจริงเมื่อ 6 ตุลาคม 2569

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
