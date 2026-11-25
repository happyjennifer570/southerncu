
<?php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../inc/conn.php';
require_once __DIR__ . '/../accounts/process/email_alert.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* =========================
   BANK NAME
========================= */

$bankName = 'Your Bank';

$bankResult = mysqli_query($conn, "SELECT bank_name FROM website LIMIT 1");

if ($bankResult && ($bankRow = mysqli_fetch_assoc($bankResult))) {
    if (!empty($bankRow['bank_name'])) {
        $bankName = $bankRow['bank_name'];
    }
}

$bankName = trim($bankName);

function resetEscape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/* =========================
   CSRF TOKEN
========================= */

if (empty($_SESSION['reset_csrf_token'])) {
    $_SESSION['reset_csrf_token'] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION['reset_csrf_token'];

/* =========================
   SEARCH AND PAGINATION
========================= */

$search = trim($_GET['search'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));

$limit = 10;
$start = ($page - 1) * $limit;

/* =========================
   RESET PASSWORD ACTION
========================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_id'])) {

    $user_id = (int)$_POST['reset_id'];
    $submitted_token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($csrf_token, $submitted_token)) {
        header("Location: reset.php?error=security");
        exit();
    }

    if ($user_id <= 0) {
        header("Location: reset.php?error=1");
        exit();
    }

    // Fetch customer
    $stmt = mysqli_prepare(
        $conn,
        "SELECT id, first_name, last_name, email
         FROM users
         WHERE id = ?
         LIMIT 1"
    );

    if (!$stmt) {
        header("Location: reset.php?error=1");
        exit();
    }

    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if (!$user) {
        header("Location: reset.php?error=1");
        exit();
    }

    // Generate temporary password
    $characters = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789@#$';
    $new_password_plain = '';

    for ($i = 0; $i < 12; $i++) {
        $new_password_plain .= $characters[
            random_int(0, strlen($characters) - 1)
        ];
    }

    // Hash password for customer login
    $password_hash = password_hash($new_password_plain, PASSWORD_DEFAULT);

    if ($password_hash === false) {
        header("Location: reset.php?error=1");
        exit();
    }

    // Save hashed password
    $update = mysqli_prepare(
        $conn,
        "UPDATE users SET password = ? WHERE id = ?"
    );

    if (!$update) {
        header("Location: reset.php?error=1");
        exit();
    }

    mysqli_stmt_bind_param($update, "si", $password_hash, $user_id);
    $updated = mysqli_stmt_execute($update);

    mysqli_stmt_close($update);

    if (!$updated) {
        header("Location: reset.php?error=1");
        exit();
    }

    /*
     * Keep the new plain password temporarily in this admin session.
     * Edit User can display it once, then it is removed from the session.
     * It is NOT stored as plain text in the database.
     */
    if (!isset($_SESSION['reset_passwords']) ||
        !is_array($_SESSION['reset_passwords'])) {
        $_SESSION['reset_passwords'] = [];
    }

    $_SESSION['reset_passwords'][$user_id] = $new_password_plain;

    // Prepare email
    $fullName = trim($user['first_name'] . ' ' . $user['last_name']);
    $safeName = htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8');
    $safePassword = htmlspecialchars($new_password_plain, ENT_QUOTES, 'UTF-8');
    $safeBankName = htmlspecialchars($bankName, ENT_QUOTES, 'UTF-8');

    $body = "
        Dear {$safeName},<br><br>

        Your account password has been reset by the bank administrator.<br><br>

        <b>Your temporary password:</b> {$safePassword}<br><br>

        Please log in and change your password as soon as possible.
        <br><br>

        Thank you,<br>
        {$safeBankName}
    ";

    // Send notification
    sendBankMail(
        $user['email'],
        "Password Reset Notification",
        "Your New Account Password",
        $body
    );

    // Redirect after successful database update
    header("Location: reset.php?success=1");
    exit();
}

/* =========================
   CUSTOMER SEARCH
========================= */

$where = "";
$search_value = '%' . $search . '%';

if ($search !== '') {
    $where = "WHERE first_name LIKE ?
              OR last_name LIKE ?
              OR account_number LIKE ?
              OR email LIKE ?";
}

/* =========================
   COUNT CUSTOMERS
========================= */

