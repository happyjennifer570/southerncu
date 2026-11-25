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

if ($row['status'] === 'pending') {
    header("Location: transfer_status.php?id=" . $id);
    exit();
}

if ($row['status'] !== 'successful') {
    header("Location: transfer_cancelled.php?id=" . $id);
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

$sessionId = strtoupper(substr(hash('sha256', $user_id . $id), 0, 12));

$dateText = !empty($row['created_at'])
    ? date("d M Y, h:i A", strtotime($row['created_at']))
    : date("d M Y, h:i A");

/*
|--------------------------------------------------------------------------
| MONEY IN THE CUSTOMER'S OWN CURRENCY
|--------------------------------------------------------------------------
*/
$currencyRaw = (string)($user['currency'] ?? '');

$amountRaw = (float)$row['amount'];
$amountDisplay = moneyText($amountRaw, $currencyRaw);
$balanceDisplay = moneyText((float)($user['balance'] ?? 0), $currencyRaw);
$currencyPrefixText = currencyPrefix($currencyRaw);
$currencyLabel = currencyLabelOf($currencyRaw);

/* Data handed to the PDF builder */
$receipt = [
    'reference'   => $reference,
    'session'     => $sessionId,
    'amount'      => moneyPdfText($amountRaw, $currencyRaw),
    'currency'    => $currencyLabel,
    'date'        => $dateText,
    'sender'      => $sender,
    'recipient'   => (string)$row['account_name'],
    'account'     => (string)$row['account_number'],
    'bank'        => (string)$row['bank_name'],
    'description' => (string)($row['remark'] ?? ''),
    'file'        => 'Southern-Wells-Credit-Union-Transfer-Receipt-' . $reference . '.pdf'
];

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
    background: #eef3f8;
}

.ts-wrap,
.ts-wrap * {
    box-sizing: border-box;
}

.ts-wrap {
    --ts-navy: #173f68;
    --ts-navy-dark: #102e4d;
    --ts-navy-light: #245f97;
    --ts-green: #159b72;
    --ts-green-dark: #0f7a58;
    --ts-border: #e5eaf0;
    --ts-text: #263445;
    --ts-muted: #788697;

    min-height: 70vh;
    background: radial-gradient(900px 380px at 50% -120px, rgba(21, 155, 114, .16), transparent 70%);
    color: var(--ts-text);
    font-family: 'Inter', Arial, sans-serif;
    -webkit-font-smoothing: antialiased;
}

#tsConfetti {
    position: fixed;
    top: 0;
    right: 0;
    bottom: 0;
    left: 0;
    z-index: 50;
    overflow: hidden;
    pointer-events: none;
}

#tsConfetti i {
    position: absolute;
    border-radius: 2px;
    opacity: 0;
    animation: ts-confetti 2.8s cubic-bezier(.2, .7, .3, 1) forwards;
}

@keyframes ts-confetti {
    0% {
        opacity: 1;
        transform: translate(0, 0) rotate(0deg);
    }
    35% {
        opacity: 1;
        transform: translate(calc(var(--dx) * .6), var(--dy)) rotate(calc(var(--rot) * .5));
    }
    100% {
        opacity: 0;
        transform: translate(var(--dx), calc(var(--dy) + 560px)) rotate(var(--rot));
    }
}

.ts-page {
    width: 100%;
    max-width: 540px;
    margin: 0 auto;
    padding: 28px 14px 60px;
}

.ts-card {
    position: relative;
    overflow: hidden;
    border: 1px solid #e3e9f0;
    border-radius: 22px;
    background: #fff;
    box-shadow: 0 22px 60px rgba(20, 45, 75, .12);
}

