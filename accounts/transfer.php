<?php
session_start();

/*
|--------------------------------------------------------------------------
| AUTHENTICATION
|--------------------------------------------------------------------------
| Protect this page using the shared authentication check.
| This also applies the existing inactivity timeout.
*/
require_once __DIR__ . "/inc/auth_check.php";
require_once __DIR__ . "/../inc/conn.php";

$user_id = (int) $_SESSION['user_id'];

$error_message = "";

/*
|--------------------------------------------------------------------------
| GET USER INFORMATION
|--------------------------------------------------------------------------
*/
$stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$userQuery = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($userQuery);
mysqli_stmt_close($stmt);

if (!$user) {
    session_destroy();
    header("Location: ../login.php");
    exit();
}

$balance = (float) $user['balance'];
require_once __DIR__ . "/../inc/currency.php";
$currencyPrefixText = currencyPrefix($user['currency'] ?? '');

/*
|--------------------------------------------------------------------------
| CHECK WHETHER TRANSFERS ARE BLOCKED
|--------------------------------------------------------------------------
*/
$stmt = mysqli_prepare(
    $conn,
    "SELECT block_reason FROM block_transfer
     WHERE user_id = ? AND transfer_block = 1 LIMIT 1"
);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$blockQuery = mysqli_stmt_get_result($stmt);
$blocked = mysqli_fetch_assoc($blockQuery);
mysqli_stmt_close($stmt);

