<?php
include("../inc/conn.php");
include("../../accounts/process/email_alert.php");

if(isset($_POST['fund'])){

$user_id = intval($_POST['user_id']);
$amount = floatval($_POST['amount']);
$depositor = mysqli_real_escape_string($conn,$_POST['depositor']);
$sender_bank = mysqli_real_escape_string($conn,$_POST['sender_bank']);
$sender_account = mysqli_real_escape_string($conn,$_POST['sender_account']);
$date_deposited = mysqli_real_escape_string($conn,$_POST['date_deposited']);
$send_email = mysqli_real_escape_string($conn,$_POST['send_email']);
$payment_type = mysqli_real_escape_string($conn,$_POST['payment_type']);
$posting_type = mysqli_real_escape_string($conn,$_POST['posting_type']);

$date_deposited = date('Y-m-d H:i:s', strtotime($date_deposited));

if(
empty($user_id) || empty($amount) || empty($depositor) ||
empty($sender_bank) || empty($sender_account) ||
empty($payment_type) || empty($posting_type)
){
header("Location: ../fund_user.php?id=".$user_id."&error=1");
exit();
}

$status = "completed";

if($posting_type == "24hrs" || $posting_type == "48hrs"){
$status = "pending";
}

if($posting_type == "Instant"){
mysqli_query($conn,"UPDATE users SET balance = balance + $amount WHERE id='$user_id'");
}

$referenceQ = mysqli_query($conn,"SELECT id FROM transactions ORDER BY id DESC LIMIT 1");
$last = mysqli_fetch_assoc($referenceQ);
$nextId = ($last['id'] ?? 0) + 1;

$reference = "BRK".str_pad($nextId,8,"0",STR_PAD_LEFT);

$description = "Deposit from ".$depositor." | ".$payment_type." | ".$sender_bank." | ".$sender_account." | ".$posting_type;

mysqli_query($conn,"
INSERT INTO transactions(
    user_id,
    transaction_type,
    reference,
    amount,
    description,
    status,
    created_at
)
VALUES(
    '$user_id',
    'credit',
    '$reference',
    '$amount',
    '$description',
    '$status',
    '$date_deposited'
)
");

if($send_email == "Yes"){

$userQ = mysqli_query($conn,"SELECT * FROM users WHERE id='$user_id'");
$user = mysqli_fetch_assoc($userQ);

if($user){

$balance = floatval($user['balance']);

$fullName = $user['first_name'].' '.$user['last_name'];

$body = "
Dear $fullName,<br><br>

Your account has been credited successfully.<br><br>

<b>Amount Credited:</b> $".number_format($amount,2)."<br>
<b>Depositor Name:</b> ".$depositor."<br>
<b>Sender Bank:</b> ".$sender_bank."<br>
<b>Sender Account:</b> ".$sender_account."<br>
<b>Transaction Reference:</b> ".$reference."<br>
<b>Available Balance:</b> $".number_format($balance,2)."<br>
<b>Date:</b> ".$date_deposited."<br><br>

Thank you for banking with Finnet Credit Union.
";

sendBankMail(
$user['email'],
"Credit Alert",
"Account Credited Successfully",
$body
);

}

}

header("Location: ../fund_user.php?id=".$user_id."&success=1");
exit();

}
?>