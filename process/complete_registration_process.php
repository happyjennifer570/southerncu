<?php
session_start();
include("../inc/conn.php");

/* SESSION CHECK */
if(!isset($_SESSION['user_id'])){
    $_SESSION['error'] = "Session expired. Please login again.";
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_email = $_SESSION['user_email'];

if(isset($_POST['submit_kyc'])){

    /* INPUTS */
    $gender = mysqli_real_escape_string($conn, $_POST['gender']);
    $dob = mysqli_real_escape_string($conn, $_POST['dob']);
    $marital_status = mysqli_real_escape_string($conn, $_POST['marital_status']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);
    $city = mysqli_real_escape_string($conn, $_POST['city']);
    $state = mysqli_real_escape_string($conn, $_POST['state']);
    $postal_code = mysqli_real_escape_string($conn, $_POST['postal_code']);
    $country = mysqli_real_escape_string($conn, $_POST['country']);
    $currency = mysqli_real_escape_string($conn, $_POST['currency']);
    $id_type = mysqli_real_escape_string($conn, $_POST['id_type']);

    /* FILE UPLOAD */
    $file_update = "";

    if(!empty($_FILES['id_card']['name'])){
        $id_card = time()."_".basename($_FILES['id_card']['name']);
        move_uploaded_file($_FILES['id_card']['tmp_name'], "../uploads/".$id_card);
        $file_update .= ", id_card='$id_card'";
    }

    if(!empty($_FILES['passport_photo']['name'])){
        $passport_photo = time()."_".basename($_FILES['passport_photo']['name']);
        move_uploaded_file($_FILES['passport_photo']['tmp_name'], "../uploads/".$passport_photo);
        $file_update .= ", passport_photo='$passport_photo'";
    }

    /* UPDATE USER */
    $update = mysqli_query($conn,"UPDATE users SET
        gender='$gender',
        dob='$dob',
        marital_status='$marital_status',
        phone='$phone',
        address='$address',
        city='$city',
        state='$state',
        postal_code='$postal_code',
        country='$country',
        currency='$currency',
        id_type='$id_type',
        kyc_status='completed',
        account_status='active'
        $file_update
        WHERE id='$user_id'
    ");

    if(!$update){
        die("UPDATE FAILED: " . mysqli_error($conn));
    }

    /* SAFE AFFECTED ROW CHECK */
    if(mysqli_affected_rows($conn) == 0){

        $check = mysqli_query($conn, "SELECT kyc_status, account_status FROM users WHERE id='$user_id'");

        if(!$check){
            die("DB ERROR: " . mysqli_error($conn));
        }

        $row = mysqli_fetch_assoc($check);

        if(!$row){
            die("USER NOT FOUND — INVALID SESSION OR DATABASE ISSUE");
        }

        if(
            isset($row['kyc_status']) &&
            isset($row['account_status']) &&
            $row['kyc_status'] == 'completed' &&
            $row['account_status'] == 'active'
        ){
            $_SESSION['kyc_success'] = "KYC already completed. Proceed to OTP verification.";
            header("Location: ../otp_verification.php");
            exit();
        }

        die("No changes detected. Please verify submitted data or ensure values are different.");
    }

    /* =========================
       GENERATE TRANSFER CODES AFTER KYC
    ========================= */

    $check_codes = mysqli_query($conn,"SELECT id FROM transfer_codes WHERE user_id='$user_id'");

    if(mysqli_num_rows($check_codes) == 0){

        function generate_code($conn){
            do{
                $code = "BRK".rand(1000,9999);

                $check = mysqli_query($conn,"
                    SELECT id FROM transfer_codes
                    WHERE code_1='$code'
                    OR code_2='$code'
                    OR code_3='$code'
                    OR code_4='$code'
                ");
            }while(mysqli_num_rows($check) > 0);

            return $code;
        }

        $code1 = generate_code($conn);
        $code2 = generate_code($conn);
        $code3 = generate_code($conn);
        $code4 = generate_code($conn);

        mysqli_query($conn,"
            INSERT INTO transfer_codes (
                user_id,
                code_1, code_2, code_3, code_4,
                used_1, used_2, used_3, used_4,
                required_codes,
                code1_name, code2_name, code3_name, code4_name
            ) VALUES (
                '$user_id',
                '$code1','$code2','$code3','$code4',
                0,0,0,0,
                4,
                'Transfer Authorization Code',
                'IMF Clearance Code',
                'Anti-Fraud Code',
                'Transaction Release Code'
            )
        ");
    }

    /* =========================
       ENSURE DEFAULT SETTINGS EXIST
    ========================= */

    $check_settings = mysqli_query($conn,"SELECT id FROM transfer_code_settings LIMIT 1");

    if(mysqli_num_rows($check_settings) == 0){

        mysqli_query($conn,"
            INSERT INTO transfer_code_settings (
                code_number,
                name,
                description,
                code1_name,
                code2_name,
                code3_name,
                code4_name,
                code1_desc,
                code2_desc,
                code3_desc,
                code4_desc
            ) VALUES (
                1,
                'Transfer Security Codes',
                'Security layer for protecting transactions',
                'Transfer Authorization Code',
                'IMF Clearance Code',
                'Anti-Fraud Code',
                'Transaction Release Code',
                'Required to authorize outgoing transfer',
                'International Monetary Fund clearance requirement',
                'Fraud prevention verification',
                'Final release approval code'
            )
        ");
    }

    /* =========================
       CREATE ALERT SETTINGS AFTER KYC
    ========================= */

    $check_alert = mysqli_query($conn,"SELECT id FROM user_alert_settings WHERE user_id='$user_id'");

    if(mysqli_num_rows($check_alert) == 0){

        mysqli_query($conn,"
            INSERT INTO user_alert_settings (
                user_id,
                email_alert,
                sms_alert,
                login_alert,
                transfer_alert,
                debit_alert,
                credit_alert
            ) VALUES (
                '$user_id',
                1,
                0,
                1,
                1,
                1,
                1
            )
        ");
    }

    /* =========================
       GENERATE OTP
    ========================= */

    $otp = rand(100000,999999);

    mysqli_query($conn,"
        UPDATE codes 
        SET is_used = 1 
        WHERE user_id = '$user_id' 
        AND code_type = 'otp'
    ");

    $expires = date("Y-m-d H:i:s", time() + 180);

    $insert = mysqli_query($conn,"
        INSERT INTO codes 
        (user_id, code_type, code, expires_at, created_at, is_used)
        VALUES 
        ('$user_id','otp','$otp','$expires', NOW(), 0)
    ");

    if(!$insert){
        die("OTP INSERT FAILED: " . mysqli_error($conn));
    }

    /* EMAIL SYSTEM */
    require_once("../accounts/process/email_alert.php");

    $body = "
    Dear Customer,<br><br>
    Your OTP is:<br><br>
    <b style='font-size:22px;'>$otp</b><br><br>
    Expires in 3 minutes.
    ";

    sendBankMail($user_email,"OTP Verification","OTP Code",$body);

    $_SESSION['otp_user_id'] = $user_id;
    $_SESSION['user_email'] = $user_email;

    $_SESSION['kyc_success'] = "Account setup completed. Please enter the OTP sent to your email.";

    header("Location: ../otp_verification.php");
    exit();
}
?>