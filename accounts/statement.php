<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

require_once __DIR__ . "/inc/auth_check.php";
require_once __DIR__ . "/../inc/conn.php";
require_once __DIR__ . "/../inc/currency.php";
require_once __DIR__ . "/inc/ui_kit.php";

$user_id = (int) $_SESSION['user_id'];

/*
|--------------------------------------------------------------------------
| HELPERS
|--------------------------------------------------------------------------
*/
function stOne($conn, $sql, $types, array $params) {

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        return [];
    }

    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();

    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $row ?: [];
}

function stDate($value) {

    $value = trim((string)$value);

    if (
        preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m) &&
        checkdate((int)$m[2], (int)$m[3], (int)$m[1])
    ) {
        return $value;
    }

    return '';
}

function stLink($from, $to, array $extra = []) {
    return 'statement.php?' . http_build_query(array_merge(['from' => $from, 'to' => $to], $extra));
}

function stDescription($row) {

    $raw = (string)($row['description'] ?? '');
    $lower = strtolower($raw);
    $type = strtolower((string)($row['transaction_type'] ?? ''));
    $parts = explode('|', $raw);

    if ($type === 'credit' && strpos($lower, 'deposit from') !== false) {

        $sender = strtoupper(trim(str_ireplace('deposit from', '', $parts[0] ?? '')));
        $paymentType = strtoupper(trim($parts[1] ?? 'TRANSFER'));

        return $paymentType . ' FROM ' . $sender;
    }

    if ($type === 'debit') {

        $reason = strtoupper(trim($parts[0] ?? 'DEBIT'));
        $typeText = strtoupper(trim($parts[1] ?? ''));

        return $reason . ($typeText !== '' ? ' | ' . $typeText : '');
    }

    return strtoupper($raw !== '' ? $raw : 'TRANSACTION');
}

/* Stops spreadsheet programs from running text that starts like a formula */
function stCsvSafe($value) {

    $value = (string)$value;

    if ($value !== '' && strpos('=+-@', $value[0]) !== false) {
        return "'" . $value;
    }

    return $value;
}

function stPeriodText($from, $to) {

    if ($from !== '' && $to !== '') {
        return date('d M Y', strtotime($from)) . ' to ' . date('d M Y', strtotime($to));
    }

    if ($from !== '') {
        return 'From ' . date('d M Y', strtotime($from));
    }

    if ($to !== '') {
        return 'Up to ' . date('d M Y', strtotime($to));
    }

    return 'All transactions';
}

/*
|--------------------------------------------------------------------------
| CUSTOMER
|--------------------------------------------------------------------------
*/
$user = stOne($conn, "SELECT * FROM users WHERE id = ? LIMIT 1", "i", [$user_id]);

if (!$user) {
    header("Location: ../login.php");
    exit();
}

$settingsResult = mysqli_query($conn, "SELECT * FROM website LIMIT 1");
$settings = $settingsResult ? mysqli_fetch_assoc($settingsResult) : [];

$currencyRaw = (string)($user['currency'] ?? '');
$sym = trim(currencyPrefix($currencyRaw));
$currencyLabel = currencyLabelOf($currencyRaw);

/*
|--------------------------------------------------------------------------
| PERIOD
|--------------------------------------------------------------------------
*/
$today = date('Y-m-d');

$presets = [
    'month' => ['This month', date('Y-m-01'), $today],
    '30'    => ['Last 30 days', date('Y-m-d', strtotime('-29 days')), $today],
    '90'    => ['Last 3 months', date('Y-m-d', strtotime('-89 days')), $today],
    'year'  => ['This year', date('Y-01-01'), $today],
    'all'   => ['All time', '', '']
];

if (isset($_GET['from']) || isset($_GET['to'])) {
    $from = stDate($_GET['from'] ?? '');
    $to = stDate($_GET['to'] ?? '');
} else {
    $from = $presets['30'][1];
    $to = $presets['30'][2];
}

if ($from !== '' && $to !== '' && $from > $to) {
    $swap = $from;
    $from = $to;
    $to = $swap;
}

$activeKey = 'custom';

foreach ($presets as $key => $p) {
    if ($from === $p[1] && $to === $p[2]) {
        $activeKey = $key;
        break;
    }
}

