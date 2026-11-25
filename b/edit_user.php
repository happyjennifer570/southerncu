<?php
session_start();

// Stop the browser showing this page from cache after logout
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

/*
|--------------------------------------------------------------------------
| CUSTOMER AUTHENTICATION
|--------------------------------------------------------------------------
*/
require_once __DIR__ . "/inc/auth_check.php";

/*
|--------------------------------------------------------------------------
| LOGIN TIME
|--------------------------------------------------------------------------
| Best practice: set $_SESSION['login_time'] = time(); in login.php right
| after a successful login. If it is missing, the first dashboard visit of
| the session is used instead.
*/
if (empty($_SESSION['login_time'])) {
    $_SESSION['login_time'] = time();
}
$loginTime = (int)$_SESSION['login_time'];

/*
|--------------------------------------------------------------------------
| PENDING TRANSACTION PROCESSOR
|--------------------------------------------------------------------------
| Existing scheduled 24-hour / 48-hour processing is preserved.
*/
ob_start();
include __DIR__ . "/process/check_pending.php";
ob_end_clean();

/*
|--------------------------------------------------------------------------
| WEBSITE SETTINGS
|--------------------------------------------------------------------------
*/
$settingsResult = mysqli_query($conn, "SELECT * FROM website LIMIT 1");
$settings = $settingsResult ? mysqli_fetch_assoc($settingsResult) : [];

/*
|--------------------------------------------------------------------------
| CUSTOMER DETAILS
|--------------------------------------------------------------------------
*/
$user_id = (int) $_SESSION['user_id'];

$userStmt = mysqli_prepare($conn, "SELECT * FROM users WHERE id = ? LIMIT 1");

if (!$userStmt) {
    die("Unable to retrieve customer information.");
}

mysqli_stmt_bind_param($userStmt, "i", $user_id);
mysqli_stmt_execute($userStmt);

$userResult = mysqli_stmt_get_result($userStmt);
$user = mysqli_fetch_assoc($userResult);

mysqli_stmt_close($userStmt);

if (!$user) {
    session_unset();
    session_destroy();
    header("Location: ../login.php");
    exit();
}

