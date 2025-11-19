<?php
require_once '../config/config.php';

if (!isLoggedIn() || !hasRole('admin')) {
    redirect(APP_URL . '/auth/login.php');
}

$db = getDB();
$error = '';
$success = '';

// Get current settings
$stmt = $db->prepare("SELECT setting_key, setting_value FROM settings");
$stmt->execute();
$settings_data = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request.';
    } else {
        try {
            // Update settings
            $settings_to_update = [
                'school_name' => $_POST['school_name'] ?? '',
                'school_address' => $_POST['school_address'] ?? '',
                'school_phone' => $_POST['school_phone'] ?? '',
                'school_email' => $_POST['school_email'] ?? '',
                'school_website' => $_POST['school_website'] ?? '',
                'footer_text' => $_POST['footer_text'] ?? '',
                'theme_color' => $_POST['theme_color'] ?? '#007bff',
                'theme_mode' => $_POST['theme_mode'] ?? 'light',
                'items_per_page' => $_POST['items_per_page'] ?? '10',
                'smtp_host' => $_POST['smtp_host'] ?? '',
                'smtp_port' => $_POST['smtp_port'] ?? '587',
                'smtp_username' => $_POST['smtp_username'] ?? '',
                'smtp_password' => $_POST['smtp_password'] ?? '',
                'smtp_from_email' => $_POST['smtp_from_email'] ?? '',
                'recaptcha_site_key' => $_POST['recaptcha_site_key'] ?? '',
                'recaptcha_secret_key' => $_POST['recaptcha_secret_key'] ?? '',
                'razorpay_key_id' => $_POST['razorpay_key_id'] ?? '',
                'razorpay_key_secret' => $_POST['razorpay_key_secret'] ?? '',
                'stripe_public_key' => $_POST['stripe_public_key'] ?? '',
                'stripe_secret_key' => $_POST['stripe_secret_key'] ?? '',
                'paypal_client_id' => $_POST['paypal_client_id'] ?? '',
                'paypal_secret' => $_POST['paypal_secret'] ?? '',
                'gst_percentage' => $_POST['gst_percentage'] ?? '18',
                'currency_symbol' => $_POST['currency_symbol'] ?? '₹',
                'currency_code' => $_POST['currency_code'] ?? 'INR',
            ];
            
            foreach ($settings_to_update as $key => $value) {
                updateSetting($key, $value);
            }
            
            logActivity('Settings Updated', 'Settings');
            $success = 'Settings updated successfully!';
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    }
}

$csrf_token = generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: #f5f7fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .container-main {
            max-width: 1000px;
            margin: 20px auto;
            padding: 0 20px;
        }
        
        .page-header {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }
        
        .page-header h1 {
            font-size: 24px;
            font-weight: 700;
            color: #333;
            margin: 0;
        }
        
        .settings-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            overflow: hidden;
        }
        
        .settings-tabs {
            display: flex;
            border-bottom: 2px solid #e0e0e0;
            background: #f8f9fa;
        }
        
        .settings-tab {
            padding: 15px 20px;
            cursor: pointer;
            border: none;
            background: none;
            font-weight: 600;
            color: #999;
            transition: all 0.3s;
            border-bottom: 3px solid transparent;
            margin-bottom: -2px;
        }
        
        .settings-tab:hover {
            color: #667eea;
        }
        
        .settings-tab.active {
            color: #667eea;
            border-bottom-color: #667eea;
        }
        
        .settings-content {
            padding: 30px;
            display: none;
        }
        
        .settings-content.active {
            display: block;
        }
        
        .settings-section {
            margin-bottom: 30px;
        }
        
        .settings-section h3 {
            font-size: 18px;
            font-weight: 700;
            color: #333;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e0e0e0;
        }
        
        .form-label {
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
        }
        
        .form-control,
        .form-select,
        textarea {
            border: 2px solid #e0e0e0;
            border-radius: 5px;
            padding: 10px;
        }
        
        .form-control:focus,
        .form-select:focus,
        textarea:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        
        .form-buttons {
            display: flex;
            gap: 10px;
            margin-top: 30px;
        }
        
        .btn-submit {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 5px;
            font-weight: 600;
            cursor: pointer;
        }
        
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .alert {
            border-radius: 5px;
            border: none;
            margin-bottom: 20px;
        }
        
        .alert-danger {
            background: #fee;
            color: #c33;
        }
        
        .alert-success {
            background: #efe;
            color: #3c3;
        }
    </style>
