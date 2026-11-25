
<?php
$currentPage = basename($_SERVER['PHP_SELF'] ?? '');

$navItems = [
    [
        'section' => 'MAIN MENU',
        'items' => [
            ['label' => 'Dashboard', 'url' => 'index.php', 'icon' => 'bi-grid-1x2'],
            ['label' => 'Transfers', 'url' => 'transfer.php', 'icon' => 'bi-arrow-left-right'],
            ['label' => 'Transactions', 'url' => 'transactions.php', 'icon' => 'bi-clock-history'],
        ]
    ],
    [
        'section' => 'MY FINANCES',
        'items' => [
            ['label' => 'My Cards', 'url' => 'cards.php', 'icon' => 'bi-credit-card-2-front'],
            ['label' => 'Loans', 'url' => 'loan.php', 'icon' => 'bi-cash-stack'],
            ['label' => 'Notifications', 'url' => 'alerts.php', 'icon' => 'bi-bell'],
        ]
    ],
    [
        'section' => 'ACCOUNT',
        'items' => [
            ['label' => 'My Profile', 'url' => 'profile.php', 'icon' => 'bi-person'],
            ['label' => 'Settings', 'url' => 'settings.php', 'icon' => 'bi-gear'],
        ]
    ]
];
?>

<style>
/* SIDEBAR */
.sidebar {
    position: fixed;
    top: var(--header-height, 70px);
    left: 0;
    bottom: 0;
    width: var(--sidebar-width, 255px);
    background: #ffffff;
    border-right: 1px solid #e7edf3;
    z-index: 950;
    overflow-y: auto;
    overflow-x: hidden;
    padding: 22px 15px 25px;
    transition: transform .28s ease, width .28s ease;
    scrollbar-width: thin;
}

.sidebar-section {
    margin-bottom: 25px;
}

.sidebar-section-title {
    padding: 0 12px;
    margin-bottom: 10px;
    color: #91a0af;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1.2px;
}

.sidebar-link {
    display: flex;
    align-items: center;
    gap: 13px;
    min-height: 46px;
    padding: 0 13px;
    margin-bottom: 5px;
    border-radius: 10px;
    color: #536477;
    text-decoration: none;
    font-size: 13px;
    font-weight: 600;
    transition: background .2s ease, color .2s ease;
}

.sidebar-link i {
    width: 20px;
    font-size: 17px;
    text-align: center;
}

.sidebar-link:hover {
    background: #f0f5fa;
    color: #1f4e79;
}

.sidebar-link.active {
    background: #eaf2fa;
    color: #1f4e79;
    font-weight: 700;
}

.sidebar-link.active i {
    color: #1f4e79;
}

.sidebar-bottom {
    margin-top: 25px;
    padding-top: 18px;
    border-top: 1px solid #edf1f5;
}

.sidebar-link.logout {
    color: #d94b4b;
}

.sidebar-link.logout:hover {
    background: #fff0f0;
    color: #c62828;
}

/* SIDEBAR OVERLAY */
.sidebar-overlay {
    display: none;
    position: fixed;
    inset: var(--header-height, 70px) 0 0;
    background: rgba(12, 27, 43, .48);
    z-index: 940;
}

/* MAIN CONTENT POSITION */
.main {
    margin-left: var(--sidebar-width, 255px);
    min-height: calc(100vh - var(--header-height, 70px));
    padding: 28px;
    transition: margin-left .28s ease;
}

.main.expanded {
    margin-left: 0;
}

/* DESKTOP COLLAPSE */
.sidebar.collapsed {
    transform: translateX(-100%);
}

/* MOBILE */
@media (max-width: 991px) {
    .sidebar {
        top: var(--header-height, 64px);
        width: 270px;
        transform: translateX(-100%);
        box-shadow: 12px 0 35px rgba(15, 35, 55, .12);
    }

    .sidebar.show {
        transform: translateX(0);
    }

    .sidebar-overlay.show {
        display: block;
    }

    .main {
        margin-left: 0;
        padding: 20px 15px;
    }

    .main.expanded {
        margin-left: 0;
    }
}

@media (max-width: 480px) {
    .main {
        padding: 17px 12px;
    }

    .sidebar {
        width: min(285px, 85vw);
    }
}
</style>

<aside class="sidebar" id="sidebar">

    <?php foreach ($navItems as $section): ?>
        <div class="sidebar-section">

            <div class="sidebar-section-title">
                <?php echo htmlspecialchars($section['section']); ?>
            </div>

            <?php foreach ($section['items'] as $item): ?>
                <?php
                    $isActive = ($currentPage === $item['url']);
                ?>

                <a
                    href="<?php echo htmlspecialchars($item['url']); ?>"
                    class="sidebar-link <?php echo $isActive ? 'active' : ''; ?>"
                    <?php echo $isActive ? 'aria-current="page"' : ''; ?>
                >
                    <i class="bi <?php echo htmlspecialchars($item['icon']); ?>"></i>
                    <span><?php echo htmlspecialchars($item['label']); ?></span>
                </a>

            <?php endforeach; ?>

        </div>
    <?php endforeach; ?>

    <div class="sidebar-bottom">
        <a href="logout.php" class="sidebar-link logout">
            <i class="bi bi-box-arrow-right"></i>
            <span>Logout</span>
        </a>
    </div>

</aside>

<div class="sidebar-overlay" id="sidebarOverlay"></div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const menuBtn = document.getElementById('menuBtn');
    const main = document.getElementById('main');

    if (!sidebar || !menuBtn || !overlay) {
        return;
    }

    function isMobile() {
        return window.innerWidth <= 991;
    }

    function openMobileMenu() {
        sidebar.classList.add('show');
        overlay.classList.add('show');
        document.body.style.overflow = 'hidden';
    }

    function closeMobileMenu() {
        sidebar.classList.remove('show');
        overlay.classList.remove('show');
        document.body.style.overflow = '';
    }

    menuBtn.addEventListener('click', function () {

        if (isMobile()) {
            if (sidebar.classList.contains('show')) {
                closeMobileMenu();
            } else {
                openMobileMenu();
            }
        } else {
            sidebar.classList.toggle('collapsed');

            if (main) {
                main.classList.toggle('expanded');
            }
        }

    });

    overlay.addEventListener('click', closeMobileMenu);

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeMobileMenu();
        }
    });

    window.addEventListener('resize', function () {
        if (!isMobile()) {
            closeMobileMenu();
        }
    });

});
</script>
