<?php
session_start();
include("../inc/conn.php");

if(!isset($_SESSION['user_id'])){
    header("Location: ../login.php");
    exit();
}

$id = intval($_GET['id']);
$user_id = $_SESSION['user_id'];

/* FETCH TRANSACTION (LOAN) */
$q = mysqli_query($conn,"SELECT * FROM transactions WHERE id='$id' AND user_id='$user_id'");
$row = mysqli_fetch_assoc($q);

if(!$row){
    die("Transaction not found");
}

/* FETCH USER */
$userQ = mysqli_query($conn,"SELECT * FROM users WHERE id='$user_id'");
$user = mysqli_fetch_assoc($userQ);

require_once __DIR__ . "/../inc/currency.php";

/* GENERATE DETAILS */
$reference = "BRK".str_pad($row['id'],8,'0',STR_PAD_LEFT);
$session_id = strtoupper(substr(md5($row['id']),0,12));
$date = date("d M Y • h:i A", strtotime($row['created_at']));

/* CLEAN DESCRIPTION */
$description = strtoupper($row['description'] ?? 'LOAN');
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Loan Receipt | Southern Wells Credit Union</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<!-- PDF CAPTURE LIBRARIES -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>

<style>
:root {
    --navy: #173f68;
    --dark-navy: #102e4d;
    --green: #159b72;
    --light-green: #e9f7f1;
    --background: #f1f4f8;
    --border: #e5eaf0;
    --text: #263445;
    --muted: #788697;
    --white: #ffffff;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Inter', sans-serif;
    background: var(--background);
    color: var(--text);
    min-height: 100vh;
    padding: 35px 15px;
    -webkit-font-smoothing: antialiased;
}

.page-wrapper {
    width: 100%;
    max-width: 760px;
    margin: 0 auto;
}

/* TOP NAVIGATION */

