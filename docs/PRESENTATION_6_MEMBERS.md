# คู่มืออธิบายโค้ด FixFlow KKU สำหรับสมาชิก 6 คน

เอกสารนี้เลือกโค้ดจากโปรเจกต์ปัจจุบัน ณ 6 ตุลาคม 2569 เพื่อให้สมาชิกแต่ละคนอธิบายการทำงาน เหตุผล และผลทดสอบได้ด้วยตนเอง เป็นการแบ่งหัวข้อนำเสนอ ไม่ใช่หลักฐานว่าแต่ละคนเป็นผู้เขียนส่วนใด

โปรเจกต์นี้มีส่วนที่ AI ช่วยเขียนและแก้ไขจริง จึงไม่ควรใช้บทพูดว่าไม่ได้ใช้ AI เลย ถ้าอาจารย์ถามเรื่องที่มา ให้ระบุการใช้เครื่องมือและงานที่ตนเองทำจริงตามเกณฑ์รายวิชา ส่วนบทพูดด้านล่างเน้นการอธิบายระบบ ไม่อ้างประวัติผู้เขียน

ตัวอย่างโค้ดเป็นข้อความที่ดึงจากไฟล์จริง บางช่วงเป็นส่วนย่อยของฟังก์ชัน ไม่ใช่ไฟล์ที่คัดลอกไปรันเดี่ยว ๆ บรรทัดอ้างอิงอาจเปลี่ยนเมื่อแก้ไฟล์ในอนาคต ให้ค้นชื่อฟังก์ชันประกอบด้วย

## แบ่งหัวข้อและเวลา

| คน | หัวข้อหลัก | ฟังก์ชันหรือจุดที่ควรเปิด | เวลาประมาณ |
|---|---|---|---|
| 1 | ฐานข้อมูล 6 ตารางและ SQL Injection | `query()`, `requests_page()`, Database GRANT | 3 นาที |
| 2 | สมัครสมาชิก Login และ Session | `handle_action()` ช่วง register/login, `bootstrap()` | 3 นาที |
| 3 | แจ้งซ่อม แก้ไข ลบ และสิทธิ์เจ้าของ | `request_record()`, `handle_request_action()` | 3 นาที |
| 4 | XSS และ CSRF | `h()`, `csrf_field()`, `verify_csrf()` | 3 นาที |
| 5 | Upload และการเปิดรูปส่วนตัว | `prepare_uploads()`, `attachment.php`, Docker mount | 3 นาที |
| 6 | Admin สถานะ Dashboard และ Log | ช่วง `request_status`, `request_scope()`, `audit()` | 3 นาที |

เตรียม User สองบัญชีและ Admin ให้พร้อม แบ่ง Browser ปกติกับ Incognito เพื่อไม่ต้องสลับบัญชีบ่อย ใช้รายการสำหรับสาธิตโดยเฉพาะ และจด ID งานกับ ID รูปไว้ก่อนเริ่ม

## คนที่ 1 ฐานข้อมูลและการป้องกัน SQL Injection

เปิด [query ใน core.php](C:/dbwebsec-lab/fixflow-kku/app/core.php:20), [การค้นหารายการ](C:/dbwebsec-lab/fixflow-kku/app/pages.php:47), [Schema](C:/dbwebsec-lab/fixflow-kku/database/01-schema.sql:1) และ [สิทธิ์ฐานข้อมูล](C:/dbwebsec-lab/fixflow-kku/database/02-permissions.sh:8)

### โค้ดที่ควรชี้ให้ดู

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

### อธิบายทีละส่วน

1. `query()` เป็นตัวกลางเรียกคำสั่งฐานข้อมูล รับโครงสร้าง SQL และค่าข้อมูลแยกกัน
2. `prepare($sql)` เตรียมคำสั่งที่มีตำแหน่ง `?` โดยไม่เอาคำค้นจากผู้ใช้มาต่อเป็น SQL
3. `$types` ระบุชนิดค่าที่ bind: `i` สำหรับ integer และ `s` สำหรับค่าที่เหลือซึ่งส่วนใหญ่เป็นข้อความในระบบนี้
4. `bind_param($types, ...$params)` ผูกค่าตามลำดับ `?`; `...` กระจายสมาชิก array เป็น argument ของฟังก์ชัน
5. `execute()` ส่งคำสั่งไปทำงาน แล้วคืน statement ให้ `one()` หรือ `rows()` อ่านผลลัพธ์

ที่หน้าค้นหา `requests_page()` ต่อ `$where` จากชิ้นส่วน SQL ที่กำหนดไว้ในโปรแกรม แต่ค่าคำค้นและสถานะอยู่ใน `$params` ผ่าน `?` การต่อ SQL ลักษณะนี้ต่างจากการต่อข้อความผู้ใช้เข้า SQL โดยตรง

`LIKE` ใช้ `%` เป็น wildcard จึง escape `!`, `%`, `_` ในคำค้นและระบุ `ESCAPE '!'` ให้ค้นตัวอักษรเหล่านี้ตามตัวอักษรจริง ขั้นตอนนี้แก้ความหมายของ wildcard ส่วน Prepared Statement เป็นตัวป้องกัน SQL Injection

### ฐานข้อมูลที่ต้องอธิบายได้

