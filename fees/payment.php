<?php
require_once '../config/config.php';

if (!isLoggedIn()) {
    redirect(APP_URL . '/auth/login.php');
}

$db = getDB();
$fee_id = intval($_GET['fee_id'] ?? 0);

if ($fee_id <= 0) {
    redirect(APP_URL . '/fees/index.php');
}

$stmt = $db->prepare("
    SELECT f.*, s.first_name, s.last_name, s.admission_no
    FROM fees f
    JOIN students s ON f.student_id = s.id
    WHERE f.id = ?
");
$stmt->execute([$fee_id]);
$fee = $stmt->fetch();

if (!$fee) {
    redirect(APP_URL . '/fees/index.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request.';
    } else {
        $amount_paid = floatval($_POST['amount_paid'] ?? 0);
        $payment_method = sanitize($_POST['payment_method'] ?? '');
        $payment_date = $_POST['payment_date'] ?? date('Y-m-d');
        $reference_no = sanitize($_POST['reference_no'] ?? '');
        
        if ($amount_paid <= 0) {
            $error = 'Amount must be greater than 0.';
        } else {
            try {
                $receipt_no = 'REC' . date('Ymd') . rand(10000, 99999);
                
                $stmt = $db->prepare("
                    INSERT INTO payments (
                        fee_id, student_id, amount_paid, payment_method, 
                        payment_date, receipt_no, reference_no, received_by
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");
                
                $stmt->execute([
                    $fee_id, $fee['student_id'], $amount_paid, $payment_method,
                    $payment_date, $receipt_no, $reference_no, $_SESSION['user_id']
                ]);
                
                // Update fee status
                $stmt = $db->prepare("SELECT SUM(amount_paid) as total_paid FROM payments WHERE fee_id = ?");
                $stmt->execute([$fee_id]);
                $paid = $stmt->fetch()['total_paid'] ?? 0;
                
                $new_status = 'Unpaid';
                if ($paid >= $fee['amount']) {
                    $new_status = 'Paid';
                } elseif ($paid > 0) {
                    $new_status = 'Partial';
                }
                
                $stmt = $db->prepare("UPDATE fees SET status = ? WHERE id = ?");
                $stmt->execute([$new_status, $fee_id]);
                
                logActivity('Payment Received', 'Fees', $fee_id, null, ['amount' => $amount_paid]);
                $success = 'Payment recorded successfully! Receipt No: ' . $receipt_no;
            } catch (Exception $e) {
                $error = $e->getMessage();
            }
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
    <title>Record Payment - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: #f5f7fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .container-main {
            max-width: 600px;
            margin: 20px auto;
            padding: 0 20px;
        }
        
        .form-container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }
        
        .form-container h1 {
            font-size: 24px;
            font-weight: 700;
            color: #333;
            margin-bottom: 30px;
        }
        
        .fee-info {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border-left: 3px solid #667eea;
        }
        
        .fee-info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }
        
        .fee-info-label {
            font-weight: 600;
            color: #333;
        }
        
        .fee-info-value {
            color: #666;
        }
        
        .form-label {
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
        }
        
        .form-control,
        .form-select {
            border: 2px solid #e0e0e0;
            border-radius: 5px;
            padding: 10px;
        }
        
        .form-control:focus,
        .form-select:focus {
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
            flex: 1;
        }
        
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .btn-cancel {
            background: #e0e0e0;
            color: #333;
            border: none;
            padding: 12px 30px;
            border-radius: 5px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            flex: 1;
        }
        
        .btn-cancel:hover {
            background: #d0d0d0;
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
        <div class="form-container">
            <h1><i class="fas fa-money-bill"></i> Record Payment</h1>
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if (!empty($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <div class="fee-info">
                <div class="fee-info-row">
                    <span class="fee-info-label">Student:</span>
                    <span class="fee-info-value"><?php echo $fee['first_name'] . ' ' . $fee['last_name']; ?></span>
                </div>
                <div class="fee-info-row">
                    <span class="fee-info-label">Admission No:</span>
                    <span class="fee-info-value"><?php echo $fee['admission_no']; ?></span>
                </div>
                <div class="fee-info-row">
                    <span class="fee-info-label">Fee Category:</span>
                    <span class="fee-info-value"><?php echo $fee['fee_category']; ?></span>
                </div>
                <div class="fee-info-row">
                    <span class="fee-info-label">Total Amount:</span>
                    <span class="fee-info-value"><?php echo formatCurrency($fee['amount']); ?></span>
                </div>
                <div class="fee-info-row">
                    <span class="fee-info-label">Status:</span>
                    <span class="fee-info-value"><?php echo $fee['status']; ?></span>
                </div>
            </div>
            
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                
                <div class="mb-3">
                    <label class="form-label">Amount Paid *</label>
                    <input type="number" class="form-control" name="amount_paid" step="0.01" required>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Payment Method *</label>
                    <select class="form-select" name="payment_method" required>
                        <option value="">Select Method</option>
                        <option value="Cash">Cash</option>
                        <option value="Check">Check</option>
                        <option value="Online">Online</option>
                        <option value="Bank Transfer">Bank Transfer</option>
                    </select>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Payment Date *</label>
                    <input type="date" class="form-control" name="payment_date" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Reference No</label>
                    <input type="text" class="form-control" name="reference_no" placeholder="Check No, Transaction ID, etc.">
                </div>
                
                <div class="form-buttons">
                    <button type="submit" class="btn-submit"><i class="fas fa-save"></i> Record Payment</button>
                    <a href="index.php" class="btn-cancel"><i class="fas fa-times"></i> Cancel</a>
                </div>
            </form>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