.top-navigation {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

.navigation-label {
    font-size: 13px;
    font-weight: 600;
    color: var(--muted);
    letter-spacing: .2px;
}

.done-link {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    padding: 10px 18px;
    background: var(--white);
    border: 1px solid var(--border);
    border-radius: 8px;
    color: var(--navy);
    text-decoration: none;
    font-size: 13px;
    font-weight: 700;
    transition: .2s ease;
}

.done-link:hover {
    background: #f4f8fc;
}

/* RECEIPT CARD */

.receipt-card {
    background: var(--white);
    border-radius: 14px;
    border: 1px solid var(--border);
    box-shadow: 0 8px 30px rgba(24, 48, 74, .07);
    overflow: hidden;
    position: relative;
}

/* BANK HEADER */

.receipt-header {
    padding: 30px 38px 27px;
    border-bottom: 1px solid var(--border);
    text-align: center;
    position: relative;
    z-index: 1;
}

.bank-logo {
    width: 72px;
    height: 72px;
    object-fit: contain;
    display: block;
    margin: 0 auto 13px;
}

.bank-name {
    color: var(--navy);
    font-size: 22px;
    font-weight: 800;
    letter-spacing: .8px;
    line-height: 1.3;
}

.bank-subtitle {
    margin-top: 5px;
    color: var(--muted);
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 2px;
    text-transform: uppercase;
}

/* RECEIPT BODY */

.receipt-body {
    padding: 35px 42px 38px;
    position: relative;
    z-index: 1;
}

.receipt-heading {
    text-align: center;
    margin-bottom: 25px;
}

.receipt-heading h1 {
    font-size: 19px;
    font-weight: 800;
    color: var(--dark-navy);
    letter-spacing: 1.5px;
}

.receipt-heading p {
    font-size: 12px;
    color: var(--muted);
    margin-top: 7px;
}

/* SUCCESS INDICATOR */

.success-icon {
    width: 58px;
    height: 58px;
    border-radius: 50%;
    background: var(--light-green);
    color: var(--green);
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 13px;
}

.success-icon svg {
    width: 29px;
    height: 29px;
    stroke: currentColor;
    stroke-width: 2.5;
    fill: none;
    stroke-linecap: round;
    stroke-linejoin: round;
}

/* AMOUNT SECTION */

.amount-section {
    text-align: center;
    background: #f7f9fc;
    border: 1px solid var(--border);
    border-radius: 11px;
    padding: 25px 15px;
    margin-bottom: 28px;
}

.amount-label {
    font-size: 11px;
    font-weight: 700;
    color: var(--muted);
    text-transform: uppercase;
    letter-spacing: 1.2px;
    margin-bottom: 9px;
}

.amount-value {
    color: var(--dark-navy);
    font-size: 35px;
    font-weight: 800;
    letter-spacing: -.8px;
    overflow-wrap: anywhere;
}

.status-label {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    margin-top: 13px;
    padding: 7px 14px;
    border-radius: 30px;
    background: var(--light-green);
    color: var(--green);
    font-size: 11px;
    font-weight: 800;
    letter-spacing: .7px;
    text-transform: uppercase;
}

/* TRANSACTION INFORMATION AREA */

.transaction-details {
    position: relative;
    overflow: hidden;
}

/* WATERMARK */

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

/* DETAILS */

.section-title {
    font-size: 12px;
    font-weight: 800;
    color: var(--dark-navy);
    letter-spacing: .9px;
    text-transform: uppercase;
    padding-bottom: 13px;
    border-bottom: 1px solid var(--border);
    margin-bottom: 5px;
}

.detail-row {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 20px;
    padding: 15px 0;
    border-bottom: 1px solid #edf0f4;
}

.detail-row:last-child {
    border-bottom: none;
}

.detail-label {
    color: var(--muted);
    font-size: 12px;
    font-weight: 500;
    flex: 0 0 38%;
}

.detail-value {
    color: var(--text);
    font-size: 12px;
    font-weight: 700;
    text-align: right;
    flex: 1;
    overflow-wrap: anywhere;
    line-height: 1.5;
}

.reference-value {
    color: var(--navy);
    letter-spacing: .4px;
}

/* NOTICE */

.receipt-notice {
    margin-top: 27px;
    padding: 16px 18px;
    background: #f5f8fc;
    border: 1px solid #e4ebf3;
    border-left: 3px solid var(--navy);
    border-radius: 7px;
    color: #647386;
    font-size: 11px;
    line-height: 1.8;
}

/* FOOTER */

.receipt-footer {
    padding: 21px 35px;
    background: #fafbfd;
    border-top: 1px solid var(--border);
    text-align: center;
    position: relative;
    z-index: 1;
}

.footer-title {
    color: var(--navy);
    font-size: 12px;
    font-weight: 800;
    letter-spacing: .5px;
}

.footer-text {
    margin-top: 6px;
    color: var(--muted);
    font-size: 10px;
    line-height: 1.6;
}

/* DOWNLOAD BUTTON */

.print-area {
    text-align: center;
    margin-top: 24px;
}

.print-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    padding: 14px 25px;
    border: none;
    border-radius: 8px;
    background: var(--navy);
    color: var(--white);
    font-family: inherit;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    transition: .2s ease;
}

.print-button:hover {
    background: var(--dark-navy);
}

.print-button:disabled {
    opacity: .65;
    cursor: wait;
}

.print-button svg {
    width: 17px;
    height: 17px;
    stroke: currentColor;
    stroke-width: 2;
    fill: none;
    stroke-linecap: round;
    stroke-linejoin: round;
}

/* MOBILE RECEIPT */