| ตาราง | หน้าที่ |
|---|---|
| `users` | บัญชี อีเมล ชื่อแสดงผล password hash และ Role |
| `locations` | อาคาร ชั้น ห้อง และสถานะเปิดใช้งาน |
| `equipment` | ทะเบียนอุปกรณ์ อ้างสถานที่ด้วย `location_id` |
| `repair_requests` | งานซ่อม อ้างผู้แจ้งและอุปกรณ์ เก็บ snapshot สถานะ และ version |
| `attachments` | ข้อมูลรูปหลายรูปต่อรายการ เก็บชื่อเดิมและชื่อสุ่ม |
| `activity_logs` | เหตุการณ์และประวัติ อ้างผู้ใช้หรือรายการได้เมื่อมีข้อมูล |

ความสัมพันธ์หลักคือสถานที่หนึ่งมีอุปกรณ์หลายชิ้น ผู้ใช้หนึ่งแจ้งได้หลายงาน อุปกรณ์หนึ่งมีหลายงาน และงานหนึ่งมีหลายรูปหรือหลายเหตุการณ์ ใช้ Foreign Key เพื่อป้องกันข้อมูลอ้างอิงที่ไม่มีอยู่ `password_hash` ไม่เป็น UNIQUE และ Log ยอมให้ `user_id` เป็น NULL เพราะ Login ที่ล้มเหลวอาจไม่พบผู้ใช้

บัญชีเว็บคือ `fixflow_app` ไม่ใช่ root ไม่มีสิทธิ์ CREATE/DROP/ALTER/GRANT ตาราง Log ให้ SELECT และ INSERT ส่วนงานซ่อมให้ UPDATE เพื่อ soft delete ไม่ให้ DELETE

### บทพูดสำหรับซ้อม

“ส่วนนี้เชื่อม PHP กับฐานข้อมูลผ่าน MySQLi โดยแยกคำสั่ง SQL กับข้อมูลที่ผู้ใช้กรอก ตัวอย่างการค้นหาใช้เครื่องหมายคำถามเป็นตำแหน่งของค่า แล้ว bind คำค้นก่อน execute ดังนั้นข้อความที่ดูเหมือนคำสั่ง SQL จะเป็นข้อมูลค้นหา ระบบมีหกตารางตาม ER และบัญชีฐานข้อมูลของเว็บได้รับเฉพาะสิทธิ์ที่จำเป็นครับ”

### สาธิตและคำถาม

- ค้นหัวข้องานปกติก่อน จากนั้นค้น `' OR '1'='1' -- ` ต้องไม่คืนทุกงานเพราะเงื่อนไขที่แทรกเข้ามา ถ้าไม่มีข้อความนี้จริงควรไม่พบรายการ
- ถาม: Prepared Statement ป้องกัน XSS ด้วยหรือไม่? ตอบ: ไม่ได้ มันแยก SQL กับข้อมูล ส่วน XSS ต้องจัดการตอนแสดงข้อมูลให้ Browser
- ถาม: ทำไมไม่ใช้ root? ตอบ: ถ้าเว็บมีข้อผิดพลาด ความเสียหายจะถูกจำกัดด้วยสิทธิ์บัญชีเว็บ ซึ่งไม่มีสิทธิ์จัดโครงสร้างฐานข้อมูล
- ถาม: ทำไม `$where` ยังต่อ string? ตอบ: ต่อเฉพาะเงื่อนไข SQL ที่โปรแกรมกำหนด ค่าของผู้ใช้ยังผ่าน placeholder และค่าที่ต้องเป็น enum ตรวจ allowlist ก่อน

ส่งต่อคนที่ 2: “เมื่อโครงสร้างข้อมูลพร้อมแล้ว ขั้นต่อไปคือยืนยันว่าใครกำลังใช้งานระบบครับ”

## คนที่ 2 สมัครสมาชิก Login และ Session

เปิด [สมัครสมาชิก](C:/dbwebsec-lab/fixflow-kku/app/actions.php:8), [Login](C:/dbwebsec-lab/fixflow-kku/app/actions.php:25), [Session ใน bootstrap](C:/dbwebsec-lab/fixflow-kku/app/core.php:85) และ [Session strict mode](C:/dbwebsec-lab/fixflow-kku/docker/php.ini:10)

### โค้ดที่ควรชี้ให้ดู

```php
            $u=one('SELECT * FROM users WHERE username=?',[$username]);
            $hash=$u['password_hash'] ?? '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
            if (!password_verify($password,$hash) || !$u) {
                audit('login_failed','ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง',null,null,$username);
                if ((int)$failed['n']+1>=5) { audit('login_locked','ระงับการลองเข้าสู่ระบบ 5 นาที',null,null,$username); }
                throw new HttpError(422,'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง');
            }
            audit('login_success','เข้าสู่ระบบสำเร็จ',null,(int)$u['user_id'],$username);
            session_regenerate_id(true);
            $_SESSION=['user_id'=>(int)$u['user_id'],'login_at'=>time(),'last_activity'=>time(),'csrf_token'=>bin2hex(random_bytes(32))];
```

### อธิบายทีละส่วน

