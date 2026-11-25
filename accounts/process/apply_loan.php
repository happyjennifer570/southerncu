
<?php
session_start();

require_once __DIR__ . '/../../inc/conn.php';
require_once __DIR__ . '/email_alert.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$user_id = (int) $_SESSION['user_id'];

/* FETCH GENERAL LOAN SETTINGS */
$settingsQ = mysqli_query($conn, "
    SELECT min_amount, max_amount
    FROM loan_settings
    LIMIT 1
");

if (!$settingsQ) {
    die("Unable to load general loan settings.");
}

$settings = mysqli_fetch_assoc($settingsQ);

if (!$settings) {
    die("Loan settings are not available. Please contact the bank.");
}

/* FETCH CUSTOMER AND INDIVIDUAL LIMITS */
$userStmt = $conn->prepare("
    SELECT first_name, last_name, email, loan_min, loan_max
    FROM users
    WHERE id = ?
    LIMIT 1
");

$userStmt->bind_param("i", $user_id);
$userStmt->execute();

$userResult = $userStmt->get_result();
$user = $userResult->fetch_assoc();

$userStmt->close();

if (!$user) {
    die("ERROR: User not found.");
}

/* GENERAL DEFAULT LIMITS */
$defaultMin = (float) $settings['min_amount'];
$defaultMax = (float) $settings['max_amount'];

/* CUSTOMER INDIVIDUAL LIMITS */
$individualMin = $user['loan_min'];
$individualMax = $user['loan_max'];

/*
 * Individual limits take priority when they are not NULL
 * or blank. Otherwise, use the general bank limits.
 * Zero is treated as a valid individual value.
 */
$minLoan = (
    $individualMin !== null && trim((string)$individualMin) !== ''
)
    ? (float) $individualMin
    : $defaultMin;

$maxLoan = (
    $individualMax !== null && trim((string)$individualMax) !== ''
)
    ? (float) $individualMax
    : $defaultMax;

/* CHECK CONFIGURATION */
if ($minLoan < 0 || $maxLoan < 0 || $minLoan > $maxLoan) {
    die("The loan limits are incorrectly configured. Please contact the bank.");
}

/* GET FORM INPUT */
$amount = isset($_POST['amount']) && is_numeric($_POST['amount'])
    ? (float) $_POST['amount']
    : 0;

$duration = isset($_POST['duration'])
    ? (int) $_POST['duration']
    : 0;

$interest = isset($_POST['interest']) && is_numeric($_POST['interest'])
    ? (float) $_POST['interest']
    : 0;

/* VALIDATE INPUT */
if (!isset($_POST['amount'], $_POST['duration'], $_POST['interest']) ||
    !is_numeric($_POST['amount']) ||
    !is_numeric($_POST['duration']) ||
    !is_numeric($_POST['interest']) ||
    $amount <= 0 ||
    $duration <= 0 ||
    $interest <= 0) {

    die("ERROR: Invalid loan input.");
}

/* MINIMUM LOAN CHECK */
if ($amount < $minLoan) {
    die(
        "Minimum loan amount allowed is $" .
        number_format($minLoan, 2)
    );
}

/* MAXIMUM LOAN CHECK */
if ($amount > $maxLoan) {
    die(
        "Maximum loan amount allowed is $" .
        number_format($maxLoan, 2)
    );
}

/* CUSTOMER NAME */
$fullName = trim($user['first_name'] . ' ' . $user['last_name']);

/* LOAN CALCULATIONS */
$interestAmount = ($amount * $interest) / 100;
$total_payable = $amount + $interestAmount;
$monthly_payment = $total_payable / $duration;

/* LOAN DEFAULT VALUES */
$status = 'pending';
$remaining_balance = $total_payable;

/* INSERT LOAN */
$stmt = $conn->prepare("
    INSERT INTO loans (
        user_id,
        amount,
        duration,
        interest_rate,
        total_payable,
        monthly_payment,
        remaining_balance,
        status,
        created_at
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
");

if (!$stmt) {
    die("Unable to prepare loan request: " . $conn->error);
}

$stmt->bind_param(
    "ididddds",
    $user_id,
    $amount,
    $duration,
    $interest,
    $total_payable,
    $monthly_payment,
    $remaining_balance,
    $status
);

if (!$stmt->execute()) {
    die("SQL ERROR: " . $stmt->error);
}

$stmt->close();

/* EMAIL NOTIFICATION */
$body = "
Dear " . htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') . ",<br><br>

Your loan request has been successfully submitted and is now under review.<br><br>

<b>Loan Amount:</b> $" . number_format($amount, 2) . "<br>
<b>Interest Rate:</b> " . number_format($interest, 2) . "%<br>
<b>Duration:</b> " . $duration . " months<br>
<b>Total Repayable:</b> $" . number_format($total_payable, 2) . "<br>
<b>Monthly Payment:</b> $" . number_format($monthly_payment, 2) . "<br><br>

You will be notified once your loan is approved.<br><br>

Thank you for banking with Southern Wells Credit Union.
";

sendBankMail(
    $user['email'],
    "Loan Request Received",
    "Loan Application Submitted",
    $body
);

/* REDIRECT */
header("Location: ../loan.php");
exit();
?>
