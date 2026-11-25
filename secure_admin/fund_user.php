
<?php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../inc/conn.php';

/* VALIDATE CUSTOMER ID */
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("User not selected");
}

$id = (int)$_GET['id'];

/* FETCH CUSTOMER */
$userStmt = mysqli_prepare($conn, "SELECT * FROM users WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($userStmt, "i", $id);
mysqli_stmt_execute($userStmt);
$userResult = mysqli_stmt_get_result($userStmt);
$user = mysqli_fetch_assoc($userResult);
mysqli_stmt_close($userStmt);

if (!$user) {
    die("User not found");
}

/* SUCCESS MESSAGE */
$msg = "";

if (isset($_GET['success'])) {
    $msg = "Account funded successfully";
}

/* ESCAPE OUTPUT */
function fundUserEscape($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Fund Customer Account</title>

<style>
* {
    box-sizing: border-box;
}

html, body {
    min-height: 100%;
    margin: 0;
}

body {
    background: #f4f6f9;
    font-family: 'Segoe UI', Arial, sans-serif;
}

.main-content {
    margin-left: 260px;
    width: calc(100% - 260px);
    min-height: 100vh;
    padding: 95px 28px 0;
    display: flex;
    flex-direction: column;
    transition: .3s ease;
}

.main-content.full {
    margin-left: 0;
    width: 100%;
}

.fund-shell {
    background: #fff;
    width: 100%;
    max-width: 900px;
    margin: 0 auto 30px;
    padding: 35px;
    border-radius: 18px;
    box-shadow: 0 12px 35px rgba(31,78,121,.08);
    border: 1px solid #e7edf3;
}

.fund-header {
    margin-bottom: 25px;
}

.fund-header h3 {
    margin: 0;
    font-size: 26px;
    font-weight: 700;
    color: #1f4e79;
}

.fund-header p {
    margin-top: 6px;
    font-size: 14px;
    color: #6c757d;
}

.customer-box {
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: #f8fbfe;
    padding: 18px 20px;
    border-radius: 14px;
    margin-bottom: 25px;
    flex-wrap: wrap;
    gap: 15px;
}

.customer-box h4 {
    margin: 0;
    font-size: 20px;
    color: #1f4e79;
    font-weight: 700;
}

.customer-box p {
    margin: 4px 0 0;
    color: #6c757d;
    font-size: 14px;
}

.balance-tag {
    background: #eaf7f3;
    color: #1abc9c;
    padding: 10px 16px;
    border-radius: 10px;
    font-weight: 700;
    font-size: 14px;
}

.fund-form {
    margin-top: 20px;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px;
}

.form-group {
    display: flex;
    flex-direction: column;
    min-width: 0;
}

.form-group label {
    margin-bottom: 8px;
    font-weight: 600;
    color: #1f4e79;
    font-size: 14px;
}

.form-group input,
.form-group select {
    width: 100%;
    height: 48px;
    padding: 0 14px;
    border: 1px solid #d9e3ec;
    border-radius: 10px;
    outline: none;
    font-size: 16px;
    background: #fff;
    color: #333;
}

.form-group input:focus,
.form-group select:focus {
    border-color: #1f4e79;
    box-shadow: 0 0 0 3px rgba(31,78,121,.08);
}

.btn-row {
    display: flex;
    gap: 15px;
    margin-top: 30px;
    flex-wrap: wrap;
}

.fund-submit {
    flex: 1;
    min-height: 50px;
    background: #1f4e79;
    border: none;
    color: #fff;
    border-radius: 10px;
    font-weight: 600;
    font-size: 15px;
    cursor: pointer;
}

.fund-submit:hover {
    background: #163a5c;
}

.back-btn {
    flex: 1;
    min-height: 50px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #f1f4f8;
    color: #1f4e79;
    border-radius: 10px;
    text-decoration: none;
    font-weight: 600;
    font-size: 15px;
}

.back-btn:hover {
    background: #e4eaf1;
}

.alert {
    padding: 14px 16px;
    border-radius: 10px;
    margin-bottom: 20px;
    font-size: 14px;
}

.alert-success {
    background: #eaf7f0;
    color: #18794e;
    border: 1px solid #c9ead8;
}

.main-content > .admin-footer {
    width: 100%;
    margin-top: auto;
}

@media (max-width: 992px) {
    .main-content {
        margin-left: 0;
        width: 100%;
        padding: 85px 18px 0;
    }

    .main-content.full {
        width: 100%;
    }
}

@media (max-width: 600px) {
    .main-content {
        padding: 85px 12px 0;
    }

    .fund-shell {
        padding: 22px 16px;
    }

    .fund-header h3 {
        font-size: 23px;
    }

    .form-grid {
        grid-template-columns: 1fr;
        gap: 17px;
    }

    .customer-box {
        flex-direction: column;
        align-items: flex-start;
    }

    .balance-tag {
        max-width: 100%;
        overflow-wrap: anywhere;
    }

    .btn-row {
        flex-direction: column;
    }

    .fund-submit,
    .back-btn {
        width: 100%;
        flex: auto;
    }
}
</style>
</head>

<body>

<?php include __DIR__ . '/inc/header.php'; ?>
<?php include __DIR__ . '/inc/sidebar.php'; ?>

<div class="main-content" id="mainContent">

    <div class="fund-shell">

        <div class="fund-header">
            <h3>Fund Customer Account</h3>
            <p>Credit customer wallet securely</p>
        </div>

        <div class="customer-box">

            <div>
                <h4>
                    <?php
                    echo fundUserEscape(
                        ($user['first_name'] ?? '') . ' ' .
                        ($user['last_name'] ?? '')
                    );
                    ?>
                </h4>

                <p>
                    Account No:
                    <?php echo fundUserEscape($user['account_number'] ?? ''); ?>
                </p>
            </div>

            <div class="balance-tag">
                Current Balance:
                $<?php echo number_format((float)($user['balance'] ?? 0), 2); ?>
            </div>

        </div>

        <?php if ($msg): ?>
            <div class="alert alert-success">
                <?php echo fundUserEscape($msg); ?>
            </div>
        <?php endif; ?>

        <form
            method="POST"
            action="process/fund_account_process.php"
            class="fund-form"
        >

            <input
                type="hidden"
                name="user_id"
                value="<?php echo (int)$user['id']; ?>"
            >

            <div class="form-grid">

                <div class="form-group">
                    <label for="amount">Amount</label>
                    <input
                        type="number"
                        id="amount"
                        name="amount"
                        min="1"
                        step="0.01"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="depositor">Depositor's Name</label>
                    <input
                        type="text"
                        id="depositor"
                        name="depositor"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="sender_bank">Sender Bank</label>
                    <input
                        type="text"
                        id="sender_bank"
                        name="sender_bank"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="sender_account">Sender Account Number</label>
                    <input
                        type="text"
                        id="sender_account"
                        name="sender_account"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="date_deposited">Date Deposited</label>
                    <input
                        type="datetime-local"
                        id="date_deposited"
                        name="date_deposited"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="send_email">Send Credit Email</label>
                    <select id="send_email" name="send_email">
                        <option>Yes</option>
                        <option>No</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="payment_type">Payment Type</label>
                    <select id="payment_type" name="payment_type">
                        <option>Money Transfer</option>
                        <option>Cash Transfer</option>
                        <option>Cheque Deposit</option>
                        <option>Loan Deposit</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="posting_type">Posting Type</label>
                    <select id="posting_type" name="posting_type">
                        <option>Instant</option>
                        <option>24hrs</option>
                        <option>48hrs</option>
                    </select>
                </div>

            </div>

            <div class="btn-row">

                <button type="submit" name="fund" class="fund-submit">
                    Fund Account
                </button>

                <a href="fund_accounts.php" class="back-btn">
                    Go Back
                </a>

            </div>

        </form>

    </div>

    <?php include __DIR__ . '/inc/footer.php'; ?>

</div>

</body>
</html>
