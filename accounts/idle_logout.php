<?php
/*
|--------------------------------------------------------------------------
| SIGN OUT AFTER INACTIVITY
|--------------------------------------------------------------------------
| The idle script sends the browser here when the time runs out.
| auth_check.php clears the session and opens the login page with the
| "You were logged out" notice.
*/
define('IDLE_GUARD_OFF', true);
define('IDLE_FORCE_LOGOUT', true);

require_once __DIR__ . '/inc/auth_check.php';