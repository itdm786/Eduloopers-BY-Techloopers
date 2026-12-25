<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/bootstrap.php';
if ((int)db()->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0) {
    http_response_code(403);
    exit('Installation is already complete. Remove or restrict install.php after setup.');
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim((string)($_POST['name'] ?? ''));
    $username = trim((string)($_POST['username'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    if ($name === '' || $username === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 12) {
        $error = 'Enter your name, username, valid email and a password of at least 12 characters.';
    } else {
        try {
            $stmt = db()->prepare("INSERT INTO users (name,username,email,password_hash,role,status) VALUES (:name,:username,:email,:hash,'admin','active')");
            $stmt->execute(['name'=>$name,'username'=>$username,'email'=>$email,'hash'=>password_hash($password,PASSWORD_DEFAULT)]);
            header('Location: login.php?installed=1'); exit;
        } catch (PDOException $ex) { $error = 'Could not create administrator. Username or email may already be in use.'; }
    }
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>First-time setup | Eduloopers</title><link rel="stylesheet" href="assets/app.css"></head><body class="auth-page"><main class="auth-card"><div class="brand-mark">E</div><p class="eyebrow">FIRST-TIME SETUP</p><h1>Create school administrator</h1><p class="muted">This page is available only while no user accounts exist.</p><?php if($error!==''):?><div class="alert"><?=e($error)?></div><?php endif;?><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><label>Full name<input name="name" required maxlength="160"></label><label>Username<input name="username" required maxlength="80"></label><label>Email<input type="email" name="email" required maxlength="190"></label><label>Password (minimum 12 characters)<input type="password" name="password" required minlength="12" autocomplete="new-password"></label><button type="submit">Create administrator</button></form><footer>Eduloopers by TechLoopers</footer></main></body></html>