<?php
session_start();
include("../../inc/conn.php");
include("email_alert.php");

if(!isset($_SESSION['user_id'])){
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

if(!isset($_POST['loan_id'])){
    header("Location: ../loan.php");
    exit;
}

$loan_id = intval($_POST['loan_id']);

/* GET LOAN */
$loanQ = mysqli_query($conn,"
SELECT * FROM loans 
WHERE id='$loan_id' AND user_id='$user_id'
");

if(!$loanQ || mysqli_num_rows($loanQ) == 0){
    header("Location: ../loan.php");
    exit;
}

$loan = mysqli_fetch_assoc($loanQ);

/* ONLY APPROVED LOAN CAN BE PAID */
if($loan['status'] != 'approved'){
    header("Location: ../loan.php");
    exit;
}

/* USER */
$userQ = mysqli_query($conn,"
SELECT first_name,last_name,email,balance 
FROM users WHERE id='$user_id'
");

$user = mysqli_fetch_assoc($userQ);

$fullName = $user['first_name'].' '.$user['last_name'];
$balance  = floatval($user['balance']);

/* PAYMENT */
$monthly_payment = floatval($loan['monthly_payment']);
$remaining       = floatval($loan['remaining_balance']);

if($balance < $monthly_payment){
    $_SESSION['loan_error'] = "Insufficient balance to repay loan";
    header("Location: ../loan.php");
    exit;
}

/* NEW VALUES */
$newBalance   = $balance - $monthly_payment;
$newRemaining = $remaining - $monthly_payment;

if($newRemaining < 0){
    $newRemaining = 0;
}

/* UPDATE USER BALANCE */
mysqli_query($conn,"
UPDATE users 
SET balance='$newBalance' 
WHERE id='$user_id'
");

/* INSERT TRANSACTION */
$description = "Loan Repayment";

mysqli_query($conn,"
INSERT INTO transactions (
    user_id,
    amount,
    transaction_type,
    description,
    status,
    created_at
) VALUES (
    '$user_id',
    '$monthly_payment',
    'debit',
    '$description',
    'successful',
    NOW()
)
");

/* SAFE UPDATE */
function safeUpdate($conn, $sql1, $sql2 = null){
    mysqli_query($conn, $sql1);
    if($sql2){
        mysqli_query($conn, $sql2);
    }
}

/* COMPLETION */
if($newRemaining <= 0){

    safeUpdate($conn,"
        UPDATE loans 
        SET remaining_balance='0', status='completed'
        WHERE id='$loan_id' AND user_id='$user_id'
    ");

    $body = "
    Dear $fullName,<br><br>
    Congratulations! Your loan has been fully repaid.<br><br>
    <b>Total Loan Amount:</b> $".number_format($loan['amount'],2)."<br>
    <b>Total Paid:</b> $".number_format($loan['total_payable'],2)."<br>
    <b>Status:</b> Completed<br>
    <b>Date:</b> ".date('Y-m-d H:i:s')."<br><br>
    You can now apply for a new loan anytime.
    ";

    sendBankMail($user['email'],"Loan Fully Repaid","Loan Completed Successfully",$body);

} else {

    safeUpdate($conn,"
        UPDATE loans 
        SET remaining_balance='$newRemaining'
        WHERE id='$loan_id' AND user_id='$user_id'
    ");

    $body = "
    Dear $fullName,<br><br>
    Your loan repayment was successful.<br><br>
    <b>Amount Paid:</b> $".number_format($monthly_payment,2)."<br>
    <b>Remaining Balance:</b> $".number_format($newRemaining,2)."<br>
    <b>Date:</b> ".date('Y-m-d H:i:s')."<br><br>
    Thank you for banking with Brinks Bank.
    ";

    sendBankMail($user['email'],"Loan Repayment Received","Loan Payment Successful",$body);
}

header("Location: ../loan.php");
exit;
?>