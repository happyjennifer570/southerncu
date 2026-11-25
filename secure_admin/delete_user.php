<?php
include("inc/conn.php");

if(!isset($_GET['id'])){
    die("User not specified");
}

$id = intval($_GET['id']);

/* 🔥 HARD DELETE (PERMANENT REMOVAL) */
$delete = mysqli_query($conn, "DELETE FROM users WHERE id='$id'");

if($delete){
    header("Location: users.php?msg=deleted");
    exit;
}else{
    die("Failed to delete user: " . mysqli_error($conn));
}
?>