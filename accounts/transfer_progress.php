
<?php
/*
|--------------------------------------------------------------------------
| CUSTOMER AUTHENTICATION
|--------------------------------------------------------------------------
*/
require_once __DIR__ . "/inc/auth_check.php";
require_once __DIR__ . "/../inc/conn.php";

/*
|--------------------------------------------------------------------------
| PREVENT BROWSER CACHING
|--------------------------------------------------------------------------
| This helps prevent an old transfer page from being restored after
| the transaction has already been completed.
|--------------------------------------------------------------------------
*/
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

$user_id = (int) $_SESSION['user_id'];

/*
|--------------------------------------------------------------------------
| VALIDATE TRANSFER ID
|--------------------------------------------------------------------------
*/
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$id = (int) $_GET['id'];

if ($id <= 0) {
    header("Location: index.php");
    exit();
}

/*
|--------------------------------------------------------------------------
| ESCAPE OUTPUT
|--------------------------------------------------------------------------
*/
function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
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
    header("Location: index.php");
    exit();
}

/*
|--------------------------------------------------------------------------
| SECURITY: READ-ONLY RECEIPT PAGE
|--------------------------------------------------------------------------
| This page must NEVER complete a transfer.
| This page must NEVER deduct a user's balance.
| Transfer completion and balance deduction must happen
| through the transfer verification backend only.
|--------------------------------------------------------------------------
*/

/*
|--------------------------------------------------------------------------
| CHECK ACTUAL DATABASE STATUS
|--------------------------------------------------------------------------
*/
if ($row['status'] !== 'successful') {

    /*
    | Pending transfer: return to the processing page.
    */
    if ($row['status'] === 'pending') {

        header("Location: transfer_status.php?id=" . $id);
        exit();
    }

    /*
    | Cancelled or failed transfers get their own receipt page.
    */
    if (in_array($row['status'], ['failed', 'cancelled', 'canceled'], true)) {
        header("Location: transfer_cancelled.php?id=" . $id);
        exit();
    }

    /*
    | Any other status: return to account dashboard.
    */
    header("Location: index.php");
    exit();
}

/*
|--------------------------------------------------------------------------
| FETCH LOGGED-IN USER
|--------------------------------------------------------------------------
*/
$userStmt = $conn->prepare("
    SELECT *
    FROM users
    WHERE id = ?
    LIMIT 1
");

$userStmt->bind_param("i", $user_id);
$userStmt->execute();

$user = $userStmt->get_result()->fetch_assoc();
$userStmt->close();

if (!$user) {
    header("Location: index.php");
    exit();
}

/*
|--------------------------------------------------------------------------
| STABLE RECEIPT DETAILS
|--------------------------------------------------------------------------
*/
$reference = "BRK" . str_pad($id, 8, "0", STR_PAD_LEFT);

$session_id = strtoupper(
    substr(hash('sha256', $user_id . $id), 0, 12)
);

$date = !empty($row['created_at'])
    ? date("d M Y, h:i A", strtotime($row['created_at']))
    : date("d M Y, h:i A");

$sender = trim(
    ($user['first_name'] ?? '') . ' ' .
    ($user['last_name'] ?? '')
);

require_once __DIR__ . "/../inc/currency.php";

$amount = moneyText((float)$row['amount'], $user['currency'] ?? '');
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Transaction Receipt | Southern Wells Credit Union</title>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>

:root {
    --primary: #173f68;
    --primary-dark: #102e4d;
    --green: #159b72;
    --background: #f1f4f8;
    --border: #e5eaf0;
    --text: #263445;
    --muted: #788697;
}

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 35px 16px;
    background: var(--background);
    font-family: 'Inter', Arial, sans-serif;
    color: var(--text);
    -webkit-font-smoothing: antialiased;
}

.page-container {
    width: 100%;
    max-width: 720px;
    margin: auto;
}

.receipt-card {
    background: #fff;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 12px 45px rgba(25, 48, 75, .09);
    border: 1px solid #e9edf2;
}

/* HEADER */

.receipt-header {
    padding: 27px 38px;
    border-bottom: 3px solid var(--primary);
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
}