/*
|--------------------------------------------------------------------------
| REDIRECT IF ANOTHER TRANSFER IS PENDING
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    $stmt = mysqli_prepare(
        $conn,
        "SELECT id, status, current_stage
         FROM transfer_requests
         WHERE user_id = ?
         ORDER BY id DESC LIMIT 1"
    );

    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $latest_transfer = mysqli_stmt_get_result($stmt);
    $pending = mysqli_fetch_assoc($latest_transfer);
    mysqli_stmt_close($stmt);

    if (
        $pending &&
        $pending['status'] === 'pending' &&
        (int)$pending['current_stage'] >= 1 &&
        (int)$pending['current_stage'] <= 4
    ) {
        header("Location: transfer_status.php?id=" . (int)$pending['id']);
        exit();
    }
}

/*
|--------------------------------------------------------------------------
| PROCESS TRANSFER
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['type'])) {

    if ($blocked) {
        $error_message = "Transfers are currently unavailable on your account.";
    } else {

        $type = trim($_POST['type']);

        $allowed_types = ['brinks', 'other', 'international'];

        if (!in_array($type, $allowed_types, true)) {
            $error_message = "Invalid transfer type.";
        } else {

            $amount = isset($_POST['amount']) ? (float)$_POST['amount'] : 0;
            $remark = trim($_POST['remark'] ?? '');
            $account_number = trim($_POST['account_number'] ?? '');
            $account_name = trim($_POST['account_name'] ?? '');
            $bank_name = trim($_POST['bank_name'] ?? '');
            $country = trim($_POST['country'] ?? '');
            $swift_code = trim($_POST['swift'] ?? '');
            $bank_address = trim($_POST['bank_address'] ?? '');

            if ($type === 'brinks') {
                $bank_name = 'Southern Wells Bank';
            }

            if (
                $amount <= 0 ||
                $account_number === '' ||
                $account_name === '' ||
                $remark === '' ||
                $bank_name === ''
            ) {
                $error_message = "Please complete all required transfer details.";
            }

            if ($type === 'international') {
                if (
                    $country === '' ||
                    $swift_code === '' ||
                    $bank_address === ''
                ) {
                    $error_message = "Please complete all international bank details.";
                }
            }

            if ($error_message === '') {

                mysqli_begin_transaction($conn);

                try {

                    /*
                    |--------------------------------------------------------------------------
                    | LOCK USER ACCOUNT
                    |--------------------------------------------------------------------------
                    */
                    $stmt = mysqli_prepare(
                        $conn,
                        "SELECT balance FROM users WHERE id = ? FOR UPDATE"
                    );

                    mysqli_stmt_bind_param($stmt, "i", $user_id);
                    mysqli_stmt_execute($stmt);
                    $lockedUser = mysqli_stmt_get_result($stmt);
                    $lockedUserData = mysqli_fetch_assoc($lockedUser);
                    mysqli_stmt_close($stmt);

                    if (!$lockedUserData) {
                        throw new Exception("Unable to verify your account.");
                    }

                    $current_balance = (float)$lockedUserData['balance'];

                    if ($amount <= 0) {
                        throw new Exception("Please enter a valid transfer amount.");
                    }

                    if ($amount > $current_balance) {
                        throw new Exception("Insufficient balance.");
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | RECHECK TRANSFER BLOCK WHILE PROCESSING
                    |--------------------------------------------------------------------------
                    */
                    $stmt = mysqli_prepare(
                        $conn,
                        "SELECT id FROM block_transfer
                         WHERE user_id = ? AND transfer_block = 1 LIMIT 1"
                    );

                    mysqli_stmt_bind_param($stmt, "i", $user_id);
                    mysqli_stmt_execute($stmt);
                    $blockCheck = mysqli_stmt_get_result($stmt);
                    $isBlockedNow = mysqli_fetch_assoc($blockCheck);
                    mysqli_stmt_close($stmt);

                    if ($isBlockedNow) {
                        throw new Exception("Transfers are currently blocked on your account.");
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | INSERT TRANSFER REQUEST
                    |--------------------------------------------------------------------------
                    | Do not deduct the balance here.
                    | verify_code.php is responsible for completing the transfer.
                    */
                    $stmt = mysqli_prepare(
                        $conn,
                        "INSERT INTO transfer_requests
                        (
                            user_id,
                            transfer_type,
                            bank_name,
                            account_name,
                            account_number,
                            country,
                            swift_code,
                            bank_address,
                            amount,
                            remark,
                            progress,
                            status,
                            current_stage,
                            created_at
                        )
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 'pending', 1, NOW())"
                    );

                    mysqli_stmt_bind_param(
                        $stmt,
                        "isssssssds",
                        $user_id,
                        $type,
                        $bank_name,
                        $account_name,
                        $account_number,
                        $country,
                        $swift_code,
                        $bank_address,
                        $amount,
                        $remark
                    );

                    if (!mysqli_stmt_execute($stmt)) {
                        throw new Exception("Unable to create transfer request.");
                    }

                    $transfer_id = mysqli_insert_id($conn);
                    mysqli_stmt_close($stmt);

                    /*
                    |--------------------------------------------------------------------------
                    | LOG PENDING TRANSACTION
                    |--------------------------------------------------------------------------
                    */
                    $description = "Transfer to " . $account_name;

                    $stmt = mysqli_prepare(
                        $conn,
                        "INSERT INTO transactions
                        (
                            user_id,
                            transfer_id,
                            transaction_type,
                            amount,
                            description,
                            status,
                            created_at
                        )
                        VALUES (?, ?, 'debit', ?, ?, 'pending', NOW())"
                    );

                    mysqli_stmt_bind_param(
                        $stmt,
                        "iids",
                        $user_id,
                        $transfer_id,
                        $amount,
                        $description
                    );

                    if (!mysqli_stmt_execute($stmt)) {
                        throw new Exception("Unable to record transaction.");
                    }

                    mysqli_stmt_close($stmt);

                    /*
                    |--------------------------------------------------------------------------
                    | GENERATE TRANSFER CODES
                    |--------------------------------------------------------------------------
                    | These codes are stored for the existing verification workflow.
                    | They are not displayed on this page.
                    */
                    $code1 = "BRK" . random_int(1000, 9999);
                    $code2 = "BRK" . random_int(1000, 9999);
                    $code3 = "BRK" . random_int(1000, 9999);
                    $code4 = "BRK" . random_int(1000, 9999);

                    $stmt = mysqli_prepare(
                        $conn,
                        "SELECT id FROM transfer_codes
                         WHERE user_id = ? LIMIT 1"
                    );

                    mysqli_stmt_bind_param($stmt, "i", $user_id);
                    mysqli_stmt_execute($stmt);
                    $existingCodes = mysqli_stmt_get_result($stmt);
                    $codeRecord = mysqli_fetch_assoc($existingCodes);
                    mysqli_stmt_close($stmt);

                    if ($codeRecord) {

                        $stmt = mysqli_prepare(
                            $conn,
                            "UPDATE transfer_codes SET
                                code_1 = ?,
                                code_2 = ?,
                                code_3 = ?,
                                code_4 = ?,
                                used_1 = 0,
                                used_2 = 0,
                                used_3 = 0,
                                used_4 = 0,
                                updated_at = NOW()
                             WHERE user_id = ?"
                        );

                        mysqli_stmt_bind_param(
                            $stmt,
                            "ssssi",
                            $code1,
                            $code2,
                            $code3,
                            $code4,
                            $user_id
                        );

                    } else {

                        $stmt = mysqli_prepare(
                            $conn,
                            "INSERT INTO transfer_codes
                            (
                                user_id,
                                code_1,
                                code_2,
                                code_3,
                                code_4,
                                used_1,
                                used_2,
                                used_3,
                                used_4,
                                updated_at
                            )
                            VALUES (?, ?, ?, ?, ?, 0, 0, 0, 0, NOW())"
                        );

                        mysqli_stmt_bind_param(
                            $stmt,
                            "issss",
                            $user_id,
                            $code1,
                            $code2,
                            $code3,
                            $code4
                        );
                    }

                    if (!mysqli_stmt_execute($stmt)) {
                        throw new Exception("Unable to prepare transfer verification.");
                    }

                    mysqli_stmt_close($stmt);

                    /*
                    |--------------------------------------------------------------------------
                    | COMMIT
                    |--------------------------------------------------------------------------
                    */
                    mysqli_commit($conn);

                    header("Location: transfer_status.php?id=" . $transfer_id);
                    exit();

                } catch (Throwable $e) {

                    mysqli_rollback($conn);

                    $error_message = $e->getMessage();
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Transfer | Southern Wells Credit Union</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<style>

/* =========================================================
   MAIN LAYOUT
========================================================= */

.main {
    margin-top: 10px;
    margin-left: 240px;
    padding: 25px 40px;
    transition: .3s;
    max-width: calc(100% - 240px);
    width: 100%;
    box-sizing: border-box;
}

.sidebar.collapsed ~ .main {
    margin-left: 0 !important;
    max-width: 100% !important;
}

/* =========================================================
   TRANSFER CONTAINER
========================================================= */

.transfer-wrapper {
    max-width: 900px;
    width: 100%;
    margin: 20px auto;
    background: #ffffff;
    padding: 35px;
    border-radius: 12px;
    box-shadow: 0 6px 18px rgba(0,0,0,.08);
}

/* No red line across the container */

.transfer-wrapper .title {
    color: #1f4e79;
    font-weight: 700;
    letter-spacing: .3px;
}

/* =========================================================
   TRANSFER TABS
   Only the selected tab receives its distinctive color.
========================================================= */

.transfer-tabs {
    gap: 10px;
}

.transfer-tabs .nav-link {
    font-weight: 600;
    border-radius: 10px;
    padding: 11px 20px;
    margin: 0;
    border: 1px solid #dce3ea !important;
    background: #f5f7fa !important;
    color: #495057 !important;
    transition: .2s;
}

/* Unselected tabs stay neutral on hover */

.transfer-tabs .nav-link:not(.active):hover {
    background: #edf1f5 !important;
    color: #343a40 !important;
}

/* Selected Finnet tab */

.transfer-tabs .finnet-tab.active {
    background: #1f4e79 !important;
    color: #ffffff !important;
    border-color: #1f4e79 !important;
}

/* Selected Other Bank tab */

.transfer-tabs .other-tab.active {
    background: #198754 !important;
    color: #ffffff !important;
    border-color: #198754 !important;
}

/* Selected International tab */

.transfer-tabs .international-tab.active {
    background: #d9534f !important;
    color: #ffffff !important;
    border-color: #d9534f !important;
}

/* =========================================================
   FORM FIELDS
========================================================= */

.transfer-wrapper .form-control {
    border-radius: 10px;
    padding: 12px;
    border: 1px solid #dce3ea;
    box-shadow: none;
    min-height: 46px;
}

.transfer-wrapper .form-control:focus {
    border-color: #1f4e79;
    box-shadow: 0 0 0 .12rem rgba(31,78,121,.12);
}

.transfer-wrapper textarea.form-control {
    min-height: 100px;
}

/* =========================================================
   CONFIRM BUTTON
========================================================= */

.transfer-wrapper button.btn-main,
#blockedModal button.btn-main {
    display: block;
    width: 100%;
    background: #1f4e79 !important;
    color: #ffffff !important;
    border: none !important;
    padding: 12px;
    font-weight: 600;
    border-radius: 10px;
    transition: .3s;
}

