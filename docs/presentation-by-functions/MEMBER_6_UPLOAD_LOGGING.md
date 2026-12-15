# บทพูดคนที่ 6: Secure Upload, เปิดรูป และ Security Logging

แบ่งตามฟังก์ชันจาก Lab และโค้ดจริง ไม่เรียงตามสไลด์ ตรวจเมื่อ 6 ตุลาคม 2569

## คนที่ 6 — Secure Upload, เปิดรูป และ Security Logging

### เปิดโค้ดและเทียบกับ Lab

- FixFlow: [prepare_uploads](C:/dbwebsec-lab/fixflow-kku/app/uploads.php:6), [attachment endpoint](C:/dbwebsec-lab/fixflow-kku/public/attachment.php:5), [audit](C:/dbwebsec-lab/fixflow-kku/app/core.php:58), [Log หลัง rollback](C:/dbwebsec-lab/fixflow-kku/app/actions.php:109)
- Lab: [ตรวจ MIME/ชื่อสุ่ม/ย้ายไฟล์](C:/dbwebsec-lab/www/Lab12/Lab12_upload_secure.php:65), [download ผ่านสิทธิ์](C:/dbwebsec-lab/www/Lab12/Lab12_download.php:23), [security_log](C:/dbwebsec-lab/www/Lab12/Lab12_config.php:96)

### โค้ดที่ชี้ตอนพูด

**แหล่งโค้ด:** [app/uploads.php](C:/dbwebsec-lab/fixflow-kku/app/uploads.php:15) · บรรทัด 15–33

```php
            if (!is_string($name) || $error!==UPLOAD_ERR_OK || ($f['size'][$i] ?? 0)>5*1024*1024) { throw new UploadValidationError('อัปโหลดไม่สำเร็จ รูปแต่ละไฟล์ต้องไม่เกิน 5 MB','upload_size_or_error'); }
            $original=basename(str_replace('\\','/',$name));
            $extension=strtolower(pathinfo($original,PATHINFO_EXTENSION));
            if (!in_array($extension,['jpg','jpeg','png','webp'],true) || preg_match('/(?:^|\.)(?:php\d*|phtml|pht|phar)(?:\.|$)/i',$original)) { throw new UploadValidationError('ชื่อไฟล์ต้องเป็น JPG, JPEG, PNG หรือ WebP และไม่มีนามสกุล PHP ซ้อน','filename_extension'); }
            $tmp=$f['tmp_name'][$i] ?? '';
            if (!is_string($tmp) || !is_uploaded_file($tmp)) { throw new UploadValidationError('ไฟล์อัปโหลดไม่ถูกต้อง','upload_source'); }
            $bytes=file_get_contents($tmp);
            if ($bytes===false) { throw new UploadValidationError('ไม่สามารถอ่านไฟล์อัปโหลดได้','unreadable_file'); }
            if (preg_match('/<\?(?:php\b|=)/i',$bytes)) { throw new UploadValidationError('ไม่รับไฟล์ที่มีโค้ด PHP แม้เปลี่ยนนามสกุลเป็นรูปภาพ','php_content'); }
            $mime=(new finfo(FILEINFO_MIME_TYPE))->file($tmp);
            $extensions=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
            $info=@getimagesize($tmp);
            if (!isset($extensions[$mime]) || !$info || $info['mime']!==$mime || $info[0]*$info[1]>12000000) { throw new UploadValidationError('รับเฉพาะภาพ JPEG, PNG หรือ WebP ขนาดไม่เกิน 12 ล้านพิกเซล','image_type_or_dimensions'); }
            $image=@imagecreatefromstring($bytes);
            if (!$image) { throw new UploadValidationError('ไฟล์นี้ไม่ใช่รูปภาพที่สมบูรณ์','image_decode'); }
            $stored=bin2hex(random_bytes(24)).'.'.$extensions[$mime];
            $target=UPLOAD_DIR.'/'.$stored;
            imagesavealpha($image,true);
            $ok=match($mime) { 'image/jpeg'=>imagejpeg($image,$target,88), 'image/png'=>imagepng($image,$target,7), 'image/webp'=>imagewebp($image,$target,88) };
```

**แหล่งโค้ด:** [public/attachment.php](C:/dbwebsec-lab/fixflow-kku/public/attachment.php:5) · บรรทัด 5–16

```php
    bootstrap(); require_user();
    if ($_SERVER['REQUEST_METHOD']!=='GET') { header('Allow: GET'); throw new HttpError(405,'Method not allowed'); }
    $a=one('SELECT * FROM attachments WHERE attachment_id=?',[integer($_GET['id'] ?? null)]);
    if (!$a) { throw new HttpError(404,'ไม่พบรูปภาพ'); }
    request_record((int)$a['request_id']);
    $path=UPLOAD_DIR.'/'.$a['stored_name'];
    if (!is_file($path)) { throw new HttpError(404,'ไม่พบรูปภาพ'); }
    session_write_close();
    header('Content-Type: '.$a['mime_type']);
    header('Content-Length: '.filesize($path));
    header('Content-Disposition: inline; filename="'.$a['stored_name'].'"');
    readfile($path);
```

