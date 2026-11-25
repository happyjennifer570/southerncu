<?php
/*
|--------------------------------------------------------------------------
| ALERT PREFERENCE CHECK
|--------------------------------------------------------------------------
| alertAllowed($conn, $user_id, 'transfer_alert') returns true when the
| customer wants that alert AND has email alerts switched on.
| If they have no saved settings yet, alerts stay on.
*/
if (!function_exists('alertAllowed')) {

    function alertAllowed($conn, $user_id, $field) {

        $allowed = ['email_alert', 'login_alert', 'transfer_alert', 'debit_alert', 'credit_alert'];

        if (!in_array($field, $allowed, true)) {
            return true;
        }

        try {

            $stmt = $conn->prepare("SELECT * FROM user_alert_settings WHERE user_id = ? LIMIT 1");

            if (!$stmt) {
                return true;
            }

            $stmt->bind_param("i", $user_id);
            $stmt->execute();

            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$row) {
                return true;
            }

            if (isset($row['email_alert']) && (int)$row['email_alert'] !== 1) {
                return false;
            }

            return !isset($row[$field]) || (int)$row[$field] === 1;

        } catch (Throwable $e) {

            return true;
        }
    }
}