.transfer-wrapper button.btn-main:hover,
#blockedModal button.btn-main:hover {
    background: #173b5c !important;
    color: #ffffff !important;
}

/* =========================================================
   MODALS
========================================================= */

.modal-content {
    border-radius: 12px;
    overflow: hidden;
    border: none;
    box-shadow: 0 8px 24px rgba(0,0,0,.12);
}

.modal-body {
    background: #ffffff;
}

.modal-body h4 {
    color: #1f4e79;
    font-weight: 700;
}

#modalDetails {
    background: #f8f9fb;
    padding: 18px;
    border-radius: 10px;
    margin-top: 15px;
    border-left: 4px solid #1f4e79;
    overflow-wrap: anywhere;
}

#modalDetails p {
    margin-bottom: 10px;
    font-size: 15px;
}

.modal .btn-success {
    background: #1abc9c;
    border: none;
    border-radius: 10px;
    font-weight: 600;
}

.modal .btn-light {
    border-radius: 10px;
    font-weight: 600;
}

/* =========================================================
   VALIDATION
========================================================= */

.is-invalid {
    border-color: #dc3545 !important;
}

.error-msg {
    color: #dc3545;
    font-size: .875rem;
    display: none;
    margin-top: 5px;
}

/* =========================================================
   BLOCKED TRANSFER MODAL
========================================================= */

