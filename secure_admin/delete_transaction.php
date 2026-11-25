<?php
session_start();
include("../inc/conn.php");

/* =========================
   CHECK ADMIN LOGIN
========================= */

if(!isset($_SESSION['admin_id'])){
    header("Location: login.php");
    exit();
}

/* =========================
   VALIDATE TRANSACTION ID
========================= */

if(!isset($_GET['id']) || empty($_GET['id'])){
    die("Transaction not selected");
}

$transaction_id = intval($_GET['id']);

/* =========================
   VALIDATE USER ID
========================= */

if(!isset($_GET['user_id']) || empty($_GET['user_id'])){
    die("User not selected");
}

$user_id = intval($_GET['user_id']);

/* =========================
   DELETE TRANSACTION
========================= */

$delete = mysqli_query($conn,"
    DELETE FROM transactions
    WHERE id='$transaction_id'
");

if(!$delete){
    die("Failed to delete transaction");
}

/* =========================
   REDIRECT BACK
========================= */

header("Location: transaction_history.php?user_id=".$user_id);
exit();
?>