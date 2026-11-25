<?php
require_once __DIR__ . "/inc/service_helper.php";

/*
|--------------------------------------------------------------------------
| DEPOSIT WALLETS - paste YOUR OWN wallet addresses here
|--------------------------------------------------------------------------
| Leave an address starting with ADD-YOUR- and that coin stays hidden.
| Always double-check addresses and the network before going live.
*/
$wallets = [
    'BTC' => [
        'name'    => 'Bitcoin',
        'network' => 'Bitcoin network',
        'address' => 'ADD-YOUR-BTC-ADDRESS-HERE'
    ],
    'ETH' => [
        'name'    => 'Ethereum',
        'network' => 'Ethereum (ERC-20)',
        'address' => 'ADD-YOUR-ETH-ADDRESS-HERE'
    ],
    'USDT' => [
        'name'    => 'Tether (USDT)',
        'network' => 'TRON (TRC-20)',
        'address' => 'ADD-YOUR-USDT-ADDRESS-HERE'
    ]
];

$activeWallets = [];

foreach ($wallets as $code => $wallet) {
    if ($wallet['address'] !== '' && strpos($wallet['address'], 'ADD-YOUR-') !== 0) {
        $activeWallets[$code] = $wallet;
    }
}

$error = '';

$form = [
    'coin'    => key($activeWallets) ?: '',
    'amount'  => '',
    'tx_hash' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    foreach ($form as $key => $value) {
        $form[$key] = svcPost($key);
    }

    $amount = svcAmount($form['amount']);

    if (!svcCsrfOk()) {
        $error = "Your session expired. Please refresh the page and try again.";
    } elseif (!isset($activeWallets[$form['coin']])) {
        $error = "Please choose a cryptocurrency.";
    } elseif ($amount <= 0) {
        $error = "Please enter the amount you sent.";
    } elseif (!preg_match('/^[A-Za-z0-9]{10,128}$/', $form['tx_hash'])) {
        $error = "Please enter a valid transaction ID (letters and digits only).";
    } else {

        $coin = $activeWallets[$form['coin']];

        $reference = svcSaveRequest($conn, $user_id, 'crypto_deposit', $amount, [
            'summary' => $coin['name'] . ' deposit (' . $coin['network'] . ')',
            'unit'    => $form['coin'],
            'network' => $coin['network'],
            'tx_hash' => $form['tx_hash']
        ]);

        if ($reference !== false) {
            header("Location: crypto_deposit.php?sent=" . urlencode($reference));
            exit();
        }

        $error = "We could not save your request right now. Please try again.";
    }
}

$sentRef = isset($_GET['sent'])
    ? preg_replace('/[^A-Z0-9]/', '', strtoupper((string)$_GET['sent']))
    : '';

$requests = svcRecentRequests($conn, $user_id, 'crypto_deposit');

require_once __DIR__ . "/inc/header.php";
require_once __DIR__ . "/inc/sidebar.php";

svcStyles();
?>

<style>
.wallet-box {
    margin-bottom: 14px;
    padding: 14px 15px;
    border: 1px solid var(--svc-border);
    border-radius: 12px;
    background: #fbfcfe;
}

.wallet-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    margin-bottom: 8px;
    font-size: 13px;
    font-weight: 800;
    color: var(--svc-dark);
}

.wallet-top span {
    font-size: 12px;
    font-weight: 600;
    color: var(--svc-muted);
}

.wallet-row {
    display: flex;
    align-items: center;
    gap: 10px;
}

.wallet-address {
    flex: 1 1 auto;
    min-width: 0;
    padding: 10px 12px;
    border-radius: 9px;
    background: #fff;
    border: 1px dashed #cfdbe7;
    font-family: Consolas, Menlo, monospace;
    font-size: 13px;
    overflow-wrap: anywhere;
}

.wallet-copy {
    flex: 0 0 auto;
    min-height: 40px;
    padding: 0 14px;
    border: none;
    border-radius: 9px;
    background: var(--svc-primary);
    color: #fff;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
}
</style>

