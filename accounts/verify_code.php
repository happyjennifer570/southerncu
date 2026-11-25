<?php
session_start();

/*
|--------------------------------------------------------------------------
| Buffer all output so that stray warnings can never break the JSON reply.
|--------------------------------------------------------------------------
*/
ob_start();

include("../inc/conn.php");
include("process/email_alert.php");
require_once __DIR__ . "/inc/alert_helper.php";
require_once __DIR__ . "/../inc/currency.php";

function verifyRespond(array $payload) {

    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

    echo json_encode($payload);
    exit();
}

class VerifyUserError extends Exception {

    public $extra;

    public function __construct($message, array $extra = []) {
        parent::__construct($message);
        $this->extra = $extra;
    }
}

/*
|--------------------------------------------------------------------------
| CODE COMPARISON
| Ignores upper/lower case and spaces, so "brk1234", "BRK1234" and
| "Brk 1234" are all treated as the same code.
|--------------------------------------------------------------------------
*/
function verifyNormalizeCode($value) {

    $value = preg_replace('/\s+/', '', trim((string) $value));

    return strtoupper((string) $value);
}

if (!isset($_SESSION['user_id'])) {
    verifyRespond([
        'status'     => 'error',
        'error_code' => 'session',
        'message'    => 'Your session has expired. Please log in again to continue.'
    ]);
}

$user_id = (int) $_SESSION['user_id'];

if (!isset($_POST['transfer_id'], $_POST['code'])) {
    verifyRespond([
        'status'     => 'error',
        'error_code' => 'bad_request',
        'message'    => 'We could not process this request. Please refresh the page and try again.'
    ]);
}

$transfer_id = (int) $_POST['transfer_id'];
$entered_code = trim((string) $_POST['code']);

$result = null;
$mailData = null;

