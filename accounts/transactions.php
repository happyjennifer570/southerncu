<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

require_once __DIR__ . "/inc/auth_check.php";
require_once __DIR__ . "/../inc/conn.php";
require_once __DIR__ . "/../inc/currency.php";

$user_id = (int) $_SESSION['user_id'];

function txEsc($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/*
|--------------------------------------------------------------------------
| CUSTOMER + WEBSITE DETAILS (the shared header may use these)
|--------------------------------------------------------------------------
*/
$userStmt = $conn->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
$userStmt->bind_param("i", $user_id);
$userStmt->execute();

$user = $userStmt->get_result()->fetch_assoc();
$userStmt->close();

if (!$user) {
    header("Location: ../login.php");
    exit();
}

$settingsResult = mysqli_query($conn, "SELECT * FROM website LIMIT 1");
$settings = $settingsResult ? mysqli_fetch_assoc($settingsResult) : [];

$currencyRaw = (string)($user['currency'] ?? '');

/*
|--------------------------------------------------------------------------
| FILTERS, SEARCH AND PAGE
|--------------------------------------------------------------------------
*/
$filter = (string)($_GET['filter'] ?? '');

if (!in_array($filter, ['debit', 'credit'], true)) {
    $filter = '';
}

$search = trim((string)($_GET['search'] ?? ''));

if (strlen($search) > 100) {
    $search = substr($search, 0, 100);
}

$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 10;

$where = "WHERE user_id = ?";
$types = "i";
$params = [$user_id];

if ($filter !== '') {
    $where .= " AND transaction_type = ?";
    $types .= "s";
    $params[] = $filter;
}

if ($search !== '') {
    $like = '%' . $search . '%';
    $where .= " AND (description LIKE ? OR id LIKE ?)";
    $types .= "ss";
    $params[] = $like;
    $params[] = $like;
}

/* COUNT */
$countStmt = $conn->prepare("SELECT COUNT(*) AS total FROM transactions $where");
$countStmt->bind_param($types, ...$params);
$countStmt->execute();

$countRow = $countStmt->get_result()->fetch_assoc();
$countStmt->close();

$total = (int)($countRow['total'] ?? 0);
$pages = max(1, (int)ceil($total / $limit));

if ($page > $pages) {
    $page = $pages;
}

$start = ($page - 1) * $limit;

/* FETCH */
$listTypes = $types . "ii";
$listParams = array_merge($params, [$start, $limit]);

$listStmt = $conn->prepare(
    "SELECT * FROM transactions $where
     ORDER BY created_at DESC, id DESC
     LIMIT ?, ?"
);

$listStmt->bind_param($listTypes, ...$listParams);
$listStmt->execute();

$listResult = $listStmt->get_result();

$rows = [];

while ($r = $listResult->fetch_assoc()) {
    $rows[] = $r;
}

$listStmt->close();

/*
|--------------------------------------------------------------------------
| LINK HELPERS
|--------------------------------------------------------------------------
*/
function txPageLink($page, $filter, $search) {

    $query = ['page' => $page];

    if ($filter !== '') {
        $query['filter'] = $filter;
    }

    if ($search !== '') {
        $query['search'] = $search;
    }

    return 'transactions.php?' . http_build_query($query);
}

function txFilterLink($filter, $search) {

    $query = [];

    if ($filter !== '') {
        $query['filter'] = $filter;
    }

    if ($search !== '') {
        $query['search'] = $search;
    }

    return 'transactions.php' . (count($query) ? '?' . http_build_query($query) : '');
}

/*
|--------------------------------------------------------------------------
| SHARED HEADER AND SIDEBAR
|--------------------------------------------------------------------------
*/
require_once __DIR__ . "/inc/header.php";
require_once __DIR__ . "/inc/sidebar.php";
?>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>

body {
    background: #f7faff;
}

.main {
    padding: 28px;
    padding-bottom: 35px;
}

.th-wrap,
.th-wrap * {
    box-sizing: border-box;
}

.th-wrap {
    --th-primary: #2366a0;
    --th-dark: #173b5c;
    --th-text: #24384b;
    --th-muted: #6f8094;
    --th-border: #e5edf5;
    --th-green: #159b72;
    --th-red: #d9534f;

    width: 100%;
    max-width: 980px;
    margin: 0 auto;
    color: var(--th-text);
    font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
    -webkit-font-smoothing: antialiased;
}

.th-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 14px;
    margin-bottom: 22px;
}

