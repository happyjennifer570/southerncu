
<?php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../inc/conn.php';

$user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;

$stmt = mysqli_prepare($conn, "
    SELECT l.*, u.first_name, u.last_name, u.account_number
    FROM loans l
    JOIN users u ON l.user_id = u.id
    WHERE l.user_id = ?
    ORDER BY l.id DESC
");

mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$loans = mysqli_stmt_get_result($stmt);

function loanEscape($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Loan Requests</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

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

.main-content > .admin-footer {
    width: 100%;
    margin-top: auto;
}

.page-heading {
    margin-bottom: 22px;
}

.page-heading h3 {
    color: #183b60;
    font-size: 24px;
    font-weight: 700;
    margin: 0 0 6px;
}

.page-heading p {
    color: #7b8794;
    font-size: 14px;
    margin: 0;
}

.content-box {
    background: #fff;
    border-radius: 14px;
    padding: 25px;
    box-shadow: 0 8px 25px rgba(31, 78, 121, .06);
    border: 1px solid #e7edf3;
    width: 100%;
}

.table-shell {
    width: 100%;
    overflow-x: auto;
}

.loan-table {
    width: 100%;
    min-width: 750px;
    border-collapse: collapse;
    margin-bottom: 0;
}

.loan-table thead th {
    background: #f5f8fc;
    color: #526477;
    font-size: 13px;
    font-weight: 700;
    padding: 15px 12px;
    white-space: nowrap;
    border-bottom: 1px solid #e7edf3;
}

.loan-table tbody td {
    color: #465568;
    font-size: 14px;
    padding: 15px 12px;
    vertical-align: middle;
    border-bottom: 1px solid #edf1f5;
}

.loan-table tbody tr:last-child td {
    border-bottom: none;
}

.status-badge {
    display: inline-block;
    padding: 6px 11px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 700;
    text-transform: capitalize;
}

.badge-pending {
    background: #fff3d6;
    color: #a66a00;
}

.badge-approved {
    background: #d9f5e5;
    color: #168348;
}

.badge-rejected {
    background: #fde2e2;
    color: #c0392b;
}

.action-buttons {
    display: flex;
    gap: 7px;
    flex-wrap: wrap;
}

.action-buttons a {
    font-size: 12px;
    font-weight: 600;
    padding: 7px 11px;
    border-radius: 6px;
    text-decoration: none;
    white-space: nowrap;
}

.approve-btn {
    background: #198754;
    color: #fff;
}

.approve-btn:hover {
    background: #146c43;
    color: #fff;
}

.reject-btn {
    background: #dc3545;
    color: #fff;
}

.reject-btn:hover {
    background: #bb2d3b;
    color: #fff;
}

.empty-state {
    text-align: center;
    color: #8793a1;
    padding: 35px 15px !important;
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

    .content-box {
        padding: 16px 12px;
        border-radius: 10px;
    }

    .page-heading h3 {
        font-size: 21px;
    }

    .loan-table thead th,
    .loan-table tbody td {
        font-size: 12px;
        padding: 12px 9px;
    }

    .action-buttons {
        flex-direction: column;
        min-width: 85px;
    }

    .action-buttons a {
        text-align: center;
    }
}
</style>
</head>

<body>

<?php include __DIR__ . '/inc/header.php'; ?>
<?php include __DIR__ . '/inc/sidebar.php'; ?>

<div class="main-content" id="mainContent">

    <div class="page-heading">
        <h3>Loan Requests</h3>
        <p>Review and manage customer loan requests.</p>
    </div>

    <div class="content-box">

        <div class="table-shell">
            <table class="loan-table">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Account</th>
                        <th>Amount</th>
                        <th>Duration</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($loans && mysqli_num_rows($loans) > 0): ?>

                    <?php while ($row = mysqli_fetch_assoc($loans)): ?>

                        <?php
                        $status = strtolower(trim($row['status'] ?? ''));
                        $badgeClass = 'badge-rejected';

                        if ($status === 'pending') {
                            $badgeClass = 'badge-pending';
                        } elseif ($status === 'approved') {
                            $badgeClass = 'badge-approved';
                        }
                        ?>

                        <tr>
                            <td>
                                <?php echo loanEscape($row['first_name'] . ' ' . $row['last_name']); ?>
                            </td>

                            <td>
                                <?php echo loanEscape($row['account_number']); ?>
                            </td>

                            <td>
                                $<?php echo number_format((float)$row['amount'], 2); ?>
                            </td>

                            <td>
                                <?php echo loanEscape($row['duration']); ?> months
                            </td>

                            <td>
                                <span class="status-badge <?php echo $badgeClass; ?>">
                                    <?php echo loanEscape($status); ?>
                                </span>
                            </td>

                            <td>
                                <?php if ($status === 'pending'): ?>

                                    <div class="action-buttons">
                                        <a href="approve_loan.php?id=<?php echo intval($row['id']); ?>"
                                           class="approve-btn">
                                            Approve
                                        </a>

                                        <a href="reject_loan.php?id=<?php echo intval($row['id']); ?>"
                                           class="reject-btn">
                                            Reject
                                        </a>
                                    </div>

                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6" class="empty-state">
                            No loan requests found for this customer.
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
