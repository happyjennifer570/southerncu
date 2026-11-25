
<?php
session_start();

require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../inc/conn.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

/* Accept both user_id and id */
if (isset($_GET['user_id']) && $_GET['user_id'] !== '') {
    $user_id = (int) $_GET['user_id'];
} elseif (isset($_GET['id']) && $_GET['id'] !== '') {
    $user_id = (int) $_GET['id'];
} else {
    die("User not selected");
}

if ($user_id <= 0) {
    die("Invalid user selected");
}

/* Fetch user */
$user_stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($user_stmt, "i", $user_id);
mysqli_stmt_execute($user_stmt);
$user_result = mysqli_stmt_get_result($user_stmt);
$user = mysqli_fetch_assoc($user_result);
mysqli_stmt_close($user_stmt);

if (!$user) {
    die("User not found");
}

/* Fetch transactions */
$transaction_stmt = mysqli_prepare(
    $conn,
    "SELECT * FROM transactions
     WHERE user_id = ?
     ORDER BY created_at DESC, id DESC"
);

mysqli_stmt_bind_param($transaction_stmt, "i", $user_id);
mysqli_stmt_execute($transaction_stmt);
$transactions = mysqli_stmt_get_result($transaction_stmt);

function transactionEscape($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function transactionStatusClass($status) {
    $status = strtolower((string)$status);

    $allowed = ['pending', 'failed', 'successful', 'completed', 'reversed'];

    return in_array($status, $allowed, true) ? $status : 'unknown';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Customer Transaction History</title>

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

.main-content > .admin-footer {
    width: 100%;
    margin-top: auto;
}

.fund-wrapper {
    width: 100%;
    background: #fff;
    border: 1px solid #e7edf3;
    border-radius: 18px;
    padding: 28px;
    box-shadow: 0 12px 35px rgba(31, 78, 121, .08);
}

.fund-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 25px;
}

.fund-top h3 {
    margin: 0;
    font-size: 24px;
    font-weight: 700;
    color: #1f4e79;
}

.fund-top p {
    margin: 6px 0 0;
    color: #6c757d;
    font-size: 14px;
    line-height: 1.6;
}

.back-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: #1f4e79;
    color: #fff;
    padding: 11px 19px;
    border-radius: 10px;
    text-decoration: none;
    font-size: 13px;
    font-weight: 600;
    transition: .3s ease;
}

.back-btn:hover {
    background: #163a5c;
    color: #fff;
}

.table-shell {
    width: 100%;
    overflow-x: auto;
    border-radius: 12px;
}

.bank-table {
    width: 100%;
    min-width: 1050px;
    border-collapse: separate;
    border-spacing: 0 10px;
}

.bank-table thead th {
    padding: 14px;
    background: #f8fbfe;
    color: #1f4e79;
    border-bottom: 2px solid #eaf1f7;
    font-size: 12px;
    font-weight: 700;
    text-align: left;
    text-transform: uppercase;
    white-space: nowrap;
}

.bank-table tbody tr {
    background: #fff;
    box-shadow: 0 4px 14px rgba(31, 78, 121, .04);
}

.bank-table tbody td {
    padding: 16px 14px;
    border-top: 1px solid #edf2f7;
    border-bottom: 1px solid #edf2f7;
    color: #495057;
    font-size: 13px;
    vertical-align: middle;
}

.amount-cell {
    color: #1abc9c !important;
    font-weight: 700;
    white-space: nowrap;
}

.type-badge,
.status-badge {
    display: inline-block;
    padding: 6px 11px;
    border-radius: 8px;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}

.type-badge {
    background: #eef5fb;
    color: #1f4e79;
}

.type-badge.debit {
    background: #fdecea;
    color: #d9534f;
}

.type-badge.credit {
    background: #eafaf1;
    color: #28a745;
}

.status-badge {
    background: #eafaf1;
    color: #28a745;
}

.status-badge.pending {
    background: #fff3cd;
    color: #856404;
}

.status-badge.failed,
.status-badge.reversed {
    background: #f8d7da;
    color: #721c24;
}

.status-badge.unknown {
    background: #e9ecef;
    color: #495057;
}

.action-box {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
    min-width: 280px;
}

.fund-btn,
.empty-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 36px;
    padding: 0 13px;
    border-radius: 9px;
    font-size: 12px;
    font-weight: 600;
    text-decoration: none;
    transition: .3s ease;
    white-space: nowrap;
}

.fund-btn {
    background: #1f4e79;
    color: #fff;
}

.fund-btn:hover {
    background: #163a5c;
    color: #fff;
}