**แหล่งโค้ด:** [app/core.php](C:/dbwebsec-lab/fixflow-kku/app/core.php:58) · บรรทัด 58–60

```php
function audit(string $action,string $detail='',?int $request=null,?int $actor=null,string $attempt=''): void {
    query('INSERT INTO activity_logs (user_id,request_id,action,detail,username_attempt,ip_address) VALUES (?,?,?,?,?,?)', [$actor ?? ($_SESSION['user_id'] ?? null),$request,$action,mb_substr($detail,0,2000),substr($attempt,0,50),ip()]);
}
```

**แหล่งโค้ด:** [app/actions.php](C:/dbwebsec-lab/fixflow-kku/app/actions.php:109) · บรรทัด 109–114

```php
        db()->commit();
    } catch (Throwable $e) {
        db()->rollback(); cleanup_uploads($files);
        if ($e instanceof UploadValidationError) { audit('upload_rejected',$e->reason); }
        if ($e instanceof HttpError && $e->status===403) { audit('access_denied','ปฏิเสธการแก้ไขรายการ'); }
        throw $e;
```

### ความหมายของฟังก์ชัน

| ตัวที่ต้องอธิบาย | รับอะไร/ทำอะไร/คืนอะไร |
|---|---|
| $_FILES / UPLOAD_ERR_OK | ข้อมูลชื่อ/ขนาด/error/ไฟล์ชั่วคราว; UPLOAD_ERR_OK คือ upload สำเร็จ ไม่ใช่ไฟล์ปลอดภัยแล้ว |
| is_uploaded_file($tmp) | คืน boolean ว่าไฟล์ชั่วคราวมาจาก HTTP upload จริง |
| new finfo(FILEINFO_MIME_TYPE) / file($tmp) | สร้างตัวตรวจและอ่าน MIME จาก bytes ไม่เชื่อชนิดที่ Browser แจ้ง |
| random_bytes / bin2hex | สร้างชื่อสุ่ม ไม่ใช้ชื่อเดิมจากผู้ใช้เป็นชื่อจัดเก็บจริง |
| pathinfo(...,PATHINFO_EXTENSION) / in_array(...,true) | อ่านนามสกุลเดิมและตรวจ allowlist jpg/jpeg/png/webp ไม่รับ PHP/นามสกุล PHP ซ้อน |
| preg_match() กับ bytes | ปฏิเสธ PHP opening tag แบบ <?php หรือ <?= แม้ชื่อและส่วนต้นไฟล์เป็น PNG |
| basename($name) | ตัดส่วน directory ให้เหลือชื่อไฟล์ ใน FixFlow ใช้จัดรูปชื่อเดิมที่นำไปแสดง |
| move_uploaded_file($tmp,$target) | ฟังก์ชันใน Lab ย้ายไฟล์ upload ไปปลายทาง **FixFlow ใช้ GD เขียนภาพใหม่แทน** |
| header('Content-Type: ...') | แจ้งชนิดของ response หลังตรวจสิทธิ์แล้ว ไม่ได้ตรวจสิทธิ์ด้วยตัวมันเอง |
| readfile($path) | อ่านและส่ง bytes ไฟล์ออก response; ต้องใช้ path ที่ Server กำหนดและผ่านสิทธิ์แล้ว |
| audit(...) | helper INSERT เหตุการณ์แบบ Prepared Statement ตรงแนวคิด security_log() ของ Lab |

**ส่วนเพิ่มจาก Lab:** `getimagesize()` อ่านมิติ/ชนิดภาพ; `imagecreatefromstring()` decode ภาพ; `imagejpeg/png/webp()` เขียนภาพใหม่ด้วย GD; `session_write_close()` ปิดการเขียน Session ก่อนส่งไฟล์เพื่อลดเวลาล็อก Session ไม่ใช่ Logout

### บทพูดต่อเนื่อง

“ส่วนของผมคือ Secure File Upload และ Security Logging ตาม Lab 12 ครับ การอัปโหลดเริ่มจากอ่านข้อมูลใน FILES ตรวจ error และขนาด รูปละไม่เกินห้า MiB จากนั้น is_uploaded_file ตรวจว่าเป็นไฟล์ชั่วคราวที่มาจากการอัปโหลดจริงครับ

เราตรวจนามสกุลเดิมด้วย pathinfo และ allowlist jpg jpeg png webp ก่อนครับ ชื่อ php หรือ php.png ไม่ผ่าน แล้วอ่าน bytes ตรวจ PHP opening tag ด้วย preg_match จึงไม่รับ PHP ที่เปลี่ยนชื่อเป็น png หรือภาพที่ต่อท้ายด้วยโค้ด PHP แม้ส่วนภาพยังอ่านได้ครับ จากนั้น finfo อ่าน MIME จากเนื้อหาไฟล์ และ GD ตรวจว่าภาพสมบูรณ์ก่อนเขียนใหม่ การเปลี่ยนชื่อจึงไม่เปลี่ยนผลตรวจเนื้อหาครับ

