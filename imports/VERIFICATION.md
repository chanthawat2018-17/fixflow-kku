# ผลทดสอบไฟล์ Import อุปกรณ์

วันที่ 2 ตุลาคม 2569 ทดสอบบน MariaDB 10.11 ของ project `fixflow-kku-test` ด้วยบัญชี `fixflow_app` ซึ่งเป็นบัญชีเดียวกับที่ใช้ใน phpMyAdmin

ผ่าน 8/8 กรณี:

- Each registered location has exactly six active equipment choices
- Six exact names are available
- All existing repair requests and snapshots are unchanged
- Original equipment rows remain intact but deactivated
- Repeated import adds no duplicate equipment
- Repeated import preserves equipment condition
- New rooms receive six items when importing again
- Closed locations stay closed

ข้อมูลอุปกรณ์ก่อน Import ในชุดทดสอบ: 13 แถว; ทดสอบ Import ซ้ำและเพิ่มห้องใหม่แล้ว โดยไม่เปลี่ยนฐานข้อมูลหลักที่พอร์ต 8090/8091
