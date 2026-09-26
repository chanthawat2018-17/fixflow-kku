<?php
// Test-only helpers: CLI plus APP_ENV gate; never reachable through public/.
declare(strict_types=1);
if (PHP_SAPI!=='cli' || getenv('APP_ENV')!=='test') { exit(1); }
require '/var/www/app/core.php';
$action=$argv[1] ?? '';
if ($action==='expire') {
    if (!preg_match('/^[a-zA-Z0-9,-]+$/D',$argv[2]??'')) { exit(1); }
    session_id($argv[2]); session_start();
    $_SESSION[$argv[3]==='idle'?'last_activity':'login_at']=time()-40000;
    session_write_close(); echo "Session aged.\n";
} elseif ($action==='metrics') {
    echo json_encode(['users'=>(int)one('SELECT COUNT(*) n FROM users')['n'],'requests'=>(int)one('SELECT COUNT(*) n FROM repair_requests')['n'],'attachments'=>(int)one('SELECT COUNT(*) n FROM attachments')['n'],'files'=>count(glob(UPLOAD_DIR.'/*')?:[]),'tables'=>array_column(rows('SHOW TABLES'),'Tables_in_fixflow')]);
} elseif ($action==='privileges') {
    foreach(['CREATE TABLE unauthorized (id INT)','UPDATE activity_logs SET detail=detail WHERE log_id=0','DELETE FROM activity_logs WHERE log_id=0','UPDATE users SET role=role WHERE user_id=0'] as $sql) {
        try { query($sql); echo "FAIL: query allowed\n"; exit(1); } catch(mysqli_sql_exception $e) { if(!in_array($e->getCode(),[1142,1044],true)) { throw $e; } }
    }
    echo "PASS: DDL, log edits/deletes, role updates denied.\n";
}
