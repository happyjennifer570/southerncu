<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

require_once __DIR__ . "/inc/auth_check.php";
require_once __DIR__ . "/../inc/conn.php";
require_once __DIR__ . "/../inc/currency.php";
require_once __DIR__ . "/inc/ui_kit.php";

$user_id = (int) $_SESSION['user_id'];

$userStmt = $conn->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
$userStmt->bind_param("i", $user_id);
$userStmt->execute();

$user = $userStmt->get_result()->fetch_assoc();
$userStmt->close();

if (!$user) {
    header("Location: ../login.php");
    exit();
}

$settingsResult = mysqli_query($conn, "SELECT * FROM website LIMIT 1");
$settings = $settingsResult ? mysqli_fetch_assoc($settingsResult) : [];

/*
|--------------------------------------------------------------------------
| HELPERS
|--------------------------------------------------------------------------
*/
function pfShow($value) {

    $value = trim((string)($value ?? ''));

    return $value !== '' ? bkEsc($value) : '&mdash;';
}

if (!function_exists('pfIP')) {

    function pfIP() {

        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            return trim(explode(',', $_SERVER['HTTP_CLIENT_IP'])[0]);
        }

        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            return trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
        }

        return $_SERVER['REMOTE_ADDR'] ?? 'Unavailable';
    }
}

if (!function_exists('pfDevice')) {

    function pfDevice($ua) {

        $browser = 'Unknown browser';

        if (stripos($ua, 'Edg') !== false) {
            $browser = 'Edge';
        } elseif (stripos($ua, 'OPR') !== false || stripos($ua, 'Opera') !== false) {
            $browser = 'Opera';
        } elseif (stripos($ua, 'CriOS') !== false || stripos($ua, 'Chrome') !== false) {
            $browser = 'Chrome';
        } elseif (stripos($ua, 'FxiOS') !== false || stripos($ua, 'Firefox') !== false) {
            $browser = 'Firefox';
        } elseif (stripos($ua, 'Safari') !== false) {
            $browser = 'Safari';
        }

        $os = 'Unknown device';

        if (stripos($ua, 'Android') !== false) {
            $os = 'Android';
        } elseif (stripos($ua, 'iPhone') !== false || stripos($ua, 'iPad') !== false) {
            $os = 'iOS';
        } elseif (stripos($ua, 'Windows') !== false) {
            $os = 'Windows';
        } elseif (stripos($ua, 'Macintosh') !== false || stripos($ua, 'Mac OS') !== false) {
            $os = 'macOS';
        } elseif (stripos($ua, 'Linux') !== false) {
            $os = 'Linux';
        }

        return $browser . ' on ' . $os;
    }
}

$firstName = trim((string)($user['first_name'] ?? ''));
$lastName = trim((string)($user['last_name'] ?? ''));
$fullName = trim($firstName . ' ' . $lastName);

$initials = strtoupper(
    (function_exists('mb_substr') ? mb_substr($firstName, 0, 1) : substr($firstName, 0, 1)) .
    (function_exists('mb_substr') ? mb_substr($lastName, 0, 1) : substr($lastName, 0, 1))
);

if ($initials === '') {
    $initials = '?';
}

/* Photo */
$photoUrl = '';
$photoFile = basename((string)($user['passport_photo'] ?? ''));

if ($photoFile !== '' && is_file(__DIR__ . '/../uploads/' . $photoFile)) {
    $photoUrl = '../uploads/' . rawurlencode($photoFile);
}

/* Account status */
$accountStatus = strtolower(trim((string)($user['account_status'] ?? 'active')));

if ($accountStatus === 'blocked') {
    $statusClass = 'bad';
} elseif ($accountStatus === 'inactive') {
    $statusClass = 'wait';
} else {
    $accountStatus = 'active';
    $statusClass = 'ok';
}

$accountNumber = (string)($user['account_number'] ?? '');
$accountType = ucfirst((string)($user['account_type'] ?? 'Personal'));
$currencyLabel = currencyLabelOf((string)($user['currency'] ?? ''));

$memberSince = !empty($user['created_at']) ? date('F Y', strtotime($user['created_at'])) : '';
$dob = !empty($user['dob']) && $user['dob'] !== '0000-00-00' ? date('d M Y', strtotime($user['dob'])) : '';

$addressLine = trim(
    trim((string)($user['city'] ?? '')) .
    (!empty($user['state']) ? ', ' . $user['state'] : '') .
    (!empty($user['postal_code']) ? ' ' . $user['postal_code'] : '')
);

/* Login information (same as the dashboard) */
$loginTime = !empty($_SESSION['login_time']) ? (int)$_SESSION['login_time'] : time();
$ip = pfIP();
$deviceText = pfDevice($_SERVER['HTTP_USER_AGENT'] ?? '');

require_once __DIR__ . "/inc/header.php";
require_once __DIR__ . "/inc/sidebar.php";

bkStyles();
?>

<style>
.pf-hero {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 22px;
}

