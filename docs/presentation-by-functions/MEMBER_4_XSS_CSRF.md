# บทพูดคนที่ 4: XSS และ CSRF

แบ่งตามฟังก์ชันจาก Lab และโค้ดจริง ไม่เรียงตามสไลด์ ตรวจเมื่อ 6 ตุลาคม 2569

## คนที่ 4 — XSS และ CSRF

### เปิดโค้ดและเทียบกับ Lab

- FixFlow: [h/Output Encoding](C:/dbwebsec-lab/fixflow-kku/app/core.php:31), [CSRF field/verify](C:/dbwebsec-lab/fixflow-kku/app/core.php:74), [สร้าง token](C:/dbwebsec-lab/fixflow-kku/app/core.php:103), [ตรวจทุก POST action](C:/dbwebsec-lab/fixflow-kku/app/actions.php:6)
- Lab: [htmlspecialchars](C:/dbwebsec-lab/www/Lab10/Lab10_config.php:25), [สร้าง token](C:/dbwebsec-lab/www/Lab11/Lab11_config.php:52), [verify_csrf_token](C:/dbwebsec-lab/www/Lab11/Lab11_config.php:68)

### โค้ดที่ชี้ตอนพูด

**แหล่งโค้ด:** [app/core.php](C:/dbwebsec-lab/fixflow-kku/app/core.php:31) · บรรทัด 31–31

```php
function h(mixed $value): string { return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
```

**แหล่งโค้ด:** [app/core.php](C:/dbwebsec-lab/fixflow-kku/app/core.php:103) · บรรทัด 103–103

```php
    $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
```

**แหล่งโค้ด:** [app/core.php](C:/dbwebsec-lab/fixflow-kku/app/core.php:74) · บรรทัด 74–78

```php
function csrf_field(): string { return '<input type="hidden" name="csrf_token" value="'.h($_SESSION['csrf_token']).'">'; }
function verify_csrf(): void {
    $token = $_POST['csrf_token'] ?? null;
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'],$token)) { audit('csrf_rejected'); throw new HttpError(403,'คำขอหมดอายุหรือไม่ถูกต้อง กรุณาโหลดหน้าใหม่แล้วลองอีกครั้ง'); }
}
```

### ความหมายของฟังก์ชัน

| ตัวที่ต้องอธิบาย | รับอะไร/ทำอะไร/คืนอะไร |
|---|---|
| htmlspecialchars($value,$flags,'UTF-8') | คืนข้อความที่ encode อักขระพิเศษ HTML เพื่อแสดงในบริบท HTML/attribute ที่ใส่ quote |
| ENT_QUOTES / ENT_SUBSTITUTE | flag ให้ encode quote ทั้งสองแบบ และแทนลำดับอักขระที่ encoding ผิด |
| h($value) | helper เรียก htmlspecialchars ให้ใช้เหมือนกันในชื่อ รายละเอียด คำค้น และ Log |
| random_bytes(32) | คืนข้อมูลสุ่ม 32 ไบต์ที่เหมาะกับ token |
| bin2hex($bytes) | แปลง bytes เป็น hex; 32 ไบต์เป็น 64 ตัวอักษร แต่ความสุ่มยังเท่าเดิม |
| csrf_field() | คืน HTML hidden input token ของ Session เพื่อใส่ในฟอร์ม |
| hash_equals($known,$submitted) | คืน boolean จากการเทียบค่าแบบลดความต่างด้านเวลา ไม่ใช่ฟังก์ชัน hash รหัสผ่าน |
| verify_csrf() | helper ปฏิเสธ token หาย/ผิดด้วย 403 และบันทึก csrf_rejected |

### บทพูดต่อเนื่อง

“ส่วนของผมคือ XSS กับ CSRF จาก Lab 10 และ 11 ครับ สองเรื่องนี้ใช้มาตรการคนละอย่าง XSS เกิดเมื่อข้อความที่ผู้ใช้ใส่ถูก Browser ตีความเป็นโค้ด ส่วน CSRF คือคำขอเปลี่ยนข้อมูลที่อาศัย Session ของผู้ใช้ แต่ไม่ได้มาจากฟอร์มที่มี token ถูกต้องครับ

