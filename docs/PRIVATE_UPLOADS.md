# ที่เก็บรูปส่วนตัวตามแนวทาง Lab 12

FixFlow แยกรูปจริงออกจาก `public` ซึ่งเป็นโฟลเดอร์เดียวที่ Apache เสิร์ฟไฟล์ให้ Browser รูปบนเครื่องอยู่ใน `C:\dbwebsec-lab\fixflow-kku\uploads_fixflow` และ Docker ผูกไปที่ `/var/www/storage/uploads`

```text
fixflow-kku/
├── public/                 เว็บและ attachment.php ที่ตรวจสิทธิ์
├── app/uploads.php         ตรวจชนิดภาพ ขนาด ถอดรหัส และเขียนภาพใหม่
└── uploads_fixflow/        รูปจริงชื่อสุ่ม ไม่เปิดให้เรียกจากเว็บโดยตรง
```

การดูรูปต้องผ่าน `attachment.php?id=...` พร้อม Session ผู้ที่ไม่ Login ถูกส่งไปหน้า Login, User ที่ไม่ใช่เจ้าของได้รับ 403, เจ้าของและ Admin เปิดดูได้ รายการที่ถูกลบไม่เปิดให้ดูรูป URL `/uploads/ชื่อรูป`, `/uploads_fixflow/ชื่อรูป` และ `/storage/uploads/ชื่อรูป` ได้ 403 แม้เดาชื่อถูก Apache ไม่อนุญาตให้เสิร์ฟ `/var/www/storage` และไม่ตาม symlink จากโฟลเดอร์ `public`

ชื่อสุ่มช่วยไม่ให้ชนกัน การตรวจสิทธิ์เป็นตัวตัดสินว่าใครอ่านได้ รูปที่แสดงในหน้าเว็บของเจ้าของยังเปิดขนาดใหญ่หรือดูในแท็บใหม่ได้ตามปกติ การแยกโฟลเดอร์ป้องกันการข้ามระบบสิทธิ์ด้วย URL ตรง ไม่ได้ป้องกันผู้ที่มีสิทธิ์อ่านไฟล์บนเครื่องจากการเปิดรูปด้วย Explorer

## การติดตั้งใหม่

เริ่มตาม README ได้เลย Compose สร้างโฟลเดอร์ได้และ startup ให้เว็บเขียนรูปในที่เก็บนี้ `.gitignore` ไม่รวมรูปจริงเข้า Git ส่วน `.dockerignore` ไม่รวมโฟลเดอร์รูปเข้า image การสำรองและย้ายเครื่องต้องสำรองโฟลเดอร์นี้คู่กับฐานข้อมูล

## การย้ายระบบเดิมจาก Docker volume

ทำก่อน recreate container เว็บเดิม เพื่อไม่ให้รูปในฐานข้อมูลหายจากที่เก็บใหม่ เปิด PowerShell ในโฟลเดอร์โปรเจกต์:

```powershell
cd C:\dbwebsec-lab\fixflow-kku
docker compose ps -q web
```

จด ID ที่ได้และตรวจว่า Mount `/var/www/storage/uploads` ยังเป็น `volume` ชื่อ `fixflow-kku_uploads`:

```powershell
docker inspect --format '{{json .Mounts}}' ID_CONTAINER_เดิม
```

หยุดเว็บชั่วคราวเพื่อไม่ให้มีการเพิ่มหรือลบรูประหว่างคัดลอก ฐานข้อมูลและ phpMyAdmin ไม่ต้องหยุด:

```powershell
docker compose stop web
New-Item -ItemType Directory -Force .\uploads_fixflow
docker cp ID_CONTAINER_เดิม:/var/www/storage/uploads/. .\uploads_fixflow
```

คัดลอกลงโฟลเดอร์ว่าง หรือเปรียบเทียบไฟล์ซ้ำก่อนคัดลอก อย่าทับไฟล์ชื่อเดียวกันที่มีเนื้อหาต่างกัน ตรวจว่าจำนวนและ SHA256 ของรูปก่อนและหลังคัดลอกตรงกัน จากนั้น:

```powershell
docker compose up -d --build --no-deps web
```

เปิดรายการเดิมและตรวจรูป เจ้าของกับ Admin ต้องยังดูได้ ส่วน User อื่นและ URL ตรงต้องถูกปฏิเสธ ไม่ต้องเปลี่ยน `stored_name` ในฐานข้อมูลเพราะ path ใน container คงเป็น `/var/www/storage/uploads` เดิม

volume เดิมยังเก็บไว้เป็นสำเนาก่อนย้าย ไม่ลบอัตโนมัติ การอัปโหลดใหม่อยู่เฉพาะ `uploads_fixflow` สำเนาใน volume เดิมจึงไม่ใช่ backup ล่าสุด ถ้าคัดลอกไม่สำเร็จ ให้เริ่ม container เดิมด้วย `docker start ID_CONTAINER_เดิม` ก่อนแก้ปัญหา

## การทดสอบแยก

`tests/compose.test.yaml` แทนรายการ mount ทั้งหมด ให้ระบบ `fixflow-kku-test` ใช้ uploads volume ของตนเอง ชุดทดสอบจึงไม่เขียนหรือลบรูปใน `uploads_fixflow` ของระบบหลัก
