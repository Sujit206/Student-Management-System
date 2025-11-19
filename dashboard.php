<?php
require_once 'config/config.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect(APP_URL . '/auth/login.php');
}

$user = getCurrentUser();
$db = getDB();

// Get dashboard metrics
$stmt = $db->prepare("SELECT COUNT(*) as total FROM students WHERE is_active = 1");
$stmt->execute();
$total_students = $stmt->fetch()['total'];

$stmt = $db->prepare("SELECT COUNT(*) as total FROM classes WHERE is_active = 1");
$stmt->execute();
$total_classes = $stmt->fetch()['total'];

// Today's attendance
$today = date('Y-m-d');
$stmt = $db->prepare("
    SELECT 
        SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) as present,
        SUM(CASE WHEN status = 'Absent' THEN 1 ELSE 0 END) as absent
    FROM attendance 
    WHERE attendance_date = ?
");
$stmt->execute([$today]);
$attendance = $stmt->fetch();

// Today's fees collected
$stmt = $db->prepare("
    SELECT SUM(amount_paid) as total_collected 
    FROM payments 
    WHERE DATE(payment_date) = ?
");
$stmt->execute([$today]);
$fees_today = $stmt->fetch()['total_collected'] ?? 0;

// Recent students
$stmt = $db->prepare("
    SELECT s.*, c.class_name 
    FROM students s 
    LEFT JOIN classes c ON s.class_id = c.id 
    WHERE s.is_active = 1 
    ORDER BY s.created_at DESC 
    LIMIT 5
");
$stmt->execute();
$recent_students = $stmt->fetchAll();

// Activity logs
$stmt = $db->prepare("
    SELECT al.*, u.full_name, u.role 
    FROM activity_logs al 
    LEFT JOIN users u ON al.user_id = u.id 
    ORDER BY al.created_at DESC 
    LIMIT 10
");
$stmt->execute();
$activity_logs = $stmt->fetchAll();

// Monthly attendance data
$stmt = $db->prepare("
    SELECT DATE_FORMAT(attendance_date, '%d') as day, 
           SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) as present,
           SUM(CASE WHEN status = 'Absent' THEN 1 ELSE 0 END) as absent
    FROM attendance 
    WHERE MONTH(attendance_date) = MONTH(CURDATE()) 
    AND YEAR(attendance_date) = YEAR(CURDATE())
    GROUP BY DATE_FORMAT(attendance_date, '%d')
    ORDER BY day ASC
");
$stmt->execute();
$monthly_attendance = $stmt->fetchAll();

// Monthly fees data
$stmt = $db->prepare("
    SELECT DATE_FORMAT(payment_date, '%d') as day, 
           SUM(amount_paid) as amount
    FROM payments 
    WHERE MONTH(payment_date) = MONTH(CURDATE()) 
    AND YEAR(payment_date) = YEAR(CURDATE())
    GROUP BY DATE_FORMAT(payment_date, '%d')
    ORDER BY day ASC
");
$stmt->execute();
$monthly_fees = $stmt->fetchAll();

// Top performing students
$stmt = $db->prepare("
    SELECT s.first_name, s.last_name, AVG(m.marks_obtained) as avg_marks
    FROM students s
    LEFT JOIN marks m ON s.id = m.student_id
    WHERE s.is_active = 1
    GROUP BY s.id
    ORDER BY avg_marks DESC
    LIMIT 5
");
$stmt->execute();
$top_students = $stmt->fetchAll();

logActivity('Dashboard View', 'Dashboard');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: #f5f7fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .sidebar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            min-height: 100vh;
            padding: 20px 0;
            position: fixed;
            width: 250px;
            left: 0;
            top: 0;
            overflow-y: auto;
            z-index: 1000;
        }
        
        .sidebar-header {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            margin-bottom: 20px;
        }
        
        .sidebar-header h3 {
            font-size: 20px;
            font-weight: 700;
            margin: 0;
        }
        
        .sidebar-header p {
            font-size: 12px;
            opacity: 0.8;
            margin: 5px 0 0 0;
        }
        
        .nav-menu {
            list-style: none;
        }
        
        .nav-menu li {
            margin: 0;
        }
        
        .nav-menu a {
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            display: flex;
            align-items: center;
            padding: 12px 20px;
            transition: all 0.3s;
            border-left: 3px solid transparent;
        }
        
        .nav-menu a:hover,
        .nav-menu a.active {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            border-left-color: white;
        }
        
        .nav-menu i {
            width: 20px;
            margin-right: 10px;
        }
        
        .main-content {
            margin-left: 250px;
            padding: 20px;
        }
        
        .topbar {
            background: white;
            padding: 15px 20px;
            border-radius: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }
        
        .topbar-left h1 {
            font-size: 24px;
            font-weight: 700;
            color: #333;
            margin: 0;
        }
        
        .topbar-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
        }
        
        .user-details {
            display: flex;
            flex-direction: column;
        }
        
        .user-details p {
            margin: 0;
            font-size: 12px;
            color: #999;
        }
        
        .user-details strong {
            color: #333;
        }
        
        .metric-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            transition: all 0.3s;
        }
        
        .metric-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        }
        
        .metric-card-icon {
            font-size: 32px;
            margin-bottom: 10px;
        }
        
        .metric-card-value {
            font-size: 28px;
            font-weight: 700;
            color: #333;
            margin: 10px 0;
        }
        
        .metric-card-label {
            font-size: 14px;
            color: #999;
        }
        
        .metric-card.blue .metric-card-icon {
            color: #007bff;
        }
        
        .metric-card.green .metric-card-icon {
            color: #28a745;
        }
        
        .metric-card.orange .metric-card-icon {
            color: #fd7e14;
        }
        
        .metric-card.red .metric-card-icon {
            color: #dc3545;
        }
        
        .metric-card.purple .metric-card-icon {
            color: #667eea;
        }
        
        .chart-container {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }
        
        .chart-container h3 {
            font-size: 18px;
            font-weight: 700;
            color: #333;
            margin-bottom: 20px;
        }
        
        .table-container {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }
        
        .table-container h3 {
            font-size: 18px;
            font-weight: 700;
            color: #333;
            margin-bottom: 20px;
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
            color: #666;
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
        
        .badge-info {
            background: #d1ecf1;
            color: #0c5460;
        }
        
        .btn-sm {
            padding: 5px 10px;
            font-size: 12px;
            border-radius: 5px;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background: #007bff;
            color: white;
        }
        
        .btn-primary:hover {
            background: #0056b3;
            color: white;
        }
        
        .btn-success {
            background: #28a745;
            color: white;
        }
        
        .btn-success:hover {
            background: #218838;
            color: white;
        }
        
        .btn-danger {
            background: #dc3545;
            color: white;
        }
        
        .btn-danger:hover {
            background: #c82333;
            color: white;
        }
        
        .logout-btn {
            background: #dc3545;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .logout-btn:hover {
            background: #c82333;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
                min-height: auto;
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .topbar {
                flex-direction: column;
                gap: 10px;
            }
            
            .topbar-left h1 {
                font-size: 18px;
            }
            
            .nav-menu {
                display: flex;
                flex-wrap: wrap;
            }
            
            .nav-menu a {
                padding: 10px 15px;
                font-size: 12px;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h3><i class="fas fa-graduation-cap"></i> SMS</h3>
            <p>Student Management</p>
        </div>
        
        <ul class="nav-menu">
            <li><a href="dashboard.php" class="active"><i class="fas fa-chart-line"></i> Dashboard</a></li>
            <li><a href="students/index.php"><i class="fas fa-users"></i> Students</a></li>
            <li><a href="teachers/index.php"><i class="fas fa-chalkboard-user"></i> Teachers</a></li>
            <li><a href="classes/index.php"><i class="fas fa-book"></i> Classes</a></li>
            <li><a href="attendance/index.php"><i class="fas fa-clipboard-list"></i> Attendance</a></li>
            <li><a href="marks/index.php"><i class="fas fa-star"></i> Marks</a></li>
            <li><a href="fees/index.php"><i class="fas fa-money-bill"></i> Fees</a></li>
            <?php if (hasRole('admin')): ?>
                <li><a href="users/index.php"><i class="fas fa-user-tie"></i> Users</a></li>
                <li><a href="settings/index.php"><i class="fas fa-cog"></i> Settings</a></li>
            <?php endif; ?>
            <li><a href="reports/index.php"><i class="fas fa-file-pdf"></i> Reports</a></li>
            <li><a href="auth/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <!-- Topbar -->
        <div class="topbar">
            <div class="topbar-left">
                <h1>Dashboard</h1>
            </div>
            <div class="topbar-right">
                <div class="user-info">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                    </div>
                    <div class="user-details">
                        <strong><?php echo $user['full_name']; ?></strong>
                        <p><?php echo ucfirst($user['role']); ?></p>
                    </div>
                </div>
                <a href="auth/logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
        
        <!-- Metrics Row -->
        <div class="row">
            <div class="col-md-3 col-sm-6">
                <div class="metric-card blue">
                    <div class="metric-card-icon"><i class="fas fa-users"></i></div>
                    <div class="metric-card-value"><?php echo $total_students; ?></div>
                    <div class="metric-card-label">Total Students</div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="metric-card green">
                    <div class="metric-card-icon"><i class="fas fa-book"></i></div>
                    <div class="metric-card-value"><?php echo $total_classes; ?></div>
                    <div class="metric-card-label">Total Classes</div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="metric-card orange">
                    <div class="metric-card-icon"><i class="fas fa-check-circle"></i></div>
                    <div class="metric-card-value"><?php echo $attendance['present'] ?? 0; ?></div>
                    <div class="metric-card-label">Present Today</div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="metric-card purple">
                    <div class="metric-card-icon"><i class="fas fa-money-bill"></i></div>
                    <div class="metric-card-value"><?php echo formatCurrency($fees_today); ?></div>
                    <div class="metric-card-label">Fees Today</div>
                </div>
            </div>
        </div>
        
        <!-- Charts Row -->
        <div class="row">
            <div class="col-md-6">
                <div class="chart-container">
                    <h3>Monthly Attendance</h3>
                    <canvas id="attendanceChart"></canvas>
                </div>
            </div>
            <div class="col-md-6">
                <div class="chart-container">
                    <h3>Monthly Fees Collection</h3>
                    <canvas id="feesChart"></canvas>
                </div>
            </div>
        </div>
        
        <!-- Tables Row -->
        <div class="row">
            <div class="col-md-6">
                <div class="table-container">
                    <h3>Recent Students</h3>
                    <table>
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Class</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_students as $student): ?>
                                <tr>
                                    <td><?php echo $student['first_name'] . ' ' . ($student['last_name'] ?? ''); ?></td>
                                    <td><?php echo $student['class_name'] ?? 'N/A'; ?></td>
                                    <td>
                                        <a href="students/view.php?id=<?php echo $student['id']; ?>" class="btn-sm btn-primary">
                                            View
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="col-md-6">
                <div class="table-container">
                    <h3>Top Performing Students</h3>
                    <table>
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Avg Marks</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($top_students as $student): ?>
                                <tr>
                                    <td><?php echo $student['first_name'] . ' ' . ($student['last_name'] ?? ''); ?></td>
                                    <td>
                                        <?php echo $student['avg_marks'] ? number_format($student['avg_marks'], 2) : 'N/A'; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <!-- Activity Logs -->
        <div class="table-container">
            <h3>Recent Activity</h3>
            <table>
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Action</th>
                        <th>Module</th>
                        <th>Time</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($activity_logs as $log): ?>
                        <tr>
                            <td><?php echo $log['full_name'] ?? 'System'; ?></td>
                            <td><?php echo ucfirst($log['action']); ?></td>
                            <td><?php echo ucfirst($log['module'] ?? 'N/A'); ?></td>
                            <td><?php echo formatDate($log['created_at'], 'Y-m-d H:i'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Attendance Chart
        const attendanceCtx = document.getElementById('attendanceChart').getContext('2d');
        const attendanceData = <?php echo json_encode($monthly_attendance); ?>;
        
        const presentData = attendanceData.map(d => d.present || 0);
        const absentData = attendanceData.map(d => d.absent || 0);
        const days = attendanceData.map(d => 'Day ' + d.day);
        
        new Chart(attendanceCtx, {
            type: 'line',
            data: {
                labels: days,
                datasets: [
                    {
                        label: 'Present',
                        data: presentData,
                        borderColor: '#28a745',
                        backgroundColor: 'rgba(40, 167, 69, 0.1)',
                        tension: 0.4,
                        fill: true
                    },
                    {
                        label: 'Absent',
                        data: absentData,
                        borderColor: '#dc3545',
                        backgroundColor: 'rgba(220, 53, 69, 0.1)',
                        tension: 0.4,
                        fill: true
                    }
                ]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'top',
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
        
        // Fees Chart
        const feesCtx = document.getElementById('feesChart').getContext('2d');
        const feesData = <?php echo json_encode($monthly_fees); ?>;
        
        const amounts = feesData.map(d => d.amount || 0);
        const feeDays = feesData.map(d => 'Day ' + d.day);
        
        new Chart(feesCtx, {
            type: 'bar',
            data: {
                labels: feeDays,
                datasets: [
                    {
                        label: 'Amount Collected',
                        data: amounts,
                        backgroundColor: '#667eea',
                        borderRadius: 5
                    }
                ]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'top',
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    </script>
</body>
</html>
