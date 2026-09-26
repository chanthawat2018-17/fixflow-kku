# คู่มือสาธิต Security — FixFlow KKU

ใช้เฉพาะ FixFlow บน localhost ของตนเอง เตรียมเบราว์เซอร์ปกติเป็น `student01` และหน้าต่างไม่ระบุตัวตนเป็น `student02` หรือ `admin` ตามหัวข้อ จดเลข FF ของงานที่สร้างไว้เพื่อทดสอบ

## ลำดับนำเสนอ 8–10 นาที

1. เปิด Dashboard: User เห็นเฉพาะงานตนเอง Admin เห็นทั้งหมด แสดงกราฟและตัวกรอง
2. แจ้งซ่อมพร้อมรูป: เลือกห้อง/อุปกรณ์ ระบุปัญหา แล้วดูรายละเอียดกับประวัติ
3. เปลี่ยนเป็น Admin รับงานและบันทึกผล จากนั้นกลับ User ตรวจว่าปุ่มแก้ไข/ลบหายและ endpoint ปฏิเสธการแก้ไขจริง
4. สาธิต SQL Injection, XSS, IDOR และ CSRF ตามขั้นตอนด้านล่าง
5. เปิด Security Log แล้วแสดง Session timeout/การจำกัด Login และสิทธิ์ฐานข้อมูล

## 1. SQL Injection

กรอกช่องค้นหารายการด้วย `' OR 1=1 --` ผลที่คาดหวัง: ค้นหาเป็นข้อความ ไม่เปิดเผยงานของผู้อื่น ไม่แสดง SQL error และไม่คืนทุกรายการ โค้ดอ้างอิง: `app/pages.php` ฟังก์ชัน `requests_page()` และ `app/core.php` ฟังก์ชัน `query()`

ข้อมูลถูกส่งแยกจากคำสั่ง SQL ด้วย MySQLi prepared statements ส่วน status/type ใช้ allowlist การค้นหา LIKE escape `%`, `_` เพื่อให้เป็นการค้นหาข้อความจริง

## 2. Stored / Reflected XSS

สร้างงานใหม่ ใส่รายละเอียด `<script>alert('XSS')</script>` เมื่อเปิดรายละเอียดต้องเห็นข้อความ script เป็นตัวหนังสือ ไม่เกิดกล่อง alert ทำซ้ำกับคำค้นและชื่อไฟล์รูปเพื่อสังเกตว่า attribute และข้อความแสดงอย่างปลอดภัย

ดู `h()` ใน `app/core.php`: `htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')` และ `textContent` ใน `public/assets/app.js` การตรวจความยาวอย่างเดียวไม่ใช่การป้องกัน XSS จึง encode ที่จุดแสดงผลด้วย และมี CSP เสริม

## 3. Unauthorized Access / IDOR

เปิด `student01` สร้างงานใหม่ แล้วจด URL `index.php?page=request&id=N` สลับเป็น `student02` และเปิด URL เดิม รวมทั้ง `page=edit&id=N` ต้องได้ HTTP 403 ทำแบบเดียวกันกับ `attachment.php?id=M` ของรูปในงาน ต้องได้ 403 เช่นกัน

เปลี่ยน `page=logs`, `page=equipment` หรือ `page=locations` ขณะเป็น User ต้องได้ 403 การซ่อนปุ่มเป็น UX เท่านั้น การตรวจสิทธิ์จริงอยู่ใน `request_record()` / `require_admin()` และตรวจซ้ำภายใน transaction ก่อนเขียนข้อมูล

## 4. CSRF

ใช้ `student01` เปิดฟอร์มแก้ไขงาน pending ของตนเอง เปิด Developer Tools → Elements เปลี่ยน hidden input `csrf_token` เป็น `invalid-token` แล้วกดบันทึก ผลที่คาดหวัง: HTTP 403 พร้อมข้อความว่าคำขอไม่ถูกต้อง ข้อมูลในฐานข้อมูลไม่เปลี่ยน

