<?php
/*
|--------------------------------------------------------------------------
| SHARED SETUP FOR THE FINANCIAL SERVICE PAGES
|--------------------------------------------------------------------------
| Include this at the very top of every service page, before any output.
*/

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

require_once __DIR__ . "/auth_check.php";

/*
|--------------------------------------------------------------------------
| DATABASE CONNECTION
|--------------------------------------------------------------------------
| If auth_check.php did not create $conn, look for conn.php in the most
| likely places.
*/
if (!isset($conn) || !($conn instanceof mysqli)) {

    $connCandidates = [
        __DIR__ . "/conn.php",
        __DIR__ . "/../../inc/conn.php",
        __DIR__ . "/../inc/conn.php",
        __DIR__ . "/../conn.php"
    ];

    foreach ($connCandidates as $connFile) {
        if (is_file($connFile)) {
            require_once $connFile;
            break;
        }
    }
}

if (!isset($conn) || !($conn instanceof mysqli)) {
    die("Database connection is not available.");
}

/*
|--------------------------------------------------------------------------
| WEBSITE SETTINGS
|--------------------------------------------------------------------------
*/
$settingsResult = mysqli_query($conn, "SELECT * FROM website LIMIT 1");
$settings = $settingsResult ? mysqli_fetch_assoc($settingsResult) : [];

function svcEscape($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/*
|--------------------------------------------------------------------------
| CUSTOMER DETAILS
|--------------------------------------------------------------------------
*/
$user_id = (int)($_SESSION['user_id'] ?? 0);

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

$firstName = $user['first_name'] ?? 'Customer';
$fullName = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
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
    'AFN' => '؋', 'ALL' => 'L', 'DZD' => 'دج', 'ARS' => '$', 'AUD' => '$',
    'BRL' => 'R$', 'GBP' => '£', 'CAD' => '$', 'CNY' => '¥', 'CZK' => 'Kč',
    'DKK' => 'kr', 'EGP' => '£', 'EUR' => '€', 'GHS' => '₵', 'INR' => '₹',
    'IDR' => 'Rp', 'JPY' => '¥', 'KES' => 'KSh', 'MYR' => 'RM', 'MXN' => '$',
    'NGN' => '₦', 'NOK' => 'kr', 'PKR' => '₨', 'PHP' => '₱', 'QAR' => '﷼',
    'RUB' => '₽', 'SAR' => '﷼', 'SGD' => '$', 'ZAR' => 'R', 'KRW' => '₩',
    'SEK' => 'kr', 'CHF' => 'CHF', 'THB' => '฿', 'TRY' => '₺', 'AED' => 'د.إ',
    'USD' => '$'
];

$symbol = $symbols[$currencyCode] ?? '$';
$balanceText = $symbol . number_format($balance, 2);

/*
|--------------------------------------------------------------------------
| FORM SECURITY HELPERS
|--------------------------------------------------------------------------
*/
if (empty($_SESSION['svc_csrf'])) {
    $_SESSION['svc_csrf'] = bin2hex(random_bytes(32));
}

$svcCsrf = $_SESSION['svc_csrf'];

function svcCsrfOk() {
    return isset($_POST['csrf'], $_SESSION['svc_csrf'])
        && hash_equals($_SESSION['svc_csrf'], (string)$_POST['csrf']);
}

function svcPost($key) {
    return trim((string)($_POST[$key] ?? ''));
}

function svcAmount($raw) {
    $clean = str_replace(',', '', trim((string)$raw));

    if ($clean === '' || !is_numeric($clean)) {
        return 0.0;
    }

    return round((float)$clean, 8);
}

/*
|--------------------------------------------------------------------------
| SERVICE REQUESTS TABLE (created automatically the first time)
|--------------------------------------------------------------------------
*/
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
    // If the host blocks CREATE TABLE, create the table in phpMyAdmin instead.
}

/*
|--------------------------------------------------------------------------
| SAVE A REQUEST - returns the reference, or false on failure
|--------------------------------------------------------------------------
*/
function svcSaveRequest($conn, $userId, $service, $amount, array $details) {

    try {
        $reference = 'SVC' . strtoupper(bin2hex(random_bytes(4)));
        $json = json_encode($details, JSON_UNESCAPED_UNICODE);

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO service_requests (user_id, service, reference, amount, details)
             VALUES (?, ?, ?, ?, ?)"
        );

        if (!$stmt) {
            return false;
        }

        mysqli_stmt_bind_param($stmt, "issds", $userId, $service, $reference, $amount, $json);

        $ok = mysqli_stmt_execute($stmt);

        mysqli_stmt_close($stmt);

        return $ok ? $reference : false;

    } catch (Throwable $e) {
        return false;
    }
}

