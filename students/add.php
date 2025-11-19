<?php
require_once '../config/config.php';

if (!isLoggedIn()) {
    redirect(APP_URL . '/auth/login.php');
}

$db = getDB();
$error = '';
$success = '';

// Get classes
$stmt = $db->prepare("SELECT id, class_name FROM classes WHERE is_active = 1 ORDER BY class_name");
$stmt->execute();
$classes = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        // Validate inputs
        $first_name = sanitize($_POST['first_name'] ?? '');
        $last_name = sanitize($_POST['last_name'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $phone = sanitize($_POST['phone'] ?? '');
        $dob = $_POST['dob'] ?? '';
        $gender = $_POST['gender'] ?? '';
        $address = sanitize($_POST['address'] ?? '');
        $city = sanitize($_POST['city'] ?? '');
        $state = sanitize($_POST['state'] ?? '');
        $postal_code = sanitize($_POST['postal_code'] ?? '');
        $class_id = intval($_POST['class_id'] ?? 0);
        $parent_name = sanitize($_POST['parent_name'] ?? '');
        $parent_phone = sanitize($_POST['parent_phone'] ?? '');
        $parent_email = sanitize($_POST['parent_email'] ?? '');
        $parent_occupation = sanitize($_POST['parent_occupation'] ?? '');
        
        $errors = [];
        
        if (empty($first_name)) $errors[] = 'First name is required.';
        if (empty($email)) $errors[] = 'Email is required.';
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email format.';
        elseif (emailExists($email)) $errors[] = 'Email already exists.';
        
        if (empty($phone)) $errors[] = 'Phone is required.';
        if (empty($dob)) $errors[] = 'Date of birth is required.';
        if ($class_id <= 0) $errors[] = 'Please select a class.';
        
        if (!empty($errors)) {
            $error = implode('<br>', $errors);
        } else {
            try {
                // Generate admission number
                $admission_no = 'ADM' . date('Ymd') . rand(1000, 9999);
                
                // Handle photo upload
                $photo = null;
                if (!empty($_FILES['photo']['name'])) {
                    $file = $_FILES['photo'];
                    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                    
                    if (!in_array($ext, ALLOWED_PHOTO_EXTENSIONS)) {
                        throw new Exception('Invalid photo format. Allowed: JPG, PNG, GIF');
                    }
                    
                    if ($file['size'] > MAX_PHOTO_SIZE) {
                        throw new Exception('Photo size exceeds 5MB limit.');
                    }
                    
                    $upload_dir = UPLOAD_DIR . 'students/';
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0755, true);
                    }
                    
                    $photo = 'students/' . uniqid() . '.' . $ext;
                    move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $photo);
                }
                
                // Insert student
                $stmt = $db->prepare("
                    INSERT INTO students (
                        admission_no, first_name, last_name, email, phone, date_of_birth,
                        gender, address, city, state, postal_code, class_id, photo,
                        parent_name, parent_phone, parent_email, parent_occupation, admission_date
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                
                $stmt->execute([
                    $admission_no, $first_name, $last_name, $email, $phone, $dob,
                    $gender, $address, $city, $state, $postal_code, $class_id, $photo,
                    $parent_name, $parent_phone, $parent_email, $parent_occupation, date('Y-m-d')
                ]);
                
                $student_id = $db->lastInsertId();
                
                logActivity('Student Added', 'Students', $student_id, null, [
                    'name' => $first_name . ' ' . $last_name,
                    'admission_no' => $admission_no
                ]);
                
                createNotification(
                    $_SESSION['user_id'],
                    'Student Added',
                    'New student ' . $first_name . ' ' . $last_name . ' has been added successfully.',
                    'System',
                    $student_id
                );
                
                redirect(APP_URL . '/students/view.php?id=' . $student_id);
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
    <title>Add Student - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: #f5f7fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .container-main {
            max-width: 900px;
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
        
        .form-container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }
        
        .form-section {
            margin-bottom: 30px;
        }
        
        .form-section h3 {
            font-size: 18px;
            font-weight: 700;
            color: #333;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #667eea;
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
            transition: all 0.3s;
        }
        
        .form-control:focus,
        .form-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        
        .photo-preview {
            max-width: 150px;
            max-height: 150px;
            border-radius: 10px;
            margin-top: 10px;
            display: none;
        }
        
        .photo-preview.show {
            display: block;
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
            transition: all 0.3s;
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
            transition: all 0.3s;
        }
        
        .btn-cancel:hover {
            background: #d0d0d0;
            color: #333;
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
        
        .required {
            color: #dc3545;
        }
        
        @media (max-width: 768px) {
            .form-container {
                padding: 20px;
            }
            
            .form-buttons {
                flex-direction: column;
            }
            
            .btn-submit,
            .btn-cancel {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="container-main">
        <!-- Page Header -->
        <div class="page-header">
            <h1><i class="fas fa-user-plus"></i> Add New Student</h1>
        </div>
        
        <!-- Form Container -->
        <div class="form-container">
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger" role="alert">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                
                <!-- Personal Information -->
                <div class="form-section">
                    <h3><i class="fas fa-user"></i> Personal Information</h3>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label" for="first_name">
                                    First Name <span class="required">*</span>
                                </label>
                                <input 
                                    type="text" 
                                    class="form-control" 
                                    id="first_name" 
                                    name="first_name"
                                    required
                                >
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label" for="last_name">
                                    Last Name
                                </label>
                                <input 
                                    type="text" 
                                    class="form-control" 
                                    id="last_name" 
                                    name="last_name"
                                >
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label" for="email">
                                    Email <span class="required">*</span>
                                </label>
                                <input 
                                    type="email" 
                                    class="form-control" 
                                    id="email" 
                                    name="email"
                                    required
                                >
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label" for="phone">
                                    Phone <span class="required">*</span>
                                </label>
                                <input 
                                    type="tel" 
                                    class="form-control" 
                                    id="phone" 
                                    name="phone"
                                    required
                                >
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label" for="dob">
                                    Date of Birth <span class="required">*</span>
                                </label>
                                <input 
                                    type="date" 
                                    class="form-control" 
                                    id="dob" 
                                    name="dob"
                                    required
                                >
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label" for="gender">
                                    Gender
                                </label>
                                <select class="form-select" id="gender" name="gender">
                                    <option value="">Select Gender</option>
                                    <option value="Male">Male</option>
                                    <option value="Female">Female</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label" for="photo">
                            Photo
                        </label>
                        <input 
                            type="file" 
                            class="form-control" 
                            id="photo" 
                            name="photo"
                            accept="image/*"
                            onchange="previewPhoto(this)"
                        >
                        <small class="text-muted">Max size: 5MB. Allowed: JPG, PNG, GIF</small>
                        <img id="photoPreview" class="photo-preview" alt="Photo Preview">
                    </div>
                </div>
                
                <!-- Address Information -->
                <div class="form-section">
                    <h3><i class="fas fa-map-marker-alt"></i> Address Information</h3>
                    
                    <div class="mb-3">
                        <label class="form-label" for="address">
                            Address
                        </label>
                        <textarea 
                            class="form-control" 
                            id="address" 
                            name="address"
                            rows="3"
                        ></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label" for="city">
                                    City
                                </label>
                                <input 
                                    type="text" 
                                    class="form-control" 
                                    id="city" 
                                    name="city"
                                >
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label" for="state">
                                    State
                                </label>
                                <input 
                                    type="text" 
                                    class="form-control" 
                                    id="state" 
                                    name="state"
                                >
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label" for="postal_code">
                            Postal Code
                        </label>
                        <input 
                            type="text" 
                            class="form-control" 
                            id="postal_code" 
                            name="postal_code"
                        >
                    </div>
                </div>
                
                <!-- Academic Information -->
                <div class="form-section">
                    <h3><i class="fas fa-book"></i> Academic Information</h3>
                    
                    <div class="mb-3">
                        <label class="form-label" for="class_id">
                            Class <span class="required">*</span>
                        </label>
                        <select class="form-select" id="class_id" name="class_id" required>
                            <option value="">Select Class</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?php echo $class['id']; ?>">
                                    <?php echo $class['class_name']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <!-- Parent Information -->
                <div class="form-section">
                    <h3><i class="fas fa-users"></i> Parent/Guardian Information</h3>
                    
                    <div class="mb-3">
                        <label class="form-label" for="parent_name">
                            Parent/Guardian Name
                        </label>
                        <input 
                            type="text" 
                            class="form-control" 
                            id="parent_name" 
                            name="parent_name"
                        >
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label" for="parent_phone">
                                    Parent Phone
                                </label>
                                <input 
                                    type="tel" 
                                    class="form-control" 
                                    id="parent_phone" 
                                    name="parent_phone"
                                >
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label" for="parent_email">
                                    Parent Email
                                </label>
                                <input 
                                    type="email" 
                                    class="form-control" 
                                    id="parent_email" 
                                    name="parent_email"
                                >
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label" for="parent_occupation">
                            Parent Occupation
                        </label>
                        <input 
                            type="text" 
                            class="form-control" 
                            id="parent_occupation" 
                            name="parent_occupation"
                        >
                    </div>
                </div>
                
                <!-- Form Buttons -->
                <div class="form-buttons">
                    <button type="submit" class="btn-submit">
                        <i class="fas fa-save"></i> Add Student
                    </button>
                    <a href="index.php" class="btn-cancel">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function previewPhoto(input) {
            const preview = document.getElementById('photoPreview');
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.classList.add('show');
                };
                reader.readAsDataURL(input.files[0]);
            }
        }
    </script>
</body>
</html>
