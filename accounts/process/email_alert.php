<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/../inc/mail/Exception.php';
require __DIR__ . '/../inc/mail/PHPMailer.php';
require __DIR__ . '/../inc/mail/SMTP.php';

function sendBankMail($to, $subject, $title, $body, $domain = ''){

    include(__DIR__ . '/../../inc/conn.php');

    /* =========================
       GET SETTINGS FROM DB
    ========================= */
    $settings = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM website LIMIT 1"));

    $domain        = $settings['domain'];
    $smtpPassword  = $settings['smtp_password'];
    $bank_name     = $settings['bank_name'];

    $mail = new PHPMailer(true);

    try{

        /* =========================
           HOSTINGER SMTP CONFIG
        ========================= */
        $mail->isSMTP();
        $mail->Host = 'smtp.hostinger.com';
        $mail->SMTPAuth = true;

        /* 🔥 DYNAMIC EMAIL */
        $mail->Username = 'contact@' . $domain;
        $mail->Password = $smtpPassword;

        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        $mail->SMTPOptions = [
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            ]
        ];

        /* =========================
           SENDER IDENTITY (DYNAMIC)
        ========================= */
        $mail->setFrom('contact@' . $domain, $bank_name);
        $mail->addReplyTo('support@' . $domain, $bank_name . ' Support');

        $mail->addAddress($to);

        /* =========================
           EMBED LOGO
        ========================= */
        $mail->addEmbeddedImage(__DIR__ . '/../assets/emaillogo.png', 'banklogo');

        $mail->isHTML(true);
        $mail->Subject = $subject;

        /* =========================
           EMAIL TEMPLATE
        ========================= */
        $mail->Body = '
<div style="width:100%;background:#f4f6f9;font-family:Arial,sans-serif;padding:0;margin:0;">

    <div style="width:100%;background:#1f4e79;padding:25px 40px;box-sizing:border-box;">
        <img src="cid:banklogo"
             style="width:150px;height:60px;object-fit:contain;display:block;">

        <div style="color:white;font-size:13px;margin-top:10px;letter-spacing:.5px;">
            Secure Banking Notification
        </div>
    </div>

    <div style="width:100%;background:white;padding:40px;box-sizing:border-box;">

        <h2 style="color:#1f4e79;font-size:24px;margin-bottom:25px;font-weight:700;">
            '.$title.'
        </h2>

        <div style="color:#333;font-size:15px;line-height:1.8;text-align:left;">
            '.$body.'
        </div>

        <div style="margin-top:35px;border:1px solid #e3e8ef;border-radius:10px;overflow:hidden;">

            <div style="background:#f8fbff;padding:15px 20px;font-weight:700;color:#1f4e79;font-size:14px;">
                Secure Banking Notice
            </div>

            <div style="padding:18px 20px;font-size:14px;color:#555;line-height:1.7;">
                This email is an official communication from '.$bank_name.'.<br>
                If you did not expect this message, please ignore it or contact support.
            </div>

        </div>

        <div style="margin-top:35px;font-size:13px;color:#777;line-height:1.7;">
            Thank you for banking with '.$bank_name.'.
        </div>

        <div style="margin-top:35px;padding-top:20px;border-top:1px solid #ddd;font-size:12px;color:#999;">
            © '.date('Y').' '.$bank_name.'. All rights reserved.
        </div>

    </div>

</div>';

        /* =========================
           SEND EMAIL
        ========================= */
        if($mail->send()){
            return true;
        } else {
            return $mail->ErrorInfo;
        }

    } catch(Exception $e){
        return $mail->ErrorInfo;
    }
}
?>