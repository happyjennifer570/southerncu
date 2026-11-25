
<?php
/*
|--------------------------------------------------------------------------
| CENTRAL ADMIN AUTHENTICATION
| Protects admin pages and enforces a 15-minute inactivity timeout.
|--------------------------------------------------------------------------
*/

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$loginPage = 'login.php';
$timeoutDuration = 15 * 60;

// Check whether administrator is logged in
if (empty($_SESSION['admin_id'])) {
    header("Location: " . $loginPage);
    exit();
}

// Check previous activity
if (isset($_SESSION['last_activity'])) {
    $inactiveTime = time() - $_SESSION['last_activity'];

    if ($inactiveTime >= $timeoutDuration) {
        $_SESSION = [];

        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();

            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();

        header("Location: " . $loginPage . "?timeout=1");
        exit();
    }
}

// Record latest server-side activity
$_SESSION['last_activity'] = time();
?>

<script>
// Automatically redirect after 15 minutes without browser activity
(function () {
    const timeoutDuration = 15 * 60 * 1000;
    let inactivityTimer;

    function logoutOnInactivity() {
        window.location.href = 'logout.php?timeout=1';
    }

    function resetInactivityTimer() {
        clearTimeout(inactivityTimer);
        inactivityTimer = setTimeout(
            logoutOnInactivity,
            timeoutDuration
        );
    }

    const activityEvents = [
        'mousemove',
        'mousedown',
        'keydown',
        'scroll',
        'touchstart',
        'click'
    ];

    activityEvents.forEach(function (eventName) {
        document.addEventListener(
            eventName,
            resetInactivityTimer,
            { passive: true }
        );
    });

    resetInactivityTimer();
})();
</script>
