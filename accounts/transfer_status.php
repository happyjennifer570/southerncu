<?php
require_once __DIR__ . "/inc/auth_check.php";
require_once __DIR__ . "/../inc/conn.php";
require_once __DIR__ . "/../inc/currency.php";

/*
|--------------------------------------------------------------------------
| PREVENT OLD TRANSFER PAGES FROM BEING RESTORED FROM BROWSER CACHE
|--------------------------------------------------------------------------
*/
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

$user_id = (int) $_SESSION['user_id'];

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id <= 0) {
    header("Location: index.php");
    exit();
}

function tsEscape($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function tsMaskAccount($number) {

    $number = (string)$number;
    $length = strlen($number);

    if ($length <= 4) {
        return $number;
    }

    return str_repeat('*', min($length - 4, 6)) . substr($number, -4);
}

function tsInitial($name) {

    $name = trim((string)$name);

    if ($name !== '' && preg_match('/^./us', $name, $m)) {
        return strtoupper($m[0]);
    }

    return '?';
}

function tsPhaseKey($p) {

    if ($p < 25) return 'p0';
    if ($p < 50) return 'p1';
    if ($p < 75) return 'p2';
    if ($p < 90) return 'p3';

    return 'p4';
}

/*
|--------------------------------------------------------------------------
| FETCH TRANSFER BELONGING TO LOGGED-IN USER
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
    die("Transfer not found.");
}

/*
|--------------------------------------------------------------------------
| CHECK TRANSFER STATUS
|--------------------------------------------------------------------------
*/
if ($row['status'] === 'successful') {
    header("Location: transfer_success.php?id=" . $id);
    exit();
}

if ($row['status'] === 'failed') {
    header("Location: transfer_cancelled.php?id=" . $id);
    exit();
}

/*
|--------------------------------------------------------------------------
| CANCEL TRANSFER
|--------------------------------------------------------------------------
| Only the owner can cancel their own pending transfer.
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_transfer'])) {

    $cancelStmt = $conn->prepare("
        UPDATE transfer_requests
        SET status = 'failed'
        WHERE id = ? AND user_id = ? AND status = 'pending'
    ");

    $cancelStmt->bind_param("ii", $id, $user_id);
    $cancelStmt->execute();

    $cancelled = $cancelStmt->affected_rows;
    $cancelStmt->close();

    if ($cancelled > 0) {

        $transactionStmt = $conn->prepare("
            UPDATE transactions
            SET status = 'failed'
            WHERE transfer_id = ? AND user_id = ?
        ");

        $transactionStmt->bind_param("ii", $id, $user_id);
        $transactionStmt->execute();
        $transactionStmt->close();

        header("Location: transfer_cancelled.php?id=" . $id);
        exit();
    }

    header("Location: index.php");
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

$currencyRaw = (string)($user['currency'] ?? '');

/*
|--------------------------------------------------------------------------
| GET REQUIRED CODE SETTINGS
|--------------------------------------------------------------------------
*/
$codeStmt = $conn->prepare("
    SELECT *
    FROM transfer_codes
    WHERE user_id = ?
    ORDER BY id DESC
    LIMIT 1
");

$codeStmt->bind_param("i", $user_id);
$codeStmt->execute();

$codeRow = $codeStmt->get_result()->fetch_assoc();
$codeStmt->close();

$requiredCodes = isset($codeRow['required_codes'])
    ? (int) $codeRow['required_codes']
    : 4;

$requiredCodes = max(0, min(4, $requiredCodes));

$codeSettings = [];

$setQuery = mysqli_query($conn, "
    SELECT *
    FROM transfer_code_settings
");

if ($setQuery) {
    while ($s = mysqli_fetch_assoc($setQuery)) {
        $codeSettings[(int) $s['code_number']] = $s;
    }
}

$initialProgress = max(5, min(99, (int) $row['progress']));
$currentStage = (int) $row['current_stage'];

$showCancel = ($currentStage > 0 && $currentStage <= $requiredCodes);

$codeNames = [
    1 => $codeSettings[1]['name'] ?? 'Verification Code',
    2 => $codeSettings[2]['name'] ?? 'Verification Code',
    3 => $codeSettings[3]['name'] ?? 'Verification Code',
    4 => $codeSettings[4]['name'] ?? 'Verification Code'
];

$codeDescriptions = [
    1 => $codeSettings[1]['description'] ?? '',
    2 => $codeSettings[2]['description'] ?? '',
    3 => $codeSettings[3]['description'] ?? '',
    4 => $codeSettings[4]['description'] ?? ''
];

$amountDisplay = moneyText((float)$row['amount'], $currencyRaw);
$currencyLabel = currencyLabelOf($currencyRaw);
$summaryReference = "BRK" . str_pad($id, 8, "0", STR_PAD_LEFT);

/*
| Every status message exists ONCE on the page. The script only switches
| which one is visible, so browser translators (Google Translate, Chrome)
| translate them once and the text never flickers back to English.
*/
$statusTexts = [
    'p0'     => 'Validating your transfer details...',
    'p1'     => 'Running security checks...',
    'p2'     => 'Contacting the receiving bank...',
    'p3'     => 'Confirming with the receiving bank...',
    'p4'     => 'Finalising your transfer...',
    'verify' => 'Verification required to continue',
    'done'   => 'Transfer completed successfully',
    'error'  => 'Your transfer could not be completed'
];

$initialPhase = tsPhaseKey($initialProgress);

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
    background: #eef2f7;
}

.tx-wrap,
.tx-wrap *,
.tx-overlay,
.tx-overlay * {
    box-sizing: border-box;
}

.tx-wrap {
    --tx-navy: #173f68;
    --tx-navy-dark: #102e4d;
    --tx-navy-light: #245f97;
    --tx-green: #159b72;
    --tx-red: #c0392b;
    --tx-border: #e5eaf0;
    --tx-text: #263445;
    --tx-muted: #788697;

    min-height: 70vh;
    color: var(--tx-text);
    font-family: 'Inter', Arial, sans-serif;
    -webkit-font-smoothing: antialiased;
}

.tx-page {
    width: 100%;
    max-width: 580px;
    margin: 0 auto;
    padding: 26px 14px 60px;
}

.tx-exit {
    display: none;
    align-items: center;
    gap: 6px;
    margin: 0 0 14px 4px;
    color: var(--tx-navy);
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
}

.tx-exit:hover {
    text-decoration: underline;
}

.tx-card {
    overflow: hidden;
    border: 1px solid #e3e9f0;
    border-radius: 20px;
    background: #fff;
    box-shadow: 0 18px 50px rgba(20, 45, 75, .1);
}

/* ---------- HERO ---------- */

.tx-hero {
    position: relative;
    overflow: hidden;
    padding: 24px 28px 26px;
    background: linear-gradient(135deg, var(--tx-navy-dark) 0%, var(--tx-navy) 55%, var(--tx-navy-light) 100%);
    color: #fff;
}

.tx-hero::before,
.tx-hero::after {
    content: "";
    position: absolute;
    border: 1px solid rgba(255, 255, 255, .12);
    border-radius: 50%;
    pointer-events: none;
}

.tx-hero::before {
    width: 260px;
    height: 260px;
    top: -120px;
    right: -70px;
}

.tx-hero::after {
    width: 200px;
    height: 200px;
    bottom: -130px;
    right: 60px;
}

.tx-hero > * {
    position: relative;
    z-index: 1;
}

.tx-hero-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    margin-bottom: 18px;
}

.tx-live {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 5px 11px;
    border-radius: 20px;
    background: rgba(255, 255, 255, .14);
    font-size: 11px;
    font-weight: 700;
}

.tx-live i {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: #5be0b3;
    animation: tx-blink 1.3s ease-in-out infinite;
}

.tx-card.complete .tx-live i {
    animation: none;
}

@keyframes tx-blink {
    0%, 100% { opacity: 1; }
    50% { opacity: .25; }
}

.tx-ref {
    font-size: 11px;
    font-weight: 600;
    letter-spacing: .5px;
    opacity: .8;
}

.tx-hero-label {
    font-size: 12px;
    font-weight: 600;
    letter-spacing: .6px;
    opacity: .8;
}

.tx-hero-amount {
    margin: 4px 0 6px;
    font-size: clamp(30px, 9vw, 42px);
    font-weight: 800;
    letter-spacing: -1px;
    line-height: 1.15;
    overflow-wrap: anywhere;
}

.tx-hero-cur {
    margin-bottom: 18px;
    font-size: 12px;
    opacity: .85;
}

.tx-hero-to {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 14px;
    border-radius: 12px;
    background: rgba(255, 255, 255, .12);
}

.tx-avatar {
    flex: 0 0 auto;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: rgba(255, 255, 255, .92);
    color: var(--tx-navy);
    font-size: 17px;
    font-weight: 800;
}

.tx-to-label {
    font-size: 10px;
    font-weight: 700;
    letter-spacing: .8px;
    opacity: .7;
}

.tx-to-name {
    margin-top: 1px;
    font-size: 15px;
    font-weight: 700;
    overflow-wrap: anywhere;
}

.tx-to-bank {
    margin-top: 2px;
    font-size: 12px;
    opacity: .8;
    overflow-wrap: anywhere;
}

/* ---------- BODY ---------- */

.tx-body {
    padding: 24px 28px 26px;
}

/* ---------- STEPS ---------- */

.tx-steps {
    display: flex;
    align-items: flex-start;
    margin: 0 0 24px;
    padding: 0;
    list-style: none;
}

.tx-step {
    position: relative;
    flex: 1;
    text-align: center;
    color: #8a97a8;
    font-size: 12px;
}

.tx-step .dot {
    position: relative;
    z-index: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 30px;
    height: 30px;
    margin: 0 auto 8px;
    border-radius: 50%;
    background: #e6ecf3;
    color: #8a97a8;
    font-size: 12px;
    font-weight: 700;
    transition: background .3s, box-shadow .3s;
}

.tx-step:not(:last-child)::after {
    content: "";
    position: absolute;
    top: 14px;
    left: calc(50% + 19px);
    right: calc(-50% + 19px);
    height: 2px;
    background: #e6ecf3;
    transition: background .3s;
}

.tx-step.done .dot {
    background: var(--tx-green);
    color: #fff;
}

.tx-step.done .dot span {
    display: none;
}

.tx-step.done .dot::before {
    content: "\2713";
}

.tx-step.done:not(:last-child)::after {
    background: var(--tx-green);
}

.tx-step.active .dot {
    background: var(--tx-navy);
    color: #fff;
    box-shadow: 0 0 0 5px rgba(23, 63, 104, .12);
}

.tx-step.active,
.tx-step.done {
    color: var(--tx-text);
    font-weight: 600;
}

/* ---------- PROGRESS ---------- */

.tx-progress-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    margin-bottom: 10px;
    font-size: 13px;
}

