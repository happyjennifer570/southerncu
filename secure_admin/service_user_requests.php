<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../inc/conn.php';

/* =========================
   HELPERS
========================= */

function srEscape($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function srAmount($raw) {
    $clean = str_replace(',', '', trim((string)$raw));

    if ($clean === '' || !is_numeric($clean)) {
        return 0.0;
    }

    return round((float)$clean, 2);
}

function srSymbol($rawCurrency) {

    $symbols = [
        'AFN' => '؋', 'ALL' => 'L', 'DZD' => 'دج', 'ARS' => '$', 'AUD' => '$',
        'BRL' => 'R$', 'GBP' => '£', 'CAD' => '$', 'CNY' => '¥', 'CZK' => 'Kč',
        'DKK' => 'kr', 'EGP' => '£', 'EUR' => '€', 'GHS' => '₵', 'INR' => '₹',
        'IDR' => 'Rp', 'JPY' => '¥', 'KES' => 'KSh', 'MYR' => 'RM', 'MXN' => '$',
        'NGN' => '₦', 'NOK' => 'kr', 'PKR' => '₨', 'PHP' => '₱', 'QAR' => '﷼',
        'RUB' => '₽', 'SAR' => '﷼', 'SGD' => '$', 'ZAR' => 'R', 'KRW' => '₩',
        'SEK' => 'kr', 'CHF' => 'CHF', 'THB' => '฿', 'TRY' => '₺', 'AED' => 'د.إ',
        'USD' => '$'
    ];

    $parts = explode('-', (string)($rawCurrency ?: 'US Dollar - USD'));
    $code = strtoupper(trim(end($parts)));

    return $symbols[$code] ?? '$';
}

/* =========================
   SERVICES
   kind = debit  -> money leaves the account when approved
   kind = credit -> money is added to the account when approved
========================= */

$serviceMeta = [
        'venmo' => [
        'label' => 'Venmo transfer',
        'short' => 'Venmo',
        'type'  => 'Venmo transfer',
        'kind'  => 'debit',
        'color' => '#3d95ce',
        'bg'    => '#e7f2fa'
    ],
    'chime' => [
        'label' => 'Chime transfer',
        'short' => 'Chime',
        'type'  => 'Chime transfer',
        'kind'  => 'debit',
        'color' => '#1ec677',
        'bg'    => '#e5f9f0'
    ],
    'applecash' => [
        'label' => 'Apple Cash transfer',
        'short' => 'Apple Cash',
        'type'  => 'Apple Cash transfer',
        'kind'  => 'debit',
        'color' => '#111111',
        'bg'    => '#ececec'
    ],
    'googlepay' => [
        'label' => 'Google Pay transfer',
        'short' => 'Google Pay',
        'type'  => 'Google Pay transfer',
        'kind'  => 'debit',
        'color' => '#4285f4',
        'bg'    => '#e8f0fe'
    ],
        'cashapp' => [
        'label' => 'Cash App transfer',
        'short' => 'Cash App',
        'type'  => 'Cash App transfer',
        'kind'  => 'debit',
        'color' => '#00a844',
        'bg'    => '#e6f8ed'
    ],
    'zelle' => [
        'label' => 'Zelle transfer',
        'short' => 'Zelle',
        'type'  => 'Zelle transfer',
        'kind'  => 'debit',
        'color' => '#6d1ed4',
        'bg'    => '#f1e8fc'
    ],

    'electricity' => [
        'label' => 'Electricity bill',
        'short' => 'Electricity',
        'type'  => 'Bill payment',
        'kind'  => 'debit',
        'color' => '#e08a12',
        'bg'    => '#fff4e0'
    ],
    'paypal' => [
        'label' => 'PayPal transfer',
        'short' => 'PayPal',
        'type'  => 'PayPal transfer',
        'kind'  => 'debit',
        'color' => '#0879bd',
        'bg'    => '#e6f3fb'
    ],
    'investments' => [
        'label' => 'Investment',
        'short' => 'Investments',
        'type'  => 'Investment',
        'kind'  => 'debit',
        'color' => '#159b72',
        'bg'    => '#e7f7f1'
    ],
    'crypto_deposit' => [
        'label' => 'Crypto deposit',
        'short' => 'Crypto Deposit',
        'type'  => 'Crypto deposit',
        'kind'  => 'credit',
        'color' => '#e8820c',
        'bg'    => '#fff1e3'
    ]
];

/* =========================
   MAKE SURE THE TABLE EXISTS
========================= */

try {
    mysqli_query($conn, "
        CREATE TABLE IF NOT EXISTS service_requests (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            service VARCHAR(40) NOT NULL,
            reference VARCHAR(30) NOT NULL,
            amount DECIMAL(20,8) NOT NULL DEFAULT 0,
            details TEXT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'pending',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_user (user_id),
            KEY idx_service (service)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
} catch (Throwable $e) {
    // Table already exists or the host blocks CREATE TABLE.
}

/* =========================
   WHICH CUSTOMER?
========================= */

if (!isset($_GET['id']) || !ctype_digit((string)$_GET['id']) || (int)$_GET['id'] <= 0) {
    header("Location: service_users.php");
    exit();
}

$customerId = (int)$_GET['id'];

$stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $customerId);
mysqli_stmt_execute($stmt);
$customer = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$customer) {
    die("Customer not found.");
}

$customerName = trim(($customer['first_name'] ?? '') . ' ' . ($customer['last_name'] ?? ''));
$customerName = $customerName !== '' ? $customerName : 'Unknown customer';
$symbol = srSymbol($customer['currency'] ?? '');

/* =========================
   PROCESS ONE REQUEST
   Everything happens inside one database transaction:
   if anything fails, nothing is changed.
========================= */

function srProcess($conn, $requestId, $expectedUserId, $action, $note, $creditRaw, $serviceMeta) {

    try {

        mysqli_begin_transaction($conn);

        /* Lock the request so it cannot be processed twice */
        $stmt = mysqli_prepare($conn, "SELECT * FROM service_requests WHERE id = ? FOR UPDATE");
        mysqli_stmt_bind_param($stmt, "i", $requestId);
        mysqli_stmt_execute($stmt);
        $req = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if (!$req) {
            throw new Exception("Request not found.");
        }

        /* Safety: the request must belong to the customer on this page */
        if ((int)$req['user_id'] !== (int)$expectedUserId) {
            throw new Exception("This request does not belong to this customer. Nothing was changed.");
        }

        if (strtolower($req['status']) !== 'pending') {
            throw new Exception("This request has already been processed.");
        }

        $details = json_decode($req['details'] ?? '', true);
        $details = is_array($details) ? $details : [];

        $cleanNote = trim($note);

        if (function_exists('mb_substr')) {
            $cleanNote = mb_substr($cleanNote, 0, 150);
        } else {
            $cleanNote = substr($cleanNote, 0, 150);
            $cleanNote = (string)iconv('UTF-8', 'UTF-8//IGNORE', $cleanNote);
        }

        if ($action === 'reject' && $cleanNote === '') {
            throw new Exception("Please enter a reason for rejecting this request. The customer will see it.");
        }

        $details['admin_note'] = $cleanNote;
        $details['processed_at'] = date('Y-m-d H:i:s');

        $newStatus = 'rejected';

        if ($action === 'approve') {

            $service = $req['service'];

            if (!isset($serviceMeta[$service])) {
                throw new Exception("Unknown service type.");
            }

            $meta = $serviceMeta[$service];
            $userId = (int)$req['user_id'];

            /* Lock the customer's account */
            $stmt = mysqli_prepare($conn, "SELECT balance FROM users WHERE id = ? FOR UPDATE");
            mysqli_stmt_bind_param($stmt, "i", $userId);
            mysqli_stmt_execute($stmt);
            $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);

            if (!$row) {
                throw new Exception("The customer account could not be found.");
            }

            $balance = (float)$row['balance'];

            if ($meta['kind'] === 'credit') {

                /* Crypto deposit: admin enters the value in the customer's currency */
                $amount = srAmount($creditRaw);

                if ($amount <= 0) {
                    throw new Exception("Enter the amount to credit, in the customer's account currency.");
                }

                $stmt = mysqli_prepare($conn, "UPDATE users SET balance = balance + ? WHERE id = ?");
                mysqli_stmt_bind_param($stmt, "di", $amount, $userId);

                if (!mysqli_stmt_execute($stmt)) {
                    throw new Exception("Unable to credit the customer's account.");
                }

                mysqli_stmt_close($stmt);

                $coin = preg_replace('/[^A-Za-z0-9 ]/', '', (string)($details['unit'] ?? 'Crypto'));
                $txnType = 'credit';
                $description = 'deposit from ' . $coin . ' | ' . $meta['type'];
                $details['credited_amount'] = $amount;

            } else {

                $amount = round((float)$req['amount'], 2);

                if ($amount <= 0) {
                    throw new Exception("The request amount is not valid.");
                }

                if ($amount > $balance) {
                    throw new Exception(
                        "The customer's balance (" . number_format($balance, 2) .
                        ") is lower than the request amount (" . number_format($amount, 2) . ")."
                    );
                }

                $stmt = mysqli_prepare($conn, "UPDATE users SET balance = balance - ? WHERE id = ?");
                mysqli_stmt_bind_param($stmt, "di", $amount, $userId);

                if (!mysqli_stmt_execute($stmt)) {
                    throw new Exception("Unable to debit the customer's account.");
                }

                mysqli_stmt_close($stmt);

                $txnType = 'debit';
                $description = $meta['label'] . ' ' . $req['reference'] . ' | ' . $meta['type'];
            }

            /* Record the transaction so it shows on the customer's dashboard */
            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO transactions
                    (user_id, transaction_type, amount, description, status, created_at)
                 VALUES (?, ?, ?, ?, 'completed', NOW())"
            );

            mysqli_stmt_bind_param($stmt, "isds", $userId, $txnType, $amount, $description);

            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception("Unable to record the transaction.");
            }

            $details['transaction_id'] = mysqli_insert_id($conn);
            mysqli_stmt_close($stmt);

            $newStatus = 'approved';
        }

        $json = json_encode($details, JSON_UNESCAPED_UNICODE);

        $stmt = mysqli_prepare($conn, "UPDATE service_requests SET status = ?, details = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "ssi", $newStatus, $json, $requestId);

        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception("Unable to update the request.");
        }

        mysqli_stmt_close($stmt);

        mysqli_commit($conn);

        return [true, $newStatus === 'approved'
            ? "Request approved and the account was updated."
            : "Request rejected."];

    } catch (Throwable $e) {

        try {
            mysqli_rollback($conn);
        } catch (Throwable $ignored) {
        }

        return [false, $e->getMessage()];
    }
}

