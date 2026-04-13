<?php
header('Content-Type: application/json');
include "security.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Ungültige Anfragemethode']);
    exit();
}

if (!isAdmin()) {
    echo json_encode(['success' => false, 'error' => 'Nicht autorisiert']);
    exit();
}

if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
    echo json_encode(['success' => false, 'error' => 'Fehlende oder ungültige Anfrage-ID']);
    exit();
}

$id = intval($_POST['id']);

require_once 'connection.php';
if (!$con) {
    echo json_encode(['success' => false, 'error' => 'Datenbankverbindung fehlgeschlagen']);
    exit();
}

$images = [];
$sel = mysqli_prepare($con, 'SELECT image_path FROM request_images WHERE request_id = ?');
mysqli_stmt_bind_param($sel, 'i', $id);
mysqli_stmt_execute($sel);
$res = mysqli_stmt_get_result($sel);
while ($row = mysqli_fetch_assoc($res)) {
    $images[] = $row['image_path'];
}
mysqli_stmt_close($sel);

foreach ($images as $img) {
    if (strpos($img, 'uploads/') !== 0) continue;
    if (is_file($img)) {
        @unlink($img);
    }
}

$delImgs = mysqli_prepare($con, 'DELETE FROM request_images WHERE request_id = ?');
mysqli_stmt_bind_param($delImgs, 'i', $id);
mysqli_stmt_execute($delImgs);
mysqli_stmt_close($delImgs);

$delReq = mysqli_prepare($con, 'DELETE FROM customer_requests WHERE id = ?');
mysqli_stmt_bind_param($delReq, 'i', $id);
mysqli_stmt_execute($delReq);
$affected = mysqli_stmt_affected_rows($delReq);
mysqli_stmt_close($delReq);

echo json_encode(['success' => $affected > 0]);
