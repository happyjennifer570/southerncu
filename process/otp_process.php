<?php
session_start();
include("../inc/conn.php");

/* 🔐 SECURITY CHECK */
if(!isset($_SESSION['otp_user_id'])){
    $_SESSION['error'] = "Session expired. Please login again.";
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['otp_user_id'];

if(isset($_POST['otp_code'])){

    $entered_code = trim($_POST['otp_code']);

    if(empty($entered_code)){
        $_SESSION['error'] = "Please enter OTP code.";
        header("Location: ../otp_verification.php");
        exit();
    }

    /* =========================
       GET LATEST VALID OTP (FIXED)
    ========================= */
    $sql = "SELECT * FROM codes
        WHERE user_id='$user_id'
        AND code_type='otp'
        AND is_used = 0
        ORDER BY id DESC
        LIMIT 1";

    $result = mysqli_query($conn, $sql);

    if(!$result || mysqli_num_rows($result) == 0){

        $_SESSION['error'] = "OTP expired or not found. Please resend code.";
        header("Location: ../otp_verification.php");
        exit();
    }

    $row = mysqli_fetch_assoc($result);
    
    if (!empty($row['expires_at']) && strtotime($row['expires_at']) < time()) {
    $_SESSION['error'] = "OTP expired. Please resend code.";
    header("Location: ../otp_verification.php");
    exit();
}

    $db_code = $row['code'];

    /* =========================
       VERIFY OTP
    ========================= */
    if($entered_code == $db_code){

        /* 🔥 LOGIN SUCCESS */
        $_SESSION['user_id'] = $user_id;
        $_SESSION['logged_in'] = true;

        /* CLEAN TEMP SESSION */
        unset($_SESSION['otp_user_id']);
        unset($_SESSION['user_email']);

        /* ✅ MARK OTP AS USED (IMPORTANT FIX) */
        mysqli_query($conn,"UPDATE codes SET is_used=1 WHERE id='{$row['id']}'");

        header("Location: ../accounts/");
        exit();

    } else {

        $_SESSION['error'] = "Invalid OTP code. Please try again.";
        header("Location: ../otp_verification.php");
        exit();
    }

} else {

    header("Location: ../otp_verification.php");
    exit();
}
?>