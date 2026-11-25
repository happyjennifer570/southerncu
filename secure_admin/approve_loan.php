<?php
// Protect dashboard
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../inc/conn.php';
include("../accounts/process/email_alert.php");

if(!isset($_GET['id'])){
    exit("Invalid Request");
}

$loan_id = intval($_GET['id']);

/* GET LOAN */
$loanQ = mysqli_query($conn,"
    SELECT * FROM loans WHERE id='$loan_id'
");

$loan = mysqli_fetch_assoc($loanQ);

if(!$loan){
    exit("Loan not found");
}

/* 🚨 PREVENT DOUBLE PROCESSING */
$status = strtolower(trim($loan['status']));

if($status !== 'pending'){
    exit("This loan has already been processed.");
}

$user_id = $loan['user_id'];
$amount = floatval($loan['amount']);

/* GET USER */
$userQ = mysqli_query($conn,"
    SELECT first_name,last_name,email,balance 
    FROM users WHERE id='$user_id'
");

$user = mysqli_fetch_assoc($userQ);

if(!$user){
    exit("User not found");
}

/* NEW BALANCE */
$newBalance = floatval($user['balance']) + $amount;

/* START TRANSACTION */
mysqli_begin_transaction($conn);

try{

    /* UPDATE USER BALANCE */
    mysqli_query($conn,"
        UPDATE users 
        SET balance='$newBalance' 
        WHERE id='$user_id'
    ");

    /* UPDATE LOAN STATUS */
    mysqli_query($conn,"
        UPDATE loans 
        SET status='approved', updated_at=NOW()
        WHERE id='$loan_id'
    ");

    /* CREATE TRANSACTION RECORD */
    $reference = 'BRKLOAN'.date('YmdHis').$loan_id;

    mysqli_query($conn,"
        INSERT INTO transactions 
        (user_id, amount, transaction_type, status, description)
        VALUES
        ('$user_id','$amount','credit','completed','Loan Disbursement | $reference')
    ");

    /* COMMIT */
    mysqli_commit($conn);

}catch(Exception $e){
    mysqli_rollback($conn);
    exit("Transaction failed");
}

/* EMAIL ALERT */
$fullName = $user['first_name'].' '.$user['last_name'];

$body = "
Dear $fullName,<br><br>

Your loan has been approved and successfully credited to your account.<br><br>

<b>Loan Amount:</b> $".number_format($amount,2)."<br>
<b>Transaction Reference:</b> $reference<br>
<b>New Account Balance:</b> $".number_format($newBalance,2)."<br>
<b>Date:</b> ".date('Y-m-d H:i:s')."<br><br>

Thank you for banking with Brinks Bank.
";

sendBankMail(
    $user['email'],
    "Loan Approved & Credited",
    "Loan Disbursement Successful",
    $body
);

/* ✅ FIXED REDIRECT (IMPORTANT) */
header("Location: loan_requests.php?user_id=".$user_id."&success=1");
exit();
?>