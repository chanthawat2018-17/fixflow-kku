# บทพูดคนที่ 1: รับข้อมูล ตรวจข้อมูล และจัดการ Error

แบ่งตามฟังก์ชันจาก Lab และโค้ดจริง ไม่เรียงตามสไลด์ ตรวจเมื่อ 6 ตุลาคม 2569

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

---

อ่าน `SHARED_NOTES.md` เพื่อดูการแบ่งหน้าที่ แหล่ง Lab และหมายเหตุร่วม ตัวอย่างเป็นช่วงของโค้ด ให้เปิดไฟล์เต็มตามลิงก์เพื่อดูบริบทก่อนซ้อม
