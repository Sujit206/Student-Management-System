<?php
require_once 'config/config.php';

echo "<h2>Admin User Fix</h2>";
echo "<hr>";

try {
    $db = getDB();
    
    // First, check if admin exists
    echo "<h3>Step 1: Check if admin user exists</h3>";
    $stmt = $db->prepare("SELECT id, username, email FROM users WHERE username = 'admin'");
    $stmt->execute();
    $admin = $stmt->fetch();
    
    if ($admin) {
        echo "<p style='color: green;'>✓ Admin user exists (ID: " . $admin['id'] . ")</p>";
        echo "<p>Email: " . $admin['email'] . "</p>";
    } else {
        echo "<p style='color: orange;'>⚠ Admin user does NOT exist. Creating new admin...</p>";
    }
    
    // Create/Update admin user with password: Admin@123
    echo "<h3>Step 2: Create/Update Admin User</h3>";
    $password = 'Admin@123';
    $hashed_password = password_hash($password, PASSWORD_BCRYPT);
    
    echo "<p>Password: $password</p>";
    echo "<p>Hash: " . htmlspecialchars($hashed_password) . "</p>";
    
    // Try to update first, if no rows affected, insert
    $stmt = $db->prepare("
        UPDATE users 
        SET password = ?, email_verified = 1, is_active = 1, is_blocked = 0, login_attempts = 0, locked_until = NULL
        WHERE username = 'admin'
    ");
    $stmt->execute([$hashed_password]);
    
    if ($stmt->rowCount() > 0) {
        echo "<p style='color: green;'>✓ Admin user updated successfully!</p>";
    } else {
        echo "<p>No existing admin found. Inserting new admin user...</p>";
        $stmt = $db->prepare("
            INSERT INTO users (username, email, password, full_name, phone, role, is_active, email_verified)
            VALUES (?, ?, ?, ?, ?, ?, 1, 1)
        ");
        $stmt->execute(['admin', 'admin@school.com', $hashed_password, 'Administrator', '+1-800-ADMIN-1', 'admin']);
        echo "<p style='color: green;'>✓ Admin user created successfully!</p>";
    }
    
    // Step 3: Verify password
    echo "<h3>Step 3: Verify Password Hash</h3>";
    $stmt = $db->prepare("SELECT password FROM users WHERE username = 'admin'");
    $stmt->execute();
    $user = $stmt->fetch();
    
    if ($user) {
        $stored_hash = $user['password'];
        echo "<p>Stored hash: " . htmlspecialchars($stored_hash) . "</p>";
        
        if (password_verify($password, $stored_hash)) {
            echo "<p style='color: green;'>✓ Password verification PASSED!</p>";
        } else {
            echo "<p style='color: red;'>✗ Password verification FAILED!</p>";
        }
    }
    
    // Step 4: Show all users
    echo "<h3>Step 4: All Users in Database</h3>";
    $stmt = $db->prepare("SELECT id, username, email, role, is_active FROM users");
    $stmt->execute();
    $users = $stmt->fetchAll();
    
    if (count($users) > 0) {
        echo "<table border='1' cellpadding='10' style='border-collapse: collapse;'>";
        echo "<tr><th>ID</th><th>Username</th><th>Email</th><th>Role</th><th>Active</th></tr>";
        foreach ($users as $u) {
            echo "<tr>";
            echo "<td>" . $u['id'] . "</td>";
            echo "<td>" . $u['username'] . "</td>";
            echo "<td>" . $u['email'] . "</td>";
            echo "<td>" . $u['role'] . "</td>";
            echo "<td>" . ($u['is_active'] ? 'Yes' : 'No') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    echo "<hr>";
    echo "<h3>✓ Setup Complete!</h3>";
    echo "<p>You can now login with:</p>";
    echo "<ul>";
    echo "<li><strong>Username:</strong> admin</li>";
    echo "<li><strong>Password:</strong> Admin@123</li>";
    echo "</ul>";
    echo "<p><a href='auth/login.php' style='padding: 10px 20px; background: #667eea; color: white; text-decoration: none; border-radius: 5px;'>Go to Login</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'><strong>✗ Error: " . $e->getMessage() . "</strong></p>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}
?>
