<?php
session_start();
include("../inc/conn.php");

// Ensure admin is logged in
if(!isset($_SESSION['admin_id'])){
    header("Location: login.php");
    exit();
}

// Check if user_id is provided
if(!isset($_GET['user_id']) || empty($_GET['user_id'])){
    die("User not selected");
}

$user_id = intval($_GET['user_id']);

// Optional: Check if user exists
$userQ = mysqli_query($conn,"SELECT * FROM users WHERE id='$user_id'");
if(mysqli_num_rows($userQ) == 0){
    die("User not found");
}

// Delete all transactions for this user
mysqli_query($conn,"DELETE FROM transactions WHERE user_id='$user_id'");

// Redirect back with success message
header("Location: transaction_history_account.php?success=all_deleted");
exit();
?>