.ts-hero {
    position: relative;
    padding: 38px 28px 30px;
    text-align: center;
    background: linear-gradient(180deg, #effaf5 0%, #fff 100%);
}

/* ANIMATED CHECK */

.ts-ok-wrap {
    position: relative;
    width: 96px;
    height: 96px;
    margin: 0 auto 20px;
}

.ts-ok-ring {
    position: absolute;
    top: 0;
    right: 0;
    bottom: 0;
    left: 0;
    border-radius: 50%;
    background: rgba(21, 155, 114, .18);
    animation: ts-okpulse 2.2s ease-out infinite;
}

.ts-ok-badge {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 96px;
    height: 96px;
    border-radius: 50%;
    background: linear-gradient(135deg, #1bb384, #12896a);
    box-shadow: 0 16px 34px rgba(21, 155, 114, .36);
    animation: ts-okpop .55s cubic-bezier(.2, 1.4, .4, 1) both;
}

.ts-ok-badge svg {
    width: 50px;
    height: 50px;
}

.ts-ok-badge path {
    fill: none;
    stroke: #fff;
    stroke-width: 5;
    stroke-linecap: round;
    stroke-linejoin: round;
    stroke-dasharray: 50;
    stroke-dashoffset: 50;
    animation: ts-okdraw .5s ease .45s forwards;
}

@keyframes ts-okpop {
    from { transform: scale(.3); opacity: 0; }
    to { transform: scale(1); opacity: 1; }
}

@keyframes ts-okdraw {
    to { stroke-dashoffset: 0; }
}

@keyframes ts-okpulse {
    0% { transform: scale(1); opacity: .9; }
    100% { transform: scale(1.7); opacity: 0; }
}

.ts-hero h1 {
    margin: 0 0 8px;
    color: var(--ts-navy-dark);
    font-size: 26px;
    font-weight: 800;
    letter-spacing: -.3px;
    animation: ts-rise .5s ease .25s both;
}

.ts-hero p {
    margin: 0 auto;
    max-width: 380px;
    color: #5b6b7d;
    font-size: 14px;
    line-height: 1.65;
    animation: ts-rise .5s ease .35s both;
}

.ts-hero p strong {
    color: var(--ts-text);
}

.ts-amount {
    margin-top: 22px;
    animation: ts-rise .5s ease .45s both;
}

.ts-amount-label {
    color: var(--ts-muted);
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 1.4px;
}

.ts-amount-value {
    margin-top: 6px;
    color: var(--ts-navy);
    font-size: clamp(34px, 10vw, 46px);
    font-weight: 800;
    letter-spacing: -1.5px;
    line-height: 1.15;
    overflow-wrap: anywhere;
}

.ts-amount-cur {
    margin-top: 6px;
    color: var(--ts-muted);
    font-size: 12px;
    font-weight: 600;
}

.ts-chip {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    margin-top: 12px;
    padding: 6px 14px;
    border-radius: 20px;
    background: #e5f7f0;
    color: var(--ts-green-dark);
    font-size: 12px;
    font-weight: 700;
}

@keyframes ts-rise {
    from { opacity: 0; transform: translateY(12px); }
    to { opacity: 1; transform: translateY(0); }
}

/* DETAILS */

.ts-details {
    padding: 6px 28px;
}

.ts-details-title {
    margin: 0;
    padding: 4px 0 12px;
    border-bottom: 2px solid var(--ts-navy);
    color: var(--ts-navy-dark);
    font-size: 14px;
    font-weight: 800;
}

.ts-row {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 20px;
    padding: 14px 0;
    border-bottom: 1px solid var(--ts-border);
    font-size: 13px;
}

.ts-row:last-child {
    border-bottom: 0;
}

.ts-row .k {
    flex: 0 0 auto;
    color: var(--ts-muted);
}

.ts-row .v {
    max-width: 62%;
    color: var(--ts-text);
    font-weight: 700;
    line-height: 1.5;
    text-align: right;
    overflow-wrap: anywhere;
}

.ts-row .v.ref {
    color: var(--ts-navy);
    letter-spacing: .4px;
}

.ts-row .v.bal {
    color: var(--ts-green-dark);
}

/* ACTIONS */

.ts-actions {
    padding: 18px 28px 28px;
}

.ts-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    width: 100%;
    min-height: 56px;
    padding: 0 18px;
    border: none;
    border-radius: 14px;
    background: linear-gradient(135deg, var(--ts-navy-light), var(--ts-navy));
    color: #fff;
    font-family: inherit;
    font-size: 15px;
    font-weight: 700;
    text-decoration: none;
    cursor: pointer;
    box-shadow: 0 10px 24px rgba(23, 63, 104, .26);
    transition: transform .15s, box-shadow .15s;
}

.ts-btn:hover {
    color: #fff;
    transform: translateY(-1px);
    box-shadow: 0 14px 28px rgba(23, 63, 104, .32);
}

.ts-btn:disabled {
    opacity: .75;
    cursor: wait;
    transform: none;
}

.ts-btn svg {
    width: 20px;
    height: 20px;
    flex: 0 0 auto;
}

.ts-btn.secondary {
    margin-top: 12px;
    min-height: 52px;
    border: 1.5px solid #cdd9e5;
    background: #fff;
    color: var(--ts-navy);
    box-shadow: none;
}

.ts-btn.secondary:hover {
    background: #f3f7fb;
    color: var(--ts-navy);
    box-shadow: none;
}

.ts-dl-msg {
    display: none;
    margin-top: 12px;
    padding: 11px 14px;
    border-radius: 10px;
    background: #fdf1f0;
    color: #a02e24;
    font-size: 13px;
    font-weight: 600;
    line-height: 1.5;
}

.ts-dl-msg.show {
    display: block;
}

.ts-links {
    display: flex;
    justify-content: center;
    flex-wrap: wrap;
    gap: 8px 22px;
    margin-top: 18px;
}

.ts-links a {
    color: var(--ts-navy);
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
}

.ts-links a:hover {
    text-decoration: underline;
}

.ts-footer-text {
    margin-top: 22px;
    color: var(--ts-muted);
    font-size: 11px;
    line-height: 1.8;
    text-align: center;
}

@media (max-width: 480px) {

    .ts-page {
        padding: 18px 12px 50px;
    }

    .ts-hero {
        padding: 30px 18px 24px;
    }

    .ts-hero h1 {
        font-size: 23px;
    }

    .ts-details {
        padding: 4px 18px;
    }

    .ts-actions {
        padding: 16px 18px 24px;
    }

    .ts-row {
        gap: 12px;
    }
}

@media (prefers-reduced-motion: reduce) {

    .ts-ok-ring,
    .ts-ok-badge,
    .ts-ok-badge path,
    .ts-hero h1,
    .ts-hero p,
    .ts-amount {
        animation: none !important;
    }

    .ts-ok-badge path {
        stroke-dashoffset: 0;
    }
}

</style>

<div class="ts-wrap" id="tsWrap">

<div id="tsConfetti" aria-hidden="true"></div>

<main class="ts-page">

    <div class="ts-card">

        <div class="ts-hero">

            <div class="ts-ok-wrap">
                <div class="ts-ok-ring"></div>
                <div class="ts-ok-badge">
                    <svg viewBox="0 0 52 52" aria-hidden="true"><path d="M12 27 l9 9 19-20"/></svg>
                </div>
            </div>

            <h1>Transfer Successful</h1>

            <p>
                Your transfer to
                <strong class="notranslate" translate="no"><?php echo tsEscape($row['account_name']); ?></strong>
                has been completed.
            </p>

            <div class="ts-amount">
                <div class="ts-amount-label">TOTAL TRANSFER AMOUNT</div>
                <div
                    class="ts-amount-value notranslate"
                    translate="no"
                    id="amountValue"
                    data-amount="<?php echo tsEscape(number_format($amountRaw, 2, '.', '')); ?>"
                    data-prefix="<?php echo tsEscape($currencyPrefixText); ?>"
                    data-text="<?php echo tsEscape($amountDisplay); ?>"
                ><?php echo tsEscape($amountDisplay); ?></div>
                <div class="ts-amount-cur notranslate" translate="no"><?php echo tsEscape($currencyLabel); ?></div>
            </div>

            <span class="ts-chip">&#10003; Completed</span>

        </div>

        <div class="ts-details">

            <h2 class="ts-details-title">Transaction Summary</h2>

            <div class="ts-row">
                <span class="k">Reference</span>
                <span class="v ref notranslate" translate="no"><?php echo tsEscape($reference); ?></span>
            </div>

            <div class="ts-row">
                <span class="k">Date</span>
                <span class="v notranslate" translate="no"><?php echo tsEscape($dateText); ?></span>
            </div>

            <div class="ts-row">
                <span class="k">Currency</span>
                <span class="v notranslate" translate="no"><?php echo tsEscape($currencyLabel); ?></span>
            </div>

            <div class="ts-row">
                <span class="k">Recipient</span>
                <span class="v notranslate" translate="no"><?php echo tsEscape($row['account_name']); ?></span>
            </div>

            <div class="ts-row">
                <span class="k">Bank</span>
                <span class="v notranslate" translate="no"><?php echo tsEscape($row['bank_name']); ?></span>
            </div>

            <div class="ts-row">
                <span class="k">Account</span>
                <span class="v notranslate" translate="no"><?php echo tsEscape(tsMaskAccount($row['account_number'])); ?></span>
            </div>

            <div class="ts-row">
                <span class="k">Available balance</span>
                <span class="v bal notranslate" translate="no"><?php echo tsEscape($balanceDisplay); ?></span>
            </div>

        </div>

        <div class="ts-actions">

            <button type="button" class="ts-btn" id="downloadBtn">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 3v12"/><path d="M7 11l5 5 5-5"/><path d="M5 20h14"/>
                </svg>
                <span id="downloadLabel">Download Receipt (PDF)</span>
            </button>

            <div class="ts-dl-msg" id="dlMsg" role="alert"></div>

            <a href="transfer_progress.php?id=<?php echo (int) $id; ?>" class="ts-btn secondary">View Full Receipt</a>

            <div class="ts-links">
                <a href="transfer.php">Make another transfer</a>
                <a href="index.php">Back to dashboard</a>
            </div>

            <div class="ts-footer-text">
                SOUTHERN WELLS CREDIT UNION<br>
                Please keep your receipt for your records.
            </div>

        </div>

    </div>

</main>

</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>

<script>

const receipt = <?php
echo json_encode(
    $receipt,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
);
?>;

const reduceMotion = window.matchMedia &&
    window.matchMedia("(prefers-reduced-motion: reduce)").matches;

document.title = "Transfer Successful | Southern Wells Credit Union";

/*
|--------------------------------------------------------------------------
| KEEP THE PAGE CLEAR OF A FIXED SITE HEADER
|--------------------------------------------------------------------------
*/
function fitUnderHeader() {

    const wrap = document.getElementById("tsWrap");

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

/*
|--------------------------------------------------------------------------
| CONFETTI BURST
|--------------------------------------------------------------------------
*/
(function () {

    if (reduceMotion) {
        return;
    }

    const box = document.getElementById("tsConfetti");
    const colors = ["#159b72", "#173f68", "#f4b63f", "#4da3ff", "#e8644f", "#8e5cf0"];

    for (let i = 0; i < 48; i++) {

        const piece = document.createElement("i");
        const size = 6 + Math.random() * 7;

        piece.style.left = (44 + Math.random() * 12) + "%";
        piece.style.top = "30%";
        piece.style.width = size + "px";
        piece.style.height = (size * 0.45) + "px";
        piece.style.background = colors[i % colors.length];
        piece.style.animationDelay = (Math.random() * 0.2) + "s";

        piece.style.setProperty("--dx", ((Math.random() - 0.5) * 560) + "px");
        piece.style.setProperty("--dy", (-(90 + Math.random() * 200)) + "px");
        piece.style.setProperty("--rot", (Math.random() * 720) + "deg");

        box.appendChild(piece);
    }

    setTimeout(function () {
        box.innerHTML = "";
    }, 4500);

})();

/*
|--------------------------------------------------------------------------
| AMOUNT COUNT-UP (in the customer's own currency)
|--------------------------------------------------------------------------
*/
(function () {

    const element = document.getElementById("amountValue");

    if (!element || reduceMotion) {
        return;
    }

    const target = parseFloat(element.getAttribute("data-amount"));
    const prefix = element.getAttribute("data-prefix") || "";
    const finalText = element.getAttribute("data-text");

    if (!isFinite(target) || target <= 0) {
        return;
    }

    const duration = 1100;
    const started = performance.now();

    function frame(now) {

        const progress = Math.min(1, (now - started) / duration);
        const eased = 1 - Math.pow(1 - progress, 3);
        const value = target * eased;

        if (progress < 1) {

            element.textContent = prefix + value.toLocaleString("en-US", {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });

            requestAnimationFrame(frame);

        } else {

            element.textContent = finalText;
        }
    }

    requestAnimationFrame(frame);

})();

/*
|--------------------------------------------------------------------------
| PDF RECEIPT
| Drawn directly with text and lines, so it stays sharp when zoomed
| or printed, and the text can be selected and searched.
|--------------------------------------------------------------------------
*/

function loadLogo(done) {

    let finished = false;

    function finish(result) {

        if (finished) {
            return;
        }

        finished = true;
        done(result);
    }

    const img = new Image();

    img.onload = function () {

        try {

            if (!img.naturalWidth || !img.naturalHeight) {
                finish(null);
                return;
            }

            const canvas = document.createElement("canvas");

            canvas.width = img.naturalWidth;
            canvas.height = img.naturalHeight;

            canvas.getContext("2d").drawImage(img, 0, 0);

            finish({
                data: canvas.toDataURL("image/png"),
                w: img.naturalWidth,
                h: img.naturalHeight
            });

        } catch (e) {

            finish(null);
        }
    };

    img.onerror = function () { finish(null); };

    setTimeout(function () { finish(null); }, 4000);

    img.src = "assets/receipt.png";
}

function buildReceiptPdf(logo) {

    const jsPDF = window.jspdf.jsPDF;

    const doc = new jsPDF({ unit: "mm", format: "a4", compress: true });

    const W = 210;
    const M = 18;
    const R = W - M;

    const NAVY = [23, 63, 104];
    const DARK = [16, 46, 77];
    const TEXT = [38, 52, 69];
    const MUTED = [120, 134, 151];
    const GREEN = [21, 155, 114];
    const LINE = [229, 234, 240];

    function ink(c) { doc.setTextColor(c[0], c[1], c[2]); }
    function fill(c) { doc.setFillColor(c[0], c[1], c[2]); }
    function pen(c) { doc.setDrawColor(c[0], c[1], c[2]); }

    doc.setProperties({
        title: "Transfer Receipt " + receipt.reference,
        subject: "Southern Wells Credit Union transfer receipt",
        author: "Southern Wells Credit Union"
    });

    /* Watermark (drawn first, so everything else sits on top) */
    doc.setFont("helvetica", "bold");
    doc.setFontSize(84);
    doc.setTextColor(243, 246, 250);
    doc.text("Southern Wells cu", W / 2, 178, { align: "center" });

    /* Header */
    let logoWidth = 0;

    if (logo) {

        const h = 13;
        const w = Math.min(46, h * logo.w / logo.h);

        try {
            doc.addImage(logo.data, "PNG", M, 12, w, h);
            logoWidth = w + 5;
        } catch (e) {
            logoWidth = 0;
        }
    }

    doc.setFont("helvetica", "bold");
    doc.setFontSize(13);
    ink(NAVY);
    doc.text("SOUTHERN WELLS CREDIT UNION", M + logoWidth, 18.5);

    doc.setFont("helvetica", "normal");
    doc.setFontSize(8);
    ink(MUTED);
    doc.text("Transaction Receipt", M + logoWidth, 23.5);

    pen(NAVY);
    doc.setLineWidth(0.9);
    doc.line(M, 30, R, 30);

    /* Confirmation */
    doc.setFont("helvetica", "bold");
    doc.setFontSize(8);
    ink(MUTED);
    doc.text("TRANSACTION CONFIRMATION", W / 2, 42, { align: "center" });

    fill([229, 247, 240]);
    doc.circle(W / 2, 58, 9, "F");

    pen(GREEN);
    doc.setLineWidth(1.3);
    doc.setLineCap("round");
    doc.setLineJoin("round");
    doc.line(W / 2 - 4.2, 58.2, W / 2 - 1.2, 61.2);
    doc.line(W / 2 - 1.2, 61.2, W / 2 + 4.6, 54.8);
    doc.setLineCap("butt");

    doc.setFont("helvetica", "bold");
    doc.setFontSize(17);
    ink(DARK);
    doc.text("Transfer Successful", W / 2, 79, { align: "center" });

    doc.setFont("helvetica", "normal");
    doc.setFontSize(9);
    ink(MUTED);
    doc.text("This transfer has been completed successfully.", W / 2, 85.5, { align: "center" });

    /* Amount box */
    fill([247, 249, 252]);
    pen([230, 235, 242]);
    doc.setLineWidth(0.3);
    doc.roundedRect(M, 94, W - 2 * M, 30, 3, 3, "FD");

    doc.setFont("helvetica", "bold");
    doc.setFontSize(8);
    ink(MUTED);
    doc.text("TOTAL TRANSFER AMOUNT", W / 2, 102, { align: "center" });

    doc.setFontSize(26);
    ink(NAVY);
    doc.text(receipt.amount, W / 2, 114.5, { align: "center" });

    doc.setFontSize(8);
    ink(GREEN);
    doc.text("Completed Transaction", W / 2, 121, { align: "center" });

    /* Section heading */
    doc.setFont("helvetica", "bold");
    doc.setFontSize(11);
    ink(DARK);
    doc.text("Transaction Information", M, 137);

    pen(NAVY);
    doc.setLineWidth(0.7);
    doc.line(M, 140.5, R, 140.5);

    /* Rows */
    const rows = [
        ["Transaction Reference", receipt.reference, "ref"],
        ["Session ID", receipt.session, ""],
        ["Transaction Date", receipt.date, ""],
        ["Currency", receipt.currency, ""],
        ["Sender", receipt.sender, ""],
        ["Recipient", receipt.recipient, ""],
        ["Recipient Account", receipt.account, ""],
        ["Receiving Bank", receipt.bank, ""],
        ["Description", receipt.description || "-", ""],
        ["Status", "Completed", "ok"]
    ];

    let y = 148;

    rows.forEach(function (row) {

        doc.setFont("helvetica", "bold");
        doc.setFontSize(9);

        const lines = doc.splitTextToSize(String(row[1]), 100).slice(0, 2);

        doc.setFont("helvetica", "normal");
        ink(MUTED);
        doc.text(row[0], M, y);

        doc.setFont("helvetica", "bold");

        if (row[2] === "ref") {
            ink(NAVY);
        } else if (row[2] === "ok") {
            ink(GREEN);
        } else {
            ink(TEXT);
        }

        lines.forEach(function (line, index) {
            doc.text(line, R, y + index * 4.6, { align: "right" });
        });

        const divider = y + 3.6 + (lines.length - 1) * 4.6;

        pen(LINE);
        doc.setLineWidth(0.25);
        doc.line(M, divider, R, divider);

        y = divider + 6.4;
    });

    /* Note */
    const noteTop = Math.max(y + 2, 246);

    fill([245, 248, 252]);
    pen([228, 234, 242]);
    doc.setLineWidth(0.3);
    doc.roundedRect(M, noteTop, W - 2 * M, 19, 2, 2, "FD");

    doc.setFont("helvetica", "normal");
    doc.setFontSize(7.5);
    doc.setTextColor(105, 119, 137);

    const note = doc.splitTextToSize(
        "Keep this receipt for your records. It reflects the transaction status recorded in your " +
        "Southern Wells Credit Union account. Contact customer support if you have questions about this transaction.",
        W - 2 * M - 12
    );

    doc.text(note, M + 6, noteTop + 7, { lineHeightFactor: 1.5 });

    /* Footer */
    doc.setFontSize(7.5);
    ink(MUTED);
    doc.text(
        "SOUTHERN WELLS CREDIT UNION   |   Generated " + new Date().toLocaleString("en-GB"),
        W / 2,
        287,
        { align: "center" }
    );

    return doc;
}

const downloadBtn = document.getElementById("downloadBtn");
const downloadLabel = document.getElementById("downloadLabel");
const dlMsg = document.getElementById("dlMsg");

function showDlMessage(text) {
    dlMsg.textContent = text;
    dlMsg.classList.add("show");
}

downloadBtn.addEventListener("click", function () {

    if (downloadBtn.disabled) {
        return;
    }

    dlMsg.classList.remove("show");

    if (!window.jspdf || !window.jspdf.jsPDF) {
        showDlMessage(
            "The receipt could not be prepared because the download tool did not load. " +
            "Please check your internet connection and try again."
        );
        return;
    }

    downloadBtn.disabled = true;
    downloadLabel.textContent = "Preparing your receipt...";

    loadLogo(function (logo) {

        try {

            const doc = buildReceiptPdf(logo);

            doc.save(receipt.file);

            downloadLabel.textContent = "Receipt downloaded";

            setTimeout(function () {
                downloadLabel.textContent = "Download Receipt (PDF)";
                downloadBtn.disabled = false;
            }, 2200);

        } catch (error) {

            console.error("Receipt PDF error:", error);

            showDlMessage(
                "We could not create your receipt right now. " +
                "Please try again, or use View Full Receipt."
            );

            downloadLabel.textContent = "Download Receipt (PDF)";
            downloadBtn.disabled = false;
        }
    });
});

/*
|--------------------------------------------------------------------------
| BACK BUTTON PROTECTION
| Do not send the customer back to the finished transfer screen.
|--------------------------------------------------------------------------
*/
history.pushState({ transferSuccess: true }, "", location.href);

window.addEventListener("popstate", function () {
    window.location.replace("index.php");
});

window.addEventListener("pageshow", function (event) {

    if (event.persisted) {
        window.location.reload();
    }

});

</script>

<?php include("inc/footer.php"); ?>