<?php
include "security.php";
requireAdmin();

include "connection.php";

if ($_SESSION['user_name'] !== 'abed') {
    echo "<h2 style='color:red;text-align:center;margin-top:40px;'>Zugriff verweigert ❌</h2>";
    exit();
}

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_admin'])) {
    $name = sanitizeInput($_POST['name']);
    $pass = trim($_POST['password']);

    if ($name !== "" && $pass !== "") {
        // Hash password before storing
        $hashed_password = password_hash($pass, PASSWORD_BCRYPT);
        $stmt = mysqli_prepare($con, "INSERT INTO login1 (db_name, db_password) VALUES (?, ?)");
        mysqli_stmt_bind_param($stmt, "ss", $name, $hashed_password);
        if (mysqli_stmt_execute($stmt)) {
            $message = "<p style='color:#16a34a;text-align:center;padding:15px;background:#f0fdf4;border-radius:8px;border:1px solid #bbf7d0;'>✅ Neuer Admin erfolgreich hinzugefügt!</p>";
        } else {
            $message = "<p style='color:#dc2626;text-align:center;padding:15px;background:#fef2f2;border-radius:8px;border:1px solid #fecaca;'>❌ Fehler beim Hinzufügen des Admins.</p>";
        }
        mysqli_stmt_close($stmt);
    } else {
        $message = "<p style='color:#d97706;text-align:center;padding:15px;background:#fffbeb;border-radius:8px;border:1px solid #fed7aa;'>⚠️ Bitte füllen Sie alle Felder aus.</p>";
    }
}

if (isset($_GET['delete'])) {
    $nameToDelete = $_GET['delete'];
    if (!($nameToDelete === 'abed')) {
        $delete = mysqli_prepare($con, "DELETE FROM login1 WHERE db_name = ?");
        mysqli_stmt_bind_param($delete, "s", $nameToDelete);
        if (mysqli_stmt_execute($delete)) {
            $message = "<p style='color:#ea580c;text-align:center;padding:15px;background:#fff7ed;border-radius:8px;border:1px solid #fdba74;'>🗑️ Admin erfolgreich gelöscht!</p>";
        } else {
            $message = "<p style='color:#dc2626;text-align:center;padding:15px;background:#fef2f2;border-radius:8px;border:1px solid #fecaca;'>❌ Fehler beim Löschen des Admins.</p>";
        }
        mysqli_stmt_close($delete);
    } else {
        $message = "<p style='color:#dc2626;text-align:center;padding:15px;background:#fef2f2;border-radius:8px;border:1px solid #fecaca;'>❌ Top-Admin kann nicht gelöscht werden!</p>";
    }
}