/*
|--------------------------------------------------------------------------
| SAFE OUTPUT HELPER
|--------------------------------------------------------------------------
*/
function dashboardEscape($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/*
|--------------------------------------------------------------------------
| SETTINGS YOU MAY WANT TO CHANGE
|--------------------------------------------------------------------------
| Reference prefix shown on transactions. It is still "BRK" so it matches
| your receipt pages. Change it here AND on the receipt pages together
| (for example to "FIN") so customers never see two different prefixes.
*/
$referencePrefix = 'BRK';

/*
|--------------------------------------------------------------------------
| FINANCIAL SERVICES
|--------------------------------------------------------------------------
| Each service points to a page file in this same folder.
|
|  - While the file does NOT exist, the tile shows "Coming soon".
|  - The moment you upload the file, the tile becomes a working link.
|
| To add another service, copy one line and change the values.
| 'color' is the icon colour, 'icon' is any Bootstrap Icons name.
*/
$financialServices = [
    [
        'title' => 'Electricity',
        'icon'  => 'bi-lightning-charge',
        'color' => '#e99a24',
        'file'  => 'electricity.php'
    ],
    [
        'title' => 'PayPal',
        'icon'  => 'bi-paypal',
        'color' => '#0879bd',
        'file'  => 'paypal.php'
    ],
    [
        'title' => 'Investments',
        'icon'  => 'bi-graph-up-arrow',
        'color' => '#159b72',
        'file'  => 'investments.php'
    ],
    [
        'title' => 'Crypto Deposit',
        'icon'  => 'bi-currency-bitcoin',
        'color' => '#f7931a',
        'file'  => 'crypto_deposit.php'
    ]
];

$hasComingSoon = false;

foreach ($financialServices as $serviceIndex => $service) {
    $isLive = is_file(__DIR__ . '/' . $service['file']);
    $financialServices[$serviceIndex]['live'] = $isLive;

    if (!$isLive) {
        $hasComingSoon = true;
    }
}

/*
|--------------------------------------------------------------------------
| CUSTOMER INFORMATION
|--------------------------------------------------------------------------
*/
$firstName = $user['first_name'] ?? 'Customer';
$lastName = $user['last_name'] ?? '';
$fullName = trim($firstName . ' ' . $lastName);

$accountType = $user['account_type'] ?? 'Personal';
$accountNumber = (string)($user['account_number'] ?? '');
$accountLastFour = substr($accountNumber, -4);
$accountMasked = '•••• •••• ' . $accountLastFour;

$balance = (float)($user['balance'] ?? 0);

/*
|--------------------------------------------------------------------------
| CURRENCY SYMBOL
|--------------------------------------------------------------------------
*/
$rawCurrency = $user['currency'] ?? 'US Dollar - USD';
$currencyParts = explode('-', $rawCurrency);
$currencyCode = strtoupper(trim(end($currencyParts)));

$symbols = [
    'AFN' => '؋',
    'ALL' => 'L',
    'DZD' => 'دج',
    'ARS' => '$',
    'AUD' => '$',
    'BRL' => 'R$',
    'GBP' => '£',
    'CAD' => '$',
    'CNY' => '¥',
    'CZK' => 'Kč',
    'DKK' => 'kr',
    'EGP' => '£',
    'EUR' => '€',
    'GHS' => '₵',
    'INR' => '₹',
    'IDR' => 'Rp',
    'JPY' => '¥',
    'KES' => 'KSh',
    'MYR' => 'RM',
    'MXN' => '$',
    'NGN' => '₦',
    'NOK' => 'kr',
    'PKR' => '₨',
    'PHP' => '₱',
    'QAR' => '﷼',
    'RUB' => '₽',
    'SAR' => '﷼',
    'SGD' => '$',
    'ZAR' => 'R',
    'KRW' => '₩',
    'SEK' => 'kr',
    'CHF' => 'CHF',
    'THB' => '฿',
    'TRY' => '₺',
    'AED' => 'د.إ',
    'USD' => '$'
];

$symbol = $symbols[$currencyCode] ?? '$';

$balanceText = $symbol . number_format($balance, 2);

/*
|--------------------------------------------------------------------------
| LOAN OVERVIEW
|--------------------------------------------------------------------------
*/
$loanOutstanding = 0;
$pendingLoans = 0;

$loanStmt = mysqli_prepare(
    $conn,
    "SELECT COALESCE(SUM(remaining_balance), 0) AS outstanding
     FROM loans
     WHERE user_id = ?
     AND status = 'approved'
     AND remaining_balance > 0"
);

if ($loanStmt) {
    mysqli_stmt_bind_param($loanStmt, "i", $user_id);
    mysqli_stmt_execute($loanStmt);

    $loanResult = mysqli_stmt_get_result($loanStmt);
    $loanData = mysqli_fetch_assoc($loanResult);

    $loanOutstanding = (float)($loanData['outstanding'] ?? 0);

    mysqli_stmt_close($loanStmt);
}

$pendingLoanStmt = mysqli_prepare(
    $conn,
    "SELECT COUNT(*) AS total
     FROM loans
     WHERE user_id = ?
     AND status = 'pending'"
);

if ($pendingLoanStmt) {
    mysqli_stmt_bind_param($pendingLoanStmt, "i", $user_id);
    mysqli_stmt_execute($pendingLoanStmt);

    $pendingLoanResult = mysqli_stmt_get_result($pendingLoanStmt);
    $pendingLoanData = mysqli_fetch_assoc($pendingLoanResult);

    $pendingLoans = (int)($pendingLoanData['total'] ?? 0);

    mysqli_stmt_close($pendingLoanStmt);
}

/*
|--------------------------------------------------------------------------
| MONEY IN / MONEY OUT THIS MONTH
|--------------------------------------------------------------------------
*/
$moneyIn = 0;
$moneyOut = 0;
$monthStart = date('Y-m-01 00:00:00');
$monthLabel = date('F');

$flowStmt = mysqli_prepare(
    $conn,
    "SELECT
        COALESCE(SUM(CASE WHEN LOWER(transaction_type) = 'credit' THEN amount ELSE 0 END), 0) AS money_in,
        COALESCE(SUM(CASE WHEN LOWER(transaction_type) = 'debit' THEN amount ELSE 0 END), 0) AS money_out
     FROM transactions
     WHERE user_id = ?
     AND LOWER(status) IN ('completed', 'successful')
     AND created_at >= ?"
);

if ($flowStmt) {
    mysqli_stmt_bind_param($flowStmt, "is", $user_id, $monthStart);
    mysqli_stmt_execute($flowStmt);

    $flowResult = mysqli_stmt_get_result($flowStmt);
    $flowData = mysqli_fetch_assoc($flowResult);

    $moneyIn = (float)($flowData['money_in'] ?? 0);
    $moneyOut = (float)($flowData['money_out'] ?? 0);

    mysqli_stmt_close($flowStmt);
}

/*
|--------------------------------------------------------------------------
| LOGIN INFORMATION
|--------------------------------------------------------------------------
*/
function getDashboardIP() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        return trim(explode(',', $_SERVER['HTTP_CLIENT_IP'])[0]);
    }

    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        return trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
    }

    return $_SERVER['REMOTE_ADDR'] ?? 'Unavailable';
}

function getDashboardDevice($ua) {

    $browser = 'Unknown browser';

    if (stripos($ua, 'Edg') !== false) {
        $browser = 'Edge';
    } elseif (stripos($ua, 'OPR') !== false || stripos($ua, 'Opera') !== false) {
        $browser = 'Opera';
    } elseif (stripos($ua, 'CriOS') !== false || stripos($ua, 'Chrome') !== false) {
        $browser = 'Chrome';
    } elseif (stripos($ua, 'FxiOS') !== false || stripos($ua, 'Firefox') !== false) {
        $browser = 'Firefox';
    } elseif (stripos($ua, 'Safari') !== false) {
        $browser = 'Safari';
    }

    $os = 'Unknown device';

    if (stripos($ua, 'Android') !== false) {
        $os = 'Android';
    } elseif (stripos($ua, 'iPhone') !== false || stripos($ua, 'iPad') !== false) {
        $os = 'iOS';
    } elseif (stripos($ua, 'Windows') !== false) {
        $os = 'Windows';
    } elseif (stripos($ua, 'Macintosh') !== false || stripos($ua, 'Mac OS') !== false) {
        $os = 'macOS';
    } elseif (stripos($ua, 'Linux') !== false) {
        $os = 'Linux';
    }

    return $browser . ' on ' . $os;
}