#blockedModal .modal-dialog {
    max-width: 390px;
    margin: auto;
}

#blockedModal .modal-content {
    border: none;
    border-radius: 20px;
    padding: 30px 24px;
    box-shadow: 0 20px 45px rgba(0,0,0,.14);
    animation: fadeDrop .35s ease;
    background: #ffffff;
}

#blockedModal h4 {
    font-size: 23px;
    font-weight: 700;
    color: #1f4e79;
    margin-bottom: 14px;
}

#blockedModal .blocked-message {
    color: #5f6b7a;
    font-size: 15px;
    line-height: 1.7;
    margin-bottom: 14px;
}

#blockedModal .reason-box {
    background: #f8f9fa;
    border-radius: 14px;
    padding: 14px;
    font-size: 14px;
    color: #495057;
    margin-bottom: 22px;
    border: 1px solid #edf1f5;
}

#blockedModal .btn-main {
    border-radius: 12px;
    padding: 11px;
    font-weight: 600;
}

/* =========================================================
   ANIMATIONS
========================================================= */

@keyframes fadeDrop {
    from {
        opacity: 0;
        transform: translateY(-15px);
    }

    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.tab-pane {
    animation: fadeIn .3s ease;
}

@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(8px);
    }

    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* =========================================================
   TABLET
========================================================= */

@media (max-width: 992px) {
    .main {
        margin-left: 0;
        padding: 15px;
        max-width: 100%;
    }
}

/* =========================================================
   MOBILE
========================================================= */

@media (max-width: 576px) {

    .main {
        padding: 8px 5px;
        margin-top: 5px;
    }

    .transfer-wrapper {
        padding: 17px 14px;
        margin: 10px auto;
        border-radius: 12px;
    }

    .transfer-wrapper .title {
        font-size: 22px;
        margin-bottom: 22px !important;
    }

    .transfer-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 7px;
    }

    .transfer-tabs .nav-item {
        flex: 1 1 30%;
        min-width: 0;
    }

    .transfer-tabs .nav-link {
        width: 100%;
        padding: 10px 5px;
        font-size: 12px;
        white-space: normal;
    }

    .transfer-wrapper .btn-main {
        font-size: 14px;
        padding: 12px;
    }

    #modalDetails {
        padding: 13px;
    }

    #modalDetails p {
        font-size: 14px;
    }
}

@media (max-width: 480px) {
    #blockedModal .modal-dialog {
        max-width: 92%;
    }
}

/* =========================================================
   MOBILE NAVIGATION CLEARANCE
   Prevent bottom navigation from covering page content
========================================================= */

@media (max-width: 768px) {

    body {
        padding-bottom: 75px !important;
    }

    .main {
        padding-bottom: 20px !important;
    }

    .transfer-wrapper {
        margin-bottom: 15px !important;
    }

}+

</style>
</head>

<body>

<?php include("inc/header.php"); ?>
<?php include("inc/sidebar.php"); ?>

<!-- =====================================================
     MAIN CONTENT
===================================================== -->

<div class="main" id="main">

<div class="transfer-wrapper">

<h3 class="title text-center mb-4">Transfer Money</h3>

<?php if ($error_message !== '') { ?>
    <div class="alert alert-danger" role="alert">
        <?php echo htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8'); ?>
    </div>
<?php } ?>

<!-- =====================================================
     TRANSFER TABS
===================================================== -->

<ul class="nav nav-pills transfer-tabs mb-4 justify-content-center">

    <li class="nav-item">
        <button
            class="nav-link finnet-tab active"
            data-bs-toggle="pill"
            data-bs-target="#brinks"
            type="button">
            Southern Credit Union
        </button>
    </li>

    <li class="nav-item">
        <button
            class="nav-link other-tab"
            data-bs-toggle="pill"
            data-bs-target="#other"
            type="button">
            Other Bank
        </button>
    </li>

    <li class="nav-item">
        <button
            class="nav-link international-tab"
            data-bs-toggle="pill"
            data-bs-target="#international"
            type="button">
            International
        </button>
    </li>

</ul>

<div class="tab-content">

<!-- =====================================================
     FINNET BANK
===================================================== -->

<div class="tab-pane fade show active" id="brinks">

<form method="POST" id="brinksForm">

<input type="hidden" name="type" value="brinks">

<div class="mb-3">
    <input
        type="text"
        name="account_number"
        id="b_acc"
        class="form-control"
        placeholder="Recipient Account Number"
        required>
    <div class="error-msg" id="b_acc_error">Account number is required</div>
</div>

