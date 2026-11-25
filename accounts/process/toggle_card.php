<?php
include("../inc/conn.php");

$data = json_decode(file_get_contents("php://input"), true);

$id = $data['id'];
$status = $data['status'];

$newStatus = ($status == 'active') ? 'blocked' : 'active';

mysqli_query($conn,"UPDATE user_cards SET status='$newStatus' WHERE id='$id'");

echo json_encode(["message"=>"Card status updated"]);