<?php
session_start();
include("../inc/conn.php");
include("../accounts/process/email_alert.php");

/* =========================
   CONTACT FORM PROCESS
   ========================= */

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Sanitize inputs
    $name    = mysqli_real_escape_string($conn, trim($_POST['name']));
    $email   = mysqli_real_escape_string($conn, trim($_POST['email']));
    $subject = mysqli_real_escape_string($conn, trim($_POST['subject']));
    $message = mysqli_real_escape_string($conn, trim($_POST['message']));

    // Validation
    if (empty($name) || empty($email) || empty($message)) {
        $_SESSION['error'] = "All required fields are required.";
        header("Location: ../contact-us.php");
        exit();
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error'] = "Invalid email address.";
        header("Location: ../contact-us.php");
        exit();
    }

    /* =========================
       SAVE MESSAGE
       ========================= */
    $sql = "INSERT INTO contact_messages (name, email, subject, message)
            VALUES ('$name', '$email', '$subject', '$message')";

    if (mysqli_query($conn, $sql)) {

        /* =========================
           GET BANK EMAIL
           ========================= */
        $settings = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM website LIMIT 1"));

        $adminEmail = !empty($settings['email2']) 
            ? $settings['email2'] 
            : $settings['email'];

        /* =========================
           NOTIFY BANK ONLY
           ========================= */

        $adminBody = "
        <h3>New Contact Message Received</h3><br>

        <b>Name:</b> $name<br>
        <b>Email:</b> $email<br>
        <b>Subject:</b> $subject<br><br>

        <b>Message:</b><br>
        $message
        ";

        sendBankMail(
            $adminEmail,
            "New Contact Message - $subject",
            "Customer Support Request",
            $adminBody
        );

        /* =========================
           USER SUCCESS MESSAGE
           ========================= */

        $_SESSION['success'] = "Your request has been received successfully. Our support team will review your message and respond via the email provided.";
        header("Location: ../contact-us.php");
        exit();

    } else {
        $_SESSION['error'] = "Failed to send message. Please try again later.";
        header("Location: ../contact-us.php");
        exit();
    }

} else {
    header("Location: ../contact-us.php");
    exit();
}
?>