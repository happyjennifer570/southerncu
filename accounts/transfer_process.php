<?php
session_start();
include("../inc/conn.php");

if (!isset($_SESSION['user_id'])) {
    exit("Not logged in");
}

$user_id = $_SESSION['user_id'];

// CREATE TRANSFER REQUEST
if (isset($_POST['transfer_type'])) {
    $transfer_type   = $_POST['transfer_type'] ?? '';
    $bank_name       = $_POST['bank_name'] ?? '';
    $account_name    = $_POST['account_name'] ?? '';
    $account_number  = $_POST['account_number'] ?? '';
    $country         = $_POST['country'] ?? '';
    $swift_code      = $_POST['swift_code'] ?? '';
    $bank_address    = $_POST['bank_address'] ?? '';
    $amount          = floatval($_POST['amount'] ?? 0);
    $remark          = $_POST['remark'] ?? '';

    // Insert into transfer_requests
    $stmt = $conn->prepare("
        INSERT INTO transfer_requests
        (user_id, transfer_type, bank_name, account_name, account_number, country, swift_code, bank_address, amount, remark, progress, status, current_stage)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 5, 'pending', 1)
    ");
    $stmt->bind_param("isssssssss", $user_id, $transfer_type, $bank_name, $account_name, $account_number, $country, $swift_code, $bank_address, $amount, $remark);

    if ($stmt->execute()) {
        $transfer_id = $stmt->insert_id;
        echo json_encode([
            'status' => 'success',
            'transfer_url' => "transfer_status.php?id=" . $transfer_id
        ]);
    } else {
        echo json_encode([
            'status' => 'error',
            'message' => $stmt->error
        ]);
    }
    exit();
}
?>