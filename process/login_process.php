<?php
ob_start();
session_start();

include("../inc/conn.php");
include("../config/security.php");

if($_SERVER['REQUEST_METHOD'] === 'POST'){

    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];

    $sql = "SELECT * FROM users WHERE email='$email' LIMIT 1";
    $result = mysqli_query($conn, $sql);

    if(!$result){
        die("DB ERROR: " . mysqli_error($conn));
    }

    if(mysqli_num_rows($result) == 1){

        $user = mysqli_fetch_assoc($result);

        if(password_verify($password, $user['password'])){

            $user_id = $user['id'];

            /* =========================
               FORCE KYC FIRST
            ========================= */
            $kyc_status = strtolower(trim($user['kyc_status']));

            if($kyc_status !== 'completed'){
                $_SESSION['user_id'] = $user_id;
                $_SESSION['user_email'] = $user['email'];

                header("Location: ../complete_registration.php");
                exit();
            }

            /* =========================
               CHECK USER OTP SETTING
            ========================= */
            $otp_required = $user['otp_required'] ?? 'on';

            /* =========================
               IF OTP IS OFF → DIRECT LOGIN
            ========================= */
            if($otp_required === 'off'){

                $_SESSION['user_id'] = $user_id;
                $_SESSION['user_email'] = $user['email'];

                header("Location: ../accounts/");
                exit();
            }

            /* =========================
               OTP IS ON → SEND OTP
            ========================= */
            $_SESSION['otp_user_id'] = $user_id;
            $_SESSION['user_email'] = $user['email'];

            $otp = rand(100000,999999);

            /* 🔥 Use PHP for ALL timestamps */
            $created = date("Y-m-d H:i:s");
            $expires = date("Y-m-d H:i:s", strtotime($created . " +3 minutes"));

            /* 🔥 Deactivate old OTPs */
            mysqli_query($conn,"
                UPDATE codes
                SET is_used = 1
                WHERE user_id = '$user_id'
                AND code_type = 'otp'
            ");

            $insert = mysqli_query($conn,"
                INSERT INTO codes (user_id, code_type, code, expires_at, created_at, is_used)
                VALUES ('$user_id','otp','$otp','$expires','$created',0)
            ");

            if(!$insert){
                die("OTP INSERT FAILED: " . mysqli_error($conn));
            }

            /* 🔥 SEND OTP EMAIL */
            require_once("../accounts/process/email_alert.php");

            $body = "
            Dear Customer,<br><br>

            Your OTP is:<br><br>

            <b style='font-size:22px;'>$otp</b><br><br>

            This code expires in 3 minutes.
            ";

            sendBankMail($user['email'], "OTP Verification", "OTP Code", $body);

            header("Location: ../otp_verification.php");
            exit();

        } else {

            $_SESSION['error'] = "Incorrect password";
            header("Location: ../login.php");
            exit();
        }

    } else {

        $_SESSION['error'] = "No account found with this email";
        header("Location: ../login.php");
        exit();
    }
}
?>