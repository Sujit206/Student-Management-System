<?php
require_once '../config/config.php';

if (!isLoggedIn()) {
    redirect(APP_URL . '/auth/login.php');
}

$db = getDB();
$student_id = intval($_GET['id'] ?? 0);

if ($student_id <= 0) {
    redirect(APP_URL . '/students/index.php');
}

// Get student
$stmt = $db->prepare("SELECT * FROM students WHERE id = ?");
$stmt->execute([$student_id]);
$student = $stmt->fetch();

if (!$student) {
    redirect(APP_URL . '/students/index.php');
}

// Soft delete
$stmt = $db->prepare("UPDATE students SET is_active = 0 WHERE id = ?");
$stmt->execute([$student_id]);

logActivity('Student Deleted', 'Students', $student_id, $student, null);

redirect(APP_URL . '/students/index.php');
