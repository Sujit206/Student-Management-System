# Quick Start Guide - Student Management System

## ⚡ 5-Minute Setup

### 1. Database Setup
```sql
-- Open phpMyAdmin: http://localhost/phpmyadmin
-- Create database: student_management_system
-- Import: database.sql
```

### 2. Configuration
Edit `config/config.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'student_management_system');
define('APP_URL', 'http://localhost/Student-Management-System');
```

### 3. Create Directories
```
uploads/students/
uploads/documents/
uploads/reports/
logs/
```

### 4. Access Application
- URL: `http://localhost/Student-Management-System/auth/login.php`
- Username: `admin`
- Password: `Admin@123`

---

## 📱 Main Features Quick Access

| Feature | URL | Description |
|---------|-----|-------------|
| Dashboard | `/dashboard.php` | Overview & analytics |
| Students | `/students/index.php` | Manage students |
| Classes | `/classes/index.php` | Manage classes |
| Attendance | `/attendance/index.php` | Mark attendance |
| Marks | `/marks/index.php` | Manage marks |
| Fees | `/fees/index.php` | Manage fees |
| Users | `/users/index.php` | Manage staff (Admin only) |
| Reports | `/reports/index.php` | View reports |
| Settings | `/settings/index.php` | Configure system (Admin only) |

---

## 🔑 Default Login Credentials

```
Username: admin
Password: Admin@123
```

⚠️ **Change password immediately after login!**

---

## 📋 Common Tasks

### Add a New Student
1. Click **Students** → **Add Student**
2. Fill in personal information
3. Upload photo (optional)
4. Select class
5. Add parent details
6. Click **Add Student**

### Mark Attendance
1. Click **Attendance**
2. Select class and date
3. Mark status for each student
4. Click **Save Attendance**

### Add Marks
1. Click **Marks** → **Add Marks**
2. Select exam, class, subject, student
3. Enter marks obtained
4. Click **Add Marks**

### Record Payment
1. Click **Fees**
2. Find fee record
3. Click **Payment**
4. Enter payment details
5. Click **Record Payment**

### Create Class
1. Click **Classes** → **Add Class**
2. Enter class name and code
3. Assign class teacher
4. Set max strength
5. Click **Add Class**

### Add User (Admin Only)
1. Click **Users** → **Add User**
2. Enter username, email, name
3. Select role (Teacher/Accountant/Admin)
4. Set password
5. Click **Add User**

---

## 🔐 Security Checklist

- [ ] Change default admin password
- [ ] Configure SMTP for email notifications
- [ ] Set up reCAPTCHA (optional)
- [ ] Configure payment gateway keys (if using)
- [ ] Set proper file permissions (755 for uploads)
- [ ] Regular database backups
- [ ] Monitor activity logs

---

## 🆘 Troubleshooting

### Can't Login?
- Check database connection in `config/config.php`
- Verify database is imported
- Clear browser cookies

### Upload Not Working?
- Check `uploads/` directory permissions
- Ensure directory exists and is writable
- Check file size limits

### Email Not Sending?
- Configure SMTP in `config/config.php`
- Check SMTP credentials
- For Gmail, enable "Less secure app access"

### Page Not Found?
- Check `.htaccess` file exists
- Verify Apache mod_rewrite is enabled
- Check file paths are correct

---

## 📞 Support Resources

- **Installation Guide**: `INSTALLATION.md`
- **Full Documentation**: `README.md`
- **Database Schema**: `database.sql`
- **Code Comments**: Check individual PHP files

---

## 🎯 Next Steps

1. ✅ Complete setup
2. ✅ Change admin password
3. ✅ Add classes
4. ✅ Add students
5. ✅ Configure email (optional)
6. ✅ Set up payment gateway (optional)
7. ✅ Start using the system!

---

**Happy Learning! 🎓**