/*
|--------------------------------------------------------------------------
| WHICH TRANSACTIONS COUNT TOWARDS THE BALANCE
| Completed, not reversed. Pending, cancelled and failed items are shown
| for information only.
|--------------------------------------------------------------------------
*/
$hasReversed = false;
$colRes = mysqli_query($conn, "SHOW COLUMNS FROM transactions LIKE 'reversed'");

if ($colRes && mysqli_num_rows($colRes) > 0) {
    $hasReversed = true;
}

$posted = "LOWER(status) IN ('completed', 'successful')" . ($hasReversed ? " AND COALESCE(reversed, 0) = 0" : "");

$periodWhere = "user_id = ?";
$types = "i";
$params = [$user_id];

if ($from !== '') {
    $periodWhere .= " AND created_at >= ?";
    $types .= "s";
    $params[] = $from . " 00:00:00";
}

if ($to !== '') {
    $periodWhere .= " AND created_at <= ?";
    $types .= "s";
    $params[] = $to . " 23:59:59";
}

/* Net effect of everything after the period ends */
$netAfter = 0.0;

if ($to !== '') {

    $r = stOne(
        $conn,
        "SELECT COALESCE(SUM(CASE WHEN LOWER(transaction_type) = 'credit' THEN amount ELSE -amount END), 0) AS n
         FROM transactions
         WHERE user_id = ? AND created_at > ? AND $posted",
        "is",
        [$user_id, $to . " 23:59:59"]
    );

    $netAfter = (float)($r['n'] ?? 0);
}

/* Totals inside the period */
$agg = stOne(
    $conn,
    "SELECT
        COALESCE(SUM(CASE WHEN LOWER(transaction_type) = 'credit' THEN amount ELSE 0 END), 0) AS cr,
        COALESCE(SUM(CASE WHEN LOWER(transaction_type) = 'debit' THEN amount ELSE 0 END), 0) AS dr,
        COUNT(*) AS c
     FROM transactions
     WHERE $periodWhere AND $posted",
    $types,
    $params
);

$totalCredits = round((float)($agg['cr'] ?? 0), 2);
$totalDebits = round((float)($agg['dr'] ?? 0), 2);

$allCount = stOne($conn, "SELECT COUNT(*) AS c FROM transactions WHERE $periodWhere", $types, $params);
$totalRows = (int)($allCount['c'] ?? 0);

$currentBalance = round((float)($user['balance'] ?? 0), 2);
$closing = round($currentBalance - $netAfter, 2);
$opening = round($closing - ($totalCredits - $totalDebits), 2);

/* Rows, oldest first, like a printed statement */
$rowLimit = 1500;

$rows = [];

$listStmt = $conn->prepare(
    "SELECT * FROM transactions WHERE $periodWhere ORDER BY created_at ASC, id ASC LIMIT $rowLimit"
);

if ($listStmt) {

    $listStmt->bind_param($types, ...$params);
    $listStmt->execute();

    $res = $listStmt->get_result();

    while ($r = $res->fetch_assoc()) {
        $rows[] = $r;
    }

    $listStmt->close();
}

$running = $opening;
$lines = [];

foreach ($rows as $r) {

    $type = strtolower((string)($r['transaction_type'] ?? ''));
    $status = strtolower((string)($r['status'] ?? ''));
    $amount = round((float)($r['amount'] ?? 0), 2);
    $isTransfer = !empty($r['transfer_id']);
    $reversed = $hasReversed && !empty($r['reversed']);

    $isPosted = in_array($status, ['completed', 'successful'], true) && !$reversed;

    if ($isPosted) {
        $running = round($running + ($type === 'credit' ? $amount : -$amount), 2);
    }

    if ($reversed) {
        $statusText = 'Reversed';
        $statusClass = 'bad';
    } elseif ($status === 'failed' && $isTransfer) {
        $statusText = 'Cancelled';
        $statusClass = 'bad';
    } elseif ($status === 'pending') {
        $statusText = 'Pending';
        $statusClass = 'wait';
    } elseif (in_array($status, ['failed', 'declined', 'rejected', 'cancelled', 'canceled'], true)) {
        $statusText = ucfirst($status);
        $statusClass = 'bad';
    } elseif ($isPosted) {
        $statusText = 'Completed';
        $statusClass = 'ok';
    } else {
        $statusText = ucfirst($status !== '' ? $status : 'unknown');
        $statusClass = '';
    }

    $stamp = strtotime((string)($r['created_at'] ?? 'now'));

    $lines[] = [
        'date'    => date('d M Y', $stamp),
        'time'    => date('h:i A', $stamp),
        'desc'    => stDescription($r),
        'ref'     => 'BRK' . str_pad((string)(int)$r['id'], 8, '0', STR_PAD_LEFT),
        'debit'   => ($type === 'debit') ? $amount : null,
        'credit'  => ($type === 'credit') ? $amount : null,
        'balance' => $isPosted ? $running : null,
        'posted'  => $isPosted,
        'status'  => $statusText,
        'class'   => $statusClass
    ];
}

