# ผลทดสอบ FixFlow KKU

ตรวจวันที่ **26 กันยายน 2569** บน Windows + Docker Desktop (Linux containers)

**ผ่าน 46/46 กรณี:** Integration/Security 34/34 และ Browser/UI 12/12 ไม่มี JavaScript exception ที่ไม่ได้จัดการในเส้นทางที่ทดสอบ

## สภาพแวดล้อมและหลักฐาน

- ระบบหลัก: `http://localhost:8090`, phpMyAdmin: `http://localhost:8091`
- ระบบทดสอบแยก: `http://127.0.0.1:8190`, Compose project `fixflow-kku-test`, volume/network แยกจากทั้งระบบหลักและ Lab เดิม
- PHP 8.2 + Apache, MariaDB 10.11, Playwright 1.62.1 + Google Chrome แบบ headless
- Desktop: 1440×1100 และ 1366×1000; Mobile emulation: 390×844
- [ผล Integration JSON](../tests/results/integration.json): 2026-09-26 22:01 น. (Asia/Bangkok)
- [ผล Browser JSON](../tests/results/browser.json): 2026-09-26 22:05 น. (Asia/Bangkok)

ไฟล์ JSON เป็นผลลัพธ์ที่สร้างจากการรันจริง ชุดทดสอบและคำสั่งรันซ้ำอยู่ใน `tests/` และ README

## Integration และ Security — 34/34

| กลุ่ม | สิ่งที่ทดสอบ | ผล |
|---|---|---|
| ติดตั้ง | สร้าง stack ทดสอบจากฐานข้อมูลว่าง, มี 6 ตารางและข้อมูลสาธิต, PHP syntax ทุกจุดเข้า | ผ่าน |
| Authentication | Guest เข้า protected page ไม่ได้, สมัครโดยส่ง role=admin แล้วยังเป็น User, Session ID เปลี่ยนหลัง Login | ผ่าน |
| Session | HttpOnly/SameSite, idle timeout, absolute timeout และ Logout ทำให้ Session เดิมในอีกแท็บใช้ไม่ได้ | ผ่าน |
| Login protection | ล้มเหลว 5 ครั้งทำให้พัก 5 นาทีเต็ม และเข้าใหม่ได้หลังพ้นเวลา | ผ่าน |
| Request workflow | สร้างงานพร้อมรูป, แก้ไข pending, รับงาน, ปิดงานพร้อมผลซ่อม และยกเลิกพร้อมเหตุผล | ผ่าน |
| Authorization | User อื่นอ่าน/แก้/ลบงานและดูรูปไม่ได้, รายการค้นหาไม่รั่วข้าม User, User จัดการทะเบียนไม่ได้ | ผ่าน |
| สถานะ | ผู้แจ้งแก้/ลบไม่ได้หลังรับงาน; resolved/cancelled ย้อนสถานะไม่ได้ | ผ่าน |
| SQL Injection | Payload ช่องค้นหาถูกมองเป็นข้อความ ไม่คืนทุกรายการหรือเกิด SQL error | ผ่าน |
| XSS | Stored/Reflected payload ผ่าน HTML encoding และไม่ปรากฏเป็น script ที่รันได้ | ผ่าน |
| CSRF/HTTP | Token ผิด/หายได้ 403 โดยข้อมูลไม่เปลี่ยน, GET ลบไม่ได้, PUT ได้ 405 | ผ่าน |
| Validation | ค่า priority ปลอม, อุปกรณ์ไม่ตรงสถานที่, ข้อมูลแบบ array และ GET ผิดรูปแบบถูกปฏิเสธ | ผ่าน |
| Upload | PNG/JPEG/WebP จริงเปิดดูได้; ไฟล์ปลอม, เกิน 5 MB, เกิน 5 รูป ถูกปฏิเสธ | ผ่าน |
| ลบรูป | เจ้าของงาน pending ลบรูปแล้วแถวฐานข้อมูลกับไฟล์ถูกล้าง รูปเก่าได้ 404 | ผ่าน |
| Soft delete | รายการและรูปเปิดไม่ได้หลังลบ แต่แถวงานและประวัติยังเก็บอยู่ | ผ่าน |
| ทะเบียน | Admin เพิ่มสถานที่/อุปกรณ์ได้ และอุปกรณ์ปิดใช้งานไม่รับรายการใหม่ | ผ่าน |
| Snapshots | เปลี่ยนชื่ออุปกรณ์แล้วงานเดิมยังแสดงชื่อ ณ เวลาแจ้ง | ผ่าน |
| Concurrency | ฟอร์ม version เก่าได้ 409; ส่งแก้ไขพร้อม Admin รับงานแล้วสำเร็จได้เพียงคำขอเดียว | ผ่าน |
| Transactions | จำลองเขียน Log ไม่ได้: ได้ 500 แบบไม่เปิดเผยรายละเอียด และ rollback ทั้งแถวงาน/ไฟล์ใหม่ | ผ่าน |
| DB privileges | บัญชีเว็บสร้างตาราง, แก้/ลบ Log และแก้ Role ไม่ได้ | ผ่าน |
| Private files | `.env`, app, schema, storage และ CLI ไม่เปิดผ่านเว็บ | ผ่าน |
| Persistence | จำนวนข้อมูลและรูปคงเดิมหลัง restart web/db | ผ่าน |