</head>
<body>
    <div class="container-main">
        <div class="page-header">
            <h1><i class="fas fa-cog"></i> Settings</h1>
        </div>
        
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if (!empty($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <div class="settings-container">
            <div class="settings-tabs">
                <button class="settings-tab active" onclick="switchTab('general')">
                    <i class="fas fa-cog"></i> General
                </button>
                <button class="settings-tab" onclick="switchTab('email')">
                    <i class="fas fa-envelope"></i> Email
                </button>
                <button class="settings-tab" onclick="switchTab('payment')">
                    <i class="fas fa-money-bill"></i> Payment
                </button>
                <button class="settings-tab" onclick="switchTab('security')">
                    <i class="fas fa-lock"></i> Security
                </button>
            </div>
            
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                
                <!-- General Settings -->
                <div id="general" class="settings-content active">
                    <div class="settings-section">
                        <h3>School Information</h3>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">School Name</label>
                                    <input type="text" class="form-control" name="school_name" value="<?php echo htmlspecialchars($settings_data['school_name'] ?? ''); ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">School Phone</label>
                                    <input type="tel" class="form-control" name="school_phone" value="<?php echo htmlspecialchars($settings_data['school_phone'] ?? ''); ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">School Email</label>
                            <input type="email" class="form-control" name="school_email" value="<?php echo htmlspecialchars($settings_data['school_email'] ?? ''); ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">School Website</label>
                            <input type="url" class="form-control" name="school_website" value="<?php echo htmlspecialchars($settings_data['school_website'] ?? ''); ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">School Address</label>
                            <textarea class="form-control" name="school_address" rows="3"><?php echo htmlspecialchars($settings_data['school_address'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Footer Text</label>
                            <input type="text" class="form-control" name="footer_text" value="<?php echo htmlspecialchars($settings_data['footer_text'] ?? ''); ?>">
                        </div>
                    </div>
                    
                    <div class="settings-section">
                        <h3>Display Settings</h3>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Theme Mode</label>
                                    <select class="form-select" name="theme_mode">
                                        <option value="light" <?php echo ($settings_data['theme_mode'] ?? 'light') === 'light' ? 'selected' : ''; ?>>Light</option>
                                        <option value="dark" <?php echo ($settings_data['theme_mode'] ?? 'light') === 'dark' ? 'selected' : ''; ?>>Dark</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Items Per Page</label>
                                    <input type="number" class="form-control" name="items_per_page" value="<?php echo htmlspecialchars($settings_data['items_per_page'] ?? '10'); ?>">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Email Settings -->
                <div id="email" class="settings-content">
                    <div class="settings-section">
                        <h3>SMTP Configuration</h3>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">SMTP Host</label>
                                    <input type="text" class="form-control" name="smtp_host" value="<?php echo htmlspecialchars($settings_data['smtp_host'] ?? ''); ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">SMTP Port</label>
                                    <input type="number" class="form-control" name="smtp_port" value="<?php echo htmlspecialchars($settings_data['smtp_port'] ?? '587'); ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">SMTP Username</label>
                                    <input type="text" class="form-control" name="smtp_username" value="<?php echo htmlspecialchars($settings_data['smtp_username'] ?? ''); ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">SMTP Password</label>
                                    <input type="password" class="form-control" name="smtp_password" value="<?php echo htmlspecialchars($settings_data['smtp_password'] ?? ''); ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">From Email</label>
                            <input type="email" class="form-control" name="smtp_from_email" value="<?php echo htmlspecialchars($settings_data['smtp_from_email'] ?? ''); ?>">
                        </div>
                    </div>
                </div>
                
                <!-- Payment Settings -->
                <div id="payment" class="settings-content">
                    <div class="settings-section">
                        <h3>Currency Settings</h3>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Currency Symbol</label>
                                    <input type="text" class="form-control" name="currency_symbol" value="<?php echo htmlspecialchars($settings_data['currency_symbol'] ?? '₹'); ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Currency Code</label>
                                    <input type="text" class="form-control" name="currency_code" value="<?php echo htmlspecialchars($settings_data['currency_code'] ?? 'INR'); ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">GST Percentage</label>
                            <input type="number" class="form-control" name="gst_percentage" step="0.01" value="<?php echo htmlspecialchars($settings_data['gst_percentage'] ?? '18'); ?>">
                        </div>
                    </div>
                    
                    <div class="settings-section">
                        <h3>Payment Gateways</h3>
                        
                        <div class="mb-3">
                            <label class="form-label">Razorpay Key ID</label>
                            <input type="text" class="form-control" name="razorpay_key_id" value="<?php echo htmlspecialchars($settings_data['razorpay_key_id'] ?? ''); ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Razorpay Key Secret</label>
                            <input type="password" class="form-control" name="razorpay_key_secret" value="<?php echo htmlspecialchars($settings_data['razorpay_key_secret'] ?? ''); ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Stripe Public Key</label>
                            <input type="text" class="form-control" name="stripe_public_key" value="<?php echo htmlspecialchars($settings_data['stripe_public_key'] ?? ''); ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Stripe Secret Key</label>
                            <input type="password" class="form-control" name="stripe_secret_key" value="<?php echo htmlspecialchars($settings_data['stripe_secret_key'] ?? ''); ?>">
                        </div>
                    </div>
                </div>
                
                <!-- Security Settings -->
                <div id="security" class="settings-content">
                    <div class="settings-section">
                        <h3>reCAPTCHA Settings</h3>
                        
                        <div class="mb-3">
                            <label class="form-label">reCAPTCHA Site Key</label>
                            <input type="text" class="form-control" name="recaptcha_site_key" value="<?php echo htmlspecialchars($settings_data['recaptcha_site_key'] ?? ''); ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">reCAPTCHA Secret Key</label>
                            <input type="password" class="form-control" name="recaptcha_secret_key" value="<?php echo htmlspecialchars($settings_data['recaptcha_secret_key'] ?? ''); ?>">
                        </div>
                    </div>
                </div>
                
                <div class="form-buttons" style="padding: 0 30px 30px;">
                    <button type="submit" class="btn-submit">
                        <i class="fas fa-save"></i> Save Settings
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function switchTab(tab) {
            // Hide all content
            document.querySelectorAll('.settings-content').forEach(el => {
                el.classList.remove('active');
            });
            
            // Remove active from all tabs
            document.querySelectorAll('.settings-tab').forEach(el => {
                el.classList.remove('active');
            });
            
            // Show selected content
            document.getElementById(tab).classList.add('active');
            
            // Add active to clicked tab
            event.target.closest('.settings-tab').classList.add('active');
        }
    </script>
</body>
</html>
