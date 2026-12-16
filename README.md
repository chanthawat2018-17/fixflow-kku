# FixFlow KKU

**ระบบแจ้งซ่อมและติดตามสถานะอุปกรณ์ภายในมหาวิทยาลัย**  
Campus Maintenance Request and Tracking System · CP423324 Database & Web Security

เว็บ PHP + MySQLi ภาษาไทย แยก User/Admin ใช้ 6 Entity ตาม ER ที่ปรับแก้ พร้อม Docker, ข้อมูลสาธิต และชุดทดสอบ Security เว็บทำงานโดยไม่ต้อง build JavaScript และไม่เรียก CDN หรือบริการภายนอกขณะใช้งาน

## เริ่มใช้งานบน Windows

ติดตั้งและเปิด Docker Desktop ให้พร้อมใช้ Linux containers จากนั้นโคลนโปรเจกต์และรันคำสั่งใน PowerShell

```powershell
git clone https://github.com/chanthawat2018-17/fixflow-kku.git
Set-Location fixflow-kku
powershell -ExecutionPolicy Bypass -File .\setup.ps1
```

สคริปต์สร้าง `.env` พร้อมรหัสผ่านฐานข้อมูลแบบสุ่มเมื่อยังไม่มีไฟล์ และเริ่มบริการพร้อมข้อมูลสาธิต ครั้งแรกต้องใช้อินเทอร์เน็ตดาวน์โหลด Docker images และส่วนเสริม PHP

| บริการ | URL |
|---|---|
| FixFlow KKU | http://localhost:8090 |
| phpMyAdmin สำหรับพัฒนา | http://localhost:8091 |

| บทบาท | Username | Password เริ่มต้น |
|---|---|---|
| Admin | `admin` | `FixFlow@2026!` |
| User 1 | `student01` | `Student@2026!` |
| User 2 | `student02` | `Student@2026!` |

บัญชีเหล่านี้เป็นบัญชีสาธิต ข้อมูลอาคารและอุปกรณ์เป็นตัวอย่าง ไม่ใช่ทะเบียนอุปกรณ์จริงของมหาวิทยาลัย เปลี่ยน `ADMIN_PASSWORD` / `DEMO_PASSWORD` ใน `.env` **ก่อนติดตั้งครั้งแรก** หากต้องการใช้รหัสอื่น การแก้ `.env` ภายหลังไม่เปลี่ยนรหัสบัญชีที่สร้างแล้ว

phpMyAdmin ไม่ล็อกอิน root อัตโนมัติ ใช้ `fixflow_app` กับค่า `DB_PASSWORD` ใน `.env` เพื่อดูข้อมูลด้วยสิทธิ์จำกัด ส่วน root ใช้เฉพาะงานติดตั้ง/ดูแลฐานข้อมูล ไม่ได้ส่งรหัส root ให้ container เว็บ

## เปิด/ปิดระบบ

รันจากโฟลเดอร์โปรเจกต์นี้เสมอ:

```powershell
docker compose --profile tools up -d --build
docker compose ps
docker compose logs --tail 30 web
docker compose stop
docker compose --profile tools down
```

`stop` และ `down` ไม่ลบ named volumes; ฐานข้อมูลและ Session จะยังอยู่ ส่วนรูปอยู่ในโฟลเดอร์ `uploads_fixflow` บนเครื่อง การเริ่มใหม่ไม่สร้างข้อมูลสาธิตซ้ำ อย่าใช้ `down -v` หากต้องการเก็บฐานข้อมูล ทั้งโปรเจกต์ใช้ชื่อ `fixflow-kku` แยกจาก Lab เดิมและไม่เผยพอร์ตฐานข้อมูลออกสู่เครื่อง host

หากไม่ต้องการ phpMyAdmin ใช้ `docker compose up -d --build` ซึ่งไม่เปิด profile `tools` หากมีบริการอื่นใช้พอร์ต 8090/8091 ให้เปลี่ยนเฉพาะพอร์ตฝั่ง host ใน `compose.yaml`

