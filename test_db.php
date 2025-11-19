<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/config.php';

echo "<h2>Database Connection Test</h2>";
echo "<hr>";

try {
    $db = getDB();
    echo "<p style='color: green;'><strong>✓ Database connected successfully</strong></p>";
    
    // Check tables exist
    echo "<h3>Database Tables:</h3>";
    $stmt = $db->prepare("SHOW TABLES");
    $stmt->execute();
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "<p>Total tables: " . count($tables) . "</p>";
    echo "<pre>" . implode(", ", $tables) . "</pre>";
    
    // Check if users table has data
    echo "<h3>Users Table Count:</h3>";
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM users");
    $stmt->execute();
    $count = $stmt->fetch();
    echo "<p>Total users: " . $count['count'] . "</p>";
    
    // Check if admin user exists
    echo "<h3>Admin User Lookup:</h3>";
    $stmt = $db->prepare("SELECT * FROM users WHERE username = 'admin'");
    $stmt->execute();
    $user = $stmt->fetch();
    
    if ($user) {
        echo "<p style='color: green;'><strong>✓ Admin user found!</strong></p>";
        echo "<table border='1' cellpadding='10'>";
        foreach ($user as $key => $value) {
            echo "<tr><td><strong>$key</strong></td><td>" . htmlspecialchars($value) . "</td></tr>";
        }
        echo "</table>";
        
        // Test password verification
        echo "<h3>Password Verification Test:</h3>";
        $test_password = 'Admin@123';
        $hash = $user['password'];
        echo "<p>Stored hash: " . htmlspecialchars($hash) . "</p>";
        echo "<p>Test password: $test_password</p>";
        
        if (password_verify($test_password, $hash)) {
            echo "<p style='color: green;'><strong>✓ Password verification PASSED!</strong></p>";
        } else {
            echo "<p style='color: red;'><strong>✗ Password verification FAILED!</strong></p>";
            // Try to create a new hash and compare
            $new_hash = password_hash($test_password, PASSWORD_BCRYPT);
            echo "<p>New hash would be: " . htmlspecialchars($new_hash) . "</p>";
        }
    } else {
        echo "<p style='color: red;'><strong>✗ Admin user NOT found in database!</strong></p>";
    }
    
    // List all users
    echo "<h3>All Users in Database:</h3>";
    $stmt = $db->prepare("SELECT id, username, email, role, is_active FROM users");
    $stmt->execute();
    $users = $stmt->fetchAll();
    if (count($users) > 0) {
        echo "<table border='1' cellpadding='10'>";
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
    } else {
        echo "<p style='color: red;'>No users found!</p>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'><strong>✗ Database Connection Error:</strong></p>";
    echo "<p>" . $e->getMessage() . "</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'><strong>✗ Error:</strong></p>";
    echo "<p>" . $e->getMessage() . "</p>";
}
?>
