<?php
declare(strict_types=1);
require '/var/www/app/core.php';
if (PHP_SAPI!=='cli') { exit(1); }
if ((int)one('SELECT COUNT(*) AS n FROM users')['n']>0) { exit; }
$admin=getenv('ADMIN_PASSWORD') ?: '';
$demo=getenv('DEMO_PASSWORD') ?: '';
if (strlen($admin)<12 || strlen($demo)<12) { fwrite(STDERR,"Setup passwords must contain at least 12 characters.\n"); exit(1); }
db()->begin_transaction();
try {
    query("INSERT INTO users (username,email,display_name,password_hash,role) VALUES (?,?,?,?,'admin')",['admin','admin@fixflow.example','ผู้ดูแล FixFlow',password_hash($admin,PASSWORD_DEFAULT)]);
    if (getenv('SEED_DEMO')!=='1') { db()->commit(); exit; }
    foreach ([['student01','ณัฐพล ใจดี'],['student02','พิมพ์ชนก แสงทอง']] as [$username,$name]) {
        query("INSERT INTO users (username,email,display_name,password_hash,role) VALUES (?,?,?,?,'user')",[$username,$username.'@fixflow.example',$name,password_hash($demo,PASSWORD_DEFAULT)]);
    }
    $locations=[['อาคารวิทยวิภาส','3','SC9301','ห้องบรรยายรวม'],['อาคารวิทยวิภาส','4','SC9402','ห้องปฏิบัติการคอมพิวเตอร์'],['สำนักหอสมุด','2','Learning Space','พื้นที่อ่านหนังสือ'],['อาคาร SC.08','1','8101','ห้องเรียนรวม'],['อาคารวิทยวิภาส','1','Co-working','พื้นที่ทำงานร่วมกัน'],['อาคาร SC.08','2','8203','ห้องปฏิบัติการเครือข่าย']];
    foreach ($locations as $l) { query('INSERT INTO locations (building,floor,room,description) VALUES (?,?,?,?)',$l); }
    $equipment=[['PRJ-001','โปรเจกเตอร์ Epson EB-X51','projector',1,'broken'],['PC-014','คอมพิวเตอร์ Dell เครื่อง 14','computer',2,'maintenance'],['AC-003','เครื่องปรับอากาศ Daikin','aircon',3,'working'],['CHR-021','เก้าอี้อ่านหนังสือ ชุด A','furniture',3,'working'],['NET-002','Access Point ห้องเรียน','network',4,'broken'],['PRJ-002','โปรเจกเตอร์ BenQ','projector',4,'working'],['PC-008','คอมพิวเตอร์ Dell เครื่อง 8','computer',2,'working'],['AC-005','เครื่องปรับอากาศ Mitsubishi','aircon',5,'working'],['DESK-006','โต๊ะทำงานกลุ่ม ชุด B','furniture',5,'working'],['NET-006','Switch ห้องปฏิบัติการ','network',6,'maintenance'],['OT-001','ปลั๊กไฟติดผนัง จุด A','other',1,'working'],['PC-022','คอมพิวเตอร์ HP เครื่อง 22','computer',6,'working']];
    foreach ($equipment as $e) { query('INSERT INTO equipment (asset_code,name,type,location_id,status) VALUES (?,?,?,?,?)',$e); }
    $requests=[
        [2,1,'โปรเจกเตอร์เปิดไม่ติด ห้อง SC9301','กดปุ่มเปิดแล้วไฟแสดงสถานะกะพริบ ไม่มีภาพขึ้นจอ ทดลองเปลี่ยนสายแล้วอาการยังเหมือนเดิม','high','pending',0],
        [3,5,'เชื่อมต่อ Wi-Fi ห้อง 8101 ไม่ได้','อุปกรณ์หลายเครื่องไม่สามารถเชื่อมต่อเครือข่ายได้ ตั้งแต่ช่วงเช้าวันนี้','urgent','pending',0],
        [2,2,'คอมพิวเตอร์เปิดแล้วค้างที่หน้าจอเริ่มต้น','เครื่องหมายเลข 14 ไม่สามารถเข้าสู่ระบบได้ ต้องใช้เครื่องสำหรับเรียนปฏิบัติการ','medium','in_progress',1],
        [3,10,'พอร์ตเครือข่ายบางช่องไม่ทำงาน','เชื่อมต่อสาย LAN แล้วไม่มีสัญญาณที่พอร์ต 3 และ 4 ของ Switch','high','in_progress',1],
        [2,8,'แอร์พื้นที่ทำงานร่วมกันไม่เย็น','เปิดเครื่องแล้วมีแต่ลม อุณหภูมิห้องยังสูงแม้ปรับเป็น 22 องศา','medium','resolved',2],
        [3,4,'พนักพิงเก้าอี้หลวม','เก้าอี้ชุด A ใกล้หน้าต่างมีน็อตหลวมและพนักพิงโยกมาก','low','resolved',3],
        [2,7,'เมาส์คอมพิวเตอร์คลิกไม่ติด','เมาส์เครื่อง 8 คลิกซ้ายไม่ค่อยติด รบกวนตรวจสอบหรือเปลี่ยนอุปกรณ์','low','resolved',4],
        [3,6,'ภาพโปรเจกเตอร์ไม่ชัด','ภาพมีสีเพี้ยนและตัวหนังสือไม่ชัดแม้ปรับโฟกัสแล้ว','medium','resolved',5],
        [2,11,'ปลั๊กไฟจุด A ใช้งานไม่ได้','จุดจ่ายไฟด้านหน้าห้องไม่มีไฟเข้า ทดลองใช้สายชาร์จสองชุดแล้ว','high','pending',0],
        [3,9,'โต๊ะทำงานมีขาโยก','โต๊ะกลุ่ม B ใกล้ประตูมีขาไม่เสมอกัน ทำให้ใช้งานไม่สะดวก','low','pending',1],
        [2,3,'แจ้งตรวจสอบเครื่องปรับอากาศ','พบเสียงดังจากเครื่องช่วงเริ่มเปิด แต่ภายหลังตรวจสอบแล้วเป็นเสียงจากภายนอก','low','cancelled',6],
        [3,12,'หน้าจอคอมพิวเตอร์กะพริบ','หน้าจอเครื่อง 22 กะพริบเป็นระยะระหว่างใช้งาน','medium','resolved',7],
    ];
    foreach ($requests as [$uid,$eid,$title,$description,$priority,$status,$days]) {
        $e=one('SELECT e.*,l.building,l.floor,l.room FROM equipment e JOIN locations l ON l.location_id=e.location_id WHERE equipment_id=?',[$eid]);
        $created=date('Y-m-d H:i:s',time()-$days*86400-7200);
        $result=match($status) { 'resolved'=>'ตรวจสอบและซ่อมอุปกรณ์เรียบร้อย ทดสอบใช้งานได้ตามปกติ','cancelled'=>'ผู้แจ้งยืนยันว่าไม่มีปัญหาเกี่ยวกับอุปกรณ์','in_progress'=>'รับเรื่องแล้ว อยู่ระหว่างตรวจสอบอุปกรณ์',default=>'' };
        query('INSERT INTO repair_requests (user_id,equipment_id,title,description,equipment_snapshot,location_snapshot,type_snapshot,priority,status,repair_result,created_at,updated_at,resolved_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)',[$uid,$eid,$title,$description,$e['asset_code'].' · '.$e['name'],$e['building'].' · ชั้น '.$e['floor'].' · ห้อง '.$e['room'],$e['type'],$priority,$status,$result,$created,$created,$status==='resolved'?$created:null]);
        $id=(int)db()->insert_id;
        query("INSERT INTO activity_logs (user_id,request_id,action,detail,ip_address,created_at) VALUES (?,?,'request_created','ส่งรายการแจ้งซ่อม (ข้อมูลสาธิต)','127.0.0.1',?)",[$uid,$id,$created]);
        if ($status!=='pending') { query("INSERT INTO activity_logs (user_id,request_id,action,detail,ip_address,created_at) VALUES (1,?,'status_changed',?,'127.0.0.1',?)",[$id,STATUSES[$status].' | '.$result,$created]); }
    }
    db()->commit();
    echo "FixFlow demo data initialized.\n";
} catch (Throwable $e) { db()->rollback(); throw $e; }
