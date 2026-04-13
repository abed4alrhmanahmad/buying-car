<?php
ob_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

include 'security.php';
include 'connection.php';
if (!$con) {
    die("Datenbankverbindung fehlgeschlagen: " . mysqli_connect_error());
}

if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header("Location: index.html");
    exit();
}

// Rate-Limiting für Formular-Übermittlungen
if (!checkRateLimit('form_submit', 3, 60)) {
    http_response_code(429);
    echo json_encode(['success' => false, 'message' => 'Sie haben zu viele Anfragen in kurzer Zeit gestellt. Bitte warten Sie einen Moment und versuchen Sie es dann erneut.']);
    exit();
}

try {
    $name = isset($_POST['name']) ? mysqli_real_escape_string($con, $_POST['name']) : '';
    $email = isset($_POST['email']) ? mysqli_real_escape_string($con, $_POST['email']) : '';
    $phone = isset($_POST['phone']) ? mysqli_real_escape_string($con, $_POST['phone']) : '';
    $city = isset($_POST['city']) ? mysqli_real_escape_string($con, $_POST['city']) : '';
    $brand = isset($_POST['brand']) ? mysqli_real_escape_string($con, $_POST['brand']) : '';
    $model = isset($_POST['model']) ? mysqli_real_escape_string($con, $_POST['model']) : '';
    $year = isset($_POST['year']) ? intval($_POST['year']) : 0;
    $km = isset($_POST['km']) ? intval($_POST['km']) : 0;
    $fuel = isset($_POST['fuel']) ? mysqli_real_escape_string($con, $_POST['fuel']) : '';
    $gear = isset($_POST['gear']) ? mysqli_real_escape_string($con, $_POST['gear']) : '';
    $doors = isset($_POST['doors']) ? intval($_POST['doors']) : 0;
    $color = isset($_POST['color']) ? mysqli_real_escape_string($con, $_POST['color']) : '';
    $price = isset($_POST['price']) ? mysqli_real_escape_string($con, $_POST['price']) : '';
    $extra = isset($_POST['extra']) ? mysqli_real_escape_string($con, $_POST['extra']) : '';
    $lat = isset($_POST['lat']) ? floatval($_POST['lat']) : 0.0;
    $lng = isset($_POST['lng']) ? floatval($_POST['lng']) : 0.0;
    $maplink = isset($_POST['maplink']) ? mysqli_real_escape_string($con, $_POST['maplink']) : '';

    if (empty($name)) {
        $name = "Anonyme Anfrage " . date('Y-m-d H:i:s');
    }

    $imagePaths = [];
    $uploadDir = "uploads/";
    $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];

    if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

    if (isset($_FILES['file']) && is_array($_FILES['file']['name'])) {
        $fileCount = count($_FILES['file']['name']);
        for ($i = 0; $i < $fileCount; $i++) {
            if ($_FILES['file']['error'][$i] !== UPLOAD_ERR_OK) continue;
            if ($_FILES['file']['size'][$i] > 5 * 1024 * 1024) continue;
            if (!in_array($_FILES['file']['type'][$i], $allowedTypes)) continue;

            $ext = strtolower(pathinfo($_FILES['file']['name'][$i], PATHINFO_EXTENSION));
            $fileName = 'car_' . uniqid() . '_' . time() . '.' . $ext;
            $targetPath = $uploadDir . $fileName;

            if (move_uploaded_file($_FILES['file']['tmp_name'][$i], $targetPath)) {
                $imagePaths[] = $targetPath;
            }
        }
    }

    $firstImage = $imagePaths[0] ?? '';

    $sql = "INSERT INTO customer_requests 
    (name, email, phone, city, brand, model, year, km, fuel, gear, doors, color, price, extra, lat, lng, maplink, image_path) 
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = mysqli_prepare($con, $sql);
    mysqli_stmt_bind_param(
        $stmt,
        "ssssssiississddsss",
        $name, $email, $phone, $city, $brand, $model, $year, $km,
        $fuel, $gear, $doors, $color, $price, $extra, $lat, $lng, $maplink, $firstImage
    );

    mysqli_stmt_execute($stmt);
    $requestId = mysqli_insert_id($con);
    mysqli_stmt_close($stmt);

    if (!empty($imagePaths)) {
        $imgStmt = mysqli_prepare($con, "INSERT INTO request_images (request_id, image_path) VALUES (?, ?)");
        foreach ($imagePaths as $imgPath) {
            mysqli_stmt_bind_param($imgStmt, "is", $requestId, $imgPath);
            mysqli_stmt_execute($imgStmt);
        }
        mysqli_stmt_close($imgStmt);
    }
    
    // Admin-E-Mail-Konfiguration - ionos E-Mail-Konto
    $adminEmail = "info@autoankaufadel.de";
    
    // E-Mail-Adresse auf Gültigkeit prüfen
    if (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
        error_log("FEHLER: Ungültige Admin-E-Mail-Adresse: " . $adminEmail);
    }
    
    $baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']);
    if (dirname($_SERVER['PHP_SELF']) == '/') {
        $baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://" . $_SERVER['HTTP_HOST'];
    }
    
    $emailBody = "
    <html dir='ltr' lang='de'>
    <head>
        <meta charset='UTF-8'>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; background: #f9f9f9; }
            .header { background: #1e40af; color: white; padding: 20px; text-align: center; border-radius: 10px 10px 0 0; }
            .content { background: white; padding: 30px; border-radius: 0 0 10px 10px; }
            .info-row { margin: 15px 0; padding: 10px; background: #f8fafc; border-left: 4px solid #3b82f6; }
            .label { font-weight: bold; color: #1e40af; }
            .value { color: #374151; margin-top: 5px; }
            .images { margin-top: 20px; }
            .image-link { display: inline-block; margin: 5px; padding: 5px; background: #e0e7ff; border-radius: 5px; }
            .footer { text-align: center; margin-top: 20px; padding: 15px; color: #6b7280; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>Neue Anfrage - Autoankauf</h1>
                <p>Anfrage-Nummer: #" . $requestId . "</p>
            </div>
            <div class='content'>
                <div class='info-row'>
                    <div class='label'>Kundenname:</div>
                    <div class='value'>" . htmlspecialchars($name) . "</div>
                </div>
                
                <div class='info-row'>
                    <div class='label'>E-Mail-Adresse:</div>
                    <div class='value'>" . (!empty($email) ? htmlspecialchars($email) : 'Nicht angegeben') . "</div>
                </div>
                
                <div class='info-row'>
                    <div class='label'>Telefonnummer:</div>
                    <div class='value'>" . (!empty($phone) ? htmlspecialchars($phone) : 'Nicht angegeben') . "</div>
                </div>
                
                <div class='info-row'>
                    <div class='label'>Stadt:</div>
                    <div class='value'>" . (!empty($city) ? htmlspecialchars($city) : 'Nicht angegeben') . "</div>
                </div>
                
                <div class='info-row'>
                    <div class='label'>Automarke:</div>
                    <div class='value'>" . (!empty($brand) ? htmlspecialchars($brand) : 'Nicht angegeben') . "</div>
                </div>
                
                <div class='info-row'>
                    <div class='label'>Modell:</div>
                    <div class='value'>" . (!empty($model) ? htmlspecialchars($model) : 'Nicht angegeben') . "</div>
                </div>
                
                <div class='info-row'>
                    <div class='label'>Baujahr:</div>
                    <div class='value'>" . ($year > 0 ? $year : 'Nicht angegeben') . "</div>
                </div>
                
                <div class='info-row'>
                    <div class='label'>Kilometerstand:</div>
                    <div class='value'>" . ($km > 0 ? number_format($km, 0, ',', '.') . ' km' : 'Nicht angegeben') . "</div>
                </div>
                
                <div class='info-row'>
                    <div class='label'>Kraftstoffart:</div>
                    <div class='value'>" . (!empty($fuel) ? htmlspecialchars($fuel) : 'Nicht angegeben') . "</div>
                </div>
                
                <div class='info-row'>
                    <div class='label'>Getriebeart:</div>
                    <div class='value'>" . (!empty($gear) ? htmlspecialchars($gear) : 'Nicht angegeben') . "</div>
                </div>
                
                <div class='info-row'>
                    <div class='label'>Anzahl Türen:</div>
                    <div class='value'>" . ($doors > 0 ? $doors : 'Nicht angegeben') . "</div>
                </div>
                
                <div class='info-row'>
                    <div class='label'>Farbe:</div>
                    <div class='value'>" . (!empty($color) ? htmlspecialchars($color) : 'Nicht angegeben') . "</div>
                </div>
                
                <div class='info-row'>
                    <div class='label'>Preisvorstellung:</div>
                    <div class='value'>" . (!empty($price) ? htmlspecialchars($price) . ' €' : 'Nicht angegeben') . "</div>
                </div>
                
                <div class='info-row'>
                    <div class='label'>Zusätzliche Informationen:</div>
                    <div class='value'>" . (!empty($extra) ? htmlspecialchars($extra) : 'Keine weiteren Angaben') . "</div>
                </div>
                
                <div class='info-row'>
                    <div class='label'>Standort:</div>
                    <div class='value'>";
    
    if (!empty($maplink)) {
        $emailBody .= "<a href='" . htmlspecialchars($maplink) . "' target='_blank'>Auf Google Maps anzeigen</a><br>";
    }
    if ($lat != 0.0 && $lng != 0.0) {
        $emailBody .= "Koordinaten: Breitengrad: " . $lat . ", Längengrad: " . $lng;
    } else {
        $emailBody .= "Nicht angegeben";
    }
    
    $emailBody .= "
                    </div>
                </div>
                
                <div class='info-row'>
                    <div class='label'>Fotos:</div>
                    <div class='value images'>";
    
    if (!empty($imagePaths)) {
        foreach ($imagePaths as $imgPath) {
            $fullImageUrl = $baseUrl . '/' . $imgPath;
            $emailBody .= "<div class='image-link'><a href='" . $fullImageUrl . "' target='_blank'>Foto anzeigen</a></div>";
        }
    } else {
        $emailBody .= "Keine Fotos vorhanden";
    }
    
    $emailBody .= "
                    </div>
                </div>
                
                <div class='info-row'>
                    <div class='label'>Eingegangen am:</div>
                    <div class='value'>" . date('d.m.Y H:i:s') . " Uhr</div>
                </div>
            </div>
            <div class='footer'>
                <p>Diese E-Mail wurde automatisch vom Autoankauf-System generiert.</p>
                <p>Zum Anzeigen im Dashboard: <a href='" . $baseUrl . "/admin_dashboard.php'>Zum Dashboard</a></p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    // E-Mail-Header für ionos-Hosting vorbereiten
    // Domain vom Server verwenden oder Standard auf autoankaufadel.de setzen
    $domain = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'autoankaufadel.de';
    
    // Für ionos eine gültige E-Mail von Ihrer Domain (autoankaufadel.de) verwenden
    // Diese E-Mail sollte in Ihrem ionos-Konto existieren
    $fromEmail = "noreply@autoankaufadel.de";
    
    // Alternative: Domain dynamisch verwenden
    if (strpos($domain, 'autoankaufadel.de') !== false || strpos($domain, 'autoankauf.wuaze.com') !== false) {
        $fromEmail = "noreply@autoankaufadel.de";
    } else {
        $fromEmail = "noreply@" . $domain;
    }
    
    // Korrektes E-Mail-Format für ionos verwenden
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "Content-Transfer-Encoding: 8bit" . "\r\n";
    $headers .= "From: Autoankauf System <" . $fromEmail . ">" . "\r\n";
    $headers .= "Reply-To: " . (!empty($email) ? $email : $fromEmail) . "\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";
    $headers .= "X-Priority: 1" . "\r\n";
    $headers .= "Importance: High" . "\r\n";
    $headers .= "Return-Path: " . $fromEmail . "\r\n";
    
    // E-Mail an Admin senden
    $subject = "Neue Anfrage - Autoankauf #" . $requestId;
    
    // E-Mail mit korrekten Parametern für ionos versuchen zu senden
    // Der -f Parameter setzt den Envelope-Sender (von vielen Hosts erforderlich)
    $emailSent = @mail($adminEmail, $subject, $emailBody, $headers, "-f" . $fromEmail);
    
    // Falls der erste Versuch fehlschlägt, ohne -f Parameter versuchen
    if (!$emailSent) {
        $emailSent = @mail($adminEmail, $subject, $emailBody, $headers);
    }
    
    // E-Mail-Status für Debugging protokollieren
    if ($emailSent) {
        error_log("ERFOLG: E-Mail an Admin gesendet: " . $adminEmail . " für Anfrage #" . $requestId . " von: " . $fromEmail);
    } else {
        $lastError = error_get_last();
        $errorMsg = $lastError ? $lastError['message'] : 'Unbekannter Fehler';
        error_log("FEHLER: E-Mail an Admin konnte nicht gesendet werden: " . $adminEmail . " für Anfrage #" . $requestId);
        error_log("Verwendete Absender-E-Mail: " . $fromEmail);
        error_log("Domain: " . $domain);
        error_log("Fehlerdetails: " . $errorMsg);
        
        // Zusätzlich in Datei protokollieren für einfacheres Debugging
        $logFile = __DIR__ . '/email_errors.log';
        $logMessage = date('Y-m-d H:i:s') . " - Fehler beim Senden der E-Mail an: " . $adminEmail . " | Von: " . $fromEmail . " | Fehler: " . $errorMsg . "\n";
        @file_put_contents($logFile, $logMessage, FILE_APPEND);
    }
    
    if (!empty($email) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $customerSubject = "Bestätigung Ihrer Anfrage - Autoankauf #" . $requestId;
        $customerBody = "
        <html dir='ltr' lang='de'>
        <head>
            <meta charset='UTF-8'>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; background: #f9f9f9; }
                .header { background: #059669; color: white; padding: 20px; text-align: center; border-radius: 10px 10px 0 0; }
                .content { background: white; padding: 30px; border-radius: 0 0 10px 10px; }
                .info-box { background: #f0fdf4; border: 2px solid #10b981; padding: 15px; border-radius: 8px; margin: 20px 0; }
                .footer { text-align: center; margin-top: 20px; padding: 15px; color: #6b7280; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>Vielen Dank für Ihre Anfrage!</h1>
                    <p>Ihre Anfrage wurde erfolgreich bei uns eingegangen</p>
                </div>
                <div class='content'>
                    <p>Liebe/r <strong>" . htmlspecialchars($name) . "</strong>,</p>
                    <p>vielen Dank, dass Sie sich für unseren Service entschieden haben. Wir haben Ihre Anfrage erhalten und werden uns schnellstmöglich bei Ihnen melden.</p>
                    
                    <div class='info-box'>
                        <h3>Ihre Anfragedaten:</h3>
                        <p><strong>Anfrage-Nummer:</strong> #" . $requestId . "</p>
                        " . (!empty($brand) ? "<p><strong>Fahrzeug:</strong> " . htmlspecialchars($brand) . " " . (!empty($model) ? htmlspecialchars($model) : '') . "</p>" : '') . "
                        <p><strong>Eingegangen am:</strong> " . date('d.m.Y H:i:s') . " Uhr</p>
                    </div>
                    
                    <p><strong>So geht es jetzt weiter:</strong></p>
                    <ul>
                        <li>Unser Team meldet sich innerhalb von 24 Stunden bei Ihnen zurück</li>
                        <li>Wir prüfen Ihr Fahrzeug sorgfältig und erstellen Ihnen ein faires Angebot</li>
                        <li>Gemeinsam finden wir einen passenden Termin für die Besichtigung</li>
                        <li>Wir holen Ihr Fahrzeug kostenlos direkt bei Ihnen ab</li>
                    </ul>
                    
                    <p>Falls Sie noch Fragen haben, zögern Sie bitte nicht, uns zu kontaktieren. Wir helfen Ihnen gerne weiter!</p>
                </div>
                <div class='footer'>
                    <p>Mit freundlichen Grüßen<br>Ihr Autoankauf-Team</p>
                    <p>Telefon: +49 176 80602201</p>
                </div>
            </div>
        </body>
        </html>
        ";
        
        $customerHeaders = "MIME-Version: 1.0" . "\r\n";
        $customerHeaders .= "Content-type:text/html;charset=UTF-8" . "\r\n";
        $customerHeaders .= "Content-Transfer-Encoding: 8bit" . "\r\n";
        $customerHeaders .= "From: Autoankauf <" . $fromEmail . ">" . "\r\n";
        $customerHeaders .= "Reply-To: " . $fromEmail . "\r\n";
        $customerHeaders .= "X-Mailer: PHP/" . phpversion() . "\r\n";
        $customerHeaders .= "X-Priority: 1" . "\r\n";
        $customerHeaders .= "Importance: High" . "\r\n";
        $customerHeaders .= "Return-Path: " . $fromEmail . "\r\n";
        
        @mail($email, $customerSubject, $customerBody, $customerHeaders, "-f" . $fromEmail);
    }
    
    mysqli_close($con);

    ob_end_clean();
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Anfrage erfolgreich übermittelt – Autoankauf Deutschland | Schnell & Fair</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: "Poppins", sans-serif;
        }
        body {
            background: linear-gradient(135deg, #0f172a, #1e293b);
            color: white;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .success-container {
            background: white;
            color: #0f172a;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            text-align: center;
            max-width: 500px;
            width: 90%;
        }
        .success-icon {
            font-size: 4rem;
            margin-bottom: 20px;
        }
        h1 {
            color: #059669;
            margin-bottom: 15px;
        }
        .anfrage-id {
            background: #f0f9ff;
            color: #0369a1;
            padding: 10px 20px;
            border-radius: 25px;
            font-weight: bold;
            margin: 20px 0;
            display: inline-block;
        }
        .info-box {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 10px;
            margin: 20px 0;
            text-align: left;
        }
        .info-box h3 {
            color: #0ea5e9;
            margin-bottom: 10px;
        }
        .btn {
            display: inline-block;
            padding: 12px 30px;
            background: #38bdf8;
            color: #0f172a;
            text-decoration: none;
            border-radius: 8px;
            font-weight: bold;
            margin: 10px;
            transition: 0.3s;
        }
        .btn:hover {
            background: #0ea5e9;
            transform: scale(1.05);
        }
        .btn-secondary {
            background: #e2e8f0;
            color: #475569;
        }
        .btn-secondary:hover {
            background: #cbd5e1;
        }
        .submission-info {
            background: #f0f9ff;
            border: 1px solid #bae6fd;
            border-radius: 8px;
            padding: 15px;
            margin: 20px 0;
            text-align: left;
        }
        .submission-info h4 {
            color: #0369a1;
            margin-bottom: 10px;
        }
    </style>
</head>
<body>
    <div class="success-container">
        <div class="success-icon"></div>
        <h1>Perfekt! Ihre Anfrage ist bei uns angekommen</h1>
        <p>Vielen Dank, dass Sie sich für unseren Service entschieden haben. Wir haben Ihre Anfrage erhalten und werden uns schnellstmöglich bei Ihnen melden.</p>
        
        <div class="anfrage-id">Ihre Anfrage-Nummer: #<?php echo $requestId; ?></div>
        
        <div class="submission-info">
            <h4>Ihre übermittelten Angaben:</h4>
            <?php if(!empty($name) && $name !== "Anonyme Anfrage " . date('Y-m-d H:i:s')): ?>
                <p><strong>Ihr Name:</strong> <?php echo htmlspecialchars($name); ?></p>
            <?php endif; ?>
            <?php if(!empty($phone)): ?>
                <p><strong>Ihre Telefonnummer:</strong> <?php echo htmlspecialchars($phone); ?></p>
            <?php endif; ?>
            <?php if(!empty($email)): ?>
                <p><strong>Ihre E-Mail-Adresse:</strong> <?php echo htmlspecialchars($email); ?></p>
            <?php endif; ?>
            <?php if(!empty($city)): ?>
                <p><strong>Ihr Standort:</strong> <?php echo htmlspecialchars($city); ?></p>
            <?php endif; ?>
            <?php if(!empty($brand)): ?>
                <p><strong>Ihr Fahrzeug:</strong> <?php echo htmlspecialchars($brand); ?> <?php echo !empty($model) ? htmlspecialchars($model) : ''; ?></p>
            <?php endif; ?>
            <?php if(empty($name) && empty($phone) && empty($email)): ?>
                <p><em>Anonyme Anfrage – Keine Sorge, wir kontaktieren Sie über diese Anfrage-Nummer</em></p>
            <?php endif; ?>
        </div>
        
        <div class="info-box">
            <h3>So geht es jetzt weiter:</h3>
            <p>• <strong>Schnelle Rückmeldung:</strong> Unser Team meldet sich innerhalb der nächsten 24 Stunden bei Ihnen</p>
            <p>• <strong>Faire Bewertung:</strong> Wir prüfen Ihr Fahrzeug sorgfältig und erstellen Ihnen ein faires Angebot</p>
            <p>• <strong>Flexible Termine:</strong> Gemeinsam finden wir einen passenden Termin für die Besichtigung</p>
            <p>• <strong>Kostenlose Abholung:</strong> Wir holen Ihr Fahrzeug direkt bei Ihnen ab – ohne zusätzliche Kosten</p>
        </div>
        
        <div style="margin-top: 30px;">
            <a href="/" class="btn">Zurück zur Startseite</a>
            <a href="javascript:history.back()" class="btn btn-secondary">Weitere Anfrage stellen</a>
        </div>
        
        <p style="margin-top: 20px; color: #64748b; font-size: 0.9rem;">
            Haben Sie noch Fragen? Rufen Sie uns einfach an: <strong>+49 176 80602201</strong>
        </p>
    </div>
    
    <script>
        // Automatische Weiterleitung zur Startseite nach 15 Sekunden
        setTimeout(function() {
            window.location.href = "/";
        }, 15000);
    </script>
</body>
</html>
<?php
    exit();
} catch (Exception $e) {
    ob_end_clean();
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fehler bei der Übermittlung – Autoankauf Deutschland</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: "Poppins", sans-serif;
        }
        body {
            background: linear-gradient(135deg, #0f172a, #1e293b);
            color: white;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .error-container {
            background: white;
            color: #0f172a;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            text-align: center;
            max-width: 500px;
            width: 90%;
        }
        .error-icon {
            font-size: 4rem;
            margin-bottom: 20px;
            color: #dc2626;
        }
        .btn {
            display: inline-block;
            padding: 12px 30px;
            background: #38bdf8;
            color: #0f172a;
            text-decoration: none;
            border-radius: 8px;
            font-weight: bold;
            margin-top: 20px;
            transition: 0.3s;
        }
        .btn:hover {
            background: #0ea5e9;
            transform: scale(1.05);
        }
    </style>
</head>
<body>
    <div class="error-container">
        <div class="error-icon"></div>
        <h1 style="color: #dc2626; margin-bottom: 15px;">Ups, da ist etwas schiefgelaufen</h1>
        <p style="color: #475569; margin-bottom: 20px;">Leider konnte Ihre Anfrage nicht übermittelt werden. Bitte versuchen Sie es erneut oder kontaktieren Sie uns direkt unter <strong>+49 176 80602201</strong>.</p>
        <p style="color: #6b7280; margin-bottom: 20px; font-size: 0.9rem;"><?php echo htmlspecialchars($e->getMessage()); ?></p>
        <a href="javascript:history.back()" class="btn">Zurück zum Formular</a>
    </div>
</body>
</html>
<?php
}
?>