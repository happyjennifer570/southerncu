<?php
require_once __DIR__ . "/inc/auth_check.php";
require_once __DIR__ . "/../inc/conn.php";
require_once __DIR__ . "/../inc/currency.php";

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

$user_id = (int) $_SESSION['user_id'];

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id <= 0) {
    header("Location: index.php");
    exit();
}

function tcEscape($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/*
|--------------------------------------------------------------------------
| FETCH THE CUSTOMER'S OWN TRANSFER
|--------------------------------------------------------------------------
*/
$stmt = $conn->prepare("
    SELECT *
    FROM transfer_requests
    WHERE id = ? AND user_id = ?
    LIMIT 1
");

$stmt->bind_param("ii", $id, $user_id);
$stmt->execute();

$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$row) {
    header("Location: index.php");
    exit();
}

/* Completed or still running transfers have their own pages */
if ($row['status'] === 'successful') {
    header("Location: transfer_success.php?id=" . $id);
    exit();
}

if ($row['status'] === 'pending') {
    header("Location: transfer_status.php?id=" . $id);
    exit();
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
    header("Location: index.php");
    exit();
}

$settingsResult = mysqli_query($conn, "SELECT * FROM website LIMIT 1");
$settings = $settingsResult ? mysqli_fetch_assoc($settingsResult) : [];

$sender = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));

$reference = "BRK" . str_pad($id, 8, "0", STR_PAD_LEFT);

$date = !empty($row['created_at'])
    ? date("d M Y, h:i A", strtotime($row['created_at']))
    : '';

$currencyRaw = (string)($user['currency'] ?? '');

$amountDisplay = moneyText((float)$row['amount'], $currencyRaw);
$zeroDisplay = moneyText(0, $currencyRaw);
$currencyLabel = currencyLabelOf($currencyRaw);

/*
|--------------------------------------------------------------------------
| SHARED SITE HEADER
|--------------------------------------------------------------------------
*/
require_once __DIR__ . "/inc/header.php";
?>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>

body {
    background: #f1f4f8;
}

.tc-wrap,
.tc-wrap * {
    box-sizing: border-box;
}

.tc-wrap {
    --tc-navy: #173f68;
    --tc-navy-dark: #102e4d;
    --tc-amber: #b7791f;
    --tc-border: #e5eaf0;
    --tc-text: #263445;
    --tc-muted: #788697;

    min-height: 70vh;
    color: var(--tc-text);
    font-family: 'Inter', Arial, sans-serif;
    -webkit-font-smoothing: antialiased;
}

.tc-page {
    width: 100%;
    max-width: 640px;
    margin: 0 auto;
    padding: 28px 14px 60px;
}

.tc-card {
    overflow: hidden;
    background: #fff;
    border: 1px solid #e9edf2;
    border-radius: 18px;
    box-shadow: 0 12px 45px rgba(25, 48, 75, .09);
}

.tc-top {
    padding: 16px 32px;
    border-bottom: 3px solid var(--tc-navy);
    color: var(--tc-navy);
    font-size: 14px;
    font-weight: 800;
    letter-spacing: .6px;
}

.tc-top small {
    display: block;
    margin-top: 4px;
    color: var(--tc-muted);
    font-size: 10px;
    font-weight: 500;
    letter-spacing: .4px;
}

.tc-content {
    padding: 36px 38px 30px;
}

.tc-label {
    margin-bottom: 24px;
    color: var(--tc-muted);
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 2.5px;
    text-align: center;
}

.tc-status {
    margin-bottom: 28px;
    text-align: center;
}

.tc-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 62px;
    height: 62px;
    margin: 0 auto 15px;
    border: 1px solid #f1dfb9;
    border-radius: 50%;
    background: #fdf5e4;
    color: var(--tc-amber);
    font-size: 30px;
    font-weight: 700;
}

.tc-status h1 {
    margin: 0 0 8px;
    color: var(--tc-navy-dark);
    font-size: 22px;
    font-weight: 800;
}

.tc-status p {
    margin: 0 auto;
    max-width: 440px;
    color: var(--tc-muted);
    font-size: 13px;
    line-height: 1.7;
}

