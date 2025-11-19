<?php
require_once 'config/config.php';

try {
    $db = getDB();
    
    // Reset admin user lockout
    $stmt = $db->prepare("UPDATE users SET login_attempts = 0, locked_until = NULL WHERE username = 'admin'");
    $stmt->execute();
    
    echo "<h2 style='color: green;'>✓ Admin account lockout reset successfully!</h2>";
    echo "<p>You can now try logging in again with:</p>";
    echo "<ul>";
    echo "<li><strong>Username:</strong> admin</li>";
    echo "<li><strong>Password:</strong> Admin@123</li>";
    echo "</ul>";
    echo "<p><a href='auth/login.php'>Go to Login Page</a></p>";
    
} catch (Exception $e) {
    echo "<h2 style='color: red;'>✗ Error: " . $e->getMessage() . "</h2>";
}
?>
