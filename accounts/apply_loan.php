<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

/* LOGIN AND INACTIVITY CHECK (same as the other customer pages) */
require_once __DIR__ . "/inc/auth_check.php";
include("../inc/conn.php");
require_once __DIR__ . "/../inc/currency.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$user_id = (int) $_SESSION['user_id'];

/* USER */
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();

$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    header("Location: ../login.php");
    exit();
}

/* WEBSITE SETTINGS (the shared header may use these) */
$websiteResult = mysqli_query($conn, "SELECT * FROM website LIMIT 1");
$websiteSettings = $websiteResult ? mysqli_fetch_assoc($websiteResult) : [];

/* LOAN SETTINGS */
$settingsQ = mysqli_query($conn, "SELECT * FROM loan_settings LIMIT 1");
$settings = $settingsQ ? mysqli_fetch_assoc($settingsQ) : [];

$minLoan = floatval($settings['min_amount'] ?? 0);
$maxLoan = floatval($settings['max_amount'] ?? 0);

/* CURRENCY (the customer's own, from the shared master list) */
$currencyRaw = (string)($user['currency'] ?? '');
$currencyPrefixText = currencyPrefix($currencyRaw);
$currencyCode = currencyCodeOf($currencyRaw);

function loanEsc($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Apply Loan</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
:root{
--primary:#1f4e79;
--bg:#f4f6f9;
--red:#d9534f;
--green:#1abc9c;
}

body{
background:var(--bg);
font-family:'Segoe UI',sans-serif;
margin:0;
}

/* MAIN LAYOUT */
.main{
margin-top:10px;
margin-left:240px;
padding:20px;
transition:.3s;
}

.sidebar.collapsed ~ .main{
margin-left:0 !important;
}

@media(max-width:992px){
.main{
margin-left:0;
}
}

/* Leave room for the bottom navigation bar on phones (nothing else changes) */
@media(max-width:767px){
.main{
padding-bottom:110px;
}
}

/* CENTERED CARD */
.loan-box{
background:#fff;
border-radius:16px;
padding:30px;
box-shadow:0 10px 30px rgba(0,0,0,0.08);

max-width:950px;
margin:40px auto;
}

/* UI */
.title{
color:var(--primary);
font-weight:700;
}

.form-control{
height:50px;
border-radius:10px;
}

.plan-box{
display:flex;
gap:15px;
margin-top:15px;
flex-wrap:wrap;
}

.plan{
flex:1;
min-width:120px;
padding:15px;
border-radius:12px;
border:1px solid #e0e6ed;
text-align:center;
cursor:pointer;
transition:.3s;
}

.plan.active{
background:var(--primary);
color:#fff;
border:none;
}

.summary{
background:#f8fbfe;
padding:15px;
border-radius:12px;
margin-top:20px;
}

.apply-btn{
width:100%;
height:50px;
border:none;
background:var(--primary);
color:#fff;
border-radius:12px;
font-weight:600;
margin-top:20px;
}

.apply-btn:disabled{
opacity:.65;
cursor:wait;
}
</style>
</head>

<body>

<!-- HEADER -->
<?php include("inc/header.php"); ?>

<!-- SIDEBAR -->
<?php include("inc/sidebar.php"); ?>

<!-- MAIN -->
<div class="main">

<div class="loan-box">

<h4 class="title">Apply for Loan</h4>
<p class="text-muted">
Choose a loan plan and get instant approval
</p>

<div class="summary" style="margin-top:15px;">
<p style="margin-bottom:8px;">
<strong>Minimum Loan:</strong>
<span class="notranslate" translate="no"><?php echo loanEsc(moneyText($minLoan, $currencyRaw)); ?></span>
</p>

<p style="margin-bottom:0;">
<strong>Maximum Loan:</strong>
<span class="notranslate" translate="no"><?php echo loanEsc(moneyText($maxLoan, $currencyRaw)); ?></span>
</p>
</div>

<form method="POST" action="process/apply_loan.php" onsubmit="return validateForm()">

<label class="mt-3" for="amount">
Loan Amount
<?php if ($currencyCode !== ''): ?>
<span class="notranslate" translate="no">(<?php echo loanEsc($currencyCode); ?>)</span>
<?php endif; ?>
</label>
<input type="number" name="amount" id="amount" class="form-control" required step="0.01" min="0" oninput="calculateLoan()">
<small id="amountError" style="color:#d9534f; font-weight:600; display:none;"></small>

<div class="plan-box">

<div class="plan" onclick="selectPlan(this,3,8)">3 Months<br><small>8% Interest</small></div>

<div class="plan" onclick="selectPlan(this,6,15)">6 Months<br><small>15% Interest</small></div>

<div class="plan" onclick="selectPlan(this,12,28)">12 Months<br><small>28% Interest</small></div>

</div>

<input type="hidden" name="duration" id="duration">
<input type="hidden" name="interest" id="interest">

<div class="summary">

<p><strong>Total Payable:</strong> <span class="notranslate" translate="no"><?php echo loanEsc($currencyPrefixText); ?><span id="total">0.00</span></span></p>
<p><strong>Monthly Payment:</strong> <span class="notranslate" translate="no"><?php echo loanEsc($currencyPrefixText); ?><span id="monthly">0.00</span></span></p>

</div>

<button class="apply-btn" id="applyBtn">Submit Loan Request</button>

</form>

</div>

</div><br><br></br>

<script>

let selectedDuration = 0;
let selectedInterest = 0;

const currencyPrefix = <?php echo json_encode($currencyPrefixText, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
const minLoan = <?php echo json_encode($minLoan); ?>;
const maxLoan = <?php echo json_encode($maxLoan); ?>;

/* Money text for the messages, in the customer's own currency */
function moneyText(value){
    return currencyPrefix + Number(value).toLocaleString('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });
}

function selectPlan(el, months, interest){

document.querySelectorAll('.plan').forEach(p=>p.classList.remove('active'));
el.classList.add('active');

selectedDuration = months;
selectedInterest = interest;

document.getElementById('duration').value = months;
document.getElementById('interest').value = interest;

calculateLoan();
}

function calculateLoan(){

let amount = parseFloat(document.getElementById('amount').value);

if(!amount || amount <= 0 || !selectedDuration || !selectedInterest){
    document.getElementById('total').innerText = "0.00";
    document.getElementById('monthly').innerText = "0.00";
    return;
}

let interestAmount = (amount * selectedInterest) / 100;
let total = amount + interestAmount;
let monthly = total / selectedDuration;

document.getElementById('total').innerText = total.toFixed(2);
document.getElementById('monthly').innerText = monthly.toFixed(2);
}

/* VALIDATION */
function validateForm(){

let amount = parseFloat(document.getElementById('amount').value);
let duration = document.getElementById('duration').value;
let interest = document.getElementById('interest').value;

let errorBox = document.getElementById('amountError');

/* RESET */
errorBox.style.display = "none";
errorBox.innerText = "";

/* AMOUNT CHECK */
if(!amount || amount <= 0){
    errorBox.innerText = "Please enter a valid loan amount";
    errorBox.style.display = "block";
    return false;
}

if(amount < minLoan){
    errorBox.innerText = "Minimum loan amount you can apply for is " + moneyText(minLoan);
    errorBox.style.display = "block";
    return false;
}

if(amount > maxLoan){
    errorBox.innerText = "Maximum loan amount you can apply for is " + moneyText(maxLoan);
    errorBox.style.display = "block";
    return false;
}

/* PLAN CHECK */
if(!duration || !interest){
    errorBox.innerText = "Please select a loan repayment plan";
    errorBox.style.display = "block";
    return false;
}

/* Stop a double tap from sending the request twice */
document.getElementById('applyBtn').disabled = true;

return true;
}

</script>

<!-- MOBILE BOTTOM NAVIGATION -->
<?php require_once __DIR__ . "/inc/mobile_nav.php"; ?>

<!-- FOOTER -->
<?php include("inc/footer.php"); ?>

</body>
</html>