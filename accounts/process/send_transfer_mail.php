<?php
session_start();
include("../../inc/conn.php");
include("email_alert.php");

file_put_contents("mail_debug.txt","FILE HIT\n",FILE_APPEND);

if(!isset($_SESSION['user_id'])) exit("No session");

$user_id = $_SESSION['user_id'];

if(isset($_POST['transfer_id'])){

    $transfer_id = intval($_POST['transfer_id']);

    $row = mysqli_fetch_assoc(mysqli_query($conn,"
        SELECT * FROM transfer_requests
        WHERE id='$transfer_id' AND user_id='$user_id'
    "));

    if(!$row) exit("Transfer not found");

    $userRow = mysqli_fetch_assoc(mysqli_query($conn,"
        SELECT first_name,last_name,email
        FROM users
        WHERE id='$user_id'
    "));

    if(!$userRow) exit("User not found");

    $fullName = $userRow['first_name'].' '.$userRow['last_name'];
    $amount = floatval($row['amount']);

    $body = "
    Dear $fullName,<br><br>

    Your transfer has been completed successfully.<br><br>

    <b>Amount:</b> $".number_format($amount,2)."<br>
    <b>Beneficiary:</b> ".$row['account_name']."<br>
    <b>Account Number:</b> ".$row['account_number']."<br>
    <b>Transfer ID:</b> ".$transfer_id."<br>
    <b>Date:</b> ".date('Y-m-d H:i:s')."<br><br>

    Thank you for banking with Southern Wells Credit Union.
    ";

    $mailSent = sendBankMail(
        $userRow['email'],
        "Successful Transfer Alert",
        "Transfer Successful",
        $body
    );

    if($mailSent === true){
        echo "success";
    }else{
        echo $mailSent;
    }
}
?>