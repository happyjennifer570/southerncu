<?php
/*
|--------------------------------------------------------------------------
| SHARED "SEND MONEY" PAGE (Cash App, Zelle, Venmo and similar services)
|--------------------------------------------------------------------------
| Do not open this file directly. Each service has a small page
| (cashapp.php, zelle.php ...) that sets $p2p and then includes this file.
*/
require_once __DIR__ . "/service_helper.php";
require_once __DIR__ . "/services_registry.php";

if (!isset($p2p) || !is_array($p2p)) {
    die("Service is not configured.");
}

/*
|--------------------------------------------------------------------------
| CHECK AND CLEAN THE RECIPIENT ID
|--------------------------------------------------------------------------
| Returns [cleanValue, errorMessage]
*/
function p2pCheckId($type, $raw) {

    $raw = trim((string)$raw);

    if ($type === 'cashtag') {

        $value = ltrim($raw, '$');

        if (preg_match('/^(?=.*[A-Za-z])[A-Za-z0-9_]{1,20}$/', $value)) {
            return ['$' . $value, ''];
        }

        return ['', 'Please enter a valid $username, for example $username.'];
    }

    if ($type === 'username') {

        $value = ltrim($raw, '@');

        if (preg_match('/^[A-Za-z0-9_\-]{5,30}$/', $value)) {
            return ['@' . $value, ''];
        }

        return ['', 'Please enter a valid username, for example @username.'];
    }

    if ($type === 'email_or_phone') {

        if (filter_var($raw, FILTER_VALIDATE_EMAIL) && strlen($raw) <= 120) {
            return [$raw, ''];
        }

        $digits = preg_replace('/\D/', '', $raw);

        if (
            preg_match('/^\+?[0-9\s\-().]{7,20}$/', $raw) &&
            strlen($digits) >= 10 &&
            strlen($digits) <= 15
        ) {
            return [$raw, ''];
        }

        return ['', 'Please enter a valid email address or phone number.'];
    }

    return ['', 'Please enter a valid recipient.'];
}

$error = '';

$form = [
    'recipient_id' => '',
    'recipient'    => '',
    'amount'       => '',
    'note'         => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    foreach ($form as $key => $value) {
        $form[$key] = svcPost($key);
    }

    $amount = svcAmount($form['amount']);

    list($handle, $idError) = p2pCheckId($p2p['id_type'], $form['recipient_id']);

    if (!svcCsrfOk()) {
        $error = "Your session expired. Please refresh the page and try again.";
    } elseif ($idError !== '') {
        $error = $idError;
    } elseif (strlen($form['recipient']) > 80) {
        $error = "The recipient name is too long.";
    } elseif (strlen($form['note']) > 150) {
        $error = "The note must be 150 characters or fewer.";
    } elseif ($amount <= 0) {
        $error = "Please enter an amount greater than zero.";
    } elseif ($amount > $balance) {
        $error = "The amount is more than your available balance.";
    } else {

        $reference = svcSaveRequest($conn, $user_id, $p2p['key'], $amount, [
            'summary'   => $p2p['summary_prefix'] . $handle,
            'handle'    => $handle,
            'recipient' => $form['recipient'],
            'note'      => $form['note']
        ]);

        if ($reference !== false) {
            header("Location: " . $p2p['page'] . "?sent=" . urlencode($reference));
            exit();
        }

        $error = "We could not save your request right now. Please try again.";
    }
}

$sentRef = isset($_GET['sent'])
    ? preg_replace('/[^A-Z0-9]/', '', strtoupper((string)$_GET['sent']))
    : '';

$requests = svcRecentRequests($conn, $user_id, $p2p['key']);

/* Logo from the registry (official file, built-in mark or icon) */
$regEntry = regFind($p2p['key']);

if ($regEntry) {
    $headerLogo = regLogo($regEntry, 52);
} else {
    $headerLogo = '<div class="svc-heading-icon" style="background:' . svcEscape($p2p['bg'] ?? '#eaf3fc')
        . ';color:' . svcEscape($p2p['color'] ?? '#2366a0') . ';"><i class="bi '
        . svcEscape($p2p['icon'] ?? 'bi-send') . '"></i></div>';
}

require_once __DIR__ . "/header.php";
require_once __DIR__ . "/sidebar.php";

svcStyles();
?>

<div class="main" id="main">
<div class="svc-container">

    <a href="index.php" class="svc-back">
        <i class="bi bi-arrow-left"></i> Back to dashboard
    </a>

    <div class="svc-heading">
        <div style="flex:0 0 52px;line-height:0;">
            <?php echo $headerLogo; ?>
        </div>
        <div>
            <h2><?php echo svcEscape($p2p['title']); ?></h2>
            <p><?php echo svcEscape($p2p['subtitle']); ?></p>
        </div>
    </div>

    <?php if ($sentRef !== ''): ?>
        <div class="svc-alert svc-alert-ok">
            Your request was submitted and is awaiting review. Reference: <?php echo svcEscape($sentRef); ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="svc-alert svc-alert-bad"><?php echo svcEscape($error); ?></div>
    <?php endif; ?>

    <div class="svc-layout">

        <div>
            <div class="svc-card">

                <h5 class="svc-card-title">Transfer details</h5>

                <div class="svc-balance">
                    <span>Available balance</span>
                    <strong><?php echo svcEscape($balanceText); ?></strong>
                </div>

                <form method="POST" action="<?php echo svcEscape($p2p['page']); ?>" autocomplete="off">

                    <input type="hidden" name="csrf" value="<?php echo svcEscape($svcCsrf); ?>">

                    <label for="recipient_id"><?php echo svcEscape($p2p['id_label']); ?></label>
                    <input type="text" id="recipient_id" name="recipient_id" maxlength="120"
                           placeholder="<?php echo svcEscape($p2p['id_placeholder']); ?>"
                           value="<?php echo svcEscape($form['recipient_id']); ?>" required>

                    <div class="svc-grid-2">

                        <div>
                            <label for="recipient">Recipient name (optional)</label>
                            <input type="text" id="recipient" name="recipient" maxlength="80"
                                   value="<?php echo svcEscape($form['recipient']); ?>">
                        </div>

                        <div>
                            <label for="amount">Amount (<?php echo svcEscape($symbol); ?>)</label>
                            <input type="text" id="amount" name="amount" inputmode="decimal"
                                   placeholder="0.00"
                                   value="<?php echo svcEscape($form['amount']); ?>" required>
                        </div>

                    </div>

                    <label for="note">Note (optional)</label>
                    <textarea id="note" name="note" maxlength="150"><?php echo svcEscape($form['note']); ?></textarea>

                    <button type="submit" class="svc-btn">Submit transfer request</button>

                    <p class="svc-note">
                        Requests are reviewed before they are processed. Double-check the
                        recipient details, because transfers to the wrong account may not be recoverable.
                    </p>

                </form>

            </div>
        </div>

        <div>
            <?php svcRenderRequests($requests, $symbol); ?>
        </div>

    </div>

</div>
</div>

<?php
require_once __DIR__ . "/mobile_nav.php";
require_once __DIR__ . "/footer.php";
?>