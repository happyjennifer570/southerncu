
<?php
session_start();

require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../inc/conn.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

/* Escape output safely */
function transactionEscape($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/* Fetch bank name */
$settingsResult = mysqli_query($conn, "SELECT bank_name FROM website LIMIT 1");
$settings = $settingsResult ? (mysqli_fetch_assoc($settingsResult) ?: []) : [];
$bankName = $settings['bank_name'] ?? 'Bank';

/* Validate transaction ID */
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Transaction not selected");
}

$id = (int) $_GET['id'];
$user_id = isset($_GET['user_id']) ? (int) $_GET['user_id'] : 0;

/* Fetch transaction */
$transactionStmt = mysqli_prepare($conn, "SELECT * FROM transactions WHERE id = ?");
mysqli_stmt_bind_param($transactionStmt, "i", $id);
mysqli_stmt_execute($transactionStmt);
$transactionResult = mysqli_stmt_get_result($transactionStmt);
$t = mysqli_fetch_assoc($transactionResult);
mysqli_stmt_close($transactionStmt);

if (!$t) {
    die("Transaction not found");
}

/* Update transaction */
if (isset($_POST['update'])) {

    $amount = filter_var($_POST['amount'] ?? '', FILTER_VALIDATE_FLOAT);
    $description = trim($_POST['description'] ?? '');
    $reference = trim($_POST['reference'] ?? '');
    $status = $_POST['status'] ?? '';
    $created_at = $_POST['created_at'] ?? '';

    $allowedStatuses = ['completed', 'pending', 'failed'];

    if ($amount === false || $amount < 0 || $description === '' ||
        $reference === '' || !in_array($status, $allowedStatuses, true) ||
        $created_at === '') {

        $errorMessage = "Please provide valid transaction details.";

    } else {

        $date = DateTime::createFromFormat('Y-m-d\TH:i', $created_at);

        if (!$date) {
            $errorMessage = "Please enter a valid transaction date.";
        } else {

            $created_at = $date->format('Y-m-d H:i:s');

            $updateStmt = mysqli_prepare($conn, "
                UPDATE transactions
                SET amount = ?, description = ?, reference = ?,
                    status = ?, created_at = ?
                WHERE id = ?
            ");

            mysqli_stmt_bind_param(
                $updateStmt,
                "dssssi",
                $amount,
                $description,
                $reference,
                $status,
                $created_at,
                $id
            );

            if (mysqli_stmt_execute($updateStmt)) {
                mysqli_stmt_close($updateStmt);

                header("Location: transaction_history.php?id=" . $user_id);
                exit();

            } else {
                $errorMessage = "Unable to update transaction. Please try again.";
                mysqli_stmt_close($updateStmt);
            }
        }
    }

    /* Keep submitted values visible if validation fails */
    $t['amount'] = $_POST['amount'];
    $t['description'] = $_POST['description'];
    $t['reference'] = $_POST['reference'];
    $t['status'] = $_POST['status'];
    $t['created_at'] = str_replace('T', ' ', $_POST['created_at']);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Edit Transaction | <?php echo transactionEscape($bankName); ?> Admin</title>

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

/* Main layout */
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

/* Form container */
.fund-wrapper {
    background: #fff;
    padding: 35px;
    border-radius: 18px;
    box-shadow: 0 12px 35px rgba(31,78,121,.08);
    max-width: 700px;
    width: 100%;
    margin: 0 auto 30px;
    border: 1px solid #e7edf3;
}

/* Heading */
.top-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
    flex-wrap: wrap;
    gap: 12px;
}

.top-row h3 {
    margin: 0;
    font-size: 26px;
    font-weight: 700;
    color: #1f4e79;
}

.top-row p {
    margin: 6px 0 0;
    font-size: 14px;
    color: #6c757d;
}

/* Back button */
.back-btn {
    background: #1f4e79;
    color: #fff;
    padding: 11px 20px;
    border-radius: 10px;
    text-decoration: none;
    font-size: 14px;
    font-weight: 600;
}

.back-btn:hover {
    background: #163a5c;
    color: #fff;
}

/* Form fields */
.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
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

/* Update button */
.fund-btn {
    width: 100%;
    min-height: 50px;
    border: none;
    background: #1f4e79;
    color: #fff;
    border-radius: 10px;
    font-weight: 600;
    font-size: 15px;
    cursor: pointer;
    transition: .3s;
}

.fund-btn:hover {
    background: #163a5c;
}

/* Error message */
.error-alert {
    padding: 14px 18px;
    border-radius: 10px;
    margin-bottom: 20px;
    background: #fdeaea;
    color: #d9534f;
    font-size: 14px;
    font-weight: 600;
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

    .fund-wrapper {
        padding: 22px 16px;
        border-radius: 13px;
    }

    .top-row {
        flex-direction: column;
        align-items: flex-start;
    }

    .top-row h3 {
        font-size: 22px;
    }

    .back-btn {
        width: 100%;
        text-align: center;
    }
}
</style>
</head>

<body>

<?php include __DIR__ . '/inc/header.php'; ?>
<?php include __DIR__ . '/inc/sidebar.php'; ?>

<div class="main-content" id="mainContent">

    <div class="fund-wrapper">

        <div class="top-row">
            <div>
                <h3>Edit Transaction</h3>
                <p>Update transaction information</p>
            </div>

            <a href="transaction_history.php?id=<?php echo $user_id; ?>" class="back-btn">
                Go Back
            </a>
        </div>

        <?php if (isset($errorMessage)): ?>
            <div class="error-alert">
                <?php echo transactionEscape($errorMessage); ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="form-group">
                <label>Amount</label>
                <input
                    type="number"
                    step="0.01"
                    name="amount"
                    value="<?php echo transactionEscape($t['amount']); ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Description</label>
                <input
                    type="text"
                    name="description"
                    value="<?php echo transactionEscape($t['description']); ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Reference</label>
                <input
                    type="text"
                    name="reference"
                    value="<?php echo transactionEscape($t['reference']); ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Transaction Date</label>
                <input
                    type="datetime-local"
                    name="created_at"
                    value="<?php echo transactionEscape(date('Y-m-d\TH:i', strtotime($t['created_at']))); ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Status</label>
                <select name="status" required>
                    <option value="completed" <?php if ($t['status'] == 'completed') echo 'selected'; ?>>
                        Completed
                    </option>

                    <option value="pending" <?php if ($t['status'] == 'pending') echo 'selected'; ?>>
                        Pending
                    </option>

                    <option value="failed" <?php if ($t['status'] == 'failed') echo 'selected'; ?>>
                        Failed
                    </option>
                </select>
            </div>

            <button type="submit" name="update" class="fund-btn">
                Update Transaction
            </button>

        </form>

    </div>

    <?php include __DIR__ . '/inc/footer.php'; ?>

</div>

</body>
</html>
