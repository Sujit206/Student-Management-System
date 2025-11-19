-- Student Management System Database Schema
-- Created for production use with security best practices

SET FOREIGN_KEY_CHECKS=0;

-- ==================== SETTINGS TABLE ====================
CREATE TABLE IF NOT EXISTS `settings` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `setting_key` VARCHAR(100) UNIQUE NOT NULL,
  `setting_value` LONGTEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==================== USERS TABLE ====================
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `username` VARCHAR(50) UNIQUE NOT NULL,
  `email` VARCHAR(100) UNIQUE NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `phone` VARCHAR(20),
  `role` ENUM('admin', 'teacher', 'accountant', 'student') NOT NULL DEFAULT 'teacher',
  `photo` VARCHAR(255),
  `is_active` TINYINT(1) DEFAULT 1,
  `is_blocked` TINYINT(1) DEFAULT 0,
  `email_verified` TINYINT(1) DEFAULT 0,
  `two_factor_enabled` TINYINT(1) DEFAULT 0,
  `two_factor_secret` VARCHAR(255),
  `last_login` DATETIME,
  `login_attempts` INT DEFAULT 0,
  `locked_until` DATETIME,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_email` (`email`),
  INDEX `idx_role` (`role`),
  INDEX `idx_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==================== CLASSES TABLE ====================
CREATE TABLE IF NOT EXISTS `classes` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `class_name` VARCHAR(50) NOT NULL,
  `class_code` VARCHAR(20) UNIQUE NOT NULL,
  `class_teacher_id` INT,
  `max_strength` INT DEFAULT 50,
  `description` TEXT,
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`class_teacher_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  INDEX `idx_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==================== SUBJECTS TABLE ====================
CREATE TABLE IF NOT EXISTS `subjects` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `subject_name` VARCHAR(100) NOT NULL,
  `subject_code` VARCHAR(20) UNIQUE NOT NULL,
  `class_id` INT NOT NULL,
  `teacher_id` INT,
  `description` TEXT,
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`teacher_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  INDEX `idx_class` (`class_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==================== STUDENTS TABLE ====================
CREATE TABLE IF NOT EXISTS `students` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `user_id` INT,
  `admission_no` VARCHAR(50) UNIQUE NOT NULL,
  `roll_no` INT,
  `first_name` VARCHAR(100) NOT NULL,
  `last_name` VARCHAR(100),
  `email` VARCHAR(100) UNIQUE,
  `phone` VARCHAR(20),
  `date_of_birth` DATE,
  `gender` ENUM('Male', 'Female', 'Other'),
  `address` TEXT,
  `city` VARCHAR(50),
  `state` VARCHAR(50),
  `postal_code` VARCHAR(10),
  `class_id` INT,
  `photo` VARCHAR(255),
  `parent_name` VARCHAR(100),
  `parent_phone` VARCHAR(20),
  `parent_email` VARCHAR(100),
  `parent_occupation` VARCHAR(100),
  `admission_date` DATE,
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE SET NULL,
  UNIQUE KEY `unique_roll` (`class_id`, `roll_no`),
  INDEX `idx_admission` (`admission_no`),
  INDEX `idx_class` (`class_id`),
  INDEX `idx_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==================== ATTENDANCE TABLE ====================
CREATE TABLE IF NOT EXISTS `attendance` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `student_id` INT NOT NULL,
  `class_id` INT NOT NULL,
  `attendance_date` DATE NOT NULL,
  `status` ENUM('Present', 'Absent', 'Leave', 'Late') DEFAULT 'Present',
  `remarks` TEXT,
  `marked_by` INT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`marked_by`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  UNIQUE KEY `unique_attendance` (`student_id`, `attendance_date`),
  INDEX `idx_date` (`attendance_date`),
  INDEX `idx_class` (`class_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==================== EXAM TYPES TABLE ====================
