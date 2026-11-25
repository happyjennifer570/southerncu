<?php
include 'email_alert.php';

$result = sendBankMail('urzgoxkl162@gmail.com', 'Test Email', 'Test Subject', 'This is a test email.');

if($result === true){
    echo "MAIL SENT SUCCESSFULLY!";
}else{
    echo "MAIL FAILED! Details: $result";
}
?>