โหลดหน้าใหม่แล้วบันทึกด้วย token ปกติต้องสำเร็จ ทุก POST รวมสร้าง/แก้/ลบ/เปลี่ยนสถานะ/ทะเบียน/Login/Register/Logout ใช้ `random_bytes(32)` และตรวจด้วย `hash_equals()`

## 5. Session Security

- ก่อนและหลัง Login ดู Application → Cookies → `FIXFLOWSESSID`; ค่าต้องเปลี่ยน
- Cookie ต้องเป็น HttpOnly และ SameSite=Lax; Secure ใช้เมื่อเปิด HTTPS (`COOKIE_SECURE=1`) การสาธิต localhost HTTP จึงไม่ตั้ง Secure
- Logout แล้วใช้แท็บอื่นที่เปิดค้างเรียกหน้าเดิม ต้องกลับไปหน้า Login
- หน้า private ส่ง Cache-Control: no-store และไม่บันทึก Session ID ใน Log

เพื่อสาธิต timeout อย่างรวดเร็ว ปรับ `.env` เป็น `IDLE_TIMEOUT=15`, `ABSOLUTE_TIMEOUT=60` แล้วรัน `docker compose up -d web` เข้าสู่ระบบใหม่และทดสอบทั้งกรณีปล่อยเฉย ๆ กับคลิกใช้งานต่อเนื่อง เมื่อสาธิตเสร็จคืนเป็น 1800/28800 และสร้าง container เว็บใหม่

## 6. จำกัดการลอง Login

ใช้บัญชีทดสอบที่สมัครใหม่ กรอกรหัสผิด 5 ครั้ง ครั้งถัดไปแม้กรอกรหัสถูกต้องต้องได้ HTTP 429 และรอ 5 นาทีเต็มก่อนเข้าใหม่ การเปิดแท็บใหม่ไม่ข้ามข้อจำกัด เพราะนับจาก username + IP ในฐานข้อมูล ใช้บัญชีอื่นเพื่อนำเสนอต่อได้ระหว่างรอ

## 7. Least Privilege

เปิด phpMyAdmin ด้วย `fixflow_app` และ `DB_PASSWORD` จาก `.env` แล้วรัน:

```sql
SHOW GRANTS FOR CURRENT_USER;
CREATE TABLE fixflow.should_be_denied (id INT);
UPDATE fixflow.activity_logs SET detail='test' WHERE log_id=0;
DELETE FROM fixflow.activity_logs WHERE log_id=0;
```

คำสั่ง SHOW GRANTS สำเร็จ ส่วนสามคำสั่งหลังต้องถูกปฏิเสธ ไม่มีการใช้ root จากโค้ดเว็บ หากต้องดูผลโดยไม่ทดลองเอง ชุดทดสอบอัตโนมัติตรวจสิทธิ์เหล่านี้ในฐานข้อมูลทดสอบแล้ว

## 8. Validation / รูปแนบ / การบันทึกพร้อมกัน

- ลบ validation ใน HTML แล้วส่งหัวข้อสั้นเกินไปหรือสถานะปลอม: Server ยังต้องปฏิเสธ
- เปลี่ยนชื่อไฟล์ข้อความเป็น `.png` หรือแนบรูปเกินขนาด: ไม่บันทึกงานหรือรูปบางส่วน
- เปิดงานเดียวกันสองแท็บ บันทึกแท็บแรกแล้วบันทึกแท็บที่สอง: HTTP 409 แจ้งให้โหลดข้อมูลใหม่
- ถ้า Admin รับงานก่อน ผู้ใช้ส่งฟอร์มแก้ไขเก่าตามมาต้องถูกปฏิเสธ แม้ปุ่มในแท็บเก่ายังมองเห็น

## หลักฐานที่ควรถ่าย

Dashboard ทั้งสองบทบาท, งานที่มีรูป, Timeline หลังปิดงาน, ผลค้นหา SQLi, XSS ที่แสดงเป็นข้อความ, HTTP 403 จาก IDOR/CSRF, HTTP 429 จาก Login, Cookie flags และผล SHOW GRANTS พร้อม Security Log ที่สัมพันธ์กับการสาธิต
