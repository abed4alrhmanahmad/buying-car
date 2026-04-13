<?php
include "security.php";
include "connection.php";

// Rate limiting for login attempts
if (!checkRateLimit('login', 5, 300)) {
    header("Location: login.php?error=rate_limit");
    exit();
}

// Validate input
if (!isset($_POST['txt_name']) || !isset($_POST['txt_password'])) {
    header("Location: login.php?error=1");
    exit();
}

$name = sanitizeInput($_POST['txt_name']);
$password = $_POST['txt_password'];

$stmt = mysqli_prepare($con, "SELECT * FROM login1 WHERE db_name = ?");
mysqli_stmt_bind_param($stmt, "s", $name);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) > 0) {
    $user = mysqli_fetch_assoc($result);
    
    $password_valid = false;
    
    if (substr($user['db_password'], 0, 4) === '$2y$') {
        $password_valid = password_verify($password, $user['db_password']);
    } else {
        $password_valid = ($password === $user['db_password']);
    }
    
    if ($password_valid) {
        // Regenerate session ID to prevent session fixation
        session_regenerate_id(true);
        
        $_SESSION['is_admin'] = true;
        $_SESSION['user_name'] = $user['db_name'];
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['login_time'] = time();
        $_SESSION['user_ip'] = $_SERVER['REMOTE_ADDR'];
        
        header("Location: admin_dashboard.php");
        exit();
    } else {
        header("Location: login.php?error=1");
        exit();
    }
} else {
    header("Location: login.php?error=1");
    exit();
}

mysqli_stmt_close($stmt);
mysqli_close($con);
?>