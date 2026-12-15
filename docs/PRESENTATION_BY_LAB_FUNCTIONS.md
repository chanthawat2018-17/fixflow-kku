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

## คนที่ 1 — รับข้อมูล ตรวจข้อมูล และจัดการ Error

### เปิดโค้ดและเทียบกับ Lab

- FixFlow: [input/get_value/integer/length_rule](C:/dbwebsec-lab/fixflow-kku/app/core.php:35), [ตรวจสมัครสมาชิก](C:/dbwebsec-lab/fixflow-kku/app/actions.php:9), [Error Handler](C:/dbwebsec-lab/fixflow-kku/public/index.php:29)
- Lab: [ตรวจข้อมูลก่อนเพิ่มหนังสือ](C:/dbwebsec-lab/www/Lab09/Lab09_add_book_secure.php:6), [นับความยาวข้อความ](C:/dbwebsec-lab/www/Lab09/Lab09_config.php:44)

### โค้ดที่ชี้ตอนพูด

**แหล่งโค้ด:** [app/core.php](C:/dbwebsec-lab/fixflow-kku/app/core.php:35) · บรรทัด 35–51

```php
function input(string $name, string $default=''): string {
    $v = $_POST[$name] ?? $default;
    if (!is_string($v)) { throw new HttpError(422,'รูปแบบข้อมูลไม่ถูกต้อง'); }
    return trim($v);
}
function get_value(string $name, string $default=''): string {
    $v = $_GET[$name] ?? $default;
    if (!is_string($v)) { throw new HttpError(400,'รูปแบบข้อมูลไม่ถูกต้อง'); }
    return trim($v);
}
function integer(mixed $v): int {
    if (!is_scalar($v) || !filter_var($v,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]])) { throw new HttpError(422,'หมายเลขรายการไม่ถูกต้อง'); }
    return (int)$v;
}
function length_rule(string $value, int $min, int $max, string $label): string {
    if (!mb_check_encoding($value,'UTF-8') || mb_strlen($value) < $min || mb_strlen($value) > $max) { throw new HttpError(422,"$label ต้องมี $min–$max ตัวอักษร"); }
    return $value;
```

**แหล่งโค้ด:** [app/actions.php](C:/dbwebsec-lab/fixflow-kku/app/actions.php:9) · บรรทัด 9–13

```php
        $username=strtolower(input('username'));
        if (!preg_match('/^[a-z0-9_]{3,50}$/D',$username)) { throw new HttpError(422,'ชื่อผู้ใช้ต้องเป็น a–z ตัวเลข หรือ _ จำนวน 3–50 ตัว'); }
        $name=length_rule(input('display_name'),2,100,'ชื่อแสดงผล');
        $email=length_rule(input('email'),3,150,'อีเมล');
        if (!filter_var($email,FILTER_VALIDATE_EMAIL)) { throw new HttpError(422,'อีเมลไม่ถูกต้อง'); }
```

**แหล่งโค้ด:** [public/index.php](C:/dbwebsec-lab/fixflow-kku/public/index.php:32) · บรรทัด 32–36

```php
    $status=$e instanceof HttpError?$e->status:500;
    if(!headers_sent()) { http_response_code($status); }
    if(!($e instanceof HttpError)) { error_log('FixFlow error: '.$e->getMessage()); }
    if(!$rendered) { page_start('ไม่สามารถดำเนินการได้','error'); }
    error_box($e instanceof HttpError?$e->getMessage():'ระบบไม่สามารถดำเนินการได้ในขณะนี้ กรุณาลองใหม่ภายหลัง');
```

### ความหมายของฟังก์ชัน

| ตัวที่ต้องอธิบาย | รับอะไร/ทำอะไร/คืนอะไร |
|---|---|
| $_GET / $_POST | รับค่าจาก query string หรือ body ของฟอร์ม เป็นข้อมูลที่ต้องตรวจ ไม่ใช่ข้อมูลที่เชื่อได้ทันที |
| is_string($v) | คืน boolean ว่าเป็น string หรือไม่ ป้องกันการส่ง array แทนข้อความ |
| trim($v) | คืนข้อความที่ตัดช่องว่างหัวท้าย ไม่ใช่ตัวป้องกัน SQLi/XSS |
| filter_var(..., FILTER_VALIDATE_INT) | คืนจำนวนเต็มเมื่อผ่าน หรือ false เมื่อไม่ผ่าน ใน integer() บังคับค่าตั้งแต่ 1 |
| filter_var(..., FILTER_VALIDATE_EMAIL) | ตรวจรูปแบบอีเมล ไม่ได้พิสูจน์ว่าอีเมลเป็นของผู้สมัครหรือรับเมลได้ |
| preg_match($pattern,$value) | คืน 1 เมื่อรูปแบบตรง, 0 เมื่อไม่ตรง หรือ false เมื่อ pattern ผิด ใช้จำกัด username |
| mb_strlen($value) | นับความยาวเป็นตัวอักษร ใช้กับภาษาไทยได้ ต่างจาก strlen() ที่นับไบต์ |
| length_rule() | helper ตรวจ UTF-8 และช่วงความยาว ผ่านแล้วคืน string ไม่ผ่าน throw HttpError |
| http_response_code($status) | กำหนด HTTP status เช่น 422 เมื่อข้อมูลไม่ผ่าน หรือ 500 เมื่อ error ทั่วไป |
| error_log($message) | ส่งรายละเอียดไป Log ภายใน Server ไม่ใช่แสดง exception ให้ผู้ใช้เห็น |

