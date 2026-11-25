<?php
/*
|--------------------------------------------------------------------------
| MARK THE CUSTOMER'S OWN TRANSFER AS PENDING (WAITING FOR A CODE)
|--------------------------------------------------------------------------
| - requires a logged-in customer
| - only touches that customer's own transfer
| - never reopens a transfer that is already successful or failed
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

if ($id <= 0) {
    echo json_encode(['ok' => false]);
    exit();
}

try {

    $stmt = mysqli_prepare(
        $conn,
        "SELECT status FROM transfer_requests WHERE id = ? AND user_id = ? LIMIT 1"
    );

    mysqli_stmt_bind_param($stmt, "ii", $id, $user_id);
    mysqli_stmt_execute($stmt);

    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$row || in_array($row['status'], ['successful', 'failed'], true)) {
        echo json_encode(['ok' => false]);
        exit();
    }

    $stmt = mysqli_prepare(
        $conn,
        "UPDATE transfer_requests SET status = 'pending'
         WHERE id = ? AND user_id = ? AND status NOT IN ('successful', 'failed')"
    );

    mysqli_stmt_bind_param($stmt, "ii", $id, $user_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    $stmt = mysqli_prepare(
        $conn,
        "UPDATE transactions SET status = 'pending'
         WHERE transfer_id = ? AND user_id = ? AND status NOT IN ('completed', 'failed')"
    );

    mysqli_stmt_bind_param($stmt, "ii", $id, $user_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    echo json_encode(['ok' => true]);

} catch (Throwable $e) {

    echo json_encode(['ok' => false]);
}