.tx-status-text {
    display: flex;
    align-items: center;
    gap: 9px;
    min-width: 0;
    color: #5b6b7d;
    font-weight: 500;
}

.tx-spinner {
    flex: 0 0 auto;
    width: 15px;
    height: 15px;
    border: 2px solid rgba(23, 63, 104, .18);
    border-top-color: var(--tx-navy);
    border-radius: 50%;
    animation: tx-spin .8s linear infinite;
}

.tx-spinner.paused {
    display: none;
}

@keyframes tx-spin {
    to { transform: rotate(360deg); }
}

/* All status messages sit in the same spot; only one is visible */
.tx-stack {
    display: grid;
    min-width: 0;
}

.tx-phase {
    grid-area: 1 / 1;
    visibility: hidden;
    opacity: 0;
}

.tx-phase.on {
    visibility: visible;
    opacity: 1;
}

.tx-percent {
    flex: 0 0 auto;
    color: var(--tx-navy);
    font-size: 16px;
    font-weight: 800;
}

.tx-bar {
    height: 11px;
    overflow: hidden;
    border-radius: 11px;
    background: #e6ecf3;
}

.tx-bar-fill {
    position: relative;
    height: 100%;
    overflow: hidden;
    border-radius: 11px;
    background: linear-gradient(90deg, #1f5a92, var(--tx-navy));
    transition: width .35s linear, background .4s;
}

.tx-bar-fill::after {
    content: "";
    position: absolute;
    top: 0;
    bottom: 0;
    left: -40%;
    width: 40%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, .45), transparent);
    opacity: 0;
}

