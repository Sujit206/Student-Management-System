<?php
require_once '../config/config.php';

if (!isLoggedIn() || !hasRole('admin')) {
    redirect(APP_URL . '/auth/login.php');
}

$db = getDB();
$user_id = intval($_GET['id'] ?? 0);

if ($user_id <= 0) {
    redirect(APP_URL . '/users/index.php');
}

$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    redirect(APP_URL . '/users/index.php');
}

$stmt = $db->prepare("UPDATE users SET is_active = 0 WHERE id = ?");
$stmt->execute([$user_id]);

logActivity('User Deleted', 'Users', $user_id, $user, null);

redirect(APP_URL . '/users/index.php');
