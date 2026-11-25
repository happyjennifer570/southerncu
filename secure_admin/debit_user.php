
<?php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../inc/conn.php';

/* Escape output safely */
function debitEscape($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/* Fetch bank name */
$settingsResult = mysqli_query($conn, "SELECT bank_name FROM website LIMIT 1");
$settings = $settingsResult ? (mysqli_fetch_assoc($settingsResult) ?: []) : [];
$bankName = $settings['bank_name'] ?? 'Bank';

/* Validate customer ID */
if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("User not selected");
}

$id = (int) $_GET['id'];

/* Fetch customer */
$userStmt = mysqli_prepare($conn, "SELECT * FROM users WHERE id = ?");
mysqli_stmt_bind_param($userStmt, "i", $id);
mysqli_stmt_execute($userStmt);
$userResult = mysqli_stmt_get_result($userStmt);
$user = mysqli_fetch_assoc($userResult);
mysqli_stmt_close($userStmt);

if (!$user) {
    die("User not found");
}

/* Success message */
$msg = "";

if (isset($_GET['success'])) {
    $msg = "Account debited successfully";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Debit Customer Account | <?php echo debitEscape($bankName); ?> Admin</title>

<style>
* {
    box-sizing: border-box;
}

html,
body {
    min-height: 100%;
    margin: 0;
}

body {
    background: #f4f6f9;
    font-family: 'Segoe UI', Arial, sans-serif;
}

/* Main page layout - same as working admin pages */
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

/* Debit form container */
.fund-shell {
    width: 100%;
    max-width: 900px;
    margin: 0 auto 30px;
    padding: 35px;
    background: #fff;
    border: 1px solid #e7edf3;
    border-radius: 18px;
    box-shadow: 0 12px 35px rgba(31, 78, 121, .08);
}

/* Heading */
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
    margin: 6px 0 0;
    font-size: 14px;
    color: #6c757d;
}

/* Customer information */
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
    background: #fff3f2;
    color: #d9534f;
    padding: 10px 16px;
    border-radius: 10px;
    font-weight: 700;
    font-size: 14px;
}

/* Alerts */
.alert {
    padding: 14px 18px;
    border-radius: 10px;
    margin-bottom: 20px;
    font-weight: 600;
    font-size: 14px;
}

.success-alert {
    background: #eef8f1;
    color: #198754;
}

.error-alert {
    background: #fdeaea;
    color: #d9534f;
}

/* Form grid */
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
}

/* Buttons */
.btn-row {
    display: flex;
    gap: 15px;
    margin-top: 30px;
    flex-wrap: wrap;
}

.fund-submit {
    flex: 1;
    min-height: 50px;
    background: #d9534f;
    border: none;
    color: #fff;
    border-radius: 10px;
    font-weight: 600;
    font-size: 15px;
    cursor: pointer;
    transition: .3s ease;
}

.fund-submit:hover {
    background: #c9433f;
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
    transition: .3s ease;
}

.back-btn:hover {
    background: #e5ebf2;
}

/* Footer */
.main-content > .admin-footer {
    width: 100%;
    margin-top: auto;
}

/* Tablet */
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

/* Mobile */
@media (max-width: 600px) {
    .main-content {
        padding: 85px 12px 0;
    }

    .fund-shell {
        padding: 22px 16px;
        border-radius: 13px;
    }

    .fund-header h3 {
        font-size: 22px;
    }

    .customer-box {
        flex-direction: column;
        align-items: flex-start;
    }

    .balance-tag {
        width: 100%;
    }

    .form-grid {
        grid-template-columns: 1fr;
        gap: 17px;
    }

    .btn-row {
        flex-direction: column;
    }

    .fund-submit,
    .back-btn {
        width: 100%;
        min-height: 50px;
        flex: none;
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
            <h3>Debit Customer Account</h3>
            <p>Debit customer wallet securely</p>
        </div>

        <div class="customer-box">

            <div>
                <h4>
                    <?php echo debitEscape($user['first_name'] . " " . $user['last_name']); ?>
                </h4>

                <p>
                    Account No: <?php echo debitEscape($user['account_number']); ?>
                </p>
            </div>

            <div class="balance-tag">
                Current Balance:
                $<?php echo number_format((float)$user['balance'], 2); ?>
            </div>

        </div>

        <?php if ($msg): ?>
            <div class="alert success-alert">
                <?php echo debitEscape($msg); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['insufficient'])): ?>
            <div class="alert error-alert">
                Insufficient balance
            </div>
        <?php endif; ?>

        <form method="POST"
              action="process/debit_account_process.php"
              class="fund-form">

            <input type="hidden"
                   name="user_id"
                   value="<?php echo (int)$user['id']; ?>">

            <div class="form-grid">

                <div class="form-group">
                    <label>Amount</label>
                    <input type="number" name="amount" min="1" required>
                </div>

                <div class="form-group">
                    <label>Debit Reason</label>
                    <input type="text" name="reason" required>
                </div>

                <div class="form-group">
                    <label>Debit Type</label>
                    <select name="payment_type">
                        <option>Money Transfer</option>
                        <option>Withdrawal</option>
                        <option>Service Charge</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Posting Type</label>
                    <select name="posting_type">
                        <option>Instant</option>
                        <option>24hrs</option>
                        <option>48hrs</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Date Debited</label>
                    <input type="datetime-local" name="date_debited" required>
                </div>

                <div class="form-group">
                    <label>Send Debit Email</label>
                    <select name="send_email">
                        <option>Yes</option>
                        <option>No</option>
                    </select>
                </div>

            </div>

            <div class="btn-row">

                <button type="submit" name="debit" class="fund-submit">
                    Debit Account
                </button>

                <a href="debit_accounts.php" class="back-btn">
                    Go Back
                </a>

            </div>

        </form>

    </div>

    <?php include __DIR__ . '/inc/footer.php'; ?>

</div>

</body>
</html>
