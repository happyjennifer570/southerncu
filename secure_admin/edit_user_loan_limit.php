
<?php
session_start();

require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../inc/conn.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("User not selected");
}

$user_id = (int) $_GET['id'];

/* FETCH USER */
$userStmt = mysqli_prepare($conn, "SELECT * FROM users WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($userStmt, "i", $user_id);
mysqli_stmt_execute($userStmt);
$userQ = mysqli_stmt_get_result($userStmt);
$user = mysqli_fetch_assoc($userQ);
mysqli_stmt_close($userStmt);

if (!$user) {
    die("User not found");
}

/* FETCH DEFAULT LOAN SETTINGS */
$settingsQ = mysqli_query($conn, "SELECT * FROM loan_settings LIMIT 1");
$settings = $settingsQ ? mysqli_fetch_assoc($settingsQ) : [];

$defaultMin = $settings['min_amount'] ?? 0;
$defaultMax = $settings['max_amount'] ?? 0;

/* ESCAPE OUTPUT */
function loanLimitEscape($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>User Loan Limit</title>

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

.loan-wrapper {
    width: 100%;
    max-width: 850px;
    margin: 0 auto 30px;
}

.top-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
    flex-wrap: wrap;
    gap: 15px;
}

.top-bar h3 {
    margin: 0;
    font-size: 25px;
    font-weight: 700;
    color: #1f4e79;
}

.top-bar p {
    margin: 5px 0 0;
    color: #6c757d;
    overflow-wrap: anywhere;
}

.back-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: #1f4e79;
    color: #fff;
    padding: 10px 18px;
    border-radius: 10px;
    text-decoration: none;
    font-weight: 600;
    white-space: nowrap;
}

.back-btn:hover {
    background: #163a5c;
}

.loan-card {
    background: #fff;
    padding: 30px;
    border-radius: 18px;
    box-shadow: 0 10px 35px rgba(31,78,121,.08);
    border: 1px solid #e7edf3;
}

.loan-card h4 {
    margin: 0;
    color: #1f4e79;
    font-size: 19px;
}

.default-box {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin: 25px 0;
}

.limit-item {
    background: #f8fbfe;
    padding: 20px;
    border-radius: 14px;
    border: 1px solid #e8eef5;
    min-width: 0;
}

.limit-item span {
    display: block;
    font-size: 13px;
    color: #6c757d;
    margin-bottom: 8px;
}

.limit-item h2 {
    margin: 0;
    font-size: 28px;
    color: #1f4e79;
    font-weight: 700;
    overflow-wrap: anywhere;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: #1f4e79;
}

.form-control {
    display: block;
    width: 100%;
    height: 50px;
    padding: 0 15px;
    border: 1px solid #dbe4ee;
    border-radius: 12px;
    outline: none;
    background: #fff;
    color: #333;
    font-size: 16px;
}

.form-control:focus {
    border-color: #1f4e79;
    box-shadow: 0 0 0 3px rgba(31,78,121,.1);
}

.save-btn {
    width: 100%;
    min-height: 52px;
    border: none;
    background: #1f4e79;
    color: #fff;
    font-size: 15px;
    font-weight: 700;
    border-radius: 12px;
    cursor: pointer;
    margin-top: 10px;
}

.save-btn:hover {
    background: #163a5c;
}

.main-content > .admin-footer {
    width: 100%;
    margin-top: auto;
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

    .loan-card {
        padding: 20px 16px;
    }

    .top-bar h3 {
        font-size: 22px;
    }

    .default-box {
        grid-template-columns: 1fr;
        gap: 14px;
    }

    .limit-item h2 {
        font-size: 25px;
    }

    .back-btn {
        width: 100%;
    }
}
</style>
</head>

<body>

<?php include __DIR__ . '/inc/header.php'; ?>
<?php include __DIR__ . '/inc/sidebar.php'; ?>

<div class="main-content" id="mainContent">

    <div class="loan-wrapper">

        <div class="top-bar">
            <div>
                <h3>User Loan Limit</h3>

                <p>
                    <?php
                    echo loanLimitEscape($user['first_name'] . ' ' . $user['last_name']);
                    ?>
                    |
                    <?php echo loanLimitEscape($user['account_number']); ?>
                </p>
            </div>

            <a href="user_loan_settings.php" class="back-btn">
                Back
            </a>
        </div>

        <div class="loan-card">

            <h4>Default Bank Limits</h4>

            <div class="default-box">

                <div class="limit-item">
                    <span>Minimum Loan</span>
                    <h2>$<?php echo number_format((float)$defaultMin, 2); ?></h2>
                </div>

                <div class="limit-item">
                    <span>Maximum Loan</span>
                    <h2>$<?php echo number_format((float)$defaultMax, 2); ?></h2>
                </div>

            </div>

            <form method="POST" action="process/update_user_loan_limit.php">

                <input
                    type="hidden"
                    name="user_id"
                    value="<?php echo (int)$user['id']; ?>"
                >

                <div class="form-group">
                    <label for="loan_min">Custom Minimum Loan</label>

                    <input
                        type="number"
                        step="0.01"
                        min="0"
                        id="loan_min"
                        name="loan_min"
                        class="form-control"
                        value="<?php echo loanLimitEscape($user['loan_min'] ?? ''); ?>"
                        placeholder="Leave empty to use default"
                    >
                </div>

                <div class="form-group">
                    <label for="loan_max">Custom Maximum Loan</label>

                    <input
                        type="number"
                        step="0.01"
                        min="0"
                        id="loan_max"
                        name="loan_max"
                        class="form-control"
                        value="<?php echo loanLimitEscape($user['loan_max'] ?? ''); ?>"
                        placeholder="Leave empty to use default"
                    >
                </div>

                <button type="submit" class="save-btn">
                    Update Loan Limit
                </button>

            </form>

        </div>

    </div>

    <?php include __DIR__ . '/inc/footer.php'; ?>

</div>

</body>
</html>