.tx-bar-fill.running::after {
    opacity: 1;
    animation: tx-shine 1.4s ease-in-out infinite;
}

@keyframes tx-shine {
    to { left: 110%; }
}

.tx-card.complete .tx-bar-fill {
    background: linear-gradient(90deg, #1bb384, var(--tx-green));
}

.tx-card.complete .tx-percent {
    color: var(--tx-green);
}

/* ---------- CODE ENTRY ---------- */

#codeBox {
    margin-top: 24px;
}

.tx-code {
    position: relative;
    padding: 22px 20px 20px;
    border: 1.5px solid #c9dcf0;
    border-radius: 16px;
    background: linear-gradient(180deg, #f3f9ff, #fff);
    scroll-margin-top: 110px;
    animation: tx-rise .4s ease both, tx-pulse 1.6s ease-out 2;
}

@keyframes tx-rise {
    from { opacity: 0; transform: translateY(14px); }
    to { opacity: 1; transform: translateY(0); }
}

@keyframes tx-pulse {
    0% { box-shadow: 0 0 0 0 rgba(31, 90, 146, .35); }
    100% { box-shadow: 0 0 0 18px rgba(31, 90, 146, 0); }
}

.tx-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    margin-bottom: 12px;
    padding: 5px 11px;
    border-radius: 20px;
    background: #fff3d9;
    color: #96660b;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: .5px;
}

.tx-code-title {
    margin: 0 0 6px;
    color: var(--tx-navy-dark);
    font-size: 18px;
    font-weight: 800;
}

.tx-code-desc {
    margin: 0 0 16px;
    color: #5b6b7d;
    font-size: 13px;
    line-height: 1.65;
}

.tx-code label {
    display: block;
    margin-bottom: 7px;
    color: #34495e;
    font-size: 12px;
    font-weight: 700;
}

.tx-input {
    display: block;
    width: 100%;
    height: 54px;
    padding: 0 16px;
    border: 1.5px solid #d3dde8;
    border-radius: 12px;
    background: #fff;
    color: var(--tx-text);
    font-family: inherit;
    font-size: 18px;
    font-weight: 700;
    letter-spacing: 2px;
    text-transform: uppercase;
    outline: none;
}

.tx-input::placeholder {
    color: #a3b0be;
    font-size: 15px;
    font-weight: 500;
    letter-spacing: .3px;
    text-transform: none;
}

.tx-input:focus {
    border-color: var(--tx-navy);
    box-shadow: 0 0 0 4px rgba(23, 63, 104, .1);
}

.tx-input.invalid {
    border-color: var(--tx-red);
    box-shadow: 0 0 0 4px rgba(192, 57, 43, .1);
}