/* =========================
   FILTER AND CSRF
========================= */

$allowedStatus = ['pending', 'approved', 'rejected', 'all'];

$statusFilter = $_GET['status'] ?? 'pending';
$statusFilter = in_array($statusFilter, $allowedStatus, true) ? $statusFilter : 'pending';

$page = max(1, (int)($_GET['page'] ?? 1));

if (empty($_SESSION['sr_csrf'])) {
    $_SESSION['sr_csrf'] = bin2hex(random_bytes(32));
}

$csrf = $_SESSION['sr_csrf'];

function srPageLink($id, $status, $page) {
    return 'service_user_requests.php?' . http_build_query([
        'id'     => $id,
        'status' => $status,
        'page'   => $page
    ]);
}

/* =========================
   HANDLE APPROVE / REJECT
========================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['sr_action'])) {

    $retStatus = $_POST['ret_status'] ?? 'pending';
    $retStatus = in_array($retStatus, $allowedStatus, true) ? $retStatus : 'pending';

    $retPage = max(1, (int)($_POST['ret_page'] ?? 1));

    $csrfOk = isset($_POST['csrf'], $_SESSION['sr_csrf'])
        && hash_equals($_SESSION['sr_csrf'], (string)$_POST['csrf']);

    $action = $_POST['sr_action'] ?? '';
    $requestId = (int)($_POST['request_id'] ?? 0);

    if (!$csrfOk) {

        $_SESSION['sur_flash'] = ['bad', 'Your session expired. Please try again.'];

    } elseif (!in_array($action, ['approve', 'reject'], true) || $requestId <= 0) {

        $_SESSION['sur_flash'] = ['bad', 'Invalid request.'];

    } else {

        list($ok, $message) = srProcess(
            $conn,
            $requestId,
            $customerId,
            $action,
            (string)($_POST['admin_note'] ?? ''),
            (string)($_POST['credit_amount'] ?? ''),
            $serviceMeta
        );

        $_SESSION['sur_flash'] = [$ok ? 'ok' : 'bad', $message];
    }

    header("Location: " . srPageLink($customerId, $retStatus, $retPage));
    exit();
}

$flash = $_SESSION['sur_flash'] ?? null;
unset($_SESSION['sur_flash']);

/* =========================
   COUNTS FOR THIS CUSTOMER
========================= */