.empty-btn {
    background: #fff;
    color: #d9534f;
    border: 1px solid #f1c7c5;
}

.empty-btn:hover {
    background: #d9534f;
    color: #fff;
}

.empty-row {
    text-align: center;
    padding: 35px !important;
    color: #999 !important;
    font-weight: 600;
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

    .fund-wrapper {
        padding: 17px 12px;
        border-radius: 13px;
    }

    .fund-top {
        flex-direction: column;
        align-items: flex-start;
    }

    .fund-top h3 {
        font-size: 20px;
    }

    .fund-top p {
        font-size: 13px;
    }

    .back-btn {
        width: 100%;
    }
}
</style>
</head>

<body>

<?php include __DIR__ . '/inc/header.php'; ?>
<?php include __DIR__ . '/inc/sidebar.php'; ?>

<div class="main-content" id="mainContent">

    <div class="fund-wrapper">

        <div class="fund-top">
            <div>
                <h3>Transaction History</h3>

                <p>
                    <?php
                    echo transactionEscape(
                        ($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')
                    );
                    ?>
                    |
                    Account:
                    <?php echo transactionEscape($user['account_number'] ?? ''); ?>
                </p>
            </div>

            <a href="transaction_history_account.php" class="back-btn">
                Back
            </a>
        </div>

        <div class="table-shell">
            <table class="bank-table">

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Type</th>
                        <th>Amount</th>
                        <th>Description</th>
                        <th>Reference</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (mysqli_num_rows($transactions) > 0): ?>

                    <?php while ($t = mysqli_fetch_assoc($transactions)): ?>

                        <?php
                        $is_reversed = !empty($t['reversed']);
                        $transaction_type = strtolower((string)($t['transaction_type'] ?? ''));
                        $description = (string)($t['description'] ?? '');
                        $status = $is_reversed
                            ? 'reversed'
                            : transactionStatusClass($t['status'] ?? '');
                        ?>

                        <tr>
                            <td><?php echo (int)$t['id']; ?></td>

                            <td>
                                <span class="type-badge <?php echo transactionEscape($transaction_type); ?>">
                                    <?php echo transactionEscape(strtoupper($transaction_type)); ?>
                                </span>
                            </td>

                            <td class="amount-cell">
                                $<?php echo number_format((float)$t['amount'], 2); ?>
                            </td>

                            <td><?php echo transactionEscape($description); ?></td>

                            <td><?php echo transactionEscape($t['reference'] ?? ''); ?></td>

                            <td>
                                <span class="status-badge <?php echo transactionEscape($status); ?>">
                                    <?php
                                    echo $is_reversed
                                        ? 'Reversed'
                                        : transactionEscape(ucfirst($t['status'] ?? 'Unknown'));
                                    ?>
                                </span>
                            </td>

                            <td><?php echo transactionEscape($t['created_at'] ?? ''); ?></td>

                            <td>
                                <div class="action-box">

                                    <a
                                        href="edit_transaction.php?id=<?php echo (int)$t['id']; ?>&user_id=<?php echo $user_id; ?>"
                                        class="fund-btn">
                                        Edit
                                    </a>

                                    <a
                                        href="delete_transaction.php?id=<?php echo (int)$t['id']; ?>&user_id=<?php echo $user_id; ?>"
                                        class="empty-btn"
                                        onclick="return confirm('Delete transaction?')">
                                        Delete
                                    </a>

                                    <?php if (
                                        $transaction_type === 'debit' &&
                                        !$is_reversed &&
                                        strpos($description, 'REVERSAL') === false
                                    ): ?>

                                        <a
                                            href="reverse_debit.php?id=<?php echo (int)$t['id']; ?>"
                                            class="empty-btn"
                                            onclick="return confirm('Are you sure you want to reverse this debit?')">
                                            Reverse Debit
                                        </a>

                                    <?php endif; ?>

                                    <?php if (
                                        $transaction_type === 'credit' &&
                                        !$is_reversed &&
                                        strpos($description, 'REVERSAL') === false
                                    ): ?>

                                        <a
                                            href="reverse_credit.php?id=<?php echo (int)$t['id']; ?>"
                                            class="empty-btn"
                                            onclick="return confirm('Are you sure you want to reverse this credit?')">
                                            Reverse Credit
                                        </a>

                                    <?php endif; ?>

                                </div>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="8" class="empty-row">
                            No transactions found for this customer.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>
            </table>
        </div>

    </div>

    <?php include __DIR__ . '/inc/footer.php'; ?>

</div>

</body>
</html>

<?php
mysqli_stmt_close($transaction_stmt);
?>