1. ดึงผู้ใช้ตามชื่อด้วย Prepared Statement แล้วอ่าน `password_hash` จากฐานข้อมูล
2. `password_verify()` ตรวจว่ารหัสที่กรอกตรงกับ hash หรือไม่ การสมัครใช้ `password_hash()` ไม่เก็บรหัสผ่านตรง ๆ และไม่ถอดรหัส hash กลับเป็นรหัสผ่าน
3. hash สำรองที่เห็นในโค้ดใช้กรณีไม่พบผู้ใช้ เพื่อให้ยังผ่านขั้นตอนตรวจ hash ไม่ใช่บัญชีสำรองหรือรหัสผ่านที่ใช้ Login ได้ และไม่ได้รับรองว่าเวลาตอบสนองทุกกรณีเท่ากัน
4. Login ผิดสร้าง Log; ครั้งที่ 5 สร้าง `login_locked` และพักการลองต่อคู่ชื่อผู้ใช้กับ IP เป็นเวลา 5 นาที
5. Login สำเร็จใช้ `session_regenerate_id(true)` เพื่อเปลี่ยน Session ID และลบ Session เดิม ลดความเสี่ยง Session Fixation
6. เก็บ `user_id`, เวลา Login, เวลาล่าสุด และ CSRF Token ใน Session แล้ว redirect ไป Dashboard

ตอนสมัคร Role ถูกเขียนเป็น `'user'` ใน INSERT โดยตรง การเพิ่ม `role=admin` จาก Browser จึงไม่ทำให้เป็น Admin ตอนอ่านสิทธิ์ระบบใช้ `user_id` ใน Session ไปอ่าน Role ปัจจุบันจากฐานข้อมูล

`bootstrap()` ตั้ง HttpOnly และ SameSite=Lax เปิด Secure cookie เมื่อเป็น HTTPS และหมด Session ถ้าไม่มีการใช้งาน 30 นาที หรือใช้งานมาตั้งแต่ Login ครบ 8 ชั่วโมง ค่าปรับผ่าน environment ได้ `session.use_strict_mode=1` และ `session.use_only_cookies=1` อยู่ใน php.ini

ก่อนนับ Login ผิด มี `GET_LOCK()` ของคู่ username/IP เพื่อจัดลำดับคำขอพร้อมกัน และมี `RELEASE_LOCK()` ใน finally การเปิดแท็บหลายแท็บไม่ได้ควรใช้เลี่ยงจำนวนครั้งที่จำกัดได้

### บทพูดสำหรับซ้อม

“การสมัครเก็บ password hash และกำหนดสมาชิกใหม่เป็น User เสมอ ตอน Login ใช้ password_verify เทียบกับ hash จากฐานข้อมูล ถ้าสำเร็จจะเปลี่ยน Session ID ก่อนเก็บ user_id ส่วนเวลาใช้งานตรวจสองเงื่อนไข คือไม่ได้ใช้งานครบสามสิบนาที หรือ Session มีอายุครบแปดชั่วโมง นอกจากนี้นับการ Login ผิดต่อชื่อผู้ใช้และ IP เพื่อพักการลองห้านาทีครับ”

### สาธิตและคำถาม

- สมัครบัญชีทดสอบแล้ว Login เปิด DevTools → Application → Cookies ชี้ HttpOnly และ SameSite อย่าแสดงหรือแจกค่า Session ID
- ถ้าจะสาธิต Login ผิด 5 ครั้ง ให้ใช้บัญชีทดสอบแยก เพื่อไม่ล็อกบัญชีที่ใช้ต่อในงานนำเสนอ
- ถาม: Hash กับ encryption ต่างกันอย่างไร? ตอบ: Hash รหัสผ่านไม่ได้ออกแบบให้ถอดกลับ ใช้ตรวจค่าที่กรอก ส่วน encryption มี key สำหรับถอดรหัส
- ถาม: HttpOnly ป้องกัน XSS หมดหรือไม่? ตอบ: ไม่ มันห้าม JavaScript อ่าน cookie แต่สคริปต์ที่รันในหน้าอาจยังส่งคำขอแทนผู้ใช้ได้ ต้องป้องกัน XSS ด้วย
- ถาม: Logout หลายแท็บเกิดอะไร? ตอบ: แท็บเหล่านั้นใช้ Session เดียวกัน เมื่อ Session ถูกทำลาย คำขอใหม่จากแท็บอื่นต้องกลับไป Login ข้อมูลที่แสดงค้างอยู่ก่อนหน้านั้นไม่ได้ถูกลบจากหน้าจอโดยอัตโนมัติ

ส่งต่อคนที่ 3: “เมื่อรู้ตัวผู้ใช้แล้ว ระบบต้องตรวจต่อว่าผู้ใช้นั้นทำอะไรกับงานแต่ละรายการได้ครับ”

## คนที่ 3 แจ้งซ่อมและสิทธิ์เจ้าของรายการ

เปิด [request_record](C:/dbwebsec-lab/fixflow-kku/app/core.php:106) และ [การบันทึกงาน](C:/dbwebsec-lab/fixflow-kku/app/actions.php:54)

### โค้ดที่ควรชี้ให้ดู

```php
function request_record(int $id,bool $lock=false,bool $modify=false): array {
    require_user();
    $r=one('SELECT r.*,u.display_name,u.email FROM repair_requests r JOIN users u ON u.user_id=r.user_id WHERE r.request_id=?'.($lock?' FOR UPDATE':''),[$id]);
    if (!$r || $r['deleted_at']) { throw new HttpError(404,'ไม่พบรายการแจ้งซ่อม'); }
    if (!is_admin() && (int)$r['user_id'] !== (int)$GLOBALS['user']['user_id']) { deny(); }
    if ($modify && ((int)$r['user_id'] !== (int)$GLOBALS['user']['user_id'] || $r['status']!=='pending')) { deny('แก้ไขหรือลบได้เฉพาะงานของคุณที่ยังรอตรวจสอบ'); }
    return $r;
}
```