/*
|--------------------------------------------------------------------------
| CSV DOWNLOAD
|--------------------------------------------------------------------------
*/
if (($_GET['export'] ?? '') === 'csv') {

    $fileName = 'Southern-Wells-Statement-'
        . preg_replace('/[^0-9A-Za-z]/', '', (string)($user['account_number'] ?? ''))
        . '-' . ($from !== '' ? $from : 'start')
        . '-' . ($to !== '' ? $to : 'today') . '.csv';

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $fileName . '"');

    $out = fopen('php://output', 'w');

    fwrite($out, "\xEF\xBB\xBF");

    fputcsv($out, ['Date', 'Description', 'Reference', 'Debit (' . currencyCodeOf($currencyRaw) . ')', 'Credit (' . currencyCodeOf($currencyRaw) . ')', 'Balance', 'Status']);
    fputcsv($out, ['', 'Opening balance', '', '', '', number_format($opening, 2, '.', ''), '']);

    foreach ($lines as $L) {

        fputcsv($out, [
            $L['date'] . ' ' . $L['time'],
            stCsvSafe($L['desc']),
            $L['ref'],
            $L['debit'] !== null ? number_format($L['debit'], 2, '.', '') : '',
            $L['credit'] !== null ? number_format($L['credit'], 2, '.', '') : '',
            $L['balance'] !== null ? number_format($L['balance'], 2, '.', '') : '',
            $L['status']
        ]);
    }

    fputcsv($out, ['', 'Closing balance', '', '', '', number_format($closing, 2, '.', ''), '']);

    fclose($out);
    exit();
}

/*
|--------------------------------------------------------------------------
| STATEMENT DETAILS
|--------------------------------------------------------------------------
*/
$fullName = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
$statementNo = 'STM' . date('ymd') . str_pad((string)$user_id, 5, '0', STR_PAD_LEFT);
$issued = date('d M Y, h:i A');

$addressLines = [];

if (!empty($user['address'])) {
    $addressLines[] = (string)$user['address'];
}

$cityLine = trim(
    trim((string)($user['city'] ?? '')) .
    (!empty($user['state']) ? ', ' . $user['state'] : '') .
    (!empty($user['postal_code']) ? ' ' . $user['postal_code'] : '')
);

if ($cityLine !== '') {
    $addressLines[] = $cityLine;
}

if (!empty($user['country'])) {
    $addressLines[] = (string)$user['country'];
}

require_once __DIR__ . "/inc/header.php";
require_once __DIR__ . "/inc/sidebar.php";

bkStyles();
?>

<style>
.st-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}

.st-filter {
    margin-bottom: 22px;
    padding: 18px 20px;
}

.st-chips {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 16px;
}

.st-chip {
    padding: 8px 15px;
    border: 1px solid #d9e3ec;
    border-radius: 20px;
    background: #fff;
    color: #42566d;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
}

.st-chip:hover {
    background: #f3f7fb;
    color: #42566d;
}

.st-chip.on {
    border-color: var(--bk-navy);
    background: var(--bk-navy);
    color: #fff;
}

.st-form {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-end;
    gap: 12px;
}

.st-form .f {
    flex: 1 1 160px;
}

.st-form label {
    display: block;
    margin-bottom: 6px;
    color: #34495e;
    font-size: 12px;
    font-weight: 700;
}

