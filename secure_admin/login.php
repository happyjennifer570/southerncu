
<?php
session_start();

// Redirect if already logged in
if (!empty($_SESSION['admin_id'])) {
    header("Location: dashboard.php");
    exit();
}

// Database connection for website name
require_once __DIR__ . '/../inc/conn.php';

$settingsQ = mysqli_query($conn, "SELECT bank_name FROM website LIMIT 1");
$settings = $settingsQ ? (mysqli_fetch_assoc($settingsQ) ?: []) : [];

$bankName = htmlspecialchars(
    $settings['bank_name'] ?? 'Bank',
    ENT_QUOTES,
    'UTF-8'
);

// Read login messages
$error = $_GET['error'] ?? '';
$timeout = $_GET['timeout'] ?? '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Admin Login | <?php echo $bankName; ?></title>

<style>
* {
    box-sizing: border-box;
}

html, body {
    min-height: 100%;
    margin: 0;
}

body {
    min-height: 100vh;
    display: flex;
    flex-direction: column;
    background: #f4f6f9;
    font-family: 'Segoe UI', Arial, sans-serif;
    color: #344054;
}

/* HEADER */
.login-header {
    width: 100%;
    min-height: 75px;
    background: #123b68;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 6%;
    box-shadow: 0 3px 12px rgba(0,0,0,.10);
}

.brand-area {
    display: flex;
    align-items: center;
    gap: 12px;
    min-width: 0;
}

.brand-icon {
    width: 42px;
    height: 42px;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(255,255,255,.14);
    border: 1px solid rgba(255,255,255,.2);
    border-radius: 10px;
    color: #fff;
    font-size: 22px;
}

.brand-name {
    color: #fff;
    font-size: 19px;
    font-weight: 700;
    letter-spacing: .2px;
    overflow-wrap: anywhere;
}

.header-label {
    color: #d6e4f3;
    font-size: 12px;
    font-weight: 500;
}

/* MAIN */
.login-main {
    flex: 1;
    width: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 45px 18px;
}

.login-card {
    width: 100%;
    max-width: 430px;
    padding: 38px 34px;
    background: #fff;
    border-radius: 16px;
    border: 1px solid #e7edf3;
    box-shadow: 0 12px 35px rgba(31,78,121,.09);
}

.login-symbol {
    width: 58px;
    height: 58px;
    margin: 0 auto 18px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #eaf2fa;
    color: #1f4e79;
    border-radius: 15px;
    font-size: 27px;
}

.login-card h3 {
    color: #1f4e79;
    font-weight: 700;
    font-size: 25px;
    margin: 0 0 8px;
    text-align: center;
}

.login-subtitle {
    color: #7b8794;
    text-align: center;
    font-size: 14px;
    line-height: 1.6;
    margin-bottom: 28px;
}

.form-group {
    margin-bottom: 21px;
}

.form-label {
    display: block;
    font-weight: 600;
    color: #344054;
    font-size: 14px;
    margin-bottom: 8px;
}

.form-control {
    width: 100%;
    min-height: 50px;
    padding: 0 14px;
    border: 1px solid #d9e3ec;
    border-radius: 9px;
    background: #fff;
    color: #344054;
    font-family: inherit;
    font-size: 16px;
    outline: none;
    transition: .2s ease;
}

.form-control:focus {
    border-color: #1f4e79;
    box-shadow: 0 0 0 3px rgba(31,78,121,.10);
}

/* PASSWORD EYE */
.password-wrapper {
    position: relative;
}

.password-wrapper .form-control {
    padding-right: 52px;
}

.password-toggle {
    position: absolute;
    top: 50%;
    right: 13px;
    transform: translateY(-50%);
    width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
    border: none;
    background: transparent;
    color: #64748b;
    cursor: pointer;
    font-size: 19px;
    border-radius: 6px;
}

.password-toggle:hover {
    background: #f0f4f8;
    color: #1f4e79;
}

.password-toggle:focus-visible {
    outline: 2px solid #1f4e79;
    outline-offset: 2px;
}

/* LOGIN BUTTON */
.btn-login {
    width: 100%;
    min-height: 51px;
    background: #1f4e79;
    color: #fff;
    border: none;
    border-radius: 9px;
    font-weight: 700;
    font-family: inherit;
    font-size: 16px;
    cursor: pointer;
    transition: .2s ease;
}

.btn-login:hover {
    background: #163b5d;
}