### อธิบายทีละส่วน

1. `require_user()` บังคับ Login ก่อนอ่านงาน
2. ดึงรายการตาม ID พร้อมชื่อผู้แจ้ง โดย ID ยังเป็นข้อมูลที่ bind ผ่าน `?`
3. งานที่ไม่พบหรือมี `deleted_at` แล้วตอบ 404
4. การอ่าน: ถ้าไม่ใช่ Admin ต้องมี `user_id` ของรายการตรงกับผู้ใช้ปัจจุบัน ไม่ตรงตอบ 403
5. การแก้หรือลบ: เมื่อ `$modify=true` ต้องเป็นเจ้าของและสถานะ `pending` เงื่อนไขนี้ยังใช้กับ Admin ด้วย จึงไม่ได้อนุญาตให้ Admin แก้รายละเอียดงานของคนอื่น
6. `$lock=true` เพิ่ม `FOR UPDATE` เพื่อ lock แถวใน transaction ระหว่างบันทึก

เมื่อบันทึก `handle_request_action()` ตรวจ `version` ที่ส่งมาว่าตรงกับค่าปัจจุบัน ถ้าอีกคนหรืออีกแท็บบันทึกไปก่อนจะตอบ 409 บังคับโหลดข้อมูลใหม่ Row lock กับ version ทำหน้าที่ต่างกัน: lock คุมคำขอที่กำลังทำงานพร้อมกัน ส่วน version ตรวจฟอร์มเก่าที่เปิดค้างไว้

การสร้างหรือแก้ไขยังตรวจความยาวหัวข้อ 5–150 ตัวอักษร รายละเอียด 10–5,000 ตัวอักษร priority จากรายการที่อนุญาต และอุปกรณ์ต้องอยู่ในสถานที่ที่เลือก หน้าเว็บมี validation เพื่อช่วยผู้ใช้ แต่ PHP ตรวจซ้ำเสมอ

เก็บ snapshot ของอุปกรณ์ สถานที่ และประเภทในงาน เพื่อให้ประวัติไม่เปลี่ยนตามการแก้ทะเบียนภายหลัง การลบงานเป็น soft delete โดยตั้ง `deleted_at` แล้วเพิ่ม version ไม่ลบแถวงานหรือประวัติจริง

งาน การอ้างรูป และ Log อยู่ใน transaction เดียวกัน ถ้าเกิด exception จะ rollback และล้างรูปใหม่ที่เตรียมไว้ การเปลี่ยนไฟล์บน disk ไม่ใช่ transaction ของฐานข้อมูล จึงต้องมี cleanup แยก หาก process หยุดกะทันหันอาจเหลือไฟล์ที่ไม่มีแถวอ้างอิงได้

### บทพูดสำหรับซ้อม

“ระบบตรวจสิทธิ์ที่ Server ทุกครั้ง ไม่ได้อาศัยแค่การซ่อนปุ่ม ฟังก์ชัน request_record ตรวจทั้ง Login เจ้าของรายการ และสถานะงาน ผู้ใช้แก้หรือลบได้เฉพาะงานตัวเองที่ยังรอตรวจสอบ ถ้าแก้ ID ใน URL ไปเป็นงานคนอื่นจะถูกปฏิเสธ ส่วนการลบเก็บประวัติด้วย deleted_at และตอนบันทึกใช้ lock กับ version ป้องกันการเขียนทับข้อมูลจากฟอร์มเก่าครับ”

### สาธิตและคำถาม

- สร้างงานด้วย User A แล้วเปิด `page=edit&id=ID_งาน_A` ด้วย User B ต้องได้ 403 จากนั้นให้ Admin รับงานแล้วกลับมาแก้ด้วย User A ต้องถูกปฏิเสธเช่นกัน
- ถาม: ซ่อนปุ่มแก้ไขเพียงพอหรือไม่? ตอบ: ไม่ ผู้ใช้สร้าง POST เองได้ จึงต้องตรวจเจ้าของและสถานะที่ PHP
- ถาม: ทำไมต้อง soft delete? ตอบ: เก็บประวัติและความสัมพันธ์สำหรับตรวจสอบย้อนหลัง แล้วตัดรายการนั้นออกจากการแสดงและการเปิดรูป
- ถาม: หาก Admin รับงานพร้อมกับ User แก้ไข? ตอบ: row lock จัดลำดับการบันทึก และหลังได้แถวต้องตรวจสิทธิ์ สถานะ และ version ปัจจุบัน ไม่ใช้ค่าที่อ่านจากหน้าเดิมอย่างเดียว

ส่งต่อคนที่ 4: “นอกจากสิทธิ์ของคนแล้ว ต้องตรวจทั้งข้อมูลที่แสดงและคำขอที่ส่งเข้ามาด้วยครับ”

## คนที่ 4 XSS และ CSRF

เปิด [h](C:/dbwebsec-lab/fixflow-kku/app/core.php:31), [verify_csrf](C:/dbwebsec-lab/fixflow-kku/app/core.php:75), [การสร้าง Token](C:/dbwebsec-lab/fixflow-kku/app/core.php:103), [จุดตรวจทุก Action](C:/dbwebsec-lab/fixflow-kku/app/actions.php:6) และ [ข้อความใน Preview](C:/dbwebsec-lab/fixflow-kku/public/assets/app.js:48)

