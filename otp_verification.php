<?php
session_start();
include("inc/conn.php");
include("config/security.php");

/* 🔐 PREVENT BACK ACCESS AFTER LOGIN */
if(isset($_SESSION['user_id']) && !isset($_SESSION['otp_user_id'])){
    header("Location: accounts/");
    exit();
}

/* 🔐 DISABLE BROWSER CACHE */
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

/* 🔐 SECURITY CHECK */
if(!isset($_SESSION['otp_user_id'])){
    $_SESSION['error'] = "Session expired. Please login again.";
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['otp_user_id'];

/* =========================
   SUCCESS MESSAGE (KYC ONLY)
========================= */
$kyc_success = "";
if(isset($_SESSION['kyc_success'])){
    $kyc_success = $_SESSION['kyc_success'];
    unset($_SESSION['kyc_success']);
}

/* =========================
   GET ACTIVE OTP TIMER (FIXED)
========================= */
$sql = "SELECT expires_at FROM codes 
        WHERE user_id='$user_id'
        AND code_type='otp'
        AND is_used = 0
        ORDER BY id DESC 
        LIMIT 1";

$result = mysqli_query($conn, $sql);

$remaining_code = 180; // fallback

if($result && mysqli_num_rows($result) > 0){
    $row = mysqli_fetch_assoc($result);

    if(!empty($row['expires_at'])){
        $expiry_time = strtotime($row['expires_at']);
        $current_time = time();
        $remaining_code = $expiry_time - $current_time;

        if($remaining_code < 0){
            $remaining_code = 0;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Secure OTP Verification | Finnet Wells Credit Union</title>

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
}

.otp-wrapper{
    max-width:430px;
    margin:90px auto;
}

.otp-card{
    background:#fff;
    padding:40px;
    border-radius:14px;
    box-shadow:0 10px 30px rgba(0,0,0,0.08);
}

.bank-title{
    text-align:center;
    color:var(--primary-blue);
    font-weight:800;
    font-size:22px;
}

.bank-sub{
    text-align:center;
    font-size:14px;
    color:#666;
    margin-bottom:20px;
}

.form-control{
    height:50px;
    border-radius:10px;
    text-align:center;
    font-size:22px;
    letter-spacing:6px;
    font-weight:600;
}

.otp-btn{
    background:var(--accent-red);
    border:none;
    height:50px;
    font-weight:600;
    border-radius:10px;
}

.otp-btn:hover{
    background:#c9302c;
}

.timer{
    text-align:center;
    margin-top:15px;
    font-size:14px;
    color:#666;
}

.resend-btn{
    display:none;
    margin-top:10px;
}

.secure-note{
    text-align:center;
    font-size:13px;
    color:#777;
    margin-top:15px;
}

.alert{
    border-radius:10px;
    font-size:14px;
}

.bank-success{
    background:#e9f8f1;
    border-left:5px solid var(--accent-green);
    padding:12px;
    border-radius:8px;
    margin-bottom:15px;
    font-size:14px;
}
</style>
</head>

<body>

<div class="otp-wrapper">
<div class="otp-card">

<div class="bank-title">Finnet Credit Union</div>

<div class="bank-sub">
Secure Authentication Required<br>
Enter the OTP sent to your registered email
</div>

<?php if(!empty($kyc_success)): ?>
<div class="bank-success">
✔ <?php echo $kyc_success; ?>
</div>
<?php endif; ?>

<?php
if(isset($_SESSION['error'])){
    echo '<div class="alert alert-danger">'.$_SESSION['error'].'</div>';
    unset($_SESSION['error']);
}
?>

<form method="POST" action="process/otp_process.php">

<div class="mb-3">
<input 
    type="text" 
    name="otp_code" 
    class="form-control" 
    placeholder="Enter 6-digit OTP"
    maxlength="6"
    pattern="[0-9]{6}"
    required
>
</div>

<button type="submit" class="btn otp-btn w-100 text-white">
Verify & Continue
</button>

</form>

<div class="timer">
<p id="countdown"></p>

<button id="resendBtn" class="btn btn-warning w-100 resend-btn" onclick="resendOTP()">
Resend OTP
</button>
</div>

<div class="secure-note">
Protected by Finnet Credit Union secure authentication system
</div>

</div>
</div>

<script>

let codeTime = <?php echo (int)$remaining_code; ?>;
let resendTime = <?php echo (int)OTP_RESEND_COOLDOWN; ?>;

let countdown = document.getElementById("countdown");
let resendBtn = document.getElementById("resendBtn");

let timer = setInterval(function(){

    if(codeTime > 0){
        let minutes = Math.floor(codeTime / 60);
        let seconds = codeTime % 60;

        countdown.innerHTML = "OTP expires in: " + minutes + "m " + seconds + "s";
        codeTime--;
    } else {
        countdown.innerHTML = "OTP expired. Please resend code.";
    }

    if(resendTime > 0){
        resendTime--;
    } else {
        resendBtn.style.display = "block";
    }

}, 1000);

function resendOTP(){
    window.location.href = "process/resend_otp.php";
}

</script>

<div class="gtranslate_wrapper"></div>
<script>window.gtranslateSettings = {"default_language":"en","wrapper_selector":".gtranslate_wrapper","float_switcher_open_direction":"bottom","alt_flags":{"en":"usa"}}</script>
<script src="https://cdn.gtranslate.net/widgets/latest/float.js" defer></script>
</body>
</html>