$ip = getDashboardIP();
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
$deviceText = getDashboardDevice($userAgent);

/*
|--------------------------------------------------------------------------
| RECENT TRANSACTIONS
|--------------------------------------------------------------------------
*/
$transactions = [];

$txnStmt = mysqli_prepare(
    $conn,
    "SELECT *
     FROM transactions
     WHERE user_id = ?
     ORDER BY created_at DESC, id DESC
     LIMIT 5"
);

if ($txnStmt) {
    mysqli_stmt_bind_param($txnStmt, "i", $user_id);
    mysqli_stmt_execute($txnStmt);

    $txnResult = mysqli_stmt_get_result($txnStmt);

    while ($row = mysqli_fetch_assoc($txnResult)) {
        $transactions[] = $row;
    }

    mysqli_stmt_close($txnStmt);
}

/*
|--------------------------------------------------------------------------
| SHARED HEADER AND SIDEBAR
|--------------------------------------------------------------------------
*/
require_once __DIR__ . "/inc/header.php";
require_once __DIR__ . "/inc/sidebar.php";
?>

<style>
/* =========================================================
   FINNET CUSTOMER DASHBOARD
========================================================= */

:root {
    --dash-primary: #2366a0;
    --dash-dark: #173b5c;
    --dash-blue-light: #eaf3fc;
    --dash-bg: #f7faff;
    --dash-white: #ffffff;
    --dash-text: #24384b;
    --dash-muted: #6f8094;
    --dash-border: #e5edf5;
    --dash-green: #159b72;
    --dash-red: #d9534f;
    --dash-orange: #e79a35;
}

body {
    background: var(--dash-bg);
    color: var(--dash-text);
    font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
}

.main {
    padding: 28px;
    padding-bottom: 35px;
}

.dashboard-container {
    width: 100%;
    max-width: 1450px;
    margin: 0 auto;
}

.dashboard-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    margin-bottom: 25px;
}

.dashboard-heading h2 {
    font-size: 25px;
    font-weight: 800;
    margin: 0;
    color: var(--dash-dark);
}

.dashboard-heading p {
    color: var(--dash-muted);
    font-size: 14px;
    margin: 7px 0 0;
}

.dashboard-date {
    background: #fff;
    border: 1px solid var(--dash-border);
    border-radius: 10px;
    padding: 10px 15px;
    color: var(--dash-muted);
    font-size: 13px;
    white-space: nowrap;
}

/* BALANCE CARD */

.balance-card {
    position: relative;
    overflow: hidden;
    min-height: 235px;
    padding: 28px 30px;
    border-radius: 19px;
    color: #fff;
    background: linear-gradient(125deg, #17456e 0%, #2366a0 55%, #438cc3 100%);
    box-shadow: 0 12px 30px rgba(31, 78, 121, .13);
}

.balance-card::before {
    content: "";
    position: absolute;
    width: 260px;
    height: 260px;
    border: 1px solid rgba(255,255,255,.15);
    border-radius: 50%;
    right: -65px;
    top: -115px;
}

.balance-card::after {
    content: "";
    position: absolute;
    width: 210px;
    height: 210px;
    border: 1px solid rgba(255,255,255,.12);
    border-radius: 50%;
    right: 45px;
    bottom: -145px;
}

.balance-card-content {
    position: relative;
    z-index: 2;
}

.balance-top {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 15px;
}

.balance-label {
    color: rgba(255,255,255,.85);
    font-size: 13px;
    font-weight: 600;
}

.account-type-label {
    background: rgba(255,255,255,.15);
    border: 1px solid rgba(255,255,255,.23);
    border-radius: 30px;
    padding: 7px 12px;
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
}

.balance-amount-row {
    display: flex;
    align-items: center;
    gap: 12px;
    margin: 13px 0 19px;
}

.balance-amount {
    font-size: clamp(30px, 4vw, 43px);
    font-weight: 800;
    letter-spacing: -.8px;
    overflow-wrap: anywhere;
}

.balance-bottom {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    flex-wrap: wrap;
    gap: 15px;
}

.account-number-label {
    color: rgba(255,255,255,.8);
    font-size: 12px;
    margin-bottom: 6px;
}

.account-number-row {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
}

.account-number-value {
    font-size: 17px;
    font-weight: 700;
    letter-spacing: 2px;
    overflow-wrap: anywhere;
}

.balance-card-brand {
    font-size: 13px;
    font-weight: 800;
    letter-spacing: 1px;
    opacity: .95;
}

/* EYE AND COPY BUTTONS */

.eye-btn,
.copy-btn {
    flex: 0 0 auto;
    width: 34px;
    height: 34px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: 1px solid rgba(255,255,255,.28);
    border-radius: 50%;
    background: rgba(255,255,255,.15);
    color: #fff;
    font-size: 16px;
    cursor: pointer;
    transition: background .2s ease;
}

.eye-btn:hover,
.copy-btn:hover {
    background: rgba(255,255,255,.28);
}

/* SUMMARY CARDS */

.summary-card {
    background: #fff;
    border: 1px solid var(--dash-border);
    border-radius: 15px;
    padding: 20px;
    height: 100%;
    box-shadow: 0 5px 18px rgba(35, 75, 115, .045);
}

.summary-icon {
    width: 43px;
    height: 43px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 12px;
    font-size: 19px;
    margin-bottom: 15px;
}

.icon-blue {
    background: #eaf2fa;
    color: #2366a0;
}

.icon-green {
    background: #e7f7f1;
    color: #159b72;
}

.icon-orange {
    background: #fff4e5;
    color: #df8c20;
}

.summary-label {
    color: var(--dash-muted);
    font-size: 13px;
    font-weight: 600;
}

.summary-value {
    color: var(--dash-dark);
    font-size: 21px;
    font-weight: 800;
    margin-top: 5px;
    overflow-wrap: anywhere;
}

.summary-note {
    color: var(--dash-muted);
    font-size: 12px;
    margin-top: 6px;
}

.flow-item + .flow-item {
    margin-top: 10px;
}

.flow-label {
    color: var(--dash-muted);
    font-size: 12px;
    font-weight: 600;
}

.flow-value {
    font-size: 16px;
    font-weight: 800;
    overflow-wrap: anywhere;
}

.flow-in {
    color: var(--dash-green);
}

.flow-out {
    color: var(--dash-red);
}

/* SECTION CARDS */

.dashboard-card {
    background: #fff;
    border: 1px solid var(--dash-border);
    border-radius: 15px;
    padding: 22px;
    height: 100%;
    box-shadow: 0 5px 18px rgba(35, 75, 115, .045);
}

.card-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 20px;
}