.tc-amount-box {
    margin-bottom: 30px;
    padding: 26px 15px;
    border: 1px solid #e6ebf2;
    border-radius: 12px;
    background: #f7f9fc;
    text-align: center;
}

.tc-amount-caption {
    margin-bottom: 10px;
    color: var(--tc-muted);
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 1.2px;
}

.tc-amount-value {
    color: var(--tc-navy);
    font-size: 34px;
    font-weight: 800;
    letter-spacing: -1px;
    line-height: 1.15;
    overflow-wrap: anywhere;
}

.tc-amount-note {
    margin-top: 8px;
    color: var(--tc-amber);
    font-size: 11px;
    font-weight: 700;
}

.tc-heading {
    margin-bottom: 4px;
    padding-bottom: 12px;
    border-bottom: 2px solid var(--tc-navy);
    color: var(--tc-navy-dark);
    font-size: 14px;
    font-weight: 800;
}

.tc-row {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 20px;
    padding: 15px 2px;
    border-bottom: 1px solid var(--tc-border);
    font-size: 12px;
}

.tc-row .k {
    flex: 1;
    color: var(--tc-muted);
    font-weight: 500;
}

.tc-row .v {
    max-width: 60%;
    color: var(--tc-text);
    font-weight: 700;
    line-height: 1.6;
    text-align: right;
    overflow-wrap: anywhere;
}

.tc-row .v.ref {
    color: var(--tc-navy);
    letter-spacing: .5px;
}

.tc-pill {
    display: inline-block;
    padding: 4px 11px;
    border-radius: 20px;
    background: #fdf5e4;
    color: var(--tc-amber);
    font-size: 11px;
    font-weight: 700;
}

.tc-notice {
    display: flex;
    gap: 13px;
    margin-top: 26px;
    padding: 16px 18px;
    border: 1px solid #e4eaf2;
    border-radius: 8px;
    background: #f5f8fc;
}

.tc-notice .i {
    color: var(--tc-navy);
    font-size: 19px;
    font-weight: 700;
}

.tc-notice p {
    margin: 0;
    color: #697789;
    font-size: 11px;
    line-height: 1.8;
}

.tc-actions {
    display: flex;
    flex-direction: column;
    gap: 10px;
    padding: 22px 34px 26px;
    border-top: 1px solid var(--tc-border);
    background: #fafbfd;
}

.tc-btn {
    display: block;
    padding: 15px;
    border: none;
    border-radius: 8px;
    background: var(--tc-navy);
    color: #fff;
    font-size: 14px;
    font-weight: 700;
    text-align: center;
    text-decoration: none;
}

.tc-btn:hover {
    background: var(--tc-navy-dark);
    color: #fff;
}

.tc-btn.secondary {
    border: 1.5px solid #cdd9e5;
    background: #fff;
    color: var(--tc-navy);
}

.tc-btn.secondary:hover {
    background: #f3f7fb;
    color: var(--tc-navy);
}

.tc-foot {
    margin-top: 6px;
    color: var(--tc-muted);
    font-size: 10px;
    line-height: 1.8;
    text-align: center;
}

@media (max-width: 600px) {

    .tc-page {
        padding: 18px 10px 50px;
    }

    .tc-top {
        padding: 14px 16px;
    }

    .tc-content {
        padding: 26px 18px 22px;
    }

    .tc-amount-value {
        font-size: clamp(26px, 8vw, 32px);
    }

    .tc-row {
        gap: 10px;
        padding: 13px 0;
    }

    .tc-row .k {
        flex: 0 0 40%;
    }

    .tc-actions {
        padding: 18px;
    }
}

</style>

<div class="tc-wrap" id="tcWrap">

