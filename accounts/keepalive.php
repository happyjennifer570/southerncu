<?php
/*
|--------------------------------------------------------------------------
| KEEP THE SESSION ALIVE
|--------------------------------------------------------------------------
| Called quietly by the idle script while the customer is working.
| auth_check.php refreshes the activity time. If the session has already
| expired it redirects to the login page instead, which the script treats
| as "signed out".
*/
define('IDLE_GUARD_OFF', true);

require_once __DIR__ . '/inc/auth_check.php';

header('Content-Type: application/json; charset=utf-8');

echo json_encode(['ok' => true]);