.tx-help {
    margin: 9px 0 0;
    color: var(--tx-muted);
    font-size: 12px;
    line-height: 1.55;
}

.tx-error {
    display: none;
    align-items: flex-start;
    gap: 10px;
    margin: 14px 0 0;
    padding: 12px 14px;
    border: 1px solid #f3c9c4;
    border-radius: 10px;
    background: #fdf1f0;
    color: #a02e24;
    font-size: 13px;
    font-weight: 600;
    line-height: 1.55;
}

.tx-error.show {
    display: flex;
    animation: tx-rise .25s ease both;
}

.tx-error .icon {
    flex: 0 0 auto;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 20px;
    height: 20px;
    margin-top: 1px;
    border-radius: 50%;
    background: var(--tx-red);
    color: #fff;
    font-size: 12px;
    font-weight: 800;
}

.tx-btn {
    display: block;
    width: 100%;
    min-height: 52px;
    padding: 0 18px;
    border: none;
    border-radius: 12px;
    background: linear-gradient(135deg, var(--tx-navy-light), var(--tx-navy));
    color: #fff;
    font-family: inherit;
    font-size: 15px;
    font-weight: 700;
    line-height: 52px;
    text-align: center;
    text-decoration: none;
    cursor: pointer;
    box-shadow: 0 8px 20px rgba(23, 63, 104, .22);
    transition: transform .15s, box-shadow .15s;
}

.tx-btn:hover {
    color: #fff;
    transform: translateY(-1px);
    box-shadow: 0 12px 24px rgba(23, 63, 104, .28);
}

.tx-btn:disabled {
    opacity: .7;
    cursor: wait;
    transform: none;
}

.tx-btn.secondary {
    border: 1.5px solid #cdd9e5;
    background: #fff;
    color: var(--tx-navy);
    box-shadow: none;
}

.tx-btn.secondary:hover {
    background: #f3f7fb;
    color: var(--tx-navy);
    box-shadow: none;
}

.tx-btn.danger {
    background: var(--tx-red);
    box-shadow: none;
}

/* ---------- CANCEL ---------- */

.tx-cancel-wrap {
    display: none;
    margin-top: 14px;
    text-align: center;
}

.tx-cancel-wrap.show {
    display: block;
}

.tx-cancel-link {
    padding: 8px 14px;
    border: none;
    background: none;
    color: var(--tx-red);
    font-family: inherit;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
}

.tx-cancel-link:hover {
    text-decoration: underline;
}

/* ---------- SECURITY NOTE ---------- */

.tx-note {
    display: flex;
    gap: 12px;
    margin-top: 24px;
    padding: 14px 16px;
    border: 1px solid #e4eaf2;
    border-radius: 12px;
    background: #f5f8fc;
    color: #697789;
    font-size: 12px;
    line-height: 1.7;
}

.tx-note strong {
    color: var(--tx-navy);
}

/* ---------- MODAL ---------- */

.tx-overlay {
    --tx-navy: #173f68;
    --tx-navy-dark: #102e4d;
    --tx-navy-light: #245f97;
    --tx-red: #c0392b;

    position: fixed;
    top: 0;
    right: 0;
    bottom: 0;
    left: 0;
    z-index: 100000;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 20px;
    background: rgba(10, 25, 45, .55);
    font-family: 'Inter', Arial, sans-serif;
}

.tx-overlay.show {
    display: flex;
}

.tx-modal {
    width: 100%;
    max-width: 400px;
    padding: 28px 24px 22px;
    border-radius: 18px;
    background: #fff;
    text-align: center;
    box-shadow: 0 24px 60px rgba(0, 0, 0, .25);
    animation: tx-rise .25s ease both;
}

.tx-modal h2 {
    margin: 0 0 10px;
    color: var(--tx-navy-dark);
    font-size: 19px;
    font-weight: 800;
}

.tx-modal p {
    margin: 0 0 22px;
    color: #5b6b7d;
    font-size: 14px;
    line-height: 1.65;
}

.tx-modal-actions {
    display: flex;
    gap: 10px;
}

.tx-modal-actions > * {
    flex: 1;
}

.tx-modal .tx-btn {
    min-height: 46px;
    font-size: 14px;
    line-height: 46px;
}

@media (max-width: 480px) {

    .tx-page {
        padding: 18px 12px 50px;
    }

    .tx-hero {
        padding: 20px 18px 22px;
    }

    .tx-body {
        padding: 20px 18px 22px;
    }

    .tx-modal-actions {
        flex-direction: column-reverse;
    }
}

@media (prefers-reduced-motion: reduce) {

    .tx-code,
    .tx-error.show,
    .tx-modal,
    .tx-live i,
    .tx-bar-fill.running::after {
        animation: none !important;
    }
}

</style>

<div class="tx-wrap" id="txWrap">