@media (max-width: 600px) {

    body {
        padding: 16px 11px 25px;
    }

    .top-navigation {
        margin-bottom: 13px;
    }

    .navigation-label {
        font-size: 11px;
    }

    .done-link {
        padding: 9px 13px;
        font-size: 12px;
    }

    .receipt-card {
        border-radius: 11px;
    }

    .receipt-header {
        padding: 25px 18px 22px;
    }

    .bank-logo {
        width: 66px;
        height: 66px;
        margin-bottom: 11px;
    }

    .bank-name {
        font-size: 19px;
    }

    .bank-subtitle {
        font-size: 9px;
        letter-spacing: 1.5px;
    }

    .receipt-body {
        padding: 27px 20px 29px;
    }

    .receipt-heading h1 {
        font-size: 17px;
    }

    .amount-section {
        padding: 23px 12px;
        margin-bottom: 24px;
    }

    .amount-value {
        font-size: 30px;
    }

    .detail-row {
        gap: 12px;
        padding: 14px 0;
    }

    .detail-label {
        font-size: 11px;
        flex-basis: 36%;
    }

    .detail-value {
        font-size: 11px;
    }

    .receipt-notice {
        font-size: 10px;
        padding: 14px;
    }

    .receipt-footer {
        padding: 19px 16px;
    }

    .print-button {
        width: 100%;
        padding: 14px;
    }

    .transaction-watermark {
        font-size: 82px;
        letter-spacing: -3px;
    }
}

/* =========================================
   PDF CAPTURE LAYOUT
   Always captures the receipt at 794px.
   The mobile receipt itself is not changed.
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

/* PDF HEADER */

.pdf-capture .receipt-header {
    padding: 30px 38px 27px !important;
}

.pdf-capture .bank-logo {
    width: auto !important;
    height: auto !important;
    max-width: 190px !important;
    max-height: 105px !important;
    object-fit: contain !important;
    display: block !important;
    margin: 0 auto 13px !important;
}

.pdf-capture .bank-name {
    font-size: 22px !important;
    letter-spacing: .8px !important;
}

.pdf-capture .bank-subtitle {
    font-size: 11px !important;
    letter-spacing: 2px !important;
}

/* PDF BODY */

.pdf-capture .receipt-body {
    padding: 35px 42px 38px !important;
}

.pdf-capture .receipt-heading {
    margin-bottom: 25px !important;
}

.pdf-capture .receipt-heading h1 {
    font-size: 19px !important;
}

.pdf-capture .receipt-heading p {
    font-size: 12px !important;
}

.pdf-capture .success-icon {
    width: 58px !important;
    height: 58px !important;
}

.pdf-capture .success-icon svg {
    width: 29px !important;
    height: 29px !important;
}

/* PDF AMOUNT */

.pdf-capture .amount-section {
    padding: 25px 15px !important;
    margin-bottom: 28px !important;
}

.pdf-capture .amount-label {
    font-size: 11px !important;
}

.pdf-capture .amount-value {
    font-size: 35px !important;
}

.pdf-capture .status-label {
    font-size: 11px !important;
}

/* PDF WATERMARK */

.pdf-capture .transaction-watermark {
    font-size: 136px !important;
    letter-spacing: -3px !important;
}

/* PDF TRANSACTION DETAILS */

.pdf-capture .section-title {
    font-size: 12px !important;
    padding-bottom: 13px !important;
}

.pdf-capture .detail-row {
    gap: 20px !important;
    padding: 15px 0 !important;
}

.pdf-capture .detail-label {
    font-size: 12px !important;
    flex-basis: 38% !important;
}

.pdf-capture .detail-value {
    font-size: 12px !important;
}

/* PDF NOTICE */

.pdf-capture .receipt-notice {
    margin-top: 27px !important;
    padding: 16px 18px !important;
    font-size: 11px !important;
}

/* PDF FOOTER */

.pdf-capture .receipt-footer {
    padding: 21px 35px !important;
}

.pdf-capture .footer-title {
    font-size: 12px !important;
}

.pdf-capture .footer-text {
    font-size: 10px !important;
}
</style>
</head>

<body>

