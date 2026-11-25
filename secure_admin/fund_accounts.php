
<?php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../inc/conn.php';
require_once __DIR__ . '/../inc/currency.php';

/* SEARCH AND PAGINATION */
$search = trim($_GET['search'] ?? '');
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;

$limit = 10;
$start = ($page - 1) * $limit;

/* COUNT CUSTOMERS */
if ($search !== '') {
    $searchTerm = "%{$search}%";

    $countStmt = mysqli_prepare($conn, "
        SELECT COUNT(*) AS total
        FROM users
        WHERE first_name LIKE ?
        OR last_name LIKE ?
        OR account_number LIKE ?
        OR email LIKE ?
    ");

    mysqli_stmt_bind_param(
        $countStmt,
        "ssss",
        $searchTerm,
        $searchTerm,
        $searchTerm,
        $searchTerm
    );
} else {
    $countStmt = mysqli_prepare($conn, "
        SELECT COUNT(*) AS total FROM users
    ");
}

mysqli_stmt_execute($countStmt);
$countResult = mysqli_stmt_get_result($countStmt);
$total = (int)(mysqli_fetch_assoc($countResult)['total'] ?? 0);
mysqli_stmt_close($countStmt);

$pages = (int)ceil($total / $limit);

if ($pages > 0 && $page > $pages) {
    $page = $pages;
}

$start = ($page - 1) * $limit;

/* FETCH CUSTOMERS */
if ($search !== '') {
    $searchTerm = "%{$search}%";

    $usersStmt = mysqli_prepare($conn, "
        SELECT *
        FROM users
        WHERE first_name LIKE ?
        OR last_name LIKE ?
        OR account_number LIKE ?
        OR email LIKE ?
        ORDER BY id DESC
        LIMIT ?, ?
    ");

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
    $usersStmt = mysqli_prepare($conn, "
        SELECT *
        FROM users
        ORDER BY id DESC
        LIMIT ?, ?
    ");

    mysqli_stmt_bind_param($usersStmt, "ii", $start, $limit);
}

mysqli_stmt_execute($usersStmt);
$users = mysqli_stmt_get_result($usersStmt);

/* OUTPUT ESCAPING */
function fundEscape($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Fund Account</title>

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

.fund-wrapper {
    width: 100%;
    background: #fff;
    border-radius: 18px;
    padding: 28px;
    margin-bottom: 30px;
    box-shadow: 0 12px 35px rgba(31,78,121,.08);
    border: 1px solid #e7edf3;
}

.fund-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
    flex-wrap: wrap;
    gap: 15px;
}

.fund-top h3 {
    margin: 0;
    font-size: 24px;
    font-weight: 700;
    color: #1f4e79;
}

.fund-top p {
    margin: 4px 0 0;
    color: #6c757d;
    font-size: 14px;
}

.search-area {
    display: flex;
    gap: 10px;
    max-width: 100%;
}

.search-area input {
    height: 44px;
    padding: 0 14px;
    border: 1px solid #d9e3ec;
    border-radius: 10px;
    min-width: 240px;
    max-width: 100%;
    outline: none;
    font-size: 16px;
}

.search-area input:focus {
    border-color: #1f4e79;
}

.search-area button {
    height: 44px;
    padding: 0 18px;
    border: none;
    background: #1f4e79;
    color: #fff;
    border-radius: 10px;
    font-weight: 600;
    cursor: pointer;
}

.search-area button:hover {
    background: #163a5c;
}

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
    font-size: 13px;
    font-weight: 700;
    color: #1f4e79;
    padding: 14px;
    text-transform: uppercase;
    border-bottom: 2px solid #eaf1f7;
    background: #f8fbfe;
    text-align: left;
    white-space: nowrap;
}

.bank-table tbody tr {
    background: #fff;
    box-shadow: 0 4px 14px rgba(31,78,121,.04);
}

.bank-table tbody td {
    padding: 18px 14px;
    vertical-align: middle;
    border-top: 1px solid #edf2f7;
    border-bottom: 1px solid #edf2f7;
    color: #495057;
}

.acct-name {
    font-weight: 600;
    color: #263746;
    white-space: nowrap;
}

.type-badge {
    display: inline-block;
    background: #eaf3fb;
    color: #1f4e79;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    white-space: nowrap;
}

.balance-cell {
    font-weight: 700;
    color: #1abc9c !important;
    white-space: nowrap;
}

.action-box {
    display: flex;
    gap: 10px;
    align-items: center;
    flex-wrap: nowrap;
}

.fund-btn,
.empty-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 110px;
    height: 40px;
    padding: 0 14px;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
    transition: .3s ease;
    cursor: pointer;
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

.empty-state {
    text-align: center;
    padding: 35px 15px !important;
    color: #6c757d !important;
}

.pagination-box {
    margin-top: 25px;
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.page-link-btn {
    padding: 8px 12px;
    border: 1px solid #d9e3ec;
    border-radius: 8px;
    text-decoration: none;
    color: #1f4e79;
    font-size: 13px;
}

.page-link-btn:hover,
.page-link-btn.active {
    background: #1f4e79;
    color: #fff;
    border-color: #1f4e79;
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

    .fund-wrapper {
        padding: 18px 14px;
    }

    .fund-top {
        align-items: stretch;
    }

    .fund-top h3 {
        font-size: 22px;
    }

    .search-area {
        width: 100%;
    }

    .search-area input {
        min-width: 0;
        width: 100%;
        flex: 1;
    }

    .search-area button {
        padding: 0 14px;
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
                <h3>Fund Account</h3>
                <p>Manage customer funding records</p>
            </div>

            <form method="GET" class="search-area">
                <input
                    type="text"
                    name="search"
                    placeholder="Search customer..."
                    value="<?php echo fundEscape($search); ?>"
                >
                <button type="submit">Search</button>
            </form>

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

                <?php if (mysqli_num_rows($users) > 0): ?>

                    <?php $sn = $start + 1; ?>

                    <?php while ($u = mysqli_fetch_assoc($users)): ?>

                        <tr>
                            <td><?php echo $sn++; ?></td>

                            <td>
                                <div class="acct-name">
                                    <?php
                                    echo fundEscape(
                                        ($u['first_name'] ?? '') . ' ' .
                                        ($u['last_name'] ?? '')
                                    );
                                    ?>
                                </div>
                            </td>

                            <td><?php echo fundEscape($u['account_number'] ?? ''); ?></td>

                            <td><?php echo fundEscape($u['email'] ?? ''); ?></td>

                            <td>
                                <span class="type-badge">
                                    <?php echo fundEscape(ucfirst($u['account_type'] ?? '')); ?>
                                </span>
                            </td>

                            <td class="balance-cell">
                                <?php echo fundEscape(moneyText((float)($u['balance'] ?? 0), $u['currency'] ?? '')); ?>
                            </td>

                            <td>
                                <div class="action-box">

                                    <a
                                        href="fund_user.php?id=<?php echo (int)$u['id']; ?>"
                                        class="fund-btn"
                                    >
                                        Fund
                                    </a>

                                    <a href="#" class="empty-btn">
                                        Empty Account
                                    </a>

                                </div>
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

                <?php for ($i = 1; $i <= $pages; $i++): ?>

                    <a
                        href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>"
                        class="page-link-btn <?php echo ($page === $i) ? 'active' : ''; ?>"
                    >
                        <?php echo $i; ?>
                    </a>

                <?php endfor; ?>

            </div>
        <?php endif; ?>

    </div>

    <?php include __DIR__ . '/inc/footer.php'; ?>

</div>

</body>
</html>

<?php
mysqli_stmt_close($usersStmt);
?>
