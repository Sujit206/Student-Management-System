<?php
require_once '../config/config.php';

if (!isLoggedIn()) {
    redirect(APP_URL . '/auth/login.php');
}

$db = getDB();
$error = '';

$stmt = $db->prepare("SELECT id, class_name FROM classes WHERE is_active = 1 ORDER BY class_name");
$stmt->execute();
$classes = $stmt->fetchAll();

$students = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request.';
    } else {
        $student_id = intval($_POST['student_id'] ?? 0);
        $class_id = intval($_POST['class_id'] ?? 0);
        $fee_category = sanitize($_POST['fee_category'] ?? '');
        $amount = floatval($_POST['amount'] ?? 0);
        $due_date = $_POST['due_date'] ?? '';
        $description = sanitize($_POST['description'] ?? '');
        
        if ($student_id <= 0 || $class_id <= 0 || empty($fee_category) || $amount <= 0) {
            $error = 'Please fill all required fields.';
        } else {
            try {
                $stmt = $db->prepare("
                    INSERT INTO fees (student_id, class_id, fee_category, amount, due_date, description, status)
                    VALUES (?, ?, ?, ?, ?, ?, 'Unpaid')
                ");
                
                $stmt->execute([$student_id, $class_id, $fee_category, $amount, $due_date, $description]);
                
                logActivity('Fee Added', 'Fees', $db->lastInsertId(), null, ['student' => $student_id, 'amount' => $amount]);
                redirect(APP_URL . '/fees/index.php');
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
    <title>Add Fee - <?php echo APP_NAME; ?></title>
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
    </style>
</head>
<body>
    <div class="container-main">
        <div class="form-container">
            <h1><i class="fas fa-plus"></i> Add Fee</h1>
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                
                <div class="mb-3">
                    <label class="form-label">Class *</label>
                    <select class="form-select" name="class_id" id="class_id" required onchange="loadStudents()">
                        <option value="">Select Class</option>
                        <?php foreach ($classes as $class): ?>
                            <option value="<?php echo $class['id']; ?>"><?php echo $class['class_name']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Student *</label>
                    <select class="form-select" name="student_id" id="student_id" required>
                        <option value="">Select Student</option>
                    </select>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Fee Category *</label>
                    <select class="form-select" name="fee_category" required>
                        <option value="">Select Category</option>
                        <option value="Tuition">Tuition</option>
                        <option value="Transport">Transport</option>
                        <option value="Exam Fees">Exam Fees</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Amount *</label>
                    <input type="number" class="form-control" name="amount" step="0.01" required>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Due Date</label>
                    <input type="date" class="form-control" name="due_date">
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Description</label>
                    <textarea class="form-control" name="description" rows="3"></textarea>
                </div>
                
                <div class="form-buttons">
                    <button type="submit" class="btn-submit"><i class="fas fa-save"></i> Add Fee</button>
                    <a href="index.php" class="btn-cancel"><i class="fas fa-times"></i> Cancel</a>
                </div>
            </form>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function loadStudents() {
            const classId = document.getElementById('class_id').value;
            if (classId) {
                fetch('get-students.php?class_id=' + classId)
                    .then(r => r.json())
                    .then(data => {
                        const select = document.getElementById('student_id');
                        select.innerHTML = '<option value="">Select Student</option>';
                        data.forEach(s => {
                            select.innerHTML += '<option value="' + s.id + '">' + s.first_name + ' ' + s.last_name + '</option>';
                        });
                    });
            }
        }
    </script>
</body>
</html>
