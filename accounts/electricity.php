<?php
require_once __DIR__ . "/inc/service_helper.php";

$meterTypes = ['Prepaid', 'Postpaid'];
$error = '';

$form = [
    'provider'   => '',
    'meter_type' => 'Prepaid',
    'meter_no'   => '',
    'holder'     => $fullName,
    'amount'     => '',
    'phone'      => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    foreach ($form as $key => $value) {
        $form[$key] = svcPost($key);
    }

    $amount = svcAmount($form['amount']);

    if (!svcCsrfOk()) {
        $error = "Your session expired. Please refresh the page and try again.";
    } elseif ($form['provider'] === '' || strlen($form['provider']) > 80) {
        $error = "Please enter your electricity provider.";
    } elseif (!in_array($form['meter_type'], $meterTypes, true)) {
        $error = "Please choose a meter type.";
    } elseif (!preg_match('/^[A-Za-z0-9\-]{5,20}$/', $form['meter_no'])) {
        $error = "Enter a valid meter number (5 to 20 letters or digits).";
    } elseif ($form['holder'] === '' || strlen($form['holder']) > 80) {
        $error = "Please enter the name on the meter account.";
    } elseif ($form['phone'] !== '' && !preg_match('/^[0-9+\s\-]{6,20}$/', $form['phone'])) {
        $error = "Please enter a valid phone number or leave it blank.";
    } elseif ($amount <= 0) {
        $error = "Please enter an amount greater than zero.";
    } elseif ($amount > $balance) {
        $error = "The amount is more than your available balance.";
    } else {

        $reference = svcSaveRequest($conn, $user_id, 'electricity', $amount, [
            'summary'    => $form['provider'] . ' - ' . $form['meter_type'] . ' meter ' . $form['meter_no'],
            'provider'   => $form['provider'],
            'meter_type' => $form['meter_type'],
            'meter_no'   => $form['meter_no'],
            'holder'     => $form['holder'],
            'phone'      => $form['phone']
        ]);

        if ($reference !== false) {
            header("Location: electricity.php?sent=" . urlencode($reference));
            exit();
        }

        $error = "We could not save your request right now. Please try again.";
    }
}

$sentRef = isset($_GET['sent'])
    ? preg_replace('/[^A-Z0-9]/', '', strtoupper((string)$_GET['sent']))
    : '';

$requests = svcRecentRequests($conn, $user_id, 'electricity');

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
        <div class="svc-heading-icon" style="background:#fff4e0;color:#e08a12;">
            <i class="bi bi-lightning-charge"></i>
        </div>
        <div>
            <h2>Electricity</h2>
            <p>Pay your electricity bill from your account.</p>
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

                <h5 class="svc-card-title">Bill details</h5>

                <div class="svc-balance">
                    <span>Available balance</span>
                    <strong><?php echo svcEscape($balanceText); ?></strong>
                </div>

                <form method="POST" action="electricity.php" autocomplete="off">

                    <input type="hidden" name="csrf" value="<?php echo svcEscape($svcCsrf); ?>">

                    <label for="provider">Electricity provider</label>
                    <input type="text" id="provider" name="provider" maxlength="80"
                           placeholder="Name of your electricity company"
                           value="<?php echo svcEscape($form['provider']); ?>" required>

                    <div class="svc-grid-2">

                        <div>
                            <label for="meter_type">Meter type</label>
                            <select id="meter_type" name="meter_type">
                                <?php foreach ($meterTypes as $type): ?>
                                    <option value="<?php echo svcEscape($type); ?>"
                                        <?php echo ($form['meter_type'] === $type) ? 'selected' : ''; ?>>
                                        <?php echo svcEscape($type); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label for="meter_no">Meter number</label>
                            <input type="text" id="meter_no" name="meter_no" maxlength="20"
                                   value="<?php echo svcEscape($form['meter_no']); ?>" required>
                        </div>

                    </div>

                    <label for="holder">Name on meter account</label>
                    <input type="text" id="holder" name="holder" maxlength="80"
                           value="<?php echo svcEscape($form['holder']); ?>" required>

                    <div class="svc-grid-2">

                        <div>
                            <label for="amount">Amount (<?php echo svcEscape($symbol); ?>)</label>
                            <input type="text" id="amount" name="amount" inputmode="decimal"
                                   placeholder="0.00"
                                   value="<?php echo svcEscape($form['amount']); ?>" required>
                        </div>

                        <div>
                            <label for="phone">Phone (optional)</label>
                            <input type="text" id="phone" name="phone" maxlength="20"
                                   value="<?php echo svcEscape($form['phone']); ?>">
                        </div>

                    </div>

                    <button type="submit" class="svc-btn">Submit payment request</button>

                    <p class="svc-note">
                        Requests are reviewed before they are processed. Check the meter number
                        carefully, because payments to the wrong meter may not be recoverable.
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