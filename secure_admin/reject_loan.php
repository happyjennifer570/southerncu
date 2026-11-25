<?php
include("../inc/conn.php");

if(!isset($_GET['id'])){
    die("Invalid request");
}

$id = intval($_GET['id']);

/* GET LOAN TO FETCH USER ID */
$loanQ = mysqli_query($conn,"SELECT user_id FROM loans WHERE id='$id'");
$loan = mysqli_fetch_assoc($loanQ);

if(!$loan){
    die("Loan not found");
}

$user_id = $loan['user_id'];

/* UPDATE STATUS */
mysqli_query($conn,"UPDATE loans SET status='rejected' WHERE id='$id'");

/* REDIRECT BACK PROPERLY */
header("Location: loan_requests.php?user_id=".$user_id."&rejected=1");
exit();
?>