.card-heading h5 {
    margin: 0;
    font-size: 16px;
    font-weight: 800;
    color: var(--dash-dark);
}

.card-heading a {
    color: var(--dash-primary);
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
}

.card-heading a:hover {
    text-decoration: underline;
}

.card-heading-note {
    color: var(--dash-muted);
    font-size: 12px;
}

/* QUICK ACTIONS */

.quick-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 13px;
}

.quick-action {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 10px;
    min-height: 105px;
    padding: 14px 8px;
    border: 1px solid var(--dash-border);
    border-radius: 13px;
    text-decoration: none;
    color: var(--dash-text);
    text-align: center;
    transition: .2s ease;
    background: #fff;
}

.quick-action:hover {
    border-color: #c8d9e9;
    background: #f8fbff;
    transform: translateY(-2px);
    color: var(--dash-primary);
}

.quick-action-icon {
    width: 42px;
    height: 42px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 19px;
}

/* Individual quick-action colors */

.quick-action:nth-child(1) .quick-action-icon {
    background: #e8f2ff;
    color: #2475d0;
}

.quick-action:nth-child(2) .quick-action-icon {
    background: #e9f8f1;
    color: #159b72;
}

.quick-action:nth-child(3) .quick-action-icon {
    background: #f0eaff;
    color: #7955c7;
}

.quick-action:nth-child(4) .quick-action-icon {
    background: #fff2e5;
    color: #e28a25;
}

.quick-action span {
    font-size: 13px;
    font-weight: 700;
}

/* FINANCIAL SERVICES */

.service-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 13px;
}

.service-tile {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 6px;
    min-height: 104px;
    padding: 14px 8px;
    border: 1px solid var(--dash-border);
    border-radius: 13px;
    background: #fff;
    color: var(--dash-text);
    text-align: center;
    text-decoration: none;
    transition: .2s ease;
}

.service-tile i {
    font-size: 25px;
    color: var(--service-color, var(--dash-primary));
}

.service-tile strong {
    display: block;
    font-size: 13px;
    font-weight: 700;
}

.service-tile small {
    display: block;
    font-size: 12px;
    color: var(--dash-muted);
}

a.service-tile:hover {
    border-color: #c8d9e9;
    background: #f8fbff;
    transform: translateY(-2px);
    color: var(--dash-primary);
}

.service-tile.is-soon {
    background: #fbfcfe;
    color: #77889a;
    cursor: default;
}

.service-tile.is-soon i {
    opacity: .75;
}

/* TRANSACTIONS */

.transaction-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    padding: 15px 0;
    border-bottom: 1px solid #edf1f5;
    text-decoration: none;
    color: inherit;
}

.transaction-item:first-child {
    padding-top: 0;
}

.transaction-item:last-child {
    border-bottom: 0;
    padding-bottom: 0;
}

.transaction-item:hover .transaction-title {
    color: var(--dash-primary);
}

.transaction-left {
    display: flex;
    align-items: center;
    gap: 12px;
    min-width: 0;
}

.transaction-icon {
    flex: 0 0 40px;
    width: 40px;
    height: 40px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #eef3f8;
    color: var(--dash-primary);
    font-size: 17px;
}

.transaction-details {
    min-width: 0;
}

.transaction-title {
    font-size: 13px;
    font-weight: 800;
    color: var(--dash-text);
    overflow-wrap: anywhere;
}

.transaction-reference {
    color: var(--dash-primary);
    font-size: 12px;
    font-weight: 600;
    margin-top: 4px;
}

.transaction-date {
    color: var(--dash-muted);
    font-size: 12px;
    margin-top: 3px;
}

.transaction-right {
    text-align: right;
    flex: 0 0 auto;
}