.brand {
    display: flex;
    align-items: center;
    gap: 15px;
    min-width: 0;
}

.brand img {
    display: block;
    max-height: 55px;
    max-width: 175px;
    width: auto;
    object-fit: contain;
}

.brand-name {
    color: var(--primary);
    font-size: 16px;
    font-weight: 800;
    letter-spacing: .7px;
}

.brand-subtitle {
    color: var(--muted);
    font-size: 10px;
    margin-top: 5px;
    letter-spacing: .5px;
}

.done-link {
    text-decoration: none;
    color: var(--primary);
    font-size: 13px;
    font-weight: 700;
    white-space: nowrap;
}

/* CONTENT */

.receipt-content {
    padding: 40px 45px;
}

.receipt-label {
    text-align: center;
    color: var(--muted);
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 2.5px;
    margin-bottom: 28px;
}

.status-area {
    text-align: center;
    margin-bottom: 32px;
}

.success-icon {
    width: 62px;
    height: 62px;
    border-radius: 50%;
    background: #e5f7f0;
    color: var(--green);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 32px;
    font-weight: 700;
    margin: 0 auto 15px;
    border: 1px solid #ccefe1;
}

.status-area h2 {
    font-size: 22px;
    font-weight: 800;
    color: var(--primary-dark);
    margin: 0 0 8px;
}

.status-area p {
    font-size: 13px;
    color: var(--muted);
    margin: 0;
}

/* AMOUNT */

.amount-section {
    text-align: center;
    padding: 29px 15px;
    background: #f7f9fc;
    border: 1px solid #e6ebf2;
    border-radius: 12px;
    margin-bottom: 35px;
}

.amount-caption {
    color: var(--muted);
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 1.2px;
    margin-bottom: 12px;
}

.amount-value {
    font-size: 37px;
    font-weight: 800;
    color: var(--primary);
    letter-spacing: -1px;
    overflow-wrap: anywhere;
}

.currency-note {
    color: var(--green);
    font-size: 11px;
    font-weight: 700;
    margin-top: 9px;
}

/* TRANSACTION DETAILS */

.section-heading {
    font-size: 14px;
    font-weight: 800;
    color: var(--primary-dark);
    margin-bottom: 17px;
    padding-bottom: 12px;
    border-bottom: 2px solid var(--primary);
}

.details-box {
    border-top: 1px solid var(--border);
}

.detail-row {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 20px;
    padding: 16px 2px;
    border-bottom: 1px solid var(--border);
    font-size: 12px;
}

.detail-label {
    color: var(--muted);
    font-weight: 500;
    flex: 1;
}

.detail-value {
    color: var(--text);
    font-weight: 700;
    text-align: right;
    max-width: 60%;
    overflow-wrap: anywhere;
    line-height: 1.6;
}

.reference-value {
    color: var(--primary);
    letter-spacing: .6px;
}

/* TRANSACTION INFORMATION WATERMARK */

.transaction-details {
    position: relative;
    overflow: hidden;
}

.transaction-watermark {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    width: max-content;
    max-width: none;
    text-align: center;
    font-size: 130px;
    font-weight: 800;
    letter-spacing: -3px;
    color: rgba(31, 78, 121, .055);
    pointer-events: none;
    user-select: none;
    white-space: nowrap;
    z-index: 0;
}

.transaction-details-content {
    position: relative;
    z-index: 1;
}

/* NOTICE */

.receipt-note {
    margin-top: 28px;
    padding: 18px;
    border-radius: 8px;
    background: #f5f8fc;
    border: 1px solid #e4eaf2;
    display: flex;
    gap: 13px;
    align-items: flex-start;
}

.note-icon {
    color: var(--primary);
    font-size: 19px;
    font-weight: 700;
}

.receipt-note p {
    font-size: 11px;
    line-height: 1.8;
    color: #697789;
    margin: 0;
}

/* FOOTER */

.receipt-footer {
    padding: 25px 40px;
    background: #fafbfd;
    border-top: 1px solid var(--border);
    text-align: center;
}

