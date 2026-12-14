<?php
require_once __DIR__ . '/bootstrap.php';

function require_user(): array {
    if (empty($_SESSION['user_id'])) redirect('/login.php');
    global $pdo;
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user || $user['status'] === 'blocked') {
        session_destroy();
        redirect('/login.php');
    }
    if ($user['status'] !== 'active') {
        $allowedPaths = ['/user/activation.php', '/user/profile.php'];
        $currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
        if (!in_array($currentPath, $allowedPaths, true)) {
            redirect('/user/activation.php');
        }
    }
    return $user;
}

function require_admin(): array {
    if (empty($_SESSION['admin_id'])) redirect('/admin/login.php');
    global $pdo;
    $stmt = $pdo->prepare('SELECT * FROM admins WHERE id = ?');
    $stmt->execute([$_SESSION['admin_id']]);
    $admin = $stmt->fetch();
    if (!$admin) {
        session_destroy();
        redirect('/admin/login.php');
    }
    return $admin;
}