$count_sql = "SELECT COUNT(*) AS total FROM users $where";
$count_stmt = mysqli_prepare($conn, $count_sql);

if (!$count_stmt) {
    die("Unable to load customer records.");
}

if ($search !== '') {
    mysqli_stmt_bind_param(
        $count_stmt,
        "ssss",
        $search_value,
        $search_value,
        $search_value,
        $search_value
    );
}

mysqli_stmt_execute($count_stmt);
$count_result = mysqli_stmt_get_result($count_stmt);
$total = (int)(mysqli_fetch_assoc($count_result)['total'] ?? 0);
mysqli_stmt_close($count_stmt);

$pages = (int)ceil($total / $limit);

if ($pages > 0 && $page > $pages) {
    $page = $pages;
    $start = ($page - 1) * $limit;
}

/* =========================
   FETCH CUSTOMERS
========================= */

$list_sql = "SELECT id, first_name, last_name, account_number,
                    email, account_type, balance
             FROM users
             $where
             ORDER BY id DESC
             LIMIT ? OFFSET ?";

$list_stmt = mysqli_prepare($conn, $list_sql);

if (!$list_stmt) {
    die("Unable to load customer records.");
}

if ($search !== '') {
    mysqli_stmt_bind_param(
        $list_stmt,
        "ssssii",
        $search_value,
        $search_value,
        $search_value,
        $search_value,
        $limit,
        $start
    );
} else {
    mysqli_stmt_bind_param($list_stmt, "ii", $limit, $start);
}

mysqli_stmt_execute($list_stmt);
$users = mysqli_stmt_get_result($list_stmt);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reset User Password - <?php echo resetEscape($bankName); ?></title>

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

.reset-wrapper {
    background: #fff;
    border: 1px solid #e7edf3;
    border-radius: 16px;
    padding: 28px;
    box-shadow: 0 12px 35px rgba(31, 78, 121, .07);
    margin-bottom: 25px;
}

.reset-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 18px;
    margin-bottom: 25px;
}

.reset-top h3 {
    margin: 0;
    font-size: 24px;
    font-weight: 700;
    color: #1f4e79;
}

.reset-top p {
    margin: 5px 0 0;
    color: #6c757d;
    font-size: 14px;
}

.search-area {
    display: flex;
    gap: 10px;
}

.search-area input {
    height: 44px;
    min-width: 240px;
    padding: 0 14px;
    border: 1px solid #d9e3ec;
    border-radius: 9px;
    outline: none;
    font-size: 16px;
}

