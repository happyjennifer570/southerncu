
<?php
/*
|--------------------------------------------------------------------------
| FINNET SHARED MOBILE BOTTOM NAVIGATION
|--------------------------------------------------------------------------
| Include this file on every customer-facing page.
| The active link is detected automatically.
*/

$currentPage = basename($_SERVER['PHP_SELF']);

$mobileNavItems = [
    [
        'file' => 'index.php',
        'label' => 'Home',
        'icon' => 'bi-house-door-fill'
    ],
    [
        'file' => 'cards.php',
        'label' => 'Cards',
        'icon' => 'bi-credit-card-2-front'
    ],
    [
        'file' => 'transfer.php',
        'label' => 'Transfer',
        'icon' => 'bi-arrow-left-right'
    ],
    [
        'file' => 'alerts.php',
        'label' => 'Alerts',
        'icon' => 'bi-bell'
    ],
    [
        'file' => 'profile.php',
        'label' => 'Profile',
        'icon' => 'bi-person-circle'
    ]
];
?>

<style>
/* FINNET SHARED MOBILE NAVIGATION */

.mobile-bottom-nav {
    display: none;
}

@media (max-width: 767px) {

    .mobile-bottom-nav {
        position: fixed;
        display: flex;
        align-items: center;
        justify-content: space-around;
        left: 0;
        right: 0;
        bottom: 0;
        z-index: 9999;
        min-height: 68px;
        padding: 8px 5px calc(8px + env(safe-area-inset-bottom));
        background: rgba(255,255,255,.97);
        border-top: 1px solid #e5edf5;
        box-shadow: 0 -5px 20px rgba(20,55,85,.08);
        backdrop-filter: blur(12px);
    }

    .mobile-bottom-nav a {
        flex: 1;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 5px;
        color: #8291a1;
        text-decoration: none;
        font-size: 10px;
        font-weight: 600;
        min-width: 0;
    }

    .mobile-bottom-nav a i {
        font-size: 20px;
        line-height: 1;
    }

    .mobile-bottom-nav a.active {
        color: #2366a0;
        font-weight: 800;
    }

    .mobile-bottom-nav a.active i {
        color: #2366a0;
    }
}
</style>

<nav class="mobile-bottom-nav" aria-label="Mobile navigation">

    <?php foreach ($mobileNavItems as $item): ?>

        <a
            href="<?php echo htmlspecialchars($item['file'], ENT_QUOTES, 'UTF-8'); ?>"
            class="<?php echo ($currentPage === $item['file']) ? 'active' : ''; ?>"
            <?php echo ($currentPage === $item['file']) ? 'aria-current="page"' : ''; ?>
        >
            <i class="bi <?php echo htmlspecialchars($item['icon'], ENT_QUOTES, 'UTF-8'); ?>"></i>
            <span><?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?></span>
        </a>

    <?php endforeach; ?>

</nav>
