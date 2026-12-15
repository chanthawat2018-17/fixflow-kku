# คู่มือคนที่ 4: สไลด์ 19–24

ชุดอ่านโค้ดและซ้อมนำเสนอ FixFlow KKU ตรวจจากซอร์สจริงเมื่อ 6 ตุลาคม 2569

## คนที่ 4 สไลด์ 19–24

### ลำดับพูดและโค้ดประกอบ

| สไลด์ | เนื้อหา | เปิดโค้ด |
|---|---|---|
| 19 | Least Privilege/SQLi/XSS | [GRANT](C:/dbwebsec-lab/fixflow-kku/database/02-permissions.sh:8), [query/h](C:/dbwebsec-lab/fixflow-kku/app/core.php:20) |
| 20 | Logging/Upload/Transaction | [audit](C:/dbwebsec-lab/fixflow-kku/app/core.php:58), [uploads](C:/dbwebsec-lab/fixflow-kku/app/uploads.php:3), [transaction](C:/dbwebsec-lab/fixflow-kku/app/actions.php:109) |
| 21 | ภาพรวมการสาธิต | อธิบายสิ่งที่ส่ง → สิ่งที่คาด → หลักฐาน Server |
| 22 | สาธิต SQL Injection | [ค้นหา](C:/dbwebsec-lab/fixflow-kku/app/pages.php:52), [prepare/bind/execute](C:/dbwebsec-lab/fixflow-kku/app/core.php:20) |
| 23 | สาธิต Stored/Reflected XSS | [h](C:/dbwebsec-lab/fixflow-kku/app/core.php:31), [รายละเอียด](C:/dbwebsec-lab/fixflow-kku/app/pages.php:86) |
| 24 | แสดงผลและตรวจ HTML ของ XSS | ดู DOM/source ว่าข้อความถูก encode |

### โค้ด A สิทธิ์ฐานข้อมูลเท่าที่เว็บต้องใช้

จาก Lab 8: แยกบัญชีฐานข้อมูลเว็บ ไม่เชื่อมต่อด้วย root

**แหล่งโค้ด:** [database/02-permissions.sh](C:/dbwebsec-lab/fixflow-kku/database/02-permissions.sh:8) · บรรทัด 8–13

```sql
GRANT SELECT, INSERT ON fixflow.users TO 'fixflow_app'@'%';
GRANT SELECT, INSERT, UPDATE ON fixflow.locations TO 'fixflow_app'@'%';
GRANT SELECT, INSERT, UPDATE ON fixflow.equipment TO 'fixflow_app'@'%';
GRANT SELECT, INSERT, UPDATE ON fixflow.repair_requests TO 'fixflow_app'@'%';
GRANT SELECT, INSERT, DELETE ON fixflow.attachments TO 'fixflow_app'@'%';
GRANT SELECT, INSERT ON fixflow.activity_logs TO 'fixflow_app'@'%';
```

**อธิบายคำสั่ง:** `GRANT` ให้สิทธิ์ระดับตาราง; users อ่าน/เพิ่มได้ แต่เว็บไม่มี UPDATE role; งานใช้ UPDATE เพื่อเปลี่ยนสถานะ/soft delete; รูปใช้ DELETE สำหรับถอดรูป; activity_logs อ่าน/เพิ่มได้แต่ UPDATE/DELETE ไม่ได้ ไม่มี CREATE/DROP/ALTER/GRANT สำหรับบัญชีเว็บ

ไฟล์นี้รันตอนติดตั้งโดยบัญชีติดตั้ง ส่วนเว็บอ่าน `DB_USER`/`DB_PASSWORD` จาก environment ใน [db()](C:/dbwebsec-lab/fixflow-kku/app/core.php:14) ต้องแยก “Admin ของเว็บ” กับ “root ของฐานข้อมูล” ให้ชัด เป็นสิทธิ์คนละระบบ

**สาธิต:** Login phpMyAdmin ด้วย `fixflow_app` แล้วดู `SHOW GRANTS FOR CURRENT_USER;` ถ้าจะทดลองปฏิเสธ DELETE โดยไม่แตะข้อมูล ใช้ `DELETE FROM activity_logs WHERE log_id=0;` ซึ่งไม่มีสิทธิ์ DELETE อยู่แล้ว อย่าใช้บัญชี root สาธิตสิทธิ์จำกัด ภาพในสไลด์ 19 ที่พยายาม DELETE users แสดงว่าบัญชีไม่มีสิทธิ์ DELETE users; ยังไม่ใช่หลักฐานเฉพาะเรื่องห้ามแก้ Log