.th-head h2 {
    margin: 0;
    color: var(--th-dark);
    font-size: 24px;
    font-weight: 800;
}

.th-head p {
    margin: 6px 0 0;
    color: var(--th-muted);
    font-size: 13px;
}

.th-stmt {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 11px 16px;
    border-radius: 10px;
    background: var(--th-primary);
    color: #fff;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
    white-space: nowrap;
}

.th-stmt:hover {
    background: #1b5282;
    color: #fff;
}

.th-card {
    padding: 22px;
    border: 1px solid var(--th-border);
    border-radius: 15px;
    background: #fff;
    box-shadow: 0 5px 18px rgba(35, 75, 115, .045);
}

.th-search {
    display: flex;
    gap: 10px;
    margin-bottom: 16px;
}

.th-search input[type="text"] {
    flex: 1;
    min-width: 0;
    height: 46px;
    padding: 0 14px;
    border: 1px solid #dce3ea;
    border-radius: 10px;
    background: #fff;
    color: var(--th-text);
    font-family: inherit;
    font-size: 15px;
    outline: none;
}

.th-search input[type="text"]:focus {
    border-color: var(--th-primary);
    box-shadow: 0 0 0 3px rgba(35, 102, 160, .09);
}

.th-search button {
    height: 46px;
    padding: 0 20px;
    border: none;
    border-radius: 10px;
    background: var(--th-primary);
    color: #fff;
    font-family: inherit;
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
}

.th-search button:hover {
    background: #1b5282;
}

.th-filters {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 8px;
}

.th-pill {
    display: inline-block;
    padding: 8px 16px;
    border: 1px solid #d9e3ec;
    border-radius: 20px;
    background: #fff;
    color: #42566d;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
}

.th-pill:hover {
    background: #f3f7fb;
    color: #42566d;
}

.th-pill.active {
    border-color: var(--th-primary);
    background: var(--th-primary);
    color: #fff;
}

/* ROWS */

.th-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    padding: 15px 0;
    border-bottom: 1px solid #edf1f5;
    color: inherit;
    text-decoration: none;
}

.th-item:last-of-type {
    border-bottom: 0;
}

.th-item:hover .th-title {
    color: var(--th-primary);
}

.th-left {
    display: flex;
    align-items: center;
    gap: 12px;
    min-width: 0;
}

.th-icon {
    flex: 0 0 42px;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 42px;
    height: 42px;
    border-radius: 12px;
    font-size: 18px;
}

.th-icon.credit {
    background: #e7f7f1;
    color: var(--th-green);
}

.th-icon.debit {
    background: #fdeeee;
    color: var(--th-red);
}

.th-details {
    min-width: 0;
}

.th-title {
    color: var(--th-text);
    font-size: 13px;
    font-weight: 800;
    overflow-wrap: anywhere;
}

.th-ref {
    margin-top: 4px;
    color: var(--th-primary);
    font-size: 12px;
    font-weight: 600;
}

.th-date {
    margin-top: 3px;
    color: var(--th-muted);
    font-size: 12px;
}

.th-right {
    flex: 0 0 auto;
    text-align: right;
}

.th-amount {
    font-size: 14px;
    font-weight: 800;
    white-space: nowrap;
}

.th-amount.credit {
    color: var(--th-green);
}

.th-amount.debit {
    color: var(--th-red);
}

.th-status {
    display: inline-block;
    margin-top: 5px;
    padding: 4px 9px;
    border-radius: 20px;
    background: #f1f3f5;
    color: #687583;
    font-size: 12px;
    font-weight: 700;
}

.th-status.pending {
    background: #fff5e5;
    color: #b87919;
}

.th-status.success {
    background: #e7f7f1;
    color: #13865f;
}

.th-status.failed {
    background: #fff0f0;
    color: #c33e3e;
}

/* EMPTY */

.th-empty {
    padding: 40px 10px;
    text-align: center;
    color: var(--th-muted);
    font-size: 14px;
}

.th-empty i {
    display: block;
    margin-bottom: 10px;
    color: #b5c2cf;
    font-size: 34px;
}

/* PAGINATION */

.th-pager {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    margin-top: 18px;
    padding-top: 16px;
    border-top: 1px solid #edf1f5;
    color: var(--th-muted);
    font-size: 13px;
}

.th-pages {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
}

