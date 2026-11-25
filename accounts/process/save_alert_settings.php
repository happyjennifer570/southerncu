<?php
session_start();

header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');

if (empty($_SESSION['user_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(403);
    echo "error";
    exit();
}

include("../../inc/conn.php");

$user_id = (int) $_SESSION['user_id'];

$field = (string)($_POST['field'] ?? '');
$value = ((int)($_POST['value'] ?? 0) === 1) ? 1 : 0;

/* ALLOWED FIELDS */
$allowed = [
    'email_alert',
    'login_alert',
    'transfer_alert',
    'debit_alert',
    'credit_alert'
];

if (!in_array($field, $allowed, true)) {
    echo "error";
    exit();
}

try {

    /* Does this customer already have a settings row? */
    $stmt = $conn->prepare("SELECT id FROM user_alert_settings WHERE user_id = ? LIMIT 1");

    if (!$stmt) {
        echo "error";
        exit();
    }

    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    $exists = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($exists) {

        /* $field is one of the allowed names above, so it is safe here */
        $stmt = $conn->prepare("UPDATE user_alert_settings SET `$field` = ? WHERE user_id = ?");

        if (!$stmt) {
            echo "error";
            exit();
        }

        $stmt->bind_param("ii", $value, $user_id);
        $ok = $stmt->execute();
        $stmt->close();

    } else {

        $v = [
            'email_alert'    => 1,
            'sms_alert'      => 0,
            'login_alert'    => 1,
            'transfer_alert' => 1,
            'debit_alert'    => 1,
            'credit_alert'   => 1
        ];

        $v[$field] = $value;

        $stmt = $conn->prepare("
            INSERT INTO user_alert_settings
                (user_id, email_alert, sms_alert, login_alert, transfer_alert, debit_alert, credit_alert)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");

        if (!$stmt) {
            echo "error";
            exit();
        }

        $stmt->bind_param(
            "iiiiiii",
            $user_id,
            $v['email_alert'],
            $v['sms_alert'],
            $v['login_alert'],
            $v['transfer_alert'],
            $v['debit_alert'],
            $v['credit_alert']
        );

        $ok = $stmt->execute();
        $stmt->close();
    }

    echo $ok ? "success" : "error";

} catch (Throwable $e) {

    echo "error";
}