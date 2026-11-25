
<?php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../inc/conn.php';

/* SEARCH */
$search = trim($_GET['search'] ?? '');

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
    ");

    mysqli_stmt_bind_param(
        $usersStmt,
        "ssss",
        $searchTerm,
        $searchTerm,
        $searchTerm,
        $searchTerm
    );
} else {
    $usersStmt = mysqli_prepare($conn, "
        SELECT *
        FROM users
        ORDER BY id DESC
    ");
}

mysqli_stmt_execute($usersStmt);
$users = mysqli_stmt_get_result($usersStmt);

/* OUTPUT ESCAPING */
function loanAccountsEscape($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Loan Accounts</title>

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
    min-width: 700px;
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
    color: #1f4e79;
    white-space: nowrap;
}

.action-box {
    display: flex;
    gap: 10px;
}

.fund-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 120px;
    height: 40px;
    padding: 0 14px;
    border-radius: 10px;
    font-size: 13px;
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

.empty-state {
    text-align: center;
    padding: 35px 15px !important;
    color: #6c757d !important;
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
                <h3>Loan Accounts</h3>
                <p>Manage customer loan activities</p>
            </div>

            <form method="GET" class="search-area">
                <input
                    type="text"
                    name="search"
                    placeholder="Search customer..."
                    value="<?php echo loanAccountsEscape($search); ?>"
                >
                <button type="submit">Search</button>
            </form>

        </div>

        <div class="table-shell">

            <table class="bank-table">

                <thead>
                    <tr>
                        <th>S/N</th>
                        <th>Account Name</th>
                        <th>Account Number</th>
                        <th>Email</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (mysqli_num_rows($users) > 0): ?>

                    <?php $sn = 1; ?>

                    <?php while ($u = mysqli_fetch_assoc($users)): ?>

                        <tr>

                            <td><?php echo $sn++; ?></td>

                            <td>
                                <div class="acct-name">
                                    <?php
                                    echo loanAccountsEscape(
                                        ($u['first_name'] ?? '') . ' ' .
                                        ($u['last_name'] ?? '')
                                    );
                                    ?>
                                </div>
                            </td>

                            <td>
                                <?php echo loanAccountsEscape($u['account_number'] ?? ''); ?>
                            </td>

                            <td>
                                <?php echo loanAccountsEscape($u['email'] ?? ''); ?>
                            </td>

                            <td>
                                <div class="action-box">
                                    <a
                                        href="loan_requests.php?user_id=<?php echo (int)$u['id']; ?>"
                                        class="fund-btn"
                                    >
                                        View Loan
                                    </a>
                                </div>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5" class="empty-state">
                            No customers found.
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
mysqli_stmt_close($usersStmt);
?>
