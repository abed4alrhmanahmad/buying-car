<?php
include "security.php";
header('Content-Type: application/json; charset=utf-8');

if (!isAdmin()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}


if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid ID']);
    exit();
}

include "connection.php";

$id = intval($_GET['id']);

$stmt = mysqli_prepare($con, "SELECT * FROM customer_requests WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if ($row = mysqli_fetch_assoc($result)) {
    $images = [];
$imgStmt = mysqli_prepare($con, "SELECT image_path FROM request_images WHERE request_id = ?");
mysqli_stmt_bind_param($imgStmt, "i", $row['id']);
mysqli_stmt_execute($imgStmt);
$imgResult = mysqli_stmt_get_result($imgStmt);
while ($imgRow = mysqli_fetch_assoc($imgResult)) {
        $imgPath = $imgRow['image_path'];
        if (strpos($imgPath, 'uploads/') !== 0) {
            $imgPath = 'uploads/' . ltrim($imgPath, '/');
        }
        $images[] = $imgPath;
    }
    $row['images'] = $images;
    echo json_encode([
        'success' => true,
        'request' => $row
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Request not found'
    ]);
}

mysqli_stmt_close($stmt);
if (isset($imgStmt)) { mysqli_stmt_close($imgStmt); }
mysqli_close($con);
exit();
?>