.print-btn {
    width: 100%;
    border: none;
    border-radius: 8px;
    padding: 16px;
    background: var(--primary);
    color: #fff;
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
    transition: .2s;
}

.print-btn:hover {
    background: var(--primary-dark);
}

.print-btn:disabled {
    opacity: .7;
    cursor: wait;
}

.pdf-exporting .print-btn {
    display: none !important;
}

.footer-text {
    font-size: 10px;
    color: var(--muted);
    margin-top: 17px;
    line-height: 1.8;
}

/* MOBILE */

@media (max-width: 600px) {

    body {
        padding: 12px 10px;
    }

    .page-container {
        max-width: 100%;
    }

    .receipt-card {
        border-radius: 14px;
    }

    .receipt-header {
        padding: 19px 17px;
    }

    .brand {
        gap: 9px;
    }

    .brand img {
        max-width: 115px;
        max-height: 39px;
    }

    .brand-name {
        font-size: 11px;
    }

    .brand-subtitle {
        font-size: 9px;
    }

    .done-link {
        font-size: 11px;
    }

    .receipt-content {
        padding: 27px 19px;
    }

    .receipt-label {
        font-size: 10px;
        margin-bottom: 22px;
    }

    .success-icon {
        width: 56px;
        height: 56px;
        font-size: 28px;
    }

    .status-area h2 {
        font-size: 19px;
    }

    .amount-section {
        padding: 24px 12px;
        margin-bottom: 28px;
    }

    .amount-value {
        font-size: clamp(27px, 8vw, 35px);
    }

    .detail-row {
        padding: 14px 0;
        font-size: 12px;
        gap: 10px;
    }

    .detail-label {
        flex: 0 0 40%;
    }

    .detail-value {
        max-width: 60%;
    }

    .receipt-note {
        padding: 14px;
    }

    .receipt-footer {
        padding: 19px;
    }

    .transaction-watermark {
        font-size: 82px;
        letter-spacing: -3px;
    }

}

@media (max-width: 360px) {

    body {
        padding: 7px;
    }

    .receipt-content {
        padding: 23px 14px;
    }

    .receipt-header {
        padding: 16px 12px;
    }

    .detail-row {
        font-size: 11px;
    }

}

/* =========================================
   PDF CAPTURE LAYOUT
   Captures the receipt at a fixed desktop width
   without changing the live mobile receipt.
========================================= */

.pdf-capture-stage {
    position: fixed;
    top: 0;
    left: -10000px;
    width: 794px;
    height: auto;
    min-height: 0;
    overflow: visible;
    background: #ffffff;
    z-index: 999999;
    display: block;
    padding: 0;
    pointer-events: none;
}

.pdf-capture {
    display: block !important;
    width: 794px !important;
    min-width: 794px !important;
    max-width: 794px !important;
    margin: 0 !important;
    border-radius: 0 !important;
    box-shadow: none !important;
    background: #ffffff !important;
    overflow: hidden !important;
    flex-shrink: 0 !important;
}

.pdf-capture .receipt-header {
    padding: 27px 38px !important;
}

.pdf-capture .brand {
    gap: 15px !important;
}

.pdf-capture .brand img {
    display: block !important;
    width: auto !important;
    height: auto !important;
    max-height: 55px !important;
    max-width: 175px !important;
    object-fit: contain !important;
}

.pdf-capture .brand-name {
    font-size: 16px !important;
    letter-spacing: .7px !important;
}

.pdf-capture .brand-subtitle {
    font-size: 10px !important;
    letter-spacing: .5px !important;
}

.pdf-capture .done-link {
    display: none !important;
}

.pdf-capture .receipt-content {
    padding: 40px 45px !important;
}

.pdf-capture .receipt-label {
    font-size: 11px !important;
    margin-bottom: 28px !important;
}

.pdf-capture .status-area {
    margin-bottom: 32px !important;
}

.pdf-capture .success-icon {
    width: 62px !important;
    height: 62px !important;
    font-size: 32px !important;
}

.pdf-capture .status-area h2 {
    font-size: 22px !important;
}

.pdf-capture .status-area p {
    font-size: 13px !important;
}

