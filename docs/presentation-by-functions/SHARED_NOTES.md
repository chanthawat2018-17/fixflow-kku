# บทพูดอธิบายฟังก์ชันจาก Lab สำหรับ FixFlow KKU — แบ่ง 6 คน

จัดตามกลุ่มฟังก์ชันที่ทำงานร่วมกัน ไม่ผูกกับเลขสไลด์ และไม่รวม ER Model, Data Dictionary, ปก หรือวัตถุประสงค์ ตรวจจากซอร์ส FixFlow และตัวอย่าง Lab ในเครื่องเมื่อ 6 ตุลาคม 2569

## การแบ่งหน้าที่

| คน | หัวข้อหลัก | Lab | ฟังก์ชัน/เครื่องมือที่รับผิดชอบ |
|---|---|---|---|
| 1 | รับข้อมูล ตรวจข้อมูล และจัดการ Error | 2–3, 9 | $_GET/$_POST, trim, is_string, filter_var, preg_match, mb_strlen, http_response_code, error_log |
| 2 | ติดต่อฐานข้อมูล CRUD, SQLi และ Least Privilege | 4–5, 8 | MySQLi, prepare, bind_param, execute, get_result, fetch_assoc/fetch_all, GRANT |
| 3 | Login, Role และสิทธิ์เจ้าของงาน | 6–7, 10–11 | password_hash, password_verify, require_user, is_admin, require_admin, request_record, การจำกัด Login |
| 4 | XSS และ CSRF ในการเปลี่ยนข้อมูล | 10–11 | htmlspecialchars, random_bytes, bin2hex, hash_equals, csrf_field, verify_csrf |
| 5 | Session, Timeout และ Logout | 6–7 | session_start, session_set_cookie_params, session_regenerate_id, time, session_get_cookie_params, setcookie, session_destroy |
| 6 | Secure Upload, เปิดรูป และ Security Logging | 12 | is_uploaded_file, finfo, random_bytes, basename, header, readfile, audit/security_log |

**วิธีใช้:** แต่ละคนเปิดโค้ดตามลิงก์ อ่านตารางฟังก์ชัน แล้วซ้อมบทพูดต่อเนื่องของตนเอง ขั้นตอนสาธิตเป็นงานของคนที่อธิบายฟังก์ชันนั้น ไม่ต้องแบ่งโค้ดกับ Demo ไปคนละคน

ชื่อ `input()`, `query()`, `h()`, `request_record()`, `destroy_login()`, `audit()` เป็น helper ที่เขียนในระบบ ไม่ใช่ชื่อฟังก์ชันสำเร็จรูปของ PHP ส่วน `prepare()`/`bind_param()` เป็นเมธอด MySQLi; `GRANT` เป็น SQL; `$_GET`, `$_POST`, `$_SESSION`, `$_FILES` เป็นตัวแปร superglobal ให้ใช้คำให้ถูกตอนอธิบาย

ส่วนที่เพิ่มจาก Lab เช่น GD, row lock/version และ SQL GET_LOCK ระบุแยกไว้ เพื่อให้อธิบายได้ว่าโครงการประยุกต์จากสิ่งที่เรียนอย่างไร


## หมายเหตุร่วมสำหรับการซ้อม

- คนที่ 3 รับคำถามตรวจ password/Role/owner และ Login ถี่; คนที่ 5 รับคำถามตั้งแต่สร้าง Session หลังตรวจ Login ผ่าน จน Timeout/Logout
- คนที่ 4 อธิบาย random_bytes เพื่อทำ token; คนที่ 6 อธิบาย random_bytes เพื่อทำชื่อไฟล์ ฟังก์ชันเดียวกันแต่ใช้คนละวัตถุประสงค์
- ให้เปิด Browser profile แยกสำหรับ User A/User B/Admin; สาธิต Logout ใช้สองแท็บ profile เดียวกัน
- โค้ดตัวอย่างเป็นช่วงจากฟังก์ชันจริง ไม่ใช่ไฟล์ที่นำไป execute เดี่ยว ๆ มีลิงก์และเลขบรรทัดสำหรับเปิดบริบทเต็ม
- พื้นฐาน GET/POST, CRUD และ validation อ้าง Lab 2–5/9; hash/session/role อ้าง Lab 6–7/10–11; upload/logging อ้าง Lab 12 ตามตัวอย่างที่มีอยู่ในเครื่อง ไม่ยืนยันว่าทุก helper ชื่อเดียวกับใบงาน
- ถ้าถูกถามสิ่งที่เพิ่มจาก Lab ให้ชี้ว่าเป็นส่วนประยุกต์ เช่น GD, lock/version, GET_LOCK หรือ textContent อย่าเรียกทุกอย่างว่าฟังก์ชันที่อาจารย์ให้ตรง ๆ
- คู่มือนี้ไม่ได้รันทดสอบเว็บใหม่ ผลของการสาธิตต้องตรวจจากรอบที่กลุ่มซ้อมจริง

## แหล่งอ้างอิงที่เปิดทบทวนได้

[ใบงาน Lab 2](<C:/dbwebsec-lab/Lab1-12/Lab02-Form_GET_POST 2026.docx>) · [Lab 4](<C:/dbwebsec-lab/Lab1-12/Lab04-PHP_MySQL - Create_Read 2026.docx>) · [Lab 5](<C:/dbwebsec-lab/Lab1-12/Lab05-PHP_MySQL - Update_Delete 2026.docx>) · [Lab 6](C:/dbwebsec-lab/Lab1-12/Lab06-Login_Logout.docx) · [Lab 7](C:/dbwebsec-lab/Lab1-12/Lab07-Session_Security_Login_Protection.docx) · [Lab 8](<C:/dbwebsec-lab/Lab1-12/Lab08- Database Access Control and SQL Injection Protection.docx>) · [Lab 9](<C:/dbwebsec-lab/Lab1-12/Lab09- Input Validation and Secure Error Handling.docx>) · [Lab 10](<C:/dbwebsec-lab/Lab1-12/Lab10- XSS_ Output Encoding and Secure Data Actions.docx>) · [Lab 11](<C:/dbwebsec-lab/Lab1-12/Lab11- CSRF Protection.docx>) · [Lab 12](<C:/dbwebsec-lab/Lab1-12/Lab12- Secure File Upload and Security Logging.docx>)