<div class="page-wrapper">

    <div class="top-navigation">
        <div class="navigation-label">
            Transaction Details
        </div>

        <a href="index.php" class="done-link">
            <span>←</span>
            Done
        </a>
    </div>

    <div class="receipt-card" id="receipt">

        <div class="receipt-header">

            <img
                src="assets/receipt.png"
                alt="Logo"
                class="bank-logo"
            >

            <div class="bank-name">
                SOUTHERN WELLS CREDIT UNION
            </div>

            <div class="bank-subtitle">
                Secure Banking Services
            </div>

        </div>

        <div class="receipt-body">

            <div class="receipt-heading">

                <div class="success-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="M5 12.5l4.5 4.5L19 7"></path>
                    </svg>
                </div>

                <h1>LOAN RECEIPT</h1>

                <p>Transaction confirmation and payment details</p>

            </div>

            <div class="amount-section">

                <div class="amount-label">
                    Loan Amount
                </div>

                <div class="amount-value">
                    <?php echo htmlspecialchars(moneyText((float)$row['amount'], $user['currency'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
                </div>

                <div class="status-label">
                    <?php echo ucfirst($row['status']); ?>
                </div>

            </div>

            <div class="transaction-details">

                <div class="transaction-watermark">
                    Southern
                </div>

                <div class="transaction-details-content">

                    <div class="section-title">
                        Transaction Information
                    </div>

                    <div class="detail-row">
                        <div class="detail-label">Reference</div>
                        <div class="detail-value reference-value">
                            <?php echo htmlspecialchars($reference); ?>
                        </div>
                    </div>

                    <div class="detail-row">
                        <div class="detail-label">Session ID</div>
                        <div class="detail-value">
                            <?php echo htmlspecialchars($session_id); ?>
                        </div>
                    </div>

                    <div class="detail-row">
                        <div class="detail-label">Date</div>
                        <div class="detail-value">
                            <?php echo htmlspecialchars($date); ?>
                        </div>
                    </div>

                    <div class="detail-row">
                        <div class="detail-label">Account Holder</div>
                        <div class="detail-value">
                            <?php echo htmlspecialchars(($user['first_name'] ?? '') . " " . ($user['last_name'] ?? '')); ?>
                        </div>
                    </div>

                    <div class="detail-row">
                        <div class="detail-label">Details</div>
                        <div class="detail-value">
                            <?php echo htmlspecialchars($description); ?>
                        </div>
                    </div>

                </div>

            </div>

            <div class="receipt-notice">
                This loan transaction has been processed through Southern Wells Credit Union secure system. Please retain this receipt for your records.
            </div>

        </div>

        <div class="receipt-footer">

            <div class="footer-title">
                SOUTHERN CREDIT UNION
            </div>

            <div class="footer-text">
                Thank you for banking with us.<br>
                Please keep this receipt for your records.
            </div>

        </div>

    </div>

    <div class="print-area">

        <button
            type="button"
            class="print-button"
            id="downloadButton"
            onclick="downloadReceiptPDF()"
        >

            <svg viewBox="0 0 24 24">
                <path d="M12 3v12"></path>
                <path d="m7 10 5 5 5-5"></path>
                <path d="M5 20h14"></path>
            </svg>

            <span id="downloadText">Download PDF Receipt</span>

        </button>

    </div>

</div>

<script>
async function downloadReceiptPDF() {

    const button = document.getElementById('downloadButton');
    const buttonText = document.getElementById('downloadText');
    const originalText = buttonText.innerText;
    const receipt = document.getElementById('receipt');

    let captureStage = null;

    const oldBodyOverflowX = document.body.style.overflowX;
    const oldHtmlOverflowX = document.documentElement.style.overflowX;

    if (typeof html2canvas === 'undefined' ||
        typeof window.jspdf === 'undefined') {

        alert('PDF download library could not load. Please check your internet connection and try again.');
        return;
    }

    button.disabled = true;
    buttonText.innerText = 'Preparing PDF...';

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

        /*
         * HIDE HORIZONTAL OVERFLOW BEFORE ADDING THE
         * WIDE CAPTURE COPY. THE COPY IS PLACED OFFSCREEN
         * SO THE MOBILE PAGE DOES NOT VISIBLY EXPAND.
         */

        document.documentElement.style.overflowX = 'hidden';
        document.body.style.overflowX = 'hidden';

        captureStage = document.createElement('div');
        captureStage.className = 'pdf-capture-stage';

        const clone = receipt.cloneNode(true);
        clone.classList.add('pdf-capture');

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

        /*
         * ADD EXTRA CAPTURE HEIGHT BELOW THE FOOTER.
         * THIS PREVENTS THE LAST FOOTER LINES FROM
         * BEING CUT OFF BY A HEIGHT MEASUREMENT.
         */

        const measuredHeight = Math.max(
            clone.getBoundingClientRect().height,
            clone.scrollHeight,
            clone.offsetHeight
        );

        const captureHeight = Math.ceil(measuredHeight + 140);

        if (!captureHeight || captureHeight < 100) {
            throw new Error('Receipt could not be measured.');
        }

        buttonText.innerText = 'Creating PDF...';

        /*
         * CAPTURE THE FULL RECEIPT AT HIGH RESOLUTION.
         * THE CAPTURE STAGE IS MOVED INTO VIEW ONLY
         * INSIDE HTML2CANVAS' TEMPORARY DOCUMENT.
         */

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

                /*
                 * MOVE THE CAPTURE COPY TO THE VISIBLE
                 * CAPTURE ORIGIN IN THE TEMPORARY DOCUMENT.
                 * THIS DOES NOT MOVE THE REAL MOBILE PAGE.
                 */

                if (clonedStage) {
                    clonedStage.style.position = 'fixed';
                    clonedStage.style.left = '0px';
                    clonedStage.style.top = '0px';
                    clonedStage.style.width = '794px';
                    clonedStage.style.height = 'auto';
                    clonedStage.style.overflow = 'visible';
                }

                if (clonedReceipt) {
                    clonedReceipt.style.width = '794px';
                    clonedReceipt.style.minWidth = '794px';
                    clonedReceipt.style.maxWidth = '794px';
                    clonedReceipt.style.height = 'auto';
                    clonedReceipt.style.overflow = 'hidden';
                }

                clonedDocument.documentElement.style.overflow = 'visible';
                clonedDocument.body.style.overflow = 'visible';
            }

        });

        if (!canvas.width || !canvas.height) {
            throw new Error('The receipt image could not be generated.');
        }

        /*
         * CREATE ONE PDF PAGE USING THE FULL CANVAS.
         * THE EXTRA HEIGHT ENSURES THE FOOTER IS INCLUDED.
         */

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

        /*
         * PNG PRESERVES THE LOGO AND TEXT EDGES BETTER
         * THAN THE PREVIOUS JPEG CONVERSION.
         */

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

        buttonText.innerText = 'Downloading...';

        pdf.save(
            'Southern_Loan_Receipt_<?php echo $reference; ?>.pdf'
        );

    } catch (error) {

        console.error('PDF download error:', error);

        alert('Unable to download the receipt. Please try again.');

    } finally {

        if (captureStage && captureStage.parentNode) {
            captureStage.parentNode.removeChild(captureStage);
        }

        /* RESTORE THE MOBILE PAGE'S ORIGINAL OVERFLOW */
        document.body.style.overflowX = oldBodyOverflowX;
        document.documentElement.style.overflowX = oldHtmlOverflowX;

        button.disabled = false;
        buttonText.innerText = originalText;
    }
}

/* PRESERVE ORIGINAL BACK NAVIGATION */

history.pushState(null,null,location.href);

window.onpopstate=function(){
    window.location.href='index.php';
};
</script>

</body>
</html>