### บทพูดต่อเนื่อง

“ส่วนของผมคือการรับข้อมูลและตรวจข้อมูลก่อนใช้งานครับ แนวคิดมาจาก Lab เรื่อง Form และ Input Validation ตัวแปร GET ใช้รับคำค้นหรือ ID จาก URL ส่วน POST ใช้รับข้อมูลสมัครสมาชิกและแจ้งซ่อม แต่ค่าที่เข้ามาอาจถูกแก้เองได้ จึงต้องตรวจที่ PHP อีกครั้งครับ

ตรงฟังก์ชัน input ผมอ่านค่าจาก POST แล้วใช้ is_string ตรวจว่าค่านั้นเป็นข้อความ ถ้าผู้ใช้ส่งเป็น array จะปฏิเสธ จากนั้น trim ตัดช่องว่างหัวท้าย ส่วน get_value ทำแบบเดียวกันกับ GET ครับ trim มีหน้าที่จัดรูปข้อความ ไม่ได้ทำให้ข้อมูลปลอดภัยจาก SQL Injection หรือ XSS ด้วยตัวมันเอง

สำหรับ ID ใช้ filter_var กับ FILTER_VALIDATE_INT แล้วกำหนด min_range เป็นหนึ่ง จึงไม่รับข้อความติดตัวเลขหรือเลขติดลบ ส่วนอีเมลใช้ FILTER_VALIDATE_EMAIL ตรวจรูปแบบ Username ใช้ preg_match จำกัดเป็นตัวอักษรอังกฤษ ตัวเลข และ underscore ตั้งแต่สามถึงห้าสิบตัวครับ

ข้อความภาษาไทยตรวจด้วย mb_strlen เพราะ strlen นับเป็นไบต์ ฟังก์ชัน length_rule ของระบบครอบการตรวจความยาวขั้นต่ำและสูงสุด รวมถึงตรวจ encoding ถ้าไม่ผ่านจะโยน HttpError ออกไป ไม่ปล่อยให้ข้อมูลผิดรูปแบบไหลถึงการบันทึกครับ

สุดท้ายถ้าเป็นข้อผิดพลาดที่เรากำหนด เช่นข้อมูลไม่ผ่าน จะตอบ HTTP status พร้อมข้อความที่ผู้ใช้เข้าใจได้ ถ้าเป็นข้อผิดพลาดภายในที่ไม่คาดไว้ จะใช้ error_log เก็บรายละเอียดที่ Server และหน้าเว็บแสดงข้อความกลาง วิธีนี้ไม่เปิดเผย SQL หรือรายละเอียดฐานข้อมูลบนหน้าจอครับ”

### สาธิตและคำถามเตรียมตอบ

สาธิตส่งอีเมลผิดรูปแบบหรือหัวข้องานสั้นกว่า 5 ตัวอักษร ดู response และตรวจว่าไม่มีข้อมูลใหม่ หาก Browser กันไว้ก่อน ให้ทดสอบคำขอของบัญชีตนเองด้วยชุดทดสอบเพื่อเห็นการตรวจ PHP

**ถ้าอาจารย์ถาม “ตรวจใน HTML แล้วทำไมต้อง PHP?”** ตอบว่า “ผู้ใช้แก้ HTML หรือส่งคำขอเองได้ครับ การตรวจ Browser ช่วยใช้งาน ส่วน Server เป็นจุดบังคับกฎจริง”

**ถ้าถาม “validation แก้ SQLi/XSS ได้ทั้งหมดไหม?”** ตอบว่า “ไม่ได้ครับ ข้อความรายละเอียดมีอักขระหลากหลายที่ถูกต้องได้ จึงต้องใช้ Prepared Statement และ Output Encoding ต่อด้วย”

**ส่งต่อ:** “เมื่อข้อมูลผ่าน validation แล้ว คนต่อไปจะอธิบายวิธีส่งข้อมูลเข้าฐานข้อมูลโดยไม่ต่อเป็น SQL ครับ”

