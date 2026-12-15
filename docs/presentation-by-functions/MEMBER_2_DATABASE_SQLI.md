# บทพูดคนที่ 2: ฐานข้อมูล CRUD, SQLi และ Least Privilege

แบ่งตามฟังก์ชันจาก Lab และโค้ดจริง ไม่เรียงตามสไลด์ ตรวจเมื่อ 6 ตุลาคม 2569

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

---

อ่าน `SHARED_NOTES.md` เพื่อดูการแบ่งหน้าที่ แหล่ง Lab และหมายเหตุร่วม ตัวอย่างเป็นช่วงของโค้ด ให้เปิดไฟล์เต็มตามลิงก์เพื่อดูบริบทก่อนซ้อม
