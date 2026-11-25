
<?php
/*
|--------------------------------------------------------------------------
| CUSTOMER AUTHENTICATION & 15-MINUTE INACTIVITY PROTECTION
|--------------------------------------------------------------------------
| Location: accounts/inc/auth_check.php
*/

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$loginPage = "../login.php";
$timeoutDuration = 15 * 60; // 15 minutes

/* REQUIRE AUTHENTICATED CUSTOMER LOGIN */
if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    header("Location: " . $loginPage);
    exit();
}

/* CHECK CUSTOMER INACTIVITY */
if (isset($_SESSION['user_last_activity'])) {

    $inactiveTime = time() - (int) $_SESSION['user_last_activity'];

    if ($inactiveTime >= $timeoutDuration) {

        /* CLEAR SESSION */
        $_SESSION = [];

        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();

            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params["path"],
                $params["domain"],
                $params["secure"],
                $params["httponly"]
            );
        }

        session_destroy();

        /* START A NEW SESSION FOR THE MESSAGE */
        session_start();

        $_SESSION['error'] =
            "For your security, you have been signed out because your banking session was inactive for 15 minutes. Please sign in again.";

        header("Location: " . $loginPage . "?timeout=1");
        exit();
    }
}

/* INITIALIZE OR UPDATE CUSTOMER ACTIVITY */
$_SESSION['user_last_activity'] = time();

/* PREVENT PRIVATE PAGES FROM BEING CACHED */
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");
