
<?php
session_start();

require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../inc/conn.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Search customers
$search = trim($_GET['search'] ?? '');

$where = "";

if ($search !== '') {
    $safeSearch = mysqli_real_escape_string($conn, $search);

    $where = "WHERE first_name LIKE '%$safeSearch%'
              OR last_name LIKE '%$safeSearch%'
              OR account_number LIKE '%$safeSearch%'
              OR email LIKE '%$safeSearch%'";
}

// Fetch customers
$users = mysqli_query($conn, "
    SELECT
        id,
        first_name,
        last_name,
        account_number,
        email,
        account_type,
        balance
    FROM users
    $where
    ORDER BY id DESC
");

if (!$users) {
    die("Unable to load customers: " . htmlspecialchars(mysqli_error($conn)));
}

function transferCodesEscape($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Transfer Codes Management</title>

    <style>
        body {
            margin: 0;
            background: #f4f6f9;
            font-family: 'Segoe UI', Arial, sans-serif;
            color: #263445;
        }

        .main-content {
            min-height: 100vh;
            margin-left: 260px;
            width: calc(100% - 260px);
            box-sizing: border-box;
            padding: 95px 28px 0;
            display: flex;
            flex-direction: column;
            transition: margin-left .3s ease, width .3s ease;
        }

        .main-content.full {
            margin-left: 0;
            width: 100%;
        }

        .fund-wrapper {
            width: 100%;
            box-sizing: border-box;
            background: #fff;
            border: 1px solid #e7edf3;
            border-radius: 16px;
            padding: 28px;
            box-shadow: 0 12px 35px rgba(31, 78, 121, .07);
        }

        .fund-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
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
            color: #718096;
            font-size: 14px;
        }

        /* Search */
        .search-area {
            display: flex;
            gap: 10px;
        }

        .search-area input {
            height: 44px;
            width: 280px;
            box-sizing: border-box;
            padding: 0 14px;
            border: 1px solid #d9e3ec;
            border-radius: 9px;
            outline: none;
            font-size: 13px;
        }

        .search-area input:focus {
            border-color: #1f4e79;
            box-shadow: 0 0 0 3px rgba(31, 78, 121, .08);
        }

        .search-area button {
            height: 44px;
            padding: 0 20px;
            border: none;
            border-radius: 9px;
            background: #1f4e79;
            color: #fff;
            font-weight: 600;
            cursor: pointer;
        }

        .search-area button:hover {
            background: #163c60;
        }

        .clear-search {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0 13px;
            height: 44px;
            border: 1px solid #d9e3ec;
            border-radius: 9px;
            color: #1f4e79;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
        }

        .clear-search:hover {
            background: #f5f8fc;
        }

        .table-shell {
            width: 100%;
            overflow-x: auto;
            border: 1px solid #edf2f7;
            border-radius: 10px;
        }

        .bank-table {
            width: 100%;
            min-width: 850px;
            border-collapse: collapse;
        }

        .bank-table thead th {
            padding: 15px 14px;
            background: #f5f8fc;
            color: #1f4e79;
            font-size: 12px;
            font-weight: 700;
            text-align: left;
            text-transform: uppercase;
            letter-spacing: .4px;
            border-bottom: 1px solid #e5edf5;
            white-space: nowrap;
        }

        .bank-table tbody td {
            padding: 16px 14px;
            font-size: 13px;
            border-bottom: 1px solid #edf2f7;
            vertical-align: middle;
        }

        .bank-table tbody tr:last-child td {
            border-bottom: none;
        }

        .bank-table tbody tr:hover {
            background: #fafcff;
        }

        .account-name {
            color: #263445;
            font-weight: 600;
        }

        .account-number {
            color: #1f4e79;
            font-weight: 600;
            white-space: nowrap;
        }

        .balance {
            font-weight: 700;
            color: #18794e;
            white-space: nowrap;
        }

        .account-type {
            display: inline-block;
            padding: 6px 10px;
            background: #eef4fa;
            color: #1f4e79;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            white-space: nowrap;
        }

        .load-btn {
            display: inline-block;
            padding: 9px 15px;
            background: #1f4e79;
            color: #fff;
            border-radius: 7px;
            text-decoration: none;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
            transition: background .2s ease;
        }

        .load-btn:hover {
            background: #163c60;
        }

        .empty-state {
            padding: 35px 15px !important;
            text-align: center;
            color: #718096;
        }

        .admin-footer {
            margin-top: auto !important;
        }

        @media (max-width: 992px) {
            .main-content {
                margin-left: 0;
                width: 100%;
                padding: 85px 18px 0;
            }

            .main-content.full {
                margin-left: 0;
                width: 100%;
            }
        }

        @media (max-width: 600px) {
            .main-content {
                padding: 85px 12px 0;
            }

            .fund-wrapper {
                padding: 18px 13px;
                border-radius: 12px;
            }

            .fund-top {
                align-items: stretch;
                flex-direction: column;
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
            .search-area button,
            .clear-search {
                width: 100%;
                box-sizing: border-box;
            }
        }
    </style>
</head>

<body>

<?php include __DIR__ . "/inc/header.php"; ?>
<?php include __DIR__ . "/inc/sidebar.php"; ?>

<main class="main-content" id="mainContent">

    <div class="fund-wrapper">

        <div class="fund-top">

            <div>
                <h3>Transfer Codes Management</h3>
                <p>Select a customer and manage their transfer verification codes.</p>
            </div>

            <form method="GET" class="search-area">

                <input
                    type="text"
                    name="search"
                    placeholder="Search name, account number or email..."
                    value="<?php echo transferCodesEscape($search); ?>"
                >

                <button type="submit">Search</button>

                <?php if ($search !== ''): ?>
                    <a href="<?php echo htmlspecialchars(basename($_SERVER['PHP_SELF']), ENT_QUOTES, 'UTF-8'); ?>" class="clear-search">
                        Clear
                    </a>
                <?php endif; ?>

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
                        <th>Account Type</th>
                        <th>Balance</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (mysqli_num_rows($users) > 0): ?>

                    <?php $sn = 1; ?>

                    <?php while ($row = mysqli_fetch_assoc($users)): ?>

                        <tr>
                            <td><?php echo $sn++; ?></td>

                            <td class="account-name">
                                <?php
                                echo transferCodesEscape(
                                    $row['first_name'] . ' ' . $row['last_name']
                                );
                                ?>
                            </td>

                            <td class="account-number">
                                <?php echo transferCodesEscape($row['account_number']); ?>
                            </td>

                            <td>
                                <?php echo transferCodesEscape($row['email']); ?>
                            </td>

                            <td>
                                <span class="account-type">
                                    <?php echo transferCodesEscape($row['account_type']); ?>
                                </span>
                            </td>

                            <td class="balance">
                                $<?php echo number_format((float)$row['balance'], 2); ?>
                            </td>

                            <td>
                                <a
                                    href="admin_transfer_codes_manage.php?user_id=<?php echo (int)$row['id']; ?>"
                                    class="load-btn"
                                >
                                    Load Codes
                                </a>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7" class="empty-state">
                            <?php if ($search !== ''): ?>
                                No customers matched your search.
                            <?php else: ?>
                                No customers found.
                            <?php endif; ?>
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

    <?php include __DIR__ . "/inc/footer.php"; ?>

</main>

</body>
</html>
