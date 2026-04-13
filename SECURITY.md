# Security Documentation - Autoankauf Website

## ✅ Security Measures Implemented

### 1. **File Protection (.htaccess)**
- Protected sensitive PHP files (connection.php, create_admin.php, setup_database.sql)
- Blocked access to configuration files (.sql, .md files except robots.txt)
- Blocked hidden files and directories
- Added comprehensive security headers

### 2. **Authentication & Session Security**
- **Rate Limiting**: Login attempts limited to 5 tries per 5 minutes
- **Session Timeout**: Automatic logout after 2 hours of inactivity
- **Session Fixation Prevention**: Session ID regenerated on login
- **Session Hijacking Prevention**: IP address verification for active sessions
- **Password Hashing**: All passwords stored using bcrypt (PASSWORD_BCRYPT)

### 3. **Rate Limiting**
- **Login Attempts**: Max 5 attempts per 5 minutes per IP
- **Form Submissions**: Max 3 submissions per minute per IP
- Rate limits stored in session for each action type

### 4. **Security Headers**
- `X-Frame-Options: SAMEORIGIN` - Prevents clickjacking
- `X-Content-Type-Options: nosniff` - Prevents MIME sniffing
- `X-XSS-Protection: 1; mode=block` - XSS protection
- `Referrer-Policy: strict-origin-when-cross-origin` - Referrer control
- `Strict-Transport-Security` - Force HTTPS
- `Content-Security-Policy` - Restrict resource loading

### 5. **Input Validation & Sanitization**
- All user inputs sanitized using `htmlspecialchars()` and `strip_tags()`
- Prepared statements used for all database queries (prevents SQL injection)
- Email validation using `filter_var()`
- Numeric inputs validated with `intval()` and `is_numeric()`

### 6. **File Upload Security**
- Only allowed image types: JPEG, JPG, PNG, GIF
- Maximum file size: 5MB per file
- Unique filenames generated with `uniqid()` and timestamp
- Files stored in protected `/uploads/` directory
- Path validation to prevent directory traversal

### 7. **Admin Access Control**
- All admin pages require authentication via `requireAdmin()`
- Unauthorized access redirects to login page
- Top-level admin controls restricted to specific user
- AJAX endpoints validate admin status

### 8. **Database Security**
- All queries use prepared statements (mysqli_prepare)
- No direct query concatenation
- Database credentials stored in separate connection.php (blocked by .htaccess)

## 🔒 Security Functions (security.php)

### Available Functions:
```php
generateCSRFToken()           // Generate CSRF token for forms
validateCSRFToken($token)     // Validate CSRF token
checkRateLimit($action, $max, $time) // Rate limiting
sanitizeInput($data)          // Sanitize user input
validateEmail($email)         // Validate email format
isAdmin()                     // Check if user is admin
requireAdmin()               // Require admin or redirect
addSecurityHeaders()         // Add security headers
```

## 🚫 Removed Vulnerabilities

### ✅ Removed: create_admin.php
**Why removed**: This file had hardcoded credentials and allowed anyone to create/reset admin passwords without authentication.

**What was vulnerable**:
- Publicly accessible admin creation
- Hardcoded weak password ("admin123")
- No authentication required
- Credentials displayed in plain text

## 📋 Security Checklist

- [x] Deleted vulnerable admin creation file
- [x] Protected sensitive files via .htaccess
- [x] Implemented rate limiting
- [x] Added session security (timeout, IP verification, fixation prevention)
- [x] Password hashing with bcrypt
- [x] Input sanitization and validation
- [x] SQL injection prevention (prepared statements)
- [x] XSS prevention
- [x] Security headers configured
- [x] File upload restrictions
- [x] Admin access controls
- [x] Search engine blocking for admin pages (robots.txt)

## 🔐 Best Practices Followed

1. **Defense in Depth**: Multiple layers of security
2. **Least Privilege**: Admin access only where needed
3. **Fail Secure**: Default deny for authentication
4. **Secure by Default**: All new code includes security checks
5. **Input Validation**: Never trust user input
6. **Output Encoding**: Prevent XSS attacks

## ⚠️ Security Recommendations

### For Production:
1. **Use HTTPS only** - Enforce SSL/TLS
2. **Regular Updates** - Keep PHP and libraries updated
3. **Backup Database** - Regular automated backups
4. **Monitor Logs** - Check for suspicious activity
5. **Strong Passwords** - Enforce password complexity
6. **Two-Factor Authentication** - Add 2FA for admin login
7. **Web Application Firewall** - Consider using Cloudflare or similar
8. **Database User Permissions** - Use limited DB user (not root)

### Environment Variables:
Move sensitive credentials to environment variables instead of hardcoding:
- Database credentials
- API keys
- Admin email

## 🛡️ Incident Response

If you suspect a security breach:
1. Change all admin passwords immediately
2. Check server logs for unauthorized access
3. Review database for suspicious entries
4. Update all security patches
5. Consider resetting sessions (change session_regenerate_id)

## 📞 Security Contact

For security issues, contact: 32230379@students.liu.edu.lb

## 📅 Last Updated

November 11, 2025

---

**Remember**: Security is an ongoing process, not a one-time fix. Regularly review and update security measures.