.transaction-amount {
    font-size: 14px;
    font-weight: 800;
    white-space: nowrap;
}

.amount-credit {
    color: var(--dash-green);
}

.amount-debit {
    color: var(--dash-red);
}

.transaction-status {
    display: inline-block;
    margin-top: 5px;
    padding: 4px 9px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 700;
    background: #f1f3f5;
    color: #687583;
}

.status-pending {
    background: #fff5e5;
    color: #b87919;
}

.status-success {
    background: #e7f7f1;
    color: #13865f;
}

.status-failed {
    background: #fff0f0;
    color: #c33e3e;
}

.empty-transactions {
    padding: 28px 10px;
    text-align: center;
    color: var(--dash-muted);
    font-size: 13px;
}

.empty-transactions i {
    display: block;
    font-size: 30px;
    margin-bottom: 10px;
    color: #b5c2cf;
}

/* LOGIN INFORMATION */

.login-info {
    background: #1f4e79;
    border: none;
    border-radius: 12px;
    overflow: hidden;
    padding: 0;
    color: #ffffff;
    box-shadow: 0 5px 18px rgba(35, 75, 115, .08);
}

.login-info-heading {
    display: flex;
    align-items: center;
    gap: 10px;
    background: #173b5c;
    color: #ffffff;
    font-size: 14px;
    font-weight: 800;
    padding: 18px 22px;
    margin-bottom: 0;
}

.login-info-heading i {
    font-size: 20px;
}

.login-info-content {
    background: #1f4e79;
    padding: 8px 18px 8px;
}

.login-info-row {
    padding: 13px 6px;
    margin-bottom: 0;
    background: transparent;
    border: none;
    border-bottom: 1px solid rgba(255,255,255,.22);
    border-radius: 0;
}

.login-info-row:last-child {
    border-bottom: none;
}

.login-info-label {
    display: block;
    color: #c5ddf2;
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 5px;
}

.login-info-value {
    display: block;
    color: #ffffff;
    font-size: 13px;
    font-weight: 700;
    overflow-wrap: anywhere;
}

/* GUIDED SETUP */

.setup-card {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    background: #edf5fc;
    border: 1px solid #dceaf7;
    border-radius: 14px;
    padding: 18px;
}

.setup-card h6 {
    color: var(--dash-dark);
    font-size: 14px;
    font-weight: 800;
    margin: 0 0 6px;
}

.setup-card p {
    color: var(--dash-muted);
    font-size: 12px;
    margin: 0;
}

.setup-actions {
    display: flex;
    align-items: center;
    gap: 10px;
    flex: 0 0 auto;
}

.setup-actions a {
    background: var(--dash-primary);
    color: #fff;
    text-decoration: none;
    padding: 10px 14px;
    border-radius: 9px;
    font-size: 12px;
    font-weight: 700;
}

.setup-close {
    width: 32px;
    height: 32px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: none;
    border-radius: 50%;
    background: transparent;
    color: var(--dash-muted);
    font-size: 18px;
    cursor: pointer;
}

.setup-close:hover {
    background: #dceaf7;
}

/* MOBILE DASHBOARD LAYOUT */

@media (max-width: 767px) {

    .main {
        padding: 19px 14px 105px;
    }

    .dashboard-heading {
        align-items: flex-start;
        flex-direction: column;
        gap: 12px;
        margin-bottom: 18px;
    }

    .dashboard-heading h2 {
        font-size: 21px;
    }

    .dashboard-date {
        font-size: 12px;
    }

    .balance-card {
        padding: 23px 20px;
        min-height: 205px;
        border-radius: 16px;
    }

    .balance-amount {
        font-size: 32px;
    }

    .account-number-value {
        font-size: 16px;
    }

    .summary-card {
        padding: 16px;
    }

    .summary-value {
        font-size: 18px;
    }

    .flow-value {
        font-size: 14px;
    }

    .dashboard-card {
        padding: 18px;
    }

    .quick-grid,
    .service-grid {
        gap: 8px;
    }

    .quick-action {
        min-height: 92px;
        padding: 10px 4px;
        gap: 7px;
    }

    .quick-action-icon {
        width: 38px;
        height: 38px;
        font-size: 17px;
    }

    .service-tile {
        min-height: 94px;
        padding: 10px 4px;
    }

    .service-tile i {
        font-size: 22px;
    }
}

@media (max-width: 480px) {

    .quick-grid,
    .service-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .setup-card {
        align-items: flex-start;
        flex-direction: column;
    }

    .setup-actions {
        width: 100%;
        justify-content: space-between;
    }
}

@media (max-width: 380px) {

    .balance-bottom {
        align-items: flex-start;
        flex-direction: column;
    }
}
</style>

<div class="main" id="main">