.search-area input:focus {
    border-color: #1f4e79;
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

.alert {
    padding: 14px 16px;
    border-radius: 9px;
    margin-bottom: 20px;
    font-size: 14px;
}

.alert-success {
    background: #e8f7ef;
    color: #176b3a;
    border: 1px solid #bce7cd;
}

.alert-danger {
    background: #fdecec;
    color: #a52834;
    border: 1px solid #f5c6cb;
}

.table-shell {
    width: 100%;
    overflow-x: auto;
}

.bank-table {
    width: 100%;
    min-width: 850px;
    border-collapse: separate;
    border-spacing: 0 9px;
}

.bank-table thead th {
    padding: 14px;
    background: #f7fafd;
    color: #1f4e79;
    font-size: 12px;
    font-weight: 700;
    text-align: left;
    text-transform: uppercase;
    white-space: nowrap;
}

.bank-table tbody tr {
    background: #fff;
    box-shadow: 0 3px 12px rgba(31, 78, 121, .05);
}

.bank-table tbody td {
    padding: 16px 14px;
    font-size: 13px;
    color: #394b5c;
    border-top: 1px solid #edf1f5;
    border-bottom: 1px solid #edf1f5;
}

.bank-table tbody td:first-child {
    border-left: 1px solid #edf1f5;
    border-radius: 8px 0 0 8px;
}

.bank-table tbody td:last-child {
    border-right: 1px solid #edf1f5;
    border-radius: 0 8px 8px 0;
}

.acct-name {
    color: #1f4e79;
    font-weight: 700;
    white-space: nowrap;
}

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

.balance-cell {
    color: #159b80 !important;
    font-weight: 700;
    white-space: nowrap;
}

.reset-form {
    margin: 0;
}

.reset-btn {
    display: inline-block;
    padding: 10px 14px;
    border: none;
    border-radius: 8px;
    background: #1f4e79;
    color: #fff;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    white-space: nowrap;
}

.reset-btn:hover {
    background: #163a5c;
}

.empty-row {
    text-align: center !important;
    padding: 35px !important;
    color: #778899 !important;
}

.pagination-box {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-top: 22px;
}

.page-link-btn {
    display: inline-block;
    padding: 8px 13px;
    border: 1px solid #d9e3ec;
    border-radius: 8px;
    color: #1f4e79;
    text-decoration: none;
    font-size: 13px;
}

.page-link-btn:hover,
.page-link-btn.active {
    background: #1f4e79;
    border-color: #1f4e79;
    color: #fff;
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

    .reset-wrapper {
        padding: 17px 12px;
        border-radius: 12px;
    }

    .reset-top {
        align-items: flex-start;
        flex-direction: column;
    }

    .reset-top h3 {
        font-size: 21px;
    }

    .search-area {
        width: 100%;
        flex-direction: column;
    }

    .search-area input,
    .search-area button {
        width: 100%;
        min-width: 0;
        font-size: 16px;
    }
}
</style>
</head>

<body>

<?php include __DIR__ . '/inc/header.php'; ?>
<?php include __DIR__ . '/inc/sidebar.php'; ?>

<div class="main-content" id="mainContent">

    <div class="reset-wrapper">

        <?php if (($_GET['success'] ?? '') === '1'): ?>
            <div class="alert alert-success">
                <strong>Success!</strong>
                The customer's password has been reset. The new password is available temporarily in Edit User.
                An email notification was also attempted.
            </div>
        <?php endif; ?>

        <?php if (($_GET['error'] ?? '') === '1'): ?>
            <div class="alert alert-danger">
                <strong>Error!</strong>
                The password reset could not be completed. Please check the customer and try again.
            </div>
        <?php endif; ?>

        <?php if (($_GET['error'] ?? '') === 'security'): ?>
            <div class="alert alert-danger">
                <strong>Security check failed.</strong>
                Please refresh the page and try again.
            </div>
        <?php endif; ?>

        <div class="reset-top">
            <div>
                <h3>Reset User Password</h3>
                <p>Admin password management panel</p>
            </div>

            <form method="GET" action="reset.php" class="search-area">
                <input
                    type="text"
                    name="search"
                    placeholder="Search customer..."
                    value="<?php echo resetEscape($search); ?>"
                >
                <button type="submit">Search</button>
            </form>
        </div>

        <div class="table-shell">
            <table class="bank-table">
                <thead>
                    <tr>
                        <th>S/N</th>
                        <th>Acct Name</th>
                        <th>Acct Number</th>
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
                                    <?php echo resetEscape($u['first_name'] . ' ' . $u['last_name']); ?>
                                </div>
                            </td>

                            <td><?php echo resetEscape($u['account_number']); ?></td>

                            <td><?php echo resetEscape($u['email']); ?></td>

                            <td>
                                <span class="type-badge">
                                    <?php echo resetEscape(ucfirst($u['account_type'])); ?>
                                </span>
                            </td>

                            <td class="balance-cell">
                                $<?php echo number_format((float)$u['balance'], 2); ?>
                            </td>

                            <td>
                                <form method="POST" action="reset.php" class="reset-form"
                                      onsubmit="return confirm('Reset the password for this customer?');">

                                    <input type="hidden" name="reset_id"
                                           value="<?php echo (int)$u['id']; ?>">

                                    <input type="hidden" name="csrf_token"
                                           value="<?php echo resetEscape($csrf_token); ?>">

                                    <button type="submit" class="reset-btn">
                                        Reset Password
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>

                <?php else: ?>
                    <tr>
                        <td colspan="7" class="empty-row">
                            No customers found.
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
                        href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>"
                        class="page-link-btn <?php echo ($i === $page) ? 'active' : ''; ?>"
                    >
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>

    </div>

    <?php include __DIR__ . '/inc/footer.php'; ?>

</div>

<?php
mysqli_stmt_close($list_stmt);
?>

</body>
</html>
