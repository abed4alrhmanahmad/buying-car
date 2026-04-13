<?php
include "security.php";
requireAdmin();

// Session timeout after 2 hours of inactivity
if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time']) > 7200) {
    session_destroy();
    header("Location: login.php?error=timeout");
    exit();
}

// Verify session IP to prevent session hijacking
if (isset($_SESSION['user_ip']) && $_SESSION['user_ip'] !== $_SERVER['REMOTE_ADDR']) {
    session_destroy();
    header("Location: login.php?error=security");
    exit();
}

include "connection.php";

$sql = "SELECT * FROM customer_requests ORDER BY id DESC";
$result = mysqli_query($con, $sql);
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin-Dashboard – Autoankauf Deutschland | Kundenanfragen verwalten</title>
    <meta name="robots" content="noindex,nofollow" />
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        /* visually hidden helper for screen readers */
        .visually-hidden {
            position: absolute !important;
            height: 1px; width: 1px;
            overflow: hidden;
            clip: rect(1px, 1px, 1px, 1px);
            white-space: nowrap;
        }
        /* Skip link visible on focus for keyboard users */
        .skip-link {
            position: absolute;
            left: -999px;
            top: auto;
            background: #fff;
            color: #0f172a;
            padding: 8px 12px;
            border-radius: 6px;
            z-index: 9999;
            text-decoration: none;
        }
        .skip-link:focus {
            left: 16px;
            top: 16px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
        }
        :focus { outline: 3px solid rgba(56,189,248,0.6); outline-offset: 2px; }

        body {
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            color: #1f2937;
            min-height: 100vh;
        }

        .dashboard-header {
            background: #ffffff;
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            border-bottom: 1px solid #e5e7eb;
        }

        .dashboard-header h1 {
            color: #1e40af;
            font-size: 1.8rem;
            font-weight: 700;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .user-info span {
            color: #6b7280;
        }

        .logout-btn {
            padding: 10px 20px;
            background: #ef4444;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: 0.3s;
            text-decoration: none;
            display: inline-block;
            font-weight: 500;
        }

        .logout-btn:hover {
            background: #dc2626;
            transform: scale(1.05);
        }

        .container {
            padding: 40px;
            max-width: 1400px;
            margin: auto;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: #ffffff;
            padding: 25px;
            border-radius: 15px;
            border: 1px solid #e5e7eb;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.1);
        }

        .stat-card h3 {
            color: #6b7280;
            font-size: 0.9rem;
            margin-bottom: 10px;
            font-weight: 500;
        }

        .stat-card p {
            color: #1e40af;
            font-size: 2rem;
            font-weight: bold;
        }

        .table-container {
            background: #ffffff;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            border: 1px solid #e5e7eb;
        }

        .table-container h2 {
            margin-bottom: 20px;
            color: #1e40af;
            font-weight: 600;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            background: #f8fafc;
        }

        th {
            padding: 15px;
            text-align: left;
            color: #1e40af;
            font-weight: 600;
            border-bottom: 2px solid #e5e7eb;
        }

        td {
            padding: 15px;
            border-bottom: 1px solid #e5e7eb;
            color: #374151;
        }

        tr:hover {
            background: #f8fafc;
        }

        .btn-group { 
            display: flex; 
            gap: 10px; 
        }

        .view-btn {
            padding: 6px 14px;
            font-size: 0.9rem;
            background: linear-gradient(135deg, #3b82f6, #60a5fa);
            color: white;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .view-btn:hover {
            transform: scale(1.1);
            background: linear-gradient(135deg, #2563eb, #3b82f6);
        }

        .delete-btn {
            width: 35px;
            height: 35px;
            border: none;
            border-radius: 10px;
            background: linear-gradient(135deg, #ef4444, #b91c1c);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
        }
        .delete-btn:hover {
            transform: scale(1.1);
            background: linear-gradient(135deg, #b91c1c, #ef4444);
        }
        .delete-btn svg { 
            width: 18px; 
            height: 18px; 
            fill: white; 
        }

        .no-data {
            text-align: center;
            padding: 40px;
            color: #6b7280;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
        }

        .modal-content {
            background: #ffffff;
            margin: 50px auto;
            padding: 30px;
            width: 95%;
            max-width: 800px;
            border-radius: 15px;
            position: relative;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
            max-height: calc(100vh - 100px);
            overflow-y: auto;
        }

        .close-modal {
            position: absolute;
            top: 15px;
            right: 20px;
            font-size: 2rem;
            cursor: pointer;
            color: #6b7280;
            transition: color 0.3s;
        }

        .close-modal:hover { 
            color: #ef4444; 
        }

        .detail-row {
            display: grid;
            grid-template-columns: 200px 1fr;
            gap: 15px;
            padding: 12px;
            border-bottom: 1px solid #e5e7eb;
        }

        .detail-label { 
            color: #1e40af; 
            font-weight: 600; 
        }
        .detail-value { 
            color: #374151; 
        }

        .detail-value img {
            max-width: 100%;
            height: auto;
            border-radius: 10px;
            max-height: 400px;
            margin-top: 10px;
            box-shadow: 0 4px 15px rgba(30, 64, 175, 0.2);
            border: 2px solid #e5e7eb;
        }

        .detail-value a {
            color: #3b82f6;
            text-decoration: none;
            font-weight: 600;
            transition: 0.3s;
        }

        .detail-value a:hover {
            color: #1e40af;
            text-decoration: underline;
        }

        @media (max-width: 768px) {
            .container { 
                padding: 10px; 
            }
            .dashboard-header { 
                flex-direction: column; 
                gap: 15px; 
                padding: 15px 20px;
            }
            .dashboard-header h1 {
                font-size: 1.5rem;
            }
            .detail-row { 
                grid-template-columns: 1fr; 
                gap: 5px;
                font-size: 0.9rem;
            }
            .stats {
                grid-template-columns: 1fr;
            }
            .table-container {
                padding: 15px;
                overflow-x: auto;
            }
            table {
                font-size: 0.85rem;
            }
            th, td {
                padding: 10px;
                white-space: nowrap;
            }
            .btn-group {
                white-space: nowrap;
            }
            .view-btn {
                padding: 5px 10px;
                font-size: 0.8rem;
            }
            .delete-btn {
                width: 30px;
                height: 30px;
            }
            .delete-btn svg {
                width: 15px;
                height: 15px;
            }
            .modal-content {
                margin: 20px;
                padding: 15px;
                max-height: 90vh;
                overflow-y: auto;
            }
            .stat-card p {
                font-size: 1.5rem;
            }
            .stat-card h3 {
                font-size: 0.85rem;
            }
        }

        @media (max-width: 480px) {
            .container {
                padding: 5px;
            }
            .table-container {
                padding: 10px;
            }
            table {
                font-size: 0.8rem;
            }
            th, td {
                padding: 8px;
            }
            .modal-content {
                margin: 10px;
                padding: 10px;
            }
            .detail-value img {
                max-height: 300px;
            }
            .user-info {
                flex-direction: column;
                gap: 10px;
                align-items: stretch;
            }
            .user-info span {
                text-align: center;
            }
            .logout-btn {
                text-align: center;
            }
        }

    </style>
    </head>
    <body>
        <!-- Skip link for keyboard users -->
        <a class="skip-link visually-hidden" href="#main">Direkt zum Hauptinhalt springen</a>
    <div class="dashboard-header">
        <h1>Admin-Dashboard</h1>
        <div class="user-info">
            <span>Willkommen zurück, <strong style="color: #1e40af;"><?php echo htmlspecialchars($_SESSION['user_name']); ?></strong></span>
            <a href="logout.php" class="logout-btn" aria-label="Von der Sitzung abmelden">Abmelden</a>
        </div>
    </div>

    <main id="main" role="main">
    <div class="container">
        <div class="stats">
            <div class="stat-card">
                <h3>Alle Anfragen insgesamt</h3>
                <p><?php echo mysqli_num_rows($result); ?></p>
            </div>
            <div class="stat-card">
                <h3>Anfragen heute</h3>
                <p>
                    <?php
                    $today_sql = "SELECT COUNT(*) as count FROM customer_requests WHERE DATE(created_at) = CURDATE()";
                    $today_result = mysqli_query($con, $today_sql);
                    $today_count = mysqli_fetch_assoc($today_result)['count'];
                    echo $today_count;
                    ?>
                </p>
            </div>
            <div class="stat-card">
                <h3>Anfragen diese Woche</h3>
                <p>
                    <?php
                    $week_sql = "SELECT COUNT(*) as count FROM customer_requests WHERE YEARWEEK(created_at) = YEARWEEK(NOW())";
                    $week_result = mysqli_query($con, $week_sql);
                    $week_count = mysqli_fetch_assoc($week_result)['count'];
                    echo $week_count;
                    ?>
                </p>
            </div>
        </div>

        <div class="table-container">
            <h2>Kundenanfragen</h2>
            
            <?php if (mysqli_num_rows($result) > 0): ?>
                <div id="tableDesc" class="visually-hidden">Tabelle mit Kundenanfragen inklusive Aktionen zum Anzeigen oder Löschen.</div>
                <table id="requestsTable" aria-describedby="tableDesc">
                    <caption class="visually-hidden">Kundenanfragen</caption>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Stadt</th>
                            <th>Telefon</th>
                            <th>Modell</th>
                            <th>Aktion</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td><?php echo $row['id']; ?></td>
                                <td><?php echo htmlspecialchars($row['name']); ?></td>
                                <td><?php echo htmlspecialchars($row['city'] ?? 'Nicht angegeben'); ?></td>
                                <td><?php echo htmlspecialchars($row['phone']); ?></td>
                                <td><?php echo htmlspecialchars($row['model']); ?></td>
                                <td class="btn-group">
                                    <button type="button" class="view-btn" aria-label="Anfrage ansehen #<?php echo $row['id']; ?>" onclick="viewDetails(<?php echo $row['id']; ?>)">Ansehen</button>
                                    <button type="button" class="delete-btn" aria-label="Anfrage löschen #<?php echo $row['id']; ?>" onclick="deleteRequest(<?php echo $row['id']; ?>)">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                                            <path d="M3 6h18v2H3V6zm2 3h14l-1.5 12.5a1 1 0 0 1-1 .5H7a1 1 0 0 1-1-.5L4 9zm5 2v8h2v-8H9zm4 0v8h2v-8h-2z"/>
                                        </svg>
                                    </button>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-data">
                    <p>Momentan sind noch keine Kundenanfragen vorhanden. Neue Anfragen werden hier automatisch angezeigt.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div id="detailModal" class="modal" role="dialog" aria-modal="true" aria-hidden="true">
        <div class="modal-content" role="document" tabindex="-1">
            <button class="close-modal" aria-label="Schließen" onclick="closeModal()">&times;</button>
            <div id="modalContent"></div>
        </div>
    </div>

    <script>
        (function () {
            // Helper to create accessible image thumbnails and big image modal
            function createThumbnailHtml(img) {
                return `<img loading="lazy" width="100" height="80" src="${img}" alt="Fahrzeugbild" style="max-width:100px;max-height:80px;border-radius:8px;border:2px solid #3b82f6;cursor:pointer;transition:0.2s;" onclick="showBigImage('${img}')">`;
            }

            window.showBigImage = function(imgSrc) {
                const existing = document.getElementById('bigImageModalBg');
                if (existing) existing.remove();
                const modalHtml = `
                    <div id="bigImageModalBg" role="dialog" aria-modal="true" style="position:fixed;top:0;left:0;width:100vw;height:100vh;background:rgba(0,0,0,0.85);z-index:10000;display:flex;align-items:center;justify-content:center;">
                        <div style="position:relative;">
                            <img loading="eager" src="${imgSrc}" alt="Fahrzeugbild groß" style="max-width:90vw;max-height:85vh;border-radius:12px;border:3px solid #3b82f6;box-shadow:0 0 30px #000;" />
                            <button aria-label="Schließen" onclick="closeBigImage()" style="position:absolute;top:-18px;right:-18px;background:#ef4444;color:#fff;font-size:2.2rem;width:38px;height:38px;display:flex;align-items:center;justify-content:center;border-radius:50%;cursor:pointer;box-shadow:0 2px 8px #000;">&times;</button>
                        </div>
                    </div>
                `;
                document.body.insertAdjacentHTML('beforeend', modalHtml);
                const bg = document.getElementById('bigImageModalBg');
                bg.addEventListener('click', function (e) { if (e.target === bg) closeBigImage(); });
            }

            window.closeBigImage = function() {
                const modal = document.getElementById('bigImageModalBg');
                if (modal) modal.remove();
            }

            window.viewDetails = function(id) {
                // remember the element that had focus
                const prevFocus = document.activeElement;
                fetch('get_request_details.php?id=' + id)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            const request = data.request;
                            let imagesHtml = '';
                            if (request.images && request.images.length > 0) {
                                imagesHtml = `<div class="detail-row"><div class="detail-label">Auto-Bilder:</div><div class="detail-value" style="display:flex;gap:10px;flex-wrap:wrap;">`;
                                for (const img of request.images) {
                                    imagesHtml += createThumbnailHtml(img);
                                }
                                imagesHtml += `</div></div>`;
                            }

                            window.deleteRequest = function(id) {
                                if (!confirm('Möchten Sie diese Anfrage wirklich unwiderruflich löschen? Alle zugehörigen Bilder werden ebenfalls entfernt.')) return;
                                fetch('delete_request.php', {
                                    method: 'POST',
                                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                                    body: 'id=' + encodeURIComponent(id)
                                })
                                .then(res => res.json())
                                .then(data => {
                                    if (data.success) {
                                        location.reload();
                                    } else {
                                        alert('Das Löschen konnte nicht durchgeführt werden: ' + (data.error || 'Ein unerwarteter Fehler ist aufgetreten'));
                                    }
                                })
                                .catch(() => alert('Das Löschen konnte nicht durchgeführt werden: Bitte überprüfen Sie Ihre Internetverbindung'));
                            }

                            const html = `
                                <h2 id="modalTitle" style="color: #1e40af; margin-bottom: 25px; border-bottom: 2px solid #e5e7eb; padding-bottom: 10px;">Details zur Anfrage #${request.id}</h2>
                                ${imagesHtml}
                                <div class="detail-row"><div class="detail-label">Kundenname:</div><div class="detail-value">${request.name}</div></div>
                                <div class="detail-row"><div class="detail-label">E-Mail:</div><div class="detail-value">${request.email}</div></div>
                                <div class="detail-row"><div class="detail-label">Telefon:</div><div class="detail-value">${request.phone}</div></div>
                                <div class="detail-row"><div class="detail-label">Stadt:</div><div class="detail-value">${request.city || 'Nicht angegeben'}</div></div>
                                <div class="detail-row"><div class="detail-label">Automarke:</div><div class="detail-value">${request.brand}</div></div>
                                <div class="detail-row"><div class="detail-label">Modell:</div><div class="detail-value">${request.model}</div></div>
                                <div class="detail-row"><div class="detail-label">Baujahr:</div><div class="detail-value">${request.year}</div></div>
                                <div class="detail-row"><div class="detail-label">Kilometerstand:</div><div class="detail-value">${request.km} km</div></div>
                                <div class="detail-row"><div class="detail-label">Kraftstoff:</div><div class="detail-value">${request.fuel}</div></div>
                                <div class="detail-row"><div class="detail-label">Getriebe:</div><div class="detail-value">${request.gear}</div></div>
                                <div class="detail-row"><div class="detail-label">Türen:</div><div class="detail-value">${request.doors}</div></div>
                                <div class="detail-row"><div class="detail-label">Farbe:</div><div class="detail-value">${request.color}</div></div>
                                <div class="detail-row"><div class="detail-label">Preis:</div><div class="detail-value">${request.price} €</div></div>
                                <div class="detail-row"><div class="detail-label">Zusätzliche Informationen:</div><div class="detail-value">${request.extra || 'Keine weiteren Angaben vorhanden'}</div></div>
                                <div class="detail-row"><div class="detail-label">Standort:</div><div class="detail-value"><a href="${request.maplink}" target="_blank" rel="noopener">Standort auf Google Maps anzeigen</a></div></div>
                                <div class="detail-row"><div class="detail-label">GPS-Koordinaten:</div><div class="detail-value">Breitengrad: ${request.lat}, Längengrad: ${request.lng}</div></div>
                                <div class="detail-row"><div class="detail-label">Eingegangen am:</div><div class="detail-value">${request.created_at}</div></div>
                            `;
                            const modal = document.getElementById('detailModal');
                            document.getElementById('modalContent').innerHTML = html;
                            modal.setAttribute('aria-hidden', 'false');
                            modal.style.display = 'block';
                            const modalContent = modal.querySelector('.modal-content');
                            if (modalContent) modalContent.focus();
                            modal._prevFocus = prevFocus;
                        } else {
                            alert('Die Anfragedetails konnten leider nicht geladen werden. Bitte versuchen Sie es erneut.');
                        }
                    })
                    .catch(() => alert('Die Anfragedetails konnten nicht geladen werden. Bitte überprüfen Sie Ihre Internetverbindung.'));
            }

            function closeModal() {
                const modal = document.getElementById('detailModal');
                modal.style.display = 'none';
                modal.setAttribute('aria-hidden', 'true');
                try {
                    const prev = modal._prevFocus;
                    if (prev && typeof prev.focus === 'function') prev.focus();
                } catch (e) {}
            }

            window.closeModal = closeModal;

            window.onclick = function(event) {
                const modal = document.getElementById('detailModal');
                if (event.target === modal) {
                    closeModal();
                }
            }

            // close modal on Escape and basic focus trap
            document.addEventListener('keydown', function(e) {
                const modal = document.getElementById('detailModal');
                if (!modal || modal.style.display !== 'block') return;
                if (e.key === 'Escape') {
                    closeModal();
                }
                if (e.key === 'Tab') {
                    const focusable = modal.querySelectorAll('a[href], button:not([disabled]), textarea, input, select, [tabindex]:not([tabindex="-1"])');
                    if (focusable.length === 0) {
                        e.preventDefault();
                        return;
                    }
                    const first = focusable[0];
                    const last = focusable[focusable.length - 1];
                    if (e.shiftKey && document.activeElement === first) {
                        e.preventDefault();
                        last.focus();
                    } else if (!e.shiftKey && document.activeElement === last) {
                        e.preventDefault();
                        first.focus();
                    }
                }
            });
        })();
    </script>
</body>
</html>