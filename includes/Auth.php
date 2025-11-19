<?php
/**
 * Authentication Class
 * Handles user login, logout, registration, and password management
 */

class Auth {
    private $db;
    
    public function __construct($pdo) {
        $this->db = $pdo;
    }
    
    /**
     * Login user with email/username and password
     */
    public function login($username, $password, $remember = false) {
        // Check for brute force
        if ($this->isLockedOut($username)) {
            return [
                'success' => false,
                'message' => 'Account temporarily locked. Please try again later.'
            ];
        }
        
        // Get user
        $stmt = $this->db->prepare("
            SELECT * FROM users 
            WHERE (username = ? OR email = ?) AND is_active = 1 AND is_blocked = 0
        ");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch();
        
        if (!$user) {
            $this->recordFailedLogin($username, 'User not found');
            return [
                'success' => false,
                'message' => 'Invalid credentials.'
            ];
        }
        
        // Verify password
        if (!password_verify($password, $user['password'])) {
            $this->recordFailedLogin($username, 'Invalid password');
            return [
                'success' => false,
                'message' => 'Invalid credentials.'
            ];
        }
        
        // Reset login attempts
        $this->resetLoginAttempts($user['id']);
        
        // Create session
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['email'] = $user['email'];
        
        // Update last login
        $stmt = $this->db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
        $stmt->execute([$user['id']]);
        
        // Log login
        logLogin($user['id'], 'Success');
        
        // Remember me functionality
        if ($remember) {
            $token = bin2hex(random_bytes(32));
            setcookie('remember_token', $token, time() + (30 * 24 * 60 * 60), '/', '', false, true);
        }
        
        return [
            'success' => true,
            'message' => 'Login successful.',
            'user' => $user
        ];
    }
    
    /**
     * Logout user
     */
    public function logout() {
        if (isset($_SESSION['user_id'])) {
            // Update logout time
            $stmt = $this->db->prepare("
                UPDATE login_history 
                SET logout_time = NOW() 
                WHERE user_id = ? AND logout_time IS NULL
                ORDER BY login_time DESC LIMIT 1
            ");
            $stmt->execute([$_SESSION['user_id']]);
        }
        
        session_destroy();
        setcookie('remember_token', '', time() - 3600, '/');
    }
    
    /**
     * Register new user
     */
    public function register($data) {
        $errors = [];
        
        // Validation
        if (empty($data['username'])) {
            $errors[] = 'Username is required.';
        } elseif (strlen($data['username']) < 3) {
            $errors[] = 'Username must be at least 3 characters.';
        } elseif ($this->usernameExists($data['username'])) {
            $errors[] = 'Username already exists.';
        }
        
        if (empty($data['email'])) {
            $errors[] = 'Email is required.';
        } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Invalid email format.';
        } elseif ($this->emailExists($data['email'])) {
            $errors[] = 'Email already exists.';
        }
        
        if (empty($data['password'])) {
            $errors[] = 'Password is required.';
        } elseif (strlen($data['password']) < PASSWORD_MIN_LENGTH) {
            $errors[] = 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters.';
        } elseif (!$this->isStrongPassword($data['password'])) {
            $errors[] = 'Password must contain uppercase, lowercase, number, and special character.';
        }
        
        if (empty($data['confirm_password']) || $data['password'] !== $data['confirm_password']) {
            $errors[] = 'Passwords do not match.';
        }
        
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }
        
        // Create user
        $hashed_password = password_hash($data['password'], PASSWORD_BCRYPT);
        $role = $data['role'] ?? 'teacher';
        
        try {
            $stmt = $this->db->prepare("
                INSERT INTO users (username, email, password, full_name, phone, role)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $data['username'],
                $data['email'],
                $hashed_password,
                $data['full_name'] ?? '',
                $data['phone'] ?? '',
                $role
            ]);
            
            $user_id = $this->db->lastInsertId();
            
            // Send verification email if enabled
            if (getSetting('enable_email_verification', 1)) {
                $this->sendVerificationEmail($user_id);
            }
            
            return [
                'success' => true,
                'message' => 'Registration successful. Please check your email for verification.',
                'user_id' => $user_id
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Registration failed: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Send password reset email
     */
    public function sendPasswordResetEmail($email) {
        $stmt = $this->db->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if (!$user) {
            return ['success' => false, 'message' => 'Email not found.'];
        }
        
        // Generate reset token
        $token = bin2hex(random_bytes(32));
        $expires_at = date('Y-m-d H:i:s', time() + 3600); // 1 hour
        
        $stmt = $this->db->prepare("
            INSERT INTO password_resets (user_id, token, expires_at)
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$user['id'], $token, $expires_at]);
        
        // Send email
        $reset_link = APP_URL . '/auth/reset-password.php?token=' . $token;
        $this->sendEmail(
            $email,
            'Password Reset Request',
            "Click the link below to reset your password:\n\n" . $reset_link . "\n\nThis link expires in 1 hour."
        );
        
        return [
            'success' => true,
            'message' => 'Password reset link sent to your email.'
        ];
    }
    
    /**
     * Reset password with token
     */
    public function resetPassword($token, $new_password) {
        // Validate token
        $stmt = $this->db->prepare("
            SELECT user_id FROM password_resets 
            WHERE token = ? AND used = 0 AND expires_at > NOW()
        ");
        $stmt->execute([$token]);
        $reset = $stmt->fetch();
        
        if (!$reset) {
            return ['success' => false, 'message' => 'Invalid or expired token.'];
        }
        
        // Validate password
        if (strlen($new_password) < PASSWORD_MIN_LENGTH) {
            return ['success' => false, 'message' => 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters.'];
        }
        
        // Update password
        $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);
        
        $stmt = $this->db->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->execute([$hashed_password, $reset['user_id']]);
        
        // Mark token as used
        $stmt = $this->db->prepare("UPDATE password_resets SET used = 1 WHERE token = ?");
        $stmt->execute([$token]);
        
        return [
            'success' => true,
            'message' => 'Password reset successful. You can now login with your new password.'
        ];
    }
    
    /**
     * Send verification email
     */
    public function sendVerificationEmail($user_id) {
        $stmt = $this->db->prepare("SELECT email FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
        
        if (!$user) {
            return false;
        }
        
        // Generate verification token
        $token = bin2hex(random_bytes(32));
        $expires_at = date('Y-m-d H:i:s', time() + 86400); // 24 hours
        
        $stmt = $this->db->prepare("
            INSERT INTO email_verifications (user_id, token, expires_at)
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$user_id, $token, $expires_at]);
        
        // Send email
        $verify_link = APP_URL . '/auth/verify-email.php?token=' . $token;
        $this->sendEmail(
            $user['email'],
            'Email Verification',
            "Click the link below to verify your email:\n\n" . $verify_link . "\n\nThis link expires in 24 hours."
        );
        
        return true;
    }
    
    /**
     * Verify email with token
     */
    public function verifyEmail($token) {
        $stmt = $this->db->prepare("
            SELECT user_id FROM email_verifications 
            WHERE token = ? AND verified = 0 AND expires_at > NOW()
        ");
        $stmt->execute([$token]);
        $verification = $stmt->fetch();
        
        if (!$verification) {
            return ['success' => false, 'message' => 'Invalid or expired token.'];
        }
        
        // Mark email as verified
        $stmt = $this->db->prepare("UPDATE users SET email_verified = 1 WHERE id = ?");
        $stmt->execute([$verification['user_id']]);
        
        $stmt = $this->db->prepare("UPDATE email_verifications SET verified = 1, verified_at = NOW() WHERE token = ?");
        $stmt->execute([$token]);
        
        return [
            'success' => true,
            'message' => 'Email verified successfully.'
        ];
    }
    
    /**
     * Check if account is locked due to failed attempts
     */
    private function isLockedOut($username) {
        $stmt = $this->db->prepare("
            SELECT locked_until FROM users 
            WHERE (username = ? OR email = ?) AND locked_until > NOW()
        ");
        $stmt->execute([$username, $username]);
        return $stmt->rowCount() > 0;
    }
    
    /**
     * Record failed login attempt
     */
    private function recordFailedLogin($username, $reason) {
        $stmt = $this->db->prepare("
            SELECT id, login_attempts FROM users 
            WHERE (username = ? OR email = ?)
        ");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch();
        
        if ($user) {
            $attempts = $user['login_attempts'] + 1;
            $locked_until = null;
            
            if ($attempts >= MAX_LOGIN_ATTEMPTS) {
                $locked_until = date('Y-m-d H:i:s', time() + LOCKOUT_DURATION);
            }
            
            $stmt = $this->db->prepare("
                UPDATE users 
                SET login_attempts = ?, locked_until = ? 
                WHERE id = ?
            ");
            $stmt->execute([$attempts, $locked_until, $user['id']]);
            
            logLogin($user['id'], 'Failed', $reason);
        }
    }
    
    /**
     * Reset login attempts
     */
    private function resetLoginAttempts($user_id) {
        $stmt = $this->db->prepare("
            UPDATE users 
            SET login_attempts = 0, locked_until = NULL 
            WHERE id = ?
        ");
        $stmt->execute([$user_id]);
    }
    
    /**
     * Check if password is strong
     */
    private function isStrongPassword($password) {
        return preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{' . PASSWORD_MIN_LENGTH . ',}$/', $password);
    }
    
    /**
     * Check if username exists
     */
    private function usernameExists($username) {
        $stmt = $this->db->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        return $stmt->rowCount() > 0;
    }
    
    /**
     * Check if email exists
     */
    private function emailExists($email) {
        $stmt = $this->db->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->rowCount() > 0;
    }
    
    /**
     * Send email
     */
    private function sendEmail($to, $subject, $message) {
        $headers = "From: " . SMTP_FROM_EMAIL . "\r\n";
        $headers .= "Reply-To: " . SMTP_FROM_EMAIL . "\r\n";
        $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
        
        // For production, use PHPMailer or similar
        // For now, using basic mail function
        return mail($to, $subject, $message, $headers);
    }
}
