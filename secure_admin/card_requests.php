
<?php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../inc/conn.php';

// Optional user filter
$user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;

// Get bank name
$settingsResult = mysqli_query($conn, "SELECT bank_name FROM website LIMIT 1");
$settings = $settingsResult ? (mysqli_fetch_assoc($settingsResult) ?: []) : [];
$bankName = $settings['bank_name'] ?? 'Bank';

// Card designs
$allCards = [
    'Visa' => ['color1'=>'#1f4e79','color2'=>'#e74c3c'],
    'MasterCard' => ['color1'=>'#ff5f6d','color2'=>'#c0392b'],
    'Verve' => ['color1'=>'#6a11cb','color2'=>'#2575fc'],
    'Platinum Credit' => ['color1'=>'#d9534f','color2'=>'#8e0e00'],
    'Gold Credit' => ['color1'=>'#f1c40f','color2'=>'#e67e22'],
    'Signature Credit' => ['color1'=>'#2c3e50','color2'=>'#4ca1af']
];

// Fetch card requests
if ($user_id > 0) {
    $stmt = mysqli_prepare($conn, "
        SELECT cr.*, u.first_name, u.last_name
        FROM card_requests cr
        JOIN users u ON cr.user_id = u.id
        WHERE cr.user_id = ?
        ORDER BY cr.id DESC
    ");

    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $requests = mysqli_stmt_get_result($stmt);

} else {
    $requests = mysqli_query($conn, "
        SELECT cr.*, u.first_name, u.last_name
        FROM card_requests cr
        JOIN users u ON cr.user_id = u.id
        ORDER BY cr.id DESC
    ");
}

function cardPageEscape($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$totalRequests = $requests ? mysqli_num_rows($requests) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Card Requests | <?php echo cardPageEscape($bankName); ?></title>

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
            gap: 15px;
            margin-bottom: 25px;
        }

        .fund-top h3 {
            margin: 0 0 6px;
            font-size: 23px;
            font-weight: 700;
            color: #173c65;
        }

        .fund-top p {
            margin: 0;
            color: #718096;
            font-size: 13px;
        }

        .request-count {
            background: #edf5ff;
            color: #17558c;
            padding: 10px 15px;
            border-radius: 9px;
            font-size: 13px;
            font-weight: 700;
        }

        .filter-info {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            background: #f8fafc;
            border: 1px solid #e7edf3;
            border-radius: 9px;
            padding: 12px 15px;
            margin-bottom: 20px;
            color: #526579;
            font-size: 13px;
        }

        .clear-filter {
            color: #1763a6;
            text-decoration: none;
            font-weight: 600;
        }

        .clear-filter:hover {
            text-decoration: underline;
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

        .bank-table th {
            background: #f1f5f9;
            color: #42566d;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: .4px;
            font-weight: 700;
            padding: 15px 13px;
            text-align: left;
            white-space: nowrap;
            border-bottom: 1px solid #e5ebf2;
        }

        .bank-table td {
            padding: 15px 13px;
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

        .customer-name {
            color: #263d55;
            font-weight: 600;
        }

        /* Card preview */
        .mini-card {
            width: 180px;
            height: 110px;
            border-radius: 12px;
            color: #fff;
            padding: 10px;
            font-size: 11px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 5px 12px rgba(0,0,0,.15);
        }

        .mini-card .brand {
            position: absolute;
            top: 9px;
            right: 10px;
            font-weight: 700;
            font-size: 10px;
            max-width: 130px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .mini-card .chip {
            position: absolute;
            top: 35px;
            left: 11px;
            width: 24px;
            height: 18px;
            background: rgba(255,255,255,.75);
            border-radius: 4px;
        }

        .mini-card .number {
            margin-top: 52px;
            letter-spacing: 2px;
            font-size: 12px;
        }

        .mini-card .type {
            position: absolute;
            bottom: 8px;
            right: 10px;
            font-size: 10px;
            font-weight: 600;
        }

        .card-category {
            color: #526579;
            font-weight: 600;
        }

        /* Status badges */
        .status-badge {
            display: inline-block;
            padding: 7px 11px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            text-transform: capitalize;
            white-space: nowrap;
        }

        .badge-pending {
            background: #fff3d6;
            color: #986300;
        }

        .badge-approved {
            background: #dff5e8;
            color: #187343;
        }

        .badge-rejected {
            background: #fde5e5;
            color: #b52c35;
        }

        .badge-revoked {
            background: #e9edf1;
            color: #586574;
        }

        .badge-default {
            background: #edf1f5;
            color: #526579;
        }

        /* Action buttons */
        .action-box {
            display: flex;
            flex-wrap: wrap;
            gap: 7px;
            min-width: 150px;
        }

        .action-btn {
            display: inline-block;
            padding: 8px 11px;
            border-radius: 7px;
            text-decoration: none;
            font-size: 11px;
            font-weight: 700;
            border: 0;
            cursor: pointer;
            white-space: nowrap;
        }

        .approve-btn {
            background: #198754;
            color: #fff;
        }

        .reject-btn {
            background: #dc3545;
            color: #fff;
        }

        .revoke-btn {
            background: #f0ad24;
            color: #263445;
        }

        .delete-btn {
            background: #dc3545;
            color: #fff;
        }

        .action-btn:hover {
            opacity: .85;
            color: #fff;
        }

        .revoke-btn:hover {
            color: #263445;
        }

        .empty-state {
            padding: 45px 20px;
            text-align: center;
            color: #718096;
        }

        .empty-state strong {
            display: block;
            color: #34495e;
            font-size: 16px;
            margin-bottom: 7px;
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

            .request-count {
                width: 100%;
            }

            .filter-info {
                align-items: flex-start;
                flex-direction: column;
            }

            .mini-card {
                width: 165px;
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
                <h3>Card Requests</h3>
                <p>Review and manage customer card applications.</p>
            </div>

            <div class="request-count">
                Total Requests: <?php echo (int)$totalRequests; ?>
            </div>
        </div>

        <?php if ($user_id > 0): ?>
            <div class="filter-info">
                <span>
                    Showing card requests for customer ID:
                    <strong><?php echo (int)$user_id; ?></strong>
                </span>

                <a href="<?php echo cardPageEscape(basename($_SERVER['PHP_SELF'])); ?>"
                   class="clear-filter">
                    Show All Requests
                </a>
            </div>
        <?php endif; ?>

        <div class="table-shell">
            <table class="bank-table">
                <thead>
                    <tr>
                        <th>Customer</th>
                        <th>Card Preview</th>
                        <th>Category</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if ($requests && $totalRequests > 0): ?>

                        <?php while ($row = mysqli_fetch_assoc($requests)): ?>

                            <?php
                                $type = trim($row['card_type'] ?? '');
                                $style = $allCards[$type] ?? [
                                    'color1' => '#1f4e79',
                                    'color2' => '#e74c3c'
                                ];

                                $status = strtolower(trim($row['status'] ?? ''));

                                $statusClass = [
                                    'pending' => 'badge-pending',
                                    'approved' => 'badge-approved',
                                    'rejected' => 'badge-rejected',
                                    'revoked' => 'badge-revoked'
                                ][$status] ?? 'badge-default';
                            ?>

                            <tr>

                                <td>
                                    <span class="customer-name">
                                        <?php
                                        echo cardPageEscape(
                                            trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''))
                                        );
                                        ?>
                                    </span>
                                </td>

                                <td>
                                    <div class="mini-card"
                                         style="background:linear-gradient(135deg, <?php echo cardPageEscape($style['color1']); ?>, <?php echo cardPageEscape($style['color2']); ?>)">

                                        <div class="brand">
                                            <?php echo cardPageEscape($bankName); ?>
                                        </div>

                                        <div class="chip"></div>

                                        <div class="number">
                                            **** **** **** 1234
                                        </div>

                                        <div class="type">
                                            <?php echo cardPageEscape($type); ?>
                                        </div>

                                    </div>
                                </td>

                                <td>
                                    <span class="card-category">
                                        <?php echo cardPageEscape(ucfirst($row['card_category'] ?? '')); ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="status-badge <?php echo $statusClass; ?>">
                                        <?php echo cardPageEscape($status ?: 'Unknown'); ?>
                                    </span>
                                </td>

                                <td>
                                    <div class="action-box">

                                        <?php if ($status === 'pending'): ?>

                                            <a href="approve_card.php?id=<?php echo (int)$row['id']; ?>"
                                               class="action-btn approve-btn">
                                                Approve
                                            </a>

                                            <a href="reject_card.php?id=<?php echo (int)$row['id']; ?>"
                                               class="action-btn reject-btn">
                                                Reject
                                            </a>

                                        <?php elseif ($status === 'approved'): ?>

                                            <a href="revoke_card.php?id=<?php echo (int)$row['id']; ?>"
                                               class="action-btn revoke-btn"
                                               onclick="return confirm('Revoke this card?')">
                                                Revoke
                                            </a>

                                            <a href="delete_card.php?id=<?php echo (int)$row['id']; ?>"
                                               class="action-btn delete-btn"
                                               onclick="return confirm('Delete this card permanently?')">
                                                Delete
                                            </a>

                                        <?php elseif ($status === 'revoked'): ?>

                                            <a href="delete_card.php?id=<?php echo (int)$row['id']; ?>"
                                               class="action-btn delete-btn"
                                               onclick="return confirm('Delete this card permanently?')">
                                                Delete
                                            </a>

                                        <?php else: ?>

                                            <span style="color:#8995a3;">No actions</span>

                                        <?php endif; ?>

                                    </div>
                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="5">
                                <div class="empty-state">
                                    <strong>No Card Requests Found</strong>
                                    There are currently no card requests to display.
                                </div>
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>
            </table>
        </div>

    </div>

    <?php include __DIR__ . '/inc/footer.php'; ?>

</main>

</body>
</html>
