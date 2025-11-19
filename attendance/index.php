<?php
require_once '../config/config.php';

if (!isLoggedIn()) {
    redirect(APP_URL . '/auth/login.php');
}

$db = getDB();
$date = $_GET['date'] ?? date('Y-m-d');
$class_id = $_GET['class'] ?? '';

// Get classes
$stmt = $db->prepare("SELECT id, class_name FROM classes WHERE is_active = 1 ORDER BY class_name");
$stmt->execute();
$classes = $stmt->fetchAll();

// Get students for selected class
$students = [];
if (!empty($class_id)) {
    $stmt = $db->prepare("
        SELECT s.id, s.first_name, s.last_name, s.admission_no,
               (SELECT status FROM attendance WHERE student_id = s.id AND attendance_date = ?) as status
        FROM students s 
        WHERE s.class_id = ? AND s.is_active = 1
        ORDER BY s.first_name
    ");
    $stmt->execute([$date, $class_id]);
    $students = $stmt->fetchAll();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request.';
    } else {
        $class_id = intval($_POST['class_id'] ?? 0);
        $attendance_date = $_POST['date'] ?? date('Y-m-d');
        
        if ($class_id > 0) {
            try {
                // Get all students in class
                $stmt = $db->prepare("SELECT id FROM students WHERE class_id = ? AND is_active = 1");
                $stmt->execute([$class_id]);
                $class_students = $stmt->fetchAll();
                
                foreach ($class_students as $student) {
                    $student_id = $student['id'];
                    $status = $_POST['status_' . $student_id] ?? 'Absent';
                    
                    // Check if record exists
                    $stmt = $db->prepare("SELECT id FROM attendance WHERE student_id = ? AND attendance_date = ?");
                    $stmt->execute([$student_id, $attendance_date]);
                    
                    if ($stmt->rowCount() > 0) {
                        $stmt = $db->prepare("UPDATE attendance SET status = ?, marked_by = ? WHERE student_id = ? AND attendance_date = ?");
                    } else {
                        $stmt = $db->prepare("INSERT INTO attendance (student_id, class_id, attendance_date, status, marked_by) VALUES (?, ?, ?, ?, ?)");
                    }
                    
                    $stmt->execute([$status, $_SESSION['user_id'], $student_id, $attendance_date, $class_id]);
                }
                
                logActivity('Attendance Marked', 'Attendance', $class_id);
                $success = 'Attendance marked successfully!';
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
    <title>Attendance - <?php echo APP_NAME; ?></title>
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
        
        .filter-section {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }
        
        .form-control,
        .form-select {
            border: 2px solid #e0e0e0;
            border-radius: 5px;
        }
        
        .form-control:focus,
        .form-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        
        .attendance-table {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        table th {
            background: #f8f9fa;
            padding: 12px;
            text-align: left;
            font-weight: 600;
            color: #333;
            border-bottom: 2px solid #e0e0e0;
        }
        
        table td {
            padding: 12px;
            border-bottom: 1px solid #e0e0e0;
        }
        
        table tr:hover {
            background: #f8f9fa;
        }
        
        .status-select {
            padding: 6px 10px;
            border-radius: 5px;
            border: 1px solid #e0e0e0;
            font-size: 14px;
        }
        
        .btn-submit {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 5px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 20px;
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
            <h1><i class="fas fa-clipboard-list"></i> Attendance Management</h1>
        </div>
        
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if (!empty($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <div class="filter-section">
            <form method="GET" class="row g-3">
                <div class="col-md-5">
                    <label class="form-label">Select Class</label>
                    <select class="form-select" name="class" onchange="this.form.submit()">
                        <option value="">Choose Class</option>
                        <?php foreach ($classes as $c): ?>
                            <option value="<?php echo $c['id']; ?>" <?php echo $class_id == $c['id'] ? 'selected' : ''; ?>>
                                <?php echo $c['class_name']; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-5">
                    <label class="form-label">Date</label>
                    <input type="date" class="form-control" name="date" value="<?php echo $date; ?>" onchange="this.form.submit()">
                </div>
            </form>
        </div>
        
        <?php if (!empty($class_id) && count($students) > 0): ?>
            <div class="attendance-table">
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    <input type="hidden" name="class_id" value="<?php echo $class_id; ?>">
                    <input type="hidden" name="date" value="<?php echo $date; ?>">
                    
                    <table>
                        <thead>
                            <tr>
                                <th>Admission No</th>
                                <th>Student Name</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($students as $student): ?>
                                <tr>
                                    <td><?php echo $student['admission_no']; ?></td>
                                    <td><?php echo $student['first_name'] . ' ' . $student['last_name']; ?></td>
                                    <td>
                                        <select class="status-select" name="status_<?php echo $student['id']; ?>">
                                            <option value="Present" <?php echo ($student['status'] ?? '') === 'Present' ? 'selected' : ''; ?>>Present</option>
                                            <option value="Absent" <?php echo ($student['status'] ?? '') === 'Absent' ? 'selected' : ''; ?>>Absent</option>
                                            <option value="Leave" <?php echo ($student['status'] ?? '') === 'Leave' ? 'selected' : ''; ?>>Leave</option>
                                            <option value="Late" <?php echo ($student['status'] ?? '') === 'Late' ? 'selected' : ''; ?>>Late</option>
                                        </select>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    
                    <button type="submit" class="btn-submit">
                        <i class="fas fa-save"></i> Save Attendance
                    </button>
                </form>
            </div>
        <?php elseif (!empty($class_id)): ?>
            <div class="alert alert-info">No students found in this class.</div>
        <?php endif; ?>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
