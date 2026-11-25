<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

require_once __DIR__ . "/inc/auth_check.php";
require_once __DIR__ . "/../inc/conn.php";
require_once __DIR__ . "/inc/ui_kit.php";

$user_id = (int) $_SESSION['user_id'];

function stFetchUser($conn, $user_id) {

    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $row;
}

$user = stFetchUser($conn, $user_id);

if (!$user) {
    header("Location: ../login.php");
    exit();
}

$settingsResult = mysqli_query($conn, "SELECT * FROM website LIMIT 1");
$settings = $settingsResult ? mysqli_fetch_assoc($settingsResult) : [];

if (empty($_SESSION['settings_csrf'])) {
    $_SESSION['settings_csrf'] = bin2hex(random_bytes(32));
}

$csrf = $_SESSION['settings_csrf'];

/* Does the users table keep the plain_password column? */
$hasPlain = false;
$colRes = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'plain_password'");

if ($colRes && mysqli_num_rows($colRes) > 0) {
    $hasPlain = true;
}

$error = '';
$success = false;

/*
|--------------------------------------------------------------------------
| CHANGE PASSWORD
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {

    $current = (string)($_POST['current_password'] ?? '');
    $new = (string)($_POST['new_password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');

    $csrfOk = isset($_POST['csrf']) && hash_equals($csrf, (string)$_POST['csrf']);

    if (!$csrfOk) {

        $error = "Your session expired. Please refresh the page and try again.";

    } elseif (!password_verify($current, (string)$user['password'])) {

        $error = "Your current password is incorrect.";

    } elseif ($new !== $confirm) {

        $error = "The new passwords do not match.";

    } elseif (!preg_match('/^(?=.*[A-Za-z])(?=.*\d)(?=.*[@$!%*#?&]).{8,}$/', $new)) {

        $error = "Your new password must be at least 8 characters and include a letter, a number and a special character (@ $ ! % * # ? &).";

    } elseif ($new === $current) {

        $error = "Your new password must be different from your current password.";

    } else {

        try {

            $hashed = password_hash($new, PASSWORD_DEFAULT);

            if ($hasPlain) {

                $stmt = $conn->prepare("UPDATE users SET password = ?, plain_password = ? WHERE id = ?");
                $stmt->bind_param("ssi", $hashed, $new, $user_id);

            } else {

                $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->bind_param("si", $hashed, $user_id);
            }

            $stmt->execute();
            $stmt->close();

            $success = true;

            session_regenerate_id(true);

            $user = stFetchUser($conn, $user_id);

        } catch (Throwable $e) {

            $error = "We could not update your password right now. Please try again.";
        }
    }
}

require_once __DIR__ . "/inc/header.php";
require_once __DIR__ . "/inc/sidebar.php";

bkStyles();
?>

<style>
.sg-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.25fr) minmax(0, 1fr);
    gap: 20px;
    align-items: start;
}

.sg-hero {
    display: flex;
    align-items: center;
    gap: 18px;
    margin-bottom: 22px;
}

.sg-hero-icon {
    flex: 0 0 auto;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 60px;
    height: 60px;
    border-radius: 18px;
    background: rgba(255, 255, 255, .17);
    font-size: 28px;
}

.sg-hero h2 {
    margin: 0 0 5px;
    font-size: 22px;
    font-weight: 800;
}

.sg-hero p {
    margin: 0;
    font-size: 13px;
    line-height: 1.6;
    opacity: .85;
}

.sg-field {
    margin-bottom: 18px;
}

.sg-field label {
    display: block;
    margin-bottom: 7px;
    color: #34495e;
    font-size: 13px;
    font-weight: 700;
}

.sg-input-wrap {
    position: relative;
}

.sg-input-wrap input {
    display: block;
    width: 100%;
    height: 52px;
    padding: 0 52px 0 16px;
    border: 1.5px solid #d3dde8;
    border-radius: 12px;
    background: #fff;
    color: var(--bk-text);
    font-family: inherit;
    font-size: 16px;
    outline: none;
}

.sg-input-wrap input:focus {
    border-color: var(--bk-navy);
    box-shadow: 0 0 0 4px rgba(23, 63, 104, .1);
}

.pw-eye {
    position: absolute;
    top: 50%;
    right: 8px;
    transform: translateY(-50%);
    width: 38px;
    height: 38px;
    border: none;
    border-radius: 10px;
    background: transparent;
    color: var(--bk-muted);
    font-size: 18px;
    cursor: pointer;
}

.pw-eye:hover {
    background: #f1f5f9;
}

.pw-meter {
    margin-top: 10px;
}

.pw-meter .bar {
    height: 7px;
    overflow: hidden;
    border-radius: 7px;
    background: #e6ecf3;
}

.pw-meter .bar i {
    display: block;
    width: 0;
    height: 100%;
    border-radius: 7px;
    transition: width .25s, background .25s;
}

.pw-meter[data-level="1"] .bar i { width: 25%; background: #d9534f; }
.pw-meter[data-level="2"] .bar i { width: 50%; background: #e79a35; }
.pw-meter[data-level="3"] .bar i { width: 75%; background: #3b9ad9; }
.pw-meter[data-level="4"] .bar i { width: 100%; background: #159b72; }

.pw-meter .lbls {
    margin-top: 6px;
    font-size: 12px;
    font-weight: 700;
    min-height: 16px;
}

.pw-meter .lbls span {
    display: none;
}

.pw-meter[data-level="1"] .l1 { display: inline; color: #c0392b; }
.pw-meter[data-level="2"] .l2 { display: inline; color: #b87919; }
.pw-meter[data-level="3"] .l3 { display: inline; color: #1f6fae; }
.pw-meter[data-level="4"] .l4 { display: inline; color: #0f7a58; }

.pw-rules {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 8px 14px;
    margin: 0 0 20px;
    padding: 14px 16px;
    border-radius: 12px;
    background: #f5f8fc;
    list-style: none;
}

.pw-rules li {
    display: flex;
    align-items: center;
    gap: 8px;
    color: var(--bk-muted);
    font-size: 12.5px;
    font-weight: 600;
}

.pw-rules li::before {
    content: "\2715";
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex: 0 0 auto;
    width: 18px;
    height: 18px;
    border-radius: 50%;
    background: #e6ecf3;
    color: #8a97a8;
    font-size: 10px;
    font-weight: 800;
}

.pw-rules li.ok {
    color: #0f7a58;
}

.pw-rules li.ok::before {
    content: "\2713";
    background: #159b72;
    color: #fff;
}

.pw-match {
    margin-top: 8px;
    min-height: 18px;
    font-size: 12.5px;
    font-weight: 700;
}

.pw-match span {
    display: none;
}

.pw-match[data-state="yes"] .yes { display: inline; color: #0f7a58; }
.pw-match[data-state="no"] .no { display: inline; color: #c0392b; }

.sg-tips {
    margin: 0;
    padding: 0;
    list-style: none;
}

.sg-tips li {
    display: flex;
    gap: 12px;
    padding: 13px 0;
    border-bottom: 1px solid #edf1f5;
    font-size: 13.5px;
    line-height: 1.6;
}

.sg-tips li:last-child {
    border-bottom: 0;
    padding-bottom: 0;
}

.sg-tips i {
    flex: 0 0 auto;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 34px;
    height: 34px;
    border-radius: 10px;
    background: #e7f7f1;
    color: var(--bk-green);
    font-size: 16px;
}

.sg-tips strong {
    display: block;
    margin-bottom: 2px;
    color: var(--bk-navy-dark);
}

@media (max-width: 900px) {

    .sg-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 480px) {

    .pw-rules {
        grid-template-columns: 1fr;
    }

    .sg-hero {
        align-items: flex-start;
    }
}
</style>

<div class="main" id="main">

<div class="bk" style="max-width: 940px;">

    <div class="bk-hero sg-hero">

        <div class="sg-hero-icon"><i class="bi bi-shield-lock"></i></div>

        <div>
            <h2>Settings &amp; Security</h2>
            <p>Keep your account safe by using a strong password that you do not use anywhere else.</p>
        </div>

    </div>

    <div class="sg-grid">

        <div class="bk-card">

            <h3 class="bk-card-title"><i class="bi bi-key"></i> Change password</h3>

            <?php if ($success): ?>
                <div class="bk-alert ok" role="alert">
                    <i class="bi bi-check-circle-fill"></i>
                    <span>Your password was updated successfully.</span>
                </div>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
                <div class="bk-alert bad" role="alert">
                    <i class="bi bi-exclamation-circle-fill"></i>
                    <span><?php echo bkEsc($error); ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="" autocomplete="off">

                <input type="hidden" name="csrf" value="<?php echo bkEsc($csrf); ?>">

                <div class="sg-field">
                    <label for="currentPassword">Current password</label>
                    <div class="sg-input-wrap">
                        <input type="password" id="currentPassword" name="current_password" autocomplete="current-password" required>
                        <button type="button" class="pw-eye" aria-label="Show or hide password"><i class="bi bi-eye"></i></button>
                    </div>
                </div>

                <div class="sg-field">
                    <label for="newPassword">New password</label>
                    <div class="sg-input-wrap">
                        <input type="password" id="newPassword" name="new_password" autocomplete="new-password" required>
                        <button type="button" class="pw-eye" aria-label="Show or hide password"><i class="bi bi-eye"></i></button>
                    </div>

                    <div class="pw-meter" id="meter" data-level="0">
                        <div class="bar"><i></i></div>
                        <div class="lbls">
                            <span class="l1">Weak</span>
                            <span class="l2">Fair</span>
                            <span class="l3">Good</span>
                            <span class="l4">Strong</span>
                        </div>
                    </div>
                </div>

                <ul class="pw-rules">
                    <li data-rule="len">At least 8 characters</li>
                    <li data-rule="alpha">A letter</li>
                    <li data-rule="num">A number</li>
                    <li data-rule="special">A special character (@ $ ! % * # ? &amp;)</li>
                </ul>

                <div class="sg-field">
                    <label for="confirmPassword">Confirm new password</label>
                    <div class="sg-input-wrap">
                        <input type="password" id="confirmPassword" name="confirm_password" autocomplete="new-password" required>
                        <button type="button" class="pw-eye" aria-label="Show or hide password"><i class="bi bi-eye"></i></button>
                    </div>

                    <div class="pw-match" id="matchBox" data-state="none">
                        <span class="yes">Passwords match</span>
                        <span class="no">Passwords do not match yet</span>
                    </div>
                </div>

                <button type="submit" name="change_password" class="bk-btn" style="width:100%;min-height:52px;">
                    <i class="bi bi-lock"></i> Update password
                </button>

            </form>

        </div>

        <div class="bk-card">

            <h3 class="bk-card-title"><i class="bi bi-shield-check"></i> Security tips</h3>

            <ul class="sg-tips">

                <li>
                    <i class="bi bi-person-lock"></i>
                    <div>
                        <strong>Keep it private</strong>
                        Southern Wells Credit Union will never ask for your password or transfer codes by phone, email or message.
                    </div>
                </li>

                <li>
                    <i class="bi bi-fingerprint"></i>
                    <div>
                        <strong>Make it unique</strong>
                        Do not reuse a password from another website or app.
                    </div>
                </li>

                <li>
                    <i class="bi bi-arrow-repeat"></i>
                    <div>
                        <strong>Change it regularly</strong>
                        Update your password every few months, and straight away if you think someone knows it.
                    </div>
                </li>

                <li>
                    <i class="bi bi-box-arrow-right"></i>
                    <div>
                        <strong>Log out when you finish</strong>
                        Always log out on shared or public devices.
                    </div>
                </li>

            </ul>

        </div>

    </div>

</div>

</div>

<script>
document.title = "Settings | Southern Wells Credit Union";

(function () {

    var newPassword = document.getElementById("newPassword");
    var confirmPassword = document.getElementById("confirmPassword");
    var meter = document.getElementById("meter");
    var matchBox = document.getElementById("matchBox");
    var items = document.querySelectorAll("[data-rule]");

    var rules = {
        len: function (v) { return v.length >= 8; },
        alpha: function (v) { return /[A-Za-z]/.test(v); },
        num: function (v) { return /\d/.test(v); },
        special: function (v) { return /[@$!%*#?&]/.test(v); }
    };

    function update() {

        var value = newPassword.value;
        var score = 0;

        items.forEach(function (item) {

            var ok = rules[item.getAttribute("data-rule")](value);

            item.classList.toggle("ok", ok);

            if (ok) {
                score++;
            }
        });

        if (value.length >= 12) {
            score++;
        }

        var level = 0;

        if (value.length > 0) {

            if (score <= 2) {
                level = 1;
            } else if (score === 3) {
                level = 2;
            } else if (score === 4) {
                level = 3;
            } else {
                level = 4;
            }
        }

        meter.setAttribute("data-level", level);

        var state = "none";

        if (confirmPassword.value.length > 0) {
            state = (confirmPassword.value === value) ? "yes" : "no";
        }

        matchBox.setAttribute("data-state", state);
    }

    newPassword.addEventListener("input", update);
    confirmPassword.addEventListener("input", update);

    document.querySelectorAll(".pw-eye").forEach(function (button) {

        button.addEventListener("click", function () {

            var input = button.parentNode.querySelector("input");
            var icon = button.querySelector("i");
            var show = input.type === "password";

            input.type = show ? "text" : "password";
            icon.className = show ? "bi bi-eye-slash" : "bi bi-eye";
        });
    });

    update();

})();
</script>

<?php
require_once __DIR__ . "/inc/mobile_nav.php";
require_once __DIR__ . "/inc/footer.php";
?>