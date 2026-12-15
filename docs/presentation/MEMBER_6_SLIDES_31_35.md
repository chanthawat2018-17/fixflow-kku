# คู่มือคนที่ 6: สไลด์ 31–35

ชุดอ่านโค้ดและซ้อมนำเสนอ FixFlow KKU ตรวจจากซอร์สจริงเมื่อ 6 ตุลาคม 2569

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

---

อ่านข้อแก้ไขและแหล่งอ้างอิงร่วมใน `SHARED_NOTES.md` ก่อนซ้อม ดูภาพแต่ละหน้าจาก FixFlow_KKU.pdf ของกลุ่ม ตัวอย่างโค้ดเป็นช่วงจากฟังก์ชันจริง ไม่ใช่ไฟล์ที่นำไปรันเดี่ยว ๆ ได้