$admins = mysqli_query($con, "SELECT * FROM login1");
?>
<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admins verwalten</title>
<style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
        font-family: 'Poppins', sans-serif;
    }

    body {
        background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
        color: #1f2937;
        min-height: 100vh;
        padding: 40px 20px;
    }

    .container {
        max-width: 1200px;
        margin: 0 auto;
    }

    h2 {
        color: #1e40af;
        text-align: center;
        margin-bottom: 30px;
        font-weight: 700;
    }

    .admin-form {
        background: #ffffff;
        padding: 30px;
        border-radius: 15px;
        width: 100%;
        max-width: 400px;
        margin: 30px auto;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
        border: 1px solid #e5e7eb;
    }

    .form-group {
        margin-bottom: 20px;
    }

    input {
        width: 100%;
        margin: 8px 0;
        padding: 12px 15px;
        border: 1px solid #d1d5db;
        border-radius: 8px;
        background: #f8fafc;
        color: #1f2937;
        font-size: 1rem;
        transition: all 0.3s ease;
    }

    input:focus {
        outline: none;
        border-color: #3b82f6;
        background: #ffffff;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
    }

    input::placeholder {
        color: #6b7280;
    }

    button {
        padding: 12px;
        background: linear-gradient(135deg, #3b82f6, #60a5fa);
        border: none;
        border-radius: 8px;
        color: white;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
        width: 100%;
        font-size: 1rem;
    }

    button:hover {
        background: linear-gradient(135deg, #2563eb, #3b82f6);
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(37, 99, 235, 0.3);
    }

    .table-container {
        background: #ffffff;
        border-radius: 15px;
        padding: 30px;
        margin-top: 40px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
        border: 1px solid #e5e7eb;
        overflow-x: auto;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        min-width: 500px;
    }

    th, td {
        padding: 15px;
        text-align: left;
        border-bottom: 1px solid #e5e7eb;
        font-size: 0.95rem;
    }

    th { 
        color: #1e40af; 
        background: #f8fafc;
        font-weight: 600;
        border-bottom: 2px solid #e5e7eb;
    }

    tr:hover { 
        background: #f8fafc; 
    }

    .delete-btn {
        background: linear-gradient(135deg, #ef4444, #dc2626);
        color: white;
        padding: 8px 16px;
        border-radius: 6px;
        text-decoration: none;
        transition: all 0.3s ease;
        font-size: 0.9rem;
        display: inline-block;
        font-weight: 500;
        border: none;
        cursor: pointer;
    }

    .delete-btn:hover {
        background: linear-gradient(135deg, #dc2626, #b91c1c);
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(220, 38, 38, 0.3);
    }

    .protected-badge {
        color: #6b7280;
        font-weight: 600;
        background: #f3f4f6;
        padding: 6px 12px;
        border-radius: 6px;
        font-size: 0.85rem;
    }

    .back-link {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        text-align: center;
        margin-top: 30px;
        color: #3b82f6;
        text-decoration: none;
        font-size: 1rem;
        font-weight: 500;
        padding: 10px 20px;
        background: #f8fafc;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        transition: all 0.3s ease;
    }

    .back-link:hover {
        color: #1e40af;
        background: #ffffff;
        border-color: #3b82f6;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(59, 130, 246, 0.1);
    }

    /* ===== Responsive ===== */
    @media (max-width: 768px) {
        body { 
            padding: 20px 15px; 
        }
        
        .admin-form { 
            width: 90%; 
            padding: 25px; 
        }
        
        .table-container {
            padding: 20px;
        }
        
        table { 
            font-size: 0.85rem; 
        }
        
        th, td { 
            padding: 12px 10px; 
        }
        
        .delete-btn { 
            padding: 6px 12px; 
            font-size: 0.8rem; 
        }
    }

    @media (max-width: 480px) {
        h2 { 
            font-size: 1.4rem; 
        }
        
        input, button { 
            font-size: 0.9rem; 
            padding: 10px; 
        }
        
        th, td { 
            padding: 10px 8px; 
            font-size: 0.8rem; 
        }
        
        .back-link { 
            font-size: 0.9rem; 
            padding: 8px 16px;
        }
        
        .protected-badge {
            font-size: 0.75rem;
            padding: 4px 8px;
        }
    }
</style>
</head>
<body>
    <div class="container">
        <h2>👑 Top-Admin Steuerungszentrum</h2>
        <?php echo $message; ?>

        <form method="POST" class="admin-form">
            <div class="form-group">
                <input type="text" name="name" placeholder="Neuer Admin Benutzername" required>
            </div>
            <div class="form-group">
                <input type="password" name="password" placeholder="Neues Admin Passwort" required>
            </div>
            <button type="submit" name="add_admin">➕ Admin hinzufügen</button>
        </form>

        <div class="table-container">
            <h2 style="margin-bottom: 20px;">🧾 Bestehende Admins</h2>
            <table>
                <thead>
                    <tr>
                        <th>Admin Name</th>
                        <th>Passwort</th>
                        <th>Aktion</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = mysqli_fetch_assoc($admins)): ?>
                    <tr>
                        <td style="color: #1e40af; font-weight: 600;"><?php echo htmlspecialchars($row['db_name']); ?></td>
                        <td style="color: #374151;"><?php echo htmlspecialchars($row['db_password']); ?></td>
                        <td>
                            <?php if (!($row['db_name'] === 'abed' && $row['db_password'] === '123')): ?>
                                <a href="?delete=<?php echo urlencode($row['db_name']); ?>" class="delete-btn" onclick="return confirm('Sind Sie sicher, dass Sie diesen Admin löschen möchten?');">🗑️ Löschen</a>
                            <?php else: ?>
                                <span class="protected-badge">🔒 Geschützt</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <div style="text-align: center;">
            <a href="admin_dashboard.php" class="back-link">← Zurück zum Dashboard</a>
        </div>
    </div>
</body>
</html>
<?php mysqli_close($con); ?>