/*
|--------------------------------------------------------------------------
| RECENT REQUESTS FOR ONE SERVICE
|--------------------------------------------------------------------------
*/
function svcRecentRequests($conn, $userId, $service, $limit = 5) {

    $rows = [];

    try {
        $stmt = mysqli_prepare(
            $conn,
            "SELECT reference, amount, details, status, created_at
             FROM service_requests
             WHERE user_id = ? AND service = ?
             ORDER BY id DESC
             LIMIT ?"
        );

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "isi", $userId, $service, $limit);
            mysqli_stmt_execute($stmt);

            $result = mysqli_stmt_get_result($stmt);

            while ($row = mysqli_fetch_assoc($result)) {
                $rows[] = $row;
            }

            mysqli_stmt_close($stmt);
        }
    } catch (Throwable $e) {
        // Table missing or unavailable: show an empty list.
    }

    return $rows;
}

/*
|--------------------------------------------------------------------------
| RECENT REQUESTS CARD
|--------------------------------------------------------------------------
| Shows the admin's note to the customer: the reason for a rejection, or
| a note on an approved request.
*/
function svcRenderRequests(array $requests, $symbol) {

    echo '<div class="svc-card"><h5 class="svc-card-title">Recent requests</h5>';

    if (count($requests) === 0) {
        echo '<div class="svc-empty"><i class="bi bi-inbox"></i>No requests yet.</div></div>';
        return;
    }

    foreach ($requests as $r) {

        $d = json_decode($r['details'] ?? '', true);
        $d = is_array($d) ? $d : [];

        $summary = $d['summary'] ?? 'Request';
        $note = trim((string)($d['admin_note'] ?? ''));
        $status = strtolower($r['status'] ?? 'pending');

        $isRejected = in_array($status, ['rejected', 'failed', 'cancelled'], true);
        $isApproved = in_array($status, ['approved', 'completed'], true);

        if ($isApproved) {
            $class = 'svc-pill-ok';
        } elseif ($isRejected) {
            $class = 'svc-pill-bad';
        } else {
            $class = 'svc-pill-wait';
        }

        $amount = (float)$r['amount'];

        if (!empty($d['unit'])) {
            $amountText = rtrim(rtrim(number_format($amount, 8, '.', ','), '0'), '.') . ' ' . $d['unit'];
        } else {
            $amountText = $symbol . number_format($amount, 2);
        }

        echo '<div class="svc-req">';

        echo '<div class="svc-req-main">';
        echo '<div class="svc-req-title">' . svcEscape($summary) . '</div>';
        echo '<div class="svc-req-meta">' . svcEscape($r['reference']) . ' &middot; '
            . svcEscape(date('d M Y, h:i A', strtotime($r['created_at']))) . '</div>';
        echo '</div>';

        echo '<div class="svc-req-side">';
        echo '<div class="svc-req-amount">' . svcEscape($amountText) . '</div>';
        echo '<span class="svc-pill ' . $class . '">' . svcEscape(ucfirst($status)) . '</span>';
        echo '</div>';

        if ($isRejected) {

            $reason = ($note !== '')
                ? $note
                : 'No reason was given. Please contact support for more information.';

            echo '<div class="svc-req-note svc-note-bad"><strong>Reason for rejection</strong>'
                . svcEscape($reason) . '</div>';

        } elseif ($isApproved && $note !== '') {

            echo '<div class="svc-req-note svc-note-ok"><strong>Note from the bank</strong>'
                . svcEscape($note) . '</div>';
        }

        echo '</div>';
    }

    echo '</div>';
}

