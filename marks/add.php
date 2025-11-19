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

$stmt = $db->prepare("SELECT id, exam_name FROM exam_types WHERE is_active = 1 ORDER BY exam_name");
$stmt->execute();
$exams = $stmt->fetchAll();

$subjects = [];
$students = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request.';
    } else {
        $student_id = intval($_POST['student_id'] ?? 0);
        $subject_id = intval($_POST['subject_id'] ?? 0);
        $exam_type_id = intval($_POST['exam_type_id'] ?? 0);
        $marks_obtained = floatval($_POST['marks_obtained'] ?? 0);
        $total_marks = floatval($_POST['total_marks'] ?? 100);
        
        if ($student_id <= 0 || $subject_id <= 0 || $exam_type_id <= 0) {
            $error = 'Please select all required fields.';
        } else {
            try {
                // Calculate grade
                $percentage = ($marks_obtained / $total_marks) * 100;
                $grade = 'F';
                if ($percentage >= 90) $grade = 'A+';
                elseif ($percentage >= 80) $grade = 'A';
                elseif ($percentage >= 70) $grade = 'B';
                elseif ($percentage >= 60) $grade = 'C';
                elseif ($percentage >= 50) $grade = 'D';
                
                $stmt = $db->prepare("
                    INSERT INTO marks (student_id, subject_id, exam_type_id, marks_obtained, total_marks, grade, marked_by)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE marks_obtained = ?, total_marks = ?, grade = ?
                ");
                
                $stmt->execute([
                    $student_id, $subject_id, $exam_type_id, $marks_obtained, $total_marks, $grade, $_SESSION['user_id'],
                    $marks_obtained, $total_marks, $grade
                ]);
                
                logActivity('Marks Added', 'Marks', $db->lastInsertId(), null, ['student' => $student_id, 'marks' => $marks_obtained]);
                redirect(APP_URL . '/marks/index.php');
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
    <title>Add Marks - <?php echo APP_NAME; ?></title>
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
            <h1><i class="fas fa-plus"></i> Add Marks</h1>
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                
                <div class="mb-3">
                    <label class="form-label">Exam *</label>
                    <select class="form-select" name="exam_type_id" required>
                        <option value="">Select Exam</option>
                        <?php foreach ($exams as $exam): ?>
                            <option value="<?php echo $exam['id']; ?>"><?php echo $exam['exam_name']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Class *</label>
                    <select class="form-select" name="class_id" id="class_id" required onchange="loadSubjects()">
                        <option value="">Select Class</option>
                        <?php foreach ($classes as $class): ?>
                            <option value="<?php echo $class['id']; ?>"><?php echo $class['class_name']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Subject *</label>
                    <select class="form-select" name="subject_id" id="subject_id" required>
                        <option value="">Select Subject</option>
                    </select>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Student *</label>
                    <select class="form-select" name="student_id" id="student_id" required>
                        <option value="">Select Student</option>
                    </select>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Marks Obtained *</label>
                    <input type="number" class="form-control" name="marks_obtained" step="0.01" required>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Total Marks</label>
                    <input type="number" class="form-control" name="total_marks" value="100" step="0.01">
                </div>
                
                <div class="form-buttons">
                    <button type="submit" class="btn-submit"><i class="fas fa-save"></i> Add Marks</button>
                    <a href="index.php" class="btn-cancel"><i class="fas fa-times"></i> Cancel</a>
                </div>
            </form>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function loadSubjects() {
            const classId = document.getElementById('class_id').value;
            if (classId) {
                fetch('get-subjects.php?class_id=' + classId)
                    .then(r => r.json())
                    .then(data => {
                        const select = document.getElementById('subject_id');
                        select.innerHTML = '<option value="">Select Subject</option>';
                        data.forEach(s => {
                            select.innerHTML += '<option value="' + s.id + '">' + s.subject_name + '</option>';
                        });
                    });
            }
        }
    </script>
</body>
</html>
