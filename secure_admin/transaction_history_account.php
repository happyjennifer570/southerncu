
<?php
session_start();

require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../inc/conn.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

/* Search and pagination */
$search = trim($_GET['search'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));

$limit = 10;

/* Count matching customers */
if ($search !== '') {
    $searchTerm = "%{$search}%";

    $count_stmt = mysqli_prepare(
        $conn,
        "SELECT COUNT(*) AS total
         FROM users
         WHERE first_name LIKE ?
            OR last_name LIKE ?
            OR account_number LIKE ?
            OR email LIKE ?"
    );

    mysqli_stmt_bind_param(
        $count_stmt,
        "ssss",
        $searchTerm,
        $searchTerm,
        $searchTerm,
        $searchTerm
    );
} else {
    $count_stmt = mysqli_prepare(
        $conn,
        "SELECT COUNT(*) AS total FROM users"
    );
}

mysqli_stmt_execute($count_stmt);
$count_result = mysqli_stmt_get_result($count_stmt);
$total = (int)(mysqli_fetch_assoc($count_result)['total'] ?? 0);
mysqli_stmt_close($count_stmt);

$pages = (int)ceil($total / $limit);
$page = $pages > 0 ? min($page, $pages) : 1;
$start = ($page - 1) * $limit;

/* Fetch customers */
if ($search !== '') {
    $users_stmt = mysqli_prepare(
        $conn,
        "SELECT *
         FROM users
         WHERE first_name LIKE ?
            OR last_name LIKE ?
            OR account_number LIKE ?
            OR email LIKE ?
         ORDER BY id DESC
         LIMIT ?, ?"
    );

    mysqli_stmt_bind_param(
        $users_stmt,
        "ssssii",
        $searchTerm,
        $searchTerm,
        $searchTerm,
        $searchTerm,
        $start,
        $limit
    );
} else {
    $users_stmt = mysqli_prepare(
        $conn,
        "SELECT *
         FROM users
         ORDER BY id DESC
         LIMIT ?, ?"
    );

    mysqli_stmt_bind_param($users_stmt, "ii", $start, $limit);
}

mysqli_stmt_execute($users_stmt);
$users = mysqli_stmt_get_result($users_stmt);

function accountHistoryEscape($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Transaction History Accounts</title>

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
    border-radius: 18px;
    padding: 28px;
    box-shadow: 0 12px 35px rgba(31, 78, 121, .08);
    border: 1px solid #e7edf3;
}

.fund-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 18px;
    margin-bottom: 25px;
}

.fund-top h3 {
    margin: 0;
    font-size: 24px;
    font-weight: 700;
    color: #1f4e79;
}

.fund-top p {
    margin: 5px 0 0;
    color: #6c757d;
    font-size: 14px;
}

.search-area {
    display: flex;
    align-items: center;
    gap: 10px;
}

.search-area input {
    width: 260px;
    height: 44px;
    padding: 0 14px;
    border: 1px solid #d9e3ec;
    border-radius: 10px;
    outline: none;
    font-size: 16px;
    font-family: inherit;
}

.search-area input:focus {
    border-color: #1f4e79;
    box-shadow: 0 0 0 3px rgba(31, 78, 121, .08);
}

.search-area button {
    height: 44px;
    padding: 0 20px;
    border: none;
    background: #1f4e79;
    color: #fff;
    border-radius: 10px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    transition: .3s ease;
}

.search-area button:hover {
    background: #163a5c;
}

.alert {
    padding: 14px 16px;
    margin-bottom: 20px;
    border-radius: 10px;
    font-size: 14px;
    font-weight: 600;
}

.alert-success {
    background: #eafaf1;
    color: #218838;
    border: 1px solid #c8eed6;
}

.table-shell {
    width: 100%;
    overflow-x: auto;
    border-radius: 12px;
}