สำหรับ XSS ระบบมี helper ชื่อ h ซึ่งเรียก htmlspecialchars ก่อนแสดงข้อความใน HTML ฟังก์ชันจะแปลงอักขระอย่างเครื่องหมายเปิดปิดแท็กและ quote ให้เป็นข้อความ ENT_QUOTES ครอบคลุม quote ทั้งสองแบบ และใช้ UTF-8 ให้ตรง encoding ครับ เราเก็บรายละเอียดเดิมในฐานข้อมูลได้ แต่ตอนแสดงต้อง encode ไม่ใช่คิดว่าข้อมูลจากฐานข้อมูลปลอดภัยอยู่แล้ว

ถ้าผู้ใช้พิมพ์ script ลงในรายละเอียด เมื่อผ่าน h มันจะแสดงเป็นตัวอักษร ไม่เป็น script element ที่รันได้ หลักฐานควรดู HTML response ว่าใช้รหัส entity ของ HTML แทนเครื่องหมายแท็กประกอบ เพราะระบบมี CSP เสริมด้วย การไม่ขึ้น alert อย่างเดียวจึงบอกไม่ได้ว่า encoding ถูกต้องครับ ส่วนข้อความที่ JavaScript เติมใช้ textContent เป็นส่วนที่เพิ่มในหน้าจอ

สำหรับ CSRF เราสร้าง token ด้วย random_bytes สามสิบสองไบต์ แล้ว bin2hex แปลงเป็นหกสิบสี่ตัวอักษร เก็บไว้ใน Session csrf_field สร้าง hidden input ส่งค่าไปกับ POST ส่วน verify_csrf อ่าน token ที่ส่งมาและใช้ hash_equals เทียบกับค่าที่ Server เก็บไว้ครับ

ถ้า token หาย เป็น array หรือผิดค่า จะบันทึก csrf_rejected และปฏิเสธด้วย 403 ก่อนเข้า action บันทึกจริง การใช้ POST อย่างเดียวไม่พอ และ token ที่ถูกต้องก็ไม่ได้แปลว่ามีสิทธิ์แก้งานคนอื่น ยังต้องผ่าน owner check ของคนที่สามด้วยครับ”

### สาธิตและคำถามเตรียมตอบ

ใส่ `<script>alert(1)</script>` ในรายละเอียดงานของตนเอง ดูว่าเป็นข้อความ แล้วตรวจ HTML ว่าเป็น `&lt;script&gt;` ต่อด้วยแก้ hidden token เป็น `test123` ในฟอร์ม pending ส่งแล้วดู Network ต้อง 403 และข้อมูลเดิมไม่เปลี่ยน โหลดหน้าใหม่ก่อนทดสอบ token หาย

**ถ้าอาจารย์ถาม “h ใช้ได้กับ JavaScript ทุกกรณีไหม?”** ตอบว่า “ไม่ได้ครับ มันใช้กับบริบท HTML ไม่ใช่ encoder ที่แทนการจัดการ JavaScript, CSS หรือ URL ทุกแบบ”

**ถ้าถาม “hash_equals กับ password_verify ต่างกันอย่างไร?”** ตอบว่า “hash_equals เปรียบเทียบสองค่า token ส่วน password_verify ตรวจรหัสผ่านกับ password hash ครับ”

**ส่งต่อ:** “token ผูกกับ Session ครับ คนต่อไปจะอธิบายการเริ่ม Session เปลี่ยน ID และยกเลิกเมื่อหมดเวลาหรือ Logout”

---

อ่าน `SHARED_NOTES.md` เพื่อดูการแบ่งหน้าที่ แหล่ง Lab และหมายเหตุร่วม ตัวอย่างเป็นช่วงของโค้ด ให้เปิดไฟล์เต็มตามลิงก์เพื่อดูบริบทก่อนซ้อม
