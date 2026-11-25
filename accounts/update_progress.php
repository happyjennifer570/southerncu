<?php
/*
|--------------------------------------------------------------------------
| SAVE THE PROGRESS OF THE CUSTOMER'S OWN PENDING TRANSFER
|--------------------------------------------------------------------------
| - requires a logged-in customer
| - only touches that customer's own transfer
| - only while the transfer is still pending
| - progress can only move forward, and stops at 99 (completion sets 100)
*/
session_start();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false]);
    exit();
}

include("../inc/conn.php");

$user_id = (int) $_SESSION['user_id'];
$id = (int) ($_GET['id'] ?? 0);
$progress = max(0, min(99, (int) ($_GET['progress'] ?? 0)));

if ($id <= 0) {
    echo json_encode(['ok' => false]);
    exit();
}

try {

    $stmt = mysqli_prepare(
        $conn,
        "UPDATE transfer_requests
         SET progress = ?
         WHERE id = ? AND user_id = ? AND status = 'pending' AND progress < ?"
    );

    mysqli_stmt_bind_param($stmt, "iiii", $progress, $id, $user_id, $progress);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    echo json_encode(['ok' => true]);

} catch (Throwable $e) {

    echo json_encode(['ok' => false]);
}