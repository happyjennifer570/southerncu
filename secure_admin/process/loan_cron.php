<?php
include("../inc/conn.php");

/* GET APPROVED LOANS */
$loans = mysqli_query($conn,"
SELECT * FROM loans 
WHERE status='approved'
");

while($loan = mysqli_fetch_assoc($loans)){

    $id = $loan['id'];
    $user_id = $loan['user_id'];
    $monthly = $loan['monthly_payment'];
    $remaining = $loan['remaining_balance'];
    $last = $loan['last_deduction_date'];

    /* ✅ FIX: HANDLE NULL DATE */
    if(empty($last)){
        mysqli_query($conn,"
        UPDATE loans 
        SET last_deduction_date = CURDATE() 
        WHERE id='$id'
        ");
        continue;
    }

    /* CHECK IF 30 DAYS PASSED */
    if(strtotime($last) <= strtotime("-30 days")){

        /* GET USER BALANCE */
        $u = mysqli_fetch_assoc(mysqli_query($conn,"SELECT balance FROM users WHERE id='$user_id'"));
        $balance = $u['balance'];

        if($balance >= $monthly){

            $new_remaining = $remaining - $monthly;

            /* DEDUCT */
            mysqli_query($conn,"
            UPDATE users 
            SET balance = balance - '$monthly' 
            WHERE id='$user_id'
            ");

            /* UPDATE LOAN */
            mysqli_query($conn,"
            UPDATE loans 
            SET 
            remaining_balance='$new_remaining',
            last_deduction_date=CURDATE()
            WHERE id='$id'
            ");

            /* COMPLETE LOAN */
            if($new_remaining <= 0){
                mysqli_query($conn,"
                UPDATE loans 
                SET status='completed', remaining_balance=0
                WHERE id='$id'
                ");
            }

        }
    }
}