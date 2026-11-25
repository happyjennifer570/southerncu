
<?php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../inc/conn.php';

// Website settings
$settingsResult = mysqli_query($conn, "SELECT bank_name FROM website LIMIT 1");
$settings = $settingsResult ? (mysqli_fetch_assoc($settingsResult) ?: []) : [];
$bankName = $settings['bank_name'] ?? 'Bank';

// Search and pagination
$search = trim($_GET['search'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));

$limit = 10;
$start = ($page - 1) * $limit;

// Count matching users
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

    mysqli_stmt_execute($countStmt);
    $countResult = mysqli_stmt_get_result($countStmt);

} else {
    $countResult = mysqli_query($conn, "SELECT COUNT(*) AS total FROM users");
}

$total = $countResult ? (int)(mysqli_fetch_assoc($countResult)['total'] ?? 0) : 0;
$pages = (int)ceil($total / $limit);

// Keep requested page within valid range
if ($pages > 0 && $page > $pages) {
    $page = $pages;
    $start = ($page - 1) * $limit;
}

// Fetch users
if ($search !== '') {
    $usersStmt = mysqli_prepare($conn, "
        SELECT id, first_name, last_name, account_number, email, account_type, balance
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

    mysqli_stmt_execute($usersStmt);
    $users = mysqli_stmt_get_result($usersStmt);

} else {
    $usersStmt = mysqli_prepare($conn, "
        SELECT id, first_name, last_name, account_number, email, account_type, balance
        FROM users
        ORDER BY id DESC
        LIMIT ?, ?
    ");

    mysqli_stmt_bind_param($usersStmt, "ii", $start, $limit);
    mysqli_stmt_execute($usersStmt);
    $users = mysqli_stmt_get_result($usersStmt);
}

function cardManagementEscape($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Card Management | <?php echo cardManagementEscape($bankName); ?></title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #f4f6f9;
            font-family: 'Segoe UI', Arial, sans-serif;
            color: #263445;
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
            max-width: 1600px;
            margin: 0 auto;
            background: #fff;
            border-radius: 16px;
            padding: 28px;
            box-shadow: 0 8px 30px rgba(31, 78, 121, .07);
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
            font-size: 23px;
            font-weight: 700;
            color: #173c65;
        }

        .fund-top p {
            margin: 6px 0 0;
            color: #718096;
            font-size: 13px;
        }

        .search-area {
            display: flex;
            align-items: center;
            gap: 9px;
        }

        .search-area input {
            height: 44px;
            width: 270px;
            padding: 0 14px;
            border: 1px solid #d9e3ec;
            border-radius: 9px;
            outline: none;
            font-size: 13px;
        }

        .search-area input:focus {
            border-color: #2768a6;
            box-shadow: 0 0 0 3px rgba(39, 104, 166, .1);
        }

        .search-area button {
            height: 44px;
            padding: 0 18px;
            border: none;
            background: #1f4e79;
            color: #fff;
            border-radius: 9px;
            font-weight: 600;
            cursor: pointer;
        }

        .search-area button:hover {
            background: #163a5c;
        }

        .clear-search {
            color: #1763a6;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            white-space: nowrap;
        }

        .clear-search:hover {
            text-decoration: underline;
        }

        .table-summary {
            margin-bottom: 14px;
            color: #718096;
            font-size: 13px;
        }

        .table-shell {
            width: 100%;
            overflow-x: auto;
            border: 1px solid #e8edf3;
            border-radius: 12px;
        }

        .bank-table {
            width: 100%;
            min-width: 850px;
            border-collapse: collapse;
        }

        .bank-table thead th {
            font-size: 12px;
            font-weight: 700;
            color: #42566d;
            padding: 15px 13px;
            text-transform: uppercase;
            letter-spacing: .4px;
            border-bottom: 1px solid #e5ebf2;
            background: #f1f5f9;
            text-align: left;
            white-space: nowrap;
        }

        .bank-table tbody td {
            padding: 16px 13px;
            vertical-align: middle;
            border-bottom: 1px solid #edf1f5;
            font-size: 13px;
        }

        .bank-table tbody tr:last-child td {
            border-bottom: 0;
        }

        .bank-table tbody tr:hover {
            background: #fbfdff;
        }

        .acct-name {
            font-weight: 600;
            color: #263d55;
        }

        .account-number {
            color: #526579;
            font-weight: 600;
            white-space: nowrap;
        }

        .email-cell {
            color: #64748b;
        }

        .type-badge {
            display: inline-block;
            background: #eaf3fb;
            color: #1f4e79;
            padding: 7px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            white-space: nowrap;
        }

        .balance-cell {
            font-weight: 700;
            color: #16866e;
            white-space: nowrap;
        }

        .action-box {
            display: flex;
            align-items: center;
        }

        .fund-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 115px;
            min-height: 39px;
            padding: 0 14px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            background: #1f4e79;
            color: #fff;
            transition: .2s ease;
            white-space: nowrap;
        }

        .fund-btn:hover {
            background: #163a5c;
            color: #fff;
        }

        .empty-state {
            text-align: center;
            padding: 45px 20px;
            color: #718096;
        }

        .empty-state strong {
            display: block;
            color: #34495e;
            font-size: 16px;
            margin-bottom: 7px;
        }

        /* Pagination */
        .pagination-box {
            margin-top: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-wrap: wrap;
            gap: 7px;
        }

        .page-link-btn {
            min-width: 36px;
            height: 36px;
            padding: 0 10px;
            display: inline-flex;
            justify-content: center;
            align-items: center;
            border: 1px solid #d9e3ec;
            border-radius: 8px;
            text-decoration: none;
            color: #1f4e79;
            font-size: 12px;
            font-weight: 600;
        }

        .page-link-btn:hover,
        .page-link-btn.active {
            background: #1f4e79;
            border-color: #1f4e79;
            color: #fff;
        }

        .pagination-info {
            text-align: center;
            margin-top: 12px;
            color: #8995a3;
            font-size: 12px;
        }

        @media (max-width: 992px) {
            .main-content {
                margin-left: 0;
                width: 100%;
                padding: 85px 18px 0;
            }
        }

        @media (max-width: 600px) {
            .main-content {
                padding: 82px 12px 0;
            }

            .fund-wrapper {
                padding: 17px 13px;
                border-radius: 12px;
            }

            .fund-top {
                align-items: flex-start;
                flex-direction: column;
            }

            .fund-top h3 {
                font-size: 20px;
            }

            .search-area {
                width: 100%;
                flex-wrap: wrap;
            }

            .search-area input {
                width: 100%;
                flex: 1 1 100%;
            }

            .search-area button {
                flex: 1;
            }

            .clear-search {
                padding: 10px 0;
            }
        }
    </style>
</head>

<body>

<?php include __DIR__ . '/inc/header.php'; ?>
<?php include __DIR__ . '/inc/sidebar.php'; ?>

<main class="main-content" id="mainContent">

    <div class="fund-wrapper">

        <div class="fund-top">

            <div>
                <h3>Card Management</h3>
                <p>Select a customer to manage their cards.</p>
            </div>

            <form method="GET" class="search-area">

                <input
                    type="text"
                    name="search"
                    placeholder="Search by name, account or email..."
                    value="<?php echo cardManagementEscape($search); ?>"
                >

                <button type="submit">Search</button>

                <?php if ($search !== ''): ?>
                    <a href="<?php echo cardManagementEscape(basename($_SERVER['PHP_SELF'])); ?>"
                       class="clear-search">
                        Clear
                    </a>
                <?php endif; ?>

            </form>

        </div>

        <div class="table-summary">
            <?php echo number_format($total); ?>
            customer<?php echo $total === 1 ? '' : 's'; ?> found
        </div>

        <div class="table-shell">

            <table class="bank-table">

                <thead>
                    <tr>
                        <th>S/N</th>
                        <th>Account Name</th>
                        <th>Account Number</th>
                        <th>Email</th>
                        <th>Account Type</th>
                        <th>Balance</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if ($users && mysqli_num_rows($users) > 0): ?>

                        <?php $sn = $start + 1; ?>

                        <?php while ($u = mysqli_fetch_assoc($users)): ?>

                            <tr>

                                <td><?php echo $sn++; ?></td>

                                <td>
                                    <div class="acct-name">
                                        <?php
                                        echo cardManagementEscape(
                                            trim(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? ''))
                                        );
                                        ?>
                                    </div>
                                </td>

                                <td class="account-number">
                                    <?php echo cardManagementEscape($u['account_number'] ?? ''); ?>
                                </td>

                                <td class="email-cell">
                                    <?php echo cardManagementEscape($u['email'] ?? ''); ?>
                                </td>

                                <td>
                                    <span class="type-badge">
                                        <?php echo cardManagementEscape(ucfirst($u['account_type'] ?? '')); ?>
                                    </span>
                                </td>

                                <td class="balance-cell">
                                    $<?php echo number_format((float)($u['balance'] ?? 0), 2); ?>
                                </td>

                                <td>
                                    <div class="action-box">
                                        <a
                                            href="card_requests.php?user_id=<?php echo (int)$u['id']; ?>"
                                            class="fund-btn"
                                        >
                                            Manage Cards
                                        </a>
                                    </div>
                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7">
                                <div class="empty-state">
                                    <strong>No Customers Found</strong>
                                    <?php if ($search !== ''): ?>
                                        No customers match your search. Try another search term.
                                    <?php else: ?>
                                        There are currently no customers to display.
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

        <?php if ($pages > 1): ?>

            <div class="pagination-box">

                <?php if ($page > 1): ?>
                    <a class="page-link-btn"
                       href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>">
                        Previous
                    </a>
                <?php endif; ?>

                <?php for ($i = 1; $i <= $pages; $i++): ?>

                    <a
                        href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>"
                        class="page-link-btn <?php echo $i === $page ? 'active' : ''; ?>"
                    >
                        <?php echo $i; ?>
                    </a>

                <?php endfor; ?>

                <?php if ($page < $pages): ?>
                    <a class="page-link-btn"
                       href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>">
                        Next
                    </a>
                <?php endif; ?>

            </div>

            <div class="pagination-info">
                Page <?php echo $page; ?> of <?php echo $pages; ?>
            </div>

        <?php endif; ?>

    </div>

    <?php include __DIR__ . '/inc/footer.php'; ?>

</main>

</body>
</html>