.bank-table {
    width: 100%;
    min-width: 750px;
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

.acct-name {
    color: #1f4e79;
    font-weight: 700;
}

.balance-cell {
    color: #1abc9c !important;
    font-weight: 700;
    white-space: nowrap;
}

.action-box {
    display: flex;
    align-items: center;
    gap: 9px;
    flex-wrap: wrap;
    min-width: 230px;
}

.fund-btn,
.empty-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 38px;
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

.pagination-area {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    margin-top: 22px;
}

.pagination-info {
    color: #6c757d;
    font-size: 13px;
}

.pagination-box {
    display: flex;
    gap: 7px;
    flex-wrap: wrap;
}

.page-link-btn {
    min-width: 36px;
    height: 36px;
    padding: 0 10px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: 1px solid #d9e3ec;
    border-radius: 8px;
    text-decoration: none;
    color: #1f4e79;
    font-size: 13px;
    font-weight: 600;
    transition: .3s ease;
}

.page-link-btn:hover,
.page-link-btn.active {
    background: #1f4e79;
    color: #fff;
    border-color: #1f4e79;
}

.page-link-btn.disabled {
    opacity: .4;
    pointer-events: none;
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
        padding: 18px 12px;
        border-radius: 13px;
    }

    .fund-top {
        flex-direction: column;
        align-items: stretch;
    }

    .fund-top h3 {
        font-size: 20px;
    }

    .fund-top p {
        font-size: 13px;
    }

    .search-area {
        width: 100%;
        flex-direction: column;
    }

    .search-area input,
    .search-area button {
        width: 100%;
    }

    .pagination-area {
        align-items: flex-start;
        flex-direction: column;
    }

    .pagination-box {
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
                <h3>Transaction History Accounts</h3>
                <p>Select a customer to manage transaction records.</p>
            </div>

            <form method="GET" class="search-area">
                <input
                    type="text"
                    name="search"
                    placeholder="Search customer..."
                    value="<?php echo accountHistoryEscape($search); ?>"
                >
                <button type="submit">Search</button>
            </form>

        </div>

        <?php if (($_GET['success'] ?? '') === 'all_deleted'): ?>
            <div class="alert alert-success">
                All transactions deleted successfully.
            </div>
        <?php endif; ?>

        <div class="table-shell">

            <table class="bank-table">

                <thead>
                    <tr>
                        <th>S/N</th>
                        <th>Acct Name</th>
                        <th>Acct Number</th>
                        <th>Email</th>
                        <th>Balance</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (mysqli_num_rows($users) > 0): ?>

                    <?php $sn = $start + 1; ?>

                    <?php while ($u = mysqli_fetch_assoc($users)): ?>

                        <tr>
                            <td><?php echo $sn++; ?></td>

                            <td>
                                <div class="acct-name">
                                    <?php
                                    echo accountHistoryEscape(
                                        ($u['first_name'] ?? '') . ' ' .
                                        ($u['last_name'] ?? '')
                                    );
                                    ?>
                                </div>
                            </td>

                            <td>
                                <?php echo accountHistoryEscape($u['account_number'] ?? ''); ?>
                            </td>

                            <td>
                                <?php echo accountHistoryEscape($u['email'] ?? ''); ?>
                            </td>

                            <td class="balance-cell">
                                $<?php echo number_format((float)($u['balance'] ?? 0), 2); ?>
                            </td>

                            <td>
                                <div class="action-box">

                                    <a
                                        href="transaction_history.php?id=<?php echo (int)$u['id']; ?>"
                                        class="fund-btn">
                                        View Transactions
                                    </a>

                                    <a
                                        href="delete_all_transactions.php?user_id=<?php echo (int)$u['id']; ?>"
                                        class="empty-btn"
                                        onclick="return confirm('Are you sure you want to delete ALL transactions for this user?')">
                                        Delete All
                                    </a>

                                </div>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6" class="empty-row">
                            No customers found.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

        <?php if ($pages > 1): ?>

            <div class="pagination-area">

                <div class="pagination-info">
                    Showing <?php echo $total > 0 ? $start + 1 : 0; ?>
                    to <?php echo min($start + $limit, $total); ?>
                    of <?php echo $total; ?> customers
                </div>

                <div class="pagination-box">

                    <a
                        href="?page=<?php echo max(1, $page - 1); ?>&search=<?php echo urlencode($search); ?>"
                        class="page-link-btn <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                        &laquo;
                    </a>

                    <?php for ($i = 1; $i <= $pages; $i++): ?>

                        <a
                            href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>"
                            class="page-link-btn <?php echo $i === $page ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>

                    <?php endfor; ?>

                    <a
                        href="?page=<?php echo min($pages, $page + 1); ?>&search=<?php echo urlencode($search); ?>"
                        class="page-link-btn <?php echo $page >= $pages ? 'disabled' : ''; ?>">
                        &raquo;
                    </a>

                </div>

            </div>

        <?php endif; ?>

    </div>

    <?php include __DIR__ . '/inc/footer.php'; ?>

</div>

</body>
</html>

<?php
mysqli_stmt_close($users_stmt);
?>
