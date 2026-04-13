# Autoankauf Website - Testing Guide

## Project Cleanup Summary

✅ **Deleted unnecessary files:**
- test.html
- test_connection.php
- connection_local.php
- TESTING_SETUP.md
- database_setup.sql (old version)

✅ **Removed all comments from:**
- All PHP files
- .htaccess file

## Current Project Files

### Core Files:
- **index.html** - Homepage with car selling form
- **about.html** - About page
- **404.html** - Error page
- **login.php** - Admin login page
- **login_action.php** - Login processing
- **admin_dashboard.php** - Admin control panel
- **logout.php** - Logout handler
- **send.php** - Form submission handler
- **connection.php** - Database connection
- **create_admin.php** - Admin account creator

### API Files:
- **get_request_details.php** - Get request details (AJAX)
- **delete_request.php** - Delete request (AJAX)
- **get_location.php** - Get user location by IP

### Admin Tools:
- **top_admin_control.php** - Super admin panel (user: abed)

### Configuration:
- **.htaccess** - Apache configuration
- **robots.txt** - SEO configuration
- **sitemap.xml** - SEO sitemap

---

## How to Test the Website

### Option 1: Using XAMPP (Recommended)

#### Step 1: Install XAMPP
1. Download from: https://www.apachefriends.org/
2. Install to `C:\xampp`
3. Start XAMPP Control Panel

#### Step 2: Start MySQL
1. Click **Start** next to MySQL in XAMPP
2. Wait for it to turn green

#### Step 3: Import Database
1. Open: http://localhost/phpmyadmin
2. Click **Import**
3. Choose file: `setup_database.sql`
4. Click **Go**

#### Step 4: Create Admin Account
1. Open in browser: http://localhost:8000/create_admin.php
2. Default credentials created:
   - Username: `admin`
   - Password: `admin123`
3. **Delete create_admin.php after running it**

#### Step 5: Test the Website
- **Homepage**: http://localhost:8000/index.html
- **Login**: http://localhost:8000/login.php
- **Dashboard**: http://localhost:8000/admin_dashboard.php

---

### Option 2: Using SQLite (Alternative)

If you don't want to install MySQL, the project currently uses MySQL. You would need to convert it to SQLite or use MySQL.

---

## Testing Checklist

### Frontend Tests:
- [ ] Homepage loads correctly
- [ ] Form accepts all fields
- [ ] Form validation works
- [ ] Images can be uploaded
- [ ] Location detection works
- [ ] Responsive design on mobile

### Backend Tests:
- [ ] Form submission creates database entry
- [ ] Admin login works
- [ ] Dashboard displays requests
- [ ] View details modal works
- [ ] Delete request works
- [ ] Logout works

### Admin Panel Tests:
- [ ] Login with: admin / admin123
- [ ] View all customer requests
- [ ] Open request details
- [ ] Delete old requests
- [ ] Access top admin panel (if user is 'abed')

---

## Database Configuration

### Current Settings (Local):
```php
$host = "localhost";
$username = "root";
$password = "";
$database = "autoankauf_db";
```

### For Remote Deployment:
Edit `connection.php` and update with your remote database credentials.

---

## Troubleshooting

### Error: "Unknown database 'autoankauf_db'"
**Solution:** Import `setup_database.sql` in phpMyAdmin

### Error: "Connection failed"
**Solution:** Start MySQL in XAMPP Control Panel

### Port 8000 is in use
**Solution:** Use a different port:
```bash
php -S localhost:8080
```

### Images not uploading
**Solution:** Check if `uploads/` folder exists and is writable:
```bash
mkdir uploads
chmod 777 uploads
```

---

## Security Notes

**Before deploying to production:**
1. Delete `create_admin.php`
2. Change admin passwords
3. Update database credentials
4. Enable HTTPS
5. Review .htaccess security headers

---

## Contact Information

For support: +49 30 1234567
Email: 32230379@students.liu.edu.lb

---

**Server is currently running on: http://localhost:8000**