<div class="dashboard-container">

    <!-- PAGE HEADING -->
    <div class="dashboard-heading">

        <div>
            <h2>Welcome back, <?php echo dashboardEscape($firstName); ?></h2>
            <p>Here's an overview of your banking activity.</p>
        </div>

        <div class="dashboard-date">
            <i class="bi bi-calendar3"></i>
            <?php echo date("l, F d, Y"); ?>
        </div>

    </div>

    <!-- TOP SUMMARY -->
    <div class="row g-3 mb-4">

        <div class="col-lg-7">

            <div class="balance-card">

                <div class="balance-card-content">

                    <div class="balance-top">

                        <div class="balance-label">
                            TOTAL AVAILABLE BALANCE
                        </div>

                        <div class="account-type-label">
                            <?php echo dashboardEscape($accountType); ?> ACCOUNT
                        </div>

                    </div>

                    <div class="balance-amount-row">

                        <div
                            class="balance-amount"
                            id="balanceValue"
                            data-real="<?php echo dashboardEscape($balanceText); ?>"
                            data-mask="<?php echo dashboardEscape($symbol); ?>••••••"
                        ><?php echo dashboardEscape($balanceText); ?></div>

                        <button
                            type="button"
                            class="eye-btn"
                            data-target="balanceValue"
                            data-key="finnetHideBalance"
                            aria-label="Hide balance"
                        >
                            <i class="bi bi-eye"></i>
                        </button>

                    </div>

                    <div class="balance-bottom">

                        <div>
                            <div class="account-number-label">ACCOUNT NUMBER</div>

                            <div class="account-number-row">

                                <div
                                    class="account-number-value"
                                    id="accountValue"
                                    data-real="<?php echo dashboardEscape($accountNumber); ?>"
                                    data-mask="<?php echo dashboardEscape($accountMasked); ?>"
                                ><?php echo dashboardEscape($accountNumber); ?></div>

                                <button
                                    type="button"
                                    class="eye-btn"
                                    data-target="accountValue"
                                    data-key="finnetHideAccount"
                                    aria-label="Hide account number"
                                >
                                    <i class="bi bi-eye"></i>
                                </button>

                                <button
                                    type="button"
                                    class="copy-btn"
                                    data-copy="<?php echo dashboardEscape($accountNumber); ?>"
                                    aria-label="Copy account number"
                                >
                                    <i class="bi bi-clipboard"></i>
                                </button>

                            </div>
                        </div>

                        <div class="balance-card-brand">
                            FINNET CREDIT UNION
                        </div>

                    </div>

                </div>

            </div>

        </div>

        <div class="col-lg-5">

            <div class="row g-3 h-100">

                <div class="col-6">

                    <div class="summary-card">

                        <div class="summary-icon icon-blue">
                            <i class="bi bi-calendar-month"></i>
                        </div>

                        <div class="summary-label"><?php echo dashboardEscape($monthLabel); ?> Activity</div>

                        <div class="flow-item" style="margin-top:8px;">
                            <div class="flow-label">Money in</div>
                            <div class="flow-value flow-in">
                                +<?php echo dashboardEscape($symbol); ?><?php echo number_format($moneyIn, 2); ?>
                            </div>
                        </div>

                        <div class="flow-item">
                            <div class="flow-label">Money out</div>
                            <div class="flow-value flow-out">
                                -<?php echo dashboardEscape($symbol); ?><?php echo number_format($moneyOut, 2); ?>
                            </div>
                        </div>

                    </div>

                </div>

                <div class="col-6">

                    <div class="summary-card">

                        <div class="summary-icon icon-orange">
                            <i class="bi bi-bank"></i>
                        </div>

                        <div class="summary-label">Loan Balance</div>

                        <div class="summary-value">
                            <?php echo dashboardEscape($symbol); ?><?php echo number_format($loanOutstanding, 2); ?>
                        </div>

                        <div class="summary-note">
                            <?php echo $pendingLoans; ?> pending application(s)
                        </div>

                    </div>

                </div>

            </div>

        </div>

    </div>

    <!-- QUICK ACTIONS -->
    <div class="dashboard-card mb-4">

        <div class="card-heading">
            <h5>Quick Actions</h5>
        </div>

        <div class="quick-grid">

            <a href="transfer.php" class="quick-action">
                <div class="quick-action-icon">
                    <i class="bi bi-arrow-left-right"></i>
                </div>
                <span>Transfer</span>
            </a>

            <a href="transactions.php" class="quick-action">
                <div class="quick-action-icon">
                    <i class="bi bi-clock-history"></i>
                </div>
                <span>Transactions</span>
            </a>

            <a href="cards.php" class="quick-action">
                <div class="quick-action-icon">
                    <i class="bi bi-credit-card-2-front"></i>
                </div>
                <span>My Cards</span>
            </a>

            <a href="loan.php" class="quick-action">
                <div class="quick-action-icon">
                    <i class="bi bi-cash-stack"></i>
                </div>
                <span>Loans</span>
            </a>

        </div>

    </div>

    <!-- FINANCIAL SERVICES -->
    <div class="dashboard-card mb-4">

        <div class="card-heading">

            <h5>Financial Services</h5>

            <?php if ($hasComingSoon): ?>
                <span class="card-heading-note">More services coming soon</span>
            <?php endif; ?>

        </div>

        <div class="service-grid">

            <?php foreach ($financialServices as $service): ?>

                <?php if ($service['live']): ?>

                    <a
                        href="<?php echo dashboardEscape($service['file']); ?>"
                        class="service-tile"
                        style="--service-color: <?php echo dashboardEscape($service['color']); ?>;"
                    >
                        <i class="bi <?php echo dashboardEscape($service['icon']); ?>"></i>
                        <strong><?php echo dashboardEscape($service['title']); ?></strong>
                    </a>

                <?php else: ?>

                    <div
                        class="service-tile is-soon"
                        style="--service-color: <?php echo dashboardEscape($service['color']); ?>;"
                    >
                        <i class="bi <?php echo dashboardEscape($service['icon']); ?>"></i>
                        <strong><?php echo dashboardEscape($service['title']); ?></strong>
                        <small>Coming soon</small>
                    </div>

                <?php endif; ?>

            <?php endforeach; ?>

        </div>

    </div>

    <!-- GUIDED ACCOUNT SETUP (dismissible) -->
    <div class="setup-card mb-4" id="setupCard">

        <div>
            <h6><i class="bi bi-stars"></i> Guided Account Setup</h6>
            <p>Get started with deposits, alerts, transfers and other account features.</p>
        </div>

        <div class="setup-actions">

            <a href="guided_setup.php">
                Get started <i class="bi bi-arrow-right"></i>
            </a>

            <button type="button" class="setup-close" id="setupClose" aria-label="Dismiss">
                <i class="bi bi-x-lg"></i>
            </button>

        </div>

    </div>

    <!-- TRANSACTIONS AND LOGIN INFORMATION -->
    <div class="row g-4">

        <!-- RECENT TRANSACTIONS -->
        <div class="col-lg-7">

            <div class="dashboard-card">

                <div class="card-heading">

                    <h5>Recent Transactions</h5>

                    <a href="transactions.php">
                        View all <i class="bi bi-arrow-right"></i>
                    </a>

                </div>

                <?php if (count($transactions) > 0): ?>

                    <?php foreach ($transactions as $row): ?>

                        <?php

                        $description = strtolower($row['description'] ?? '');
                        $type = strtolower($row['transaction_type'] ?? '');
                        $transactionId = (int)$row['id'];

                        /*
                        |--------------------------------------------------
                        | EXISTING RECEIPT ROUTING
                        |--------------------------------------------------
                        */
                        if (!empty($row['transfer_id'])) {

                            $link = "transfer_progress.php?id=" . (int)$row['transfer_id'];

                        } elseif (strpos($description, 'loan') !== false) {

                            $link = "loan_receipt.php?id=" . $transactionId;

                        } elseif ($type === 'credit') {

                            if (strpos($description, 'deposit from') !== false) {
                                $link = "funding_receipt.php?id=" . $transactionId;
                            } else {
                                $link = "receipt.php?id=" . $transactionId;
                            }

                        } elseif ($type === 'debit') {

                            $link = "debit_receipt.php?id=" . $transactionId;

                        } else {

                            $link = "receipt.php?id=" . $transactionId;

                        }

                        /*
                        |--------------------------------------------------
                        | TRANSACTION DESCRIPTION
                        |--------------------------------------------------
                        */
                        $descriptionParts = explode('|', $row['description'] ?? '');

                        if ($type === 'credit' && strpos($description, 'deposit from') !== false) {

                            $sender = strtoupper(
                                trim(str_replace('deposit from', '', $descriptionParts[0] ?? ''))
                            );

                            $paymentType = strtoupper(
                                trim($descriptionParts[1] ?? 'TRANSFER')
                            );

                            $cleanDescription = $paymentType . " FROM " . $sender;

                        } elseif ($type === 'debit') {

                            $reason = strtoupper(trim($descriptionParts[0] ?? 'DEBIT'));
                            $typeText = strtoupper(trim($descriptionParts[1] ?? ''));

                            $cleanDescription = $reason . ($typeText ? " | " . $typeText : "");

                        } else {

                            $cleanDescription = strtoupper($row['description'] ?? 'TRANSACTION');

                        }

                        /*
                        |--------------------------------------------------
                        | TRANSACTION STATUS
                        |--------------------------------------------------
                        | Pending = orange, completed = green,
                        | known failures = red, anything else = neutral grey.
                        */
                        $status = strtolower($row['status'] ?? 'unknown');
                        $isReversed = !empty($row['reversed']);

                        if ($status === 'pending') {

                            $statusClass = 'status-pending';

                        } elseif (in_array($status, ['completed', 'successful'], true)) {

                            $statusClass = 'status-success';

                        } elseif (
                            $isReversed ||
                            in_array($status, ['failed', 'declined', 'rejected', 'cancelled', 'canceled', 'reversed'], true)
                        ) {

                            $statusClass = 'status-failed';

                        } else {

                            $statusClass = '';

                        }

                        $isCredit = ($type === 'credit');
                        $amount = (float)($row['amount'] ?? 0);

                        ?>

                        <a href="<?php echo dashboardEscape($link); ?>" class="transaction-item">

                            <div class="transaction-left">

                                <div class="transaction-icon">
                                    <i class="bi <?php echo $isCredit ? 'bi-arrow-down-left' : 'bi-arrow-up-right'; ?>"></i>
                                </div>

                                <div class="transaction-details">

                                    <div class="transaction-title">
                                        <?php echo dashboardEscape($cleanDescription); ?>
                                    </div>

                                    <div class="transaction-reference">
                                        Reference <?php echo dashboardEscape($referencePrefix); ?><?php echo str_pad($transactionId, 8, '0', STR_PAD_LEFT); ?>
                                    </div>

                                    <div class="transaction-date">
                                        <?php
                                        echo !empty($row['created_at'])
                                            ? date("d M Y, h:i A", strtotime($row['created_at']))
                                            : '';
                                        ?>
                                    </div>

                                </div>

                            </div>

                            <div class="transaction-right">

                                <div class="transaction-amount <?php echo $isCredit ? 'amount-credit' : 'amount-debit'; ?>">

                                    <?php echo $isCredit ? '+' : '-'; ?>

                                    <?php echo dashboardEscape($symbol); ?><?php echo number_format($amount, 2); ?>

                                </div>

                                <span class="transaction-status <?php echo $statusClass; ?>">
                                    <?php echo $isReversed ? 'Reversed' : dashboardEscape(ucfirst($status)); ?>
                                </span>

                            </div>

                        </a>

                    <?php endforeach; ?>

                <?php else: ?>

                    <div class="empty-transactions">

                        <i class="bi bi-receipt"></i>

                        <strong>No transactions yet</strong>

                        <div>Your recent account activity will appear here.</div>

                    </div>

                <?php endif; ?>

            </div>

        </div>

        <!-- LOGIN INFORMATION -->
        <div class="col-lg-5">

            <div class="login-info">

                <div class="login-info-heading">
                    <i class="bi bi-shield-lock"></i>
                    LOGIN INFORMATION
                </div>

                <div class="login-info-content">

                    <div class="login-info-row">

                        <span class="login-info-label">Logged in at</span>

                        <span class="login-info-value">
                            <?php echo date("l, F d, Y - h:i A", $loginTime); ?>
                        </span>

                    </div>

                    <div class="login-info-row">

                        <span class="login-info-label">IP Address</span>

                        <span class="login-info-value">
                            <?php echo dashboardEscape($ip); ?>
                        </span>

                    </div>

                    <div class="login-info-row">

                        <span class="login-info-label">Browser / Device</span>

                        <span class="login-info-value">
                            <?php echo dashboardEscape($deviceText); ?>
                        </span>

                    </div>

                </div>

            </div>

        </div>

    </div>