<div class="mb-3">
    <input
        type="text"
        name="account_name"
        id="b_name"
        class="form-control"
        placeholder="Account Name"
        required>
    <div class="error-msg" id="b_name_error">Account name is required</div>
</div>

<input
    type="text"
    name="bank_name"
    class="form-control mb-3"
    value="Southern Credit Union"
    readonly>

<div class="mb-3">
    <input
        type="number"
        name="amount"
        id="b_amount"
        class="form-control"
        placeholder="Amount"
        min="0.01"
        step="0.01"
        oninput="checkAmount(this,'b_amount_error')"
        required>
    <div class="error-msg" id="b_amount_error">Enter a valid amount within your available balance</div>
</div>

<div class="mb-3">
    <textarea
        name="remark"
        id="b_remark"
        class="form-control"
        placeholder="Reason / Remark"
        required></textarea>
    <div class="error-msg" id="b_remark_error">Remark is required</div>
</div>

<button
    type="button"
    class="btn btn-main w-100"
    onclick="showBrinksModal()">
    Confirm Transfer
</button>

</form>
</div>

<!-- =====================================================
     OTHER BANK
===================================================== -->

<div class="tab-pane fade" id="other">

<form method="POST" id="otherForm">

<input type="hidden" name="type" value="other">

<div class="mb-3">
<select name="bank_name" id="obank" class="form-control" required>
<option value="">Select Bank</option>
<option>Ally Bank</option>
<option>American Express Bank</option>
<option>Associated Bank</option>
<option>Axos Bank</option>
<option>Bank of America</option>
<option>BMO Bank</option>
<option>BNY Mellon</option>
<option>Capital One</option>
<option>Charles Schwab Bank</option>
<option>Chase Bank</option>
<option>CIT Bank</option>
<option>Citibank</option>
<option>Citizens Bank</option>
<option>Comerica Bank</option>
<option>Discover Bank</option>
<option>Fifth Third Bank</option>
<option>First Citizens Bank</option>
<option>First Horizon Bank</option>
<option>Frost Bank</option>
<option>Goldman Sachs Bank</option>
<option>Hancock Whitney Bank</option>
<option>HSBC</option>
<option>Huntington Bank</option>
<option>KeyBank</option>
<option>M&T Bank</option>
<option>Marcus by Goldman Sachs</option>
<option>Morgan Stanley Bank</option>
<option>Navy Federal Credit Union</option>
<option>Northern Trust Bank</option>
<option>Old National Bank</option>
<option>PNC Bank</option>
<option>Regions Bank</option>
<option>Santander Bank</option>
<option>Silicon Valley Bank</option>
<option>State Street Bank</option>
<option>Synovus Bank</option>
<option>TD Bank</option>
<option>Truist Bank</option>
<option>U.S. Bank</option>
<option>Union Bank</option>
<option>United Community Bank</option>
<option>Valley National Bank</option>
<option>Webster Bank</option>
<option>Wells Fargo</option>
<option>Western Alliance Bank</option>
<option>Zions Bank</option>
</select>
<div class="error-msg" id="obank_error">Please select a bank</div>
</div>

<div class="mb-3">
    <input
        type="text"
        name="account_number"
        id="o_acc"
        class="form-control"
        placeholder="Account Number"
        required>
    <div class="error-msg" id="o_acc_error">Account number is required</div>
</div>

<div class="mb-3">
    <input
        type="text"
        name="account_name"
        id="o_name"
        class="form-control"
        placeholder="Account Name"
        required>
    <div class="error-msg" id="o_name_error">Account name is required</div>
</div>

<div class="mb-3">
    <input
        type="number"
        name="amount"
        id="o_amount"
        class="form-control"
        placeholder="Amount"
        min="0.01"
        step="0.01"
        oninput="checkAmount(this,'o_amount_error')"
        required>
    <div class="error-msg" id="o_amount_error">Enter a valid amount within your available balance</div>
</div>

<div class="mb-3">
    <textarea
        name="remark"
        id="o_remark"
        class="form-control"
        placeholder="Reason / Remark"
        required></textarea>
    <div class="error-msg" id="o_remark_error">Remark is required</div>
</div>

<button
    type="button"
    class="btn btn-main w-100"
    onclick="showOtherModal()">
    Confirm Transfer
</button>

</form>
</div>

<!-- =====================================================
     INTERNATIONAL
===================================================== -->

<div class="tab-pane fade" id="international">

<form method="POST" id="intForm">

<input type="hidden" name="type" value="international">

