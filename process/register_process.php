<?php
ob_start();
session_start();
include("../inc/conn.php");
include("../accounts/process/email_alert.php");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $first_name   = mysqli_real_escape_string($conn, $_POST['first_name'] ?? '');
    $last_name    = mysqli_real_escape_string($conn, $_POST['last_name'] ?? '');
    $email        = mysqli_real_escape_string($conn, $_POST['email'] ?? '');
    $account_type = mysqli_real_escape_string($conn, $_POST['account_type'] ?? '');

    /* 🔐 CHECK EMAIL EXISTS (REGISTER STAGE ONLY) */
    $check = mysqli_query($conn, "SELECT id FROM users WHERE email='$email' LIMIT 1");

    if(mysqli_num_rows($check) > 0){
        $_SESSION['error'] = "An account with this email already exists. Please login.";
        header("Location: ../register.php");
        exit();
    }

    /* PASSWORD (6-digit numeric) */
    $plain_password = rand(100000, 999999);
    $password = password_hash($plain_password, PASSWORD_DEFAULT);

    /* DEFAULT VALUES */
    $kyc_status     = 'pending';
    $balance        = 0.00;
    $currency       = 'USD';
    $account_status = 'pending';

    /* GENERATE UNIQUE ACCOUNT NUMBER */
    do {
        $account_number = rand(1000000000, 9999999999);
        $check_acc = mysqli_query($conn, "SELECT id FROM users WHERE account_number='$account_number'");
    } while(mysqli_num_rows($check_acc) > 0);

    /* INSERT USER */
    $sql = "INSERT INTO users 
(first_name, last_name, email, account_type, password, plain_password, kyc_status, account_number, balance, currency, account_status)
VALUES
('$first_name','$last_name','$email','$account_type','$password','$plain_password','$kyc_status','$account_number','$balance','$currency','$account_status')";

    $insert = mysqli_query($conn, $sql);

    if(!$insert){
        $_SESSION['error'] = "Registration failed. Please try again.";
        header("Location: ../register.php");
        exit();
    }

    /* PREPARE EMAIL */
    $fullName = $first_name . ' ' . $last_name;

    $body = "
    Dear $fullName,<br><br>

    Welcome to Finnet Credit Union.<br><br>

    Your account has been successfully created and is currently pending completion.<br><br>

    <b>Email:</b> $email<br>
    <b>Password:</b> $plain_password<br>
    <b>Account Number:</b> $account_number<br><br>

    Please login to complete your KYC verification.<br><br>

    Thank you for choosing Finnet Wells Credit Union.
    ";

    /* SEND EMAIL */
    $mailSent = sendBankMail(
        $email,
        "Account Created Successfully",
        "Welcome to Finnet Credit Union",
        $body
    );

    if($mailSent !== true){
        error_log("MAIL ERROR: " . $mailSent);
    }

    $_SESSION['success'] = "Account created successfully. Check your email for login details.";

    header("Location: ../login.php?registered=success");
    exit();
}
?>