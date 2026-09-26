<?php
declare(strict_types=1);
date_default_timezone_set('Asia/Bangkok');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
const TYPES = ['projector'=>'โปรเจกเตอร์','computer'=>'คอมพิวเตอร์','aircon'=>'เครื่องปรับอากาศ','furniture'=>'เฟอร์นิเจอร์','network'=>'เครือข่าย','other'=>'อื่น ๆ'];
const STATUSES = ['pending'=>'รอตรวจสอบ','in_progress'=>'กำลังดำเนินการ','resolved'=>'ซ่อมเรียบร้อย','cancelled'=>'ยกเลิก'];
const PRIORITIES = ['low'=>'ต่ำ','medium'=>'ปกติ','high'=>'สูง','urgent'=>'เร่งด่วน'];
const EQUIPMENT_STATUSES = ['working'=>'ใช้งานได้','broken'=>'ชำรุด','maintenance'=>'กำลังบำรุงรักษา'];
const UPLOAD_DIR = '/var/www/storage/uploads';

function db(): mysqli {
    static $db;
    if (!$db) {
        $db = new mysqli(getenv('DB_HOST') ?: 'db', getenv('DB_USER') ?: 'fixflow_app', getenv('DB_PASSWORD') ?: '', getenv('DB_NAME') ?: 'fixflow');
        $db->set_charset('utf8mb4');
        $db->query("SET time_zone = '+07:00'");
    }
    return $db;
}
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
function h(mixed $value): string { return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function url(string $page, array $params=[]): string { return '/index.php?' . http_build_query(['page'=>$page]+$params); }
function redirect(string $page, array $params=[]): never { header('Location: '.url($page,$params),true,303); exit; }
function flash(string $message): void { $_SESSION['flash'] = $message; }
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
}
function choice(string $value,array $allowed): string {
    if (!array_key_exists($value,$allowed)) { throw new HttpError(422,'ค่าที่เลือกไม่ถูกต้อง'); }
    return $value;
}
function ip(): string { return substr($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',0,45); }
function audit(string $action,string $detail='',?int $request=null,?int $actor=null,string $attempt=''): void {
    query('INSERT INTO activity_logs (user_id,request_id,action,detail,username_attempt,ip_address) VALUES (?,?,?,?,?,?)', [$actor ?? ($_SESSION['user_id'] ?? null),$request,$action,mb_substr($detail,0,2000),substr($attempt,0,50),ip()]);
}
class HttpError extends RuntimeException {
    public function __construct(public int $status,string $message) { parent::__construct($message); }
}
function deny(string $reason='คุณไม่มีสิทธิ์ดำเนินการนี้'): never {
    audit('access_denied','ปฏิเสธคำขอที่ไม่มีสิทธิ์');
    throw new HttpError(403,$reason);
}
function current_user(): ?array {
    return isset($_SESSION['user_id']) ? one('SELECT user_id,username,email,display_name,role FROM users WHERE user_id=?',[(int)$_SESSION['user_id']]) : null;
}
function is_admin(): bool { return ($GLOBALS['user']['role'] ?? '') === 'admin'; }
function require_user(): void { if (!$GLOBALS['user']) { redirect('login'); } }
function require_admin(): void { require_user(); if (!is_admin()) { deny(); } }
function csrf_field(): string { return '<input type="hidden" name="csrf_token" value="'.h($_SESSION['csrf_token']).'">'; }
function verify_csrf(): void {
    $token = $_POST['csrf_token'] ?? null;
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'],$token)) { audit('csrf_rejected'); throw new HttpError(403,'คำขอหมดอายุหรือไม่ถูกต้อง กรุณาโหลดหน้าใหม่แล้วลองอีกครั้ง'); }
}
function destroy_login(): void {
    $_SESSION=[];
    $p=session_get_cookie_params();
    setcookie(session_name(),'', ['expires'=>time()-42000,'path'=>$p['path'],'secure'=>$p['secure'],'httponly'=>true,'samesite'=>'Lax']);
    session_destroy();
}
function bootstrap(): void {
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' blob:; font-src 'self'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'; object-src 'none'");
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header('X-Frame-Options: DENY');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    session_name('FIXFLOWSESSID');
    session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>getenv('COOKIE_SECURE')==='1' || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off'),'httponly'=>true,'samesite'=>'Lax']);
    session_start();
    if (isset($_SESSION['user_id'])) {
        $now=time();
        if ($now-($_SESSION['last_activity'] ?? 0)>=(int)(getenv('IDLE_TIMEOUT') ?: 1800) || $now-($_SESSION['login_at'] ?? 0)>=(int)(getenv('ABSOLUTE_TIMEOUT') ?: 28800)) {
            audit('session_expired');
            destroy_login(); session_start(); session_regenerate_id(true);
            flash('หมดเวลาใช้งาน กรุณาเข้าสู่ระบบอีกครั้ง');
        } else { $_SESSION['last_activity']=$now; }
    }
    $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
    $GLOBALS['user']=current_user();
}
function request_record(int $id,bool $lock=false,bool $modify=false): array {
    require_user();
    $r=one('SELECT r.*,u.display_name,u.email FROM repair_requests r JOIN users u ON u.user_id=r.user_id WHERE r.request_id=?'.($lock?' FOR UPDATE':''),[$id]);
    if (!$r || $r['deleted_at']) { throw new HttpError(404,'ไม่พบรายการแจ้งซ่อม'); }
    if (!is_admin() && (int)$r['user_id'] !== (int)$GLOBALS['user']['user_id']) { deny(); }
    if ($modify && ((int)$r['user_id'] !== (int)$GLOBALS['user']['user_id'] || $r['status']!=='pending')) { deny('แก้ไขหรือลบได้เฉพาะงานของคุณที่ยังรอตรวจสอบ'); }
    return $r;
}
function format_date(?string $value): string { return $value ? date('d/m/',strtotime($value)).((int)date('Y',strtotime($value))+543).' · '.date('H:i',strtotime($value)) : '—'; }
function code(int|string $id): string { return 'FF-'.str_pad((string)$id,5,'0',STR_PAD_LEFT); }
