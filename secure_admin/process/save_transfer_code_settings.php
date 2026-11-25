<?php
session_start();
include("../../inc/conn.php");

if(!isset($_SESSION['admin_id'])){
exit();
}

$code_number = intval($_POST['code_number']);
$name = mysqli_real_escape_string($conn,$_POST['name']);
$description = mysqli_real_escape_string($conn,$_POST['description']);

$check = mysqli_query($conn,"SELECT id FROM transfer_code_settings WHERE code_number='$code_number'");

if(mysqli_num_rows($check)>0){

mysqli_query($conn,"
UPDATE transfer_code_settings 
SET name='$name',
description='$description'
WHERE code_number='$code_number'
");

}else{

mysqli_query($conn,"
INSERT INTO transfer_code_settings(code_number,name,description)
VALUES('$code_number','$name','$description')
");

}

echo "success";
?>