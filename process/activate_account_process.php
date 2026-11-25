<?php
session_start();
include("../inc/conn.php");
include("../config/security.php");
require '../mail/PHPMailer.php';
require '../mail/SMTP.php';
require '../mail/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Ensure the user session from KYC is set
if(!isset($_SESSION['user_id_temp'])){
    die("No user session found. Please complete registration/KYC first.");
}

$user_id = $_SESSION['user_id_temp'];
$entered_code = trim($_POST['activation_code'] ?? '');

// Fetch the latest activation code for this user
$sql = "SELECT * FROM codes 
        WHERE user_id='$user_id' 
        AND code_type='activation' 
        AND is_used=0 
        ORDER BY id DESC 
        LIMIT 1";
$result = mysqli_query($conn, $sql);
$row = mysqli_fetch_assoc($result);

if(!$row){
    $_SESSION['error'] = "No activation code found. Please request a new one.";
    header("Location: activate_account.php");
    exit();
}

// Check if entered code matches and is not expired
$stored_code = $row['code'];
$expires_at = strtotime($row['expires_at']);
$now = time();

if($entered_code !== $stored_code){
    $_SESSION['error'] = "Invalid activation code.";
    header("Location: activate_account.php");
    exit();
}

if($now > $expires_at){
    $_SESSION['error'] = "Activation code expired. Please resend.";
    header("Location: activate_account.php");
    exit();
}

// Mark activation code as used
mysqli_query($conn, "UPDATE codes SET is_used=1 WHERE id='{$row['id']}'");

// Activate the user account
mysqli_query($conn, "UPDATE users SET account_status='active' WHERE id='$user_id'");

// Generate OTP immediately for first login
$otp = rand(100000,999999);
$otp_expires = date("Y-m-d H:i:s", time() + OTP_CODE_EXPIRE);

// Invalidate any previous OTPs for safety
mysqli_query($conn, "UPDATE codes SET is_used=1 WHERE user_id='$user_id' AND code_type='otp'");

// Insert new OTP
mysqli_query($conn, "INSERT INTO codes (user_id, code_type, code, expires_at, is_used)
    VALUES ('$user_id','otp','$otp','$otp_expires',0)");

// Send OTP email
$mail = new PHPMailer(true);
try {
    $mail->isSMTP();
    $mail->Host = "smtp.gmail.com";
    $mail->SMTPAuth = true;
    $mail->Username = "urzgoxkl162@gmail.com"; // change
    $mail->Password = "pebk cwmg ujdb imni"; // change
    $mail->SMTPSecure = "tls";
    $mail->Port = 587;
    $mail->SMTPOptions = array(
        'ssl' => array(
            'verify_peer' => false,
            'verify_peer_name' => false,
            'allow_self_signed' => true
        )
    );

    $mail->setFrom("urzgoxkl162@gmail.com","Brinks Bank");
    $mail->addAddress($_SESSION['user_email']); // store email in session during registration
    $mail->isHTML(true);
    $mail->Subject = "Your OTP for Brinks Bank Login";
    $mail->Body = "Your OTP is: <b>$otp</b>. It expires in ".(OTP_CODE_EXPIRE/60)." minutes.";

    $mail->send();

} catch(Exception $e){
    die("OTP email could not be sent. Mailer Error: {$mail->ErrorInfo}");
}

// Keep temp session for OTP verification
$_SESSION['user_id_temp'] = $user_id;

// Redirect to OTP verification page
header("Location: otp_verification.php");
exit();