try {

    mysqli_begin_transaction($conn);

    /*
    |----------------------------------------------------------------------
    | LOCK THE TRANSFER ROW
    | Nothing else can change this transfer until we finish.
    |----------------------------------------------------------------------
    */
    $stmt = mysqli_prepare(
        $conn,
        "SELECT * FROM transfer_requests
         WHERE id = ? AND user_id = ?
         LIMIT 1 FOR UPDATE"
    );

    mysqli_stmt_bind_param($stmt, "ii", $transfer_id, $user_id);
    mysqli_stmt_execute($stmt);

    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$row) {
        throw new VerifyUserError('We could not find this transfer.', ['error_code' => 'not_found']);
    }

    /*
    |----------------------------------------------------------------------
    | LIVE REQUIRED-CODE SETTING (always read fresh from the database)
    |----------------------------------------------------------------------
    */
    $stmt = mysqli_prepare(
        $conn,
        "SELECT * FROM transfer_codes
         WHERE user_id = ?
         ORDER BY id DESC
         LIMIT 1"
    );

    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);

    $codeRow = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    $required = isset($codeRow['required_codes'])
        ? (int) $codeRow['required_codes']
        : 4;

    $required = max(0, min(4, $required));

    /*
    |----------------------------------------------------------------------
    | ALREADY COMPLETED: never debit twice
    |----------------------------------------------------------------------
    */
    if ($row['status'] === 'successful') {

        mysqli_rollback($conn);

        verifyRespond([
            'status'      => 'success',
            'final_stage' => true,
            'stage'       => 5,
            'required'    => $required
        ]);
    }

    if ($row['status'] !== 'pending') {
        throw new VerifyUserError('This transfer is no longer active.', ['error_code' => 'inactive']);
    }

    /*
    |----------------------------------------------------------------------
    | HOW MANY CODES HAS THE CUSTOMER ALREADY ENTERED?
    | current_stage = the code they are about to enter, so
    | codes entered so far = current_stage - 1.
    |----------------------------------------------------------------------
    */
    $stage = max(1, (int) $row['current_stage']);
    $entered = $stage - 1;

    /*
    | A code is only needed while the customer has entered fewer codes than
    | the CURRENT requirement. If the admin lowered the requirement to what
    | has already been entered (or to 0), no further code is needed.
    */
    $mustEnterCode = ($required > 0 && $entered < $required);

    if ($mustEnterCode) {

        $stored = trim((string) ($codeRow['code_' . min($stage, 4)] ?? ''));

        /*
        | An empty or "0" stored code means that stage accepts any entry,
        | exactly as before.
        */
        if ($stored !== '' && $stored !== '0') {

            $matches = hash_equals(
                verifyNormalizeCode($stored),
                verifyNormalizeCode($entered_code)
            );

            if (!$matches) {

                throw new VerifyUserError(
                    'The code you entered is incorrect. Please check the code and try again.',
                    [
                        'error_code'  => 'invalid_code',
                        'code_needed' => true,
                        'stage'       => $stage,
                        'required'    => $required
                    ]
                );
            }
        }
    }

    $isFinal = (!$mustEnterCode) || ($stage >= $required);

    if ($isFinal) {

        /*
        |------------------------------------------------------------------
        | COMPLETE THE TRANSFER (once)
        |------------------------------------------------------------------
        */
        $amount = round((float) $row['amount'], 2);

        if ($amount <= 0) {
            throw new VerifyUserError('The transfer amount is not valid.', ['error_code' => 'amount']);
        }

        $stmt = mysqli_prepare(
            $conn,
            "SELECT balance, first_name, last_name, email, currency
             FROM users WHERE id = ? FOR UPDATE"
        );

        mysqli_stmt_bind_param($stmt, "i", $user_id);
        mysqli_stmt_execute($stmt);

        $customer = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if (!$customer) {
            throw new VerifyUserError('We could not verify your account.', ['error_code' => 'account']);
        }

        $balance = (float) $customer['balance'];
        $newBalance = round($balance - $amount, 2);

        if ($newBalance < 0) {
            throw new VerifyUserError(
                'Your available balance is not enough to complete this transfer.',
                ['error_code' => 'balance']
            );
        }

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE users SET balance = balance - ?
             WHERE id = ? AND balance >= ?"
        );

        mysqli_stmt_bind_param($stmt, "did", $amount, $user_id, $amount);
        mysqli_stmt_execute($stmt);

        if (mysqli_stmt_affected_rows($stmt) !== 1) {
            mysqli_stmt_close($stmt);
            throw new VerifyUserError(
                'Your available balance is not enough to complete this transfer.',
                ['error_code' => 'balance']
            );
        }

        mysqli_stmt_close($stmt);

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE transfer_requests
             SET status = 'successful', progress = 100, current_stage = 5
             WHERE id = ? AND user_id = ? AND status = 'pending'"
        );

        mysqli_stmt_bind_param($stmt, "ii", $transfer_id, $user_id);
        mysqli_stmt_execute($stmt);

        if (mysqli_stmt_affected_rows($stmt) !== 1) {
            mysqli_stmt_close($stmt);
            throw new VerifyUserError('This transfer is no longer active.', ['error_code' => 'inactive']);
        }

        mysqli_stmt_close($stmt);

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE transactions SET status = 'completed'
             WHERE transfer_id = ? AND user_id = ?"
        );

        mysqli_stmt_bind_param($stmt, "ii", $transfer_id, $user_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        mysqli_commit($conn);

        $mailData = [
            'email'       => $customer['email'],
            'name'        => trim($customer['first_name'] . ' ' . $customer['last_name']),
            'amount'      => $amount,
            'beneficiary' => $row['account_name'],
            'account'     => $row['account_number'],
            'balance'     => $newBalance,
            'reference'   => 'BRK' . date('YmdHis') . $transfer_id,
            'currency'    => (string) ($customer['currency'] ?? ''),  
        ];

        $result = [
            'status'      => 'success',
            'final_stage' => true,
            'stage'       => 5,
            'required'    => $required
        ];

    } else {

        /*
        |------------------------------------------------------------------
        | MOVE TO THE NEXT CODE
        |------------------------------------------------------------------
        */
        $nextStage = $stage + 1;

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE transfer_requests SET current_stage = ?
             WHERE id = ? AND user_id = ? AND status = 'pending'"
        );

        mysqli_stmt_bind_param($stmt, "iii", $nextStage, $transfer_id, $user_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        /* $stage is always 1 to 4 here, so this column name is safe */
        $codeField = 'code_' . min($stage, 4);

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE transfer_codes
             SET $codeField = CONCAT('BRK', FLOOR(RAND()*9000+1000))
             WHERE user_id = ?"
        );

        mysqli_stmt_bind_param($stmt, "i", $user_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        mysqli_commit($conn);

        $result = [
            'status'      => 'success',
            'final_stage' => false,
            'stage'       => $nextStage,
            'required'    => $required
        ];
    }

} catch (VerifyUserError $e) {

    try {
        mysqli_rollback($conn);
    } catch (Throwable $ignored) {
    }

    verifyRespond(array_merge(
        ['status' => 'error', 'message' => $e->getMessage()],
        $e->extra
    ));

} catch (Throwable $e) {

    try {
        mysqli_rollback($conn);
    } catch (Throwable $ignored) {
    }

    verifyRespond([
        'status'     => 'error',
        'error_code' => 'server',
        'message'    => 'We were unable to process your transfer right now. Please try again in a moment.'
    ]);
}

/*
|--------------------------------------------------------------------------
| SUCCESS EMAIL
| Sent after the transfer is saved. A mail problem can never undo a
| completed transfer or break the reply to the page.
|--------------------------------------------------------------------------
*/
if ($mailData && alertAllowed($conn, $user_id, 'transfer_alert')) {

    try {

        $safeName = htmlspecialchars($mailData['name'], ENT_QUOTES, 'UTF-8');
        $safeBeneficiary = htmlspecialchars((string) $mailData['beneficiary'], ENT_QUOTES, 'UTF-8');
        $safeAccount = htmlspecialchars((string) $mailData['account'], ENT_QUOTES, 'UTF-8');

        $body = "
        Dear {$safeName},<br><br>

        Your transfer has been completed successfully.<br><br>

        <b>Amount:</b> " . currencyHtmlText($mailData['amount'], $mailData['currency']) . "<br>
        <b>Beneficiary:</b> {$safeBeneficiary}<br>
        <b>Account Number:</b> {$safeAccount}<br>
        <b>Transaction Reference:</b> " . $mailData['reference'] . "<br>
        <b>Available Balance:</b> " . currencyHtmlText($mailData['balance'], $mailData['currency']) . "<br>
        <b>Date:</b> " . date('Y-m-d H:i:s') . "<br><br>

        Thank you for banking with Southern Wells Credit Union.
        ";

        sendBankMail(
            $mailData['email'],
            "Successful Transfer Alert",
            "Transfer Successful",
            $body
        );

    } catch (Throwable $e) {
        // Ignore mail errors: the transfer itself is already complete.
    }
}

verifyRespond($result);