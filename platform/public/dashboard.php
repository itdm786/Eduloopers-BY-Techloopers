<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/bootstrap.php';
require_login();
$user = $_SESSION['user'];
$roleLabels = ['admin'=>'Administrator','teacher'=>'Teacher','student'=>'Student','parent'=>'Parent'];
$role = $roleLabels[$user['role']] ?? 'User';
$modules = [
 'admin' => [['Students','Admissions and student records','students'],['Staff & Teachers','Employee directory','staff'],['Classes','Class and section setup','classes'],['Subjects','Subject catalogue','subjects'],['Attendance','Daily attendance records','attendance'],['Fees','Invoices and payments','fees'],['Exams','Assessment schedule','exams'],['Announcements','School notices','announcements']],
 'teacher' => [['Attendance','Record class attendance','attendance'],['Exams','View exam schedules','exams']],
 'student' => [],
 'parent' => []
];
$items=$modules[$user['role']]??[];
$counts=[];
if($user['role']==='admin'){
 foreach(['students'=>'SELECT COUNT(*) FROM students','staff'=>'SELECT COUNT(*) FROM staff','classes'=>'SELECT COUNT(*) FROM classes','unpaid_fees'=>"SELECT COUNT(*) FROM fee_invoices WHERE status IN ('unpaid','partial')"] as $key=>$sql){$counts[$key]=(int)db()->query($sql)->fetchColumn();}
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Dashboard | Eduloopers</title><link rel="stylesheet" href="assets/app.css"></head><body><header class="topbar"><a class="wordmark" href="dashboard.php"><span class="brand-mark small">E</span> Eduloopers</a><div class="user-menu"><span><?=e($user['name'])?> · <?=e($role)?></span><a href="logout.php">Sign out</a></div></header><main class="dashboard"><p class="eyebrow">SCHOOL MANAGEMENT PORTAL</p><h1>Welcome, <?=e($user['name'])?></h1><p class="muted">Your <?=e(strtolower($role))?> workspace.</p><?php if($user['role']==='admin'):?><section class="tile-grid"><?php foreach(['students'=>'Students','staff'=>'Staff','classes'=>'Classes','unpaid_fees'=>'Unpaid invoices'] as $key=>$label):?><article class="tile"><p><?=e($label)?></p><h2><?=number_format($counts[$key]??0)?></h2></article><?php endforeach;?></section><?php endif;?><section class="tile-grid"><?php foreach($items as [$title,$description,$slug]):?><article class="tile"><div class="tile-icon">↗</div><h2><?=e($title)?></h2><p><?=e($description)?></p><a class="tile-link" href="manage.php?module=<?=e($slug)?>">Open module →</a></article><?php endforeach;?></section><?php if(in_array($user['role'],['student','parent'],true)):?><div class="notice">Your portal pages are not enabled yet. Ask the school administrator to configure student and parent access.</div><?php endif;?></main><footer class="site-footer">Eduloopers by TechLoopers <span>School operations platform</span></footer></body></html>