# ER Diagram — FixFlow KKU

โครงสร้างตรงกับ `database/01-schema.sql` มี **6 Entity** ไม่มีตาราง category, status history, session หรือ login attempts แยกเพิ่ม ใช้ `equipment.type` เป็นค่าตายตัว และ `activity_logs` เก็บทั้งกิจกรรมและ Security

```mermaid
erDiagram
    users ||--o{ repair_requests : submits
    locations ||--o{ equipment : contains
    equipment ||--o{ repair_requests : concerns
    repair_requests ||--o{ attachments : has
    users |o--o{ activity_logs : acts
    repair_requests |o--o{ activity_logs : relates_to

    users {
        INT user_id PK
        VARCHAR username UK
        VARCHAR email UK
        VARCHAR display_name
        VARCHAR password_hash
        ENUM role
        DATETIME created_at
    }
    locations {
        INT location_id PK
        VARCHAR building
        VARCHAR floor
        VARCHAR room
        VARCHAR description
        BOOLEAN is_active
        DATETIME created_at
    }
    equipment {
        INT equipment_id PK
        VARCHAR asset_code UK
        VARCHAR name
        ENUM type
        INT location_id FK
        ENUM status
        BOOLEAN is_active
        DATETIME created_at
    }
    repair_requests {
        INT request_id PK
        INT user_id FK
        INT equipment_id FK
        VARCHAR title
        TEXT description
        VARCHAR equipment_snapshot
        VARCHAR location_snapshot
        ENUM type_snapshot
        ENUM priority
        ENUM status
        TEXT repair_result
        DATETIME created_at
        DATETIME updated_at
        DATETIME resolved_at
        DATETIME deleted_at
        INT version
    }
    attachments {
        INT attachment_id PK
        INT request_id FK
        VARCHAR original_name
        VARCHAR stored_name UK
        VARCHAR mime_type
        INT file_size
        DATETIME uploaded_at
    }
    activity_logs {
        BIGINT log_id PK
        INT user_id FK
        INT request_id FK
        VARCHAR action
        VARCHAR detail
        VARCHAR username_attempt
        VARCHAR ip_address
        DATETIME created_at
    }
```

## กฎความสัมพันธ์

- ผู้ใช้หนึ่งคนแจ้งซ่อมได้หลายรายการ แต่รายการหนึ่งมีเจ้าของคนเดียว
- สถานที่หนึ่งมีหลายอุปกรณ์ อุปกรณ์หนึ่งมีสถานที่ปัจจุบันหนึ่งแห่ง
- อุปกรณ์หนึ่งถูกแจ้งได้หลายครั้ง แต่รายการหนึ่งเลือกอุปกรณ์เดียว
- รายการหนึ่งแนบรูปได้ 0–5 รูป (จำกัดที่แอปพลิเคชันภายใต้ row lock)
- Log อาจไม่มีผู้ใช้ เช่น Login ล้มเหลวด้วยชื่อที่ไม่มีบัญชี และอาจไม่มีรายการ เช่น Login/Logout หรือแก้ทะเบียนอุปกรณ์
- ค่า snapshot เก็บชื่ออุปกรณ์ สถานที่ และประเภท ณ เวลาแจ้ง ไม่ใช่ Foreign Key และไม่เปลี่ยนเมื่อ Admin แก้ทะเบียน
- ใช้ soft delete กับรายการ (`deleted_at`) และปิดใช้งานทะเบียน (`is_active`) จึงไม่ต้อง cascade ลบประวัติ
- รูปที่เจ้าของลบจากรายการ pending ลบแถว attachments ใน transaction แล้วลบไฟล์หลัง commit

## จุดที่แก้จากภาพ ER ตั้งต้น

`password_hash` ไม่เป็น UNIQUE, วันเวลาเป็น DATETIME, เพิ่ม FK `request_id` ใน activity_logs อย่างชัดเจน, ให้ FK ใน Log เป็น NULL ได้, และเติมฟิลด์ผลการซ่อม/snapshot/version ที่จำเป็นต่อการทำงานจริง
