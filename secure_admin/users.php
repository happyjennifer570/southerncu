
<?php
// ======================================================
// USERS MANAGEMENT
// ======================================================

// Protect page and connect to database
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../inc/conn.php';

// Get website settings
$settingsResult = mysqli_query($conn, "SELECT * FROM website LIMIT 1");
$settings = $settingsResult ? mysqli_fetch_assoc($settingsResult) : [];

$bankName = htmlspecialchars(
    $settings['bank_name'] ?? 'Bank',
    ENT_QUOTES,
    'UTF-8'
);

// Safe output helper
function userPageEscape($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// Search and pagination
$search = trim($_GET['search'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));

$limit = 10;
$start = ($page - 1) * $limit;
$searchPattern = '%' . $search . '%';

// ======================================================
// COUNT USERS
// ======================================================

if ($search !== '') {

    $countStmt = mysqli_prepare(
        $conn,
        "SELECT COUNT(*) AS total
         FROM users
         WHERE first_name LIKE ?
            OR last_name LIKE ?
            OR account_number LIKE ?
            OR email LIKE ?"
    );

    if (!$countStmt) {
        die("Unable to prepare user search.");
    }

    mysqli_stmt_bind_param(
        $countStmt,
        "ssss",
        $searchPattern,
        $searchPattern,
        $searchPattern,
        $searchPattern
    );

} else {

    $countStmt = mysqli_prepare(
        $conn,
        "SELECT COUNT(*) AS total FROM users"
    );

    if (!$countStmt) {
        die("Unable to count users.");
    }
}

mysqli_stmt_execute($countStmt);

$countResult = mysqli_stmt_get_result($countStmt);

if (!$countResult) {
    die("Unable to retrieve user count.");
}

$countRow = mysqli_fetch_assoc($countResult);

$total = (int)($countRow['total'] ?? 0);
$pages = (int)ceil($total / $limit);

mysqli_stmt_close($countStmt);

// Keep requested page within valid bounds
if ($pages > 0 && $page > $pages) {
    $page = $pages;
    $start = ($page - 1) * $limit;
}

// ======================================================
// FETCH USERS
// ======================================================

if ($search !== '') {

    $usersStmt = mysqli_prepare(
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

    if (!$usersStmt) {
        die("Unable to prepare user list.");
    }

    mysqli_stmt_bind_param(
        $usersStmt,
        "ssssii",
        $searchPattern,
        $searchPattern,
        $searchPattern,
        $searchPattern,
        $start,
        $limit
    );

} else {

    $usersStmt = mysqli_prepare(
        $conn,
        "SELECT *
         FROM users
         ORDER BY id DESC
         LIMIT ?, ?"
    );

    if (!$usersStmt) {
        die("Unable to prepare user list.");
    }

    mysqli_stmt_bind_param(
        $usersStmt,
        "ii",
        $start,
        $limit
    );
}

mysqli_stmt_execute($usersStmt);

$users = mysqli_stmt_get_result($usersStmt);

if (!$users) {
    die("Unable to retrieve users.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">

    <!-- Essential mobile viewport -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="theme-color" content="#102f55">

    <title>Users Management | <?php echo $bankName; ?></title>

    <style>
        /* ==========================================
           GENERAL PAGE
        ========================================== */

        * {
            box-sizing: border-box;
        }

        html {
            width: 100%;
            min-height: 100%;
        }

        body {
            margin: 0;
            width: 100%;
            min-height: 100vh;
            overflow-x: hidden;
            background: #f3f6fa;
            font-family: 'Segoe UI', Arial, sans-serif;
            color: #263445;
        }

        .main-content {
    min-height: 100vh;
    margin-left: 260px;
    width: calc(100% - 260px);
    padding: 95px 28px 0;
    box-sizing: border-box;
    display: flex;
    flex-direction: column;
    transition: margin-left .3s ease, width .3s ease;
}
     /* Keep footer at the bottom of the page */
.admin-footer {
    margin-top: auto !important;
    width: 100%;
    flex-shrink: 0;
}

        /* Desktop sidebar collapsed */
        @media (min-width: 993px) {
            .main-content.full {
                margin-left: 0;
                width: 100%;
            }
        }

        /* ==========================================
           MAIN WRAPPER
        ========================================== */

        .users-wrapper {
            width: 100%;
            max-width: 1500px;
            margin: 0 auto;
            padding: 28px;
            box-sizing: border-box;
            background: #fff;
            border: 1px solid #e7edf3;
            border-radius: 16px;
            box-shadow: 0 8px 30px rgba(31, 78, 121, .06);
        }

        /* ==========================================
           HEADING AND SEARCH
        ========================================== */

        .users-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 20px;
            margin-bottom: 25px;
        }

        .page-heading h2 {
            margin: 0 0 7px;
            color: #173b63;
            font-size: 25px;
            font-weight: 700;
        }

        .page-heading p {
            margin: 0 0 8px;
            color: #778496;
            font-size: 14px;
        }

        .total-users {
            color: #1f4e79;
            font-size: 12px;
            font-weight: 600;
        }

        .search-area {
            display: flex;
            align-items: center;
            gap: 9px;
        }

        .search-area input {
            width: 280px;
            max-width: 100%;
            height: 44px;
            padding: 0 14px;
            border: 1px solid #d9e3ec;
            border-radius: 9px;
            outline: none;
            font-size: 14px;
            box-sizing: border-box;
        }

        .search-area input:focus {
            border-color: #1f4e79;
            box-shadow: 0 0 0 3px rgba(31, 78, 121, .08);
        }

        .search-area button,
        .clear-search {
            min-height: 44px;
            padding: 0 17px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: none;
            border-radius: 9px;
            background: #1f4e79;
            color: #fff;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            box-sizing: border-box;
        }

        .search-area button:hover {
            background: #163a5c;
        }

        .clear-search {
            background: #edf2f7;
            color: #42566d;
        }

        /* ==========================================
           USERS TABLE
        ========================================== */

        .table-shell {
            width: 100%;
            overflow-x: auto;
            border: 1px solid #e9eef4;
            border-radius: 10px;
            -webkit-overflow-scrolling: touch;
        }

        .bank-table {
            width: 100%;
            min-width: 1050px;
            border-collapse: collapse;
        }

        .bank-table thead th {
            padding: 15px 13px;
            background: #f5f8fc;
            color: #1f4e79;
            font-size: 12px;
            font-weight: 700;
            text-align: left;
            text-transform: uppercase;
            white-space: nowrap;
            border-bottom: 1px solid #e5ebf2;
        }

        .bank-table tbody td {
            padding: 16px 13px;
            color: #526174;
            font-size: 13px;
            vertical-align: middle;
            border-bottom: 1px solid #edf1f5;
        }

        .bank-table tbody tr:last-child td {
            border-bottom: none;
        }

        .bank-table tbody tr:hover {
            background: #f9fbfd;
        }

        .acct-name {
            color: #263f5c;
            font-weight: 600;
            white-space: nowrap;
        }

        /* ==========================================
           STATUS AND ACCOUNT TYPE
        ========================================== */

        .type-badge {
            display: inline-block;
            padding: 6px 11px;
            border-radius: 20px;
            background: #eaf3fb;
            color: #1f4e79;
            font-size: 11px;
            font-weight: 600;
            white-space: nowrap;
        }

        .status-active {
            background: #e6f7ee;
            color: #159b68;
        }

        .status-inactive {
            background: #fff3cd;
            color: #b8860b;
        }

        .status-blocked {
            background: #fdeaea;
            color: #d9534f;
        }

        .status-other {
            background: #eaf3fb;
            color: #1f4e79;
        }

        .password-hidden {
            color: #999;
            font-size: 12px;
            letter-spacing: 1px;
        }

        /* ==========================================
           ACTION BUTTONS
        ========================================== */

        .action-box {
            display: flex;
            align-items: center;
            gap: 8px;
            white-space: nowrap;
        }

        .fund-btn,
        .empty-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 65px;
            min-height: 36px;
            padding: 0 12px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            box-sizing: border-box;
            transition: .2s ease;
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

        .no-users {
            padding: 35px !important;
            text-align: center;
            color: #778496 !important;
        }

        /* ==========================================
           PAGINATION
        ========================================== */

        .pagination-area {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-top: 22px;
        }

        .pagination-info {
            color: #778496;
            font-size: 13px;
        }

        .pagination-box {
            display: flex;
            align-items: center;
            gap: 7px;
            flex-wrap: wrap;
        }

        .page-link-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 35px;
            min-height: 35px;
            padding: 0 10px;
            border: 1px solid #d9e3ec;
            border-radius: 7px;
            text-decoration: none;
            color: #1f4e79;
            font-size: 12px;
            box-sizing: border-box;
        }

        .page-link-btn:hover,
        .page-link-btn.current-page {
            background: #1f4e79;
            color: #fff;
            border-color: #1f4e79;
        }

        /* ==========================================
           TABLET
        ========================================== */

        @media (max-width: 992px) {
            .main-content {
                margin-left: 0 !important;
                width: 100% !important;
                max-width: 100%;
                padding: 90px 18px 25px;
            }

            .users-wrapper {
                padding: 22px;
            }
        }

        /* ==========================================
           MOBILE PHONES
        ========================================== */

        @media (max-width: 600px) {
            .main-content {
                width: 100% !important;
                margin-left: 0 !important;
                padding: 85px 12px 22px;
            }

            .users-wrapper {
                width: 100%;
                padding: 17px 12px;
                border-radius: 12px;
            }

            .users-top {
                align-items: stretch;
                flex-direction: column;
                gap: 17px;
                margin-bottom: 18px;
            }

            .page-heading h2 {
                font-size: 21px;
            }

            .page-heading p {
                font-size: 14px;
                line-height: 1.5;
            }

            .total-users {
                font-size: 13px;
            }

            .search-area {
                width: 100%;
                display: grid;
                grid-template-columns: minmax(0, 1fr) auto;
                gap: 8px;
            }

            .search-area input {
                width: 100%;
                min-width: 0;
                grid-column: 1 / -1;
                font-size: 16px;
            }

            .search-area button,
            .search-area .clear-search {
                width: 100%;
                min-height: 44px;
                font-size: 14px;
            }

            .pagination-area {
                align-items: flex-start;
                flex-direction: column;
            }

            .pagination-box {
                gap: 5px;
            }

            .pagination-info {
                font-size: 14px;
            }
        }
    </style>
</head>

<body>

<?php
// Shared header and sidebar are included ONCE only.
require_once __DIR__ . '/inc/header.php';
require_once __DIR__ . '/inc/sidebar.php';
?>

<main class="main-content" id="mainContent">

    <div class="users-wrapper">

        <!-- PAGE HEADING AND SEARCH -->
        <div class="users-top">

            <div class="page-heading">

                <h2><?php echo $bankName; ?> - Users Management</h2>

                <p>Manage all registered customer accounts.</p>

                <span class="total-users">
                    Total users: <?php echo number_format($total); ?>
                </span>

            </div>

            <form method="GET" action="users.php" class="search-area">

                <input
                    type="search"
                    name="search"
                    placeholder="Search name, account number or email..."
                    value="<?php echo userPageEscape($search); ?>"
                >

                <button type="submit">Search</button>

                <?php if ($search !== ''): ?>

                    <a href="users.php" class="clear-search">
                        Clear
                    </a>

                <?php endif; ?>

            </form>

        </div>

        <!-- USERS TABLE -->
        <div class="table-shell">

            <table class="bank-table">

                <thead>
                    <tr>
                        <th>S/N</th>
                        <th>Account Name</th>
                        <th>Account Number</th>
                        <th>Email</th>
                        <th>Status</th>
                        <th>Account Type</th>
                        <th>Password</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($total > 0 && mysqli_num_rows($users) > 0): ?>

                    <?php
                    $sn = $start + 1;

                    while ($u = mysqli_fetch_assoc($users)):

                        $displayStatus = ucfirst(
                            strtolower($u['account_status'] ?? 'active')
                        );

                        $statusClass = 'status-other';

                        if ($displayStatus === 'Active') {
                            $statusClass = 'status-active';
                        } elseif ($displayStatus === 'Inactive') {
                            $statusClass = 'status-inactive';
                        } elseif ($displayStatus === 'Blocked') {
                            $statusClass = 'status-blocked';
                        }

                        $accountType = ucfirst(
                            strtolower($u['account_type'] ?? 'standard')
                        );
                    ?>

                        <tr>

                            <td>
                                <?php echo $sn++; ?>
                            </td>

                            <td>
                                <div class="acct-name">
                                    <?php
                                    echo userPageEscape(
                                        trim(
                                            ($u['first_name'] ?? '') . ' ' .
                                            ($u['last_name'] ?? '')
                                        )
                                    );
                                    ?>
                                </div>
                            </td>

                            <td>
                                <?php
                                echo userPageEscape(
                                    $u['account_number'] ?? ''
                                );
                                ?>
                            </td>

                            <td>
                                <?php
                                echo userPageEscape(
                                    $u['email'] ?? ''
                                );
                                ?>
                            </td>

                            <td>
                                <span class="type-badge <?php echo $statusClass; ?>">
                                    <?php
                                    echo userPageEscape($displayStatus);
                                    ?>
                                </span>
                            </td>

                            <td>
                                <span class="type-badge">
                                    <?php
                                    echo userPageEscape($accountType);
                                    ?>
                                </span>
                            </td>

                            <td>
                                <span class="password-hidden">
                                    ********
                                </span>
                            </td>

                            <td>
                                <div class="action-box">

                                    <a
                                        href="edit_user.php?id=<?php echo (int)$u['id']; ?>"
                                        class="fund-btn"
                                    >
                                        Edit
                                    </a>

                                    <a
                                        href="delete_user.php?id=<?php echo (int)$u['id']; ?>"
                                        class="empty-btn"
                                        onclick="return confirm('Delete this user?')"
                                    >
                                        Delete
                                    </a>

                                </div>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="8" class="no-users">
                            No users found.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

        <!-- PAGINATION -->
        <?php if ($pages > 1): ?>

            <div class="pagination-area">

                <div class="pagination-info">
                    Page <?php echo $page; ?> of <?php echo $pages; ?>
                </div>

                <div class="pagination-box">

                    <?php if ($page > 1): ?>

                        <a
                            href="?<?php echo userPageEscape(
                                http_build_query([
                                    'page' => $page - 1,
                                    'search' => $search
                                ])
                            ); ?>"
                            class="page-link-btn"
                        >
                            Previous
                        </a>

                    <?php endif; ?>

                    <?php for ($i = 1; $i <= $pages; $i++): ?>

                        <a
                            href="?<?php echo userPageEscape(
                                http_build_query([
                                    'page' => $i,
                                    'search' => $search
                                ])
                            ); ?>"
                            class="page-link-btn <?php echo ($i === $page) ? 'current-page' : ''; ?>"
                        >
                            <?php echo $i; ?>
                        </a>

                    <?php endfor; ?>

                    <?php if ($page < $pages): ?>

                        <a
                            href="?<?php echo userPageEscape(
                                http_build_query([
                                    'page' => $page + 1,
                                    'search' => $search
                                ])
                            ); ?>"
                            class="page-link-btn"
                        >
                            Next
                        </a>

                    <?php endif; ?>

                </div>

            </div>

        <?php endif; ?>

    </div>

    <!-- SHARED FOOTER -->
    <?php require_once __DIR__ . '/inc/footer.php'; ?>

</main>

<?php
// Close database statement
mysqli_stmt_close($usersStmt);
?>

</body>
</html>
