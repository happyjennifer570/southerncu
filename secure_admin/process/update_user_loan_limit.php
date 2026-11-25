
<?php
session_start();
require_once __DIR__ . '/../../inc/conn.php';

/* ADMIN CHECK */
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit();
}

/* GET FORM DATA */
$user_id = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;

$loan_min = (isset($_POST['loan_min']) && trim($_POST['loan_min']) !== '')
    ? floatval($_POST['loan_min'])
    : null;

$loan_max = (isset($_POST['loan_max']) && trim($_POST['loan_max']) !== '')
    ? floatval($_POST['loan_max'])
    : null;

/* VALIDATE USER */
if ($user_id <= 0) {
    die("Invalid user selected.");
}

/* VALIDATE AMOUNTS */
if (($loan_min !== null && $loan_min < 0) ||
    ($loan_max !== null && $loan_max < 0)) {
    die("Loan limits cannot be negative.");
}

if ($loan_min !== null && $loan_max !== null && $loan_min > $loan_max) {
    die("Minimum loan amount cannot be greater than maximum loan amount.");
}

/* CHECK USER EXISTS */
$check = $conn->prepare("SELECT id FROM users WHERE id = ?");
$check->bind_param("i", $user_id);
$check->execute();
$result = $check->get_result();

if ($result->num_rows === 0) {
    die("User not found.");
}
$check->close();

/* UPDATE USER LOAN LIMITS */
$stmt = $conn->prepare("
    UPDATE users
    SET loan_min = ?, loan_max = ?
    WHERE id = ?
");

$stmt->bind_param("ddi", $loan_min, $loan_max, $user_id);

if (!$stmt->execute()) {
    die("Unable to update loan limits: " . $stmt->error);
}

$stmt->close();

header("Location: ../user_loan_settings.php?success=1");
exit();
?>
