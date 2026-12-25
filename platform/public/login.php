<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/bootstrap.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = 'Enter your username and password.';
    } else {
        $stmt = db()->prepare('SELECT id, name, username, email, password_hash, role, status FROM users WHERE username = :username OR email = :email LIMIT 1');
        $stmt->execute(['username' => $username, 'email' => $username]);
        $user = $stmt->fetch();

        if ($user && $user['status'] === 'active' && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            unset($user['password_hash']);
            $_SESSION['user'] = $user;
            header('Location: dashboard.php');
            exit;
        }
        $error = 'Invalid login details or inactive account.';
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Sign in | Eduloopers</title><link rel="stylesheet" href="assets/app.css">
</head>
<body class="auth-page">
<main class="auth-card">
  <div class="brand-mark">E</div>
  <p class="eyebrow">BY TECHLOOPERS</p>
  <h1>Welcome to Eduloopers</h1>
  <p class="muted">School management, made simpler.</p>
  <?php if ($error !== ''): ?><div class="alert"><?= e($error) ?></div><?php endif; ?>
  <form method="post" autocomplete="on">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <label>Username or email<input name="username" required autocomplete="username"></label>
    <label>Password<input type="password" name="password" required autocomplete="current-password"></label>
    <button type="submit">Sign in</button>
  </form>
  <footer>Eduloopers · A TechLoopers product</footer>
</main>
</body></html>