$counts = ['pending' => 0, 'approved' => 0, 'rejected' => 0, 'all' => 0];

$stmt = mysqli_prepare($conn, "SELECT status, COUNT(*) AS c FROM service_requests WHERE user_id = ? GROUP BY status");
mysqli_stmt_bind_param($stmt, "i", $customerId);
mysqli_stmt_execute($stmt);
$countResult = mysqli_stmt_get_result($stmt);

while ($countRow = mysqli_fetch_assoc($countResult)) {
    $key = strtolower($countRow['status']);

    if (isset($counts[$key])) {
        $counts[$key] = (int)$countRow['c'];
    }

    $counts['all'] += (int)$countRow['c'];
}

mysqli_stmt_close($stmt);

/* =========================
   FETCH THIS CUSTOMER'S REQUESTS
========================= */

$limit = 15;

$total = $counts[$statusFilter];
$pages = max(1, (int)ceil($total / $limit));

if ($page > $pages) {
    $page = $pages;
}

$offset = ($page - 1) * $limit;

if ($statusFilter === 'all') {
    $stmt = mysqli_prepare(
        $conn,
        "SELECT * FROM service_requests WHERE user_id = ? ORDER BY id DESC LIMIT ? OFFSET ?"
    );
    mysqli_stmt_bind_param($stmt, "iii", $customerId, $limit, $offset);
} else {
    $stmt = mysqli_prepare(
        $conn,
        "SELECT * FROM service_requests WHERE user_id = ? AND status = ? ORDER BY id DESC LIMIT ? OFFSET ?"
    );
    mysqli_stmt_bind_param($stmt, "isii", $customerId, $statusFilter, $limit, $offset);
}

