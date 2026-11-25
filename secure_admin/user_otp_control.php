
<?php
// ======================================================
// USER OTP CONTROL
// ======================================================

require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../inc/conn.php';

// Safe output helper
function otpPageEscape($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// ======================================================
// UPDATE OTP STATUS
// ======================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {

    $user_id = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
    $otp_required = $_POST['otp_required'] ?? '';
    $searchRedirect = trim($_POST['search'] ?? '');

    if (!$user_id || $user_id <= 0) {

        $_SESSION['error'] = "Invalid customer selected.";

    } elseif (!in_array($otp_required, ['on', 'off'], true)) {

        $_SESSION['error'] = "Invalid OTP setting selected.";

    } else {

        $updateStmt = $conn->prepare("
            UPDATE users
            SET otp_required = ?
            WHERE id = ?
        ");

        if (!$updateStmt) {

            $_SESSION['error'] = "Unable to prepare OTP update.";

        } else {

            $updateStmt->bind_param("si", $otp_required, $user_id);

            if ($updateStmt->execute()) {
                $_SESSION['success'] = "Customer OTP setting updated successfully.";
            } else {
                $_SESSION['error'] = "Unable to update OTP setting.";
            }

            $updateStmt->close();
        }
    }

    $redirectUrl = "user_otp_control.php";

    if ($searchRedirect !== '') {
        $redirectUrl .= "?search=" . urlencode($searchRedirect);
    }

    header("Location: " . $redirectUrl);
    exit();
}

// ======================================================
// SEARCH AND PAGINATION
// ======================================================

$search = trim($_GET['search'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));

$limit = 10;
$start = ($page - 1) * $limit;
$searchPattern = '%' . $search . '%';

// ======================================================
// COUNT CUSTOMERS
// ======================================================

if ($search !== '') {

    $countStmt = $conn->prepare("
        SELECT COUNT(*) AS total
        FROM users
        WHERE first_name LIKE ?
           OR last_name LIKE ?
           OR email LIKE ?
    ");

    if (!$countStmt) {
        die("Unable to prepare customer count.");
    }

    $countStmt->bind_param(
        "sss",
        $searchPattern,
        $searchPattern,
        $searchPattern
    );

} else {

    $countStmt = $conn->prepare("
        SELECT COUNT(*) AS total
        FROM users
    ");

    if (!$countStmt) {
        die("Unable to count customers.");
    }
}

$countStmt->execute();
$countResult = $countStmt->get_result();
$countRow = $countResult->fetch_assoc();

$total = (int)($countRow['total'] ?? 0);
$pages = (int)ceil($total / $limit);

$countStmt->close();

// Keep requested page within valid bounds
if ($pages > 0 && $page > $pages) {
    $page = $pages;
    $start = ($page - 1) * $limit;
}

// ======================================================
// FETCH CUSTOMERS
// ======================================================

if ($search !== '') {

    $usersStmt = $conn->prepare("
        SELECT id, first_name, last_name, email, otp_required
        FROM users
        WHERE first_name LIKE ?
           OR last_name LIKE ?
           OR email LIKE ?
        ORDER BY id DESC
        LIMIT ?, ?
    ");

    if (!$usersStmt) {
        die("Unable to prepare customer list.");
    }

    $usersStmt->bind_param(
        "sssii",
        $searchPattern,
        $searchPattern,
        $searchPattern,
        $start,
        $limit
    );

} else {

    $usersStmt = $conn->prepare("
        SELECT id, first_name, last_name, email, otp_required
        FROM users
        ORDER BY id DESC
        LIMIT ?, ?
    ");

    if (!$usersStmt) {
        die("Unable to prepare customer list.");
    }

    $usersStmt->bind_param("ii", $start, $limit);
}

$usersStmt->execute();
$users = $usersStmt->get_result();

if (!$users) {
    die("Unable to retrieve customers.");
}

// ======================================================
// OTP STATISTICS
// ======================================================

$enabledCount = 0;
$disabledCount = 0;

$statsResult = $conn->query("
    SELECT
        SUM(CASE WHEN otp_required = 'on' THEN 1 ELSE 0 END) AS enabled,
        SUM(CASE WHEN otp_required = 'off' THEN 1 ELSE 0 END) AS disabled
    FROM users
");

if ($statsResult) {
    $stats = $statsResult->fetch_assoc();

    $enabledCount = (int)($stats['enabled'] ?? 0);
    $disabledCount = (int)($stats['disabled'] ?? 0);
}

// ======================================================
// WEBSITE SETTINGS
// ======================================================

$settingsResult = mysqli_query($conn, "SELECT bank_name FROM website LIMIT 1");
$websiteSettings = $settingsResult ? mysqli_fetch_assoc($settingsResult) : [];

$bankName = $websiteSettings['bank_name'] ?? 'Bank';
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<meta name="theme-color" content="#102f55">

<title>User OTP Control | <?php echo otpPageEscape($bankName); ?></title>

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

/* ==========================================
   MAIN LAYOUT
========================================== */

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

/* Footer stays at bottom */

.admin-footer {
    margin-top: auto !important;
    width: 100%;
    flex-shrink: 0;
}

/* Collapsed sidebar */

@media (min-width: 993px) {
    .main-content.full {
        margin-left: 0;
        width: 100%;
    }
}

/* ==========================================
   MAIN WRAPPER
========================================== */

.otp-wrapper {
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
   PAGE HEADING
========================================== */

.otp-top {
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

.total-customers {
    color: #1f4e79;
    font-size: 12px;
    font-weight: 600;
}

/* ==========================================
   SEARCH
========================================== */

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
   OTP SUMMARY
========================================== */

.otp-summary {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px;
    margin-bottom: 25px;
}

.summary-card {
    display: flex;
    align-items: center;
    gap: 17px;
    padding: 20px;
    border: 1px solid #e9eef4;
    border-radius: 12px;
    background: #fbfcfe;
}

.summary-icon {
    width: 48px;
    height: 48px;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 12px;
    font-size: 22px;
    font-weight: 700;
}

.summary-icon.enabled {
    background: #e6f7ee;
    color: #159b68;
}

.summary-icon.disabled {
    background: #fdeaea;
    color: #d9534f;
}

.summary-card h3 {
    margin: 0;
    color: #173b63;
    font-size: 23px;
    font-weight: 700;
}

.summary-card p {
    margin: 4px 0 0;
    color: #778496;
    font-size: 13px;
}

/* ==========================================
   ALERT MESSAGES
========================================== */

.alert-message {
    padding: 13px 16px;
    margin-bottom: 20px;
    border-radius: 9px;
    font-size: 13px;
}

.alert-message.success {
    background: #e6f7ee;
    color: #168452;
}

.alert-message.error {
    background: #fdeaea;
    color: #c83e3e;
}

/* ==========================================
   TABLE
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
    min-width: 850px;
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

/* ==========================================
   CUSTOMER INFORMATION
========================================== */

.customer-name {
    color: #263f5c;
    font-weight: 600;
    white-space: nowrap;
}

.customer-id {
    margin-top: 4px;
    color: #8995a5;
    font-size: 11px;
}

/* ==========================================
   OTP STATUS
========================================== */

.otp-badge {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}

.otp-enabled {
    background: #e6f7ee;
    color: #159b68;
}

.otp-disabled {
    background: #fdeaea;
    color: #d9534f;
}

.otp-unknown {
    background: #eaf3fb;
    color: #1f4e79;
}

/* ==========================================
   ACTION FORM
========================================== */

.action-form {
    display: flex;
    align-items: center;
    gap: 9px;
    white-space: nowrap;
}

.action-form select {
    min-width: 95px;
    height: 38px;
    padding: 0 10px;
    border: 1px solid #d9e3ec;
    border-radius: 8px;
    outline: none;
    background: #fff;
    color: #42566d;
    font-size: 13px;
}

.action-form select:focus {
    border-color: #1f4e79;
}

.save-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 75px;
    min-height: 38px;
    padding: 0 14px;
    border: none;
    border-radius: 8px;
    background: #1f4e79;
    color: #fff;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: .2s ease;
}

.save-btn:hover {
    background: #163a5c;
}

/* ==========================================
   EMPTY STATE
========================================== */

.no-customers {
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

    .otp-wrapper {
        padding: 22px;
    }
}

/* ==========================================
   MOBILE
========================================== */

@media (max-width: 600px) {

    .main-content {
        width: 100% !important;
        margin-left: 0 !important;
        padding: 85px 12px 22px;
    }

    .otp-wrapper {
        width: 100%;
        padding: 17px 12px;
        border-radius: 12px;
    }

    .otp-top {
        align-items: stretch;
        flex-direction: column;
        gap: 17px;
        margin-bottom: 20px;
    }

    .page-heading h2 {
        font-size: 21px;
    }

    .page-heading p {
        font-size: 14px;
        line-height: 1.5;
    }

    .otp-summary {
        grid-template-columns: 1fr;
        gap: 10px;
    }

    .summary-card {
        padding: 15px;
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
// Shared header and sidebar included once
require_once __DIR__ . '/inc/header.php';
require_once __DIR__ . '/inc/sidebar.php';
?>

<main class="main-content" id="mainContent">

    <div class="otp-wrapper">

        <!-- PAGE HEADING AND SEARCH -->

        <div class="otp-top">

            <div class="page-heading">

                <h2><?php echo otpPageEscape($bankName); ?> - User OTP Control</h2>

                <p>Manage one-time password verification for individual customer accounts.</p>

                <span class="total-customers">
                    Total customers: <?php echo number_format($total); ?>
                </span>

            </div>

            <form method="GET" action="user_otp_control.php" class="search-area">

                <input
                    type="search"
                    name="search"
                    placeholder="Search customer name or email..."
                    value="<?php echo otpPageEscape($search); ?>"
                >

                <button type="submit">Search</button>

                <?php if ($search !== ''): ?>

                    <a href="user_otp_control.php" class="clear-search">
                        Clear
                    </a>

                <?php endif; ?>

            </form>

        </div>

        <!-- OTP SUMMARY -->

        <div class="otp-summary">

            <div class="summary-card">

                <div class="summary-icon enabled">
                    ON
                </div>

                <div>
                    <h3><?php echo number_format($enabledCount); ?></h3>
                    <p>Customers with OTP enabled</p>
                </div>

            </div>

            <div class="summary-card">

                <div class="summary-icon disabled">
                    OFF
                </div>

                <div>
                    <h3><?php echo number_format($disabledCount); ?></h3>
                    <p>Customers with OTP disabled</p>
                </div>

            </div>

        </div>

        <!-- SUCCESS MESSAGE -->

        <?php if (isset($_SESSION['success'])): ?>

            <div class="alert-message success">
                <?php
                echo otpPageEscape($_SESSION['success']);
                unset($_SESSION['success']);
                ?>
            </div>

        <?php endif; ?>

        <!-- ERROR MESSAGE -->

        <?php if (isset($_SESSION['error'])): ?>

            <div class="alert-message error">
                <?php
                echo otpPageEscape($_SESSION['error']);
                unset($_SESSION['error']);
                ?>
            </div>

        <?php endif; ?>

        <!-- CUSTOMER OTP TABLE -->

        <div class="table-shell">

            <table class="bank-table">

                <thead>

                    <tr>
                        <th>S/N</th>
                        <th>Customer</th>
                        <th>Email Address</th>
                        <th>OTP Status</th>
                        <th>Manage OTP</th>
                    </tr>

                </thead>

                <tbody>

                <?php if ($total > 0 && $users->num_rows > 0): ?>

                    <?php
                    $sn = $start + 1;

                    while ($u = $users->fetch_assoc()):

                        $otpStatus = strtolower(trim($u['otp_required'] ?? ''));

                        if ($otpStatus === 'on') {
                            $statusClass = 'otp-enabled';
                            $statusText = 'ENABLED';
                        } elseif ($otpStatus === 'off') {
                            $statusClass = 'otp-disabled';
                            $statusText = 'DISABLED';
                        } else {
                            $statusClass = 'otp-unknown';
                            $statusText = 'NOT SET';
                        }
                    ?>

                        <tr>

                            <td>
                                <?php echo $sn++; ?>
                            </td>

                            <td>

                                <div class="customer-name">
                                    <?php
                                    echo otpPageEscape(
                                        trim(
                                            ($u['first_name'] ?? '') . ' ' .
                                            ($u['last_name'] ?? '')
                                        )
                                    );
                                    ?>
                                </div>

                                <div class="customer-id">
                                    Customer ID: #<?php echo (int)$u['id']; ?>
                                </div>

                            </td>

                            <td>
                                <?php echo otpPageEscape($u['email']); ?>
                            </td>

                            <td>

                                <span class="otp-badge <?php echo $statusClass; ?>">
                                    <?php echo $statusText; ?>
                                </span>

                            </td>

                            <td>

                                <form method="POST" class="action-form">

                                    <input
                                        type="hidden"
                                        name="user_id"
                                        value="<?php echo (int)$u['id']; ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="search"
                                        value="<?php echo otpPageEscape($search); ?>"
                                    >

                                    <select name="otp_required" required>

                                        <option value="on"
                                            <?php echo $otpStatus === 'on' ? 'selected' : ''; ?>>
                                            ON
                                        </option>

                                        <option value="off"
                                            <?php echo $otpStatus === 'off' ? 'selected' : ''; ?>>
                                            OFF
                                        </option>

                                    </select>

                                    <button
                                        type="submit"
                                        name="update"
                                        value="1"
                                        class="save-btn"
                                    >
                                        Save
                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5" class="no-customers">
                            No customers found.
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

                    Showing
                    <?php echo min($start + 1, $total); ?>
                    -
                    <?php echo min($start + $limit, $total); ?>
                    of
                    <?php echo number_format($total); ?>
                    customers

                </div>

                <div class="pagination-box">

                    <?php if ($page > 1): ?>

                        <a
                            href="?<?php echo otpPageEscape(http_build_query([
                                'page' => $page - 1,
                                'search' => $search
                            ])); ?>"
                            class="page-link-btn"
                        >
                            Previous
                        </a>

                    <?php endif; ?>

                    <?php for ($i = 1; $i <= $pages; $i++): ?>

                        <a
                            href="?<?php echo otpPageEscape(http_build_query([
                                'page' => $i,
                                'search' => $search
                            ])); ?>"
                            class="page-link-btn <?php echo $i === $page ? 'current-page' : ''; ?>"
                        >
                            <?php echo $i; ?>
                        </a>

                    <?php endfor; ?>

                    <?php if ($page < $pages): ?>

                        <a
                            href="?<?php echo otpPageEscape(http_build_query([
                                'page' => $page + 1,
                                'search' => $search
                            ])); ?>"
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
$usersStmt->close();
?>

</body>
</html>
