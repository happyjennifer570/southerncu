<?php
ob_start();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include(__DIR__ . "/../inc/conn.php");
include(__DIR__ . "/../config/security.php");

/*
|--------------------------------------------------------------------------
| SEND THE CUSTOMER BACK TO THE LOGIN PAGE WITH A MESSAGE
|--------------------------------------------------------------------------
*/
function loginFail($message, $identifier = '') {

    $_SESSION['error'] = $message;

    if ($identifier !== '') {
        $_SESSION['login_id'] = $identifier;
    }

    header("Location: ../login.php");
    exit();
}

/* Only the login form may use this file */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../login.php");
    exit();
}

/* "login_id" is the new field name. "email" still works from older cached pages. */
$loginId = trim((string)($_POST['login_id'] ?? $_POST['email'] ?? ''));
$password = (string)($_POST['password'] ?? '');

if (strlen($loginId) > 190) {
    $loginId = substr($loginId, 0, 190);
}

if ($loginId === '' || $password === '') {
    loginFail(
        "Please enter your email or account number and your password.",
        $loginId
    );
}

try {

    /*
    |----------------------------------------------------------------------
    | FIND THE CUSTOMER BY EMAIL OR ACCOUNT NUMBER
    |----------------------------------------------------------------------
    */
    if (strpos($loginId, '@') !== false) {

        $stmt = $conn->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $lookup = $loginId;

    } else {

        $stmt = $conn->prepare("SELECT * FROM users WHERE account_number = ? LIMIT 1");
        $lookup = preg_replace('/\s+/', '', $loginId);
    }

    if (!$stmt) {
        loginFail("We could not complete your login right now. Please try again in a moment.", $loginId);
    }

    $stmt->bind_param("s", $lookup);
    $stmt->execute();

    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    /*
    | One message for "no such account" and "wrong password", so the page
    | never reveals which email addresses or account numbers exist.
    */
    if (!$user || !password_verify($password, (string)$user['password'])) {

        loginFail(
            "The email or account number, or the password, is incorrect. Please check your details and try again.",
            $loginId
        );
    }

    $user_id = (int)$user['id'];

    /* A fresh session id after a successful password check */
    session_regenerate_id(true);

    /*
    |----------------------------------------------------------------------
    | FORCE KYC FIRST
    |----------------------------------------------------------------------
    */
    $kyc_status = strtolower(trim((string)($user['kyc_status'] ?? '')));

    if ($kyc_status !== 'completed') {

        $_SESSION['user_id'] = $user_id;
        $_SESSION['user_email'] = $user['email'];

        header("Location: ../complete_registration.php");
        exit();
    }

    /*
    |----------------------------------------------------------------------
    | CHECK USER OTP SETTING
    |----------------------------------------------------------------------
    */
    $otp_required = $user['otp_required'] ?? 'on';

    /* OTP IS OFF: DIRECT LOGIN */
    if ($otp_required === 'off') {

        $_SESSION['user_id'] = $user_id;
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['login_time'] = time();

        header("Location: ../accounts/");
        exit();
    }

    /*
    |----------------------------------------------------------------------
    | OTP IS ON: SEND OTP
    |----------------------------------------------------------------------
    */
    $_SESSION['otp_user_id'] = $user_id;
    $_SESSION['user_email'] = $user['email'];

    $otp = (string)random_int(100000, 999999);

    /* PHP makes all the timestamps */
    $created = date("Y-m-d H:i:s");
    $expires = date("Y-m-d H:i:s", strtotime($created . " +3 minutes"));

    /* Deactivate old OTPs */
    $stmt = $conn->prepare("UPDATE codes SET is_used = 1 WHERE user_id = ? AND code_type = 'otp'");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->close();

    $stmt = $conn->prepare(
        "INSERT INTO codes (user_id, code_type, code, expires_at, created_at, is_used)
         VALUES (?, 'otp', ?, ?, ?, 0)"
    );

    $stmt->bind_param("isss", $user_id, $otp, $expires, $created);

    if (!$stmt->execute()) {
        $stmt->close();
        loginFail("We could not send your verification code right now. Please try again in a moment.", $loginId);
    }

    $stmt->close();

    /* SEND OTP EMAIL */
    require_once __DIR__ . "/../accounts/process/email_alert.php";

    $body = "
    Dear Customer,<br><br>

    Your OTP is:<br><br>

    <b style='font-size:22px;'>$otp</b><br><br>

    This code expires in 3 minutes.
    ";

    sendBankMail($user['email'], "OTP Verification", "OTP Code", $body);

    header("Location: ../otp_verification.php");
    exit();

} catch (Throwable $e) {

    loginFail(
        "We could not complete your login right now. Please try again in a moment.",
        $loginId
    );
}