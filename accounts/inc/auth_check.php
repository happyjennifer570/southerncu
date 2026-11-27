<?php
/*
|--------------------------------------------------------------------------
| CUSTOMER AUTHENTICATION & 15-MINUTE INACTIVITY PROTECTION
|--------------------------------------------------------------------------
| Location: accounts/inc/auth_check.php
|
| - Not logged in         -> login page
| - Idle for 15 minutes   -> session cleared, login page with ?timeout=1
|                            (login.php shows the "You were logged out" notice)
| - Every customer page also gets a small script that warns the customer one
|   minute before the time runs out and signs them out if they do nothing,
|   even when they never click anything on an open page.
*/

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* PREVENT PRIVATE PAGES FROM BEING CACHED */
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

$timeoutDuration = 15 * 60; // 15 minutes (use a small number such as 90 only for testing)
 

/*
|--------------------------------------------------------------------------
| WEB PATHS (worked out from the site root, so they are right for pages in
| accounts/ and for files deeper down such as accounts/process/)
|--------------------------------------------------------------------------
*/
if (!function_exists('authCheckWebPath')) {

    function authCheckWebPath($dir) {

        $real = realpath($dir);
        $doc = !empty($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;

        if (!$real || !$doc) {
            return null;
        }

        $r = str_replace('\\', '/', $real);
        $d = rtrim(str_replace('\\', '/', $doc), '/');

        if (stripos($r, $d) !== 0) {
            return null;
        }

        return rtrim(substr($r, strlen($d)), '/');
    }
}

$siteWeb = authCheckWebPath(__DIR__ . '/../..');
$loginPage = ($siteWeb !== null) ? $siteWeb . '/login.php' : '../login.php';

$accountsWeb = authCheckWebPath(__DIR__ . '/..');
$accountsBase = ($accountsWeb !== null) ? $accountsWeb . '/' : '';

/*
|--------------------------------------------------------------------------
| CLEAR THE SESSION AND LEAVE
|--------------------------------------------------------------------------
*/
if (!function_exists('authCheckSignOut')) {

    function authCheckSignOut($loginUrl) {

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

        header("Location: " . $loginUrl . "?timeout=1");
        exit();
    }
}

/* idle_logout.php sets this to sign the customer out straight away */
$forceLogout = defined('IDLE_FORCE_LOGOUT');

/* REQUIRE AUTHENTICATED CUSTOMER LOGIN */
if (empty($_SESSION['user_id'])) {

    header("Location: " . $loginPage . ($forceLogout ? "?timeout=1" : ""));
    exit();
}

/* CHECK CUSTOMER INACTIVITY */
$inactiveTime = isset($_SESSION['user_last_activity'])
    ? time() - (int) $_SESSION['user_last_activity']
    : 0;

if ($forceLogout || $inactiveTime >= $timeoutDuration) {

    /*
     * The login page shows the "logged out for inactivity" notice
     * when it opens with ?timeout=1, so no extra message is stored here.
     */
    authCheckSignOut($loginPage);
}

/* INITIALIZE OR UPDATE CUSTOMER ACTIVITY */
$_SESSION['user_last_activity'] = time();

/*
|--------------------------------------------------------------------------
| IDLE WARNING SCRIPT
| Added just before </body> on normal pages. It is skipped for background
| requests, for JSON replies, and for the two helper files below.
|--------------------------------------------------------------------------
*/
$idleIsAjax = (
    (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
    || (isset($_SERVER['HTTP_ACCEPT']) && stripos($_SERVER['HTTP_ACCEPT'], 'text/html') === false && stripos($_SERVER['HTTP_ACCEPT'], '*/*') === false)
);

if (!defined('IDLE_GUARD_OFF') && !$idleIsAjax && PHP_SAPI !== 'cli') {

    $idleWarn = (int) min(60, max(10, floor($timeoutDuration / 3)));
    $idlePing = (int) min(240, max(5, floor($timeoutDuration / 4)));

    $idleConfig = [
        'timeout'   => $timeoutDuration,
        'warn'      => $idleWarn,
        'pingEvery' => $idlePing,
        'keepalive' => $accountsBase . 'keepalive.php',
        'logout'    => $accountsBase . 'idle_logout.php',
        'login'     => $loginPage,
        'logoutNow' => $accountsBase . 'logout.php'
    ];

    if (!function_exists('authCheckIdleMarkup')) {

        function authCheckIdleMarkup(array $cfg) {

            $json = json_encode(
                $cfg,
                JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
            );

            $script = <<<'JS'
<script>
(function () {

    if (window.__finnetIdleGuard) {
        return;
    }

    window.__finnetIdleGuard = true;

    var cfg = __IDLE_CFG__;

    var ACTIVITY_KEY = "finnet_last_activity";
    var OUT_KEY = "finnet_idle_logout";

    var timeoutMs = cfg.timeout * 1000;
    var warnMs = cfg.warn * 1000;
    var pingMs = cfg.pingEvery * 1000;

    var lastActivity = Date.now();
    var lastPing = Date.now();
    var lastMark = 0;

    var shown = false;
    var leaving = false;

    var overlay = null;
    var countEl = null;
    var stayBtn = null;

    function store(key, value) {
        try { localStorage.setItem(key, String(value)); } catch (e) {}
    }

    function read(key) {
        try { return parseInt(localStorage.getItem(key) || "0", 10) || 0; } catch (e) { return 0; }
    }

    store(ACTIVITY_KEY, lastActivity);

    function newest() {
        return Math.max(lastActivity, read(ACTIVITY_KEY));
    }

    /* ---------- activity ---------- */

    function onActivity() {

        /* While the warning is on screen only its buttons count */
        if (shown || leaving) {
            return;
        }

        var now = Date.now();

        if (now - lastMark < 1000) {
            return;
        }

        lastMark = now;
        lastActivity = now;

        store(ACTIVITY_KEY, now);
    }

    ["mousedown", "mousemove", "keydown", "touchstart", "wheel", "scroll", "click"].forEach(function (name) {
        window.addEventListener(name, onActivity, { passive: true, capture: true });
    });

    /* ---------- talking to the server ---------- */

    function ping() {

        lastPing = Date.now();

        fetch(cfg.keepalive, { credentials: "same-origin", cache: "no-store" })
            .then(function (response) {

                var type = response.headers.get("content-type") || "";

                /* A redirect or a web page instead of JSON means the session is gone */
                if (response.redirected || type.indexOf("json") === -1) {
                    signOut();
                }
            })
            .catch(function () {});
    }

    function signOut() {

        if (leaving) {
            return;
        }

        leaving = true;

        store(OUT_KEY, Date.now());

        window.location.replace(cfg.logout);
    }

    /* Another tab signed out: follow it */
    window.addEventListener("storage", function (event) {

        if (event.key === OUT_KEY && !leaving) {

            leaving = true;

            window.location.replace(cfg.login + "?timeout=1");
        }
    });

    /* ---------- the warning box ---------- */

    function build() {

        var style = document.createElement("style");

        style.textContent =
            ".ig-overlay{position:fixed;top:0;right:0;bottom:0;left:0;z-index:2147483600;display:none;align-items:center;justify-content:center;padding:20px;background:rgba(10,25,45,.6);font-family:'Inter','Segoe UI',Arial,sans-serif}" +
            ".ig-overlay.show{display:flex}" +
            ".ig-box{width:100%;max-width:400px;padding:28px 24px 22px;border-radius:18px;background:#fff;text-align:center;box-shadow:0 24px 60px rgba(0,0,0,.3)}" +
            ".ig-icon{display:flex;align-items:center;justify-content:center;width:58px;height:58px;margin:0 auto 14px;border-radius:50%;background:#fff3d9;color:#b7791f;font-size:28px}" +
            ".ig-box h2{margin:0 0 10px;color:#102e4d;font-size:20px;font-weight:800}" +
            ".ig-box p{margin:0 0 6px;color:#5b6b7d;font-size:14px;line-height:1.65}" +
            ".ig-count{display:inline-block;min-width:34px;color:#c0392b;font-size:22px;font-weight:800}" +
            ".ig-actions{display:flex;gap:10px;margin-top:18px}" +
            ".ig-actions button{flex:1;min-height:46px;border:none;border-radius:12px;font-family:inherit;font-size:14px;font-weight:700;cursor:pointer}" +
            ".ig-stay{background:#173f68;color:#fff}" +
            ".ig-out{border:1.5px solid #cdd9e5 !important;background:#fff;color:#173f68}" +
            "@media(max-width:480px){.ig-actions{flex-direction:column-reverse}}";

        document.head.appendChild(style);

        overlay = document.createElement("div");
        overlay.className = "ig-overlay";
        overlay.setAttribute("role", "alertdialog");
        overlay.setAttribute("aria-modal", "true");

        var box = document.createElement("div");
        box.className = "ig-box";

        var icon = document.createElement("div");
        icon.className = "ig-icon";
        icon.textContent = "\u23F1";

        var title = document.createElement("h2");
        title.textContent = "Are you still there?";

        var line1 = document.createElement("p");
        line1.textContent = "For your security, you will be signed out soon because your banking session has been inactive.";

        var line2 = document.createElement("p");

        var before = document.createElement("span");
        before.textContent = "Signing out in ";

        countEl = document.createElement("span");
        countEl.className = "ig-count notranslate";
        countEl.setAttribute("translate", "no");
        countEl.textContent = String(cfg.warn);

        var after = document.createElement("span");
        after.textContent = " seconds";

        line2.appendChild(before);
        line2.appendChild(countEl);
        line2.appendChild(after);

        var actions = document.createElement("div");
        actions.className = "ig-actions";

        stayBtn = document.createElement("button");
        stayBtn.type = "button";
        stayBtn.className = "ig-stay";
        stayBtn.textContent = "Stay signed in";

        var outBtn = document.createElement("button");
        outBtn.type = "button";
        outBtn.className = "ig-out";
        outBtn.textContent = "Sign out";

        stayBtn.addEventListener("click", stay);

        outBtn.addEventListener("click", function () {
            leaving = true;
            store(OUT_KEY, Date.now());
            window.location.replace(cfg.logoutNow);
        });

        actions.appendChild(stayBtn);
        actions.appendChild(outBtn);

        box.appendChild(icon);
        box.appendChild(title);
        box.appendChild(line1);
        box.appendChild(line2);
        box.appendChild(actions);

        overlay.appendChild(box);
        document.body.appendChild(overlay);
    }

    function showWarning(secondsLeft) {

        if (!overlay) {
            build();
        }

        countEl.textContent = String(Math.max(0, secondsLeft));

        if (!shown) {

            shown = true;
            overlay.classList.add("show");

            try { stayBtn.focus(); } catch (e) {}
        }
    }

    function hideWarning() {

        shown = false;

        if (overlay) {
            overlay.classList.remove("show");
        }
    }

    function stay() {

        lastActivity = Date.now();

        store(ACTIVITY_KEY, lastActivity);

        hideWarning();
        ping();
    }

    /* ---------- the clock ---------- */

    function tick() {

        if (leaving) {
            return;
        }

        var idle = Date.now() - newest();

        if (idle >= timeoutMs) {
            signOut();
            return;
        }

        if (idle >= timeoutMs - warnMs) {

            showWarning(Math.ceil((timeoutMs - idle) / 1000));

        } else {

            if (shown) {
                /* Activity in another tab: no longer idle */
                hideWarning();
            }

            /* Keep the server session alive while the customer is really working */
            if (Date.now() - lastPing >= pingMs && newest() > lastPing) {
                ping();
            }
        }
    }

    setInterval(tick, 1000);

    /* After a laptop wakes up or a phone tab comes back */
    document.addEventListener("visibilitychange", function () {
        if (!document.hidden) {
            tick();
        }
    });

    window.addEventListener("pageshow", function (event) {
        if (event.persisted) {
            tick();
        }
    });

})();
</script>
JS;

            return str_replace('__IDLE_CFG__', $json, $script);
        }
    }

    ob_start(function ($buffer) use ($idleConfig) {

        if ($buffer === '' || stripos($buffer, '</body>') === false) {
            return $buffer;
        }

        /* Only normal web pages, never JSON or downloads */
        foreach (headers_list() as $headerLine) {

            if (stripos($headerLine, 'content-type:') === 0 && stripos($headerLine, 'text/html') === false) {
                return $buffer;
            }
        }

        $pos = strripos($buffer, '</body>');

        return substr($buffer, 0, $pos) . authCheckIdleMarkup($idleConfig) . substr($buffer, $pos);
    });
}