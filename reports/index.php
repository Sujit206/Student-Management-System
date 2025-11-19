<?php
require_once '../config/config.php';

if (!isLoggedIn()) {
    redirect(APP_URL . '/auth/login.php');
}

$db = getDB();

// Get statistics
$stmt = $db->prepare("SELECT COUNT(*) as total FROM students WHERE is_active = 1");
$stmt->execute();
$total_students = $stmt->fetch()['total'];

$stmt = $db->prepare("SELECT COUNT(*) as total FROM classes WHERE is_active = 1");
$stmt->execute();
$total_classes = $stmt->fetch()['total'];

$stmt = $db->prepare("SELECT COUNT(*) as total FROM users WHERE role = 'teacher' AND is_active = 1");
$stmt->execute();
$total_teachers = $stmt->fetch()['total'];

$stmt = $db->prepare("SELECT SUM(amount) as total FROM fees");
$stmt->execute();
$total_fees = $stmt->fetch()['total'] ?? 0;

$stmt = $db->prepare("SELECT SUM(amount_paid) as total FROM payments");
$stmt->execute();
$total_collected = $stmt->fetch()['total'] ?? 0;

logActivity('Reports View', 'Reports');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - <?php echo APP_NAME; ?></title>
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
        }
        
        .page-header h1 {
            font-size: 24px;
            font-weight: 700;
            color: #333;
            margin: 0;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            text-align: center;
        }
        
        .stat-card-icon {
            font-size: 32px;
            margin-bottom: 10px;
        }
        
        .stat-card-value {
            font-size: 28px;
            font-weight: 700;
            color: #333;
            margin: 10px 0;
        }
        
        .stat-card-label {
            font-size: 14px;
            color: #999;
        }
        
        .stat-card.blue .stat-card-icon {
            color: #007bff;
        }
        
        .stat-card.green .stat-card-icon {
            color: #28a745;
        }
        
        .stat-card.orange .stat-card-icon {
            color: #fd7e14;
        }
        
        .stat-card.purple .stat-card-icon {
            color: #667eea;
        }
        
        .reports-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }
        
        .report-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            transition: all 0.3s;
            text-decoration: none;
            color: #333;
        }
        
        .report-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            color: #333;
        }
        
        .report-card-icon {
            font-size: 40px;
            margin-bottom: 15px;
            color: #667eea;
        }
        
        .report-card-title {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 10px;
        }
        
        .report-card-desc {
            font-size: 14px;
            color: #999;
            margin-bottom: 15px;
        }
        
        .btn-report {
            display: inline-block;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 8px 15px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 12px;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .btn-report:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            color: white;
        }
    </style>
</head>
<body>
    <div class="container-main">
        <div class="page-header">
            <h1><i class="fas fa-file-pdf"></i> Reports & Analytics</h1>
        </div>
        
        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card blue">
                <div class="stat-card-icon"><i class="fas fa-users"></i></div>
                <div class="stat-card-value"><?php echo $total_students; ?></div>
                <div class="stat-card-label">Total Students</div>
            </div>
            <div class="stat-card green">
                <div class="stat-card-icon"><i class="fas fa-book"></i></div>
                <div class="stat-card-value"><?php echo $total_classes; ?></div>
                <div class="stat-card-label">Total Classes</div>
            </div>
            <div class="stat-card orange">
                <div class="stat-card-icon"><i class="fas fa-chalkboard-user"></i></div>
                <div class="stat-card-value"><?php echo $total_teachers; ?></div>
                <div class="stat-card-label">Total Teachers</div>
            </div>
            <div class="stat-card purple">
                <div class="stat-card-icon"><i class="fas fa-money-bill"></i></div>
                <div class="stat-card-value"><?php echo formatCurrency($total_collected); ?></div>
                <div class="stat-card-label">Fees Collected</div>
            </div>
        </div>
        
        <!-- Reports -->
        <div class="reports-grid">
            <a href="attendance.php" class="report-card">
                <div class="report-card-icon"><i class="fas fa-clipboard-list"></i></div>
                <div class="report-card-title">Attendance Report</div>
                <div class="report-card-desc">View and export attendance records</div>
                <span class="btn-report"><i class="fas fa-arrow-right"></i> View Report</span>
            </a>
            
            <a href="marks.php" class="report-card">
                <div class="report-card-icon"><i class="fas fa-star"></i></div>
                <div class="report-card-title">Marks Report</div>
                <div class="report-card-desc">View and export student marks</div>
                <span class="btn-report"><i class="fas fa-arrow-right"></i> View Report</span>
            </a>
            
            <a href="fees.php" class="report-card">
                <div class="report-card-icon"><i class="fas fa-money-bill"></i></div>
                <div class="report-card-title">Fees Report</div>
                <div class="report-card-desc">View and export fees collection</div>
                <span class="btn-report"><i class="fas fa-arrow-right"></i> View Report</span>
            </a>
            
            <a href="class-performance.php" class="report-card">
                <div class="report-card-icon"><i class="fas fa-chart-bar"></i></div>
                <div class="report-card-title">Class Performance</div>
                <div class="report-card-desc">Analyze class-wise performance</div>
                <span class="btn-report"><i class="fas fa-arrow-right"></i> View Report</span>
            </a>
            
            <a href="student-progress.php" class="report-card">
                <div class="report-card-icon"><i class="fas fa-chart-line"></i></div>
                <div class="report-card-title">Student Progress</div>
                <div class="report-card-desc">Track individual student growth</div>
                <span class="btn-report"><i class="fas fa-arrow-right"></i> View Report</span>
            </a>
            
            <a href="activity-log.php" class="report-card">
                <div class="report-card-icon"><i class="fas fa-history"></i></div>
                <div class="report-card-title">Activity Log</div>
                <div class="report-card-desc">View system activity history</div>
                <span class="btn-report"><i class="fas fa-arrow-right"></i> View Report</span>
            </a>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