.st-form input[type="date"] {
    width: 100%;
    height: 46px;
    padding: 0 12px;
    border: 1.5px solid #d3dde8;
    border-radius: 12px;
    background: #fff;
    color: var(--bk-text);
    font: inherit;
    font-size: 15px;
}

.st-form input[type="date"]:focus {
    border-color: var(--bk-navy);
    outline: none;
    box-shadow: 0 0 0 3px rgba(23, 63, 104, .1);
}

/* THE STATEMENT */

.st-sheet {
    overflow: hidden;
    border: 1px solid var(--bk-border);
    border-radius: 18px;
    background: #fff;
    box-shadow: 0 14px 40px rgba(20, 45, 75, .1);
}

.st-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
    padding: 26px 32px;
    border-bottom: 4px solid var(--bk-navy);
}

.st-brand {
    display: flex;
    align-items: center;
    gap: 14px;
}

.st-brand img {
    display: block;
    max-height: 52px;
    max-width: 150px;
    width: auto;
    object-fit: contain;
}

.st-bname {
    color: var(--bk-navy);
    font-size: 17px;
    font-weight: 800;
    letter-spacing: .7px;
}

.st-bsub {
    margin-top: 4px;
    color: var(--bk-muted);
    font-size: 11px;
}

.st-doc {
    text-align: right;
}

.st-doc h1 {
    margin: 0 0 6px;
    color: var(--bk-navy-dark);
    font-size: 20px;
    font-weight: 800;
    letter-spacing: 1px;
}

.st-doc div {
    margin-top: 3px;
    color: var(--bk-muted);
    font-size: 12px;
}

.st-doc strong {
    color: var(--bk-text);
}

.st-meta {
    display: grid;
    grid-template-columns: 1fr 1fr;
    border-bottom: 1px solid var(--bk-border);
}

.st-box {
    padding: 22px 32px;
}

.st-box + .st-box {
    border-left: 1px solid var(--bk-border);
}

.st-box h3 {
    margin: 0 0 12px;
    color: var(--bk-muted);
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 1.2px;
    text-transform: uppercase;
}

.st-name {
    margin-bottom: 6px;
    color: var(--bk-navy-dark);
    font-size: 17px;
    font-weight: 800;
}

.st-addr {
    color: #51647a;
    font-size: 13px;
    line-height: 1.7;
    overflow-wrap: anywhere;
}

.st-line {
    display: flex;
    justify-content: space-between;
    gap: 14px;
    padding: 5px 0;
    font-size: 13px;
}

.st-line span:first-child {
    color: var(--bk-muted);
}

.st-line span:last-child {
    font-weight: 700;
    text-align: right;
    overflow-wrap: anywhere;
}

.st-sum {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 12px;
    padding: 22px 32px;
    border-bottom: 1px solid var(--bk-border);
    background: #f6f9fc;
}

.st-tile {
    padding: 14px 16px;
    border: 1px solid var(--bk-border);
    border-top: 4px solid var(--c);
    border-radius: 12px;
    background: #fff;
}

.st-tile small {
    display: block;
    color: var(--bk-muted);
    font-size: 11px;
    font-weight: 700;
    letter-spacing: .8px;
    text-transform: uppercase;
}

.st-tile strong {
    display: block;
    margin-top: 6px;
    color: var(--c);
    font-size: 18px;
    font-weight: 800;
    overflow-wrap: anywhere;
}

.st-body {
    padding: 22px 32px 10px;
}

.st-tablewrap {
    overflow-x: auto;
}

.st-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 12.5px;
}

.st-table thead th {
    padding: 12px 10px;
    background: var(--bk-navy);
    color: #fff;
    font-size: 11px;
    letter-spacing: .8px;
    text-align: left;
    text-transform: uppercase;
    white-space: nowrap;
}

.st-table thead th.num {
    text-align: right;
}

.st-table tbody td {
    padding: 12px 10px;
    border-bottom: 1px solid #edf1f5;
    vertical-align: top;
}

.st-table tbody tr:nth-child(even) {
    background: #fafcfe;
}

.st-t {
    margin-top: 2px;
    color: var(--bk-muted);
    font-size: 11px;
}