.btn-login:active {
    transform: scale(.99);
}

/* ALERTS */
.alert {
    padding: 13px 15px;
    border-radius: 9px;
    font-size: 13px;
    line-height: 1.6;
    margin-bottom: 20px;
}

.alert-warning {
    background: #fff7e6;
    color: #946200;
    border: 1px solid #f5dfaa;
}

.alert-danger {
    background: #fff0f0;
    color: #b42318;
    border: 1px solid #f5caca;
}

/* FOOTER */
.login-footer {
    width: 100%;
    min-height: 65px;
    padding: 18px 6%;
    background: #fff;
    border-top: 1px solid #e7edf3;
    display: flex;
    align-items: center;
    justify-content: center;
    text-align: center;
}

.login-footer p {
    margin: 0;
    color: #7b8794;
    font-size: 12px;
    line-height: 1.6;
}

/* MOBILE */
@media (max-width: 600px) {
    .login-header {
        min-height: 68px;
        padding: 0 17px;
    }

    .brand-icon {
        width: 38px;
        height: 38px;
        font-size: 19px;
    }

    .brand-name {
        font-size: 16px;
    }

    .header-label {
        display: none;
    }

    .login-main {
        padding: 30px 14px;
    }

    .login-card {
        padding: 30px 22px;
        border-radius: 13px;
    }

    .login-card h3 {
        font-size: 23px;
    }

    .login-footer {
        padding: 16px 12px;
    }
}
</style>
</head>

<body>

<!-- HEADER -->
<header class="login-header">
    <div class="brand-area">
        <div class="brand-icon">&#128737;</div>

        <div class="brand-name">
            <?php echo $bankName; ?>
        </div>
    </div>

    <div class="header-label">
        Secure Administration Portal
    </div>
</header>

<!-- LOGIN CONTENT -->
<main class="login-main">

    <div class="login-card">

        <div class="login-symbol">
            &#128274;
        </div>

        <h3>Admin Login</h3>

        <p class="login-subtitle">
            Sign in to access the administration panel
        </p>

        <?php if ($timeout === '1') { ?>
            <div class="alert alert-warning" role="alert">
                <strong>Session expired!</strong><br>
                You have been logged out because of inactivity.
                Please log in again to continue.
            </div>
        <?php } ?>

        <?php if ($error === '1') { ?>
            <div class="alert alert-danger" role="alert">
                Invalid username or password. Please try again.
            </div>
        <?php } ?>

        <form method="POST" action="process/admin_login_process.php">

            <div class="form-group">
                <label for="username" class="form-label">
                    Username
                </label>

                <input
                    type="text"
                    id="username"
                    name="username"
                    class="form-control"
                    placeholder="Enter your username"
                    autocomplete="username"
                    required
                >
            </div>

            <div class="form-group">
                <label for="password" class="form-label">
                    Password
                </label>

                <div class="password-wrapper">
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="form-control"
                        placeholder="Enter your password"
                        autocomplete="current-password"
                        required
                    >

                    <button
                        type="button"
                        class="password-toggle"
                        id="togglePassword"
                        aria-label="Show password"
                        aria-pressed="false"
                        title="Show password"
                    >
                        &#128065;
                    </button>
                </div>
            </div>

            <button type="submit" class="btn-login">
                Sign In to Admin Panel
            </button>

        </form>

    </div>

</main>

<!-- FOOTER -->
<footer class="login-footer">
    <p>
        &copy; <?php echo date('Y'); ?>
        <?php echo $bankName; ?>.
        All rights reserved. Secure Administration Portal.
    </p>
</footer>

<!-- PASSWORD VISIBILITY -->
<script>
document.addEventListener("DOMContentLoaded", function () {

    const passwordInput = document.getElementById("password");
    const toggleButton = document.getElementById("togglePassword");

    if (passwordInput && toggleButton) {

        toggleButton.addEventListener("click", function () {

            const isHidden = passwordInput.type === "password";

            passwordInput.type = isHidden ? "text" : "password";

            toggleButton.setAttribute(
                "aria-label",
                isHidden ? "Hide password" : "Show password"
            );

            toggleButton.setAttribute(
                "aria-pressed",
                isHidden ? "true" : "false"
            );

            toggleButton.setAttribute(
                "title",
                isHidden ? "Hide password" : "Show password"
            );
        });
    }

});
</script>

</body>
</html>
