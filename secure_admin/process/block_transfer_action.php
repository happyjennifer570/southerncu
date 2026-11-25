<?php
include("../../inc/conn.php");

if(isset($_POST['user_id'], $_POST['status'])){

    $user_id = intval($_POST['user_id']);
    $status = intval($_POST['status']);
    $reason = mysqli_real_escape_string($conn, $_POST['reason'] ?? '');

    $check = mysqli_query($conn, "
        SELECT id FROM block_transfer WHERE user_id='$user_id'
    ");

    if(mysqli_num_rows($check) > 0){

        mysqli_query($conn, "
            UPDATE block_transfer 
            SET transfer_block='$status',
                block_reason='$reason'
            WHERE user_id='$user_id'
        ");

    } else {

        mysqli_query($conn, "
            INSERT INTO block_transfer (user_id, transfer_block, block_reason)
            VALUES ('$user_id','$status','$reason')
        ");
    }

    echo "success";
    exit();
}

echo "Invalid request";
?>