.st-desc {
    font-weight: 700;
    overflow-wrap: anywhere;
}

.st-ref {
    color: var(--bk-blue);
    font-weight: 600;
    white-space: nowrap;
}

.st-num {
    text-align: right;
    font-weight: 700;
    white-space: nowrap;
    font-variant-numeric: tabular-nums;
}

.st-dr { color: #c0392b; }
.st-cr { color: #0f7a58; }

.st-muted td {
    color: #8795a4;
}

.st-muted .st-dr,
.st-muted .st-cr {
    color: #8795a4;
    text-decoration: line-through;
}

.st-badge {
    display: inline-block;
    margin-top: 5px;
    padding: 2px 9px;
    border-radius: 20px;
    background: #eef3f8;
    color: #51647a;
    font-size: 10.5px;
    font-weight: 700;
}

.st-badge.ok { background: #e5f7f0; color: #0f7a58; }
.st-badge.wait { background: #fff5e5; color: #b87919; }
.st-badge.bad { background: #fff0f0; color: #c33e3e; }

.st-table tr.st-open td,
.st-table tr.st-close td {
    background: #eaf1f8;
    color: var(--bk-navy-dark);
    font-weight: 800;
}

.st-empty-row {
    padding: 34px 10px;
    color: var(--bk-muted);
    text-align: center;
}

.st-foot {
    margin: 10px 32px 28px;
    padding: 16px 18px;
    border: 1px solid #e4eaf2;
    border-left: 4px solid var(--bk-navy);
    border-radius: 8px;
    background: #f5f8fc;
    color: #647386;
    font-size: 11.5px;
    line-height: 1.8;
}

.st-foot p {
    margin: 0 0 4px;
}

.st-foot p:last-child {
    margin-bottom: 0;
}

@media screen and (max-width: 760px) {

    .st-top {
        flex-direction: column;
        align-items: flex-start;
        padding: 20px 18px;
    }

    .st-doc {
        text-align: left;
    }

    .st-meta {
        grid-template-columns: 1fr;
    }

    .st-box {
        padding: 18px;
    }

    .st-box + .st-box {
        border-top: 1px solid var(--bk-border);
        border-left: 0;
    }

    .st-sum {
        grid-template-columns: 1fr 1fr;
        padding: 18px;
    }

    .st-body {
        padding: 18px 14px 6px;
    }

    .st-foot {
        margin: 6px 14px 22px;
    }

    .st-table thead {
        display: none;
    }

    .st-table,
    .st-table tbody,
    .st-table tr,
    .st-table td {
        display: block;
        width: 100%;
    }

    .st-table tbody tr,
    .st-table tbody tr:nth-child(even) {
        margin-bottom: 10px;
        padding: 10px 14px;
        border: 1px solid var(--bk-border);
        border-radius: 12px;
        background: #fff;
    }

    .st-table tbody td {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        padding: 5px 0;
        border: 0;
        text-align: right;
    }

    .st-table tbody td[data-label]::before {
        content: attr(data-label);
        flex: 0 0 36%;
        color: var(--bk-muted);
        font-weight: 600;
        text-align: left;
    }

    .st-table td.st-gone {
        display: none;
    }

    .st-table tr.st-open,
    .st-table tr.st-close {
        background: #eaf1f8 !important;
    }
}

@media print {

    @page {
        size: A4;
        margin: 12mm;
    }

    body * {
        visibility: hidden;
    }

    .st-sheet,
    .st-sheet * {
        visibility: visible;
    }

    .st-sheet {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        border: 0;
        border-radius: 0;
        box-shadow: none;
    }

    .main,
    .bk {
        position: static !important;
        margin: 0 !important;
        padding: 0 !important;
        transform: none !important;
    }

    .st-noprint {
        display: none !important;
    }

    .st-sheet,
    .st-sheet * {
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }

    .st-table thead {
        display: table-header-group;
    }

    .st-table tr {
        page-break-inside: avoid;
    }

    .st-tablewrap {
        overflow: visible;
    }
}
</style>

<div class="main" id="main">

<div class="bk" style="max-width: 1080px;">

    <div class="bk-head st-noprint">

        <div>
            <h2>Account Statement</h2>
            <p>Choose a period, then print or save your official statement.</p>
        </div>

        <div class="st-actions">

            <button type="button" class="bk-btn" onclick="window.print()">
                <i class="bi bi-printer"></i> Print / Save as PDF
            </button>

            <a class="bk-btn bk-btn-light" href="<?php echo bkEsc(stLink($from, $to, ['export' => 'csv'])); ?>">
                <i class="bi bi-filetype-csv"></i> Download CSV
            </a>

        </div>

    </div>

    <div class="bk-card st-filter st-noprint">

        <div class="st-chips">
            <?php foreach ($presets as $key => $p): ?>
                <a
                    href="<?php echo bkEsc(stLink($p[1], $p[2])); ?>"
                    class="st-chip <?php echo ($activeKey === $key) ? 'on' : ''; ?>"
                ><?php echo bkEsc($p[0]); ?></a>
            <?php endforeach; ?>
        </div>

        <form method="GET" action="statement.php" class="st-form">

            <div class="f">
                <label for="from">From</label>
                <input type="date" id="from" name="from" value="<?php echo bkEsc($from); ?>">
            </div>

            <div class="f">
                <label for="to">To</label>
                <input type="date" id="to" name="to" value="<?php echo bkEsc($to); ?>">
            </div>

            <button type="submit" class="bk-btn">Generate statement</button>

        </form>

    </div>

    <div class="st-sheet" id="stSheet">

        <div class="st-top">

            <div class="st-brand">

                <img src="assets/receipt.png" alt="" onerror="this.style.display='none'">

                <div>
                    <div class="st-bname">SOUTHERN WELLS CREDIT UNION</div>
                    <div class="st-bsub">Secure Banking Services</div>
                </div>

            </div>

            <div class="st-doc">
                <h1>ACCOUNT STATEMENT</h1>
                <div>Statement No. <strong class="notranslate" translate="no"><?php echo bkEsc($statementNo); ?></strong></div>
                <div>Date issued: <span class="notranslate" translate="no"><?php echo bkEsc($issued); ?></span></div>
            </div>

        </div>

        <div class="st-meta">

            <div class="st-box">

                <h3>Account holder</h3>

                <div class="st-name notranslate" translate="no"><?php echo bkEsc($fullName); ?></div>

                <div class="st-addr notranslate" translate="no">
                    <?php foreach ($addressLines as $line): ?>
                        <?php echo bkEsc($line); ?><br>
                    <?php endforeach; ?>
                    <?php echo bkEsc($user['email'] ?? ''); ?>
                </div>

            </div>

            <div class="st-box">

                <h3>Account details</h3>

                <div class="st-line">
                    <span>Account number</span>
                    <span class="notranslate" translate="no"><?php echo bkEsc($user['account_number'] ?? ''); ?></span>
                </div>

                <div class="st-line">
                    <span>Account type</span>
                    <span><?php echo bkEsc(ucfirst((string)($user['account_type'] ?? 'Personal'))); ?></span>
                </div>

                <div class="st-line">
                    <span>Currency</span>
                    <span class="notranslate" translate="no"><?php echo bkEsc($currencyLabel); ?></span>
                </div>

                <div class="st-line">
                    <span>Statement period</span>
                    <span class="notranslate" translate="no"><?php echo bkEsc(stPeriodText($from, $to)); ?></span>
                </div>

            </div>

        </div>

        <div class="st-sum">

            <div class="st-tile" style="--c: #173f68;">
                <small>Opening balance</small>
                <strong class="notranslate" translate="no"><?php echo bkEsc(moneyText($opening, $currencyRaw)); ?></strong>
            </div>

            <div class="st-tile" style="--c: #159b72;">
                <small>Total credits</small>
                <strong class="notranslate" translate="no"><?php echo bkEsc(moneyText($totalCredits, $currencyRaw)); ?></strong>
            </div>

            <div class="st-tile" style="--c: #c0392b;">
                <small>Total debits</small>
                <strong class="notranslate" translate="no"><?php echo bkEsc(moneyText($totalDebits, $currencyRaw)); ?></strong>
            </div>

            <div class="st-tile" style="--c: #173f68;">
                <small>Closing balance</small>
                <strong class="notranslate" translate="no"><?php echo bkEsc(moneyText($closing, $currencyRaw)); ?></strong>
            </div>

        </div>

        <div class="st-body">

            <div class="st-tablewrap">

                <table class="st-table">

                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Description</th>
                            <th>Reference</th>
                            <th class="num">Debit (<?php echo bkEsc($sym); ?>)</th>
                            <th class="num">Credit (<?php echo bkEsc($sym); ?>)</th>
                            <th class="num">Balance (<?php echo bkEsc($sym); ?>)</th>
                        </tr>
                    </thead>

                    <tbody>

                        <tr class="st-open">
                            <td colspan="5">Opening balance</td>
                            <td class="st-num notranslate" translate="no" data-label="Balance"><?php echo bkEsc(number_format($opening, 2)); ?></td>
                        </tr>

                        <?php if (count($lines) === 0): ?>

                            <tr>
                                <td colspan="6" class="st-empty-row">No transactions were found in this period.</td>
                            </tr>

                        <?php endif; ?>

                        <?php foreach ($lines as $L): ?>

                            <tr class="<?php echo $L['posted'] ? '' : 'st-muted'; ?>">

                                <td data-label="Date">
                                    <div class="notranslate" translate="no"><?php echo bkEsc($L['date']); ?></div>
                                    <div class="st-t notranslate" translate="no"><?php echo bkEsc($L['time']); ?></div>
                                </td>

                                <td data-label="Description">
                                    <div>
                                        <div class="st-desc notranslate" translate="no"><?php echo bkEsc($L['desc']); ?></div>
                                        <?php if (!$L['posted']): ?>
                                            <span class="st-badge <?php echo bkEsc($L['class']); ?>"><?php echo bkEsc($L['status']); ?></span>
                                        <?php endif; ?>
                                    </div>
                                </td>

                                <td data-label="Reference" class="st-ref notranslate" translate="no"><?php echo bkEsc($L['ref']); ?></td>

                                <td data-label="Debit (<?php echo bkEsc($sym); ?>)" class="st-num st-dr notranslate <?php echo ($L['debit'] === null) ? 'st-gone' : ''; ?>" translate="no">
                                    <?php echo ($L['debit'] !== null) ? bkEsc(number_format($L['debit'], 2)) : '&mdash;'; ?>
                                </td>

                                <td data-label="Credit (<?php echo bkEsc($sym); ?>)" class="st-num st-cr notranslate <?php echo ($L['credit'] === null) ? 'st-gone' : ''; ?>" translate="no">
                                    <?php echo ($L['credit'] !== null) ? bkEsc(number_format($L['credit'], 2)) : '&mdash;'; ?>
                                </td>

                                <td data-label="Balance (<?php echo bkEsc($sym); ?>)" class="st-num notranslate <?php echo ($L['balance'] === null) ? 'st-gone' : ''; ?>" translate="no">
                                    <?php echo ($L['balance'] !== null) ? bkEsc(number_format($L['balance'], 2)) : '&mdash;'; ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                        <tr class="st-close">
                            <td colspan="5">Closing balance</td>
                            <td class="st-num notranslate" translate="no" data-label="Balance"><?php echo bkEsc(number_format($closing, 2)); ?></td>
                        </tr>

                    </tbody>

                </table>

            </div>

        </div>

        <div class="st-foot">

            <p><strong>Notes</strong></p>
            <p>Balances are calculated from completed transactions. Pending, cancelled and reversed items are shown for information and do not change your balance.</p>

            <?php if ($totalRows > $rowLimit): ?>
                <p>This period has <?php echo (int)$totalRows; ?> transactions. Only the first <?php echo (int)$rowLimit; ?> are listed, so please choose a shorter period to see them all.</p>
            <?php endif; ?>

            <p>This statement was generated electronically by Southern Wells Credit Union and is valid without a signature. Please report any difference to customer support within 30 days.</p>

        </div>

    </div>

</div>

</div>

<script>
document.title = "Account Statement | Southern Wells Credit Union";
</script>

<?php
require_once __DIR__ . "/inc/mobile_nav.php";
require_once __DIR__ . "/inc/footer.php";
?>