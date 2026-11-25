
<?php
// Protect dashboard and connect to database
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

// Error reporting (local development only)
error_reporting(E_ALL);
ini_set('display_errors', 1);

/* SAFE COUNT */
function safeCount($conn, $query) {
    $result = mysqli_query($conn, $query);

    if (!$result) {
        return 0;
    }

    $row = mysqli_fetch_assoc($result);
    mysqli_free_result($result);

    return (int)($row['total'] ?? 0);
}

/* USERS */
$totalUsers = safeCount($conn, "
    SELECT COUNT(*) AS total FROM users
");

/* TOTAL TRANSFERS */
$totalTransfers = safeCount($conn, "
    SELECT COUNT(*) AS total FROM transfer_requests
");

/* PENDING TRANSFERS */
$totalPendingTransfers = safeCount($conn, "
    SELECT COUNT(*) AS total
    FROM transfer_requests
    WHERE status='pending'
");

/* SUCCESSFUL TRANSFERS */
$totalSuccessfulTransfers = safeCount($conn, "
    SELECT COUNT(*) AS total
    FROM transfer_requests
    WHERE status='successful'
");

/* FAILED TRANSFERS */
$totalFailedTransfers = safeCount($conn, "
    SELECT COUNT(*) AS total
    FROM transfer_requests
    WHERE status='failed'
");

/* TOTAL CREDITS */
$totalCredits = safeCount($conn, "
    SELECT COUNT(*) AS total
    FROM transactions
    WHERE transaction_type='credit'
");

/* TOTAL DEBITS */
$totalDebits = safeCount($conn, "
    SELECT COUNT(*) AS total
    FROM transactions
    WHERE transaction_type='debit'
");

/* LOANS */
$totalPendingLoans = safeCount($conn, "
    SELECT COUNT(*) AS total
    FROM loans
    WHERE status='pending'
");

$totalApprovedLoans = safeCount($conn, "
    SELECT COUNT(*) AS total
    FROM loans
    WHERE status='approved'
");

$totalRejectedLoans = safeCount($conn, "
    SELECT COUNT(*) AS total
    FROM loans
    WHERE status='rejected'
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#102f55">

    <title>Admin Dashboard | <?php echo $bankName; ?></title>

    <style>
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

        /* MAIN DASHBOARD CONTENT */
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

        /* Push footer to bottom */
        .admin-footer {
            margin-top: auto !important;
            width: 100%;
            flex-shrink: 0;
        }

        /* Expand dashboard when desktop sidebar is collapsed */
        @media (min-width: 993px) {
            .main-content.full {
                margin-left: 0;
                width: 100%;
            }
        }

        /* PAGE HEADING */
        .page-heading {
            margin-bottom: 25px;
        }

        .page-heading h2 {
            margin: 0 0 7px;
            color: #173b63;
            font-size: 25px;
            font-weight: 700;
        }

        .page-heading p {
            margin: 0;
            color: #778496;
            font-size: 14px;
        }

        /* DASHBOARD CARDS */
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 20px;
            width: 100%;
        }

        .card-box {
            min-width: 0;
            background: #fff;
            padding: 24px;
            border-radius: 12px;
            border: 1px solid #e9eef4;
            box-shadow: 0 5px 18px rgba(25, 48, 75, .05);
            transition: transform .2s ease, box-shadow .2s ease;
        }

        .card-box:hover {
            transform: translateY(-3px);
            box-shadow: 0 9px 24px rgba(25, 48, 75, .09);
        }

        .card-box h5 {
            margin: 0 0 15px;
            color: #607086;
            font-size: 14px;
            font-weight: 600;
        }

        .card-box p {
            margin: 0;
            color: #159b82;
            font-size: 28px;
            font-weight: 700;
            overflow-wrap: anywhere;
        }

        /* SMALLER DESKTOP */
        @media (max-width: 1200px) {
            .dashboard-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .main-content {
                padding-left: 22px;
                padding-right: 22px;
            }
        }

        /* TABLETS */
        @media (max-width: 992px) {
            .main-content {
                margin-left: 0 !important;
                width: 100% !important;
                max-width: 100%;
                padding: 90px 18px 0;
            }

            .dashboard-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        /* MOBILE PHONES */
        @media (max-width: 600px) {
            .main-content {
                width: 100% !important;
                margin-left: 0 !important;
                padding: 85px 13px 0;
            }

            .dashboard-grid {
                grid-template-columns: minmax(0, 1fr);
                gap: 14px;
            }

            .page-heading h2 {
                font-size: 21px;
            }

            .page-heading p {
                font-size: 13px;
                line-height: 1.5;
            }

            .card-box {
                width: 100%;
                min-width: 0;
                padding: 19px;
            }

            .card-box p {
                font-size: 25px;
            }
        }
    </style>
</head>

<body>

<?php
// Shared header and sidebar
require_once __DIR__ . '/inc/header.php';
require_once __DIR__ . '/inc/sidebar.php';
?>

<main class="main-content" id="mainContent">

    <div class="page-heading">
        <h2><?php echo $bankName; ?> Admin Dashboard</h2>
        <p>Overview of your banking administration activities.</p>
    </div>

    <div class="dashboard-grid">

        <div class="card-box">
            <h5>Total Users</h5>
            <p><?php echo number_format($totalUsers); ?></p>
        </div>

        <div class="card-box">
            <h5>Total Transfers</h5>
            <p><?php echo number_format($totalTransfers); ?></p>
        </div>

        <div class="card-box">
            <h5>Successful Transfers</h5>
            <p><?php echo number_format($totalSuccessfulTransfers); ?></p>
        </div>

        <div class="card-box">
            <h5>Pending Transfers</h5>
            <p><?php echo number_format($totalPendingTransfers); ?></p>
        </div>

        <div class="card-box">
            <h5>Failed Transfers</h5>
            <p><?php echo number_format($totalFailedTransfers); ?></p>
        </div>

        <div class="card-box">
            <h5>Total Credits</h5>
            <p><?php echo number_format($totalCredits); ?></p>
        </div>

        <div class="card-box">
            <h5>Total Debits</h5>
            <p><?php echo number_format($totalDebits); ?></p>
        </div>

        <div class="card-box">
            <h5>Pending Loans</h5>
            <p><?php echo number_format($totalPendingLoans); ?></p>
        </div>

        <div class="card-box">
            <h5>Approved Loans</h5>
            <p><?php echo number_format($totalApprovedLoans); ?></p>
        </div>

        <div class="card-box">
            <h5>Rejected Loans</h5>
            <p><?php echo number_format($totalRejectedLoans); ?></p>
        </div>

    </div>

    <!-- SHARED FOOTER -->
    <?php require_once __DIR__ . '/inc/footer.php'; ?>

</main>

</body>
</html>
