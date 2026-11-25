<?php
session_start();

/* 🔐 UNSET ALL SESSION VARIABLES */
$_SESSION = [];

/* 🔥 DESTROY SESSION */
session_destroy();

/* 🔐 OPTIONAL: DESTROY SESSION COOKIE (MORE SECURE) */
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

/* 🔁 REDIRECT TO LOGIN */
header("Location: ../login.php");
exit();
?>