
<?php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../inc/conn.php';

/* Escape output safely */
function debitPageEscape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/* Fetch bank name */
$settingsResult = mysqli_query($conn, "SELECT bank_name FROM website LIMIT 1");
$settings = $settingsResult ? (mysqli_fetch_assoc($settingsResult) ?: []) : [];
$bankName = $settings['bank_name'] ?? 'Bank';

/* Search and pagination */
$search = trim($_GET['search'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));

$limit = 10;
$searchTerm = "%{$search}%";

/* Count customers */
if ($search !== '') {
    $countStmt = mysqli_prepare(
        $conn,
        "SELECT COUNT(*) AS total FROM users
         WHERE first_name LIKE ?
         OR last_name LIKE ?
         OR account_number LIKE ?
         OR email LIKE ?"
    );

    mysqli_stmt_bind_param(
        $countStmt,
        "ssss",
        $searchTerm,
        $searchTerm,
        $searchTerm,
        $searchTerm
    );
} else {
    $countStmt = mysqli_prepare(
        $conn,
        "SELECT COUNT(*) AS total FROM users"
    );
}

mysqli_stmt_execute($countStmt);
$countResult = mysqli_stmt_get_result($countStmt);
$total = (int)(mysqli_fetch_assoc($countResult)['total'] ?? 0);
mysqli_stmt_close($countStmt);

/* Calculate pages */
$pages = max(1, (int)ceil($total / $limit));

if ($page > $pages) {
    $page = $pages;
}

$start = ($page - 1) * $limit;

/* Fetch customers */
if ($search !== '') {
    $usersStmt = mysqli_prepare(
        $conn,
        "SELECT * FROM users
         WHERE first_name LIKE ?
         OR last_name LIKE ?
         OR account_number LIKE ?
         OR email LIKE ?
         ORDER BY id DESC
         LIMIT ?, ?"
    );

    mysqli_stmt_bind_param(
        $usersStmt,
        "ssssii",
        $searchTerm,
        $searchTerm,
        $searchTerm,
        $searchTerm,
        $start,
        $limit
    );
} else {
    $usersStmt = mysqli_prepare(
        $conn,
        "SELECT * FROM users
         ORDER BY id DESC
         LIMIT ?, ?"
    );

    mysqli_stmt_bind_param($usersStmt, "ii", $start, $limit);
}

mysqli_stmt_execute($usersStmt);
$users = mysqli_stmt_get_result($usersStmt);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Debit Account | <?php echo debitPageEscape($bankName); ?> Admin</title>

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

/* Main page layout */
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

/* Debit wrapper */
.debit-wrapper {
    flex: 1;
    width: 100%;
    background: #fff;
    border: 1px solid #e7edf3;
    border-radius: 18px;
    padding: 28px;
    box-shadow: 0 12px 35px rgba(31, 78, 121, .08);
}

/* Heading and search */
.debit-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 25px;
}

.debit-heading h3 {
    margin: 0;
    color: #1f4e79;
    font-size: 24px;
    font-weight: 700;
}

.debit-heading p {
    margin: 4px 0 0;
    color: #6c757d;
    font-size: 14px;
}

/* Search styling to match users.php */
.search-area {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}

.search-area input {
    height: 44px;
    width: 280px;
    padding: 0 14px;
    border: 1px solid #d9e3ec;
    border-radius: 9px;
    outline: none;
    font-size: 14px;
}

.search-area input:focus {
    border-color: #1f4e79;
}

.search-area button {
    height: 44px;
    padding: 0 17px;
    border: none;
    border-radius: 9px;
    background: #1f4e79;
    color: #fff;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    transition: .3s ease;
}

.search-area button:hover {
    background: #163a5c;
}

.clear-search {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    height: 44px;
    padding: 0 17px;
    background: #1f4e79;
    color: #fff;
    border-radius: 9px;
    text-decoration: none;
    font-size: 14px;
    font-weight: 600;
}

.clear-search:hover {
    background: #163a5c;
    color: #fff;
}

/* Customer summary */
.debit-summary {
    margin-bottom: 16px;
    color: #6c757d;
    font-size: 13px;
}

/* Table */
.table-shell {
    width: 100%;
    overflow-x: auto;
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
    padding: 17px 14px;
    border-top: 1px solid #edf2f7;
    border-bottom: 1px solid #edf2f7;
    color: #495057;
    font-size: 13px;
    vertical-align: middle;
}

.account-name {
    color: #26384a !important;
    font-weight: 600;
}

.account-type {
    display: inline-block;
    padding: 6px 11px;
    background: #eaf3fb;
    color: #1f4e79;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
    white-space: nowrap;
}

.balance-cell {
    color: #1abc9c !important;
    font-weight: 700;
    white-space: nowrap;
}

