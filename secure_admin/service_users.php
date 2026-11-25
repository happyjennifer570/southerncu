<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../inc/conn.php';

/* =========================
   HELPERS
========================= */

function suEscape($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function suLink($show, $search, $page) {
    return 'service_users.php?' . http_build_query([
        'show'   => $show,
        'search' => $search,
        'page'   => $page
    ]);
}

$serviceChips = [
    'venmo'     => ['Venmo',      '#3D95CE', '#e7f2fa'],
    'chime'     => ['Chime',      '#1EC677', '#e5f9f0'],
    'applecash' => ['Apple Cash', '#111111', '#ececec'],
    'googlepay' => ['Google Pay', '#4285F4', '#e8f0fe'],
    'cashapp' => ['Cash App', '#00a844', '#e6f8ed'],
    'zelle'   => ['Zelle',    '#6d1ed4', '#f1e8fc'],
    'electricity'    => ['Electricity',  '#e08a12', '#fff4e0'],
    'paypal'         => ['PayPal',       '#0879bd', '#e6f3fb'],
    'investments'    => ['Investments',  '#159b72', '#e7f7f1'],
    'crypto_deposit' => ['Crypto',       '#e8820c', '#fff1e3']
];

/* =========================
   MAKE SURE THE TABLE EXISTS
========================= */

try {
    mysqli_query($conn, "
        CREATE TABLE IF NOT EXISTS service_requests (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            service VARCHAR(40) NOT NULL,
            reference VARCHAR(30) NOT NULL,
            amount DECIMAL(20,8) NOT NULL DEFAULT 0,
            details TEXT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'pending',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_user (user_id),
            KEY idx_service (service)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
} catch (Throwable $e) {
    // Table already exists or the host blocks CREATE TABLE.
}

/* =========================
   FILTERS
========================= */

$show = $_GET['show'] ?? 'pending';
$show = in_array($show, ['pending', 'all'], true) ? $show : 'pending';

$search = trim($_GET['search'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 10;

/* =========================
   OVERALL NUMBERS
========================= */

$statPending = 0;
$statCustomers = 0;

try {
    $statResult = mysqli_query(
        $conn,
        "SELECT COUNT(*) AS p, COUNT(DISTINCT user_id) AS c
         FROM service_requests
         WHERE status = 'pending'"
    );

    $statRow = mysqli_fetch_assoc($statResult);
    $statPending = (int)($statRow['p'] ?? 0);
    $statCustomers = (int)($statRow['c'] ?? 0);
} catch (Throwable $e) {
}

/* =========================
   BUILD THE QUERY
========================= */

$where = '';
$types = '';
$params = [];

if ($search !== '') {
    $term = '%' . $search . '%';
    $where = "WHERE (u.first_name LIKE ? OR u.last_name LIKE ? OR u.account_number LIKE ? OR u.email LIKE ?)";
    $types = 'ssss';
    $params = [$term, $term, $term, $term];
}

$having = ($show === 'pending') ? "HAVING SUM(r.status = 'pending') > 0" : '';

$base = "FROM service_requests r
         INNER JOIN users u ON u.id = r.user_id
         $where
         GROUP BY u.id, u.first_name, u.last_name, u.account_number, u.email
         $having";

/* Count customers */
$countStmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM (SELECT u.id $base) AS t");

if ($types !== '') {
    mysqli_stmt_bind_param($countStmt, $types, ...$params);
}

mysqli_stmt_execute($countStmt);
$countRow = mysqli_fetch_assoc(mysqli_stmt_get_result($countStmt));
$total = (int)($countRow['total'] ?? 0);
mysqli_stmt_close($countStmt);

$pages = max(1, (int)ceil($total / $limit));

if ($page > $pages) {
    $page = $pages;
}

$start = ($page - 1) * $limit;

/* Fetch customers */
$listSql = "SELECT
                u.id, u.first_name, u.last_name, u.account_number, u.email,
                SUM(r.status = 'pending')  AS pending_count,
                SUM(r.status = 'approved') AS approved_count,
                SUM(r.status = 'rejected') AS rejected_count,
                SUM(r.status = 'pending' AND r.service = 'electricity')    AS p_electricity,
                SUM(r.status = 'pending' AND r.service = 'paypal')         AS p_paypal,
                SUM(r.status = 'pending' AND r.service = 'investments')    AS p_investments,
                SUM(r.status = 'pending' AND r.service = 'crypto_deposit') AS p_crypto_deposit,
                SUM(r.status = 'pending' AND r.service = 'venmo')     AS p_venmo,
                SUM(r.status = 'pending' AND r.service = 'chime')     AS p_chime,
                SUM(r.status = 'pending' AND r.service = 'applecash') AS p_applecash,
                SUM(r.status = 'pending' AND r.service = 'googlepay') AS p_googlepay,
                SUM(r.status = 'pending' AND r.service = 'cashapp') AS p_cashapp,
                SUM(r.status = 'pending' AND r.service = 'zelle')   AS p_zelle,
                MAX(r.created_at) AS last_at
            $base
            ORDER BY pending_count DESC, last_at DESC
            LIMIT ?, ?";

$listStmt = mysqli_prepare($conn, $listSql);

$listTypes = $types . 'ii';
$listParams = array_merge($params, [$start, $limit]);

mysqli_stmt_bind_param($listStmt, $listTypes, ...$listParams);
mysqli_stmt_execute($listStmt);
$customers = mysqli_stmt_get_result($listStmt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#102f55">

    <title>Service Requests | Admin</title>

    <style>
        * {
            box-sizing: border-box;
        }

        html, body {
            min-height: 100%;
            margin: 0;
        }

        body {
            width: 100%;
            overflow-x: hidden;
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

        .main-content > .admin-footer {
            width: 100%;
            margin-top: auto;
        }

        .su-wrapper {
            width: 100%;
            background: #fff;
            border-radius: 18px;
            padding: 28px;
            margin-bottom: 30px;
            box-shadow: 0 12px 35px rgba(31, 78, 121, .08);
            border: 1px solid #e7edf3;
        }

        .su-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 20px;
        }

        .su-top h3 {
            margin: 0;
            font-size: 24px;
            font-weight: 700;
            color: #1f4e79;
        }

        .su-top p {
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

        .su-summary {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 18px;
            padding: 14px 18px;
            border-radius: 12px;
            background: #edf5fc;
            font-size: 14px;
            color: #173b5c;
        }

        .su-tabs {
            display: flex;
            gap: 8px;
        }

        .su-tab {
            padding: 8px 14px;
            border: 1px solid #d9e3ec;
            border-radius: 9px;
            background: #fff;
            color: #42566d;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
        }

        .su-tab.active {
            background: #1f4e79;
            border-color: #1f4e79;
            color: #fff;
        }

        .table-shell {
            width: 100%;
            overflow-x: auto;
        }

        .bank-table {
            width: 100%;
            min-width: 900px;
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
            box-shadow: 0 4px 14px rgba(31, 78, 121, .04);
        }

        .bank-table tbody td {
            padding: 16px 14px;
            vertical-align: middle;
            border-top: 1px solid #edf2f7;
            border-bottom: 1px solid #edf2f7;
            color: #495057;
            font-size: 14px;
        }

        .acct-name {
            font-weight: 600;
            color: #263746;
            white-space: nowrap;
        }

        .acct-email {
            margin-top: 3px;
            font-size: 12px;
            color: #778496;
        }

        .pending-badge {
            display: inline-block;
            min-width: 34px;
            padding: 6px 12px;
            border-radius: 20px;
            background: #fff3cd;
            color: #b8860b;
            font-size: 13px;
            font-weight: 700;
            text-align: center;
        }

        .pending-badge.none {
            background: #f1f3f5;
            color: #8795a4;
        }

        .chip {
            display: inline-block;
            margin: 2px 4px 2px 0;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
        }

        .review-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 140px;
            height: 40px;
            padding: 0 14px;
            border-radius: 10px;
            background: #1f4e79;
            color: #fff;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            white-space: nowrap;
        }

        .review-btn:hover {
            background: #163a5c;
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

        @media (max-width: 992px) {
            .main-content {
                margin-left: 0;
                width: 100%;
                padding: 85px 18px 0;
            }
        }

        @media (max-width: 600px) {
            .main-content {
                padding: 85px 12px 0;
            }

            .su-wrapper {
                padding: 18px 14px;
            }

            .su-top {
                align-items: stretch;
            }

            .su-top h3 {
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
        }
    </style>
</head>

<body>

<?php include __DIR__ . '/inc/header.php'; ?>
<?php include __DIR__ . '/inc/sidebar.php'; ?>

<div class="main-content" id="mainContent">

    <div class="su-wrapper">

        <div class="su-top">

            <div>
                <h3>Service Requests</h3>
                <p>Choose a customer to review their electricity, PayPal, investment and crypto requests.</p>
            </div>

            <form method="GET" class="search-area">
                <input type="hidden" name="show" value="<?php echo suEscape($show); ?>">
                <input
                    type="text"
                    name="search"
                    placeholder="Search customer..."
                    value="<?php echo suEscape($search); ?>"
                >
                <button type="submit">Search</button>
            </form>

        </div>

        <div class="su-summary">

            <div>
                <strong><?php echo (int)$statPending; ?></strong> pending request(s)
                from <strong><?php echo (int)$statCustomers; ?></strong> customer(s)
            </div>

            <div class="su-tabs">
                <a href="<?php echo suEscape(suLink('pending', $search, 1)); ?>"
                   class="su-tab <?php echo ($show === 'pending') ? 'active' : ''; ?>">
                    Waiting for review
                </a>
                <a href="<?php echo suEscape(suLink('all', $search, 1)); ?>"
                   class="su-tab <?php echo ($show === 'all') ? 'active' : ''; ?>">
                    All customers
                </a>
            </div>

        </div>

        <div class="table-shell">

            <table class="bank-table">

                <thead>
                    <tr>
                        <th>S/N</th>
                        <th>Customer</th>
                        <th>Acct Number</th>
                        <th>Pending</th>
                        <th>Waiting for</th>
                        <th>Approved</th>
                        <th>Rejected</th>
                        <th>Last request</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($total > 0 && mysqli_num_rows($customers) > 0): ?>

                    <?php $sn = $start + 1; ?>

                    <?php while ($c = mysqli_fetch_assoc($customers)): ?>

                        <?php
                        $name = trim(($c['first_name'] ?? '') . ' ' . ($c['last_name'] ?? ''));
                        $pendingCount = (int)$c['pending_count'];
                        ?>

                        <tr>
                            <td><?php echo $sn++; ?></td>

                            <td>
                                <div class="acct-name"><?php echo suEscape($name); ?></div>
                                <div class="acct-email"><?php echo suEscape($c['email'] ?? ''); ?></div>
                            </td>

                            <td><?php echo suEscape($c['account_number'] ?? ''); ?></td>

                            <td>
                                <span class="pending-badge <?php echo ($pendingCount === 0) ? 'none' : ''; ?>">
                                    <?php echo $pendingCount; ?>
                                </span>
                            </td>

                            <td>
                                <?php
                                $anyChip = false;

                                foreach ($serviceChips as $key => $chip) {
                                    $count = (int)($c['p_' . $key] ?? 0);

                                    if ($count > 0) {
                                        $anyChip = true;
                                        echo '<span class="chip" style="background:' . suEscape($chip[2]) . ';color:' . suEscape($chip[1]) . ';">'
                                            . suEscape($chip[0]) . ' &times;' . $count . '</span>';
                                    }
                                }

                                if (!$anyChip) {
                                    echo '<span style="color:#8795a4;">Nothing waiting</span>';
                                }
                                ?>
                            </td>

                            <td><?php echo (int)$c['approved_count']; ?></td>

                            <td><?php echo (int)$c['rejected_count']; ?></td>

                            <td style="white-space:nowrap;">
                                <?php echo suEscape(date('d M Y, h:i A', strtotime($c['last_at']))); ?>
                            </td>

                            <td>
                                <a href="service_user_requests.php?id=<?php echo (int)$c['id']; ?>" class="review-btn">
                                    Review requests
                                </a>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="9" class="empty-state">
                            <?php echo ($show === 'pending')
                                ? 'No customers are waiting for review.'
                                : 'No customers found.'; ?>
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
                        href="<?php echo suEscape(suLink($show, $search, $i)); ?>"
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
mysqli_stmt_close($listStmt);
?>