**บทพูด:** “เว็บใช้บัญชี fixflow_app ที่มีสิทธิ์ต่างกันตามตาราง เช่น Log เพิ่มและอ่านได้ แต่แก้หรือลบไม่ได้ จึงลดผลกระทบจากเว็บได้อีกชั้นครับ”

### โค้ด B Prepared Statement

เทียบ Lab 8 `prepare()` → `bind_param()` → `execute()` โดย FixFlow รวมไว้ใน helper

**แหล่งโค้ด:** [app/core.php](C:/dbwebsec-lab/fixflow-kku/app/core.php:20) · บรรทัด 20–28

```php
function query(string $sql, array $params = []): mysqli_stmt {
    $stmt = db()->prepare($sql);
    if ($params) {
        $types = implode('', array_map(fn($x)=>is_int($x) ? 'i' : 's', $params));
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    return $stmt;
}
```

**อธิบายฟังก์ชัน/เมธอด:** `prepare($sql)` เตรียมโครงสร้าง SQL ที่มี `?`; `bind_param($types,...$params)` ผูกข้อมูลแยกจาก SQL; `i` ใช้จำนวนเต็ม `s` ใช้ string ใน helper นี้; `execute()` รันคำสั่ง; `array_map()` สร้างรายการชนิด; `implode()` ต่อชนิดเป็น string; `...` กระจาย array เป็น arguments ไม่เอาเครื่องหมาย quote ของผู้ใช้มาต่อ SQL

`rows()`/`one()` เรียก `get_result()` แล้ว `fetch_all(MYSQLI_ASSOC)`/`fetch_assoc()` คืนข้อมูลเป็น associative array แนวคิดอ่านข้อมูลตรงกับ Lab 4 และ Lab 8

**สาธิตสไลด์ 22:**

1. Login เป็น User ที่มีงานของตนเอง และค้นหาคำปกติเพื่อให้เห็นผลตั้งต้น
2. ใส่ `' OR '1'='1' -- ` ในช่องค้นหางาน แล้วส่ง GET
3. ผลต้องไม่ขยายเป็นงานทั้งหมดและไม่เห็นงานของคนอื่น; เปิดโค้ด LIKE ที่ใช้ `?` และค่า params ที่ [pages.php](C:/dbwebsec-lab/fixflow-kku/app/pages.php:53)
4. ระบบยังใช้เงื่อนไข owner เดิม แม้คำค้นมี quote; การเห็น “ไม่พบข้อมูล” อย่างเดียวไม่พอ ควรแสดง Prepared Statement ประกอบ

ภาพ SQLi ที่ Login ในสไลด์ใช้เป็นตัวอย่างระบบปฏิเสธได้ แต่ชื่อผู้ใช้ของ FixFlow มี regex ซึ่งปฏิเสธอักขระ SQLi ก่อน query ที่ [actions.php](C:/dbwebsec-lab/fixflow-kku/app/actions.php:28) ถ้าต้องการอธิบายผลของ Prepared Statement โดยตรง ช่องค้นหาเหมาะกว่า การบันทึก payload เป็นข้อความในงานพิสูจน์การจัดการ INSERT ไม่ใช่หลักฐาน Login bypass

**บทพูด:** “เครื่องหมาย quote กับ OR ที่ส่งมาเป็นค่าของ parameter จึงไม่กลายเป็นเงื่อนไข SQL ครับ คำสั่งยังมีขอบเขตงานของผู้ใช้เดิม และไม่มีการต่อคำค้นลงใน SQL โดยตรง”

### โค้ด C Output Encoding ป้องกัน XSS

จาก Lab 10 ใช้ `htmlspecialchars()` ขณะนำข้อมูลไปแสดงใน HTML

**แหล่งโค้ด:** [app/core.php](C:/dbwebsec-lab/fixflow-kku/app/core.php:31) · บรรทัด 31–31

```php
function h(mixed $value): string { return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
```

