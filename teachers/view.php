<?php
require_once '../config/config.php';

if (!isLoggedIn()) {
    redirect(APP_URL . '/auth/login.php');
}

if (!hasRole('admin')) {
    redirect(APP_URL . '/dashboard.php');
}

$db = getDB();
$teacher_id = $_GET['id'] ?? null;

if (!$teacher_id) {
    redirect('index.php');
}

// Get teacher
$stmt = $db->prepare("SELECT * FROM users WHERE id = ? AND role = 'teacher'");
$stmt->execute([$teacher_id]);
$teacher = $stmt->fetch();

if (!$teacher) {
    redirect('index.php');
}

// Get classes assigned
$stmt = $db->prepare("SELECT id, class_name, class_code FROM classes WHERE class_teacher_id = ? ORDER BY class_name");
$stmt->execute([$teacher_id]);
$classes = $stmt->fetchAll();

// Get subjects assigned
$stmt = $db->prepare("SELECT s.id, s.subject_name, s.subject_code, c.class_name FROM subjects s LEFT JOIN classes c ON s.class_id = c.id WHERE s.teacher_id = ? ORDER BY c.class_name, s.subject_name");
$stmt->execute([$teacher_id]);
$subjects = $stmt->fetchAll();

logActivity('Teacher View', 'Teachers', $teacher_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Teacher - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: #f5f7fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .container-main {
            max-width: 900px;
            margin: 40px auto;
            padding: 0 20px;
        }
        
        .back-link {
            margin-bottom: 20px;
        }
        
        .back-link a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }
        
        .back-link a:hover {
            text-decoration: underline;
        }
        
        .info-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            padding: 30px;
            margin-bottom: 20px;
        }
        
        .info-card h2 {
            font-size: 20px;
            font-weight: 700;
            color: #333;
            margin-bottom: 20px;
            border-bottom: 2px solid #f0f0f0;
            padding-bottom: 15px;
        }
        
        .info-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 15px;
        }
        
        .info-field {
            display: flex;
            flex-direction: column;
        }
        
        .info-label {
            font-weight: 600;
            color: #667eea;
            font-size: 12px;
            text-transform: uppercase;
            margin-bottom: 5px;
        }
        
        .info-value {
            color: #333;
            font-size: 16px;
        }
        
        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
            width: fit-content;
        }
        
        .status-active {
            background: #d4edda;
            color: #155724;
        }
        
        .status-inactive {
            background: #f8d7da;
            color: #721c24;
        }
        
        .table-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            overflow: hidden;
            margin-bottom: 20px;
        }
        
        .table-container h3 {
            padding: 20px 30px 15px;
            font-size: 18px;
            font-weight: 700;
            color: #333;
            margin: 0;
            border-bottom: 2px solid #f0f0f0;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        table th {
            background: #f8f9fa;
            padding: 15px 30px;
            text-align: left;
            font-weight: 600;
            color: #333;
            border-bottom: 2px solid #e0e0e0;
        }
        
        table td {
            padding: 15px 30px;
            border-bottom: 1px solid #e0e0e0;
            color: #666;
        }
        
        table tr:hover {
            background: #f8f9fa;
        }
        
        .no-data {
            text-align: center;
            padding: 30px;
            color: #999;
        }
        
        .button-group {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        
        .btn-edit {
            background: #28a745;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-edit:hover {
            background: #218838;
            color: white;
        }
        
        .btn-back {
            background: #6c757d;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-back:hover {
            background: #5a6268;
            color: white;
        }
    </style>
</head>
<body>
    <div class="container-main">
        <div class="back-link">
            <a href="index.php"><i class="fas fa-arrow-left"></i> Back to Teachers</a>
        </div>
        
        <!-- Teacher Information -->
        <div class="info-card">
            <h2><i class="fas fa-user-circle"></i> Teacher Information</h2>
            
            <div class="info-row">
                <div class="info-field">
                    <span class="info-label">Full Name</span>
                    <span class="info-value"><?php echo htmlspecialchars($teacher['full_name']); ?></span>
                </div>
                <div class="info-field">
                    <span class="info-label">Email</span>
                    <span class="info-value"><?php echo htmlspecialchars($teacher['email']); ?></span>
                </div>
            </div>
            
            <div class="info-row">
                <div class="info-field">
                    <span class="info-label">Username</span>
                    <span class="info-value"><?php echo htmlspecialchars($teacher['username']); ?></span>
                </div>
                <div class="info-field">
                    <span class="info-label">Phone</span>
                    <span class="info-value"><?php echo htmlspecialchars($teacher['phone'] ?? 'N/A'); ?></span>
                </div>
            </div>
            
            <div class="info-row">
                <div class="info-field">
                    <span class="info-label">Status</span>
                    <span class="status-badge <?php echo $teacher['is_active'] ? 'status-active' : 'status-inactive'; ?>">
                        <?php echo $teacher['is_active'] ? 'Active' : 'Inactive'; ?>
                    </span>
                </div>
                <div class="info-field">
                    <span class="info-label">Joined Date</span>
                    <span class="info-value"><?php echo date('d M Y', strtotime($teacher['created_at'])); ?></span>
                </div>
            </div>
            
            <div class="button-group">
                <a href="edit.php?id=<?php echo $teacher['id']; ?>" class="btn-edit">
                    <i class="fas fa-edit"></i> Edit Teacher
                </a>
                <a href="index.php" class="btn-back">
                    <i class="fas fa-arrow-left"></i> Back
                </a>
            </div>
        </div>
        
        <!-- Classes Assigned -->
        <div class="table-container">
            <h3><i class="fas fa-book"></i> Classes Assigned (<?php echo count($classes); ?>)</h3>
            <?php if (count($classes) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Class Name</th>
                            <th>Class Code</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($classes as $class): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($class['class_name']); ?></td>
                                <td><?php echo htmlspecialchars($class['class_code']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-data">
                    <i class="fas fa-inbox" style="font-size: 32px; margin-bottom: 10px;"></i>
                    <p>No classes assigned to this teacher</p>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Subjects Assigned -->
        <div class="table-container">
            <h3><i class="fas fa-graduation-cap"></i> Subjects Assigned (<?php echo count($subjects); ?>)</h3>
            <?php if (count($subjects) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Subject Name</th>
                            <th>Subject Code</th>
                            <th>Class</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($subjects as $subject): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($subject['subject_name']); ?></td>
                                <td><?php echo htmlspecialchars($subject['subject_code']); ?></td>
                                <td><?php echo htmlspecialchars($subject['class_name'] ?? 'N/A'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-data">
                    <i class="fas fa-inbox" style="font-size: 32px; margin-bottom: 10px;"></i>
                    <p>No subjects assigned to this teacher</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
