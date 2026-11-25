<?php
require_once __DIR__ . "/inc/service_helper.php";

/*
|--------------------------------------------------------------------------
| INVESTMENT PLANS - edit these to match what you really offer
|--------------------------------------------------------------------------
| 'min' is in the customer's own account currency.
*/
$plans = [
    'savings' => [
        'name' => 'Flexible Savings',
        'min'  => 100,
        'term' => 'No fixed term',
        'desc' => 'Set money aside and keep it growing at your own pace.'
    ],
    'fixed6' => [
        'name' => '6-Month Fixed',
        'min'  => 500,
        'term' => '6 months',
        'desc' => 'Lock funds away for six months.'
    ],
    'fixed12' => [
        'name' => '12-Month Fixed',
        'min'  => 1000,
        'term' => '12 months',
        'desc' => 'Lock funds away for a full year.'
    ]
];

$error = '';

$form = [
    'plan'   => 'savings',
    'amount' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    foreach ($form as $key => $value) {
        $form[$key] = svcPost($key);
    }

    $amount = svcAmount($form['amount']);

    if (!svcCsrfOk()) {
        $error = "Your session expired. Please refresh the page and try again.";
    } elseif (!isset($plans[$form['plan']])) {
        $error = "Please choose an investment plan.";
    } elseif ($amount <= 0) {
        $error = "Please enter an amount greater than zero.";
    } elseif ($amount < $plans[$form['plan']]['min']) {
        $error = "The minimum for this plan is " . $symbol . number_format($plans[$form['plan']]['min'], 2) . ".";
    } elseif ($amount > $balance) {
        $error = "The amount is more than your available balance.";
    } else {

        $plan = $plans[$form['plan']];

        $reference = svcSaveRequest($conn, $user_id, 'investments', $amount, [
            'summary' => $plan['name'] . ' (' . $plan['term'] . ')',
            'plan'    => $form['plan'],
            'term'    => $plan['term']
        ]);

        if ($reference !== false) {
            header("Location: investments.php?sent=" . urlencode($reference));
            exit();
        }

        $error = "We could not save your request right now. Please try again.";
    }
}

$sentRef = isset($_GET['sent'])
    ? preg_replace('/[^A-Z0-9]/', '', strtoupper((string)$_GET['sent']))
    : '';

$requests = svcRecentRequests($conn, $user_id, 'investments');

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
        <div class="svc-heading-icon" style="background:#e7f7f1;color:#159b72;">
            <i class="bi bi-graph-up-arrow"></i>
        </div>
        <div>
            <h2>Investments</h2>
            <p>Choose a plan and set money aside from your account.</p>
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

                <h5 class="svc-card-title">Available plans</h5>

                <?php foreach ($plans as $plan): ?>
                    <div class="svc-req">
                        <div class="svc-req-main">
                            <div class="svc-req-title"><?php echo svcEscape($plan['name']); ?></div>
                            <div class="svc-req-meta"><?php echo svcEscape($plan['desc']); ?></div>
                        </div>
                        <div class="svc-req-side">
                            <div class="svc-req-amount">From <?php echo svcEscape($symbol . number_format($plan['min'], 2)); ?></div>
                            <span class="svc-pill svc-pill-ok"><?php echo svcEscape($plan['term']); ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>

            </div>

            <div class="svc-card">

                <h5 class="svc-card-title">Start an investment</h5>

                <div class="svc-balance">
                    <span>Available balance</span>
                    <strong><?php echo svcEscape($balanceText); ?></strong>
                </div>

                <form method="POST" action="investments.php" autocomplete="off">

                    <input type="hidden" name="csrf" value="<?php echo svcEscape($svcCsrf); ?>">

                    <label for="plan">Plan</label>
                    <select id="plan" name="plan">
                        <?php foreach ($plans as $key => $plan): ?>
                            <option value="<?php echo svcEscape($key); ?>"
                                <?php echo ($form['plan'] === $key) ? 'selected' : ''; ?>>
                                <?php echo svcEscape($plan['name'] . ' - ' . $plan['term']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <label for="amount">Amount (<?php echo svcEscape($symbol); ?>)</label>
                    <input type="text" id="amount" name="amount" inputmode="decimal"
                           placeholder="0.00"
                           value="<?php echo svcEscape($form['amount']); ?>" required>

                    <button type="submit" class="svc-btn">Submit investment request</button>

                    <p class="svc-note">
                        Investments carry risk and returns are not guaranteed. The terms of your
                        plan are confirmed when your request is reviewed.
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