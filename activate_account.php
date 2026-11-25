<?php
session_start();
include("inc/conn.php");
require 'config/security.php'; // ACTIVATION_EXPIRY_MINUTES & RESEND_COOLDOWN_MINUTES

// Use user_id_temp for new users (after registration/KYC)
if(!isset($_SESSION['user_id_temp'])){
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id_temp'];

// Get latest activation code for the user
$sql = "SELECT * FROM codes 
        WHERE user_id='$user_id' AND code_type='activation' AND is_used=0
        ORDER BY id DESC LIMIT 1";
$result = mysqli_query($conn, $sql);
$code_data = mysqli_fetch_assoc($result);

if($code_data){
    $expiry_time = strtotime($code_data['expires_at']);
    $created_time = strtotime($code_data['created_at']);
    $remaining_code = $expiry_time - time();
    if($remaining_code < 0) $remaining_code = 0;

    $resend_cooldown = RESEND_COOLDOWN_MINUTES * 60;
    $remaining_resend = ($created_time + $resend_cooldown) - time();
    if($remaining_resend < 0) $remaining_resend = 0;
} else {
    // No activation code sent yet
    $remaining_code = 0;
    $remaining_resend = 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Activate Account</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<style>
body{background:#f4f6f9;font-family:'Segoe UI',sans-serif;}
.activate-wrapper{max-width:420px;margin:120px auto;}
.activate-card{background:#fff;padding:40px;border-radius:12px;box-shadow:0 10px 30px rgba(0,0,0,0.08);}
.bank-brand{text-align:center;margin-bottom:25px;}
.bank-brand h3{color:#1f4e79;font-weight:700;}
.activate-btn{background:#d9534f;border:none;height:45px;font-weight:600;}
.activate-btn:hover{background:#c9302c;}
.timer{text-align:center;margin-top:15px;font-size:14px;color:#666;}
</style>
</head>
<body>

<div class="activate-wrapper">
<div class="activate-card">

<div class="bank-brand">
<h3>Brinks Bank</h3>
<p>Enter your activation code to activate your account</p>
</div>

<?php if(isset($_GET['resent'])){ ?>
<div class="alert alert-success">
New activation code sent to your email.
</div>
<?php } ?>

<form method="POST" action="process/activate_account_process.php">
<div class="mb-3">
<label>Activation Code</label>
<div class="input-group">
<span class="input-group-text"><i class="bi bi-shield-lock"></i></span>
<input type="text" name="activation_code" class="form-control" placeholder="Enter activation code" required>
</div>
</div>
<button type="submit" class="btn activate-btn w-100 text-white">Activate Account</button>
</form>

<div class="timer">
<p id="countdown"></p>
<button id="resendBtn" class="btn btn-warning w-100" style="display:none;" onclick="resendCode()">Resend Activation Code</button>
</div>

</div>
</div>

<script>
let codeTime = <?php echo $remaining_code; ?>;
let countdown = document.getElementById("countdown");
let resendBtn = document.getElementById("resendBtn");

let timer = setInterval(function(){
    let minutes = Math.floor(codeTime / 60);
    let seconds = codeTime % 60;
    countdown.innerHTML = codeTime>0 ? "Activation code expires in: " + minutes + "m " + seconds + "s" : "Code expired";
    if(codeTime <= 0){
        clearInterval(timer);
        resendBtn.style.display = "block";
    }
    codeTime--;
},1000);

function resendCode(){
    window.location.href="process/resend_activation.php";
}
</script>

</body>
</html>