<main class="tc-page">

    <div class="tc-card">

        <div class="tc-top">
            SOUTHERN WELLS CREDIT UNION
            <small>Transaction Receipt</small>
        </div>

        <div class="tc-content">

            <div class="tc-label">TRANSACTION NOTICE</div>

            <div class="tc-status">

                <div class="tc-icon">&#10005;</div>

                <h1>Transfer Cancelled</h1>

                <p>
                    This transfer was cancelled before it was completed.
                    No money was taken from your account.
                </p>

            </div>

            <div class="tc-amount-box">

                <div class="tc-amount-caption">TRANSFER AMOUNT</div>

                <div class="tc-amount-value notranslate" translate="no"><?php echo tcEscape($amountDisplay); ?></div>

                <div class="tc-amount-note">Not debited</div>

            </div>

            <div class="tc-heading">Transaction Information</div>

            <div>

                <div class="tc-row">
                    <span class="k">Transaction Reference</span>
                    <span class="v ref notranslate" translate="no"><?php echo tcEscape($reference); ?></span>
                </div>

                <div class="tc-row">
                    <span class="k">Status</span>
                    <span class="v"><span class="tc-pill">Cancelled</span></span>
                </div>

                <div class="tc-row">
                    <span class="k">Date Requested</span>
                    <span class="v notranslate" translate="no"><?php echo tcEscape($date); ?></span>
                </div>

                <div class="tc-row">
                    <span class="k">Currency</span>
                    <span class="v notranslate" translate="no"><?php echo tcEscape($currencyLabel); ?></span>
                </div>

                <div class="tc-row">
                    <span class="k">Sender</span>
                    <span class="v notranslate" translate="no"><?php echo tcEscape($sender); ?></span>
                </div>

                <div class="tc-row">
                    <span class="k">Recipient</span>
                    <span class="v notranslate" translate="no"><?php echo tcEscape($row['account_name']); ?></span>
                </div>

                <div class="tc-row">
                    <span class="k">Recipient Account</span>
                    <span class="v notranslate" translate="no"><?php echo tcEscape($row['account_number']); ?></span>
                </div>

                <div class="tc-row">
                    <span class="k">Receiving Bank</span>
                    <span class="v notranslate" translate="no"><?php echo tcEscape($row['bank_name']); ?></span>
                </div>

                <div class="tc-row">
                    <span class="k">Description</span>
                    <span class="v"><?php echo tcEscape($row['remark']); ?></span>
                </div>

                <div class="tc-row">
                    <span class="k">Amount Debited</span>
                    <span class="v notranslate" translate="no"><?php echo tcEscape($zeroDisplay); ?></span>
                </div>

            </div>

            <div class="tc-notice">

                <div class="i">&#9432;</div>

                <p>
                    You can start a new transfer at any time.
                    If you did not cancel this transfer yourself or you have any questions,
                    please contact Southern Wells Credit Union customer support and quote the reference above.
                </p>

            </div>

        </div>

        <div class="tc-actions">

            <a href="transfer.php" class="tc-btn">Start a New Transfer</a>
            <a href="index.php" class="tc-btn secondary">Back to Dashboard</a>

            <div class="tc-foot">
                SOUTHERN WELLS CREDIT UNION<br>
                Please retain this notice for your records.
            </div>

        </div>

    </div>

</main>

</div>

<script>

document.title = "Transfer Cancelled | Southern Wells Credit Union";

/* Keep the page clear of a fixed site header */
function fitUnderHeader() {

    const wrap = document.getElementById("tcWrap");

    if (!wrap) {
        return;
    }

    wrap.style.paddingTop = "";

    let bottom = 0;

    document.querySelectorAll("body > *, body > * > *").forEach(function (element) {

        if (element === wrap || wrap.contains(element) || element.contains(wrap)) {
            return;
        }

        if (window.getComputedStyle(element).position !== "fixed") {
            return;
        }

        const rect = element.getBoundingClientRect();

        if (rect.height > 0 && rect.top <= 5 && rect.height < 200) {
            bottom = Math.max(bottom, rect.bottom);
        }
    });

    if (bottom <= 0) {
        return;
    }

    const wrapTop = wrap.getBoundingClientRect().top + window.pageYOffset;
    const overlap = bottom - wrapTop;

    if (overlap > 0) {
        wrap.style.paddingTop = (overlap + 12) + "px";
    }
}

window.addEventListener("load", fitUnderHeader);
window.addEventListener("resize", fitUnderHeader);
document.addEventListener("DOMContentLoaded", fitUnderHeader);

</script>

<?php include("inc/footer.php"); ?>