Linux/macOS: คัดลอก `.env.example` เป็น `.env`, แทนรหัสฐานข้อมูลด้วยค่าสุ่มที่เป็นตัวอักษร/ตัวเลข/underscore แล้วรันคำสั่ง Docker Compose เดียวกัน

## ความสามารถ

- **User:** สมัครสมาชิก, Login/Logout, ดู Dashboard เฉพาะตนเอง, ค้นหา/กรอง/แบ่งหน้า, แจ้งซ่อมพร้อมรูป, ดูผลการซ่อมและลำดับเหตุการณ์
- แก้ไขรายละเอียด รูป หรือซ่อนรายการได้เฉพาะเจ้าของรายการและสถานะ `pending`
- **Admin:** ดูรายการทั้งหมด, รับงาน, ปิดงานพร้อมผลการซ่อม, ยกเลิกพร้อมเหตุผล, จัดการสถานที่/อุปกรณ์ และอ่าน Security Log
- สถานะ: `pending → in_progress → resolved`; ยกเลิกจาก pending/in_progress ได้ สถานะ resolved/cancelled ไม่เปิดย้อนกลับ
- ประเภทตายตัว: projector, computer, aircon, furniture, network, other
- สถานะอุปกรณ์ working/broken/maintenance จัดการแยกจากสถานะงาน ไม่ปรับอัตโนมัติเมื่อมีหลายงานอ้างอุปกรณ์เดียวกัน
- อุปกรณ์/สถานที่มีการปิดใช้งานแทนการลบ ผู้แจ้งยังแก้รายละเอียดงาน pending ที่อ้างอุปกรณ์เดิมได้ แม้อุปกรณ์นั้นปิดใช้งานแล้ว
- รูป JPEG/PNG/WebP สูงสุด 5 รูปต่อรายการ รูปละ 5 MB และไม่เกิน 12 ล้านพิกเซล ภาพผ่านการ decode/re-encode ก่อนบันทึกเพื่อตัดข้อมูลแฝง ขนาดรวม POST สูงสุด 28 MB
- UI สีอิฐ–ทอง, ฟอนต์ Noto Sans Thai แบบเก็บในโปรเจกต์, SVG วาดสำหรับ FixFlow, รองรับมือถือ, Preview รูป, Lightbox, หน้าต่างยืนยันลบ, เอฟเฟกต์ และ reduced motion

## โครงสร้างโปรเจกต์

```text
app/          ฐานข้อมูล, Session, สิทธิ์, validation, transactions, views
public/       จุดเข้าถึงจากเว็บเท่านั้น (index.php, attachment.php, assets)
uploads_fixflow/ รูปอัปโหลดจริง แยกจาก public ไม่ส่งขึ้น GitHub
database/     01-schema.sql และบัญชีฐานข้อมูลพร้อมสิทธิ์จำกัด
docker/       PHP, Apache และ startup configuration
bin/          CLI สร้างข้อมูลสาธิตและตัวช่วยทดสอบ (ไม่อยู่ใน document root)
docs/         ER, Data Dictionary, คู่มือสาธิต Security และผลทดสอบ
tests/        integration/browser tests และ Docker override แยกชุดทดสอบ
```

ไฟล์รูปอยู่ที่ `C:\dbwebsec-lab\fixflow-kku\uploads_fixflow` และ Docker ผูกเข้า `/var/www/storage/uploads` นอก document root `/var/www/html` ตามแนวทาง Lab 12 เปิดจากเว็บผ่าน `attachment.php?id=...` เท่านั้น ซึ่งตรวจ Login และเจ้าของรายการหรือ Admin ก่อนอ่านไฟล์ทุกครั้ง Apache ปฏิเสธ URL `/uploads/`, `/uploads_fixflow/` และ `/storage/` รวมถึงปิดการตาม symlink จากโฟลเดอร์เว็บ

