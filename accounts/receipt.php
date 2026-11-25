<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/inc/auth_check.php";
require_once __DIR__ . "/../inc/conn.php";
require_once __DIR__ . "/../inc/currency.php";

$user_id = (int) $_SESSION['user_id'];

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Invalid receipt");
}

$id = (int) $_GET['id'];

function rcEsc($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/* THE TRANSACTION (customer's own only) */
$stmt = $conn->prepare("SELECT * FROM transactions WHERE id = ? AND user_id = ? LIMIT 1");
$stmt->bind_param("ii", $id, $user_id);
$stmt->execute();

$tx = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$tx) {
    die("Transaction not found");
}

/* THE CUSTOMER */
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();

$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    die("User not found");
}

/* THE MATCHING TRANSFER, IF THERE IS ONE */
$row = null;

if (!empty($tx['transfer_id'])) {

    $transferId = (int)$tx['transfer_id'];

    $stmt = $conn->prepare("SELECT * FROM transfer_requests WHERE id = ? AND user_id = ? LIMIT 1");
    $stmt->bind_param("ii", $transferId, $user_id);
    $stmt->execute();

    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

if (!$row) {

    $receiver = trim(preg_replace('/^transfer\s+to\s+/i', '', (string)($tx['description'] ?? '')));

    if ($receiver !== '') {

        $stmt = $conn->prepare(
            "SELECT * FROM transfer_requests
             WHERE user_id = ? AND account_name = ?
             ORDER BY id DESC LIMIT 1"
        );

        $stmt->bind_param("is", $user_id, $receiver);
        $stmt->execute();

        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }
}

$hasTransfer = (bool)$row;

$reference = "BRK" . str_pad((string)$id, 8, '0', STR_PAD_LEFT);
$session_id = strtoupper(substr(md5((string)$id), 0, 12));
$date = !empty($tx['created_at']) ? date("d M Y • h:i A", strtotime($tx['created_at'])) : date("d M Y • h:i A");

$amountText = moneyText((float)($tx['amount'] ?? 0), $user['currency'] ?? '');

$statusRaw = strtolower((string)($tx['status'] ?? 'completed'));
$isPositive = in_array($statusRaw, ['completed', 'successful'], true);

if (!empty($tx['reversed'])) {
    $statusText = 'Reversed';
    $statusColor = '#d9534f';
} elseif ($isPositive) {
    $statusText = 'Successful';
    $statusColor = '#1abc9c';
} elseif ($statusRaw === 'pending') {
    $statusText = 'Pending';
    $statusColor = '#e79a35';
} else {
    $statusText = ucfirst($statusRaw !== '' ? $statusRaw : 'unknown');
    $statusColor = '#d9534f';
}

$typeText = ucfirst((string)($tx['transaction_type'] ?? ''));
$sender = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Transaction Receipt | Southern Wells Credit Union</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
:root{
--primary-blue:#1f4e79;
--light-bg:#f4f6f9;
--accent-red:#d9534f;
--accent-green:#1abc9c;
}

body{
background:var(--light-bg);
font-family:'Segoe UI',sans-serif;
padding:30px 14px;
}

.receipt-card{
max-width:520px;
margin:auto;
background:white;
border-radius:18px;
box-shadow:0 10px 35px rgba(0,0,0,.08);
padding:28px;
position:relative;
overflow:hidden;
}

.watermark{
position:absolute;
top:50%;
left:50%;
transform:translate(-50%,-50%);
font-size:90px;
font-weight:700;
color:rgba(31,78,121,.05);
white-space:nowrap;
pointer-events:none;
}

.header{
display:flex;
justify-content:space-between;
align-items:center;
margin-bottom:15px;
}

.logo img{
height:45px;
}

.success-mark{
font-size:24px;
font-weight:bold;
}

.receipt-title{
text-align:center;
font-weight:700;
color:var(--accent-red);
margin-bottom:12px;
}

.amount-box{
text-align:center;
margin-bottom:18px;
}

.amount-box h2{
color:var(--primary-blue);
font-weight:700;
overflow-wrap:anywhere;
}

.amount-box small{
display:block;
font-weight:600;
}

.info-row{
display:flex;
justify-content:space-between;
gap:14px;
padding:10px 0;
border-bottom:1px solid #f1f1f1;
font-size:14px;
}

.info-row span{
text-align:right;
overflow-wrap:anywhere;
}

.copy-btn{
background:none;
border:none;
color:var(--primary-blue);
font-size:12px;
font-weight:600;
margin-left:8px;
cursor:pointer;
}

.note{
background:#f8fafc;
padding:14px;
border-radius:10px;
font-size:13px;
color:#555;
margin-top:20px;
line-height:1.6;
}

.print-btn,.again-btn{
width:100%;
margin-top:12px;
border:none;
padding:12px;
border-radius:10px;
font-weight:600;
}

.print-btn{
background:var(--primary-blue);
color:white;
}

.again-btn{
background:var(--accent-red);
color:white;
}

@media print{
.print-btn,.again-btn,.copy-btn{display:none !important;}
body{padding:0;background:#fff;}
.receipt-card{box-shadow:none;}
}
</style>
</head>
<body>

<div class="receipt-card">

<div class="watermark">Southern</div>

<div class="header">
<div class="logo">
<img src="assets/receipt.png" alt="Logo" onerror="this.style.display='none'">
</div>
<div class="success-mark" style="color:<?php echo rcEsc($statusColor); ?>;">&#10003;</div>
</div>

<div class="receipt-title">TRANSACTION RECEIPT</div>

<div class="amount-box">
<h2><?php echo rcEsc($amountText); ?></h2>
<small style="color:<?php echo rcEsc($statusColor); ?>;"><?php echo rcEsc($statusText); ?></small>
</div>

<div class="info-row">
<strong>Transaction Reference</strong>
<span>
<?php echo rcEsc($reference); ?>
<button class="copy-btn" onclick="copyText('<?php echo rcEsc($reference); ?>', this)">Copy</button>
</span>
</div>

<div class="info-row">
<strong>Session ID</strong>
<span><?php echo rcEsc($session_id); ?></span>
</div>

<div class="info-row">
<strong>Date</strong>
<span><?php echo rcEsc($date); ?></span>
</div>

<?php if ($hasTransfer): ?>

<div class="info-row">
<strong>Sender</strong>
<span><?php echo rcEsc($sender); ?></span>
</div>

<div class="info-row">
<strong>Recipient</strong>
<span><?php echo rcEsc($row['account_name']); ?></span>
</div>

<div class="info-row">
<strong>Account No</strong>
<span>
<?php echo rcEsc($row['account_number']); ?>
<button class="copy-btn" onclick="copyText('<?php echo rcEsc($row['account_number']); ?>', this)">Copy</button>
</span>
</div>

<div class="info-row">
<strong>Receiver's Bank</strong>
<span><?php echo rcEsc($row['bank_name']); ?></span>
</div>

<div class="info-row">
<strong>Remark</strong>
<span><?php echo rcEsc($row['remark']); ?></span>
</div>

<?php else: ?>

<div class="info-row">
<strong>Transaction Type</strong>
<span><?php echo rcEsc($typeText); ?></span>
</div>

<div class="info-row">
<strong>Account Holder</strong>
<span><?php echo rcEsc($sender); ?></span>
</div>

<div class="info-row">
<strong>Account No</strong>
<span><?php echo rcEsc($user['account_number'] ?? ''); ?></span>
</div>

<div class="info-row">
<strong>Details</strong>
<span><?php echo rcEsc(strtoupper((string)($tx['description'] ?? ''))); ?></span>
</div>

<?php endif; ?>

<div class="note">
This transaction has been recorded through the Southern Wells Credit Union secure banking system.
Please retain this receipt for your records and reference in case of future verification.
Thank you for choosing Southern Wells Credit Union.
</div>

<button onclick="window.print()" class="print-btn">Print / Download Receipt</button>

<?php if ($hasTransfer): ?>
<button onclick="window.location.href='transfer.php'" class="again-btn">Transfer Again</button>
<?php else: ?>
<button onclick="window.location.href='transactions.php'" class="again-btn">Back to Transactions</button>
<?php endif; ?>

</div>

<script>
function copyText(text, button){

    function done(){
        var old = button.textContent;
        button.textContent = "Copied";
        setTimeout(function(){ button.textContent = old; }, 1500);
    }

    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(done);
    } else {
        var temp = document.createElement("textarea");
        temp.value = text;
        temp.style.position = "fixed";
        temp.style.opacity = "0";
        document.body.appendChild(temp);
        temp.select();
        try { document.execCommand("copy"); done(); } catch (e) {}
        document.body.removeChild(temp);
    }
}
</script>

</body>
</html>