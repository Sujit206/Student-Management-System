<?php
require_once '../config/config.php';

if (!isLoggedIn()) {
    redirect(APP_URL . '/auth/login.php');
}

$db = getDB();
$exam_id = $_GET['exam'] ?? '';
$class_id = $_GET['class'] ?? '';

// Get exam types
$stmt = $db->prepare("SELECT id, exam_name FROM exam_types WHERE is_active = 1 ORDER BY exam_name");
$stmt->execute();
$exams = $stmt->fetchAll();

// Get classes
$stmt = $db->prepare("SELECT id, class_name FROM classes WHERE is_active = 1 ORDER BY class_name");
$stmt->execute();
$classes = $stmt->fetchAll();

// Get subjects for selected class
$subjects = [];
if (!empty($class_id)) {
    $stmt = $db->prepare("SELECT id, subject_name FROM subjects WHERE class_id = ? AND is_active = 1 ORDER BY subject_name");
    $stmt->execute([$class_id]);
    $subjects = $stmt->fetchAll();
}

// Get marks data
$marks_data = [];
if (!empty($exam_id) && !empty($class_id)) {
    $stmt = $db->prepare("
        SELECT m.*, s.first_name, s.last_name, s.admission_no, sub.subject_name
        FROM marks m
        JOIN students s ON m.student_id = s.id
        JOIN subjects sub ON m.subject_id = sub.id
        WHERE m.exam_type_id = ? AND s.class_id = ?
        ORDER BY s.first_name, sub.subject_name
    ");
    $stmt->execute([$exam_id, $class_id]);
    $marks_data = $stmt->fetchAll();
}

logActivity('Marks View', 'Marks');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Marks - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: #f5f7fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .container-main {
            max-width: 1200px;
            margin: 20px auto;
            padding: 0 20px;
        }
        
        .page-header {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .page-header h1 {
            font-size: 24px;
            font-weight: 700;
            color: #333;
            margin: 0;
        }
        
        .btn-add {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            text-decoration: none;
        }
        
        .btn-add:hover {
            color: white;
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
        
        .table-container {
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
        
        .badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .badge-success {
            background: #d4edda;
            color: #155724;
        }
        
        .badge-warning {
            background: #fff3cd;
            color: #856404;
        }
        
        .btn-sm {
            padding: 5px 10px;
            font-size: 12px;
            border-radius: 5px;
            text-decoration: none;
            display: inline-block;
            margin-right: 5px;
        }
        
        .btn-primary {
            background: #007bff;
            color: white;
        }
        
        .btn-primary:hover {
            background: #0056b3;
            color: white;
        }
    </style>
</head>
<body>
    <div class="container-main">
        <div class="page-header">
            <h1><i class="fas fa-star"></i> Marks Management</h1>
            <a href="add.php" class="btn-add">
                <i class="fas fa-plus"></i> Add Marks
            </a>
        </div>
        
        <div class="filter-section">
            <form method="GET" class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Select Exam</label>
                    <select class="form-select" name="exam" onchange="this.form.submit()">
                        <option value="">Choose Exam</option>
                        <?php foreach ($exams as $exam): ?>
                            <option value="<?php echo $exam['id']; ?>" <?php echo $exam_id == $exam['id'] ? 'selected' : ''; ?>>
                                <?php echo $exam['exam_name']; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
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
            </form>
        </div>
        
        <?php if (!empty($exam_id) && !empty($class_id)): ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Admission No</th>
                            <th>Student Name</th>
                            <th>Subject</th>
                            <th>Marks</th>
                            <th>Grade</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($marks_data) > 0): ?>
                            <?php foreach ($marks_data as $mark): ?>
                                <tr>
                                    <td><?php echo $mark['admission_no']; ?></td>
                                    <td><?php echo $mark['first_name'] . ' ' . $mark['last_name']; ?></td>
                                    <td><?php echo $mark['subject_name']; ?></td>
                                    <td><?php echo $mark['marks_obtained'] . '/' . $mark['total_marks']; ?></td>
                                    <td><span class="badge badge-success"><?php echo $mark['grade'] ?? 'N/A'; ?></span></td>
                                    <td>
                                        <a href="edit.php?id=<?php echo $mark['id']; ?>" class="btn-sm btn-primary">Edit</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" style="text-align: center; color: #999;">No marks found</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
