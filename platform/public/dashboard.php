<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/bootstrap.php';
require_login();
$user = $_SESSION['user'];
$roleLabels = ['admin'=>'Administrator','teacher'=>'Teacher','student'=>'Student','parent'=>'Parent'];
$role = $roleLabels[$user['role']] ?? 'User';
$tiles = [
 'admin' => [['Students','Manage student records'],['Staff & Teachers','Manage school staff'],['Attendance','Review daily attendance'],['Fees','Invoices and payments'],['Exams & Results','Assessment records'],['Reports','School performance']],
 'teacher' => [['My Classes','View assigned classes'],['Attendance','Record class attendance'],['Gradebook','Enter assessment marks'],['Timetable','View teaching schedule']],
 'student' => [['My Profile','View personal information'],['Attendance','View attendance history'],['Results','View exam results'],['Timetable','View class schedule'],['Fees','View fee status']],
 'parent' => [['My Children','View linked student profiles'],['Attendance','Monitor attendance'],['Results','Review academic progress'],['Fees','View fee statements']]
];
$items = $tiles[$user['role']] ?? [];
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Dashboard | Eduloopers</title><link rel="stylesheet" href="assets/app.css"></head>
<body>
<header class="topbar"><a class="wordmark" href="dashboard.php"><span class="brand-mark small">E</span> Eduloopers</a><div class="user-menu"><span><?= e($user['name']) ?> · <?= e($role) ?></span><a href="logout.php">Sign out</a></div></header>
<main class="dashboard">
  <p class="eyebrow">SCHOOL MANAGEMENT PORTAL</p>
  <h1>Good day, <?= e($user['name']) ?></h1>
  <p class="muted">Your <?= e(strtolower($role)) ?> workspace.</p>
  <section class="tile-grid">
  <?php foreach ($items as [$title,$description]): ?>
    <article class="tile"><div class="tile-icon">↗</div><h2><?= e($title) ?></h2><p><?= e($description) ?></p><span class="coming">Module workspace</span></article>
  <?php endforeach; ?>
  </section>
  <p class="notice">This is the initial MySQL platform foundation. Operational modules will be enabled as their workflows are implemented.</p>
</main>
<footer class="site-footer">Eduloopers by TechLoopers <span>School operations platform</span></footer>
</body></html>