.pf-av {
    flex: 0 0 auto;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 104px;
    height: 104px;
    overflow: hidden;
    border: 3px solid rgba(255, 255, 255, .85);
    border-radius: 26px;
    background: rgba(255, 255, 255, .16);
    color: #fff;
    font-size: 34px;
    font-weight: 800;
    box-shadow: 0 10px 26px rgba(0, 0, 0, .22);
}

.pf-av img {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.pf-id {
    flex: 1 1 260px;
    min-width: 0;
}

.pf-label {
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 1.2px;
    opacity: .75;
}

.pf-id h2 {
    margin: 5px 0 12px;
    font-size: 26px;
    font-weight: 800;
    letter-spacing: -.3px;
    overflow-wrap: anywhere;
}

.pf-chips {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.pf-chip {
    padding: 5px 12px;
    border: 1px solid rgba(255, 255, 255, .26);
    border-radius: 20px;
    background: rgba(255, 255, 255, .15);
    font-size: 12px;
    font-weight: 600;
}

.pf-chip.live {
    border-color: transparent;
    background: #2ad19b;
    color: #05382a;
    font-weight: 800;
}

.pf-chip.wait {
    border-color: transparent;
    background: #ffcf6e;
    color: #5a3b00;
    font-weight: 800;
}

.pf-chip.bad {
    border-color: transparent;
    background: #ff8f8a;
    color: #5c0f0b;
    font-weight: 800;
}

.pf-acct {
    flex: 0 0 auto;
    padding: 16px 18px;
    border-radius: 14px;
    background: rgba(255, 255, 255, .13);
}

.pf-accnum {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-top: 6px;
    font-size: 19px;
    font-weight: 800;
    letter-spacing: 2px;
}

.pf-copy {
    width: 34px;
    height: 34px;
    border: 1px solid rgba(255, 255, 255, .3);
    border-radius: 50%;
    background: rgba(255, 255, 255, .16);
    color: #fff;
    font-size: 15px;
    cursor: pointer;
}

.pf-copy:hover {
    background: rgba(255, 255, 255, .3);
}

.pf-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px;
    margin-top: 22px;
}

.pf-row {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 18px;
    padding: 13px 0;
    border-bottom: 1px solid #edf1f5;
    font-size: 14px;
}

.pf-row:last-child {
    border-bottom: 0;
    padding-bottom: 0;
}

.pf-row .k {
    flex: 0 0 auto;
    color: var(--bk-muted);
}

.pf-row .v {
    font-weight: 700;
    text-align: right;
    overflow-wrap: anywhere;
}

/* LOGIN INFORMATION (same look as the dashboard) */

.pf-login {
    margin-top: 22px;
    overflow: hidden;
    border-radius: 14px;
    background: #1f4e79;
    color: #fff;
    box-shadow: 0 8px 24px rgba(35, 75, 115, .14);
}

.pf-login-head {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 18px 22px;
    background: #173b5c;
    font-size: 14px;
    font-weight: 800;
}

.pf-login-head i {
    font-size: 20px;
}

.pf-login-body {
    padding: 8px 18px;
}

.pf-login-row {
    padding: 13px 6px;
    border-bottom: 1px solid rgba(255, 255, 255, .22);
}

.pf-login-row:last-child {
    border-bottom: 0;
}

.pf-login-row .l {
    display: block;
    margin-bottom: 5px;
    color: #c5ddf2;
    font-size: 12px;
    font-weight: 600;
}

.pf-login-row .v {
    display: block;
    font-size: 14px;
    font-weight: 700;
    overflow-wrap: anywhere;
}

@media (max-width: 767px) {

    .pf-grid {
        grid-template-columns: 1fr;
    }

    .pf-av {
        width: 88px;
        height: 88px;
        font-size: 28px;
    }

    .pf-id h2 {
        font-size: 22px;
    }

    .pf-acct {
        width: 100%;
    }
}
</style>

<div class="main" id="main">

<div class="bk">

    <div class="bk-head">

        <div>
            <h2>My Profile</h2>
            <p>Your personal and account information.</p>
        </div>

        <div style="display:flex;flex-wrap:wrap;gap:10px;">
            <a href="statement.php" class="bk-btn bk-btn-light"><i class="bi bi-file-earmark-text"></i> Statement</a>
            <a href="transactions.php" class="bk-btn"><i class="bi bi-clock-history"></i> Transactions</a>
        </div>

    </div>

    <div class="bk-hero pf-hero">

        <div class="pf-av notranslate" translate="no">
            <?php if ($photoUrl !== ''): ?>
                <img src="<?php echo bkEsc($photoUrl); ?>" alt="">
            <?php else: ?>
                <?php echo bkEsc($initials); ?>
            <?php endif; ?>
        </div>

        <div class="pf-id">

            <div class="pf-label">ACCOUNT HOLDER</div>

            <h2 class="notranslate" translate="no"><?php echo bkEsc($fullName); ?></h2>

            <div class="pf-chips">
                <span class="pf-chip <?php echo $accountStatus === 'active' ? 'live' : $statusClass; ?>">
                    <?php echo bkEsc(ucfirst($accountStatus)); ?> account
                </span>
                <span class="pf-chip"><?php echo bkEsc($accountType); ?> account</span>
                <?php if ($memberSince !== ''): ?>
                    <span class="pf-chip">Member since <?php echo bkEsc($memberSince); ?></span>
                <?php endif; ?>
            </div>

        </div>

        <div class="pf-acct">

            <div class="pf-label">ACCOUNT NUMBER</div>

            <div class="pf-accnum">
                <span class="notranslate" translate="no" id="accNum"><?php echo bkEsc($accountNumber); ?></span>
                <button type="button" class="pf-copy" id="copyAcc" aria-label="Copy account number">
                    <i class="bi bi-clipboard"></i>
                </button>
            </div>

        </div>

    </div>

    <div class="pf-grid">

        <div class="bk-card">

            <h3 class="bk-card-title"><i class="bi bi-person"></i> Personal details</h3>

            <div class="pf-row"><span class="k">Full name</span><span class="v notranslate" translate="no"><?php echo pfShow($fullName); ?></span></div>
            <div class="pf-row"><span class="k">Date of birth</span><span class="v notranslate" translate="no"><?php echo pfShow($dob); ?></span></div>
            <div class="pf-row"><span class="k">Gender</span><span class="v"><?php echo pfShow($user['gender'] ?? ''); ?></span></div>
            <div class="pf-row"><span class="k">Marital status</span><span class="v"><?php echo pfShow($user['marital_status'] ?? ''); ?></span></div>

        </div>

        <div class="bk-card">

            <h3 class="bk-card-title"><i class="bi bi-telephone"></i> Contact details</h3>

            <div class="pf-row"><span class="k">Email</span><span class="v notranslate" translate="no"><?php echo pfShow($user['email'] ?? ''); ?></span></div>
            <div class="pf-row"><span class="k">Phone</span><span class="v notranslate" translate="no"><?php echo pfShow($user['phone'] ?? ''); ?></span></div>

        </div>

        <div class="bk-card">

            <h3 class="bk-card-title"><i class="bi bi-geo-alt"></i> Address</h3>

            <div class="pf-row"><span class="k">Address</span><span class="v notranslate" translate="no"><?php echo pfShow($user['address'] ?? ''); ?></span></div>
            <div class="pf-row"><span class="k">City / State</span><span class="v notranslate" translate="no"><?php echo pfShow($addressLine); ?></span></div>
            <div class="pf-row"><span class="k">Country</span><span class="v notranslate" translate="no"><?php echo pfShow($user['country'] ?? ''); ?></span></div>

        </div>

        <div class="bk-card">

            <h3 class="bk-card-title"><i class="bi bi-bank"></i> Account details</h3>

            <div class="pf-row"><span class="k">Account number</span><span class="v notranslate" translate="no"><?php echo pfShow($accountNumber); ?></span></div>
            <div class="pf-row"><span class="k">Account type</span><span class="v"><?php echo pfShow($accountType); ?></span></div>
            <div class="pf-row"><span class="k">Currency</span><span class="v notranslate" translate="no"><?php echo pfShow($currencyLabel); ?></span></div>
            <div class="pf-row"><span class="k">Status</span><span class="v"><span class="bk-pill <?php echo bkEsc($statusClass); ?>"><?php echo bkEsc(ucfirst($accountStatus)); ?></span></span></div>

        </div>

    </div>

    <div class="pf-login">

        <div class="pf-login-head">
            <i class="bi bi-shield-lock"></i>
            LOGIN INFORMATION
        </div>

        <div class="pf-login-body">

            <div class="pf-login-row">
                <span class="l">Logged in at</span>
                <span class="v notranslate" translate="no"><?php echo bkEsc(date("l, F d, Y - h:i A", $loginTime)); ?></span>
            </div>

            <div class="pf-login-row">
                <span class="l">IP Address</span>
                <span class="v notranslate" translate="no"><?php echo bkEsc($ip); ?></span>
            </div>

            <div class="pf-login-row">
                <span class="l">Browser / Device</span>
                <span class="v notranslate" translate="no"><?php echo bkEsc($deviceText); ?></span>
            </div>

        </div>

    </div>

</div>

</div>

<script>
document.title = "My Profile | Southern Credit Union";

(function () {

    var button = document.getElementById("copyAcc");
    var number = document.getElementById("accNum");

    if (!button || !number) {
        return;
    }

    button.addEventListener("click", function () {

        var text = number.textContent.trim();
        var icon = button.querySelector("i");

        function done() {

            icon.className = "bi bi-check2";

            setTimeout(function () {
                icon.className = "bi bi-clipboard";
            }, 1500);
        }

        if (navigator.clipboard && window.isSecureContext) {

            navigator.clipboard.writeText(text).then(done);

        } else {

            var temp = document.createElement("textarea");

            temp.value = text;
            temp.style.position = "fixed";
            temp.style.opacity = "0";

            document.body.appendChild(temp);
            temp.select();

            try {
                document.execCommand("copy");
                done();
            } catch (e) {}

            document.body.removeChild(temp);
        }
    });

})();
</script>

<?php
require_once __DIR__ . "/inc/mobile_nav.php";
require_once __DIR__ . "/inc/footer.php";
?>