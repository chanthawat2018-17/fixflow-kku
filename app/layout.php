<?php
declare(strict_types=1);
function icon(string $name,string $class=''): string {
    $paths=[
        'grid'=>'<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
        'list'=>'<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V2h6v2M9 9h6M9 13h6M9 17h4"/>',
        'plus'=>'<path d="M12 5v14M5 12h14"/>',
        'pin'=>'<path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/>',
        'tool'=>'<path d="m14 6 4 4 3-3a7 7 0 0 1-9 9l-6 6-4-4 6-6a7 7 0 0 1 9-9Z"/>',
        'shield'=>'<path d="m12 2 9 4v6c0 5-9 10-9 10S3 17 3 12V6Z"/><path d="m8 12 3 3 5-6"/>',
        'out'=>'<path d="M9 4H4v16h5M9 12h13m-4-4 4 4-4 4"/>',
        'search'=>'<circle cx="10" cy="10" r="7"/><path d="m15 15 6 6"/>',
        'arrow'=>'<path d="M4 12h16m-6-6 6 6-6 6"/>',
        'clock'=>'<circle cx="12" cy="12" r="9"/><path d="M12 6v6l4 2"/>',
        'check'=>'<path d="m5 12 4 4L19 6"/>',
        'close'=>'<path d="m6 6 12 12M6 18 18 6"/>',
        'chevron'=>'<path d="m9 5 7 7-7 7"/>',
        'menu'=>'<path d="M4 6h16M4 12h16M4 18h16"/>',
        'image'=>'<rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="8" cy="8" r="1.5"/><path d="m3 17 6-6 5 5 3-3 4 4"/>',
        'edit'=>'<path d="m15 4 5 5M4 20l5-1L21 7a2 2 0 0 0-5-5L4 14Z"/>',
        'trash'=>'<path d="M3 6h18M9 6V3h6v3M6 6l1 15h10l1-15M10 10v7M14 10v7"/>',
        'monitor'=>'<rect x="2" y="3" width="20" height="14" rx="2"/><path d="M12 17v4M7 21h10"/>',
        'spark'=>'<path d="m12 2 3 7 7 3-7 3-3 7-3-7-7-3 7-3Z"/>',
        'eye'=>'<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>',
        'bell'=>'<path d="M5 16V9a7 7 0 0 1 14 0v7l2 2H3Zm4 5h6"/>',
    ];
    return '<svg class="icon '.h($class).'" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.($paths[$name] ?? $paths['tool']).'</svg>';
}
function brand(): string { return '<a class="brand" href="'.url('dashboard').'"><span class="brand-mark">'.icon('tool').'</span><span>FixFlow <b>KKU</b><small>CAMPUS CARE, CONNECTED.</small></span></a>'; }
function page_start(string $title,string $page): void {
    $user=$GLOBALS['user'] ?? null;
    ?><!doctype html><html lang="th"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#8b3325"><title><?=h($title)?> · FixFlow KKU</title><link rel="icon" href="/assets/favicon.svg" type="image/svg+xml"><link rel="stylesheet" href="/assets/app.css"><script src="/assets/app.js" defer></script></head><body class="<?=$user?'app-shell':'auth-shell'?>"><a class="skip-link" href="#main">ข้ามไปเนื้อหา</a>
    <?php if ($user): ?>
    <aside class="sidebar" id="sidebar"><?=brand()?><span class="nav-caption">พื้นที่การทำงาน</span><nav aria-label="เมนูหลัก">
    <?php $items=[['dashboard','grid','ภาพรวม'],['requests','list',is_admin()?'รายการแจ้งซ่อมทั้งหมด':'รายการแจ้งซ่อมของฉัน'],['new','plus','แจ้งซ่อมใหม่']]; if(is_admin()) { $items=[...$items,['equipment','monitor','จัดการอุปกรณ์'],['locations','pin','จัดการสถานที่'],['logs','shield','Security Log']]; }
    foreach($items as [$p,$i,$label]): ?><a class="nav-item <?=($page===$p || ($p==='requests' && in_array($page,['request','edit'])))?'active':''?>" href="<?=h(url($p))?>" <?=($page===$p)?'aria-current="page"':''?>><?=icon($i)?><span><?=h($label)?></span><?=icon('chevron','nav-arrow')?></a><?php endforeach; ?></nav>
    <div class="sidebar-bottom"><div class="campus-note"><span class="tiny-label">BETTER CAMPUS, TOGETHER</span><strong>พื้นที่ดี ๆ เริ่มที่เรา</strong><p>ช่วยกันดูแลทุกมุมของ มข.<br>ให้พร้อมสำหรับทุกวันของคุณ</p><span class="note-decoration">✳</span></div><div class="sidebar-status"><span class="live-dot"></span> <?=getenv('SEED_DEMO')==='1'?'พื้นที่สาธิต · ข้อมูลตัวอย่าง':'ระบบแจ้งซ่อมภายในมหาวิทยาลัย'?></div></div></aside>
    <div class="sidebar-scrim" data-close-menu></div><div class="workspace"><header class="topbar"><div class="breadcrumb"><button class="icon-button mobile-menu" data-menu aria-controls="sidebar" aria-expanded="false" aria-label="เปิดเมนู"><?=icon('menu')?></button><span>พื้นที่การทำงาน</span><?=icon('chevron')?><strong><?=h($title)?></strong></div><div class="topbar-right"><span class="date-label"><?=date('d/m/').((int)date('Y')+543)?></span><span class="role-label"><?=is_admin()?'ผู้ดูแลระบบ':'นักศึกษา / บุคลากร'?></span><span class="avatar"><?=h(mb_substr($user['display_name'],0,1))?></span><div class="user-label"><strong><?=h($user['display_name'])?></strong><small><?=h($user['username'])?></small></div><form method="post" action="<?=h(url('dashboard'))?>"><?=csrf_field()?><input type="hidden" name="action" value="logout"><button class="icon-button" title="ออกจากระบบ" aria-label="ออกจากระบบ"><?=icon('out')?></button></form></div></header><main id="main" class="main-content">
    <?php else: ?><main id="main" class="auth-main"><?php endif;
    if(isset($_SESSION['flash'])): ?><div class="toast" role="status"><?=icon('check')?><span><?=h($_SESSION['flash'])?></span><button class="icon-button" data-dismiss aria-label="ปิดข้อความ"><?=icon('close')?></button></div><?php unset($_SESSION['flash']); endif;
}
function page_end(): void { ?>
    </main><?php if($GLOBALS['user'] ?? null): ?><footer class="footer"><span>FixFlow KKU <span class="footer-dot">·</span> ดูแลมหาวิทยาลัยไปด้วยกัน</span><span>CP423324 · Database & Web Security</span></footer></div><?php endif; ?>
    <dialog id="confirm-dialog" class="dialog"><div class="dialog-symbol"><?=icon('trash')?></div><h2>ยืนยันการลบรายการ?</h2><p>รายการจะถูกซ่อนจากหน้ารายการแจ้งซ่อม<br>ประวัติการดำเนินงานจะยังถูกเก็บไว้</p><div class="button-row"><button class="button secondary" data-cancel-dialog>กลับไปก่อน</button><button class="button danger" data-confirm-dialog>ยืนยันการลบ</button></div></dialog>
    <dialog id="image-dialog" class="image-dialog"><button class="icon-button" data-close-image aria-label="ปิดรูปภาพ"><?=icon('close')?></button><img alt="รูปประกอบการแจ้งซ่อม"></dialog></body></html><?php }