mysqli_stmt_execute($stmt);
$resultSet = mysqli_stmt_get_result($stmt);

$requests = [];

while ($row = mysqli_fetch_assoc($resultSet)) {
    $requests[] = $row;
}

mysqli_stmt_close($stmt);

$balance = (float)($customer['balance'] ?? 0);
$hiddenKeys = ['summary', 'unit', 'admin_note', 'processed_at', 'credited_amount', 'transaction_id'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#102f55">

    <title>Review Requests | Admin</title>

    <style>
        * {
            box-sizing: border-box;
        }

        html, body {
            min-height: 100%;
            margin: 0;
        }

        body {
            width: 100%;
            overflow-x: hidden;
            background: #f4f6f9;
            font-family: 'Segoe UI', Arial, sans-serif;
            color: #263445;
        }

        .main-content {
            margin-left: 260px;
            width: calc(100% - 260px);
            min-height: 100vh;
            padding: 95px 28px 0;
            display: flex;
            flex-direction: column;
            transition: .3s ease;
        }

        .main-content.full {
            margin-left: 0;
            width: 100%;
        }

        .main-content > .admin-footer {
            width: 100%;
            margin-top: auto;
        }

        .sr-wrapper {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto 30px;
        }

        .sr-back {
            display: inline-block;
            margin-bottom: 14px;
            color: #1f4e79;
            font-size: 14px;
            font-weight: 700;
            text-decoration: none;
        }

        .sr-back:hover {
            text-decoration: underline;
        }

        .cust-banner {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 18px;
            margin-bottom: 20px;
            padding: 20px 24px;
            border-radius: 16px;
            background: linear-gradient(125deg, #17456e 0%, #2366a0 100%);
            color: #fff;
            box-shadow: 0 10px 28px rgba(31, 78, 121, .15);
        }

        .cust-avatar {
            flex: 0 0 56px;
            width: 56px;
            height: 56px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: rgba(255, 255, 255, .18);
            font-size: 24px;
            font-weight: 800;
        }

        .cust-info {
            flex: 1 1 260px;
            min-width: 0;
        }

        .cust-label {
            font-size: 12px;
            letter-spacing: .8px;
            opacity: .8;
        }

        .cust-name {
            margin: 3px 0;
            font-size: 22px;
            font-weight: 800;
            overflow-wrap: anywhere;
        }

        .cust-meta {
            font-size: 13px;
            opacity: .9;
            overflow-wrap: anywhere;
        }

        .cust-balance {
            text-align: right;
        }

        .cust-balance small {
            display: block;
            font-size: 12px;
            opacity: .8;
        }

        .cust-balance strong {
            font-size: 24px;
            font-weight: 800;
        }

        .sr-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 18px;
        }

        .sr-tab {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 9px 14px;
            border: 1px solid #d9e3ec;
            border-radius: 9px;
            background: #fff;
            color: #42566d;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
        }

        .sr-tab span {
            padding: 1px 8px;
            border-radius: 20px;
            background: #edf2f7;
            font-size: 12px;
        }

        .sr-tab.active {
            background: #1f4e79;
            border-color: #1f4e79;
            color: #fff;
        }

        .sr-tab.active span {
            background: rgba(255, 255, 255, .22);
            color: #fff;
        }

        .sr-alert {
            margin-bottom: 18px;
            padding: 14px 18px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
            line-height: 1.5;
        }

        .sr-alert-ok {
            background: #e6f7ee;
            color: #0f7a58;
        }

        .sr-alert-bad {
            background: #fdeaea;
            color: #c0392b;
        }

        .sr-card {
            margin-bottom: 16px;
            padding: 20px;
            background: #fff;
            border: 1px solid #e7edf3;
            border-radius: 14px;
            box-shadow: 0 6px 22px rgba(31, 78, 121, .05);
        }

        .sr-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 16px;
        }

        .sr-service {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
        }

        .sr-ref {
            margin-left: 8px;
            color: #778496;
            font-size: 13px;
            font-weight: 600;
        }

        .sr-status {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
        }

        .sr-st-pending  { background: #fff3cd; color: #b8860b; }
        .sr-st-approved { background: #e6f7ee; color: #159b68; }
        .sr-st-rejected { background: #fdeaea; color: #d9534f; }

        .sr-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 14px 18px;
            margin-bottom: 16px;
        }

        .sr-item small {
            display: block;
            margin-bottom: 4px;
            color: #778496;
            font-size: 12px;
            font-weight: 600;
        }

        .sr-item strong {
            display: block;
            font-size: 14px;
            overflow-wrap: anywhere;
        }

        .sr-low {
            color: #d9534f;
        }

        .sr-details {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px 18px;
            margin-bottom: 16px;
            padding: 14px 16px;
            border-radius: 10px;
            background: #f8fafc;
        }

        .sr-details .sr-item strong {
            font-weight: 600;
        }

        .sr-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
        }

        .sr-actions input {
            flex: 1 1 180px;
            min-width: 0;
            height: 42px;
            padding: 0 12px;
            border: 1px solid #d9e3ec;
            border-radius: 9px;
            font-size: 14px;
        }

        .sr-btn {
            min-height: 42px;
            padding: 0 20px;
            border: none;
            border-radius: 9px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
        }

        .sr-btn-ok {
            background: #1f4e79;
            color: #fff;
        }

        .sr-btn-ok:hover {
            background: #163a5c;
        }

        .sr-btn-no {
            background: #fff;
            color: #d9534f;
            border: 1px solid #f1c7c5;
        }

        .sr-btn-no:hover {
            background: #d9534f;
            color: #fff;
        }

        .sr-done {
            font-size: 13px;
            color: #526174;
            line-height: 1.7;
        }

        .sr-empty {
            padding: 45px 20px;
            border-radius: 14px;
            background: #fff;
            border: 1px solid #e7edf3;
            text-align: center;
            color: #778496;
        }

        .sr-pager {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-top: 18px;
            font-size: 13px;
            color: #778496;
        }

        .sr-pager a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 36px;
            padding: 0 14px;
            margin-left: 6px;
            border: 1px solid #d9e3ec;
            border-radius: 8px;
            background: #fff;
            color: #1f4e79;
            font-weight: 600;
            text-decoration: none;
        }

        @media (max-width: 992px) {
            .main-content {
                margin-left: 0;
                width: 100%;
                padding: 90px 18px 25px;
            }

            .sr-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .cust-balance {
                text-align: left;
            }
        }

        @media (max-width: 600px) {
            .main-content {
                padding: 85px 12px 22px;
            }

            .cust-banner {
                padding: 16px;
            }

            .cust-name {
                font-size: 19px;
            }

            .sr-card {
                padding: 16px 14px;
            }

            .sr-grid,
            .sr-details {
                grid-template-columns: 1fr;
            }

            .sr-actions input,
            .sr-btn {
                width: 100%;
                flex: 1 1 100%;
            }

            .sr-actions input {
                font-size: 16px;
            }
        }
    </style>