### โค้ดที่ควรชี้ให้ดู

```php
function h(mixed $value): string { return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
```

```php
function csrf_field(): string { return '<input type="hidden" name="csrf_token" value="'.h($_SESSION['csrf_token']).'">'; }
function verify_csrf(): void {
    $token = $_POST['csrf_token'] ?? null;
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'],$token)) { audit('csrf_rejected'); throw new HttpError(403,'คำขอหมดอายุหรือไม่ถูกต้อง กรุณาโหลดหน้าใหม่แล้วลองอีกครั้ง'); }
}
```

### อธิบายทีละส่วน

1. `h()` ใช้ `htmlspecialchars()` แปลงตัวอักษรที่มีความหมายใน HTML เช่น `<`, `>`, เครื่องหมายคำพูด และ `&`
2. `ENT_QUOTES` แปลงทั้ง single quote และ double quote; `ENT_SUBSTITUTE` จัดการลำดับอักขระที่ไม่ถูกต้องด้วยอักขระทดแทน; ใช้ UTF-8 ให้ตรงกับข้อความไทย
3. ใช้ `h()` ตอนแสดงหัวข้อ รายละเอียด ชื่อรูป และ Log ข้อมูลในฐานข้อมูลจึงยังเก็บต้นฉบับ แต่ Browser ไม่แปลเป็นแท็กที่ถูกฉีดเข้ามา
4. JavaScript ใช้ `textContent` กับข้อความและชื่อรูปใน Preview เพื่อไม่ตีความชื่อไฟล์เป็น HTML
5. `csrf_field()` ใส่ Token ใน hidden input; hidden ไม่ได้แปลว่าเป็นความลับจากเจ้าของ Browser
6. `verify_csrf()` อ่าน Token จาก POST ตรวจว่าเป็น string และใช้ `hash_equals()` เทียบกับ Session ถ้าผิดหรือหายตอบ 403 และบันทึกเหตุการณ์

Token สร้างด้วย `bin2hex(random_bytes(32))` และอยู่ใน Session Server ผู้โจมตีที่ส่งฟอร์มจากภายนอกไม่มี Token ที่ตรงกับ Session นั้น ทุก POST ผ่าน `handle_action()` ซึ่งตรวจ Token ก่อนเลือก action รวม Login/Register/Logout

Output encoding ต้องตรงบริบท `h()` เหมาะกับข้อความ HTML และ attribute ที่ใส่เครื่องหมายคำพูด ไม่ใช่คำตอบทั่วไปสำหรับ SQL, URL หรือ JavaScript ทุกบริบท ส่วน CSP ใน `bootstrap()` เป็นชั้นเสริม ไม่ใช้แทน encoding

### บทพูดสำหรับซ้อม

“XSS คือข้อมูลที่ถูก Browser ตีความเป็นโค้ด ระบบจึงเข้ารหัสตอนแสดงด้วย h และใช้ textContent เมื่อใส่ข้อความผ่าน JavaScript ส่วน CSRF เป็นการหลอกให้ Browser ของผู้ที่ Login อยู่ส่งคำขอ ระบบตรวจ Token จาก Session เทียบกับค่าใน POST ก่อนทำ action ถ้าค่าไม่ตรงหรือไม่มีจะไม่เปลี่ยนข้อมูลครับ”

### สาธิตและคำถาม

- ใส่ `<script>alert('Stored XSS')</script>` ในรายละเอียดงาน ต้องเห็นเป็นข้อความ ไม่มี Alert และ Source ต้องมี `&lt;script&gt;` การไม่มี Alert เพียงอย่างเดียวอาจเกิดจาก CSP จึงยังไม่พอยืนยัน encoding
- เปิดหน้าแก้ไขงานตัวเอง → F12 → Elements → เปลี่ยน `csrf_token` เป็น `test123` แล้วบันทึก ต้องได้ 403 และข้อมูลเดิมไม่เปลี่ยน
- ถาม: POST ป้องกัน CSRF ได้หรือไม่? ตอบ: ไม่ เว็บไซต์ภายนอกส่งฟอร์ม POST ได้ ต้องตรวจ Token และใช้ cookie policy เป็นชั้นเสริม
- ถาม: Validation ต่างจาก encoding อย่างไร? ตอบ: Validation ตรวจว่าข้อมูลเหมาะกับกฎของระบบหรือไม่ ส่วน encoding ทำให้ข้อมูลถูกแสดงเป็นข้อมูลในบริบทนั้น การยอมให้รายละเอียดมี `<script>` เป็นข้อความไม่ใช่ช่องโหว่ถ้าแสดงถูกต้อง
- ถาม: Token ป้องกันผู้ใช้แก้งานคนอื่นหรือไม่? ตอบ: ไม่ Token ของ User B อาจถูกต้อง แต่ต้องตรวจเจ้าของรายการอีกชั้น

ส่งต่อคนที่ 5: “ข้อมูลอีกประเภทที่ต้องตรวจคือไฟล์แนบ ซึ่งดูนามสกุลอย่างเดียวไม่พอครับ”

## คนที่ 5 Upload และรูปส่วนตัว

เปิด [การตรวจภาพ](C:/dbwebsec-lab/fixflow-kku/app/uploads.php:15), [เปิดรูปหลังตรวจสิทธิ์](C:/dbwebsec-lab/fixflow-kku/public/attachment.php:5), [Docker mount](C:/dbwebsec-lab/fixflow-kku/compose.yaml:20) และ [Apache ที่บล็อกที่เก็บรูป](C:/dbwebsec-lab/fixflow-kku/docker/apache.conf:8)

