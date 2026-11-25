<?php
include("../inc/conn.php");
include("../../accounts/process/email_alert.php");

if(isset($_POST['debit'])){

    $user_id = intval($_POST['user_id']);
    $amount = floatval($_POST['amount']);
    $reason = mysqli_real_escape_string($conn, $_POST['reason']);
    $payment_type = mysqli_real_escape_string($conn, $_POST['payment_type']);
    $posting_type = mysqli_real_escape_string($conn, $_POST['posting_type']);
    $send_email = mysqli_real_escape_string($conn, $_POST['send_email']);

    $date_debited = mysqli_real_escape_string($conn, $_POST['date_debited']);
    $date_debited = date('Y-m-d H:i:s', strtotime($date_debited));

    // Validate amount
    if($amount <= 0){
        header("Location: ../debit_user.php?id=".$user_id."&insufficient=1");
        exit();
    }

    // Get current balance
    $userQ = mysqli_query($conn,"SELECT * FROM users WHERE id='$user_id'");
    $user = mysqli_fetch_assoc($userQ);

    if(!$user){
        die("User not found");
    }

    $current_balance = floatval($user['balance']);

    // Prevent overdraft
    if($current_balance < $amount){
        header("Location: ../debit_user.php?id=".$user_id."&insufficient=1");
        exit();
    }

    // Determine status
    $status = "completed";

    if($posting_type == "24hrs" || $posting_type == "48hrs"){
        $status = "pending";
    }

    $new_balance = $current_balance;

    // Deduct ONLY if Instant
    if($posting_type == "Instant"){

        $new_balance = $current_balance - $amount;

        mysqli_query($conn,"
            UPDATE users
            SET balance='$new_balance'
            WHERE id='$user_id'
        ");
    }

    // Generate reference
    $referenceQ = mysqli_query($conn,"SELECT id FROM transactions ORDER BY id DESC LIMIT 1");
    $last = mysqli_fetch_assoc($referenceQ);
    $nextId = ($last['id'] ?? 0) + 1;

    $reference = "BRK".str_pad($nextId,8,"0",STR_PAD_LEFT);

    // Description
    $description = strtoupper($reason)." | ".$payment_type." | ".$posting_type;

    // Insert transaction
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
            'debit',
            '$reference',
            '$amount',
            '$description',
            '$status',
            '$date_debited'
        )
    ");

    // Send email only if Yes
    if($send_email == "Yes"){

        $fullName = $user['first_name'].' '.$user['last_name'];

        $body = "
        Dear $fullName,<br><br>

        Your account has been debited successfully.<br><br>

        <b>Amount Debited:</b> $".number_format($amount,2)."<br>
        <b>Reason:</b> ".$reason."<br>
        <b>Payment Type:</b> ".$payment_type."<br>
        <b>Transaction Reference:</b> ".$reference."<br>
        <b>Available Balance:</b> $".number_format($new_balance,2)."<br>
        <b>Date:</b> ".$date_debited."<br><br>

        Thank you for banking with Finnet Credit Union.
        ";

        sendBankMail(
            $user['email'],
            "Debit Alert",
            "Account Debited Successfully",
            $body
        );
    }

    header("Location: ../debit_user.php?id=".$user_id."&success=1");
    exit();
}
?>