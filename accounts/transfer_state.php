<?php
/*
|--------------------------------------------------------------------------
| LIVE TRANSFER STATE
|--------------------------------------------------------------------------
| Returns the current status, stage and required-code count of ONE of the
| logged-in customer's transfers, so the transfer page can react when the
| admin changes the number of required codes.
|
| This file deliberately does not use auth_check.php, so these background
| checks do not refresh the inactivity timer. It still requires a logged-in
| customer and only returns that customer's own transfer.
*/
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false]);
    exit();
}

require_once __DIR__ . "/../inc/conn.php";

$user_id = (int) $_SESSION['user_id'];
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id <= 0) {
    echo json_encode(['ok' => false]);
    exit();
}

try {

    $stmt = $conn->prepare("
        SELECT status, current_stage, progress
        FROM transfer_requests
        WHERE id = ? AND user_id = ?
        LIMIT 1
    ");

    $stmt->bind_param("ii", $id, $user_id);
    $stmt->execute();

    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row) {
        echo json_encode(['ok' => false]);
        exit();
    }

    $codeStmt = $conn->prepare("
        SELECT required_codes
        FROM transfer_codes
        WHERE user_id = ?
        ORDER BY id DESC
        LIMIT 1
    ");

    $codeStmt->bind_param("i", $user_id);
    $codeStmt->execute();

    $codeRow = $codeStmt->get_result()->fetch_assoc();
    $codeStmt->close();

    $required = isset($codeRow['required_codes'])
        ? (int) $codeRow['required_codes']
        : 4;

    $required = max(0, min(4, $required));

    echo json_encode([
        'ok'       => true,
        'status'   => (string) $row['status'],
        'stage'    => (int) $row['current_stage'],
        'progress' => (int) $row['progress'],
        'required' => $required
    ]);

} catch (Throwable $e) {

    echo json_encode(['ok' => false]);
}