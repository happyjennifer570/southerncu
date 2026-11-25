
<?php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../inc/conn.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

/* GET CURRENT LOAN SETTINGS */
$settingsQ = mysqli_query($conn, "SELECT * FROM loan_settings LIMIT 1");
$settings = $settingsQ ? (mysqli_fetch_assoc($settingsQ) ?: []) : [];

/* DEFAULTS */
$min = $settings['min_amount'] ?? 0;
$max = $settings['max_amount'] ?? 0;

function loanSettingsEscape($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Loan Settings</title>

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

.settings-wrapper {
    width: 100%;
    max-width: 700px;
    margin: 0 auto;
}

.settings-card {
    background: #fff;
    padding: 35px;
    border-radius: 16px;
    box-shadow: 0 8px 25px rgba(31, 78, 121, .06);
    border: 1px solid #e7edf3;
}

.settings-top {
    margin-bottom: 25px;
}

.settings-top h2 {
    margin: 0;
    font-size: 27px;
    font-weight: 700;
    color: #1f4e79;
}

.settings-top p {
    margin: 7px 0 0;
    color: #6c757d;
    font-size: 14px;
}

.info-box {
    background: #f8fbfe;
    border: 1px solid #e7edf3;
    padding: 18px;
    border-radius: 12px;
    margin-bottom: 25px;
}

.info-box p {
    margin: 0;
    font-size: 14px;
    color: #6c757d;
    line-height: 1.7;
}

.form-group {
    margin-bottom: 22px;
}

.form-group label {
    display: block;
    margin-bottom: 9px;
    font-size: 14px;
    font-weight: 600;
    color: #1f4e79;
}

.form-control {
    display: block;
    width: 100%;
    height: 52px;
    padding: 0 15px;
    border: 1px solid #d9e3ec;
    border-radius: 10px;
    outline: none;
    font-family: inherit;
    font-size: 16px;
    background: #fff;
    color: #344054;
    transition: .2s ease;
}

.form-control:focus {
    border-color: #1f4e79;
    box-shadow: 0 0 0 3px rgba(31, 78, 121, .08);
}

.save-btn {
    width: 100%;
    min-height: 52px;
    border: none;
    background: #1f4e79;
    color: #fff;
    border-radius: 10px;
    font-size: 15px;
    font-weight: 700;
    cursor: pointer;
    transition: .2s ease;
}

.save-btn:hover {
    background: #163a5c;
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

    .settings-card {
        padding: 22px 18px;
        border-radius: 12px;
    }

    .settings-top h2 {
        font-size: 23px;
    }
}
</style>
</head>

<body>

<?php include __DIR__ . '/inc/header.php'; ?>
<?php include __DIR__ . '/inc/sidebar.php'; ?>

<div class="main-content" id="mainContent">

    <div class="settings-wrapper">

        <div class="settings-card">

            <div class="settings-top">
                <h2>Loan Settings</h2>
                <p>Manage default loan limits for all users.</p>
            </div>

            <div class="info-box">
                <p>
                    These limits serve as the default loan application range for all customers.
                    Individual user loan limits can still be customized separately from the
                    User Loan Limits section.
                </p>
            </div>

            <form method="POST" action="process/update_loan_settings.php">

                <div class="form-group">
                    <label for="min_amount">Minimum Loan Amount</label>

                    <input
                        type="number"
                        step="0.01"
                        min="0"
                        name="min_amount"
                        id="min_amount"
                        class="form-control"
                        value="<?php echo loanSettingsEscape($min); ?>"
                        required>
                </div>

                <div class="form-group">
                    <label for="max_amount">Maximum Loan Amount</label>

                    <input
                        type="number"
                        step="0.01"
                        min="0"
                        name="max_amount"
                        id="max_amount"
                        class="form-control"
                        value="<?php echo loanSettingsEscape($max); ?>"
                        required>
                </div>

                <button type="submit" class="save-btn">
                    Update Loan Settings
                </button>

            </form>

        </div>

    </div>

    <?php include __DIR__ . '/inc/footer.php'; ?>

</div>

</body>
</html>