CREATE TABLE IF NOT EXISTS `exam_types` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `exam_name` VARCHAR(100) NOT NULL,
  `exam_code` VARCHAR(20) UNIQUE NOT NULL,
  `description` TEXT,
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==================== MARKS TABLE ====================
CREATE TABLE IF NOT EXISTS `marks` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `student_id` INT NOT NULL,
  `subject_id` INT NOT NULL,
  `exam_type_id` INT NOT NULL,
  `marks_obtained` DECIMAL(5, 2),
  `total_marks` DECIMAL(5, 2) DEFAULT 100,
  `grade` VARCHAR(5),
  `remarks` TEXT,
  `marked_by` INT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`subject_id`) REFERENCES `subjects`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`exam_type_id`) REFERENCES `exam_types`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`marked_by`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  UNIQUE KEY `unique_marks` (`student_id`, `subject_id`, `exam_type_id`),
  INDEX `idx_student` (`student_id`),
  INDEX `idx_exam` (`exam_type_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==================== FEES TABLE ====================
CREATE TABLE IF NOT EXISTS `fees` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `student_id` INT NOT NULL,
  `class_id` INT NOT NULL,
  `fee_category` ENUM('Tuition', 'Transport', 'Exam Fees', 'Other') DEFAULT 'Tuition',
  `amount` DECIMAL(10, 2) NOT NULL,
  `due_date` DATE,
  `status` ENUM('Paid', 'Unpaid', 'Pending', 'Partial') DEFAULT 'Unpaid',
  `description` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE CASCADE,
  INDEX `idx_student` (`student_id`),
  INDEX `idx_status` (`status`),
  INDEX `idx_due_date` (`due_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==================== PAYMENTS TABLE ====================
CREATE TABLE IF NOT EXISTS `payments` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `fee_id` INT NOT NULL,
  `student_id` INT NOT NULL,
  `amount_paid` DECIMAL(10, 2) NOT NULL,
  `payment_method` ENUM('Cash', 'Check', 'Online', 'Bank Transfer') DEFAULT 'Cash',
  `payment_gateway` VARCHAR(50),
  `transaction_id` VARCHAR(100) UNIQUE,
  `reference_no` VARCHAR(100),
  `tax_amount` DECIMAL(10, 2) DEFAULT 0,
  `tax_percentage` DECIMAL(5, 2) DEFAULT 0,
  `payment_date` DATE NOT NULL,
  `receipt_no` VARCHAR(50) UNIQUE,
  `remarks` TEXT,
  `received_by` INT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`fee_id`) REFERENCES `fees`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`received_by`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  INDEX `idx_student` (`student_id`),
  INDEX `idx_date` (`payment_date`),
  INDEX `idx_transaction` (`transaction_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==================== INVOICES TABLE ====================
CREATE TABLE IF NOT EXISTS `invoices` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `invoice_no` VARCHAR(50) UNIQUE NOT NULL,
  `student_id` INT NOT NULL,
  `payment_id` INT,
  `total_amount` DECIMAL(10, 2) NOT NULL,
  `tax_amount` DECIMAL(10, 2) DEFAULT 0,
  `net_amount` DECIMAL(10, 2) NOT NULL,
  `invoice_date` DATE NOT NULL,
  `due_date` DATE,
  `status` ENUM('Draft', 'Sent', 'Paid', 'Overdue', 'Cancelled') DEFAULT 'Draft',
  `pdf_path` VARCHAR(255),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`payment_id`) REFERENCES `payments`(`id`) ON DELETE SET NULL,
  INDEX `idx_invoice_no` (`invoice_no`),
  INDEX `idx_student` (`student_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==================== ANNOUNCEMENTS TABLE ====================
CREATE TABLE IF NOT EXISTS `announcements` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `title` VARCHAR(255) NOT NULL,
  `content` LONGTEXT NOT NULL,
  `announcement_type` ENUM('General', 'Class', 'Exam', 'Holiday', 'Event') DEFAULT 'General',
  `class_id` INT,
  `created_by` INT NOT NULL,
  `is_published` TINYINT(1) DEFAULT 1,
  `published_date` DATETIME,
  `expiry_date` DATETIME,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  INDEX `idx_published` (`is_published`),
  INDEX `idx_date` (`published_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==================== ACTIVITY LOGS TABLE ====================
CREATE TABLE IF NOT EXISTS `activity_logs` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `user_id` INT,
  `action` VARCHAR(100) NOT NULL,
  `module` VARCHAR(50),
  `record_id` INT,
  `old_value` LONGTEXT,
  `new_value` LONGTEXT,
  `ip_address` VARCHAR(45),
  `user_agent` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  INDEX `idx_user` (`user_id`),
  INDEX `idx_action` (`action`),
  INDEX `idx_date` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==================== LOGIN HISTORY TABLE ====================
CREATE TABLE IF NOT EXISTS `login_history` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `user_id` INT,
  `login_time` DATETIME NOT NULL,
  `logout_time` DATETIME,
  `ip_address` VARCHAR(45),
  `user_agent` TEXT,
  `status` ENUM('Success', 'Failed') DEFAULT 'Success',
  `failure_reason` VARCHAR(255),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  INDEX `idx_user` (`user_id`),
  INDEX `idx_login_time` (`login_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==================== NOTIFICATIONS TABLE ====================
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `message` LONGTEXT NOT NULL,
  `notification_type` ENUM('Fee', 'Attendance', 'Marks', 'Announcement', 'System') DEFAULT 'System',
  `related_id` INT,
  `is_read` TINYINT(1) DEFAULT 0,
  `read_at` DATETIME,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  INDEX `idx_user` (`user_id`),
  INDEX `idx_read` (`is_read`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==================== PASSWORD RESET TABLE ====================
CREATE TABLE IF NOT EXISTS `password_resets` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `token` VARCHAR(255) UNIQUE NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `used` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  INDEX `idx_token` (`token`),
  INDEX `idx_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==================== EMAIL VERIFICATION TABLE ====================
CREATE TABLE IF NOT EXISTS `email_verifications` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `token` VARCHAR(255) UNIQUE NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `verified` TINYINT(1) DEFAULT 0,
  `verified_at` DATETIME,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  INDEX `idx_token` (`token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==================== INSERT DEFAULT SETTINGS ====================
INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('school_name', 'Modern School Management'),
('school_logo', ''),
('school_address', '123 Education Street, City, State 12345'),
('school_phone', '+1-800-SCHOOL-1'),
('school_email', 'info@school.com'),
('school_website', 'https://www.school.com'),
('footer_text', '© 2024 Modern School Management. All Rights Reserved.'),
('theme_color', '#007bff'),
('theme_mode', 'light'),
('items_per_page', '10'),
('enable_student_login', '1'),
('enable_email_verification', '1'),
('enable_two_factor', '0'),
('enable_recaptcha', '1'),
('recaptcha_site_key', ''),
('recaptcha_secret_key', ''),
('smtp_host', 'smtp.gmail.com'),
('smtp_port', '587'),
('smtp_username', ''),
('smtp_password', ''),
('smtp_from_email', 'noreply@school.com'),
('smtp_from_name', 'School Management System'),
('razorpay_key_id', ''),
('razorpay_key_secret', ''),
('stripe_public_key', ''),
('stripe_secret_key', ''),
('paypal_client_id', ''),
('paypal_secret', ''),
('default_grading_system', 'A-F'),
('gst_percentage', '18'),
('currency_symbol', '₹'),
('currency_code', 'INR'),
('max_login_attempts', '5'),
('lockout_duration', '30');

-- ==================== INSERT DEFAULT ADMIN USER ====================
INSERT INTO `users` (`username`, `email`, `password`, `full_name`, `phone`, `role`, `is_active`, `email_verified`) VALUES
('admin', 'admin@school.com', '$2y$10$YIjlrDfl2GltVQVol6/l.OPST9/PgBkqquzi.Ee22gSvzFQVH1jFm', 'Administrator', '+1-800-ADMIN-1', 'admin', 1, 1);
-- Password: Admin@123

-- ==================== INSERT EXAM TYPES ====================
INSERT INTO `exam_types` (`exam_name`, `exam_code`) VALUES
('Term 1', 'TERM1'),
('Half Yearly', 'HALF'),
('Term 2', 'TERM2'),
('Annual', 'ANNUAL'),
('Unit Test', 'UNIT'),
('Quiz', 'QUIZ');

SET FOREIGN_KEY_CHECKS=1;