<div class="mb-3">
<select name="country" id="country" class="form-control" required>
<option value="">Select Country</option>
<?php
$countries = [
"Afghanistan","Albania","Algeria","American Samoa","Andorra","Angola",
"Anguilla","Antarctica","Antigua and Barbuda","Argentina","Armenia","Aruba",
"Australia","Austria","Azerbaijan","Bahamas","Bahrain","Bangladesh","Barbados",
"Belarus","Belgium","Belize","Benin","Bermuda","Bhutan","Bolivia",
"Bosnia and Herzegowina","Botswana","Bouvet Island","Brazil",
"British Indian Ocean Territory","Brunei Darussalam","Bulgaria",
"Burkina Faso","Burundi","Cambodia","Cameroon","Canada","Cape Verde",
"Cayman Islands","Central African Republic","Chad","Chile","China",
"Christmas Island","Cocos (Keeling) Islands","Colombia","Comoros","Congo",
"Congo, the Democratic Republic of the","Cook Islands","Costa Rica",
"Cote d'Ivoire","Croatia","Cuba","Cyprus","Czech Republic","Denmark",
"Djibouti","Dominica","Dominican Republic","East Timor","Ecuador","Egypt",
"El Salvador","Equatorial Guinea","Eritrea","Estonia","Ethiopia",
"Falkland Islands","Faroe Islands","Fiji","Finland","France",
"France, Metropolitan","French Guiana","French Polynesia",
"French Southern Territories","Gabon","Gambia","Georgia","Germany","Ghana",
"Gibraltar","Greece","Greenland","Grenada","Guadeloupe","Guam","Guatemala",
"Guinea","Guinea-Bissau","Guyana","Haiti","Heard and Mc Donald Islands",
"Holy See (Vatican City State)","Honduras","Hong Kong","Hungary","Iceland",
"India","Indonesia","Iran (Islamic Republic of)","Iraq","Ireland","Israel",
"Italy","Jamaica","Japan","Jordan","Kazakhstan","Kenya","Kiribati",
"Korea, Democratic People's Republic of","Korea, Republic of","Kuwait",
"Kyrgyzstan","Lao People's Democratic Republic","Latvia","Lebanon","Lesotho",
"Liberia","Libyan Arab Jamahiriya","Liechtenstein","Lithuania","Luxembourg",
"Macau","Macedonia, The Former Yugoslav Republic of","Madagascar","Malawi",
"Malaysia","Maldives","Mali","Malta","Marshall Islands","Martinique",
"Mauritania","Mauritius","Mayotte","Mexico","Micronesia, Federated States of",
"Moldova, Republic of","Monaco","Mongolia","Montserrat","Morocco","Mozambique",
"Myanmar","Namibia","Nauru","Nepal","Netherlands","Netherlands Antilles",
"New Caledonia","New Zealand","Nicaragua","Niger","Nigeria","Niue",
"Norfolk Island","Northern Mariana Islands","Norway","Oman","Pakistan","Palau",
"Panama","Papua New Guinea","Paraguay","Peru","Philippines","Pitcairn",
"Poland","Portugal","Puerto Rico","Qatar","Reunion","Romania",
"Russian Federation","Rwanda","Saint Kitts and Nevis","Saint LUCIA",
"Saint Vincent and the Grenadines","Samoa","San Marino",
"Sao Tome and Principe","Saudi Arabia","Senegal","Seychelles","Sierra Leone",
"Singapore","Slovakia (Slovak Republic)","Slovenia","Solomon Islands",
"Somalia","South Africa",
"South Georgia and the South Sandwich Islands","Spain","Sri Lanka",
"St. Helena","St. Pierre and Miquelon","Sudan","Suriname",
"Svalbard and Jan Mayen Islands","Swaziland","Sweden","Switzerland",
"Syrian Arab Republic","Taiwan, Province of China","Tajikistan",
"Tanzania, United Republic of","Thailand","Togo","Tokelau","Tonga",
"Trinidad and Tobago","Tunisia","Turkey","Turkmenistan",
"Turks and Caicos Islands","Tuvalu","Uganda","Ukraine",
"United Arab Emirates","United Kingdom","United States",
"United States Minor Outlying Islands","Uruguay","Uzbekistan","Vanuatu",
"Venezuela","Viet Nam","Virgin Islands (British)","Virgin Islands (U.S.)",
"Wallis and Futuna Islands","Western Sahara","Yemen","Yugoslavia","Zambia",
"Zimbabwe"
];

foreach ($countries as $countryName) {
    $selected = ($countryName === "United States") ? "selected" : "";

    echo '<option value="' .
        htmlspecialchars($countryName, ENT_QUOTES, 'UTF-8') .
        '" ' . $selected . '>' .
        htmlspecialchars($countryName, ENT_QUOTES, 'UTF-8') .
        '</option>';
}
?>
</select>
<div class="error-msg" id="country_error">Please select a country</div>
</div>

<div class="mb-3">
    <input
        type="text"
        name="bank_name"
        id="i_bank"
        class="form-control"
        placeholder="Receiver Bank Name"
        required>
    <div class="error-msg" id="i_bank_error">Bank name is required</div>
