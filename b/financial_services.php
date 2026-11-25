<?php
/*
|--------------------------------------------------------------------------
| FINANCIAL SERVICES SECTION (included by the dashboard)
|--------------------------------------------------------------------------
| A tile becomes a link automatically when its page file exists in the
| same folder as the dashboard.
*/
$fsServices = [
    [
        'title' => 'Electricity',
        'desc'  => 'Pay your electricity bill',
        'icon'  => 'bi-lightning-charge',
        'color' => '#e08a12',
        'bg'    => '#fff4e0',
        'file'  => 'electricity.php'
    ],
    [
        'title' => 'PayPal',
        'desc'  => 'Send money to PayPal',
        'icon'  => 'bi-paypal',
        'color' => '#0879bd',
        'bg'    => '#e6f3fb',
        'file'  => 'paypal.php'
    ],
    [
        'title' => 'Investments',
        'desc'  => 'Grow your savings',
        'icon'  => 'bi-graph-up-arrow',
        'color' => '#159b72',
        'bg'    => '#e7f7f1',
        'file'  => 'investments.php'
    ],
    [
        'title' => 'Crypto Deposit',
        'desc'  => 'Fund with cryptocurrency',
        'icon'  => 'bi-currency-bitcoin',
        'color' => '#e8820c',
        'bg'    => '#fff1e3',
        'file'  => 'crypto_deposit.php'
    ]
];

$fsHasPending = false;

foreach ($fsServices as $fsIndex => $fsItem) {
    $fsLive = is_file(dirname(__DIR__) . '/' . $fsItem['file']);
    $fsServices[$fsIndex]['live'] = $fsLive;

    if (!$fsLive) {
        $fsHasPending = true;
    }
}
?>

<style>
.fs-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
}

.fs-tile {
    position: relative;
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 4px;
    min-height: 140px;
    padding: 18px 16px;
    border: 1px solid #e5edf5;
    border-radius: 14px;
    background: #fff;
    color: #24384b;
    text-decoration: none;
    transition: .2s ease;
}

a.fs-tile:hover {
    border-color: #c8d9e9;
    background: #f8fbff;
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(35, 75, 115, .07);
    color: #2366a0;
}

.fs-icon {
    width: 46px;
    height: 46px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 8px;
    border-radius: 13px;
    font-size: 22px;
}

.fs-title {
    font-size: 14px;
    font-weight: 800;
}

.fs-desc {
    font-size: 12px;
    line-height: 1.45;
    color: #6f8094;
}

.fs-arrow {
    position: absolute;
    top: 16px;
    right: 16px;
    font-size: 14px;
    color: #9db0c3;
}

.fs-soon {
    margin-top: 6px;
    padding: 3px 9px;
    border-radius: 20px;
    background: #f1f3f5;
    color: #6f8094;
    font-size: 11px;
    font-weight: 700;
}

.fs-tile.is-soon {
    background: #fbfcfe;
    cursor: default;
}

.fs-tile.is-soon .fs-icon {
    opacity: .7;
}

@media (max-width: 1199px) {
    .fs-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 767px) {
    .fs-grid {
        gap: 10px;
    }

    .fs-tile {
        min-height: 128px;
        padding: 15px 13px;
    }
}

@media (max-width: 340px) {
    .fs-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="dashboard-card mb-4">

    <div class="card-heading">

        <h5>Financial Services</h5>

        <?php if ($fsHasPending): ?>
            <span class="card-heading-note">More services coming soon</span>
        <?php endif; ?>

    </div>

    <div class="fs-grid">

        <?php foreach ($fsServices as $fsItem): ?>

            <?php if ($fsItem['live']): ?>

                <a href="<?php echo htmlspecialchars($fsItem['file'], ENT_QUOTES, 'UTF-8'); ?>" class="fs-tile">

                    <i class="bi bi-arrow-up-right fs-arrow"></i>

                    <div class="fs-icon" style="background: <?php echo $fsItem['bg']; ?>; color: <?php echo $fsItem['color']; ?>;">
                        <i class="bi <?php echo $fsItem['icon']; ?>"></i>
                    </div>

                    <div class="fs-title"><?php echo htmlspecialchars($fsItem['title'], ENT_QUOTES, 'UTF-8'); ?></div>
                    <div class="fs-desc"><?php echo htmlspecialchars($fsItem['desc'], ENT_QUOTES, 'UTF-8'); ?></div>

                </a>

            <?php else: ?>

                <div class="fs-tile is-soon">

                    <div class="fs-icon" style="background: <?php echo $fsItem['bg']; ?>; color: <?php echo $fsItem['color']; ?>;">
                        <i class="bi <?php echo $fsItem['icon']; ?>"></i>
                    </div>

                    <div class="fs-title"><?php echo htmlspecialchars($fsItem['title'], ENT_QUOTES, 'UTF-8'); ?></div>
                    <div class="fs-desc"><?php echo htmlspecialchars($fsItem['desc'], ENT_QUOTES, 'UTF-8'); ?></div>
                    <span class="fs-soon">Coming soon</span>

                </div>

            <?php endif; ?>

        <?php endforeach; ?>

    </div>

</div>