<div class="main" id="main">
<div class="svc-container">

    <a href="index.php" class="svc-back">
        <i class="bi bi-arrow-left"></i> Back to dashboard
    </a>

    <div class="svc-heading">
        <div class="svc-heading-icon" style="background:#fff1e3;color:#e8820c;">
            <i class="bi bi-currency-bitcoin"></i>
        </div>
        <div>
            <h2>Crypto Deposit</h2>
            <p>Fund your account with cryptocurrency.</p>
        </div>
    </div>

    <?php if ($sentRef !== ''): ?>
        <div class="svc-alert svc-alert-ok">
            Your deposit was submitted and is awaiting confirmation. Reference: <?php echo svcEscape($sentRef); ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="svc-alert svc-alert-bad"><?php echo svcEscape($error); ?></div>
    <?php endif; ?>

    <?php if (count($activeWallets) === 0): ?>

        <div class="svc-alert svc-alert-info">
            Crypto deposits are not available yet. Please check back soon or contact support.
        </div>

    <?php else: ?>

    <div class="svc-layout">

        <div>

            <div class="svc-card">

                <h5 class="svc-card-title">Step 1: Send to our wallet</h5>

                <?php foreach ($activeWallets as $code => $wallet): ?>
                    <div class="wallet-box">
                        <div class="wallet-top">
                            <?php echo svcEscape($wallet['name']); ?>
                            <span><?php echo svcEscape($wallet['network']); ?></span>
                        </div>
                        <div class="wallet-row">
                            <div class="wallet-address"><?php echo svcEscape($wallet['address']); ?></div>
                            <button type="button" class="wallet-copy"
                                    data-copy="<?php echo svcEscape($wallet['address']); ?>">Copy</button>
                        </div>
                    </div>
                <?php endforeach; ?>

                <p class="svc-note">
                    Send only the selected coin on the network shown. Funds sent on the wrong
                    network or to the wrong address may be lost permanently.
                </p>

            </div>

            <div class="svc-card">

                <h5 class="svc-card-title">Step 2: Confirm your deposit</h5>

                <form method="POST" action="crypto_deposit.php" autocomplete="off">

                    <input type="hidden" name="csrf" value="<?php echo svcEscape($svcCsrf); ?>">

                    <div class="svc-grid-2">

                        <div>
                            <label for="coin">Coin sent</label>
                            <select id="coin" name="coin">
                                <?php foreach ($activeWallets as $code => $wallet): ?>
                                    <option value="<?php echo svcEscape($code); ?>"
                                        <?php echo ($form['coin'] === $code) ? 'selected' : ''; ?>>
                                        <?php echo svcEscape($wallet['name'] . ' (' . $code . ')'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label for="amount">Amount sent (in the coin)</label>
                            <input type="text" id="amount" name="amount" inputmode="decimal"
                                   placeholder="0.00000000"
                                   value="<?php echo svcEscape($form['amount']); ?>" required>
                        </div>

                    </div>

                    <label for="tx_hash">Transaction ID / hash</label>
                    <input type="text" id="tx_hash" name="tx_hash" maxlength="128"
                           placeholder="Paste the transaction ID from your wallet"
                           value="<?php echo svcEscape($form['tx_hash']); ?>" required>

                    <button type="submit" class="svc-btn">Submit deposit</button>

                    <p class="svc-note">
                        Your balance is updated after the deposit is confirmed and reviewed.
                    </p>

                </form>

            </div>

        </div>

        <div>
            <?php svcRenderRequests($requests, $symbol); ?>
        </div>

    </div>

    <?php endif; ?>

</div>
</div>

<script>
document.querySelectorAll('.wallet-copy').forEach(function (btn) {

    btn.addEventListener('click', function () {

        var text = btn.getAttribute('data-copy') || '';

        function done() {
            btn.textContent = 'Copied';
            setTimeout(function () { btn.textContent = 'Copy'; }, 1500);
        }

        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(done);
        } else {
            var temp = document.createElement('textarea');
            temp.value = text;
            temp.style.position = 'fixed';
            temp.style.opacity = '0';
            document.body.appendChild(temp);
            temp.select();
            try { document.execCommand('copy'); done(); } catch (e) {}
            document.body.removeChild(temp);
        }
    });
});
</script>

<?php
require_once __DIR__ . "/inc/mobile_nav.php";
require_once __DIR__ . "/inc/footer.php";
?>