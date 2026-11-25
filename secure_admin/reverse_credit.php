<?php
session_start();
include("../inc/conn.php");

if(!isset($_SESSION['admin_id'])){
    header("Location: login.php");
    exit();
}

if(!isset($_GET['id']) || empty($_GET['id'])){
    die("Transaction not selected");
}

$transaction_id = intval($_GET['id']);

// Fetch credit transaction
$transQ = mysqli_query($conn,"
    SELECT * FROM transactions 
    WHERE id='$transaction_id' 
    AND transaction_type='credit'
");

$transaction = mysqli_fetch_assoc($transQ);

if(!$transaction){
    die("Credit transaction not found");
}

// Prevent double reversal
if(($transaction['reversed'] ?? 0) == 1){
    die("This transaction has already been reversed");
}

$user_id = $transaction['user_id'];

// =========================
// IF PENDING CREDIT
// =========================
if($transaction['status'] == 'pending'){

    mysqli_query($conn,"
        UPDATE transactions 
        SET status='reversed', reversed=1 
        WHERE id='$transaction_id'
    ");

    header("Location: transaction_history.php?id=$user_id&success=pending_credit_reversed");
    exit();
}

// =========================
// IF COMPLETED CREDIT
// =========================
$userQ = mysqli_query($conn,"
    SELECT balance FROM users 
    WHERE id='$user_id'
");

$user = mysqli_fetch_assoc($userQ);

if(!$user){
    die("User not found");
}

// Prevent overdraft during reversal
if($user['balance'] < $transaction['amount']){
    die("Cannot reverse: user balance too low");
}

// Remove credited amount
$new_balance = $user['balance'] - $transaction['amount'];

mysqli_query($conn,"
    UPDATE users 
    SET balance='$new_balance' 
    WHERE id='$user_id'
");

// Generate reference
$lastRefQ = mysqli_query($conn,"
    SELECT id FROM transactions 
    ORDER BY id DESC LIMIT 1
");

$lastRef = mysqli_fetch_assoc($lastRefQ);
$nextId = ($lastRef['id'] ?? 0) + 1;
$reference = "BRK".str_pad($nextId,8,"0",STR_PAD_LEFT);

// Insert reversal transaction
$desc = "REVERSAL | ".$transaction['description'];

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
        '".$transaction['amount']."',
        '$desc',
        'completed',
        NOW()
    )
");

// Mark original credit reversed
mysqli_query($conn,"
    UPDATE transactions 
    SET status='reversed', reversed=1 
    WHERE id='$transaction_id'
");

// Redirect
header("Location: transaction_history.php?id=$user_id&success=credit_reversed");
exit();
?>