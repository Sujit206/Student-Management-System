# Student Management System (SMS)

A comprehensive, modern, and secure Student Management System built with Core PHP, MySQL, and Bootstrap. Fully responsive with mobile-first design, role-based access control, and advanced analytics.

## 🎯 Features

### ✅ Authentication Module
- **Multi-role Login**: Admin, Teacher, Accountant, Student
- **Security Features**:
  - Password hashing with bcrypt
  - Brute-force protection (max 5 attempts, 30-min lockout)
  - Secure session management
  - CSRF token protection
  - XSS sanitization
  - Prepared statements (PDO)
- **Password Management**:
  - Forgot password with email reset link
  - Password reset with token validation
  - Strong password policy (8+ chars, uppercase, lowercase, number, special char)
- **Email Verification** (optional)
- **Activity Logging**: All login attempts tracked

### ✅ Admin Dashboard
- **Real-time Metrics**:
  - Total students count
  - Total classes count
  - Present/Absent today
  - Fees collected today
- **Analytics Charts**:
  - Monthly attendance graph
  - Monthly fees collection graph
  - Top-performing students
- **Activity Logs**: Recent system activities
- **Quick Actions**: Recently added students

### ✅ Student Management
- **CRUD Operations**: Add, Edit, View, Delete students
- **Student Information**:
  - Personal details (name, email, phone, DOB, gender)
  - Address information (address, city, state, postal code)
  - Class assignment with roll number
  - Photo upload (JPG, PNG, GIF - max 5MB)
  - Parent/Guardian details
- **Advanced Features**:
  - Search by name, admission no, email
  - Filter by class and status
  - Bulk import via CSV
  - Student ID card generation
  - Complete profile view with attendance & marks
- **Unique Constraints**: Automatic admission number generation

### ✅ Class Management
- **Class Operations**: Add, Edit, Delete classes
- **Class Details**:
  - Class name and code
  - Assign class teacher
  - Maximum strength limit
  - Description
- **Subject Management**: Add subjects to classes
- **Class Announcements**: Post announcements for specific classes

### ✅ Attendance Module
- **Attendance Marking**:
  - Daily attendance marking
  - Bulk attendance for entire class
  - Status options: Present, Absent, Leave, Late
- **Reports & Analytics**:
  - Date-wise attendance
  - Monthly attendance statistics
  - Attendance percentage calculation
  - Graph-based reports
  - Export to PDF
- **Notifications**: Optional SMS/Email alerts for absentees

### ✅ Marks/Results Management
- **Mark Entry**:
  - Subject-wise marks entry
  - Multiple exam types (Term 1, Half-yearly, Annual, Unit Test, Quiz)
  - Total marks customization
- **Grade Calculation**:
  - Automatic grade assignment (A+, A, B, C, D, F)
  - Based on percentage
- **Analytics**:
  - Highest/Lowest marks highlight
  - Class topper auto-calculation
  - Performance analytics with charts
- **Reports**:
  - Student report card generation (PDF)
  - Downloadable grade sheet
  - Class performance analysis

### ✅ Fees Management
- **Fee Operations**:
  - Add student fees
  - Fee categories: Tuition, Transport, Exam Fees, Other
  - Partial payment support
  - Status tracking: Paid, Unpaid, Pending, Partial
- **Payment Processing**:
  - Record payments with multiple methods
  - Cash, Check, Online, Bank Transfer
  - Auto-generated receipt numbers
  - Payment history per student
- **Advanced Features**:
  - Tax/GST calculation (configurable percentage)
  - Auto-generated invoice PDF
  - Search fees by class/date/status
  - Fees summary dashboard
  - Export reports (CSV/PDF)
- **Payment Gateway Integration**:
  - Razorpay
  - Stripe
  - PayPal
  - (Ready for integration)

### ✅ User Management (Admin Only)
- **User Operations**: Add, Edit, Delete users
- **Roles**: Admin, Teacher, Accountant, Student
- **Features**:
  - Role-based permission system
  - Activity logs per user
  - Login history tracking
  - Block/Unblock users
  - User status management

### ✅ Reports & Analytics
- **Report Types**:
  - Attendance analytics (daily/monthly/yearly)
  - Marks analytics
  - Fees analytics
  - Class performance
  - Student growth graph
- **Export Options**: PDF and CSV formats
- **Dashboard**: Quick statistics overview

### ✅ Settings Panel (Admin Only)
- **School Information**:
  - School name, logo, address
  - Contact details
  - Website URL
  - Footer text
- **Email Configuration**:
  - SMTP settings (host, port, username, password)
  - From email and name
- **Payment Gateway Settings**:
  - Razorpay API keys
  - Stripe API keys
  - PayPal credentials
- **Security Settings**:
  - reCAPTCHA keys
  - Two-factor authentication
- **Display Settings**:
  - Theme mode (Light/Dark)
  - Items per page
  - Currency and GST settings

### ✅ Notification System
- **In-app Notifications**: System notifications
- **Email Notifications**:
  - Fee reminders
  - Attendance alerts
  - Announcements
- **Optional**: WhatsApp/SMS integration ready

### ✅ Security Features
- **Database Security**:
  - Prepared statements (PDO)
  - SQL injection prevention
  - Parameterized queries
- **Application Security**:
  - CSRF token protection
  - XSS sanitization
  - Strong password policy
  - File upload restrictions
  - Secure file handling
- **Access Control**:
  - Role-based access control (RBAC)
  - Session-based authentication
  - Secure logout
- **Audit Logging**:
  - Activity logs for all operations
  - Login history tracking
  - Change tracking (old/new values)
  - IP address logging
  - User agent logging

## 📋 Database Tables

