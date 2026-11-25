
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../inc/conn.php';

/* =========================
   HELPER
========================= */

function settingsEscape($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/* =========================
   ADMIN PROTECTION
========================= */

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

/* =========================
   CSRF TOKEN
========================= */

if (empty($_SESSION['settings_csrf'])) {
    $_SESSION['settings_csrf'] = bin2hex(random_bytes(32));
}

$errorMessage = '';

/* =========================
   UPDATE SETTINGS
   BANK NAME IS NOT EDITABLE
========================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {

    $csrfToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($csrfToken) ||
        !hash_equals($_SESSION['settings_csrf'], $csrfToken)
    ) {
        $errorMessage = "Your session validation failed. Please refresh the page and try again.";

    } else {

        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');

        if ($email === '' || $phone === '' || $address === '') {
            $errorMessage = "Please complete all settings fields.";

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errorMessage = "Please enter a valid email address.";

        } else {

            $updateStmt = mysqli_prepare(
                $conn,
                "UPDATE website
                 SET email = ?, phone = ?, address = ?
                 WHERE id = 1"
            );

            if (!$updateStmt) {
                $errorMessage = "Unable to prepare the settings update.";

            } else {

                mysqli_stmt_bind_param(
                    $updateStmt,
                    "sss",
                    $email,
                    $phone,
                    $address
                );

                if (mysqli_stmt_execute($updateStmt)) {

                    mysqli_stmt_close($updateStmt);

                    header("Location: settings.php?success=1");
                    exit();

                } else {

                    $errorMessage = "Unable to update website settings.";

                    mysqli_stmt_close($updateStmt);
                }
            }
        }
    }
}

/* =========================
   FETCH WEBSITE SETTINGS
========================= */

$dataResult = mysqli_query(
    $conn,
    "SELECT * FROM website WHERE id = 1 LIMIT 1"
);

$data = $dataResult
    ? mysqli_fetch_assoc($dataResult)
    : null;

if (!$data) {
    $errorMessage = $errorMessage ?: "Website settings could not be found.";
}

/* Preserve submitted editable values after validation errors */
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['update']) &&
    $data
) {
    $data['email'] = $_POST['email'] ?? $data['email'];
    $data['phone'] = $_POST['phone'] ?? $data['phone'];
    $data['address'] = $_POST['address'] ?? $data['address'];
}

?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Website Settings | Admin</title>

<style>
* {
    box-sizing: border-box;
}

