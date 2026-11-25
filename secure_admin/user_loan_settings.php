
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

/* Count matching users */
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

/* Fetch users */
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

function loanLimitEscape($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>User Loan Settings</title>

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

.table-shell {
    width: 100%;
    overflow-x: auto;
    border-radius: 12px;
}

.bank-table {
    width: 100%;
    min-width: 850px;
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

.customer-name {
    color: #1f4e79;
    font-weight: 700;
}

.loan-value {
    color: #1f4e79;
    font-weight: 700;
    white-space: nowrap;
}

.default-value {
    color: #999;
    font-weight: 500;
    font-style: italic;
}

.fund-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 120px;
    min-height: 39px;
    padding: 0 14px;
    border-radius: 9px;
    font-size: 12px;
    font-weight: 600;
    text-decoration: none;
    background: #1f4e79;
    color: #fff;
    transition: .3s ease;
    white-space: nowrap;
}

.fund-btn:hover {
    background: #163a5c;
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
                <h3>User Loan Settings</h3>
                <p>Manage customer loan limits.</p>
            </div>

            <form method="GET" class="search-area">
                <input
                    type="text"
                    name="search"
                    placeholder="Search customer..."
                    value="<?php echo loanLimitEscape($search); ?>"
                >
                <button type="submit">Search</button>
            </form>

        </div>

        <div class="table-shell">

            <table class="bank-table">

                <thead>
                    <tr>
                        <th>S/N</th>
                        <th>Customer</th>
                        <th>Account Number</th>
                        <th>Email</th>
                        <th>Loan Min</th>
                        <th>Loan Max</th>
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
                                <div class="customer-name">
                                    <?php
                                    echo loanLimitEscape(
                                        ($u['first_name'] ?? '') . ' ' .
                                        ($u['last_name'] ?? '')
                                    );
                                    ?>
                                </div>
                            </td>

                            <td>
                                <?php echo loanLimitEscape($u['account_number'] ?? ''); ?>
                            </td>

                            <td>
                                <?php echo loanLimitEscape($u['email'] ?? ''); ?>
                            </td>

                            <td class="loan-value">
                                <?php if (isset($u['loan_min']) && $u['loan_min'] !== null && $u['loan_min'] !== ''): ?>
                                    $<?php echo number_format((float)$u['loan_min'], 2); ?>
                                <?php else: ?>
                                    <span class="default-value">Default</span>
                                <?php endif; ?>
                            </td>

                            <td class="loan-value">
                                <?php if (isset($u['loan_max']) && $u['loan_max'] !== null && $u['loan_max'] !== ''): ?>
                                    $<?php echo number_format((float)$u['loan_max'], 2); ?>
                                <?php else: ?>
                                    <span class="default-value">Default</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <a
                                    href="edit_user_loan_limit.php?id=<?php echo (int)$u['id']; ?>"
                                    class="fund-btn">
                                    Manage Limit
                                </a>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7" class="empty-row">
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
                    Showing <?php echo $start + 1; ?>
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
