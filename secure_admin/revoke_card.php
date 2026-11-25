<?php
include("../inc/conn.php");

$request_id = intval($_GET['id']);

$get = mysqli_query($conn,"
SELECT * FROM card_requests 
WHERE id='$request_id'
");

$data = mysqli_fetch_assoc($get);

$user_id = $data['user_id'];

$find = mysqli_query($conn,"
SELECT * FROM user_cards 
WHERE user_id='$user_id'
ORDER BY id DESC
LIMIT 1
");

if(mysqli_num_rows($find) > 0){

    $card = mysqli_fetch_assoc($find);
    $card_id = $card['id'];

    mysqli_query($conn,"
    UPDATE user_cards 
    SET status='revoked'
    WHERE id='$card_id'
    ");
}

mysqli_query($conn,"
UPDATE card_requests 
SET status='revoked'
WHERE id='$request_id'
");

header("Location: card_requests.php");
exit();