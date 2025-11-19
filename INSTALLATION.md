# Student Management System - Installation Guide

## System Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache Web Server (with mod_rewrite enabled)
- Modern web browser (Chrome, Firefox, Safari, Edge)

## Installation Steps

### Step 1: Download and Extract Files

1. Download the Student Management System files
2. Extract to your web server directory:
   - **XAMPP**: `C:\xampp\htdocs\Student-Management-System\`
   - **WAMP**: `C:\wamp64\www\Student-Management-System\`
   - **Linux**: `/var/www/html/Student-Management-System/`

### Step 2: Create Database

1. Open phpMyAdmin:
   - XAMPP: http://localhost/phpmyadmin
   - WAMP: http://localhost/phpmyadmin

2. Create a new database:
   - Database name: `student_management_system`
   - Collation: `utf8mb4_unicode_ci`

3. Import the SQL file:
   - Select the database
   - Go to "Import" tab
   - Choose `database.sql` file
   - Click "Import"

### Step 3: Configure Database Connection

1. Open `config/config.php`
2. Update database credentials:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   define('DB_NAME', 'student_management_system');
   ```

3. Update application URL:
   ```php
   define('APP_URL', 'http://localhost/Student-Management-System');
   ```

### Step 4: Create Upload Directories

Create the following directories in the project root:

```
uploads/
├── students/
├── documents/
└── reports/

logs/
```

Set permissions to 755 (writable by web server).

### Step 5: Configure Email (Optional)

For email functionality, update SMTP settings in `config/config.php`:

```php
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'your-email@gmail.com');
define('SMTP_PASSWORD', 'your-app-password');
define('SMTP_FROM_EMAIL', 'noreply@school.com');
define('SMTP_FROM_NAME', 'School Management System');
```

### Step 6: Configure reCAPTCHA (Optional)

1. Go to https://www.google.com/recaptcha/admin
2. Create a new site
3. Update in `config/config.php`:
   ```php
   define('RECAPTCHA_SITE_KEY', 'your-site-key');
   define('RECAPTCHA_SECRET_KEY', 'your-secret-key');
   define('ENABLE_RECAPTCHA', true);
   ```

### Step 7: Access the Application

1. Open your browser
2. Navigate to: `http://localhost/Student-Management-System/auth/login.php`
3. Login with default credentials:
   - **Username**: admin
   - **Password**: Admin@123

## Default Credentials

| Role | Username | Password |
|------|----------|----------|
| Admin | admin | Admin@123 |

**⚠️ Important**: Change the default password immediately after first login!

## File Structure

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
│   ├── index.php
│   ├── add.php
│   ├── edit.php
│   ├── view.php
│   └── delete.php
├── classes/
│   ├── index.php
│   ├── add.php
│   ├── edit.php
│   └── delete.php
├── attendance/
│   ├── index.php
│   ├── mark.php
│   └── report.php
├── marks/
│   ├── index.php
│   ├── add.php
│   ├── edit.php
│   └── report.php
├── fees/
│   ├── index.php
│   ├── add.php
│   ├── payment.php
│   └── invoice.php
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
└── INSTALLATION.md
```

## Features

### Authentication
- ✅ Admin, Teacher, Accountant, Student login
- ✅ Password hashing with bcrypt
- ✅ Forgot password functionality
- ✅ Email verification
- ✅ Brute-force protection
- ✅ Session management
- ✅ Activity logging

### Student Management
- ✅ Add/Edit/Delete students
- ✅ Student profile with photo
- ✅ Parent/Guardian information
- ✅ Search and filter
- ✅ Bulk import via CSV
- ✅ Student ID card generation

### Class Management
- ✅ Add/Edit/Delete classes
- ✅ Assign class teachers
- ✅ Subject management
- ✅ Class announcements

### Attendance
- ✅ Daily attendance marking
- ✅ Bulk attendance
- ✅ Attendance reports
- ✅ Monthly statistics
- ✅ Export to PDF

### Marks/Results
- ✅ Subject-wise marks entry
- ✅ Exam type management
- ✅ Grade calculation
- ✅ Report card generation
- ✅ Performance analytics

### Fees Management
- ✅ Fee categories (Tuition, Transport, Exam)
- ✅ Partial payment support
- ✅ Payment history
- ✅ Invoice generation
- ✅ Payment gateway integration (Razorpay, Stripe, PayPal)
- ✅ Tax/GST calculation
- ✅ Export reports

### User Management
- ✅ Add/Edit/Delete users
- ✅ Role-based permissions
- ✅ Activity logs
- ✅ Login history
- ✅ Block/Unblock users

### Reports & Analytics
- ✅ Attendance analytics
- ✅ Marks analytics
- ✅ Fees analytics
- ✅ Class performance
- ✅ Student growth graphs
- ✅ Export to PDF/CSV

### Settings
- ✅ School information
- ✅ Email configuration
- ✅ Payment gateway settings
- ✅ Theme customization
- ✅ Grading system

## Security Features

- ✅ Prepared statements (PDO)
- ✅ CSRF protection
- ✅ XSS sanitization
- ✅ Strong password policy
- ✅ File upload restrictions
- ✅ Activity audit logs
- ✅ Secure session handling
- ✅ Role-based access control
- ✅ Brute-force protection
- ✅ SQL injection prevention

## Troubleshooting

### Database Connection Error
- Check database credentials in `config/config.php`
- Ensure MySQL server is running
- Verify database name is correct

### Upload Directory Permission Error
- Set permissions: `chmod 755 uploads/` and `logs/`
- On Windows, ensure IIS_IUSRS has write permissions

### Email Not Sending
- Verify SMTP credentials in `config/config.php`
- Check firewall/antivirus blocking SMTP port
- Enable "Less secure app access" for Gmail

### Session Issues
- Clear browser cookies
- Check PHP session.save_path is writable
- Verify session timeout settings

## Support & Documentation

For detailed documentation and support, please refer to:
- Code comments in each file
- Database schema in `database.sql`
- API documentation in code

## License

This Student Management System is provided as-is for educational and institutional use.

## Version

Current Version: 1.0.0
Last Updated: 2024

---

**Happy Learning! 🎓**