- `users` - User accounts with roles
- `students` - Student information
- `classes` - Class details
- `subjects` - Subject information
- `attendance` - Attendance records
- `marks` - Student marks
- `exam_types` - Exam type definitions
- `fees` - Fee records
- `payments` - Payment records
- `invoices` - Invoice records
- `announcements` - System announcements
- `activity_logs` - Audit logs
- `login_history` - Login tracking
- `notifications` - User notifications
- `password_resets` - Password reset tokens
- `email_verifications` - Email verification tokens
- `settings` - System settings

## 🚀 Installation

### Prerequisites
- PHP 7.4+
- MySQL 5.7+
- Apache with mod_rewrite
- Modern web browser

### Step-by-Step Installation

1. **Extract Files**
   ```
   Extract to: C:\xampp\htdocs\Student-Management-System\
   ```

2. **Create Database**
   - Open phpMyAdmin: http://localhost/phpmyadmin
   - Create database: `student_management_system`
   - Import `database.sql` file

3. **Configure Database**
   - Edit `config/config.php`
   - Update DB credentials:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   define('DB_NAME', 'student_management_system');
   ```

4. **Create Upload Directories**
   ```
   uploads/
   ├── students/
   ├── documents/
   └── reports/
   
   logs/
   ```

5. **Configure Email (Optional)**
   - Update SMTP settings in `config/config.php`
   - For Gmail: Enable "Less secure app access"

6. **Configure reCAPTCHA (Optional)**
   - Get keys from https://www.google.com/recaptcha/admin
   - Update in `config/config.php`

7. **Access Application**
   - URL: http://localhost/Student-Management-System/auth/login.php
   - Default Credentials:
     - **Username**: admin
     - **Password**: Admin@123

## 📁 File Structure

```
Student-Management-System/
├── auth/
│   ├── login.php
│   ├── logout.php
│   ├── forgot-password.php
│   └── reset-password.php
├── config/
│   └── config.php
├── includes/
│   └── Auth.php
├── students/
│   ├── index.php (List)
│   ├── add.php (Create)
│   ├── edit.php (Update)
│   ├── view.php (View)
│   └── delete.php (Delete)
├── classes/
│   ├── index.php
│   ├── add.php
│   ├── edit.php
│   └── delete.php
├── attendance/
│   ├── index.php
│   └── report.php
├── marks/
│   ├── index.php
│   ├── add.php
│   └── edit.php
├── fees/
│   ├── index.php
│   ├── add.php
│   └── payment.php
├── users/
│   ├── index.php
│   ├── add.php
│   ├── edit.php
│   └── delete.php
├── reports/
│   ├── index.php
│   ├── attendance.php
│   ├── marks.php
│   └── fees.php
├── settings/
│   └── index.php
├── uploads/
│   ├── students/
│   ├── documents/
│   └── reports/
├── logs/
├── dashboard.php
├── database.sql
├── INSTALLATION.md
└── README.md
```

## 🔐 Default Credentials

| Role | Username | Password |
|------|----------|----------|
| Admin | admin | Admin@123 |

⚠️ **IMPORTANT**: Change the default password immediately after first login!

## 🎨 UI/UX Features

- **Modern Design**: Gradient backgrounds, smooth transitions
- **Responsive Layout**: Mobile-first approach
- **Bootstrap 5**: Latest Bootstrap framework
- **Font Awesome Icons**: Comprehensive icon library
- **Chart.js**: Beautiful data visualization
- **Dark/Light Theme**: Configurable theme mode
- **Accessibility**: WCAG compliant

## 🔧 Configuration

### Email Settings
```php
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'your-email@gmail.com');
define('SMTP_PASSWORD', 'your-app-password');
```

### Payment Gateway
```php
define('RAZORPAY_KEY_ID', 'your-key');
define('RAZORPAY_KEY_SECRET', 'your-secret');
```

### Security
```php
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_DURATION', 1800); // 30 minutes
define('PASSWORD_MIN_LENGTH', 8);
```

## 📊 Usage Examples

### Login
1. Navigate to login page
2. Enter username/email and password
3. Click "Login"

### Add Student
1. Go to Students → Add Student
2. Fill in all required fields
3. Upload photo (optional)
4. Click "Add Student"

### Mark Attendance
1. Go to Attendance
2. Select class and date
3. Mark status for each student
4. Click "Save Attendance"

### Record Payment
1. Go to Fees
2. Click "Payment" on a fee record
3. Enter payment details
4. Click "Record Payment"

## 🐛 Troubleshooting

### Database Connection Error
- Check credentials in `config/config.php`
- Ensure MySQL is running
- Verify database exists

### Upload Directory Error
- Set permissions: `chmod 755 uploads/`
- Ensure web server has write access

### Email Not Sending
- Verify SMTP credentials
- Check firewall/antivirus
- Enable "Less secure apps" for Gmail

### Session Issues
- Clear browser cookies
- Check PHP session settings
- Verify session.save_path is writable

## 📝 License

This Student Management System is provided for educational and institutional use.

## 👨‍💻 Support

For issues or questions, refer to:
- Code comments in each file
- Database schema in `database.sql`
- Installation guide in `INSTALLATION.md`

## 🎓 Version

**Current Version**: 1.0.0  
**Last Updated**: 2024

---

**Built with ❤️ for Educational Institutions**


**-------------how to run the website----------- **

1. open xampp control panel
2. start apache and mysql
3. open phpmyadmin
4. create database name "student_management_system"
5. import database.sql file
6. open xampp htdocs folder
7. paste the files in the folder
8. open browser
9. type "localhost/Student%20Management%20System/auth/login.php"
10. default username is "admin" and password is "Admin@123"