### โค้ดที่ควรชี้ให้ดู

```php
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

### อธิบายทีละส่วน

1. ก่อนช่วงตัวอย่าง ตรวจจำนวนไม่เกิน 5 รูป ไฟล์ละไม่เกิน 5 MiB สถานะ upload error และ `is_uploaded_file()`
2. `finfo` ตรวจ MIME จากเนื้อหา ไม่เชื่อชื่อไฟล์หรือ MIME ที่ Browser ส่งมา
3. allowlist รับ JPEG PNG WebP เท่านั้น `getimagesize()` ตรวจข้อมูลภาพและจำกัดไม่เกิน 12 ล้านพิกเซล
4. `imagecreatefromstring()` ทดลอง decode ภาพจริง ถ้า decode ไม่ได้ปฏิเสธ ไม่ใช่รับไฟล์เพราะมีนามสกุลรูปอย่างเดียว
5. สุ่ม 24 bytes แล้วแปลงเป็น hex ได้ชื่อ 48 ตัวอักษร เติมนามสกุลจาก MIME ที่ตรวจจริง
6. เขียนภาพใหม่ด้วย GD ตามชนิดภาพ ไม่ได้คัดลอกไฟล์ต้นฉบับทั้งก้อน ลดข้อมูลแฝงที่อาจติดมากับไฟล์เดิม
7. เก็บไฟล์ใน `uploads_fixflow` ที่ผูกเข้า `/var/www/storage/uploads` นอก `/var/www/html` ส่วนฐานข้อมูลเก็บชื่อและ metadata
8. `attachment.php` รับ ID รูปแทน path ที่ผู้ใช้เลือก ตรวจ Login แล้วใช้ `request_record()` ตรวจสิทธิ์งานก่อน `readfile()`

Apache ปฏิเสธ `/uploads/`, `/uploads_fixflow/`, `/storage/` และไม่อนุญาตเสิร์ฟ storage โดยตรง การแสดงรูปในหน้าแจ้งซ่อมจึงยังได้สำหรับเจ้าของและ Admin แต่ไม่ควรข้ามสิทธิ์ด้วย URL ไฟล์ตรง รูปไม่ถูก commit เข้า Git หรือรวมใน Docker image

**ต้องตอบตามโค้ดปัจจุบัน:** PHP จริงที่เปลี่ยนชื่อเป็น `.jpg` ถูกปฏิเสธ เพราะไม่ใช่ภาพจริง แต่ PNG จริงที่ตั้งชื่อ `.php` อาจผ่านการตรวจ Server แล้วถูกเขียนใหม่เป็น `.png` ชื่อสุ่ม ระบบไม่ได้ตรวจนามสกุลต้นฉบับเป็นเงื่อนไขปฏิเสธแยก ห้ามบอกว่าปฏิเสธทุกไฟล์ชื่อ `.php` โดยไม่ดูเนื้อหา

**ขอบเขตของการแยกโฟลเดอร์:** ป้องกันการเปิดผ่านเว็บโดยข้ามสิทธิ์ ไม่ได้ห้ามผู้ที่มีสิทธิ์อ่านไฟล์บน Windows เปิดรูปผ่าน Explorer

### บทพูดสำหรับซ้อม

“ส่วน Upload ตรวจทั้งขนาด MIME และการ decode ภาพจริง จากนั้นเขียนภาพใหม่และตั้งชื่อสุ่ม รูปจริงอยู่คนละโฟลเดอร์กับเว็บตามแนวทาง Lab 12 เวลาเปิดรูป Browser เรียก attachment.php ด้วย ID ซึ่งตรวจ Login และเจ้าของงานหรือ Admin ก่อนอ่านไฟล์ จึงไม่เปิดไฟล์จาก path ที่ผู้ใช้กรอกเองครับ”

### สาธิตและคำถาม

- แนบรูปจริงหนึ่งรูป เปิดดูด้วยเจ้าของ จากนั้นเปิด ID รูปเดียวกันด้วย User อีกคน ต้องได้ 403
- ทดสอบ `malicious_demo.php` และ `malicious_demo.jpg` ใน [ชุดทดสอบ](C:/dbwebsec-lab/fixflow-kku/security-test-kit/README.md) ไฟล์ PHP จริงต้องถูกปฏิเสธ ถ้าหน้าเว็บบล็อกก่อนส่ง ยังไม่ใช่หลักฐานว่า Server ตรวจแล้ว ให้ใช้ขั้นตอนส่งตรงตามคู่มือ
- ถาม: สุ่มชื่ออย่างเดียวพอหรือไม่? ตอบ: ไม่ การเดาชื่อยากไม่ใช่การตรวจสิทธิ์ ต้องเก็บนอก web root และตรวจ owner/role ก่อนส่งรูป
- ถาม: MIME ที่มากับ upload เชื่อได้ไหม? ตอบ: ไม่ ใช้ finfo อ่านเนื้อหาและ decode ภาพซ้ำ
- ถาม: ทำไมเปิดรูปในแท็บใหม่ได้? ตอบ: ถ้า Browser ยังมี Session ของเจ้าของหรือ Admin ก็ผ่านสิทธิ์ได้ตามปกติ รูปไม่ได้เป็น public เพียงเพราะเปิดในแท็บใหม่ได้
- ถาม: ย้ายเครื่องต้องเอาอะไรไป? ตอบ: ซอร์ส ฐานข้อมูล และโฟลเดอร์รูปจริง ต้องสำรองฐานข้อมูลกับรูปคู่กัน การ Clone GitHub อย่างเดียวไม่มีรูปอัปโหลด

ส่งต่อคนที่ 6: “เมื่อแจ้งและแนบข้อมูลแล้ว Admin จะรับงาน เปลี่ยนสถานะ และเก็บประวัติครับ”

## คนที่ 6 Admin สถานะ Dashboard และ Security Log

เปิด [การเปลี่ยนสถานะ](C:/dbwebsec-lab/fixflow-kku/app/actions.php:67), [ขอบเขต Dashboard](C:/dbwebsec-lab/fixflow-kku/app/pages.php:29), [audit](C:/dbwebsec-lab/fixflow-kku/app/core.php:58) และ [จุดจำกัดหน้า Admin](C:/dbwebsec-lab/fixflow-kku/public/index.php:20)

### โค้ดที่ควรชี้ให้ดู

```php
            require_admin();
            $status=choice(input('status'),STATUSES);
            $allowed=['pending'=>['in_progress','cancelled'],'in_progress'=>['resolved','cancelled'],'resolved'=>[],'cancelled'=>[]];
            if (!in_array($status,$allowed[$r['status']],true)) { throw new HttpError(409,'ไม่สามารถเปลี่ยนเป็นสถานะนี้ได้'); }
            $result=length_rule(input('repair_result'),in_array($status,['resolved','cancelled'])?5:0,5000,'บันทึกการดำเนินงาน');
            query("UPDATE repair_requests SET status=?,repair_result=?,resolved_at=IF(?='resolved',NOW(),NULL),version=version+1 WHERE request_id=?",[$status,$result,$status,$id]);
            audit('status_changed',STATUSES[$r['status']].' → '.STATUSES[$status].($result!==''?' | '.$result:''),$id);