</div>

<div class="mb-3">
    <input
        type="text"
        name="swift"
        id="swift"
        class="form-control"
        placeholder="BIC / SWIFT Code"
        required>
    <div class="error-msg" id="swift_error">SWIFT code is required</div>
</div>

<div class="mb-3">
    <input
        type="text"
        name="account_name"
        id="beneficiary"
        class="form-control"
        placeholder="Beneficiary Name"
        required>
    <div class="error-msg" id="beneficiary_error">Beneficiary name is required</div>
</div>

<div class="mb-3">
    <input
        type="text"
        name="account_number"
        id="iban"
        class="form-control"
        placeholder="Account Number / IBAN"
        required>
    <div class="error-msg" id="iban_error">Account number is required</div>
</div>

<div class="mb-3">
    <input
        type="text"
        name="bank_address"
        id="bank_address"
        class="form-control"
        placeholder="Bank Address"
        required>
    <div class="error-msg" id="bank_address_error">Bank address is required</div>
</div>

<div class="mb-3">
    <input
        type="number"
        name="amount"
        id="i_amount"
        class="form-control"
        placeholder="Amount"
        min="0.01"
        step="0.01"
        oninput="checkAmount(this,'i_amount_error')"
        required>
    <div class="error-msg" id="i_amount_error">Enter a valid amount within your available balance</div>
</div>

<div class="mb-3">
    <textarea
        name="remark"
        id="i_remark"
        class="form-control"
        placeholder="Reason / Remark"
        required></textarea>
    <div class="error-msg" id="i_remark_error">Remark is required</div>
</div>

<button
    type="button"
    class="btn btn-main w-100"
    onclick="showIntModal()">
    Confirm Transfer
</button>

</form>
</div>

</div>
</div>
</div>

<!-- =====================================================
     BLOCKED TRANSFER MODAL
===================================================== -->

<div class="modal fade" id="blockedModal" tabindex="-1">

<div class="modal-dialog modal-dialog-centered">

<div class="modal-content text-center">

<h4>Transfers Blocked</h4>

<p class="blocked-message">
Your transfers are currently unavailable on this account.
</p>

<?php if ($blocked) { ?>
<div class="reason-box">
<strong>Reason:</strong>
<?php
echo htmlspecialchars(
    $blocked['block_reason'] ?? 'Please contact support.',
    ENT_QUOTES,
    'UTF-8'
);
?>
</div>
<?php } ?>

<button class="btn btn-main" data-bs-dismiss="modal" type="button">
Okay
</button>

</div>
</div>
</div>

<!-- =====================================================
     CONFIRM TRANSFER MODAL
===================================================== -->

<div class="modal fade" id="confirmModal" tabindex="-1">

<div class="modal-dialog modal-dialog-centered">

<div class="modal-content">

<div class="modal-body p-4">

<h4 class="text-center mb-3">Review Transfer</h4>

<p class="text-center text-muted">
Please check the recipient and transfer details carefully before proceeding.
</p>

<div id="modalDetails"></div>

<div class="d-flex gap-3 mt-4">

<button
    class="btn btn-light w-50"
    data-bs-dismiss="modal"
    type="button">
    Recheck
</button>

<button
    class="btn btn-success w-50"
    type="button"
    id="continueBtn">
    Continue
</button>

</div>

</div>
</div>
</div>
</div>

<!-- =====================================================
     JAVASCRIPT
===================================================== -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>

let currentForm = null;

const balance = <?php echo json_encode($balance); ?>;
const currencyPrefix = <?php echo json_encode($currencyPrefixText); ?>;
const isBlocked = <?php echo $blocked ? 'true' : 'false'; ?>;

/*
|--------------------------------------------------------------------------
| AMOUNT VALIDATION
|--------------------------------------------------------------------------
*/

function checkAmount(input, errorId) {

    const amount = parseFloat(input.value) || 0;
    const error = document.getElementById(errorId);

    if (amount <= 0 || amount > balance) {

        error.style.display = "block";
        input.classList.add('is-invalid');

    } else {

        error.style.display = "none";
        input.classList.remove('is-invalid');
    }
}

/*
|--------------------------------------------------------------------------
| FORM VALIDATION
|--------------------------------------------------------------------------
*/

function validateForm(formId) {

    const form = document.getElementById(formId);
    let valid = true;

    form.querySelectorAll('input, select, textarea').forEach(input => {

        if (input.type === "hidden" || input.readOnly) {
            return;
        }

        const errorDiv = document.getElementById(input.id + '_error');

        if (input.value.trim() === '') {

            input.classList.add('is-invalid');

            if (errorDiv) {
                errorDiv.style.display = 'block';
            }

            valid = false;

        } else {

            input.classList.remove('is-invalid');

            if (errorDiv) {
                errorDiv.style.display = 'none';
            }
        }
    });

    return valid;
}

