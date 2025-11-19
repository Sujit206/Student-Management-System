<?php
require_once '../config/config.php';

if (!isLoggedIn()) {
    redirect(APP_URL . '/auth/login.php');
}

if (!hasRole('admin')) {
    redirect(APP_URL . '/dashboard.php');
}

$db = getDB();
$teacher_id = $_GET['id'] ?? null;

if (!$teacher_id) {
    redirect('index.php');
}

// Get teacher
$stmt = $db->prepare("SELECT * FROM users WHERE id = ? AND role = 'teacher'");
$stmt->execute([$teacher_id]);
$teacher = $stmt->fetch();

if (!$teacher) {
    redirect('index.php');
}

try {
    // Delete teacher (soft delete by marking inactive)
    $stmt = $db->prepare("UPDATE users SET is_active = 0 WHERE id = ?");
    $stmt->execute([$teacher_id]);
    
    logActivity('Teacher Deleted', 'Teachers', $teacher_id);
    
    // Redirect with success message
    header('Location: index.php?deleted=1');
    exit();
} catch (Exception $e) {
    header('Location: index.php?error=1');
    exit();
}
?>
