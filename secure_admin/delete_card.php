<?php
include("../inc/conn.php");

if(!isset($_GET['id'])){
    die("Invalid request");
}

$request_id = intval($_GET['id']);

/* GET REQUEST */
$get = mysqli_query($conn,"
SELECT * FROM card_requests 
WHERE id='$request_id'
");

if(!$get || mysqli_num_rows($get) == 0){
    die("Request not found");
}

$data = mysqli_fetch_assoc($get);

$user_id = $data['user_id'];

/* 🔥 FIND USER CARD USING USER ONLY (LATEST CARD) */
$find = mysqli_query($conn,"
SELECT * FROM user_cards 
WHERE user_id='$user_id'
ORDER BY id DESC
LIMIT 1
");

if(mysqli_num_rows($find) > 0){

    $card = mysqli_fetch_assoc($find);
    $card_id = $card['id'];

    /* DELETE EXACT CARD */
    mysqli_query($conn,"
    DELETE FROM user_cards 
    WHERE id='$card_id'
    ");
}

/* DELETE REQUEST */
mysqli_query($conn,"
DELETE FROM card_requests 
WHERE id='$request_id'
");

header("Location: card_requests.php");
exit();