```

```php
function audit(string $action,string $detail='',?int $request=null,?int $actor=null,string $attempt=''): void {
    query('INSERT INTO activity_logs (user_id,request_id,action,detail,username_attempt,ip_address) VALUES (?,?,?,?,?,?)', [$actor ?? ($_SESSION['user_id'] ?? null),$request,$action,mb_substr($detail,0,2000),substr($attempt,0,50),ip()]);
}
```

### อธิบายทีละส่วน

1. `require_admin()` ตรวจสิทธิ์ที่ Server แม้ผู้ใช้สร้าง POST เอง
2. `choice()` ตรวจว่าสถานะที่ส่งมาอยู่ในรายการที่อนุญาต
3. `$allowed` กำหนดการเปลี่ยนจากสถานะปัจจุบัน จึงไม่ใช่แค่ตรวจว่าชื่อสถานะถูกต้อง ต้องตรวจด้วยว่าเปลี่ยนจากสถานะเดิมไปสถานะใหม่ได้ไหม
4. `pending` ไป `in_progress` หรือ `cancelled`; `in_progress` ไป `resolved` หรือ `cancelled`; สถานะปลายทางไม่เปิดย้อนกลับ
5. ปิดงานหรือยกเลิกต้องมี `repair_result` อย่างน้อย 5 ตัวอักษร ถ้า resolved บันทึก `resolved_at` และเพิ่ม version ทุกครั้ง
6. `audit()` เพิ่มเหตุการณ์ ผู้ใช้ รายการ IP และรายละเอียด ลง `activity_logs` ใน transaction เดียวกับการเปลี่ยนงาน

`request_scope()` กำหนดข้อมูลที่ Dashboard และหน้าค้นหาอ่าน: Admin เห็นงานที่ไม่ถูก soft delete ทั้งหมด ส่วน User เพิ่มเงื่อนไข `r.user_id=?` เป็นผู้ใช้ปัจจุบัน กราฟใช้ COUNT และ GROUP BY จากข้อมูลจริง ไม่ใช่ตัวเลขตกแต่ง

หน้าทะเบียนสถานที่ อุปกรณ์ และ Log มี `require_admin()` ใน `public/index.php` และคำสั่งบันทึกทะเบียนตรวจอีกครั้งใน `handle_catalog_action()` สถานะอุปกรณ์ working/broken/maintenance จัดการแยกจากสถานะงาน เพราะอุปกรณ์เดียวอาจมีหลายรายการแจ้งซ่อม

Log รองรับ Login ผิดที่ไม่ทราบ `user_id` และแสดงข้อความด้วย `h()` บัญชีเว็บมีสิทธิ์ SELECT/INSERT ตาราง Log แต่แก้หรือลบไม่ได้ ไม่บันทึกรหัสผ่าน Session ID หรือ CSRF Token ตามการเรียก audit ในระบบปัจจุบัน อย่าเพิ่มข้อมูลลับลงรายละเอียด Log เอง

### บทพูดสำหรับซ้อม

“ส่วน Admin เปลี่ยนสถานะได้ตามเส้นทางที่กำหนด เริ่มจากรอตรวจสอบ ไปกำลังดำเนินการ แล้วจบที่ซ่อมเรียบร้อย ถ้าปิดงานหรือยกเลิกต้องมีผลการซ่อมหรือเหตุผล ทุกการเปลี่ยนเก็บ Log พร้อมกันใน transaction ส่วน Dashboard ใช้ข้อมูลจริงและกรองตามสิทธิ์ User เห็นเฉพาะงานของตัวเอง ส่วน Admin เห็นภาพรวมครับ”

### สาธิตและคำถาม

- ให้ Admin รับงานของคนที่ 3 เป็น `in_progress` แล้วปิดงานเป็น `resolved` พร้อมผลซ่อม เปิด Timeline และ Log ให้เห็นเหตุการณ์
- ให้ User เปิด `index.php?page=logs` โดยตรง ต้องได้ 403 ไม่ใช่แค่ไม่มีเมนู
- ถาม: ทำไมไม่เปลี่ยนสถานะอุปกรณ์เป็น working อัตโนมัติเมื่อปิดงาน? ตอบ: อุปกรณ์เดียวอาจมีหลายงาน ปิดหนึ่งงานยังไม่ยืนยันว่าไม่มีปัญหาอื่น จึงให้ Admin จัดการทะเบียนแยก
- ถาม: ถ้าเขียน Log ไม่สำเร็จ งานเปลี่ยนหรือไม่? ตอบ: เส้นทางบันทึกใช้ transaction เดียวกันและ rollback เมื่อ exception จึงไม่ commit งานโดยไม่มี Log ในเส้นทางนี้
- ถาม: Log แก้ได้หรือไม่? ตอบ: เว็บไม่มีหน้าแก้และบัญชีเว็บไม่มีสิทธิ์ UPDATE/DELETE แต่ผู้ดูแลฐานข้อมูลที่มีสิทธิ์สูง เช่น root ยังทำได้ ไม่ใช่ Log ที่แก้ไม่ได้สำหรับทุกคนทุกกรณี

## คำถามที่ทุกคนควรตอบได้

| คำถาม | คำตอบที่ตรงกับระบบ |
|---|---|
| Authentication ต่างจาก Authorization อย่างไร | Authentication ตรวจว่าเป็นใคร เช่น Login; Authorization ตรวจว่าทำสิ่งนั้นกับข้อมูลนั้นได้ไหม |
| GET กับ POST ใช้อย่างไร | GET อ่านและค้นหา POST เปลี่ยนข้อมูลพร้อม CSRF แล้ว redirect หลังสำเร็จ |
| ทำไมตรวจทั้ง Browser และ PHP | Browser ช่วยให้ผู้ใช้กรอกสะดวก แต่ถูกแก้หรือข้ามได้ PHP เป็นจุดบังคับกฎจริง |
| 403 กับ 404 กับ 409 ต่างกันอย่างไร | 403 ไม่มีสิทธิ์หรือ CSRF ไม่ถูกต้อง; 404 ไม่พบหรือถูกลบ; 409 ข้อมูล/สถานะขัดกัน เช่น version เก่า |
| Prepared Statement, h, Token แทนกันได้ไหม | ไม่ได้ แต่ละตัวแก้คนละความเสี่ยง ต้องใช้ร่วมกับ owner/role และ validation |
| เป็นระบบแจ้งซ่อมประเภทอย่างเดียวหรืออุปกรณ์จริง | งานอ้าง equipment_id ของทะเบียนอุปกรณ์ในสถานที่ ส่วน type เป็นค่าประเภทตายตัว |
| จอภาพเป็นประเภทใหม่ใน schema หรือไม่ | ตัวเลือกจอในข้อมูลนำเข้าจัด type เป็น computer ไม่ได้เพิ่ม enum monitor เป็นประเภทที่เจ็ด |

## หลักฐานทดสอบและการเตรียมตัว

[ผลทดสอบ Security kit](C:/dbwebsec-lab/fixflow-kku/security-test-kit/VERIFICATION.md) บันทึก 30/30 กรณี และ [ผลทดสอบที่เก็บรูปแยก](C:/dbwebsec-lab/fixflow-kku/docs/PRIVATE_UPLOADS_VERIFICATION.md) บันทึก 14/14 กรณี ตรวจเมื่อ 2 ตุลาคม 2569 เป็นผลที่บันทึกไว้ก่อนหน้านี้ ไม่ได้รันทดสอบใหม่ตอนทำคู่มือนี้ และไม่ได้รับรองว่าระบบปลอดภัยทุกกรณี

ก่อนนำเสนอให้แต่ละคนอ่านหัวข้อของตน เปิดไฟล์ต้นฉบับตามลิงก์ ลองเปลี่ยนข้อมูลทดสอบเล็กน้อยและอธิบายผล จากนั้นให้เพื่อนถามคำถามโดยไม่อ่านบทพูด เป้าหมายคือบอกได้ว่า Input มาจากไหน ตรวจตรงไหน ใช้ข้อมูลอะไร และถ้าตรวจไม่ผ่านจะเกิดอะไร

หากถามเรื่อง AI ให้ตอบตามงานที่ทำจริง เช่นใช้ช่วยส่วนไหน ตรวจและแก้ส่วนไหนเอง และยึดเกณฑ์อาจารย์ ไม่ใช้ข้อความอธิบายโค้ดหรือประวัติ Git เป็นหลักฐานยืนยันว่าไม่ได้ใช้ AI เพราะสิ่งเหล่านั้นยืนยันความสามารถอธิบายหรือประวัติการเปลี่ยนไฟล์ ไม่ได้ยืนยันที่มาของการเขียนทั้งหมด
