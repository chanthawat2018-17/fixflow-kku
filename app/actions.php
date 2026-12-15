<?php
declare(strict_types=1);
require_once __DIR__.'/uploads.php';
function handle_action(): void {
    if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0)>28*1024*1024) { throw new HttpError(413,'ข้อมูลอัปโหลดเกิน 28 MB'); }
    verify_csrf();
    $action=input('action');
    if ($action==='register') {
        $username=strtolower(input('username'));
        if (!preg_match('/^[a-z0-9_]{3,50}$/D',$username)) { throw new HttpError(422,'ชื่อผู้ใช้ต้องเป็น a–z ตัวเลข หรือ _ จำนวน 3–50 ตัว'); }
        $name=length_rule(input('display_name'),2,100,'ชื่อแสดงผล');
        $email=length_rule(input('email'),3,150,'อีเมล');
        if (!filter_var($email,FILTER_VALIDATE_EMAIL)) { throw new HttpError(422,'อีเมลไม่ถูกต้อง'); }
        $password=$_POST['password'] ?? '';
        if (!is_string($password) || mb_strlen($password)<12 || strlen($password)>72 || str_contains($password,"\0")) { throw new HttpError(422,'รหัสผ่านต้องมีอย่างน้อย 12 ตัวอักษร และไม่เกิน 72 ไบต์'); }
        if ($password!==($_POST['password_confirm'] ?? null)) { throw new HttpError(422,'รหัสผ่านทั้งสองช่องไม่ตรงกัน'); }
        db()->begin_transaction();
        try {
            query("INSERT INTO users (username,email,display_name,password_hash,role) VALUES (?,?,?,?,'user')",[$username,$email,$name,password_hash($password,PASSWORD_DEFAULT)]);
            audit('registered','สร้างบัญชีผู้ใช้',null,(int)db()->insert_id);
            db()->commit();
        } catch (Throwable $e) { db()->rollback(); if ($e instanceof mysqli_sql_exception && $e->getCode()===1062) { throw new HttpError(422,'ชื่อผู้ใช้หรืออีเมลนี้ถูกใช้แล้ว'); } throw $e; }
        flash('สมัครสมาชิกสำเร็จ เข้าสู่ระบบเพื่อแจ้งซ่อมได้เลย'); redirect('login');
    }
    if ($action==='login') {
        $username=strtolower(input('username'));
        $password=$_POST['password'] ?? '';
        if (!preg_match('/^[a-z0-9_]{3,50}$/D',$username) || !is_string($password) || strlen($password)>72) { throw new HttpError(422,'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง'); }
        $key='login:'.substr(hash('sha256',$username.'|'.ip()),0,56);
        if ((int)one('SELECT GET_LOCK(?,5) AS acquired',[$key])['acquired']!==1) { throw new HttpError(429,'มีคำขอมากเกินไป กรุณาลองใหม่ภายหลัง'); }
        try {
            $failed=one("SELECT COUNT(*) AS n, MAX(created_at) AS latest FROM activity_logs WHERE username_attempt=? AND ip_address=? AND action='login_failed' AND created_at>=DATE_SUB(NOW(), INTERVAL 5 MINUTE)",[$username,ip()]);
            $locked=one("SELECT log_id FROM activity_logs WHERE username_attempt=? AND ip_address=? AND action='login_locked' AND created_at>DATE_SUB(NOW(), INTERVAL 5 MINUTE) LIMIT 1",[$username,ip()]);
            if ($locked) { audit('login_blocked','จำกัดการเข้าสู่ระบบ',null,null,$username); throw new HttpError(429,'เข้าสู่ระบบผิดหลายครั้ง กรุณารอ 5 นาทีแล้วลองใหม่'); }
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
        } finally { query('SELECT RELEASE_LOCK(?)',[$key]); }
        redirect('dashboard');
    }
    require_user();
    if ($action==='logout') { audit('logout'); destroy_login(); redirect('login'); }
    if (in_array($action,['request_create','request_update','request_delete','request_status'],true)) { handle_request_action($action); return; }
    if (in_array($action,['location_save','equipment_save'],true)) { handle_catalog_action($action); return; }
    throw new HttpError(400,'ไม่พบคำสั่งที่ต้องการ');
}
function handle_request_action(string $action): void {
    $files=[]; $removed=[];
    db()->begin_transaction();
    try {
        $id=$action==='request_create'?0:integer($_POST['request_id'] ?? null);
        if ($id) {
            $r=request_record($id,true,in_array($action,['request_update','request_delete'],true));
            if (integer($_POST['version'] ?? null)!==(int)$r['version']) { throw new HttpError(409,'รายการนี้เพิ่งถูกแก้ไข กรุณาโหลดหน้าใหม่ก่อนบันทึก'); }
        }
        if ($action==='request_delete') {
            query('UPDATE repair_requests SET deleted_at=NOW(),version=version+1 WHERE request_id=?',[$id]);
            audit('request_deleted','ผู้แจ้งลบรายการ',$id);
        } elseif ($action==='request_status') {
            require_admin();
            $status=choice(input('status'),STATUSES);
            $allowed=['pending'=>['in_progress','cancelled'],'in_progress'=>['resolved','cancelled'],'resolved'=>[],'cancelled'=>[]];
            if (!in_array($status,$allowed[$r['status']],true)) { throw new HttpError(409,'ไม่สามารถเปลี่ยนเป็นสถานะนี้ได้'); }
            $result=length_rule(input('repair_result'),in_array($status,['resolved','cancelled'])?5:0,5000,'บันทึกการดำเนินงาน');
            query("UPDATE repair_requests SET status=?,repair_result=?,resolved_at=IF(?='resolved',NOW(),NULL),version=version+1 WHERE request_id=?",[$status,$result,$status,$id]);
            audit('status_changed',STATUSES[$r['status']].' → '.STATUSES[$status].($result!==''?' | '.$result:''),$id);
        } else {
            $title=length_rule(input('title'),5,150,'หัวข้อ');
            $description=length_rule(input('description'),10,5000,'รายละเอียด');
            $priority=choice(input('priority'),PRIORITIES);
            $equipmentId=integer($_POST['equipment_id'] ?? null);
            $locationId=integer($_POST['location_id'] ?? null);
            $e=one('SELECT e.*,l.building,l.floor,l.room,l.is_active AS location_active FROM equipment e JOIN locations l ON l.location_id=e.location_id WHERE e.equipment_id=? FOR UPDATE',[$equipmentId]);
            if (!$e || (int)$e['location_id']!==$locationId) { throw new HttpError(422,'อุปกรณ์ไม่ตรงกับสถานที่ที่เลือก'); }
            $sameEquipment=$id && (int)$r['equipment_id']===$equipmentId;
            if ((!$e['is_active'] || !$e['location_active']) && !$sameEquipment) { throw new HttpError(422,'สถานที่หรืออุปกรณ์นี้ปิดรับแจ้งซ่อมแล้ว'); }
            $equipmentSnapshot=$sameEquipment?$r['equipment_snapshot']:$e['asset_code'].' · '.$e['name'];
            $locationSnapshot=$sameEquipment?$r['location_snapshot']:$e['building'].' · ชั้น '.$e['floor'].' · ห้อง '.$e['room'];
            $typeSnapshot=$sameEquipment?$r['type_snapshot']:$e['type'];
            $remove=$_POST['remove_photos'] ?? [];
            if (!is_array($remove) || count($remove)>5) { throw new HttpError(422,'รายการรูปไม่ถูกต้อง'); }
            $remove=array_unique(array_map('integer',$remove));
            if (!$id && $remove) { throw new HttpError(422,'รายการรูปไม่ถูกต้อง'); }
            foreach ($remove as $attachmentId) {
                $a=one('SELECT * FROM attachments WHERE attachment_id=? AND request_id=?',[$attachmentId,$id]);
                if (!$a) { deny(); }
                $removed[]=$a;
            }
            $files=prepare_uploads();
            $count=$id?(int)one('SELECT COUNT(*) AS n FROM attachments WHERE request_id=?',[$id])['n']:0;
            if ($count-count($removed)+count($files)>5) { throw new UploadValidationError('เก็บรูปได้สูงสุด 5 รูปต่อรายการ','total_file_count'); }
            if (!$id) {
                query("INSERT INTO repair_requests (user_id,equipment_id,title,description,equipment_snapshot,location_snapshot,type_snapshot,priority,repair_result) VALUES (?,?,?,?,?,?,?,?,'')",[(int)$GLOBALS['user']['user_id'],$equipmentId,$title,$description,$equipmentSnapshot,$locationSnapshot,$typeSnapshot,$priority]);
                $id=(int)db()->insert_id;
            } else {
                query('UPDATE repair_requests SET equipment_id=?,title=?,description=?,equipment_snapshot=?,location_snapshot=?,type_snapshot=?,priority=?,version=version+1 WHERE request_id=?',[$equipmentId,$title,$description,$equipmentSnapshot,$locationSnapshot,$typeSnapshot,$priority,$id]);
            }
            foreach ($removed as $a) { query('DELETE FROM attachments WHERE attachment_id=?',[(int)$a['attachment_id']]); }
            save_uploads($id,$files);
            audit($action==='request_create'?'request_created':'request_updated',$action==='request_create'?'ส่งรายการแจ้งซ่อม':'แก้ไขรายละเอียดรายการ',$id);
        }
        db()->commit();
    } catch (Throwable $e) {
        db()->rollback(); cleanup_uploads($files);
        if ($e instanceof UploadValidationError) { audit('upload_rejected',$e->reason); }
        if ($e instanceof HttpError && $e->status===403) { audit('access_denied','ปฏิเสธการแก้ไขรายการ'); }
        throw $e;
    }
    cleanup_uploads($removed);
    flash($action==='request_delete'?'ลบรายการแล้ว':'บันทึกข้อมูลเรียบร้อยแล้ว');
    redirect($action==='request_delete'?'requests':'request',$action==='request_delete'?[]:['id'=>$id]);
}
function handle_catalog_action(string $action): void {
    require_admin();
    $id=input('id')===''?0:integer($_POST['id']);
    $active=choice(input('is_active'),['0'=>'ปิด','1'=>'เปิด']);
    db()->begin_transaction();
    try {
        if ($action==='location_save') {
            $values=[length_rule(input('building'),2,100,'อาคาร'),length_rule(input('floor'),1,20,'ชั้น'),length_rule(input('room'),1,50,'ห้อง'),length_rule(input('description'),0,500,'รายละเอียด'),(int)$active];
            if ($id) {
                if (!one('SELECT location_id FROM locations WHERE location_id=? FOR UPDATE',[$id])) { throw new HttpError(404,'ไม่พบสถานที่'); }
                query('UPDATE locations SET building=?,floor=?,room=?,description=?,is_active=? WHERE location_id=?',[...$values,$id]);
            } else { query('INSERT INTO locations (building,floor,room,description,is_active) VALUES (?,?,?,?,?)',$values); $id=(int)db()->insert_id; }
        } else {
            $locationId=integer($_POST['location_id'] ?? null);
            if (!one('SELECT location_id FROM locations WHERE location_id=?',[$locationId])) { throw new HttpError(422,'ไม่พบสถานที่'); }
            $values=[length_rule(input('asset_code'),2,40,'รหัสอุปกรณ์'),length_rule(input('name'),2,150,'ชื่ออุปกรณ์'),choice(input('type'),TYPES),$locationId,choice(input('status'),EQUIPMENT_STATUSES),(int)$active];
            if ($id) {
                if (!one('SELECT equipment_id FROM equipment WHERE equipment_id=? FOR UPDATE',[$id])) { throw new HttpError(404,'ไม่พบอุปกรณ์'); }
                query('UPDATE equipment SET asset_code=?,name=?,type=?,location_id=?,status=?,is_active=? WHERE equipment_id=?',[...$values,$id]);
            } else { query('INSERT INTO equipment (asset_code,name,type,location_id,status,is_active) VALUES (?,?,?,?,?,?)',$values); $id=(int)db()->insert_id; }
        }
        audit($action,($action==='location_save'?'บันทึกสถานที่ #':'บันทึกอุปกรณ์ #').$id);
        db()->commit();
    } catch (Throwable $e) { db()->rollback(); if ($e instanceof mysqli_sql_exception && $e->getCode()===1062) { throw new HttpError(422,'รหัสอุปกรณ์หรือสถานที่นี้มีอยู่แล้ว'); } throw $e; }
    flash('บันทึกข้อมูลเรียบร้อยแล้ว'); redirect($action==='location_save'?'locations':'equipment');
}