รูปยังแสดงในหน้าแจ้งซ่อมสำหรับผู้มีสิทธิ์ตามปกติ การเปิด `attachment.php?id=...` ในแท็บใหม่ยังต้องตรวจสิทธิ์ การแยกโฟลเดอร์ไม่ได้ห้ามเจ้าของเครื่องหรือผู้ที่มีสิทธิ์อ่านไฟล์บน Windows เปิดรูปผ่าน Explorer การควบคุมกรณีนั้นต้องใช้สิทธิ์ Windows และบัญชีผู้ใช้เครื่องแยกต่างหาก

รูปไม่ถูกส่งขึ้น GitHub และไม่รวมใน Docker build context เมื่อสำรองระบบให้สำรองทั้งฐานข้อมูลและโฟลเดอร์ `uploads_fixflow` การ Clone จาก GitHub มีเฉพาะโฟลเดอร์ว่างและไม่มีรูปจริง

สำหรับระบบเก่าที่เก็บรูปใน named volume `fixflow-kku_uploads` ต้องคัดลอกรูปจาก container เดิมก่อนสร้าง web container ใหม่ตาม [วิธีย้ายที่เก็บรูป](docs/PRIVATE_UPLOADS.md) volume เดิมคงไว้เป็นสำเนาก่อนย้าย ไม่ใช่ที่เก็บรูปใหม่

บนเครื่องนี้ย้ายรูปเดิมแล้วเมื่อ 2 ตุลาคม 2569 โดยตรวจ SHA256 ตรงกันก่อนเปลี่ยน mount ดู [ผลตรวจที่เก็บรูปแยก](docs/PRIVATE_UPLOADS_VERIFICATION.md) สำหรับสิทธิ์เปิดรูป URL ตรง และการทดสอบแยกจากเว็บหลัก

## การตั้งค่า

| ตัวแปร `.env` | ค่าเริ่มต้น/หน้าที่ |
|---|---|
| `DB_ROOT_PASSWORD` | สุ่มระหว่าง setup; ใช้ใน container ฐานข้อมูลเท่านั้น |
| `DB_PASSWORD` | สุ่มระหว่าง setup; บัญชี `fixflow_app` |
| `ADMIN_PASSWORD` | รหัสผ่าน Admin ที่สร้างครั้งแรก |
| `DEMO_PASSWORD` | รหัสผ่าน User สาธิตที่สร้างครั้งแรก |
| `SEED_DEMO` | `1` สร้างข้อมูลสาธิต; `0` สร้างเฉพาะ Admin บนฐานข้อมูลว่าง |
| `IDLE_TIMEOUT` | `1800` วินาที ไม่มีการใช้งาน 30 นาที |
| `ABSOLUTE_TIMEOUT` | `28800` วินาที อายุ Session สูงสุด 8 ชั่วโมง |
| `COOKIE_SECURE` | `0` สำหรับ localhost HTTP; `1` เมื่อนำไปใช้กับ HTTPS |

เปลี่ยนค่าที่ใช้ขณะรันแล้วสั่ง `docker compose up -d web` เพื่อสร้าง container ด้วย environment ใหม่ ค่าเวลาต้องเป็นจำนวนเต็มบวก

## การออกแบบ Security

ใช้ Prepared Statements, HTML output encoding, server-side RBAC + ownership, CSRF สำหรับทุก POST รวม Login/Register/Logout, Session strict mode และ regenerate หลัง Login, HttpOnly/SameSite cookie, timeout สองแบบ และจำกัด Login 5 ครั้งต่อคู่ username/IP

การ Login ล้มเหลวครั้งที่ 5 สร้างเหตุการณ์ `login_locked`; คำขอที่ตามมาถูกพัก 5 นาทีเต็มโดยไม่นับคำขอที่ถูกบล็อกมาต่อเวลาพัก ใช้ database advisory lock ป้องกันการลองพร้อมกันข้ามข้อจำกัด

