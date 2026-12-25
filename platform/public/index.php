<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/bootstrap.php';
if (!empty($_SESSION['user'])) {
    header('Location: dashboard.php');
} else {
    header('Location: login.php');
}
exit;