<main class="tx-page">

    <a href="index.php" class="tx-exit" id="exitArrow">&larr; Back to dashboard</a>

    <div class="tx-card" id="txCard">

        <div class="tx-hero">

            <div class="tx-hero-top">
                <span class="tx-live"><i></i> Processing</span>
                <span class="tx-ref notranslate" translate="no"><?php echo tsEscape($summaryReference); ?></span>
            </div>

            <div class="tx-hero-label">TRANSFER AMOUNT</div>
            <div class="tx-hero-amount notranslate" translate="no"><?php echo tsEscape($amountDisplay); ?></div>

            <div class="tx-hero-cur">
                Currency:
                <strong class="notranslate" translate="no"><?php echo tsEscape($currencyLabel); ?></strong>
            </div>

            <div class="tx-hero-to">

                <div class="tx-avatar notranslate" translate="no"><?php echo tsEscape(tsInitial($row['account_name'])); ?></div>

                <div>
                    <div class="tx-to-label">SENDING TO</div>
                    <div class="tx-to-name notranslate" translate="no"><?php echo tsEscape($row['account_name']); ?></div>
                    <div class="tx-to-bank notranslate" translate="no">
                        <?php echo tsEscape($row['bank_name']); ?>
                        &middot;
                        <?php echo tsEscape(tsMaskAccount($row['account_number'])); ?>
                    </div>
                </div>

            </div>

        </div>

        <div class="tx-body">

            <ol class="tx-steps" id="steps">
                <li class="tx-step done" data-step="1"><div class="dot"><span>1</span></div>Submitted</li>
                <li class="tx-step active" data-step="2"><div class="dot"><span>2</span></div>Verification</li>
                <li class="tx-step" data-step="3"><div class="dot"><span>3</span></div>Completed</li>
            </ol>

            <div class="tx-progress-top">

                <span class="tx-status-text">

                    <span class="tx-spinner" id="spinner"></span>

                    <span class="tx-stack" id="statusStack" aria-live="polite">
                        <?php foreach ($statusTexts as $statusKey => $statusText): ?>
                            <span
                                class="tx-phase <?php echo ($statusKey === $initialPhase) ? 'on' : ''; ?>"
                                data-key="<?php echo tsEscape($statusKey); ?>"
                            ><?php echo tsEscape($statusText); ?></span>
                        <?php endforeach; ?>
                    </span>

                </span>

                <span class="tx-percent notranslate" translate="no" id="percent"><?php echo (int) $initialProgress; ?>%</span>

            </div>

            <div
                class="tx-bar"
                role="progressbar"
                aria-valuemin="0"
                aria-valuemax="100"
                aria-valuenow="<?php echo (int) $initialProgress; ?>"
                id="barWrap"
            >
                <div class="tx-bar-fill" id="bar" style="width: <?php echo (int) $initialProgress; ?>%;"></div>
            </div>

            <div id="codeBox"></div>

            <div class="tx-cancel-wrap <?php echo $showCancel ? 'show' : ''; ?>" id="cancelWrap">
                <button type="button" class="tx-cancel-link" id="openCancel">Cancel this transfer</button>
            </div>

            <div class="tx-note">
                <span>&#128737;</span>
                <span>
                    <strong>For your protection:</strong>
                    only enter verification codes that were issued to you by Southern Wells Credit Union.
                    Never share your codes with anyone else.
                </span>
            </div>

        </div>

    </div>

</main>

</div>

<!-- CANCEL CONFIRMATION -->
<div class="tx-overlay" id="cancelOverlay">

    <div class="tx-modal" role="dialog" aria-modal="true" aria-labelledby="cancelTitle">

        <h2 id="cancelTitle">Cancel this transfer?</h2>

        <p>
            The transfer will be stopped and no money will be taken from your account.
            You can start a new transfer at any time.
        </p>

        <form method="POST" class="tx-modal-actions">

            <input type="hidden" name="cancel_transfer" value="1">

            <button type="button" class="tx-btn secondary" id="keepTransfer">Keep transfer</button>
            <button type="submit" class="tx-btn danger">Yes, cancel</button>

        </form>

    </div>

</div>

<script>

const transferId = <?php echo (int) $id; ?>;

let currentProgress = <?php echo (int) $initialProgress; ?>;

/*
|--------------------------------------------------------------------------
| LIVE VALUES
| "stage" is the code the customer is about to enter (1 to 4).
| "requiredCodes" is how many codes the admin currently requires.
| Both are refreshed from the server, so they follow any admin change.
|--------------------------------------------------------------------------
*/
let stage = <?php echo (int) $currentStage; ?>;
let requiredCodes = <?php echo (int) $requiredCodes; ?>;

const codeStages = [60, 75, 85, 95];

const codeNames = <?php
echo json_encode(
    $codeNames,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
);
?>;

const codeDescriptions = <?php
echo json_encode(
    $codeDescriptions,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
);
?>;

const byId = function (id) { return document.getElementById(id); };

const pageTitle = "Secure Transfer | Southern Wells Credit Union";

document.title = pageTitle;

const reduceMotion = window.matchMedia &&
    window.matchMedia("(prefers-reduced-motion: reduce)").matches;