/*
|--------------------------------------------------------------------------
| BLOCKED TRANSFER MODAL
|--------------------------------------------------------------------------
*/

function showBlockedModal() {

    new bootstrap.Modal(
        document.getElementById('blockedModal')
    ).show();
}

/*
|--------------------------------------------------------------------------
| DISPLAY CONFIRMATION DETAILS SAFELY
|--------------------------------------------------------------------------
*/

function addDetail(container, label, value) {

    const p = document.createElement('p');
    const strong = document.createElement('strong');

    strong.textContent = label + ': ';

    p.appendChild(strong);
    p.appendChild(document.createTextNode(value));

    container.appendChild(p);
}

/*
|--------------------------------------------------------------------------
| CHECK TRANSFER AMOUNT
|--------------------------------------------------------------------------
*/

function validAmount(inputId, errorId) {

    const input = document.getElementById(inputId);
    const amount = parseFloat(input.value) || 0;

    if (amount <= 0 || amount > balance) {

        document.getElementById(errorId).style.display = "block";
        input.classList.add('is-invalid');

        return false;
    }

    return true;
}

/*
|--------------------------------------------------------------------------
| SHOW CONFIRMATION MODAL
|--------------------------------------------------------------------------
*/

function showConfirmation(formId, details) {

    if (isBlocked) {
        showBlockedModal();
        return;
    }

    if (!validateForm(formId)) {
        return;
    }

    const modalDetails = document.getElementById('modalDetails');

    modalDetails.innerHTML = '';

    details.forEach(item => {
        addDetail(modalDetails, item[0], item[1]);
    });

    currentForm = document.getElementById(formId);

    new bootstrap.Modal(
        document.getElementById('confirmModal')
    ).show();
}

/*
|--------------------------------------------------------------------------
| FINNET BANK
|--------------------------------------------------------------------------
*/

function showBrinksModal() {

    if (!validAmount('b_amount', 'b_amount_error')) {
        return;
    }

    showConfirmation('brinksForm', [

        ['Bank', 'Southern Wells Credit Union'],

        ['Account', document.getElementById('b_acc').value],

        ['Name', document.getElementById('b_name').value],

        ['Amount', currencyPrefix + document.getElementById('b_amount').value],

        ['Remark', document.getElementById('b_remark').value]

    ]);
}

/*
|--------------------------------------------------------------------------
| OTHER BANK
|--------------------------------------------------------------------------
*/

function showOtherModal() {

    if (!validAmount('o_amount', 'o_amount_error')) {
        return;
    }

    showConfirmation('otherForm', [

        ['Bank', document.getElementById('obank').value],

        ['Account', document.getElementById('o_acc').value],

        ['Name', document.getElementById('o_name').value],

        ['Amount', currencyPrefix + document.getElementById('o_amount').value],

        ['Remark', document.getElementById('o_remark').value]

    ]);
}

/*
|--------------------------------------------------------------------------
| INTERNATIONAL
|--------------------------------------------------------------------------
*/

function showIntModal() {

    if (!validAmount('i_amount', 'i_amount_error')) {
        return;
    }

    showConfirmation('intForm', [

        ['Country', document.getElementById('country').value],

        ['Bank', document.getElementById('i_bank').value],

        ['SWIFT', document.getElementById('swift').value],

        ['Beneficiary', document.getElementById('beneficiary').value],

        ['Account', document.getElementById('iban').value],

        ['Amount', currencyPrefix + document.getElementById('i_amount').value],

        ['Remark', document.getElementById('i_remark').value]

    ]);
}

/*
|--------------------------------------------------------------------------
| CONTINUE TRANSFER
|--------------------------------------------------------------------------
*/

document.getElementById('continueBtn').addEventListener('click', function () {

    if (currentForm) {

        this.disabled = true;
        this.textContent = 'Processing...';

        currentForm.submit();
    }

});

/*
|--------------------------------------------------------------------------
| AUTOMATICALLY SHOW BLOCKED MESSAGE
|--------------------------------------------------------------------------
*/

<?php if ($blocked) { ?>

document.addEventListener('DOMContentLoaded', function () {
    showBlockedModal();
});

<?php } ?>

</script>

<?php
/*
|--------------------------------------------------------------------------
| SHARED MOBILE NAVIGATION
|--------------------------------------------------------------------------
*/
require_once __DIR__ . "/inc/mobile_nav.php";

/*
|--------------------------------------------------------------------------
| SHARED FOOTER
|--------------------------------------------------------------------------
*/
require_once __DIR__ . "/inc/footer.php";
?>

</body>
</html>