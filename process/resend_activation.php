<?php
session_start();
include("../inc/conn.php");
require '../mail/PHPMailer.php';
require '../mail/SMTP.php';
require '../mail/Exception.php';
require '../config/security.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if(!isset($_SESSION['user_id'])){
    echo "Session expired";
    exit();
}

$user_id = $_SESSION['user_id'];

/* VERIFY USER EXISTS */

$user_query = mysqli_query($conn,"SELECT first_name,email FROM users WHERE id='$user_id'");

if(mysqli_num_rows($user_query) == 0){
    echo "User not found.";
    exit();
}

$user = mysqli_fetch_assoc($user_query);

/* GENERATE NEW ACTIVATION CODE */

$activation_code = rand(100000,999999);

$expires_at = date(
"Y-m-d H:i:s",
strtotime("+".ACTIVATION_EXPIRY_MINUTES." minutes")
);

/* SAVE CODE */

mysqli_query($conn,"
INSERT INTO codes (user_id,code_type,code,expires_at,created_at,is_used)
VALUES ('$user_id','activation','$activation_code','$expires_at',NOW(),'0')
");

/* SEND EMAIL */

$mail = new PHPMailer(true);

try{

$mail->isSMTP();
$mail->Host = 'smtp.gmail.com';
$mail->SMTPAuth = true;
$mail->Username = 'urzgoxkl162@gmail.com';
$mail->Password = 'pebk cwmg ujdb imni';
$mail->SMTPSecure = 'tls';
$mail->Port = 587;

$mail->SMTPOptions = array(
'ssl' => array(
'verify_peer' => false,
'verify_peer_name' => false,
'allow_self_signed' => true
)
);

$mail->setFrom('urzgoxkl162@gmail.com','Brinks Bank');
$mail->addAddress($user['email'],$user['first_name']);

$mail->isHTML(true);

$mail->Subject = "New Brinks Bank Activation Code";

$mail->Body = "
<h2>Your New Activation Code</h2>

<h1 style='letter-spacing:4px'>$activation_code</h1>

<p>This code expires in ".ACTIVATION_EXPIRY_MINUTES." minutes.</p>
";

$mail->send();

header("Location: ../activate_account.php?resent=1");
exit();

}catch(Exception $e){

echo "Mailer Error: ".$mail->ErrorInfo;

}
?>