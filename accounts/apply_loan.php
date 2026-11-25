<?php
session_start();
include("../inc/conn.php");

if(!isset($_SESSION['user_id'])){
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

/* USER */
$userQ = mysqli_query($conn,"SELECT * FROM users WHERE id='$user_id'");
$user = mysqli_fetch_assoc($userQ);

/* LOAN SETTINGS */
$settingsQ = mysqli_query($conn,"SELECT * FROM loan_settings LIMIT 1");
$settings = mysqli_fetch_assoc($settingsQ);

$minLoan = floatval($settings['min_amount']);
$maxLoan = floatval($settings['max_amount']);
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

/* CENTERED CARD */
.loan-box{
background:#fff;
border-radius:16px;
padding:30px;
box-shadow:0 10px 30px rgba(0,0,0,0.08);

max-width:950px;        /* 🔥 reduced width */
margin:40px auto;       /* 🔥 centered */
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
$<?php echo number_format($minLoan,2); ?>
</p>

<p style="margin-bottom:0;">
<strong>Maximum Loan:</strong>
$<?php echo number_format($maxLoan,2); ?>
</p>
</div>

<form method="POST" action="process/apply_loan.php" onsubmit="return validateForm()">

<label class="mt-3">Loan Amount</label>
<input type="number" name="amount" id="amount" class="form-control" required oninput="calculateLoan()">
<small id="amountError" style="color:#d9534f; font-weight:600; display:none;"></small>

<div class="plan-box">

<div class="plan" onclick="selectPlan(this,3,8)">3 Months<br><small>8% Interest</small></div>

<div class="plan" onclick="selectPlan(this,6,15)">6 Months<br><small>15% Interest</small></div>

<div class="plan" onclick="selectPlan(this,12,28)">12 Months<br><small>28% Interest</small></div>

</div>

<input type="hidden" name="duration" id="duration">
<input type="hidden" name="interest" id="interest">

<div class="summary">

<p><strong>Total Payable:</strong> $<span id="total">0.00</span></p>
<p><strong>Monthly Payment:</strong> $<span id="monthly">0.00</span></p>

</div>

<button class="apply-btn">Submit Loan Request</button>

</form>

</div>

</div>

<!-- FOOTER -->
<?php include("inc/footer.php"); ?>

<script>

let selectedDuration = 0;
let selectedInterest = 0;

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

let minLoan = <?php echo $minLoan; ?>;
let maxLoan = <?php echo $maxLoan; ?>;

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
    errorBox.innerText = "Minimum loan amount you can apply for is $" + minLoan.toLocaleString();
    errorBox.style.display = "block";
    return false;
}

if(amount > maxLoan){
    errorBox.innerText = "Maximum loan amount you can apply for is $" + maxLoan.toLocaleString();
    errorBox.style.display = "block";
    return false;
}

/* PLAN CHECK */
if(!duration || !interest){
    errorBox.innerText = "Please select a loan repayment plan";
    errorBox.style.display = "block";
    return false;
}

return true;
}

</script>

</body>
</html>