**อธิบายฟังก์ชัน:** `htmlspecialchars()` แปลงอักขระพิเศษ HTML เช่น `<`, `>`, `&`, quote; `ENT_QUOTES` ครอบคลุม quote ทั้งสองแบบ; `ENT_SUBSTITUTE` แทนข้อมูล encoding ผิด; UTF-8 กำหนด encoding; `h()` เป็น helper เรียกสั้น ๆ ใช้กับชื่อ รายละเอียด คำค้น และข้อความ Log ในบริบท HTML/attribute ที่ใส่ quote ไม่ใช่ encoder สำหรับทุกบริบท JavaScript/CSS/URL

JavaScript ที่เติมข้อความ feedback/caption ใช้ `textContent` ใน [app.js](C:/dbwebsec-lab/fixflow-kku/public/assets/app.js:48) ไม่สร้าง HTML จากชื่อไฟล์ ข้อมูลที่เก็บใน DB อาจเป็นข้อความ payload เดิม จุดป้องกันนี้อยู่ที่การแสดงผล

**สาธิตสไลด์ 23–24:** สร้างงานของตนเองแล้วใส่ `<script>alert(1)</script>` ในรายละเอียด บันทึกและเปิดหน้ารายละเอียด ข้อความต้องแสดงเป็นตัวอักษร ต่อด้วยนำข้อความเดียวกันค้นหาเพื่อดู Reflected XSS เปิด Elements หรือ HTML response ดู `&lt;script&gt;...&lt;/script&gt;` และไม่มี script element ที่เกิดจากข้อความนี้ ระบบมี CSP เสริมด้วย จึงอย่าสรุปว่าไม่ขึ้น alert เป็นหลักฐานของ encoding เพียงอย่างเดียว

**บทพูด:** “ข้อมูลที่มีแท็ก script ถูกแสดงเป็นข้อความผ่าน htmlspecialchars ครับ Browser จึงไม่ตีความให้เป็นแท็กที่รันได้ โดยเราตรวจ HTML ประกอบ ไม่ดูแค่ว่ามี alert หรือไม่มี”

### โค้ด D Security Logging

จาก Lab 12 `security_log()` ที่ใช้ INSERT แบบ Prepared Statement ระบบนี้ตั้งชื่อ `audit()`

**แหล่งโค้ด:** [app/core.php](C:/dbwebsec-lab/fixflow-kku/app/core.php:58) · บรรทัด 58–60

```php
function audit(string $action,string $detail='',?int $request=null,?int $actor=null,string $attempt=''): void {
    query('INSERT INTO activity_logs (user_id,request_id,action,detail,username_attempt,ip_address) VALUES (?,?,?,?,?,?)', [$actor ?? ($_SESSION['user_id'] ?? null),$request,$action,mb_substr($detail,0,2000),substr($attempt,0,50),ip()]);
}
```

**อธิบายฟังก์ชัน:** รับ action/detail/request/actor/username_attempt; ใช้ user_id จาก Session เมื่อไม่ได้ส่ง actor; Log ที่ยังไม่ทราบผู้ใช้เก็บ user_id เป็น NULL ได้; `mb_substr()`/`substr()` จำกัดความยาว; `ip()` อ่าน REMOTE_ADDR; `query()` bind ค่าลงตาราง วันเวลาเป็น default ของตาราง ห้ามใส่รหัสผ่าน Session ID หรือ CSRF token ใน detail

ตัวอย่างชื่อ event จริง: `login_success`, `login_failed`, `login_locked`, `login_blocked`, `csrf_rejected`, `access_denied`, `session_expired`, `request_created`, `request_updated`, `request_deleted`, `status_changed` ส่วนหน้า Security Log ต้องผ่าน Admin และแสดงข้อความด้วย `h()` เช่นเดียวกับหน้าอื่น

### โค้ด E Upload และ Transaction

**แหล่งโค้ด:** [app/uploads.php](C:/dbwebsec-lab/fixflow-kku/app/uploads.php:14) · บรรทัด 14–24

```php
            if (!is_string($tmp) || !is_uploaded_file($tmp)) { throw new HttpError(422,'ไฟล์อัปโหลดไม่ถูกต้อง'); }
            $mime=(new finfo(FILEINFO_MIME_TYPE))->file($tmp);
            $extensions=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
            $info=@getimagesize($tmp);
            if (!isset($extensions[$mime]) || !$info || $info['mime']!==$mime || $info[0]*$info[1]>12000000) { throw new HttpError(422,'รับเฉพาะภาพ JPEG, PNG หรือ WebP ขนาดไม่เกิน 12 ล้านพิกเซล'); }
            $image=@imagecreatefromstring(file_get_contents($tmp));
            if (!$image) { throw new HttpError(422,'ไฟล์นี้ไม่ใช่รูปภาพที่สมบูรณ์'); }
            $stored=bin2hex(random_bytes(24)).'.'.$extensions[$mime];
            $target=UPLOAD_DIR.'/'.$stored;
            imagesavealpha($image,true);
            $ok=match($mime) { 'image/jpeg'=>imagejpeg($image,$target,88), 'image/png'=>imagepng($image,$target,7), 'image/webp'=>imagewebp($image,$target,88) };
```