.pdf-capture .amount-section {
    padding: 29px 15px !important;
    margin-bottom: 35px !important;
}

.pdf-capture .amount-value {
    font-size: 37px !important;
}

.pdf-capture .section-heading {
    font-size: 14px !important;
    margin-bottom: 17px !important;
    padding-bottom: 12px !important;
}

.pdf-capture .detail-row {
    gap: 20px !important;
    padding: 16px 2px !important;
    font-size: 12px !important;
}

.pdf-capture .detail-label {
    flex: 1 !important;
}

.pdf-capture .detail-value {
    max-width: 60% !important;
}

.pdf-capture .transaction-watermark {
    font-size: 136px !important;
    letter-spacing: -3px !important;
}

.pdf-capture .receipt-note {
    margin-top: 28px !important;
    padding: 18px !important;
}

.pdf-capture .receipt-note p {
    font-size: 11px !important;
}

.pdf-capture .receipt-footer {
    padding: 25px 40px !important;
}

.pdf-capture .footer-text {
    font-size: 10px !important;
    margin-top: 17px !important;
}

</style>

</head>

<body>

<div class="page-container">

    <div class="receipt-card" id="receipt-to-download">

        <!-- HEADER -->

        <div class="receipt-header">

            <div class="brand">

                <img src="assets/receipt.png"
                     alt="Southern Wells Credit Union">

                <div>
                    <div class="brand-name">
                        SOUTHERN WELLS CREDIT UNION
                    </div>

                    <div class="brand-subtitle">
                        Transaction Receipt
                    </div>
                </div>

            </div>

            <a href="index.php" class="done-link">
                Done &rarr;
            </a>

        </div>

        <!-- RECEIPT CONTENT -->

        <div class="receipt-content">

            <div class="receipt-label">
                TRANSACTION CONFIRMATION
            </div>

            <!-- SUCCESS STATUS -->

            <div class="status-area">

                <div class="success-icon">
                    &#10003;
                </div>

                <h2>Transfer Successful</h2>

                <p>
                    This transfer is recorded as completed.
                </p>

            </div>

            <!-- AMOUNT -->

            <div class="amount-section">

                <div class="amount-caption">
                    TOTAL TRANSFER AMOUNT
                </div>

                <div class="amount-value">
                    <?php echo e($amount); ?>
                </div>

                <div class="currency-note">
                    Completed Transaction
                </div>

            </div>

            <!-- TRANSACTION DETAILS -->

            <div class="transaction-details">

                <div class="transaction-watermark">
                    Southern
                </div>

                <div class="transaction-details-content">

                    <div class="section-heading">
                        Transaction Information
                    </div>

                    <div class="details-box">

                        <div class="detail-row">
                            <span class="detail-label">
                                Transaction Reference
                            </span>

                            <span class="detail-value reference-value">
                                <?php echo e($reference); ?>
                            </span>
                        </div>

                        <div class="detail-row">
                            <span class="detail-label">
                                Session ID
                            </span>

                            <span class="detail-value">
                                <?php echo e($session_id); ?>
                            </span>
                        </div>

                        <div class="detail-row">
                            <span class="detail-label">
                                Transaction Date
                            </span>

                            <span class="detail-value">
                                <?php echo e($date); ?>
                            </span>
                        </div>

                        <div class="detail-row">
                            <span class="detail-label">
                                Sender
                            </span>

                            <span class="detail-value">
                                <?php echo e($sender); ?>
                            </span>
                        </div>

                        <div class="detail-row">
                            <span class="detail-label">
                                Recipient
                            </span>

                            <span class="detail-value">
                                <?php echo e($row['account_name']); ?>
                            </span>
                        </div>

                        <div class="detail-row">
                            <span class="detail-label">
                                Recipient Account
                            </span>

                            <span class="detail-value">
                                <?php echo e($row['account_number']); ?>
                            </span>
                        </div>

                        <div class="detail-row">
                            <span class="detail-label">
                                Receiving Bank
                            </span>

                            <span class="detail-value">
                                <?php echo e($row['bank_name']); ?>
                            </span>
                        </div>

                        <div class="detail-row">
                            <span class="detail-label">
                                Description
                            </span>

                            <span class="detail-value">
                                <?php echo e($row['remark']); ?>
                            </span>
                        </div>

                    </div>

                </div>

            </div>

            <!-- NOTICE -->

            <div class="receipt-note">

                <div class="note-icon">&#9432;</div>

                <p>
                    Keep this receipt for your records.
                    It reflects the transaction status recorded
                    in your Southern Wells Credit Union account.
                    Contact customer support if you have questions
                    about this transaction.
                </p>

            </div>

        </div>

        <!-- FOOTER -->

        <div class="receipt-footer">

            <button
                type="button"
                class="print-btn"
                id="download-receipt-btn"
                onclick="downloadReceiptPDF()"
            >
                Download Receipt as PDF
            </button>

            <div class="footer-text">
                SOUTHERN CREDIT UNION<br>
                Please retain this receipt for your records.
            </div>

        </div>

    </div>

