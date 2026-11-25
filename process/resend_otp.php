<?php
session_start();
include("../inc/conn.php");
include("../config/security.php");
include("../accounts/process/email_alert.php");

/* 🔐 SESSION CHECK */
if(!isset($_SESSION['otp_user_id']) || !isset($_SESSION['user_email'])){
    $_SESSION['error'] = "Session expired. Please login again.";
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['otp_user_id'];
$email   = $_SESSION['user_email'];

/* 🔥 STEP 1: DEACTIVATE OLD OTPs */
mysqli_query($conn,"
    UPDATE codes 
    SET is_used = 1 
    WHERE user_id = '$user_id' 
    AND code_type = 'otp'
");

/* 🔥 STEP 2: GENERATE NEW OTP */
$otp = rand(100000,999999);
$created = date("Y-m-d H:i:s");
$expires = date("Y-m-d H:i:s", strtotime($created . " +3 minutes"));

/* 🔥 STEP 3: INSERT NEW OTP */
$insert = mysqli_query($conn,"
    INSERT INTO codes (user_id, code_type, code, expires_at, created_at, is_used)
    VALUES ('$user_id','otp','$otp','$expires','$created',0)
");

if(!$insert){
    $_SESSION['error'] = "Failed to generate OTP. Try again.";
    header("Location: ../otp_verification.php");
    exit();
}

/* 🔥 STEP 4: SEND EMAIL */
$body = "
Dear Customer,<br><br>

Your new OTP is:<br><br>

<b style='font-size:22px;'>$otp</b><br><br>

This code expires in 3 minutes.
";

sendBankMail($email, "Resend OTP", "New OTP Code", $body);

/* 🔥 SUCCESS */
$_SESSION['success'] = "A new OTP has been sent to your email.";

header("Location: ../otp_verification.php");
exit();
?>