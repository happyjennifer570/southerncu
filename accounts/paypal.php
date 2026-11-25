<?php
require_once __DIR__ . "/inc/service_helper.php";

$error = '';

$form = [
    'paypal_email' => '',
    'recipient'    => '',
    'amount'       => '',
    'note'         => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    foreach ($form as $key => $value) {
        $form[$key] = svcPost($key);
    }

    $amount = svcAmount($form['amount']);

    if (!svcCsrfOk()) {
        $error = "Your session expired. Please refresh the page and try again.";
    } elseif (!filter_var($form['paypal_email'], FILTER_VALIDATE_EMAIL) || strlen($form['paypal_email']) > 120) {
        $error = "Please enter a valid PayPal email address.";
    } elseif (strlen($form['recipient']) > 80) {
        $error = "The recipient name is too long.";
    } elseif (strlen($form['note']) > 150) {
        $error = "The note must be 150 characters or fewer.";
    } elseif ($amount <= 0) {
        $error = "Please enter an amount greater than zero.";
    } elseif ($amount > $balance) {
        $error = "The amount is more than your available balance.";
    } else {

        $reference = svcSaveRequest($conn, $user_id, 'paypal', $amount, [
            'summary'   => 'To PayPal: ' . $form['paypal_email'],
            'email'     => $form['paypal_email'],
            'recipient' => $form['recipient'],
            'note'      => $form['note']
        ]);

        if ($reference !== false) {
            header("Location: paypal.php?sent=" . urlencode($reference));
            exit();
        }

        $error = "We could not save your request right now. Please try again.";
    }
}

$sentRef = isset($_GET['sent'])
    ? preg_replace('/[^A-Z0-9]/', '', strtoupper((string)$_GET['sent']))
    : '';

$requests = svcRecentRequests($conn, $user_id, 'paypal');

require_once __DIR__ . "/inc/header.php";
require_once __DIR__ . "/inc/sidebar.php";

svcStyles();
?>

<div class="main" id="main">
<div class="svc-container">

    <a href="index.php" class="svc-back">
        <i class="bi bi-arrow-left"></i> Back to dashboard
    </a>

    <div class="svc-heading">
        <div class="svc-heading-icon" style="background:#e6f3fb;color:#0879bd;">
            <i class="bi bi-paypal"></i>
        </div>
        <div>
            <h2>PayPal</h2>
            <p>Send money from your account to a PayPal account.</p>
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

                <form method="POST" action="paypal.php" autocomplete="off">

                    <input type="hidden" name="csrf" value="<?php echo svcEscape($svcCsrf); ?>">

                    <label for="paypal_email">PayPal email address</label>
                    <input type="email" id="paypal_email" name="paypal_email" maxlength="120"
                           placeholder="name@example.com"
                           value="<?php echo svcEscape($form['paypal_email']); ?>" required>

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
                        Requests are reviewed before they are processed. Double-check the PayPal
                        email address, because transfers to the wrong address may not be recoverable.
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
require_once __DIR__ . "/inc/mobile_nav.php";
require_once __DIR__ . "/inc/footer.php";
?>