function heading(string $eyebrow,string $title,string $subtitle,string $action=''): void { ?><div class="page-heading"><div><span class="eyebrow"><?=h($eyebrow)?></span><h1><?=h($title)?></h1><p><?=h($subtitle)?></p></div><?=$action?></div><?php }
function badge(string $status): string { return '<span class="badge '.h($status).'"><span></span>'.h(STATUSES[$status] ?? $status).'</span>'; }
function priority_badge(string $priority): string { return '<span class="priority '.h($priority).'"><span>▰</span> '.h(PRIORITIES[$priority] ?? $priority).'</span>'; }
function empty_state(string $title,string $detail,string $action=''): void { ?><div class="empty-state"><div class="empty-icon"><?=icon('list')?></div><h3><?=h($title)?></h3><p><?=h($detail)?></p><?=$action?></div><?php }
function error_box(string $message): void { ?><div class="alert error" role="alert"><?=icon('shield')?><span><?=h($message)?></span></div><?php }
function old(string $name,mixed $default=''): string { return isset($_POST[$name]) && is_string($_POST[$name])?$_POST[$name]:(string)($default??''); }
function options(array $values,string $selected): void { foreach($values as $v=>$label) { echo '<option value="'.h($v).'"'.((string)$v===$selected?' selected':'').'>'.h($label).'</option>'; } }
function request_table(array $list): void { if(!$list) { empty_state('ยังไม่มีรายการในมุมนี้','ลองเปลี่ยนตัวกรอง หรือเริ่มต้นแจ้งซ่อมรายการแรก'); return; } ?>
    <div class="table-scroll"><table class="request-table"><thead><tr><th>รายการ / อุปกรณ์</th><th>สถานที่</th><th>ความเร่งด่วน</th><th>สถานะ</th><th>วันที่แจ้ง</th><th><span class="sr-only">เปิดดู</span></th></tr></thead><tbody><?php foreach($list as $r): ?><tr><td><a class="request-link" href="<?=h(url('request',['id'=>$r['request_id']]))?>"><span class="request-type <?=h($r['type_snapshot'])?>"><?=icon($r['type_snapshot']==='computer'?'monitor':'tool')?></span><span><small><?=h(code($r['request_id']))?></small><strong><?=h($r['title'])?></strong><span class="equipment-sub"><?=h($r['equipment_snapshot'])?></span></span></a></td><td class="location-cell"><?=h($r['location_snapshot'])?></td><td><?=priority_badge($r['priority'])?></td><td><?=badge($r['status'])?></td><td class="date-cell"><?=h(format_date($r['created_at']))?></td><td><a class="table-open" href="<?=h(url('request',['id'=>$r['request_id']]))?>" aria-label="<?=h('ดู '.code($r['request_id']))?>"><?=icon('arrow')?></a></td></tr><?php endforeach; ?></tbody></table></div><?php }
