<?php
require_once '../config/config.php';

if (!isLoggedIn()) {
    redirect(APP_URL . '/auth/login.php');
}

$db = getDB();
$class_id = intval($_GET['id'] ?? 0);

if ($class_id <= 0) {
    redirect(APP_URL . '/classes/index.php');
}

$stmt = $db->prepare("SELECT * FROM classes WHERE id = ?");
$stmt->execute([$class_id]);
$class = $stmt->fetch();

if (!$class) {
    redirect(APP_URL . '/classes/index.php');
}

$stmt = $db->prepare("UPDATE classes SET is_active = 0 WHERE id = ?");
$stmt->execute([$class_id]);

logActivity('Class Deleted', 'Classes', $class_id, $class, null);

redirect(APP_URL . '/classes/index.php');