</head>

<body>

<?php
require_once __DIR__ . '/inc/header.php';
require_once __DIR__ . '/inc/sidebar.php';
?>

<main class="main-content" id="mainContent">

    <div class="sr-wrapper">

        <a href="service_users.php" class="sr-back">&larr; Back to all customers</a>

        <div class="cust-banner">

            <div class="cust-avatar">
                <?php echo srEscape(strtoupper(substr($customerName, 0, 1))); ?>
            </div>

            <div class="cust-info">
                <div class="cust-label">REVIEWING REQUESTS FOR</div>
                <div class="cust-name"><?php echo srEscape($customerName); ?></div>
                <div class="cust-meta">
                    Account <?php echo srEscape($customer['account_number'] ?? ''); ?>
                    &middot; <?php echo srEscape($customer['email'] ?? ''); ?>
                </div>
            </div>

            <div class="cust-balance">
                <small>Current balance</small>
                <strong><?php echo srEscape($symbol . number_format($balance, 2)); ?></strong>
            </div>

        </div>

        <?php if ($flash): ?>
            <div class="sr-alert <?php echo $flash[0] === 'ok' ? 'sr-alert-ok' : 'sr-alert-bad'; ?>">
                <?php echo srEscape($flash[1]); ?>
            </div>
        <?php endif; ?>

        <div class="sr-tabs">
            <?php
            $tabs = [
                'pending'  => 'Pending',
                'approved' => 'Approved',
                'rejected' => 'Rejected',
                'all'      => 'All'
            ];

            foreach ($tabs as $tabKey => $tabLabel):
            ?>
                <a
                    href="<?php echo srEscape(srPageLink($customerId, $tabKey, 1)); ?>"
                    class="sr-tab <?php echo ($statusFilter === $tabKey) ? 'active' : ''; ?>"
                >
                    <?php echo srEscape($tabLabel); ?>
                    <span><?php echo (int)$counts[$tabKey]; ?></span>
                </a>
            <?php endforeach; ?>
        </div>

        <?php if (count($requests) === 0): ?>

            <div class="sr-empty">No requests found for this customer in this view.</div>

        <?php else: ?>

            <?php foreach ($requests as $r): ?>

                <?php
                $service = $r['service'];
                $meta = $serviceMeta[$service] ?? [
                    'short' => ucfirst($service),
                    'label' => ucfirst($service),
                    'kind'  => 'debit',
                    'color' => '#2366a0',
                    'bg'    => '#eaf2fa'
                ];

                $details = json_decode($r['details'] ?? '', true);
                $details = is_array($details) ? $details : [];

                $status = strtolower($r['status']);
                $amount = (float)$r['amount'];
                $isCredit = (($meta['kind'] ?? 'debit') === 'credit');

                if (!empty($details['unit'])) {
                    $amountText = rtrim(rtrim(number_format($amount, 8, '.', ','), '0'), '.') . ' ' . $details['unit'];
                } else {
                    $amountText = $symbol . number_format($amount, 2);
                }

                $balanceAfter = $balance - $amount;

                if ($isCredit) {
                    $confirmText = 'Approve and CREDIT the account of ' . $customerName
                        . ' (' . ($customer['account_number'] ?? '') . ')?'
                        . "\n\nHave you confirmed the deposit in your wallet?";
                } else {
                    $confirmText = 'Approve and DEBIT ' . $amountText . ' from the account of '
                        . $customerName . ' (' . ($customer['account_number'] ?? '') . ')?';
                }

                $rejectText = 'Reject this request from ' . $customerName . '?';
                ?>

                <div class="sr-card">

                    <div class="sr-head">

                        <div>
                            <span class="sr-service" style="background: <?php echo srEscape($meta['bg']); ?>; color: <?php echo srEscape($meta['color']); ?>;">
                                <?php echo srEscape($meta['short']); ?>
                            </span>
                            <span class="sr-ref"><?php echo srEscape($r['reference']); ?></span>
                        </div>

                        <span class="sr-status sr-st-<?php echo srEscape($status); ?>">
                            <?php echo srEscape(ucfirst($status)); ?>
                        </span>

                    </div>

                    <div class="sr-grid">

                        <div class="sr-item">
                            <small><?php echo $isCredit ? 'Amount sent' : 'Amount requested'; ?></small>
                            <strong><?php echo srEscape($amountText); ?></strong>
                        </div>

                        <div class="sr-item">
                            <small>Submitted</small>
                            <strong><?php echo srEscape(date('d M Y, h:i A', strtotime($r['created_at']))); ?></strong>
                        </div>

                        <?php if ($status === 'pending' && !$isCredit): ?>
                            <div class="sr-item">
                                <small>Balance after approval</small>
                                <strong class="<?php echo ($balanceAfter < 0) ? 'sr-low' : ''; ?>">
                                    <?php echo ($balanceAfter < 0)
                                        ? 'Not enough balance'
                                        : srEscape($symbol . number_format($balanceAfter, 2)); ?>
                                </strong>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($details['summary'])): ?>
                            <div class="sr-item" style="grid-column: 1 / -1;">
                                <small>Summary</small>
                                <strong><?php echo srEscape($details['summary']); ?></strong>
                            </div>
                        <?php endif; ?>

                    </div>

                    <?php
                    $shown = [];

                    foreach ($details as $dKey => $dValue) {
                        if (in_array($dKey, $hiddenKeys, true) || $dValue === '' || $dValue === null || is_array($dValue)) {
                            continue;
                        }

                        $shown[$dKey] = $dValue;
                    }
                    ?>

                    <?php if (count($shown) > 0): ?>
                        <div class="sr-details">
                            <?php foreach ($shown as $dKey => $dValue): ?>
                                <div class="sr-item">
                                    <small><?php echo srEscape(ucwords(str_replace('_', ' ', $dKey))); ?></small>
                                    <strong><?php echo srEscape($dValue); ?></strong>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($status === 'pending'): ?>

                        <form method="POST" action="<?php echo srEscape(srPageLink($customerId, $statusFilter, $page)); ?>" class="sr-actions">

                            <input type="hidden" name="csrf" value="<?php echo srEscape($csrf); ?>">
                            <input type="hidden" name="request_id" value="<?php echo (int)$r['id']; ?>">
                            <input type="hidden" name="ret_status" value="<?php echo srEscape($statusFilter); ?>">
                            <input type="hidden" name="ret_page" value="<?php echo (int)$page; ?>">

                            <?php if ($isCredit): ?>
                                <input
                                    type="text"
                                    name="credit_amount"
                                    inputmode="decimal"
                                    placeholder="Amount to credit (<?php echo srEscape($symbol); ?>)"
                                    required
                                >
                            <?php endif; ?>

                            <input type="text" name="admin_note" maxlength="150" placeholder="Note shown to the customer (required to reject)">

                            <button
                                type="submit"
                                name="sr_action"
                                value="approve"
                                class="sr-btn sr-btn-ok"
                                data-confirm="<?php echo srEscape($confirmText); ?>"
                                onclick="return confirm(this.getAttribute('data-confirm'));"
                            >
                                Approve
                            </button>

                            <button
                                type="submit"
                                name="sr_action"
                                value="reject"
                                class="sr-btn sr-btn-no"
                                formnovalidate
                                data-confirm="<?php echo srEscape($rejectText); ?>"
                                onclick="var f=this.form.elements['admin_note'];if(f.value.trim()===''){var r=prompt('Why are you rejecting this request? The customer will see this reason.');if(!r||r.trim()===''){return false;}f.value=r.trim().substring(0,150);}return confirm(this.getAttribute('data-confirm'));"
                            >
                                Reject
                            </button>

                        </form>

                    <?php else: ?>

                        <div class="sr-done">
                            <?php if (!empty($details['processed_at'])): ?>
                                Processed: <?php echo srEscape(date('d M Y, h:i A', strtotime($details['processed_at']))); ?><br>
                            <?php endif; ?>

                            <?php if (isset($details['credited_amount'])): ?>
                                Credited: <?php echo srEscape($symbol . number_format((float)$details['credited_amount'], 2)); ?><br>
                            <?php endif; ?>

                            <?php if (!empty($details['transaction_id'])): ?>
                                Transaction ID: <?php echo (int)$details['transaction_id']; ?><br>
                            <?php endif; ?>

                            <?php if (!empty($details['admin_note'])): ?>
                                Note: <?php echo srEscape($details['admin_note']); ?>
                            <?php endif; ?>
                        </div>

                    <?php endif; ?>

                </div>

            <?php endforeach; ?>

            <div class="sr-pager">

                <div>Page <?php echo (int)$page; ?> of <?php echo (int)$pages; ?> &middot; <?php echo (int)$total; ?> request(s)</div>

                <div>
                    <?php if ($page > 1): ?>
                        <a href="<?php echo srEscape(srPageLink($customerId, $statusFilter, $page - 1)); ?>">Previous</a>
                    <?php endif; ?>

                    <?php if ($page < $pages): ?>
                        <a href="<?php echo srEscape(srPageLink($customerId, $statusFilter, $page + 1)); ?>">Next</a>
                    <?php endif; ?>
                </div>

            </div>

        <?php endif; ?>

    </div>

    <?php require_once __DIR__ . '/inc/footer.php'; ?>

</main>

</body>
</html>