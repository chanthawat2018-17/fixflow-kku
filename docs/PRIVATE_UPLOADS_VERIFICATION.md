# ผลตรวจที่เก็บรูปแยก

ตรวจเมื่อ 2026-10-02T09:21:25.040Z

ย้ายรูปเดิม 1 รูปจาก volume เดิมและตรวจ SHA256 ตรงกันก่อนเปลี่ยน mount สำเนาใน volume เดิมคงไว้ การตรวจนี้ยืนยันด้วยว่า bytes ที่เปิดผ่าน endpoint ตรงกับไฟล์ในโฟลเดอร์ใหม่

ตรวจรูปเดิมผ่าน HTTP บนพอร์ต 8090 การเพิ่ม ลบ และ restart ระหว่างทดสอบทำเฉพาะระบบแยกพอร์ต 8190

ผ่าน 14/14 กรณี

| Test | Result |
|---|---|
| Main image storage is a host folder outside the document root | PASS |
| Test storage uses its own named volume | PASS |
| Uploaded image is ignored by Git | PASS |
| Owner and admin can read the migrated image; bytes match the host file | PASS |
| Guest cannot read the migrated image endpoint | PASS |
| Other user cannot read the migrated image endpoint | PASS |
| Direct image URL blocked: /uploads/ | PASS |
| Direct image URL blocked: /uploads_fixflow/ | PASS |
| Direct image URL blocked: /storage/uploads/ | PASS |
| New image can be uploaded and served through the protected endpoint | PASS |
| Image persists after restarting the test web container | PASS |
| Logout prevents access to the image in another tab | PASS |
| A soft-deleted request no longer exposes its image | PASS |
| Test uploads did not change main system image files | PASS |

Apache configuration ผ่าน apache2ctl -t รูปจริงอยู่ใน uploads_fixflow ซึ่งถูกกันออกจาก Git และ Docker build context

ไม่ได้เปลี่ยนสิทธิ์ Windows เพื่อห้ามเจ้าของเครื่องอ่านรูป และไม่ได้อ้างว่าทดสอบ symlink จริงในรอบนี้
