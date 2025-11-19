<?php
require_once '../config/config.php';

if (!isLoggedIn()) {
    redirect(APP_URL . '/auth/login.php');
}

$db = getDB();
$student_id = intval($_GET['id'] ?? 0);

if ($student_id <= 0) {
    redirect(APP_URL . '/students/index.php');
}

// Get student
$stmt = $db->prepare("
    SELECT s.*, c.class_name 
    FROM students s 
    LEFT JOIN classes c ON s.class_id = c.id 
    WHERE s.id = ?
");
$stmt->execute([$student_id]);
$student = $stmt->fetch();

if (!$student) {
    redirect(APP_URL . '/students/index.php');
}

// Get attendance stats
$stmt = $db->prepare("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) as present,
        SUM(CASE WHEN status = 'Absent' THEN 1 ELSE 0 END) as absent
    FROM attendance 
    WHERE student_id = ?
");
$stmt->execute([$student_id]);
$attendance = $stmt->fetch();

// Get marks
$stmt = $db->prepare("
    SELECT m.*, sub.subject_name, e.exam_name
    FROM marks m
    JOIN subjects sub ON m.subject_id = sub.id
    JOIN exam_types e ON m.exam_type_id = e.id
    WHERE m.student_id = ?
    ORDER BY e.exam_name, sub.subject_name
");
$stmt->execute([$student_id]);
$marks = $stmt->fetchAll();

// Get fees
$stmt = $db->prepare("
    SELECT f.*, 
           (SELECT SUM(amount_paid) FROM payments WHERE fee_id = f.id) as paid_amount
    FROM fees f 
    WHERE f.student_id = ?
    ORDER BY f.created_at DESC
");
$stmt->execute([$student_id]);
$fees = $stmt->fetchAll();

logActivity('Student View', 'Students', $student_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $student['first_name']; ?> - <?php echo APP_NAME; ?></title>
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
        
        .student-header {
            background: white;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            display: flex;
            gap: 30px;
            align-items: flex-start;
        }
        
        .student-photo {
            width: 150px;
            height: 150px;
            border-radius: 10px;
            background: #f0f0f0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 48px;
            color: #ddd;
            overflow: hidden;
        }
        
        .student-photo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .student-info {
            flex: 1;
        }
        
        .student-info h1 {
            font-size: 28px;
            font-weight: 700;
            color: #333;
            margin: 0 0 10px 0;
        }
        
        .student-meta {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }
        
        .meta-item {
            padding: 10px;
            background: #f8f9fa;
            border-radius: 5px;
            border-left: 3px solid #667eea;
        }
        
        .meta-label {
            font-size: 12px;
            color: #999;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .meta-value {
            font-size: 16px;
            font-weight: 700;
            color: #333;
            margin-top: 5px;
        }
        
        .section {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }
        
        .section h3 {
            font-size: 18px;
            font-weight: 700;
            color: #333;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e0e0e0;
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
        
        .badge-danger {
            background: #f8d7da;
            color: #721c24;
        }
        
        .badge-warning {
            background: #fff3cd;
            color: #856404;
        }
        
        .btn-back {
            background: #e0e0e0;
            color: #333;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            text-decoration: none;
            display: inline-block;
            margin-bottom: 20px;
        }
        
        .btn-back:hover {
            background: #d0d0d0;
            color: #333;
        }
    </style>
</head>
<body>
    <div class="container-main">
        <a href="index.php" class="btn-back"><i class="fas fa-arrow-left"></i> Back to Students</a>
        
        <!-- Student Header -->
        <div class="student-header">
            <div class="student-photo">
                <?php if (!empty($student['photo'])): ?>
                    <img src="<?php echo APP_URL . '/uploads/' . $student['photo']; ?>" alt="Student Photo">
                <?php else: ?>
                    <i class="fas fa-user"></i>
                <?php endif; ?>
            </div>
            
            <div class="student-info">
                <h1><?php echo $student['first_name'] . ' ' . ($student['last_name'] ?? ''); ?></h1>
                
                <div class="student-meta">
                    <div class="meta-item">
                        <div class="meta-label">Admission No</div>
                        <div class="meta-value"><?php echo $student['admission_no']; ?></div>
                    </div>
                    <div class="meta-item">
                        <div class="meta-label">Class</div>
                        <div class="meta-value"><?php echo $student['class_name'] ?? 'N/A'; ?></div>
                    </div>
                    <div class="meta-item">
                        <div class="meta-label">Email</div>
                        <div class="meta-value"><?php echo $student['email'] ?? 'N/A'; ?></div>
                    </div>
                    <div class="meta-item">
                        <div class="meta-label">Phone</div>
                        <div class="meta-value"><?php echo $student['phone'] ?? 'N/A'; ?></div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Attendance Section -->
        <div class="section">
            <h3><i class="fas fa-clipboard-list"></i> Attendance Summary</h3>
            <div class="row">
                <div class="col-md-3">
                    <div class="meta-item">
                        <div class="meta-label">Total Days</div>
                        <div class="meta-value"><?php echo $attendance['total'] ?? 0; ?></div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="meta-item">
                        <div class="meta-label">Present</div>
                        <div class="meta-value" style="color: #28a745;"><?php echo $attendance['present'] ?? 0; ?></div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="meta-item">
                        <div class="meta-label">Absent</div>
                        <div class="meta-value" style="color: #dc3545;"><?php echo $attendance['absent'] ?? 0; ?></div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="meta-item">
                        <div class="meta-label">Percentage</div>
                        <div class="meta-value">
                            <?php 
                            if ($attendance['total'] > 0) {
                                echo round(($attendance['present'] / $attendance['total']) * 100, 2) . '%';
                            } else {
                                echo 'N/A';
                            }
                            ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Marks Section -->
        <?php if (count($marks) > 0): ?>
            <div class="section">
                <h3><i class="fas fa-star"></i> Marks</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Exam</th>
                            <th>Subject</th>
                            <th>Marks</th>
                            <th>Grade</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($marks as $mark): ?>
                            <tr>
                                <td><?php echo $mark['exam_name']; ?></td>
                                <td><?php echo $mark['subject_name']; ?></td>
                                <td><?php echo $mark['marks_obtained'] . '/' . $mark['total_marks']; ?></td>
                                <td><span class="badge badge-success"><?php echo $mark['grade'] ?? 'N/A'; ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        
        <!-- Fees Section -->
        <?php if (count($fees) > 0): ?>
            <div class="section">
                <h3><i class="fas fa-money-bill"></i> Fees</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Category</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Due Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($fees as $fee): ?>
                            <tr>
                                <td><?php echo $fee['fee_category']; ?></td>
                                <td><?php echo formatCurrency($fee['amount']); ?></td>
                                <td>
                                    <?php
                                    $badge_class = 'badge-warning';
                                    if ($fee['status'] === 'Paid') $badge_class = 'badge-success';
                                    elseif ($fee['status'] === 'Unpaid') $badge_class = 'badge-danger';
                                    ?>
                                    <span class="badge <?php echo $badge_class; ?>"><?php echo $fee['status']; ?></span>
                                </td>
                                <td><?php echo formatDate($fee['due_date']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
