<?php
session_start();
include("../../inc/conn.php");

header('Content-Type: application/json');

if(!isset($_SESSION['user_id'])){
    echo json_encode([
        "status" => "error",
        "message" => "User not logged in"
    ]);
    exit();
}

$user_id = $_SESSION['user_id'];

$card_type = $_POST['card_type'] ?? '';
$card_category = $_POST['card_category'] ?? '';

if(empty($card_type) || empty($card_category)){
    echo json_encode([
        "status" => "error",
        "message" => "Invalid input"
    ]);
    exit();
}

/* ✅ ONLY BLOCK IF SAME CARD TYPE IS PENDING */
$check = mysqli_query($conn, "
SELECT * FROM card_requests 
WHERE user_id='$user_id' 
AND card_type='$card_type'
AND status='pending'
");

if(mysqli_num_rows($check) > 0){
    echo json_encode([
        "status" => "error",
        "message" => "You already requested this card"
    ]);
    exit();
}

/* INSERT */
$insert = mysqli_query($conn, "
INSERT INTO card_requests 
(user_id, card_type, card_category, status, created_at)
VALUES ('$user_id','$card_type','$card_category','pending', NOW())
");

if($insert){
    echo json_encode([
        "status" => "success",
        "message" => "Your request has been submitted successfully and is under review"
    ]);
} else {
    echo json_encode([
        "status" => "error",
        "message" => mysqli_error($conn)
    ]);
}