.th-pages a,
.th-pages span {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 36px;
    height: 36px;
    padding: 0 12px;
    border: 1px solid #d9e3ec;
    border-radius: 8px;
    background: #fff;
    color: var(--th-primary);
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
}

.th-pages a:hover {
    background: #f3f7fb;
}

.th-pages .current {
    border-color: var(--th-primary);
    background: var(--th-primary);
    color: #fff;
}

/* MOBILE: leave room for the bottom navigation bar */

@media (max-width: 767px) {

    .main {
        padding: 19px 14px 105px;
    }

    .th-head h2 {
        font-size: 21px;
    }

    .th-card {
        padding: 16px;
    }

    .th-stmt {
        width: 100%;
        justify-content: center;
    }

    .th-pager {
        justify-content: center;
        text-align: center;
    }
}

</style>

<div class="main" id="main">

<div class="th-wrap">

    <div class="th-head">

        <div>
            <h2>Transaction History</h2>
            <p>All of your account activity in one place.</p>
        </div>

        <a href="statement.php" class="th-stmt">
            <i class="bi bi-download"></i> Download Statement
        </a>

    </div>

    <div class="th-card">

        <form method="GET" action="transactions.php" class="th-search">

            <?php if ($filter !== ''): ?>
                <input type="hidden" name="filter" value="<?php echo txEsc($filter); ?>">
            <?php endif; ?>

            <input
                type="text"
                name="search"
                maxlength="100"
                placeholder="Search by description or reference..."
                value="<?php echo txEsc($search); ?>"
            >

            <button type="submit">Search</button>

        </form>

        <div class="th-filters">
            <a href="<?php echo txEsc(txFilterLink('', $search)); ?>" class="th-pill <?php echo ($filter === '') ? 'active' : ''; ?>">All</a>
            <a href="<?php echo txEsc(txFilterLink('debit', $search)); ?>" class="th-pill <?php echo ($filter === 'debit') ? 'active' : ''; ?>">Debit</a>
            <a href="<?php echo txEsc(txFilterLink('credit', $search)); ?>" class="th-pill <?php echo ($filter === 'credit') ? 'active' : ''; ?>">Credit</a>
        </div>

        <?php if (count($rows) === 0): ?>

            <div class="th-empty">
                <i class="bi bi-receipt"></i>
                <strong>No transactions found</strong>
                <div>
                    <?php echo ($search !== '' || $filter !== '')
                        ? 'Try a different search or filter.'
                        : 'Your account activity will appear here.'; ?>
                </div>
            </div>

        <?php else: ?>

            <?php foreach ($rows as $row): ?>

                <?php
                $description = strtolower((string)($row['description'] ?? ''));
                $type = strtolower((string)($row['transaction_type'] ?? ''));
                $transactionId = (int)$row['id'];
                $status = strtolower((string)($row['status'] ?? ''));
                $isTransfer = !empty($row['transfer_id']);
                $isReversed = !empty($row['reversed']);

                /*
                | WHICH RECEIPT OPENS
                */
                if ($isTransfer) {

                    $transferId = (int)$row['transfer_id'];

                    if ($status === 'failed') {
                        $link = "transfer_cancelled.php?id=" . $transferId;
                    } elseif ($status === 'pending') {
                        $link = "transfer_status.php?id=" . $transferId;
                    } else {
                        $link = "transfer_progress.php?id=" . $transferId;
                    }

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
                | DESCRIPTION
                */
                $parts = explode('|', (string)($row['description'] ?? ''));

                if ($type === 'credit' && strpos($description, 'deposit from') !== false) {

                    $sender = strtoupper(trim(str_replace('deposit from', '', $description === '' ? '' : strtolower($parts[0] ?? ''))));
                    $paymentType = strtoupper(trim($parts[1] ?? 'TRANSFER'));

                    $cleanDescription = $paymentType . " FROM " . $sender;

                } elseif ($type === 'debit') {

                    $reason = strtoupper(trim($parts[0] ?? 'DEBIT'));
                    $typeTxt = strtoupper(trim($parts[1] ?? ''));

                    $cleanDescription = $reason . ($typeTxt ? " | " . $typeTxt : "");

                } else {

                    $cleanDescription = strtoupper((string)($row['description'] ?? 'TRANSACTION'));
                }

                /*
                | STATUS TEXT AND COLOUR
                */
                if ($isReversed) {

                    $statusText = 'Reversed';
                    $statusClass = 'failed';

                } elseif ($status === 'failed' && $isTransfer) {

                    $statusText = 'Cancelled';
                    $statusClass = 'failed';

                } elseif ($status === 'pending') {

                    $statusText = 'Pending';
                    $statusClass = 'pending';

                } elseif (in_array($status, ['completed', 'successful'], true)) {

                    $statusText = ucfirst($status);
                    $statusClass = 'success';

                } elseif (in_array($status, ['failed', 'declined', 'rejected', 'cancelled', 'canceled', 'reversed'], true)) {

                    $statusText = ucfirst($status);
                    $statusClass = 'failed';

                } else {

                    $statusText = ucfirst($status === '' ? 'unknown' : $status);
                    $statusClass = '';
                }

                $isCredit = ($type === 'credit');
                $sideClass = $isCredit ? 'credit' : 'debit';
                ?>

                <a href="<?php echo txEsc($link); ?>" class="th-item">

                    <div class="th-left">

                        <div class="th-icon <?php echo $sideClass; ?>">
                            <i class="bi <?php echo $isCredit ? 'bi-arrow-down-left' : 'bi-arrow-up-right'; ?>"></i>
                        </div>

                        <div class="th-details">

                            <div class="th-title"><?php echo txEsc($cleanDescription); ?></div>

                            <div class="th-ref">
                                Reference BRK<?php echo str_pad((string)$transactionId, 8, '0', STR_PAD_LEFT); ?>
                            </div>

                            <div class="th-date">
                                <?php echo !empty($row['created_at'])
                                    ? txEsc(date("d M Y, h:i A", strtotime($row['created_at'])))
                                    : ''; ?>
                            </div>

                        </div>

                    </div>

                    <div class="th-right">

                        <div class="th-amount <?php echo $sideClass; ?>">
                            <?php echo $isCredit ? '+' : '-'; ?><?php echo txEsc(moneyText((float)($row['amount'] ?? 0), $currencyRaw)); ?>
                        </div>

                        <span class="th-status <?php echo $statusClass; ?>">
                            <?php echo txEsc($statusText); ?>
                        </span>

                    </div>

                </a>

            <?php endforeach; ?>

            <?php if ($pages > 1): ?>

                <?php
                $from = $start + 1;
                $to = min($start + $limit, $total);

                $windowStart = max(1, $page - 2);
                $windowEnd = min($pages, $page + 2);
                ?>

                <div class="th-pager">

                    <div>Showing <?php echo (int)$from; ?>&ndash;<?php echo (int)$to; ?> of <?php echo (int)$total; ?></div>

                    <div class="th-pages">

                        <?php if ($page > 1): ?>
                            <a href="<?php echo txEsc(txPageLink($page - 1, $filter, $search)); ?>">Previous</a>
                        <?php endif; ?>

                        <?php if ($windowStart > 1): ?>
                            <a href="<?php echo txEsc(txPageLink(1, $filter, $search)); ?>">1</a>
                            <?php if ($windowStart > 2): ?><span>&hellip;</span><?php endif; ?>
                        <?php endif; ?>

                        <?php for ($i = $windowStart; $i <= $windowEnd; $i++): ?>
                            <?php if ($i === $page): ?>
                                <span class="current"><?php echo (int)$i; ?></span>
                            <?php else: ?>
                                <a href="<?php echo txEsc(txPageLink($i, $filter, $search)); ?>"><?php echo (int)$i; ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>

                        <?php if ($windowEnd < $pages): ?>
                            <?php if ($windowEnd < $pages - 1): ?><span>&hellip;</span><?php endif; ?>
                            <a href="<?php echo txEsc(txPageLink($pages, $filter, $search)); ?>"><?php echo (int)$pages; ?></a>
                        <?php endif; ?>

                        <?php if ($page < $pages): ?>
                            <a href="<?php echo txEsc(txPageLink($page + 1, $filter, $search)); ?>">Next</a>
                        <?php endif; ?>

                    </div>

                </div>

            <?php endif; ?>

        <?php endif; ?>

    </div>

</div>

</div>

<script>
document.title = "Transaction History | Southern Wells Credit Union";
</script>

<?php
/*
|--------------------------------------------------------------------------
| SHARED MOBILE BOTTOM NAVIGATION
|--------------------------------------------------------------------------
*/
require_once __DIR__ . "/inc/mobile_nav.php";

/*
|--------------------------------------------------------------------------
| SHARED FOOTER
|--------------------------------------------------------------------------
*/
require_once __DIR__ . "/inc/footer.php";
?>