<?php
include("../inc/conn.php");

$id = $_GET['id'];

mysqli_query($conn,"UPDATE card_requests SET status='rejected' WHERE id='$id'");

header("Location: card_requests.php");
exit();