การจำลองเวลาใช้ CLI ในชุดทดสอบเพื่อทำให้ Session เก่าและขยับเวลาการล็อกอิน ไม่ได้ลดเวลาความปลอดภัยของระบบหลัก การจำลอง Log ล้มเหลวถอนสิทธิ์เฉพาะ DB ทดสอบและคืนสิทธิ์ใน `finally`

## Browser/UI — 12/12

| กรณี | ผล |
|---|---|
| หน้า Login บน Desktop และปุ่มแสดง/ซ่อนรหัสผ่าน | ผ่าน |
| Dashboard Admin, กราฟจากข้อมูลจริง และเมนูทะเบียนอุปกรณ์ | ผ่าน |
| หน้า Security Log ของ Admin | ผ่าน |
| Dashboard User ไม่มีเมนู Admin | ผ่าน |
| ฟอร์มกรองอุปกรณ์ตามห้องและ required validation | ผ่าน |
| Timeline รายละเอียดงาน | ผ่าน |
| หน้า Login มือถือไม่มี horizontal page overflow | ผ่าน |
| Dashboard มือถือและเมนูเปิด/ปิด | ผ่าน |
| ฟอร์ม/รายละเอียดปรับขนาดมือถือโดยหน้าไม่ล้น | ผ่าน |
| Keyboard skip link และ prefers-reduced-motion | ผ่าน |
| แจ้งซ่อมผ่าน Browser พร้อมรูป Preview, Lightbox, ยกเลิก/ยืนยันลบ | ผ่าน |
| ไม่มี uncaught JavaScript exception | ผ่าน |

ตรวจภาพจริงเพิ่มเติม: ความชัดของฟอนต์ไทย, หัวตารางตรงกับคอลัมน์, Sidebar, สีสถานะ, ฟอร์มหลายส่วน และการจัดวางมือถือ ภาพบันทึกหลังเอฟเฟกต์จบเพื่อไม่ให้ภาพจางระหว่าง animation

## ภาพหน้าจอ

- [Login Desktop](../tests/results/01-login-desktop.png)
- [Dashboard Admin](../tests/results/02-dashboard-desktop.png)
- [Security Log](../tests/results/03-security-log.png)
- [Dashboard User](../tests/results/04-student-dashboard.png)
- [ฟอร์มแจ้งซ่อม](../tests/results/05-request-form-desktop.png)
- [รายละเอียดและ Timeline](../tests/results/06-request-detail.png)
- [Login มือถือ](../tests/results/07-login-mobile.png)
- [Dashboard มือถือ](../tests/results/08-dashboard-mobile.png)
- [รายละเอียดมือถือ](../tests/results/09-detail-mobile.png)

## ขอบเขตผลทดสอบ

ผลนี้ยืนยันกรณีที่ระบุ ไม่ใช่การรับรองว่าไม่มีช่องโหว่ทุกชนิด Mobile เป็นการจำลอง viewport/การสัมผัสใน Chrome ไม่ใช่การทดสอบบนโทรศัพท์จริงทุกยี่ห้อ ระบบหลักใช้ localhost HTTP จึงทดสอบ HttpOnly/SameSite; ไม่ได้ทดสอบ TLS termination หรือการ deploy ภายนอก ยังไม่ได้ตรวจข้อกำหนดจาก PDF โครงงานฉบับปรับปรุงที่ไม่พบในเครื่อง
