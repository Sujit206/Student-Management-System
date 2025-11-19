<?php
require_once '../config/config.php';

if (!isLoggedIn()) {
    redirect(APP_URL . '/auth/login.php');
}

$db = getDB();
$page = $_GET['page'] ?? 1;
$page = max(1, intval($page));
$offset = ($page - 1) * ITEMS_PER_PAGE;

// Get total count
$stmt = $db->prepare("SELECT COUNT(*) as total FROM classes WHERE is_active = 1");
$stmt->execute();
$total = $stmt->fetch()['total'];
$total_pages = ceil($total / ITEMS_PER_PAGE);

// Get classes
$stmt = $db->prepare("
    SELECT c.*, u.full_name as teacher_name,
           (SELECT COUNT(*) FROM students WHERE class_id = c.id AND is_active = 1) as student_count
    FROM classes c 
    LEFT JOIN users u ON c.class_teacher_id = u.id 
    WHERE c.is_active = 1
    ORDER BY c.class_name ASC 
    LIMIT ? OFFSET ?
");
$stmt->execute([ITEMS_PER_PAGE, $offset]);
$classes = $stmt->fetchAll();

logActivity('Classes List View', 'Classes');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Classes - <?php echo APP_NAME; ?></title>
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
            transition: all 0.3s;
        }
        
        .btn-add:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            color: white;
        }
        
        .class-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 15px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            transition: all 0.3s;
        }
        
        .class-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        }
        
        .class-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .class-card-title {
            font-size: 20px;
            font-weight: 700;
            color: #333;
            margin: 0;
        }
        
        .class-card-code {
            background: #667eea;
            color: white;
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .class-card-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .info-item {
            padding: 10px;
            background: #f8f9fa;
            border-radius: 5px;
            border-left: 3px solid #667eea;
        }
        
        .info-label {
            font-size: 12px;
            color: #999;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .info-value {
            font-size: 18px;
            font-weight: 700;
            color: #333;
            margin-top: 5px;
        }
        
        .class-card-actions {
            display: flex;
            gap: 10px;
            border-top: 1px solid #e0e0e0;
            padding-top: 15px;
        }
        
        .btn-sm {
            padding: 8px 15px;
            font-size: 12px;
            border-radius: 5px;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
        }
        
        .btn-primary {
            background: #007bff;
            color: white;
        }
        
        .btn-primary:hover {
            background: #0056b3;
            color: white;
        }
        
        .btn-warning {
            background: #ffc107;
            color: #333;
        }
        
        .btn-warning:hover {
            background: #e0a800;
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
        
        .no-data {
            text-align: center;
            padding: 40px;
            background: white;
            border-radius: 10px;
            color: #999;
        }
        
        .pagination {
            margin-top: 20px;
            display: flex;
            justify-content: center;
            gap: 5px;
        }
        
        .pagination a,
        .pagination span {
            padding: 8px 12px;
            border-radius: 5px;
            text-decoration: none;
            background: #f0f0f0;
            color: #333;
            border: 1px solid #ddd;
        }
        
        .pagination a:hover {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }
        
        .pagination .active {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }
    </style>
</head>
<body>
    <div class="container-main">
        <!-- Page Header -->
        <div class="page-header">
            <h1><i class="fas fa-book"></i> Classes Management</h1>
            <a href="add.php" class="btn-add">
                <i class="fas fa-plus"></i> Add Class
            </a>
        </div>
        
        <!-- Classes Grid -->
        <?php if (count($classes) > 0): ?>
            <div>
                <?php foreach ($classes as $class): ?>
                    <div class="class-card">
                        <div class="class-card-header">
                            <h2 class="class-card-title"><?php echo $class['class_name']; ?></h2>
                            <span class="class-card-code"><?php echo $class['class_code']; ?></span>
                        </div>
                        
                        <div class="class-card-info">
                            <div class="info-item">
                                <div class="info-label">Students</div>
                                <div class="info-value"><?php echo $class['student_count']; ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-label">Class Teacher</div>
                                <div class="info-value"><?php echo $class['teacher_name'] ?? 'N/A'; ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-label">Max Student</div>
                                <div class="info-value"><?php echo $class['max_strength']; ?></div>
                            </div>
                        </div>
                        
                        <div class="class-card-actions">
                            <a href="edit.php?id=<?php echo $class['id']; ?>" class="btn-sm btn-warning">
                                <i class="fas fa-edit"></i> Edit
                            </a>
                            <a href="delete.php?id=<?php echo $class['id']; ?>" class="btn-sm btn-danger" onclick="return confirm('Are you sure?')">
                                <i class="fas fa-trash"></i> Delete
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?page=1">First</a>
                        <a href="?page=<?php echo $page - 1; ?>">Previous</a>
                    <?php endif; ?>
                    
                    <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                        <?php if ($i == $page): ?>
                            <span class="active"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                        <a href="?page=<?php echo $page + 1; ?>">Next</a>
                        <a href="?page=<?php echo $total_pages; ?>">Last</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="no-data">
                <i class="fas fa-inbox" style="font-size: 48px; color: #ddd;"></i>
                <p>No classes found</p>
                <a href="add.php" class="btn-add">Add First Class</a>
            </div>
        <?php endif; ?>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
