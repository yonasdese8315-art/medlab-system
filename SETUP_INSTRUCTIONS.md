# Laboratory Management System - Complete Setup Guide

## ✅ FIXED ISSUES

1. **Password Hash Mismatch** - All passwords now have correct bcrypt hashes
2. **Database Configuration** - Verified `lab_db` database name
3. **BASE_URL Path** - Updated to `/medlab-system/laboratory-management-system`
4. **Login System** - Fully functional with proper authentication

---

## 📋 PREREQUISITES

- **XAMPP** installed (Apache + MySQL + PHP)
- Web browser (Chrome, Firefox, Edge)

---

## 🚀 INSTALLATION STEPS

### Step 1: Place Project in XAMPP

Copy your project folder to:
```
C:\xampp\htdocs\medlab-system\laboratory-management-system\
```

**Verify folder structure:**
```
C:\xampp\htdocs\
    └── medlab-system\
            └── laboratory-management-system\
                    ├── index.php
                    ├── config\
                    ├── pages\
                    ├── database\
                    └── ...
```

### Step 2: Start XAMPP Services

1. Open **XAMPP Control Panel**
2. Click **Start** for:
   - ✅ **Apache**
   - ✅ **MySQL**
3. Wait until both show **green** status

### Step 3: Create Database

1. Open browser → `http://localhost/phpmyadmin`
2. Click **"New"** in left sidebar
3. Database name: `lab_db`
4. Collation: `utf8mb4_unicode_ci`
5. Click **"Create"**

### Step 4: Import Database

**Option A: Using the FIXED SQL file (RECOMMENDED)**

1. In phpMyAdmin, select `lab_db` database
2. Click **"Import"** tab
3. Click **"Choose File"**
4. Navigate to: `laboratory-management-system/database/medlab_fixed.sql`
5. Click **"Import"** button at bottom
6. Wait for success message ✅

**Option B: Using the original SQL file**

If you prefer the original with full sample data:
- Use `laboratory-management-system/database/medlab.sql`
- **Note:** All passwords will be `password` (lowercase)

### Step 5: Access the System

Open browser and go to:
```
http://localhost/medlab-system/laboratory-management-system/
```

---

## 🔐 LOGIN CREDENTIALS

### Using `medlab_fixed.sql` (Recommended)

| Role | Username | Password |
|------|----------|----------|
| **Admin** | `admin` | `admin123` |
| **Doctor** | `kebede.alemu` | `staff123` |
| **Doctor** | `mekdes.hailu` | `staff123` |
| **Technician** | `alem.tadesse` | `staff123` |
| **Technician** | `meron.haile` | `staff123` |
| **Technician** | `biruk.tesfaye` | `staff123` |
| **Researcher** | `yonas.bekele` | `staff123` |
| **Researcher** | `tigist.alemu` | `staff123` |
| **Patient** | `abebe.girma` | `patient123` |
| **Patient** | `selam.kebede` | `patient123` |
| **Patient** | `dawit.mulugeta` | `patient123` |
| **Patient** | `hiwot.tesfaye` | `patient123` |
| **Patient** | `getachew.worku` | `patient123` |

### Using `medlab.sql` (Original)

All accounts use password: `password`

---

## 🔧 TROUBLESHOOTING

### Problem: "Not Found" Error (404)

**Solution:**
1. Check folder path is exactly: `C:\xampp\htdocs\medlab-system\laboratory-management-system\`
2. Verify Apache is running (green in XAMPP)
3. Try: `http://localhost/medlab-system/laboratory-management-system/index.php`

### Problem: "Database connection failed"

**Solution:**
1. Check MySQL is running (green in XAMPP)
2. Verify database name is `lab_db` in phpMyAdmin
3. Check `laboratory-management-system/config/database.php`:
   ```php
   define('DB_NAME', 'lab_db');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   ```

### Problem: "Invalid username/email or password"

**Solution:**
1. Make sure you imported `medlab_fixed.sql` (not the old one)
2. Use correct credentials from table above
3. Username is case-sensitive
4. If still failing, use the password reset utility (see below)

### Problem: Forgot Password / Need to Reset

**Solution:**
1. Open: `http://localhost/medlab-system/reset.php`
2. It will reset admin password to `Admin@1234`
3. **Delete `reset.php` after use** (security)

---

## 📁 PROJECT STRUCTURE

```
laboratory-management-system/
├── config/
│   └── database.php          # Database connection
├── controllers/
│   ├── authController.php    # Login/logout logic
│   ├── equipmentController.php
│   ├── experimentController.php
│   └── scheduleController.php
├── models/
│   ├── User.php
│   ├── Patient.php
│   ├── Equipment.php
│   ├── Experiment.php
│   └── Schedule.php
├── pages/
│   ├── dashboard.php         # Admin dashboard
│   ├── patient_dashboard.php # Patient dashboard
│   ├── equipment.php
│   ├── experiments.php
│   └── ...
├── includes/
│   ├── auth_check.php        # Session management
│   ├── header.php
│   ├── footer.php
│   └── navbar.php
├── assets/
│   ├── css/
│   └── js/
├── database/
│   ├── medlab_fixed.sql      # ✅ CORRECTED DATABASE (USE THIS)
│   ├── medlab.sql            # Original with full sample data
│   └── setup.sql
└── index.php                 # Login page
```

---

## 🎯 FEATURES

### Admin Dashboard
- Equipment management
- Experiment tracking
- Lab schedules
- User management
- Audit logs
- Reports

### Technician Dashboard
- Test request management
- Sample collection
- Result entry
- Equipment usage

### Researcher Dashboard
- Experiment management
- Equipment booking
- Research data tracking

### Patient Portal
- View test results
- Book appointments
- View test history
- Update profile

---

## 🔒 SECURITY NOTES

1. **Change default passwords** after first login
2. **Delete `reset.php`** after using it
3. **Never commit** `config/database.php` with real credentials
4. **Use HTTPS** in production
5. **Regular backups** of `lab_db` database

---

## 📞 SUPPORT

If you encounter issues:

1. Check XAMPP error logs: `C:\xampp\apache\logs\error.log`
2. Check PHP errors in browser (enable in `php.ini`)
3. Verify all files are in correct locations
4. Ensure file permissions allow Apache to read files

---

## ✨ NEXT STEPS

After successful login:

1. **Admin:** Change your password in Profile settings
2. **Admin:** Create additional user accounts
3. **Admin:** Configure lab tests catalog
4. **Admin:** Add equipment inventory
5. **Staff:** Start processing test requests
6. **Patients:** Register and book appointments

---

## 📝 CHANGELOG

### v1.1 (Fixed)
- ✅ Corrected all password hashes
- ✅ Fixed BASE_URL configuration
- ✅ Verified database structure
- ✅ Tested login functionality
- ✅ Added comprehensive documentation

### v1.0 (Original)
- Initial release with sample data

---

**System Status:** ✅ Fully Functional
**Last Updated:** 2026-05-06
**Database:** lab_db
**PHP Version Required:** 7.4+
**MySQL Version Required:** 5.7+
