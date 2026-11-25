<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/inc/auth_check.php';
require_once __DIR__ . '/../inc/conn.php';
require_once __DIR__ . '/../inc/currency.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$user_id = (int) $_SESSION['user_id'];

function loanOverviewEscape($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/* CUSTOMER */
$userStmt = $conn->prepare("
    SELECT first_name, last_name, loan_min, loan_max, currency
    FROM users
    WHERE id = ?
    LIMIT 1
");

$userStmt->bind_param("i", $user_id);
$userStmt->execute();
$user = $userStmt->get_result()->fetch_assoc();
$userStmt->close();

if (!$user) {
    die("Customer account not found.");
}

$currencyRaw = (string)($user['currency'] ?? '');

/* ACTIVE LOAN */
$loanStmt = $conn->prepare("
    SELECT *
    FROM loans
    WHERE user_id = ?
    AND status IN ('pending', 'approved')
    AND remaining_balance > 0
    ORDER BY id DESC
    LIMIT 1
");

$loanStmt->bind_param("i", $user_id);
$loanStmt->execute();
$loan = $loanStmt->get_result()->fetch_assoc();
$loanStmt->close();

if ($loan) {
    if (
        (float)$loan['remaining_balance'] <= 0 ||
        strtolower(trim($loan['status'])) === 'completed'
    ) {
        $loan = null;
    }
}

/* LOAN HISTORY */
$historyStmt = $conn->prepare("
    SELECT *
    FROM loans
    WHERE user_id = ?
    ORDER BY id DESC
");

$historyStmt->bind_param("i", $user_id);
$historyStmt->execute();
$historyQ = $historyStmt->get_result();

/* COMPLETED LOAN COUNT */
$countStmt = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM loans
    WHERE user_id = ?
    AND LOWER(TRIM(status)) = 'completed'
");

$countStmt->bind_param("i", $user_id);
$countStmt->execute();
$countResult = $countStmt->get_result()->fetch_assoc();
$countStmt->close();

$completedCount = (int)($countResult['total'] ?? 0);
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>My Loans</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

<style>
* {
    box-sizing: border-box;
}

body {
    background: #f4f6f9;
    font-family: 'Segoe UI', Arial, sans-serif;
    margin: 0;
}

/* MAIN LAYOUT */
.main {
    margin-top: 20px;
    margin-left: 240px;
    padding: 20px;
    min-height: 70vh;
    transition: .3s ease;
}

.sidebar.collapsed ~ .main {
    margin-left: 0;
}

/* CONTENT WIDTH */
.loan-wrapper {
    width: 100%;
    max-width: 1100px;
    margin: 0 auto;
}

/* LOAN BOX */
.loan-box {
    background: #fff;
    padding: 25px;
    border-radius: 15px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.08);
    margin-bottom: 20px;
}

.loan-title {
    color: #1f4e79;
    font-weight: 700;
    margin-bottom: 20px;
}

/* STATUS */
.status {
    display: inline-block;
    padding: 6px 14px;
    border-radius: 20px;
    color: #fff;
    font-size: 12px;
    font-weight: 600;
}

.pending {
    background: #f39c12;
}

.approved {
    background: #2ecc71;
}

.completed {
    background: #1f4e79;
}

/* PROGRESS */
.progress {
    height: 12px;
    border-radius: 20px;
    overflow: hidden;
}

/* BUTTONS */
.repay-btn {
    background: #1abc9c;
    color: #fff;
    border: none;
    padding: 12px;
    border-radius: 10px;
    width: 100%;
    font-weight: 600;
    cursor: pointer;
}

.repay-btn:hover {
    background: #16a085;
}

.apply-btn {
    display: inline-block;
    background: #1f4e79;
    color: #fff;
    border: none;
    padding: 12px 25px;
    border-radius: 10px;
    font-weight: 600;
    text-decoration: none;
}

.apply-btn:hover {
    background: #163a5c;
    color: #fff;
}

/* TABLE */
.table-responsive {
    width: 100%;
}

.table {
    vertical-align: middle;
    min-width: 600px;
}

/* MOBILE */
@media(max-width: 992px) {
    .main {
        margin-left: 0;
        width: 100%;
    }
}

@media(max-width: 600px) {
    .main {
        padding: 12px 12px 110px;
        margin-top: 10px;
    }

    .loan-box {
        padding: 18px 15px;
        border-radius: 12px;
    }

    .loan-title {
        font-size: 19px;
    }
}
</style>

</head>

<body>

<!-- HEADER -->
<?php include("inc/header.php"); ?>

<!-- SIDEBAR -->
<?php include("inc/sidebar.php"); ?>

<!-- MAIN CONTENT -->
<div class="main" id="main">

    <div class="loan-wrapper">

        <!-- ACTIVE LOAN OVERVIEW -->
        <div class="loan-box">

            <h4 class="loan-title">Loan Overview</h4>

            <?php if ($loan): ?>

                <?php
                $total = (float)$loan['total_payable'];
                $remaining = (float)$loan['remaining_balance'];

                $progress = ($total > 0)
                    ? (($total - $remaining) / $total) * 100
                    : 0;

                $progress = max(0, min(100, $progress));

                $statusClean = strtolower(trim($loan['status']));

                $statusClass = in_array(
                    $statusClean,
                    ['pending', 'approved', 'completed'],
                    true
                ) ? $statusClean : 'pending';
                ?>

                <p>
                    <strong>Name:</strong>
                    <?php
                    echo loanOverviewEscape(
                        $user['first_name'] . ' ' . $user['last_name']
                    );
                    ?>
                </p>

                <p>
                    <strong>Loan Amount:</strong>
                    <?php echo loanOverviewEscape(moneyText((float)$loan['amount'], $currencyRaw)); ?>
                </p>

                <p>
                    <strong>Total Payable:</strong>
                    <?php echo loanOverviewEscape(moneyText($total, $currencyRaw)); ?>
                </p>

                <p>
                    <strong>Remaining:</strong>
                    <?php echo loanOverviewEscape(moneyText($remaining, $currencyRaw)); ?>
                </p>

                <p>
                    <strong>Monthly:</strong>
                    <?php echo loanOverviewEscape(moneyText((float)$loan['monthly_payment'], $currencyRaw)); ?>
                </p>

                <p>
                    <strong>Status:</strong>

                    <span class="status <?php echo $statusClass; ?>">
                        <?php echo loanOverviewEscape(ucfirst($statusClean)); ?>
                    </span>
                </p>

                <div class="progress mb-3">
                    <div
                        class="progress-bar bg-success"
                        role="progressbar"
                        style="width: <?php echo $progress; ?>%;"
                        aria-valuenow="<?php echo round($progress); ?>"
                        aria-valuemin="0"
                        aria-valuemax="100">
                    </div>
                </div>

                <p><?php echo round($progress); ?>% repaid</p>

                <?php if ($statusClean === 'approved' && $remaining > 0): ?>

                    <form method="POST" action="process/repay_loan.php">

                        <input
                            type="hidden"
                            name="loan_id"
                            value="<?php echo (int)$loan['id']; ?>">

                        <button type="submit" class="repay-btn">
                            Repay Loan
                        </button>

                    </form>

                <?php endif; ?>

            <?php else: ?>

                <div class="text-center py-3">

                    <h5>No Active Loan</h5>

                    <p class="text-muted">
                        You currently have no active loan.
                    </p>

                    <a href="apply_loan.php" class="apply-btn">
                        <i class="bi bi-plus-circle me-1"></i>
                        Apply for Loan
                    </a>

                </div>

            <?php endif; ?>

        </div>

        <!-- LOAN HISTORY -->
        <div class="loan-box">

            <h4 class="loan-title">Loan History</h4>

            <?php if ($completedCount > 0): ?>

                <div class="table-responsive">

                    <table class="table table-hover">

                        <thead>
                            <tr>
                                <th>Amount</th>
                                <th>Duration</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Date</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php while ($row = mysqli_fetch_assoc($historyQ)): ?>

                                <?php
                                if (strtolower(trim($row['status'])) !== 'completed') {
                                    continue;
                                }
                                ?>

                                <tr>

                                    <td>
                                        <?php echo loanOverviewEscape(moneyText((float)$row['amount'], $currencyRaw)); ?>
                                    </td>

                                    <td>
                                        <?php echo (int)$row['duration']; ?> months
                                    </td>

                                    <td>
                                        <?php echo loanOverviewEscape(moneyText((float)$row['total_payable'], $currencyRaw)); ?>
                                    </td>

                                    <td>
                                        <span class="status completed">
                                            Completed
                                        </span>
                                    </td>

                                    <td>
                                        <?php
                                        echo date(
                                            "d M Y",
                                            strtotime($row['created_at'])
                                        );
                                        ?>
                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        </tbody>

                    </table>

                </div>

            <?php else: ?>

                <p class="text-muted">
                    No loan history available.
                </p>

            <?php endif; ?>

        </div>

    </div>

</div><br><br></br>

<!-- MOBILE BOTTOM NAVIGATION -->
<?php require_once __DIR__ . "/inc/mobile_nav.php"; ?>

<!-- FOOTER -->
<?php include("inc/footer.php"); ?>

</body>
</html>
<?php
$historyStmt->close();
?>