**อธิบายฟังก์ชันที่เชื่อม Lab 12:** `is_uploaded_file()` ยืนยันไฟล์ชั่วคราวมาจาก HTTP upload; `(new finfo(FILEINFO_MIME_TYPE))->file()` อ่าน MIME จากเนื้อหาไฟล์; `random_bytes()`/`bin2hex()` สร้างชื่อสุ่ม ฝั่ง Server เก็บนอก public และเปิดผ่าน endpoint

**ส่วนเพิ่มใน FixFlow:** `getimagesize()` ตรวจขนาดภาพ/ชนิด; `imagecreatefromstring()` decode ภาพจริง; `imagejpeg()`/`imagepng()`/`imagewebp()` เขียนภาพใหม่ตาม MIME ที่อนุญาต เป็นการ re-encode ด้วย GD แทน `move_uploaded_file()` ใน Lab 12 ซึ่งย้ายไฟล์ต้นฉบับโดยตรง คนที่ 6 จะสาธิตไฟล์ปลอมและข้อจำกัดจำนวน/ขนาด

**แหล่งโค้ด:** [app/actions.php](C:/dbwebsec-lab/fixflow-kku/app/actions.php:105) · บรรทัด 105–113

```php
            foreach ($removed as $a) { query('DELETE FROM attachments WHERE attachment_id=?',[(int)$a['attachment_id']]); }
            save_uploads($id,$files);
            audit($action==='request_create'?'request_created':'request_updated',$action==='request_create'?'ส่งรายการแจ้งซ่อม':'แก้ไขรายละเอียดรายการ',$id);
        }
        db()->commit();
    } catch (Throwable $e) {
        db()->rollback(); cleanup_uploads($files);
        if ($e instanceof HttpError && $e->status===403) { audit('access_denied','ปฏิเสธการแก้ไขรายการ'); }
        throw $e;
```

**อธิบายเมธอด:** `begin_transaction()` ที่บรรทัด 56 เริ่มชุดงาน; `commit()` ยืนยันข้อมูลและ Log พร้อมกัน; ถ้าผิดพลาด `rollback()` ยกเลิกการเปลี่ยนฐานข้อมูล แล้ว `cleanup_uploads()` ลบไฟล์ใหม่ที่เตรียมไว้ การ rollback ไม่ได้ย้อน filesystem อัตโนมัติ จึงต้องมี cleanup แยก และไม่ควรอ้างว่าไฟดับทุกจังหวะจะไม่มีไฟล์ตกค้างได้แน่นอน

**ข้อจำกัดที่ควรพูดตามจริง:** ปัจจุบันไม่มี event แยก `upload_rejected`/`download_success` ทุกกรณี การแนบรูปสำเร็จมี metadata ใน attachments และมี `request_created`/`request_updated` ของงาน อย่าอ้างว่าคำขอรูปทุกครั้งและการปฏิเสธไฟล์ทุกครั้งถูกบันทึกเป็น Log แยกแล้ว

**คำถามที่ต้องตอบได้:** Prepared Statement ไม่ป้องกัน XSS; `h()` ไม่ป้องกัน SQLi; validate MIME ไม่ตรวจ owner; transaction ไม่กำหนดสิทธิ์ ต้องใช้แต่ละมาตรการที่จุดของมัน

**ส่งต่อ:** “ต่อไปทดสอบการปลอมคำขอ เปลี่ยน ID งาน และมาตรการป้องกัน Login ถี่กับ Session ครับ”

---

อ่านข้อแก้ไขและแหล่งอ้างอิงร่วมใน `SHARED_NOTES.md` ก่อนซ้อม ดูภาพแต่ละหน้าจาก FixFlow_KKU.pdf ของกลุ่ม ตัวอย่างโค้ดเป็นช่วงจากฟังก์ชันจริง ไม่ใช่ไฟล์ที่นำไปรันเดี่ยว ๆ ได้