Lab ใช้ move_uploaded_file ย้ายไฟล์ที่ตรวจแล้ว ส่วน FixFlow เพิ่มขั้นตอนอ่านและเขียนภาพใหม่ด้วย GD ครับ เราใช้ random_bytes ยี่สิบสี่ไบต์แล้ว bin2hex เป็นชื่อสุ่มสี่สิบแปดตัว นามสกุลเลือกจาก MIME ที่ตรวจแล้ว จึงไม่ใช้ชื่อเดิมจากผู้ใช้เป็นชื่อไฟล์จริง

รูปเก็บนอกรากเว็บใน uploads_fixflow ซึ่ง mount เป็น storage ของ container ผู้ใช้เปิดผ่าน attachment.php โดยส่ง ID รูป Server อ่านข้อมูลรูปและเรียก request_record ตรวจเจ้าของงานหรือ Admin ก่อน จากนั้นค่อยส่ง Content-Type กับ Content-Length และใช้ readfile ส่ง bytes ครับ ชื่อสุ่มอย่างเดียวไม่ใช่การตรวจสิทธิ์ และการเก็บนอก public ป้องกันการเปิดผ่าน URL ไม่ได้ห้ามเจ้าของเครื่องเปิด File Explorer

ส่วน Logging ระบบใช้ helper audit ซึ่งตรงแนวคิด security_log ของ Lab ฟังก์ชันรับ action รายละเอียด และผู้ใช้หรือรายการที่เกี่ยวข้อง แล้ว INSERT ด้วย Prepared Statement ตัวอย่างมี Login สำเร็จ ล้มเหลว CSRF ถูกปฏิเสธ และการเปลี่ยนข้อมูลครับ เราไม่ส่งรหัสผ่าน Session ID หรือ CSRF token ไปเก็บใน Log

Log เปิดดูได้เฉพาะ Admin และข้อความ Log ก็ผ่าน Output Encoding อีกครั้ง บัญชีฐานข้อมูลเว็บอ่านและเพิ่ม Log ได้ แต่แก้หรือลบไม่ได้ตามสิทธิ์ที่คนที่สองอธิบายครับ ถ้าไฟล์ไม่ผ่าน validation จะ rollback งานและข้อมูลรูปพร้อมล้างไฟล์ใหม่ก่อน แล้วบันทึก upload_rejected หลัง rollback เพื่อให้ยังมีหลักฐานเหตุผล เช่น php_content โดยไม่เก็บโค้ดไฟล์ ส่วนระบบยังไม่มี event แยกสำหรับทุกการเปิดรูปครับ”

### สาธิตและคำถามเตรียมตอบ

ใช้ [ชุดไฟล์ทดสอบ](C:/dbwebsec-lab/fixflow-kku/security-test-kit/README.md): ภาพจริงผ่าน; PHP ที่เปลี่ยนชื่อ jpg, text ปลอม png, SVG, ภาพเกินขนาด และรูปเกินจำนวนไม่ผ่าน ตรวจ response จาก Server และตรวจว่าไม่มีข้อมูลเพิ่มบางส่วน จากนั้น Login อีก User แล้วลอง ID รูปของเจ้าของต้อง 403

**ถ้าอาจารย์ถาม “PHP เปลี่ยนชื่อเป็น PNG ผ่านไหม?”** ตอบว่า “ไม่ผ่านครับ ตรวจทั้งนามสกุลเดิมและ bytes โค้ด PHP ที่เปลี่ยนชื่อเป็น png หรือ PNG ที่แฝง PHP opening tag ถูกปฏิเสธก่อนบันทึก ส่วนภาพจริงที่ส่งชื่อ php ก็ไม่ผ่าน allowlist ครับ Server ไม่เห็นประวัติการเปลี่ยนชื่อก่อนส่ง จึงตรวจจากชื่อและเนื้อหาที่ได้รับ”

**ถ้าถาม “ชื่อสุ่มป้องกัน IDOR ไหม?”** ตอบว่า “ไม่ครับ ช่วยเรื่องชื่อชนและไม่ใช้ชื่อผู้ใช้ แต่สิทธิ์อ่านรูปต้องตรวจเจ้าของงานก่อน readfile”

**บทปิด:** “ฟังก์ชันจาก Lab จึงทำงานต่อกันทั้งระบบครับ รับและตรวจข้อมูล ติดต่อฐานข้อมูล ตรวจผู้ใช้และสิทธิ์ encode ข้อความ ตรวจ token จัดการ Session แล้วตรวจไฟล์กับเก็บประวัติ กลุ่มพร้อมเปิดโค้ดและทดสอบเพิ่มเติมตามคำถามครับ”

---

อ่าน `SHARED_NOTES.md` เพื่อดูการแบ่งหน้าที่ แหล่ง Lab และหมายเหตุร่วม ตัวอย่างเป็นช่วงของโค้ด ให้เปิดไฟล์เต็มตามลิงก์เพื่อดูบริบทก่อนซ้อม