</div>

<!-- PDF LIBRARY -->

<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>

<script>

async function downloadReceiptPDF() {

    const receipt = document.getElementById('receipt-to-download');
    const button = document.getElementById('download-receipt-btn');

    let captureStage = null;

    const oldBodyOverflowX = document.body.style.overflowX;
    const oldHtmlOverflowX = document.documentElement.style.overflowX;

    if (!receipt || typeof html2canvas === 'undefined' ||
        typeof window.jspdf === 'undefined') {

        alert('The PDF download service could not load. Please check your internet connection and try again.');
        return;
    }

    const originalText = button.textContent;

    button.disabled = true;
    button.textContent = 'Preparing PDF...';

    try {

        /* WAIT FOR FONTS */

        if (document.fonts && document.fonts.ready) {
            await document.fonts.ready;
        }

        /* WAIT FOR THE ORIGINAL LOGO */

        const originalImages = receipt.querySelectorAll('img');

        await Promise.all(Array.from(originalImages).map(img => {

            if (img.complete && img.naturalWidth > 0) {
                return Promise.resolve();
            }

            return new Promise(resolve => {
                img.onload = resolve;
                img.onerror = resolve;
            });

        }));

        /* HIDE HORIZONTAL OVERFLOW WHILE THE OFFSCREEN PDF COPY IS CREATED */

        document.documentElement.style.overflowX = 'hidden';
        document.body.style.overflowX = 'hidden';

        captureStage = document.createElement('div');
        captureStage.className = 'pdf-capture-stage';

        const clone = receipt.cloneNode(true);
        clone.classList.add('pdf-capture', 'pdf-exporting');

        clone.style.width = '794px';
        clone.style.minWidth = '794px';
        clone.style.maxWidth = '794px';
        clone.style.height = 'auto';

        captureStage.appendChild(clone);
        document.body.appendChild(captureStage);

        /* WAIT FOR THE CLONED LOGO */

        const clonedImages = clone.querySelectorAll('img');

        await Promise.all(Array.from(clonedImages).map(img => {

            if (img.complete && img.naturalWidth > 0) {
                return Promise.resolve();
            }

            return new Promise(resolve => {
                img.onload = resolve;
                img.onerror = resolve;
            });

        }));

        /* WAIT FOR THE WIDE COPY TO FINISH LAYOUT */

        await new Promise(resolve => {
            requestAnimationFrame(() => {
                requestAnimationFrame(resolve);
            });
        });

        const captureWidth = 794;

        /* MEASURE THE COMPLETE RECEIPT AND ADD A BOTTOM SAFETY AREA */

        const measuredHeight = Math.max(
            clone.getBoundingClientRect().height,
            clone.scrollHeight,
            clone.offsetHeight
        );

        const captureHeight = Math.ceil(measuredHeight + 140);

        clone.style.minHeight = captureHeight + 'px';
        clone.style.height = 'auto';
        clone.style.overflow = 'visible';
        clone.style.paddingBottom = '35px';

        if (!captureHeight || captureHeight < 100) {
            throw new Error('Receipt could not be measured.');
        }

        button.textContent = 'Creating PDF...';

        const canvas = await html2canvas(clone, {

            scale: 3,

            width: captureWidth,
            height: captureHeight,

            windowWidth: 900,
            windowHeight: captureHeight,

            scrollX: 0,
            scrollY: 0,

            backgroundColor: '#ffffff',

            useCORS: true,
            allowTaint: false,

            logging: false,
            imageTimeout: 15000,

            onclone: function(clonedDocument) {

                const clonedStage =
                    clonedDocument.querySelector('.pdf-capture-stage');

                const clonedReceipt =
                    clonedDocument.querySelector('.pdf-capture');

                if (clonedStage) {
                    clonedStage.style.position = 'fixed';
                    clonedStage.style.left = '0px';
                    clonedStage.style.top = '0px';
                    clonedStage.style.width = '794px';
                    clonedStage.style.height = 'auto';
                    clonedStage.style.overflow = 'visible';
                }

                const clonedWatermark =
                    clonedDocument.querySelector('.pdf-capture .transaction-watermark');

                if (clonedWatermark) {
                    clonedWatermark.style.color = 'rgba(31, 78, 121, 0.055)';
                    clonedWatermark.style.opacity = '1';
                    clonedWatermark.style.zIndex = '0';
                    clonedWatermark.style.transform = 'translate(-50%, -50%)';
                }

                if (clonedReceipt) {
                    clonedReceipt.style.width = '794px';
                    clonedReceipt.style.minWidth = '794px';
                    clonedReceipt.style.maxWidth = '794px';
                    clonedReceipt.style.height = 'auto';
                    clonedReceipt.style.minHeight = captureHeight + 'px';
                    clonedReceipt.style.overflow = 'visible';
                    clonedReceipt.style.paddingBottom = '35px';
                }

                clonedDocument.documentElement.style.overflow = 'visible';
                clonedDocument.body.style.overflow = 'visible';
            }

        });

        if (!canvas.width || !canvas.height) {
            throw new Error('The receipt image could not be generated.');
        }

        /* CREATE ONE PDF PAGE USING THE FULL CAPTURE */

        const PDF_WIDTH_MM = 210;

        const PDF_HEIGHT_MM =
            (canvas.height / canvas.width) * PDF_WIDTH_MM;

        const { jsPDF } = window.jspdf;

        const pdf = new jsPDF({
            orientation: 'portrait',
            unit: 'mm',
            format: [PDF_WIDTH_MM, PDF_HEIGHT_MM],
            compress: true
        });

        const imageData = canvas.toDataURL('image/png');

        pdf.addImage(
            imageData,
            'PNG',
            0,
            0,
            PDF_WIDTH_MM,
            PDF_HEIGHT_MM,
            undefined,
            'FAST'
        );

        button.textContent = 'Downloading...';

        pdf.save(
            'Southern-Wells-Credit-Union-Transfer-Receipt-<?php echo e($reference); ?>.pdf'
        );

    } catch (error) {

        console.error('Receipt PDF error:', error);

        alert('The receipt PDF could not be created. Please try again.');

    } finally {

        if (captureStage && captureStage.parentNode) {
            captureStage.parentNode.removeChild(captureStage);
        }

        document.body.style.overflowX = oldBodyOverflowX;
        document.documentElement.style.overflowX = oldHtmlOverflowX;

        button.disabled = false;
        button.textContent = originalText;

    }

}

/*
|--------------------------------------------------------------------------
| BROWSER BACK BUTTON PROTECTION
|--------------------------------------------------------------------------
| Do not return the user to the previous transfer progress screen.
|--------------------------------------------------------------------------
*/
history.pushState({ receiptPage: true }, "", location.href);

window.addEventListener("popstate", function () {
    window.location.replace("index.php");
});

/*
|--------------------------------------------------------------------------
| BACK-FORWARD CACHE PROTECTION
|--------------------------------------------------------------------------
| Reload the receipt if the browser restores it from memory.
|--------------------------------------------------------------------------
*/
window.addEventListener("pageshow", function (event) {

    if (event.persisted) {
        window.location.reload();
    }

});

</script>

</body>
</html>
