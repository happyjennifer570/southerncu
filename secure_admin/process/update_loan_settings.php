<?php
session_start();
include("../../inc/conn.php");

if(!isset($_SESSION['admin_id'])){
    header("Location: ../login.php");
    exit();
}

$min = floatval($_POST['min_amount']);
$max = floatval($_POST['max_amount']);

if($min <= 0 || $max <= 0){
    die("Invalid values");
}

if($min >= $max){
    die("Minimum must be less than maximum");
}

/* CHECK IF SETTINGS EXIST */
$check = mysqli_query($conn,"SELECT id FROM loan_settings LIMIT 1");

if(mysqli_num_rows($check) > 0){

    mysqli_query($conn,"
        UPDATE loan_settings 
        SET min_amount='$min', max_amount='$max'
        LIMIT 1
    ");

}else{

    mysqli_query($conn,"
        INSERT INTO loan_settings (min_amount,max_amount)
        VALUES ('$min','$max')
    ");
}

header("Location: ../loan_settings.php");
exit();
?>