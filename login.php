<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin-Login – Autoankauf Deutschland | Verwaltungsbereich</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .login-container {
            background: #ffffff;
            border-radius: 20px;
            padding: 45px 40px;
            width: 100%;
            max-width: 450px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.08);
            border: 1px solid #e2e8f0;
            position: relative;
            overflow: hidden;
        }

        .login-container::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(135deg, #3b82f6, #60a5fa);
        }

        .logo {
            text-align: center;
            margin-bottom: 35px;
        }

        .logo h1 {
            color: #1e40af;
            font-size: 2.3rem;
            margin-bottom: 10px;
            font-weight: 700;
        }

        .logo p {
            color: #374151;
            font-size: 1rem;
            font-weight: 400;
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            color: #1e40af;
            margin-bottom: 8px;
            font-size: 0.95rem;
            font-weight: 600;
        }

        .form-group input {
            width: 100%;
            padding: 16px;
            background: #f8fafc;
            border: 1px solid #d1d5db;
            border-radius: 12px;
            color: #1f2937;
            font-size: 1rem;
            transition: all 0.3s;
        }

        .form-group input:focus {
            outline: none;
            border-color: #3b82f6;
            background: #ffffff;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .form-group input::placeholder {
            color: #6b7280;
            opacity: 0.7;
        }

        .submit-btn {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #3b82f6, #60a5fa);
            color: #ffffff;
            border: none;
            border-radius: 12px;
            font-size: 1.1rem;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
            box-shadow: 0 6px 20px rgba(59, 130, 246, 0.4);
            margin-top: 10px;
        }

        .submit-btn:hover {
            background: linear-gradient(135deg, #2563eb, #3b82f6);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(37, 99, 235, 0.5);
        }

        .error-message {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.2);
            color: #dc2626;
            padding: 14px;
            border-radius: 10px;
            margin-bottom: 25px;
            text-align: center;
            font-weight: 500;
        }

        .back-home {
            text-align: center;
            margin-top: 25px;
        }

        .back-home a {
            color: #374151;
            text-decoration: none;
            transition: 0.3s;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            border-radius: 8px;
            background: #f8fafc;
            border: 1px solid #e5e7eb;
        }

        .back-home a:hover {
            color: #3b82f6;
            background: #ffffff;
            border-color: #3b82f6;
        }

        /* Decorative elements */
        .login-container::after {
            content: "";
            position: absolute;
            bottom: -40px;
            left: -40px;
            width: 100px;
            height: 100px;
            background: radial-gradient(circle, rgba(59, 130, 246, 0.05) 0%, transparent 70%);
            border-radius: 50%;
            z-index: -1;
        }

        .decoration {
            position: absolute;
            top: -30px;
            right: -30px;
            width: 80px;
            height: 80px;
            background: radial-gradient(circle, rgba(96, 165, 250, 0.05) 0%, transparent 70%);
            border-radius: 50%;
            z-index: -1;
        }

        /* Responsive Design */
        @media (max-width: 480px) {
            .login-container {
                padding: 35px 25px;
            }
            
            .logo h1 {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="decoration"></div>
        <div class="logo">
            <h1>Autoankauf</h1>
            <p>Verwaltungsbereich – Bitte melden Sie sich an</p>
        </div>

        <?php if (isset($_GET['error'])): ?>
            <div class="error-message">
                <?php 
                if ($_GET['error'] == 'rate_limit') {
                    echo 'Zu viele Anmeldeversuche! Bitte warten Sie 5 Minuten, bevor Sie es erneut versuchen.';
                } else {
                    echo 'Der Benutzername oder das Passwort ist nicht korrekt. Bitte versuchen Sie es erneut.';
                }
                ?>
            </div>
        <?php endif; ?>

        <form action="login_action.php" method="POST">
            <div class="form-group">
                <label for="username">Benutzername</label>
                <input type="text" name="txt_name" id="username" placeholder="Geben Sie Ihren Benutzernamen ein" required>
            </div>

            <div class="form-group">
                <label for="password">Passwort</label>
                <input type="password" name="txt_password" id="password" placeholder="Geben Sie Ihr Passwort ein" required>
            </div>

            <button type="submit" class="submit-btn">Zum Dashboard anmelden</button>
        </form>

        <div class="back-home">
            <a href="index.html">← Zurück zur Startseite</a>
        </div>
    </div>
</body>
</html>