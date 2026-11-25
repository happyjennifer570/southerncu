<?php
include("../inc/conn.php");

$id = $_GET['id'];

/* GET REQUEST */
$q = mysqli_query($conn,"SELECT * FROM card_requests WHERE id='$id'");
$data = mysqli_fetch_assoc($q);

$user_id = $data['user_id'];
$card_type = $data['card_type'];
$card_category = $data['card_category'];

/* PREVENT DUPLICATE CARD */
$check = mysqli_query($conn,"SELECT * FROM user_cards 
WHERE user_id='$user_id' AND card_type='$card_type'");

if(mysqli_num_rows($check) == 0){

    $card_number = '';
    for($i=0;$i<16;$i++){
        $card_number .= rand(0,9);
    }

    $cvv = rand(100,999);
    $expiry_month = date("m", strtotime("+3 years"));
    $expiry_year = date("y", strtotime("+3 years"));

    mysqli_query($conn,"INSERT INTO user_cards 
    (user_id, card_type, card_category, card_number, cvv, expiry_month, expiry_year, status)
    VALUES 
    ('$user_id','$card_type','$card_category','$card_number','$cvv','$expiry_month','$expiry_year','active')");
}

/* UPDATE REQUEST */
mysqli_query($conn,"UPDATE card_requests SET status='approved' WHERE id='$id'");

header("Location: card_requests.php");