</div>
</div>

<script>
(function () {

    /* ---------- Safe storage helpers ---------- */

    function readFlag(key) {
        try {
            return localStorage.getItem(key) === '1';
        } catch (e) {
            return false;
        }
    }

    function writeFlag(key, value) {
        try {
            localStorage.setItem(key, value ? '1' : '0');
        } catch (e) {}
    }

    /* ---------- Show / hide toggles (balance and account number) ---------- */

    document.querySelectorAll('.eye-btn').forEach(function (btn) {

        var target = document.getElementById(btn.getAttribute('data-target'));
        var key = btn.getAttribute('data-key');
        var icon = btn.querySelector('i');

        if (!target) {
            return;
        }

        var hidden = readFlag(key);

        function render() {
            target.textContent = hidden
                ? target.getAttribute('data-mask')
                : target.getAttribute('data-real');

            icon.className = hidden ? 'bi bi-eye-slash' : 'bi bi-eye';
            btn.setAttribute('aria-label', hidden ? 'Show' : 'Hide');
        }

        render();

        btn.addEventListener('click', function () {
            hidden = !hidden;
            writeFlag(key, hidden);
            render();
        });
    });

    /* ---------- Copy account number ---------- */

    document.querySelectorAll('.copy-btn').forEach(function (btn) {

        btn.addEventListener('click', function () {

            var text = btn.getAttribute('data-copy') || '';
            var icon = btn.querySelector('i');

            function done() {
                icon.className = 'bi bi-check2';
                setTimeout(function () {
                    icon.className = 'bi bi-clipboard';
                }, 1500);
            }

            if (navigator.clipboard && window.isSecureContext) {

                navigator.clipboard.writeText(text).then(done);

            } else {

                var temp = document.createElement('textarea');
                temp.value = text;
                temp.style.position = 'fixed';
                temp.style.opacity = '0';
                document.body.appendChild(temp);
                temp.select();

                try {
                    document.execCommand('copy');
                    done();
                } catch (e) {}

                document.body.removeChild(temp);
            }
        });
    });

    /* ---------- Dismissible guided setup banner ---------- */

    var setupCard = document.getElementById('setupCard');
    var setupClose = document.getElementById('setupClose');
    var setupKey = 'finnetSetupDismissed_<?php echo (int)$user_id; ?>';

    if (setupCard && setupClose) {

        if (readFlag(setupKey)) {
            setupCard.style.display = 'none';
        }

        setupClose.addEventListener('click', function () {
            setupCard.style.display = 'none';
            writeFlag(setupKey, true);
        });
    }

    /* ---------- Back button logout prompt ---------- */

    history.pushState({ stay: true }, '', location.href);

    window.addEventListener('popstate', function () {
        if (confirm('Do you want to log out?')) {
            window.location.href = 'logout.php';
        } else {
            history.pushState({ stay: true }, '', location.href);
        }
    });

})();
</script>

<?php
/*
|--------------------------------------------------------------------------
| SHARED MOBILE BOTTOM NAVIGATION
|--------------------------------------------------------------------------
| The active page is detected automatically by mobile_nav.php.
*/
require_once __DIR__ . "/inc/mobile_nav.php";

/*
|--------------------------------------------------------------------------
| SHARED FOOTER
|--------------------------------------------------------------------------
*/
require_once __DIR__ . "/inc/footer.php";
?>