/* Debit button */
.fund-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 95px;
    height: 38px;
    padding: 0 14px;
    background: #1f4e79;
    color: #fff;
    border-radius: 9px;
    text-decoration: none;
    font-size: 12px;
    font-weight: 600;
    transition: .3s ease;
}

.fund-btn:hover {
    background: #163a5c;
    color: #fff;
}

/* Empty state */
.empty-state {
    padding: 35px 15px !important;
    text-align: center;
    color: #7b8794 !important;
}

/* Pagination */
.pagination-box {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
    margin-top: 25px;
}

.page-link-btn {
    min-width: 36px;
    padding: 9px 12px;
    border: 1px solid #d9e3ec;
    border-radius: 8px;
    color: #1f4e79;
    text-decoration: none;
    text-align: center;
    font-size: 13px;
}

.page-link-btn:hover,
.page-link-btn.active {
    background: #1f4e79;
    border-color: #1f4e79;
    color: #fff;
}

/* Footer stays at bottom */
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

    .debit-wrapper {
        padding: 17px 12px;
        border-radius: 13px;
    }

    .debit-top {
        align-items: stretch;
    }

    .debit-heading h3 {
        font-size: 21px;
    }

    .search-area {
        width: 100%;
    }

    .search-area input {
        width: 100%;
        min-width: 0;
        flex: 1;
    }

    .search-area button {
        padding: 0 17px;
    }
}
</style>
</head>

<body>

<?php include __DIR__ . '/inc/header.php'; ?>
<?php include __DIR__ . '/inc/sidebar.php'; ?>

<div class="main-content" id="mainContent">

    <div class="debit-wrapper">

        <div class="debit-top">

            <div class="debit-heading">
                <h3>Debit Account</h3>
                <p>Manage customer debit operations</p>
            </div>

            <form method="GET" class="search-area">

                <input
                    type="text"
                    name="search"
                    placeholder="Search customer..."
                    value="<?php echo debitPageEscape($search); ?>"
                >

                <button type="submit">Search</button>

                <?php if ($search !== ''): ?>
                    <a href="debit_account.php" class="clear-search">
                        Clear
                    </a>
                <?php endif; ?>

            </form>

        </div>

        <div class="debit-summary">
            <?php echo number_format($total); ?> customer(s) found
        </div>

        <div class="table-shell">

            <table class="bank-table">

                <thead>
                    <tr>
                        <th>S/N</th>
                        <th>Acct Name</th>
                        <th>Acct Number</th>
                        <th>Email</th>
                        <th>Account Type</th>
                        <th>Balance</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($total > 0): ?>

                    <?php $sn = $start + 1; ?>

                    <?php while ($u = mysqli_fetch_assoc($users)): ?>

                        <tr>

                            <td><?php echo $sn++; ?></td>

                            <td class="account-name">
                                <?php
                                echo debitPageEscape(
                                    trim(
                                        ($u['first_name'] ?? '') . ' ' .
                                        ($u['last_name'] ?? '')
                                    )
                                );
                                ?>
                            </td>

                            <td>
                                <?php echo debitPageEscape($u['account_number'] ?? ''); ?>
                            </td>

                            <td>
                                <?php echo debitPageEscape($u['email'] ?? ''); ?>
                            </td>

                            <td>
                                <span class="account-type">
                                    <?php echo debitPageEscape(ucfirst($u['account_type'] ?? '')); ?>
                                </span>
                            </td>

                            <td class="balance-cell">
                                $<?php echo number_format((float)($u['balance'] ?? 0), 2); ?>
                            </td>

                            <td>
                                <a
                                    href="debit_user.php?id=<?php echo (int)$u['id']; ?>"
                                    class="fund-btn"
                                >
                                    Debit
                                </a>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7" class="empty-state">
                            No customers found.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

        <?php if ($pages > 1): ?>

            <div class="pagination-box">

                <?php if ($page > 1): ?>
                    <a
                        class="page-link-btn"
                        href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>"
                    >
                        Previous
                    </a>
                <?php endif; ?>

                <?php for ($i = 1; $i <= $pages; $i++): ?>

                    <a
                        class="page-link-btn <?php echo $page == $i ? 'active' : ''; ?>"
                        href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>"
                    >
                        <?php echo $i; ?>
                    </a>

                <?php endfor; ?>

                <?php if ($page < $pages): ?>
                    <a
                        class="page-link-btn"
                        href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>"
                    >
                        Next
                    </a>
                <?php endif; ?>

            </div>

        <?php endif; ?>

    </div>

    <?php include __DIR__ . '/inc/footer.php'; ?>

</div>

<?php
mysqli_stmt_close($usersStmt);
?>

</body>
</html>