การแก้ข้อมูลและ Log อยู่ใน transaction เดียวกัน ใช้ row lock + version ป้องกันการเขียนทับจากฟอร์มเก่า เมื่อบันทึก Log ไม่สำเร็จ การเปลี่ยนข้อมูลจะถูก rollback และรูปใหม่ถูกล้าง หาก process ถูก kill ระหว่างเขียนรูปกับ commit อาจเหลือไฟล์ที่ไม่มีแถวอ้างอิง แต่ไฟล์ดังกล่าวเปิดจากเว็บไม่ได้ และไม่ถูกนำมาแสดง

Log ไม่เก็บ password, session ID หรือ CSRF Token บัญชีเว็บอ่าน/เพิ่ม Log ได้ แต่ UPDATE/DELETE ไม่ได้ ไม่มีหน้าลบ Log และไม่มีสิทธิ์ CREATE/DROP/ALTER/GRANT หรือแก้ Role ของ users

ระบบนี้เตรียมสำหรับสาธิตบน localhost ไม่มี KKU SSO, การยืนยันอีเมล, การกู้รหัสผ่าน หรือบริการแจ้งเตือนภายนอก หากเผยแพร่จริงต้องจัด HTTPS, เปลี่ยนบัญชีสาธิต และกำหนดวิธีสำรองข้อมูล/ระยะเวลาเก็บ Log ตามการใช้งานจริง

## เอกสารประกอบ

- [ER และความสัมพันธ์ 6 Entity](docs/ER.md)
- [Data Dictionary และสิทธิ์ฐานข้อมูล](docs/DATA_DICTIONARY.md)
- [ลำดับสาธิต Security](docs/SECURITY_DEMO.md)
- [รายงานผลการทดสอบ](docs/TEST_REPORT.md)
- [คู่มืออธิบายโค้ดสำหรับสมาชิก 6 คน](docs/PRESENTATION_6_MEMBERS.md)
- [วิธีจัดเก็บและย้ายรูปแนบ](docs/PRIVATE_UPLOADS.md)

อ้างอิงแนวคิดจากสไลด์วิชาเรื่อง PHP/MySQL, Login/Logout, Session Security, SQL Injection, Input Validation, XSS และ Authorization/CSRF การใช้ 6 Entity และประเภทอุปกรณ์ตายตัวเป็นข้อสรุปจากผู้ใช้ **ยังไม่ได้ตรวจไฟล์ข้อกำหนดโครงงานฉบับปรับปรุงที่ไม่พบในเครื่อง**

## รันชุดทดสอบ

Node.js ใช้เฉพาะชุดทดสอบ ไม่จำเป็นต่อการเปิดเว็บ ชุดเบราว์เซอร์ใช้ Google Chrome ที่ติดตั้งในเครื่อง

```powershell
# รันจากโฟลเดอร์ fixflow-kku
npm install
docker compose -p fixflow-kku-test -f compose.yaml -f tests/compose.test.yaml up -d --build
npm test
npm run test:browser
docker compose -p fixflow-kku-test -f compose.yaml -f tests/compose.test.yaml stop
```

ชุดทดสอบใช้พอร์ต 8190 กับฐานข้อมูล/รูป/Session คนละ volume กับระบบหลัก สร้างข้อมูลทดสอบใหม่ในแต่ละรอบและเก็บไว้ในชุดทดสอบเท่านั้น การทดสอบ transaction จำลองข้อผิดพลาดโดยถอน/คืนสิทธิ์เขียน Log **เฉพาะฐานข้อมูลทดสอบ**; ไม่มีคำสั่งดังกล่าวในเว็บที่ผู้ใช้เรียกได้

Browser tests อ่านหน้าระบบหลักเพื่อบันทึกภาพ และทดสอบเพิ่ม/ลบรายการผ่าน UI ในชุดทดสอบที่ 8190 ผล JSON และ PNG อยู่ใน `tests/results/`

## เครดิต

Noto Sans Thai จากโครงการ Google Fonts ใช้ SIL Open Font License 1.1; ใบอนุญาตอยู่ที่ `public/assets/fonts/OFL.txt` ภาพอาคารและตรา FixFlow เป็น SVG ที่สร้างสำหรับโปรเจกต์นี้ ไม่ใช่ตราสัญลักษณ์ทางการของมหาวิทยาลัย