/*
|--------------------------------------------------------------------------
| SHARED STYLES FOR ALL SERVICE PAGES
|--------------------------------------------------------------------------
*/
function svcStyles() {
?>
<style>
:root {
    --svc-primary: #2366a0;
    --svc-dark: #173b5c;
    --svc-bg: #f7faff;
    --svc-text: #24384b;
    --svc-muted: #6f8094;
    --svc-border: #e5edf5;
    --svc-green: #159b72;
    --svc-red: #d9534f;
}

body {
    background: var(--svc-bg);
    color: var(--svc-text);
    font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
}

.main {
    padding: 28px;
    padding-bottom: 35px;
}

.svc-container {
    width: 100%;
    max-width: 1100px;
    margin: 0 auto;
}

.svc-back {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    margin-bottom: 16px;
    color: var(--svc-primary);
    font-size: 14px;
    font-weight: 700;
    text-decoration: none;
}

.svc-back:hover {
    text-decoration: underline;
}

.svc-heading {
    display: flex;
    align-items: center;
    gap: 15px;
    margin-bottom: 22px;
}

.svc-heading-icon {
    flex: 0 0 52px;
    width: 52px;
    height: 52px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 14px;
    font-size: 25px;
}

.svc-heading h2 {
    margin: 0;
    font-size: 24px;
    font-weight: 800;
    color: var(--svc-dark);
}

.svc-heading p {
    margin: 5px 0 0;
    font-size: 14px;
    color: var(--svc-muted);
}

.svc-layout {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 360px;
    gap: 22px;
    align-items: start;
}

.svc-card {
    background: #fff;
    border: 1px solid var(--svc-border);
    border-radius: 15px;
    padding: 22px;
    margin-bottom: 20px;
    box-shadow: 0 5px 18px rgba(35, 75, 115, .045);
}

.svc-card-title {
    margin: 0 0 18px;
    font-size: 16px;
    font-weight: 800;
    color: var(--svc-dark);
}

.svc-balance {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    margin-bottom: 20px;
    padding: 13px 15px;
    border-radius: 11px;
    background: #edf5fc;
    font-size: 13px;
    color: var(--svc-muted);
}

.svc-balance strong {
    color: var(--svc-dark);
    font-size: 16px;
}

.svc-card label {
    display: block;
    margin-bottom: 7px;
    font-size: 13px;
    font-weight: 700;
    color: #34495e;
}

.svc-card input,
.svc-card select,
.svc-card textarea {
    width: 100%;
    min-width: 0;
    margin-bottom: 16px;
    padding: 0 13px;
    border: 1px solid #dce3ea;
    border-radius: 10px;
    background: #fff;
    color: var(--svc-text);
    font-family: inherit;
    font-size: 15px;
    outline: none;
}

.svc-card input,
.svc-card select {
    height: 47px;
}

.svc-card textarea {
    height: 90px;
    padding-top: 12px;
    resize: vertical;
}

.svc-card input:focus,
.svc-card select:focus,
.svc-card textarea:focus {
    border-color: var(--svc-primary);
    box-shadow: 0 0 0 3px rgba(35, 102, 160, .09);
}

.svc-grid-2 {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0 15px;
}

.svc-hint {
    margin: -8px 0 16px;
    font-size: 12px;
    color: var(--svc-muted);
}

.svc-btn {
    width: 100%;
    min-height: 49px;
    border: none;
    border-radius: 11px;
    background: var(--svc-primary);
    color: #fff;
    font-size: 15px;
    font-weight: 700;
    cursor: pointer;
}

.svc-btn:hover {
    background: #1b5282;
}

.svc-alert {
    margin-bottom: 20px;
    padding: 14px 17px;
    border-radius: 11px;
    font-size: 14px;
    font-weight: 600;
    line-height: 1.5;
}

.svc-alert-ok {
    background: #e7f7f1;
    color: #0f7a58;
}

.svc-alert-bad {
    background: #fdeaea;
    color: #c0392b;
}

.svc-alert-info {
    background: #edf5fc;
    color: var(--svc-dark);
}

.svc-note {
    margin: 4px 0 0;
    font-size: 12px;
    line-height: 1.6;
    color: var(--svc-muted);
}

.svc-req {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    padding: 14px 0;
    border-bottom: 1px solid #edf1f5;
}

.svc-req:first-of-type {
    padding-top: 0;
}

.svc-req:last-child {
    padding-bottom: 0;
    border-bottom: 0;
}

.svc-req-main {
    min-width: 0;
}

.svc-req-title {
    font-size: 13px;
    font-weight: 800;
    overflow-wrap: anywhere;
}

.svc-req-meta {
    margin-top: 4px;
    font-size: 12px;
    color: var(--svc-muted);
}

.svc-req-side {
    flex: 0 0 auto;
    text-align: right;
}

.svc-req-amount {
    font-size: 14px;
    font-weight: 800;
    white-space: nowrap;
}

.svc-req-note {
    flex: 0 0 100%;
    padding: 10px 12px;
    border-radius: 9px;
    font-size: 13px;
    line-height: 1.5;
    overflow-wrap: anywhere;
}

.svc-req-note strong {
    display: block;
    margin-bottom: 2px;
    font-size: 12px;
}

.svc-note-bad {
    background: #fff0f0;
    color: #b03a35;
}

.svc-note-ok {
    background: #e7f7f1;
    color: #0f7a58;
}

.svc-pill {
    display: inline-block;
    margin-top: 5px;
    padding: 4px 9px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 700;
}

.svc-pill-wait { background: #fff5e5; color: #b87919; }
.svc-pill-ok   { background: #e7f7f1; color: #13865f; }
.svc-pill-bad  { background: #fff0f0; color: #c33e3e; }

.svc-empty {
    padding: 22px 10px;
    text-align: center;
    font-size: 13px;
    color: var(--svc-muted);
}

.svc-empty i {
    display: block;
    margin-bottom: 8px;
    font-size: 28px;
    color: #b5c2cf;
}

@media (max-width: 991px) {
    .svc-layout {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 767px) {
    .main {
        padding: 19px 14px 105px;
    }

    .svc-heading h2 {
        font-size: 21px;
    }

    .svc-card {
        padding: 18px;
    }

    .svc-grid-2 {
        grid-template-columns: 1fr;
    }
}
</style>
<?php
}