html,
body {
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

.page-wrapper {
    width: 100%;
    max-width: 1200px;
    margin: 0 auto 30px;
}

.page-header {
    margin-bottom: 25px;
}

.page-header h2 {
    margin: 0;
    font-size: 26px;
    font-weight: 700;
    color: #1f4e79;
}

.page-header p {
    margin: 7px 0 0;
    color: #6c757d;
    font-size: 14px;
}

.settings-card {
    background: #fff;
    border-radius: 14px;
    padding: 28px;
    border: 1px solid #e4ebf2;
    box-shadow: 0 5px 18px rgba(31, 78, 121, .04);
    max-width: 850px;
}

.settings-card h4 {
    font-size: 17px;
    font-weight: 700;
    margin: 0 0 22px;
    color: #1f4e79;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0 18px;
}

.form-field {
    min-width: 0;
}

.form-field.full-width {
    grid-column: 1 / -1;
}

label {
    font-size: 14px;
    font-weight: 600;
    display: block;
    margin-bottom: 7px;
    color: #34495e;
}

input,
textarea {
    width: 100%;
    border: 1px solid #dce3ea;
    border-radius: 10px;
    padding: 12px;
    margin-bottom: 18px;
    background: #fff;
    color: #333;
    font-family: inherit;
    font-size: 16px;
    outline: none;
    min-width: 0;
}

input {
    height: 46px;
}

textarea {
    min-height: 115px;
    resize: vertical;
}

input:focus,
textarea:focus {
    border-color: #1f4e79;
    box-shadow: 0 0 0 3px rgba(31, 78, 121, .08);
}

/* Bank name is displayed but not editable */
.readonly-field {
    background: #f0f3f6;
    color: #596675;
    cursor: not-allowed;
    border-color: #dce3ea;
}

.readonly-note {
    color: #7a8794;
    font-size: 12px;
    margin: -10px 0 18px;
}

.alert {
    max-width: 850px;
    border-radius: 10px;
    padding: 14px 18px;
    margin-bottom: 20px;
    font-size: 14px;
    font-weight: 600;
}

.alert-success {
    background: #e8f7ef;
    color: #176b3a;
    border: 1px solid #bce7cd;
}

.alert-error {
    background: #fdeaea;
    color: #b42318;
    border: 1px solid #f5c2c0;
}

.form-actions {
    display: flex;
    justify-content: flex-end;
    margin-top: 5px;
}

.save-btn {
    min-height: 48px;
    padding: 12px 24px;
    background: #1f4e79;
    color: #fff;
    border: none;
    border-radius: 10px;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
    transition: .2s ease;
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

    .page-header h2 {
        font-size: 22px;
    }

    .settings-card {
        padding: 20px 16px;
    }

    .form-grid {
        grid-template-columns: 1fr;
        gap: 0;
    }

    .form-field.full-width {
        grid-column: auto;
    }

    .form-actions {
        display: block;
    }

    .save-btn {
        width: 100%;
    }
}
</style>

</head>

<body>

<?php include __DIR__ . '/inc/header.php'; ?>
<?php include __DIR__ . '/inc/sidebar.php'; ?>

<div class="main-content" id="mainContent">

    <div class="page-wrapper">

        <div class="page-header">
            <h2>Website Settings</h2>
            <p>Manage bank information and contact details</p>
        </div>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success">
                Settings updated successfully.
            </div>
        <?php endif; ?>

        <?php if ($errorMessage !== ''): ?>
            <div class="alert alert-error">
                <?php echo settingsEscape($errorMessage); ?>
            </div>
        <?php endif; ?>

        <?php if ($data): ?>

            <div class="settings-card">

                <h4>Bank Information</h4>

                <form method="POST" action="settings.php">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?php echo settingsEscape($_SESSION['settings_csrf']); ?>"
                    >

                    <div class="form-grid">

                        <div class="form-field">
                            <label for="bank_name">Bank Name</label>

                            <input
                                type="text"
                                id="bank_name"
                                value="<?php echo settingsEscape($data['bank_name'] ?? ''); ?>"
                                class="readonly-field"
                                readonly
                                aria-readonly="true"
                            >

                            <p class="readonly-note">
                                Bank name cannot be changed from this page.
                            </p>
                        </div>

                        <div class="form-field">
                            <label for="email">Email Address</label>

                            <input
                                type="email"
                                id="email"
                                name="email"
                                value="<?php echo settingsEscape($data['email'] ?? ''); ?>"
                                required
                            >
                        </div>

                        <div class="form-field">
                            <label for="phone">Phone Number</label>

                            <input
                                type="text"
                                id="phone"
                                name="phone"
                                value="<?php echo settingsEscape($data['phone'] ?? ''); ?>"
                                required
                            >
                        </div>

                        <div class="form-field full-width">
                            <label for="address">Bank Address</label>

                            <textarea
                                id="address"
                                name="address"
                                required
                            ><?php echo settingsEscape($data['address'] ?? ''); ?></textarea>
                        </div>

                    </div>

                    <div class="form-actions">
                        <button
                            type="submit"
                            name="update"
                            class="save-btn"
                        >
                            Update Settings
                        </button>
                    </div>

                </form>

            </div>

        <?php endif; ?>

    </div>

    <?php include __DIR__ . '/inc/footer.php'; ?>

</div>

</body>
</html>