/*
|--------------------------------------------------------------------------
| KEEP THE PAGE CLEAR OF A FIXED SITE HEADER
|--------------------------------------------------------------------------
*/
function fitUnderHeader() {

    const wrap = byId("txWrap");

    if (!wrap) {
        return;
    }

    wrap.style.paddingTop = "";

    let bottom = 0;

    document.querySelectorAll("body > *, body > * > *").forEach(function (element) {

        if (element === wrap || wrap.contains(element) || element.contains(wrap)) {
            return;
        }

        const style = window.getComputedStyle(element);

        if (style.position !== "fixed") {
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

/*
|--------------------------------------------------------------------------
| NAVIGATION CONTROL
|--------------------------------------------------------------------------
| COUNTING:           browser Back is blocked.
| WAITING FOR CODE:   browser Back is allowed.
| AFTER SUBMISSION:   browser Back is blocked again.
|--------------------------------------------------------------------------
*/

let transferPausedForCode = false;
let navigationGuardActive = false;
let transferCompleted = false;

let codeBoxVisible = false;
let finalizing = false;

const exitArrow = byId("exitArrow");

function lockTransferNavigation() {

    transferPausedForCode = false;

    exitArrow.style.display = "none";

    if (!navigationGuardActive) {

        history.pushState(
            { transferLocked: true },
            "",
            window.location.href
        );

        navigationGuardActive = true;
    }
}

function allowTransferNavigation() {

    transferPausedForCode = true;

    exitArrow.style.display = "inline-flex";
}

window.addEventListener("popstate", function () {

    if (transferCompleted) {
        return;
    }

    if (transferPausedForCode) {

        if (navigationGuardActive) {

            navigationGuardActive = false;

            history.back();
        }

    } else {

        history.go(1);

    }

});

window.addEventListener("pageshow", function (event) {

    if (event.persisted) {
        window.location.reload();
    }

});

/*
|--------------------------------------------------------------------------
| SCREEN HELPERS
|--------------------------------------------------------------------------
*/

function setPercent(value) {

    byId("percent").textContent = value + "%";
    byId("bar").style.width = value + "%";
    byId("barWrap").setAttribute("aria-valuenow", value);
}

function setSpinning(on) {

    byId("spinner").classList.toggle("paused", !on);
    byId("bar").classList.toggle("running", on);
}

/*
| Only switches which message is visible. The text itself is never
| rewritten, so translators never flip back to English.
*/
let currentStatusKey = "<?php echo tsEscape($initialPhase); ?>";

function setStatus(key) {

    if (key === currentStatusKey) {
        return;
    }

    currentStatusKey = key;

    byId("statusStack").querySelectorAll(".tx-phase").forEach(function (item) {
        item.classList.toggle("on", item.getAttribute("data-key") === key);
    });
}

function phaseKey(p) {

    if (p < 25) return "p0";
    if (p < 50) return "p1";
    if (p < 75) return "p2";
    if (p < 90) return "p3";

    return "p4";
}

function setStep(active) {

    document.querySelectorAll(".tx-step").forEach(function (item) {

        const number = parseInt(item.getAttribute("data-step"), 10);

        item.classList.toggle("done", number < active);
        item.classList.toggle("active", number === active);
    });
}

function revealCancel() {
    byId("cancelWrap").classList.add("show");
}

/* Scroll the code box into view so nobody has to hunt for it */
function bringIntoView(element) {

    if (!element) {
        return;
    }

    function scrollNow() {

        const rect = element.getBoundingClientRect();
        const tall = rect.height > window.innerHeight * 0.85;

        element.scrollIntoView({
            behavior: reduceMotion ? "auto" : "smooth",
            block: tall ? "start" : "center"
        });
    }

    requestAnimationFrame(function () {
        setTimeout(scrollNow, 150);
    });

    /* One more try in case the layout shifted afterwards */
    setTimeout(function () {

        const rect = element.getBoundingClientRect();

        if (rect.top < 0 || rect.bottom > window.innerHeight) {
            scrollNow();
        }

    }, 900);
}

/* Does the customer still have to enter a code right now? */
function needsCode() {
    return requiredCodes > 0 && (stage - 1) < requiredCodes;
}

/* Ask the server for the live state of this transfer */
function fetchState(callback) {

    fetch(
        "transfer_state.php?id=" + encodeURIComponent(transferId),
        { cache: "no-store" }
    )
    .then(function (response) { return response.json(); })
    .then(function (data) {
        callback(data && data.ok ? data : null);
    })
    .catch(function () {
        callback(null);
    });
}

/* Leave the page if the transfer is already finished or cancelled */
function leaveIfFinished(state) {

    if (!state) {
        return false;
    }

    if (state.status === "successful") {

        transferCompleted = true;

        window.location.replace("transfer_success.php?id=" + transferId);

        return true;
    }

    if (state.status === "failed") {

        transferCompleted = true;

        window.location.replace("transfer_cancelled.php?id=" + transferId);

        return true;
    }

    return false;
}

function applyLiveState(state) {

    if (!state) {
        return;
    }

    requiredCodes = state.required;

    if (state.stage >= 1) {
        stage = state.stage;
    }
}

/*
|--------------------------------------------------------------------------
| PROGRESS ANIMATION
|--------------------------------------------------------------------------
*/

function animateProgress(target, callback) {

    lockTransferNavigation();

    setSpinning(true);
    setStatus(phaseKey(currentProgress));

    let timer = setInterval(function () {

        if (currentProgress >= target) {

            clearInterval(timer);

            setSpinning(false);

            if (callback) {
                callback();
            }

            return;
        }

        currentProgress++;

        setPercent(currentProgress);
        setStatus(phaseKey(currentProgress));

        fetch(
            "update_progress.php?id=" +
            encodeURIComponent(transferId) +
            "&progress=" +
            encodeURIComponent(currentProgress),
            { cache: "no-store" }
        ).catch(function () {});

    }, 400);
}

/*
|--------------------------------------------------------------------------
| DECIDE WHAT HAPPENS NEXT
|--------------------------------------------------------------------------
*/

function nextStep() {

    if (!needsCode()) {
        finalizeTransfer();
        return;
    }

    const index = Math.min(Math.max(stage, 1), 4) - 1;

    animateProgress(codeStages[index], onStageReached);
}

/* The animation reached the code stage: re-check the live state first */
function onStageReached() {

    fetchState(function (state) {

        if (leaveIfFinished(state)) {
            return;
        }

        applyLiveState(state);

        if (!needsCode()) {
            finalizeTransfer();
            return;
        }

        showCodeInput();
    });
}

/*
|--------------------------------------------------------------------------
| CODE ENTRY
|--------------------------------------------------------------------------
*/

function makeElement(tag, className, text) {

    const element = document.createElement(tag);

    if (className) {
        element.className = className;
    }

    if (typeof text === "string") {
        element.textContent = text;
    }

    return element;
}

function showCodeError(message) {

    const box = byId("codeError");
    const input = byId("code");

    if (!box) {
        return;
    }

    box.innerHTML = "";

    box.appendChild(makeElement("span", "icon", "!"));
    box.appendChild(makeElement("span", "", message));

    box.classList.add("show");

    if (input) {
        input.classList.add("invalid");
        input.focus({ preventScroll: true });
        input.select();
    }

    box.scrollIntoView({
        behavior: reduceMotion ? "auto" : "smooth",
        block: "nearest"
    });
}

function clearCodeError() {

    const box = byId("codeError");
    const input = byId("code");

    if (box) {
        box.classList.remove("show");
        box.innerHTML = "";
    }

    if (input) {
        input.classList.remove("invalid");
    }
}

function showCodeInput() {

    codeBoxVisible = true;

    allowTransferNavigation();
    revealCancel();

    setStep(2);
    setStatus("verify");

    document.title = "Action required | Southern Wells Credit Union";

    fetch("mark_pending.php?id=" + encodeURIComponent(transferId), {
        cache: "no-store"
    }).catch(function () {});

    const title = codeNames[stage] || "Verification Code";
    const desc = codeDescriptions[stage] || "";

    const box = byId("codeBox");

    box.innerHTML = "";

    const wrap = makeElement("div", "tx-code");

    wrap.appendChild(makeElement("div", "tx-badge", "ACTION REQUIRED"));
    wrap.appendChild(makeElement("h2", "tx-code-title", title));

    if (desc) {
        wrap.appendChild(makeElement("p", "tx-code-desc", desc));
    }

    const label = makeElement("label", "", "Verification code");
    label.setAttribute("for", "code");

    const input = document.createElement("input");
    input.type = "text";
    input.id = "code";
    input.className = "tx-input";
    input.placeholder = "Enter your code";
    input.autocomplete = "off";
    input.spellcheck = false;
    input.setAttribute("autocapitalize", "characters");
    input.setAttribute("autocorrect", "off");

    input.addEventListener("input", clearCodeError);

    input.addEventListener("keydown", function (event) {
        if (event.key === "Enter") {
            event.preventDefault();
            submitCode();
        }
    });

    const help = makeElement(
        "p",
        "tx-help",
        "Enter the code exactly as it was given to you. Codes are not case sensitive."
    );

    const error = makeElement("div", "tx-error");
    error.id = "codeError";
    error.setAttribute("role", "alert");

    const button = makeElement("button", "tx-btn", "Verify and continue");
    button.type = "button";
    button.id = "codeSubmit";
    button.style.marginTop = "16px";
    button.addEventListener("click", submitCode);

    wrap.appendChild(label);
    wrap.appendChild(input);
    wrap.appendChild(help);
    wrap.appendChild(error);
    wrap.appendChild(button);

    box.appendChild(wrap);

    try {
        input.focus({ preventScroll: true });
    } catch (e) {}

    bringIntoView(wrap);
}

/*
|--------------------------------------------------------------------------
| SEND A CODE (OR AN EMPTY CODE) TO THE SERVER
|--------------------------------------------------------------------------
*/

function sendVerify(code, callback) {

    const formData = new FormData();

    formData.append("transfer_id", transferId);
    formData.append("code", code);

    fetch("verify_code.php", {
        method: "POST",
        body: formData,
        cache: "no-store"
    })
    .then(function (response) { return response.json(); })
    .then(function (data) { callback(data); })
    .catch(function () { callback(null); });
}

function goToSuccess() {

    animateProgress(100, function () {

        transferCompleted = true;

        byId("txCard").classList.add("complete");

        setStep(4);
        setStatus("done");

        setTimeout(function () {

            window.location.replace(
                "transfer_success.php?id=" + transferId
            );

        }, 900);

    });
}

/*
|--------------------------------------------------------------------------
| VERIFY THE CODE THE CUSTOMER TYPED
|--------------------------------------------------------------------------
*/

function submitCode() {

    const input = byId("code");
    const button = byId("codeSubmit");

    if (!input || !button || button.disabled) {
        return;
    }

    const code = input.value.trim();

    if (!code) {
        showCodeError("Please enter your verification code to continue.");
        return;
    }

    clearCodeError();

    lockTransferNavigation();

    button.disabled = true;
    button.textContent = "Verifying...";

    sendVerify(code, function (data) {

        if (data && data.status === "success") {

            codeBoxVisible = false;

            document.title = pageTitle;

            byId("codeBox").innerHTML = "";

            /* The server decided this was the last code that is needed */
            if (data.final_stage) {
                goToSuccess();
                return;
            }

            /* Otherwise continue with whatever the server says is next */
            stage = parseInt(data.stage, 10) || (stage + 1);

            if (typeof data.required !== "undefined") {
                requiredCodes = parseInt(data.required, 10);
            }

            nextStep();

            return;
        }

        /* Wrong code or a problem: stay on this code and explain clearly */
        allowTransferNavigation();

        button.disabled = false;
        button.textContent = "Verify and continue";

        showCodeError(
            data && data.message
                ? data.message
                : "We could not verify your code right now. Please check your connection and try again."
        );
    });
}

/*
|--------------------------------------------------------------------------
| NO MORE CODES NEEDED: COMPLETE THE TRANSFER
| Used for zero-code transfers, and whenever the admin lowers the number
| of required codes to what the customer has already entered.
|--------------------------------------------------------------------------
*/

function finalizeTransfer() {

    if (finalizing) {
        return;
    }

    finalizing = true;
    codeBoxVisible = false;

    document.title = pageTitle;

    byId("codeBox").innerHTML = "";

    lockTransferNavigation();

    animateProgress(60, function () {

        sendVerify("", function (data) {

            if (data && data.status === "success") {

                goToSuccess();

                return;
            }

            /* The admin raised the requirement again: carry on with codes */
            if (data && data.code_needed) {

                finalizing = false;

                stage = parseInt(data.stage, 10) || stage;
                requiredCodes = parseInt(data.required, 10);

                nextStep();

                return;
            }

            finalizing = false;

            showTransferError(
                data && data.message
                    ? data.message
                    : "We were unable to complete this transfer. Please try again in a moment."
            );
        });
    });
}

/*
|--------------------------------------------------------------------------
| SHOW A PROBLEM WITH A WAY OUT
|--------------------------------------------------------------------------
*/

function showTransferError(message) {

    allowTransferNavigation();

    codeBoxVisible = false;

    setStatus("error");

    const box = byId("codeBox");

    box.innerHTML = "";

    const error = makeElement("div", "tx-error show");
    error.setAttribute("role", "alert");
    error.appendChild(makeElement("span", "icon", "!"));
    error.appendChild(makeElement("span", "", message));

    const back = makeElement("a", "tx-btn secondary", "Back to dashboard");
    back.href = "index.php";
    back.style.marginTop = "14px";

    box.appendChild(error);
    box.appendChild(back);

    revealCancel();
    bringIntoView(error);
}

/*
|--------------------------------------------------------------------------
| CANCEL CONFIRMATION
|--------------------------------------------------------------------------
*/

const cancelOverlay = byId("cancelOverlay");

byId("openCancel").addEventListener("click", function () {
    cancelOverlay.classList.add("show");
});

byId("keepTransfer").addEventListener("click", function () {
    cancelOverlay.classList.remove("show");
});

cancelOverlay.addEventListener("click", function (event) {
    if (event.target === cancelOverlay) {
        cancelOverlay.classList.remove("show");
    }
});

document.addEventListener("keydown", function (event) {
    if (event.key === "Escape") {
        cancelOverlay.classList.remove("show");
    }
});

/*
|--------------------------------------------------------------------------
| WATCH FOR ADMIN CHANGES WHILE A CODE BOX IS ON SCREEN
|--------------------------------------------------------------------------
*/

setInterval(function () {

    if (!codeBoxVisible || !transferPausedForCode || finalizing || transferCompleted) {
        return;
    }

    fetchState(function (state) {

        if (!codeBoxVisible || !transferPausedForCode || finalizing || transferCompleted) {
            return;
        }

        if (leaveIfFinished(state)) {
            return;
        }

        if (!state) {
            return;
        }

        applyLiveState(state);

        /* The admin lowered the requirement: no more codes are needed */
        if (!needsCode()) {
            finalizeTransfer();
        }
    });

}, 4000);

/*
|--------------------------------------------------------------------------
| START
|--------------------------------------------------------------------------
*/

if (stage < 1) {
    stage = 1;
}

setPercent(currentProgress);

nextStep();

</script>

<?php include("inc/footer.php"); ?>