## คนที่ 2 — ฐานข้อมูล CRUD, SQLi และ Least Privilege

### เปิดโค้ดและเทียบกับ Lab

- FixFlow: [db/query/rows/one](C:/dbwebsec-lab/fixflow-kku/app/core.php:11), [ค้นหา](C:/dbwebsec-lab/fixflow-kku/app/pages.php:52), [สิทธิ์ DB](C:/dbwebsec-lab/fixflow-kku/database/02-permissions.sh:8)
- Lab: [ค้นหาด้วย Prepared Statement](C:/dbwebsec-lab/www/Lab08/Lab08_search_secure.php:18); CRUD จาก Lab 4–5

### โค้ดที่ชี้ตอนพูด

**แหล่งโค้ด:** [app/core.php](C:/dbwebsec-lab/fixflow-kku/app/core.php:20) · บรรทัด 20–30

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
function rows(string $sql, array $params = []): array { return query($sql,$params)->get_result()->fetch_all(MYSQLI_ASSOC); }
function one(string $sql, array $params = []): ?array { return query($sql,$params)->get_result()->fetch_assoc(); }
```

**แหล่งโค้ด:** [app/pages.php](C:/dbwebsec-lab/fixflow-kku/app/pages.php:52) · บรรทัด 52–55

```php
    if($search!=='') {
        $like='%'.str_replace(['!','%','_'],['!!','!%','!_'],$search).'%';
        $where.=" AND (r.title LIKE ? ESCAPE '!' OR r.description LIKE ? ESCAPE '!' OR r.equipment_snapshot LIKE ? ESCAPE '!' OR CONCAT('FF-',LPAD(r.request_id,5,'0')) LIKE ? ESCAPE '!')";
        array_push($params,$like,$like,$like,$like);
```

**แหล่งโค้ด:** [database/02-permissions.sh](C:/dbwebsec-lab/fixflow-kku/database/02-permissions.sh:8) · บรรทัด 8–13

```sql
GRANT SELECT, INSERT ON fixflow.users TO 'fixflow_app'@'%';
GRANT SELECT, INSERT, UPDATE ON fixflow.locations TO 'fixflow_app'@'%';
GRANT SELECT, INSERT, UPDATE ON fixflow.equipment TO 'fixflow_app'@'%';
GRANT SELECT, INSERT, UPDATE ON fixflow.repair_requests TO 'fixflow_app'@'%';
GRANT SELECT, INSERT, DELETE ON fixflow.attachments TO 'fixflow_app'@'%';
GRANT SELECT, INSERT ON fixflow.activity_logs TO 'fixflow_app'@'%';
```

### ความหมายของฟังก์ชัน

| ตัวที่ต้องอธิบาย | รับอะไร/ทำอะไร/คืนอะไร |
|---|---|
| new mysqli(...) | สร้าง object เชื่อมฐานข้อมูลจาก host/user/password/database; เว็บใช้บัญชี fixflow_app |
| set_charset('utf8mb4') | กำหนด charset ของการเชื่อมต่อให้รองรับข้อความไทยและ Unicode |
| prepare($sql) | คืน mysqli_stmt สำหรับ SQL ที่มี placeholder ? โดยเตรียมโครงสร้างก่อนผูกข้อมูล |
| bind_param($types,...$params) | ผูกค่าให้ placeholder; i คือ integer, s คือ string ใน helper นี้ |
| execute() | รัน statement ที่เตรียมและ bind แล้ว ใช้ได้กับ SELECT/INSERT/UPDATE/DELETE |
| get_result() | รับ result ของ SELECT ไปอ่านแถว |
| fetch_assoc() / fetch_all(MYSQLI_ASSOC) | อ่านหนึ่งแถวหรือทุกแถวเป็น array ที่มีชื่อคอลัมน์เป็น key |
| query() / one() / rows() | helper ลดการเขียน prepare/bind/execute ซ้ำ ไม่ใช่ฟังก์ชัน query แบบต่อ SQL เอง |
| GRANT | คำสั่งกำหนดสิทธิ์ฐานข้อมูลรายตาราง ไม่ใช่ Role Admin/User ของเว็บ |

### บทพูดต่อเนื่อง

“ส่วนของผมคือการติดต่อฐานข้อมูลและป้องกัน SQL Injection ครับ พื้นฐานมาจาก Lab CRUD และ Lab Prepared Statement ในระบบนี้ฟังก์ชัน db สร้างการเชื่อมต่อด้วย MySQLi แล้วกำหนด utf8mb4 ให้เก็บภาษาไทยได้ ส่วนชื่อบัญชีและรหัสผ่านอ่านจาก environment ครับ

ฟังก์ชัน query รับสองอย่าง คือ SQL กับ array ของข้อมูล ขั้นแรก prepare เตรียม SQL ที่เขียนเครื่องหมายคำถามไว้ จากนั้น bind_param ผูกค่าจริงกับแต่ละตำแหน่ง และ execute จึงรันคำสั่ง เราไม่ได้เอาคำค้นหรือข้อความจากฟอร์มมาต่อเป็นโครงสร้าง SQL ครับ

ใน bind_param ตัว i ใช้กับจำนวนเต็ม และ s ใช้กับข้อความ Helper ตรวจชนิดแล้วสร้าง string ของชนิดให้ครบทุกค่า ตัวแปร params เป็นค่าที่ต้องผูก ส่วนเครื่องหมายสามจุดเป็นการกระจาย array เป็น arguments ครับ

ถ้าเป็น SELECT จะอ่านด้วย get_result แล้ว fetch_assoc สำหรับหนึ่งแถว หรือ fetch_all สำหรับหลายแถว Helper one และ rows รวมขั้นตอนนี้ไว้ พื้นฐาน SELECT INSERT UPDATE DELETE ยังเหมือนที่เรียน เพียงเรียกผ่าน helper ที่ใช้ Prepared Statement ทั้งหมดครับ การลบงานของระบบใช้ UPDATE deleted_at เพื่อซ่อนงานและรักษาประวัติ ส่วนการถอดรูปมี DELETE ข้อมูลรูปจริง

ตัวอย่างช่องค้นหาจะใช้ LIKE ตามด้วยเครื่องหมายคำถาม แม้ผู้ใช้ส่ง quote หรือ OR เข้ามา ค่านั้นยังเป็นข้อความค้นหา ไม่กลายเป็นคำสั่ง อีกส่วนหนึ่ง escape เครื่องหมายเปอร์เซ็นต์กับ underscore เพราะสองตัวนี้เป็น wildcard ของ LIKE แต่การ escape wildcard เป็นคนละหน้าที่กับ Prepared Statement ครับ

อีกชั้นคือ Least Privilege เว็บไม่ได้เชื่อมด้วย root แต่ใช้ fixflow_app และ GRANT เท่าที่แต่ละตารางต้องใช้ เช่น Log ให้ SELECT กับ INSERT แต่ไม่ให้ UPDATE หรือ DELETE ส่วนคำสั่ง CREATE DROP ALTER และ GRANT ไม่ได้ให้บัญชีเว็บครับ Admin ของหน้าเว็บจึงไม่ได้แปลว่าเป็น root ของฐานข้อมูล”

### สาธิตและคำถามเตรียมตอบ

ค้นหาคำปกติ แล้วค้นหา `' OR '1'='1' -- ` ผลต้องไม่กลายเป็นงานทุกคน เปิด prepare/bind ประกอบ การทดสอบที่ Login มี regex username ปฏิเสธ quote ก่อน SQL จึงเลือกช่องค้นหาเพื่ออธิบาย Prepared Statement โดยตรง

Login phpMyAdmin เป็น fixflow_app แล้วใช้ `SHOW GRANTS FOR CURRENT_USER;` ดูสิทธิ์ ไม่ใช้ root สาธิต Least Privilege

**ถ้าอาจารย์ถาม “Prepared Statement ตรวจเจ้าของงานด้วยไหม?”** ตอบว่า “ไม่ครับ มันแยกข้อมูลจาก SQL ส่วน owner ต้องมีเงื่อนไข user_id และตรวจสิทธิ์ที่ Server อีกชั้น”

**ส่วนเสริมถ้าถามการบันทึกหลายอย่าง:** `begin_transaction()` เริ่มชุดบันทึก, `commit()` ยืนยัน, `rollback()` ยกเลิกการเปลี่ยน DB เมื่อผิดพลาด โค้ดอยู่ที่ [actions.php](C:/dbwebsec-lab/fixflow-kku/app/actions.php:56) และ [จบ transaction](C:/dbwebsec-lab/fixflow-kku/app/actions.php:109) filesystem ไม่ rollback ตาม DB อัตโนมัติ

**ส่งต่อ:** “ฐานข้อมูลรับข้อมูลอย่างปลอดภัยแล้ว ต่อไปคือการตรวจว่าใคร Login และคนนั้นมีสิทธิ์กับงานใดครับ”

## คนที่ 3 — Login, Role และสิทธิ์เจ้าของงาน

### เปิดโค้ดและเทียบกับ Lab

- FixFlow: [สมัคร](C:/dbwebsec-lab/fixflow-kku/app/actions.php:19), [Login](C:/dbwebsec-lab/fixflow-kku/app/actions.php:35), [Role](C:/dbwebsec-lab/fixflow-kku/app/core.php:68), [owner/status](C:/dbwebsec-lab/fixflow-kku/app/core.php:106)
- Lab: [password_hash](C:/dbwebsec-lab/www/Lab06/Lab06_create_user.php:41), [password_verify](C:/dbwebsec-lab/www/Lab06/Lab06_login_process.php:28), [is_admin/can_modify_comment](C:/dbwebsec-lab/www/Lab11/Lab11_config.php:55)

### โค้ดที่ชี้ตอนพูด

**แหล่งโค้ด:** [app/actions.php](C:/dbwebsec-lab/fixflow-kku/app/actions.php:19) · บรรทัด 19–19

```php
            query("INSERT INTO users (username,email,display_name,password_hash,role) VALUES (?,?,?,?,'user')",[$username,$email,$name,password_hash($password,PASSWORD_DEFAULT)]);
```

**แหล่งโค้ด:** [app/actions.php](C:/dbwebsec-lab/fixflow-kku/app/actions.php:35) · บรรทัด 35–42

```php
            $u=one('SELECT * FROM users WHERE username=?',[$username]);
            $hash=$u['password_hash'] ?? '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
            if (!password_verify($password,$hash) || !$u) {
                audit('login_failed','ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง',null,null,$username);
                if ((int)$failed['n']+1>=5) { audit('login_locked','ระงับการลองเข้าสู่ระบบ 5 นาที',null,null,$username); }
                throw new HttpError(422,'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง');
            }
            audit('login_success','เข้าสู่ระบบสำเร็จ',null,(int)$u['user_id'],$username);
```

**แหล่งโค้ด:** [app/core.php](C:/dbwebsec-lab/fixflow-kku/app/core.php:68) · บรรทัด 68–73

```php
function current_user(): ?array {
    return isset($_SESSION['user_id']) ? one('SELECT user_id,username,email,display_name,role FROM users WHERE user_id=?',[(int)$_SESSION['user_id']]) : null;
}
function is_admin(): bool { return ($GLOBALS['user']['role'] ?? '') === 'admin'; }
function require_user(): void { if (!$GLOBALS['user']) { redirect('login'); } }
function require_admin(): void { require_user(); if (!is_admin()) { deny(); } }
```

**แหล่งโค้ด:** [app/core.php](C:/dbwebsec-lab/fixflow-kku/app/core.php:106) · บรรทัด 106–113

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

### ความหมายของฟังก์ชัน

| ตัวที่ต้องอธิบาย | รับอะไร/ทำอะไร/คืนอะไร |
|---|---|
| password_hash($password,PASSWORD_DEFAULT) | สร้าง hash พร้อมข้อมูลที่ต้องใช้ตรวจรหัสผ่าน ไม่เก็บรหัสผ่านตรง ๆ ไม่ต้องสร้าง salt เอง |
| password_verify($password,$hash) | คืน boolean ว่ารหัสผ่านตรงกับ hash หรือไม่ ไม่ใช่การถอดรหัส |
| current_user() | อ่าน user_id จาก Session แล้วอ่านข้อมูล/Role ปัจจุบันจาก DB คืนแถวผู้ใช้หรือ null |
| is_admin() | คืน boolean ว่า Role จาก DB เป็น admin |
| require_user() / require_admin() | helper บังคับ Login/Role ถ้าไม่มีสิทธิ์ redirect หรือ deny |
| request_record($id,$lock,$modify) | อ่านงาน ตรวจ owner/Role/สถานะ แล้วคืนงานที่เข้าถึงได้ ไม่ผ่านจะ throw |
| deny() | บันทึก access_denied แล้วส่ง HttpError 403 |

### บทพูดต่อเนื่อง

“ส่วนของผมคือ Authentication กับ Authorization ครับ Authentication คือพิสูจน์ว่าเป็นผู้ใช้คนใด ส่วน Authorization คือผู้ใช้คนนั้นทำอะไรกับข้อมูลนี้ได้บ้าง แนวคิดมาจาก Lab Login และ Lab ตรวจเจ้าของข้อมูลครับ

ตอนสมัครใช้ password_hash กับ PASSWORD_DEFAULT เพื่อเก็บ hash แทนรหัสผ่านจริง ฟังก์ชันจัดการ salt ให้แล้ว ตอน Login อ่าน hash ของบัญชีแล้วส่งรหัสผ่านที่กรอกกับ hash เข้า password_verify ถ้าตรงจะได้ true เราไม่ได้ถอดรหัส hash กลับมาเป็นรหัสผ่านครับ

INSERT ตอนสมัครกำหนด role เป็น user ตายตัว ไม่ได้อ่าน role จาก POST ดังนั้นผู้ใช้เพิ่ม role เท่ากับ admin ใน HTML ก็ไม่ทำให้เป็น Admin ส่วนตอนใช้งาน current_user อ่าน user_id จาก Session แล้วอ่าน Role จากฐานข้อมูล ไม่เชื่อ Role ที่ส่งมาเองครับ

สำหรับหน้า Admin มี require_admin ซึ่งเรียก require_user ตรวจ Login ก่อน แล้วใช้ is_admin ตรวจ Role ถ้าไม่ใช่ Admin จะปฏิเสธ การซ่อนเมนูช่วยหน้าจอ แต่ที่ป้องกันจริงคือการตรวจ PHP ตรงนี้ครับ

ระดับงานใช้ request_record อ่านงานตาม ID แล้วเปรียบเทียบ user_id ของงานกับ user_id ที่ Login User จึงดูงานของตนเอง ส่วน Admin ดูได้ทุกงาน หากเป็นการแก้ไขหรือลบจะต้องเป็นงานตนเองและสถานะ pending ด้วย ไม่ใช่แค่เป็นเจ้าของแล้วแก้ได้ตลอดครับ

เพราะฉะนั้นการเปลี่ยน ID ใน URL หรือส่งฟอร์มเองจะไม่ข้ามสิทธิ์ Server อ่านเจ้าของและสถานะจริงจากฐานข้อมูลก่อน รูปแนบก็เรียกการตรวจงานเดียวกันก่อนส่งไฟล์ โดยคนที่หกจะชี้ endpoint รูปอีกครั้งครับ”

### สาธิตและคำถามเตรียมตอบ

User B เปิด ID งานของ A ต้องได้ 403; B เปิดหน้า logs ต้องได้ 403 สมัครบัญชีทดสอบใหม่แล้วเพิ่ม `role=admin` ใน POST ผล role ใน DB ต้องเป็น user

เปิดฟอร์มแก้งาน pending ค้างไว้ แล้ว Admin รับงาน จากนั้น User ส่งฟอร์มเก่า ต้องปฏิเสธ 403 เพราะไม่ pending ส่วนฟอร์ม version เก่าขณะที่งานยัง pending จะได้ 409; lock/version เป็นส่วนที่เพิ่มในโครงการ ที่ [actions.php](C:/dbwebsec-lab/fixflow-kku/app/actions.php:58)

**ส่วนเสริม Login ถี่จากแนวคิด Lab 7:** [โค้ดนับครั้ง](C:/dbwebsec-lab/fixflow-kku/app/actions.php:32) นับ login_failed ของคู่ username/IP ใน 5 นาที ครบ 5 ครั้งสร้าง login_locked และพัก 5 นาที ครั้งที่ห้าปกติตอบ 422 ครั้งถัดไปตอบ 429 ส่วน GET_LOCK/RELEASE_LOCK เป็น SQL ที่เพิ่มเพื่อจัดคำขอพร้อมกัน ไม่ใช่ฟังก์ชัน PHP ที่อาจารย์ให้ทุกบรรทัด

**ถ้าอาจารย์ถาม “Admin แก้รายละเอียดงานทุกคนได้ไหม?”** ตอบว่า “ระบบนี้ Admin เปลี่ยนสถานะและบันทึกผลซ่อมครับ การแก้รายละเอียดหรือลบผ่าน request_record แบบ modify ยังจำกัดงานตนเองที่ pending ไม่เหมือนตัวอย่าง comment บาง Lab ที่ให้ Admin แก้ทั้งหมด”

**ส่งต่อ:** “นอกจากสิทธิ์แล้ว คำขอและข้อความที่ผู้ใช้ส่งมาต้องไม่ถูกนำไปรันเป็น HTML หรือยอมรับคำขอปลอม คนต่อไปจะอธิบาย XSS กับ CSRF ครับ”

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

## คนที่ 5 — Session, Timeout และ Logout

### เปิดโค้ดและเทียบกับ Lab

- FixFlow: [ตั้ง cookie/เริ่ม Session](C:/dbwebsec-lab/fixflow-kku/app/core.php:92), [หลัง Login](C:/dbwebsec-lab/fixflow-kku/app/actions.php:43), [Timeout](C:/dbwebsec-lab/fixflow-kku/app/core.php:95), [destroy_login](C:/dbwebsec-lab/fixflow-kku/app/core.php:79), [logout action](C:/dbwebsec-lab/fixflow-kku/app/actions.php:49)
- Lab: [Session cookie](C:/dbwebsec-lab/www/Lab07/Lab07_config.php:21), [destroy_session_safely](C:/dbwebsec-lab/www/Lab07/Lab07_config.php:51), [Idle/Absolute Timeout](C:/dbwebsec-lab/www/Lab07/Lab07_auth_check.php:14)

### โค้ดที่ชี้ตอนพูด

**แหล่งโค้ด:** [app/core.php](C:/dbwebsec-lab/fixflow-kku/app/core.php:92) · บรรทัด 92–94

```php
    session_name('FIXFLOWSESSID');
    session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>getenv('COOKIE_SECURE')==='1' || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off'),'httponly'=>true,'samesite'=>'Lax']);
    session_start();
```

**แหล่งโค้ด:** [app/actions.php](C:/dbwebsec-lab/fixflow-kku/app/actions.php:43) · บรรทัด 43–44

```php
            session_regenerate_id(true);
            $_SESSION=['user_id'=>(int)$u['user_id'],'login_at'=>time(),'last_activity'=>time(),'csrf_token'=>bin2hex(random_bytes(32))];
```

**แหล่งโค้ด:** [app/core.php](C:/dbwebsec-lab/fixflow-kku/app/core.php:95) · บรรทัด 95–102

```php
    if (isset($_SESSION['user_id'])) {
        $now=time();
        if ($now-($_SESSION['last_activity'] ?? 0)>=(int)(getenv('IDLE_TIMEOUT') ?: 1800) || $now-($_SESSION['login_at'] ?? 0)>=(int)(getenv('ABSOLUTE_TIMEOUT') ?: 28800)) {
            audit('session_expired');
            destroy_login(); session_start(); session_regenerate_id(true);
            flash('หมดเวลาใช้งาน กรุณาเข้าสู่ระบบอีกครั้ง');
        } else { $_SESSION['last_activity']=$now; }
    }
```

**แหล่งโค้ด:** [app/core.php](C:/dbwebsec-lab/fixflow-kku/app/core.php:79) · บรรทัด 79–84

```php
function destroy_login(): void {
    $_SESSION=[];
    $p=session_get_cookie_params();
    setcookie(session_name(),'', ['expires'=>time()-42000,'path'=>$p['path'],'secure'=>$p['secure'],'httponly'=>true,'samesite'=>'Lax']);
    session_destroy();
}
```

### ความหมายของฟังก์ชัน

| ตัวที่ต้องอธิบาย | รับอะไร/ทำอะไร/คืนอะไร |
|---|---|
| session_name('FIXFLOWSESSID') | ตั้งชื่อ cookie Session ของเว็บก่อนเริ่ม Session |
| session_set_cookie_params([...]) | ตั้ง path/lifetime/HttpOnly/SameSite/Secure ก่อน session_start |
| session_start() | เปิดอ่าน Session เดิมตาม cookie หรือเริ่ม Session ใหม่ ให้ใช้ $_SESSION ได้ |
| session_regenerate_id(true) | เปลี่ยน Session ID และลบข้อมูล Session ของ ID เก่า ไม่ใช่เปลี่ยน user_id |
| $_SESSION | ข้อมูลฝั่ง Server เช่น user_id/login_at/last_activity; cookie เก็บ ID สำหรับอ้าง Session |
| time() | คืน Unix timestamp เป็นจำนวนวินาที ใช้ลบกันเพื่อหาเวลาที่ผ่านไป |
| getenv('IDLE_TIMEOUT') | อ่านค่ากำหนดเวลา ตัวอย่าง FixFlow เก็บใน environment; Lab ใช้ constants |
| session_get_cookie_params() | คืน array ค่าของ Session cookie เพื่อนำ path/secure มาใช้ตอนลบ cookie |
| setcookie(...) | ส่ง header ไปให้ Browser ตั้ง cookie หมดอายุ ไม่ใช่ลบข้อมูล Session ฝั่ง Server |
| session_destroy() | ทำลายข้อมูล Session ฝั่ง Server; ต้องล้าง $_SESSION และหมดอายุ cookie ด้วย |
| destroy_login() | helper ของระบบที่รวมขั้นตอน Logout; แนวคิดเดียวกับ destroy_session_safely ใน Lab 7 |

### บทพูดต่อเนื่อง

“ส่วนของผมรวม Session, Timeout และ Logout ครับ เพราะทั้งหมดจัดการอายุของการ Login และใช้ข้อมูลใน Session เดียวกัน แนวคิดมาจาก Lab 6 และ Lab 7

เริ่มจาก bootstrap ตั้งชื่อ Session เป็น FIXFLOWSESSID จากนั้น session_set_cookie_params กำหนด cookie ก่อน session_start ครับ HttpOnly ช่วยไม่ให้ JavaScript อ่าน cookie นี้ SameSite เป็น Lax ลดการส่ง cookie ในบางคำขอข้ามไซต์ และ Secure เปิดเมื่อเป็น HTTPS หรือกำหนด configuration ไม่ได้เปิดตายตัวบน localhost ที่เป็น HTTP ส่วน strict mode เปิดไว้ใน php.ini ครับ

เมื่อ session_start ทำงาน PHP จะอ่าน Session เดิมหรือสร้างใหม่ ข้อมูลอย่าง user_id เก็บใน Session ฝั่ง Server ส่วน Browser ถือ cookie ที่อ้าง Session หลังตรวจรหัสผ่านผ่านแล้ว เราเรียก session_regenerate_id โดยส่ง true เพื่อเปลี่ยน ID และลบข้อมูล ID เก่า ลดความเสี่ยงจาก Session Fixation ครับ มันเปลี่ยน Session ID ไม่ได้เปลี่ยนหมายเลขผู้ใช้

หลัง Login จะเก็บ login_at กับ last_activity ด้วย time ซึ่งเป็นวินาที จากนั้นทุก request ที่ยัง Login จะเอาเวลาปัจจุบันลบ last_activity เพื่อตรวจ idle timeout และลบ login_at เพื่อตรวจ absolute timeout ค่าเริ่มต้นของระบบคือไม่ใช้งานสามสิบนาที หรือตั้งแต่ Login ครบแปดชั่วโมงครับ

สองเวลานี้ต่างกันตรงที่ last_activity อัปเดตเมื่อมี request แต่ login_at ไม่อัปเดต ดังนั้นการใช้งานต่อเนื่องช่วยไม่ให้หมด idle แต่ไม่ได้ต่ออายุ absolute ไปเรื่อย ๆ เมื่อถึงขีดจำกัด จะบันทึก session_expired เรียก destroy_login แล้วเริ่ม Session ใหม่พร้อมข้อความให้ Login อีกครั้งครับ การตรวจเกิดตอนมีคำขอถึง Server ไม่ใช่มีตัวจับเวลาล้างหน้าจอทันที

สุดท้าย Logout ใช้ destroy_login เริ่มจากล้าง array SESSION แล้วอ่าน cookie parameters เพื่อกำหนด path ให้ตรง ใช้ setcookie ตั้งวันหมดอายุย้อนหลัง และ session_destroy ลบข้อมูล Session ฝั่ง Server ต้องทำทั้งสองฝั่ง ไม่ใช่แค่ redirect ไป Login ครับ

ถ้ามีหลายแท็บใน Browser profile เดียวกันก็ใช้ Session ร่วมกัน Logout จากแท็บแรกแล้วแท็บที่สองส่งคำขอใหม่จะใช้งานต่อไม่ได้ แต่ HTML ที่เปิดค้างอาจยังเห็นอยู่ก่อน reload จึงต้องสาธิตด้วยการ reload หรือกดเปิดงานใหม่ครับ”

### สาธิตและคำถามเตรียมตอบ

สำหรับระบบทดสอบแยก ตั้ง idle timeout สั้น เช่น 30 วินาที รอโดยไม่ส่ง request แล้วเปิดหน้าที่ต้อง Login ต้องถูกส่งไป Login; ทดสอบ Logout ด้วยสองแท็บ profile เดียวกันและ reload แท็บที่สอง ไม่ต้องเปลี่ยนค่าเว็บหลักระหว่างนำเสนอ ถ้าดู Session ID ก่อน/หลัง Login ให้ดูเฉพาะในเครื่อง ไม่ใส่ค่าจริงในภาพเผยแพร่

**ถ้าอาจารย์ถาม “idle กับ absolute ต่างกันอย่างไร?”** ตอบว่า “idle นับจากคำขอล่าสุดและอัปเดตได้ ส่วน absolute นับจากเวลา Login และไม่ต่ออายุแม้ใช้งานอยู่ครับ”

**ถ้าถาม “session_destroy พอไหม?”** ตอบว่า “มันลบข้อมูล Server ครับ เราล้างตัวแปร SESSION และทำ cookie หมดอายุด้วย เพื่อไม่เหลือสถานะ Login ที่ฝั่ง Browser”

**ถ้าถาม “Lab มีตรวจ User-Agent ด้วย ทำไมไม่พูด?”** ตอบว่า “ตัวอย่าง Lab มีครับ แต่ FixFlow ไม่ได้บังคับตรวจแบบเดียวกัน จึงอธิบายเฉพาะที่ระบบใช้งานจริง”

**ส่งต่อ:** “สุดท้ายเป็นฟังก์ชันตรวจไฟล์ เปิดรูปผ่านสิทธิ์ และบันทึกเหตุการณ์ตาม Lab 12 ครับ”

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
