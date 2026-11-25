<?php
/*
|--------------------------------------------------------------------------
| FINANCIAL SERVICES SECTION (included by the dashboard)
|--------------------------------------------------------------------------
| Featured services get their own tile on the dashboard.
| The "More" panel lists ALL services, including the featured ones.
| A service whose page file does not exist shows "Coming soon".
*/
require_once __DIR__ . '/services_registry.php';

$fsRoot = dirname(__DIR__);

$fsFeatured = [];
$fsAll = [];
$fsHasPending = false;

foreach (regServices() as $fsItem) {

    $fsItem['live'] = is_file($fsRoot . '/' . $fsItem['file']);

    if (!$fsItem['live']) {
        $fsHasPending = true;
    }

    /* Every service goes into the More panel */
    $fsAll[] = $fsItem;

    /* Featured services also get their own tile on the dashboard */
    if (!empty($fsItem['featured'])) {
        $fsFeatured[] = $fsItem;
    }
}

if (!function_exists('svxTile')) {

    function svxTile(array $item) {

        $logo = regLogo($item, 46);
        $title = regEsc($item['title']);
        $desc = regEsc($item['desc']);

        if (!empty($item['live'])) {

            return '<a href="' . regEsc($item['file']) . '" class="svx-tile">'
                . '<i class="bi bi-arrow-up-right svx-arrow"></i>'
                . '<span class="svx-logo">' . $logo . '</span>'
                . '<span class="svx-title">' . $title . '</span>'
                . '<span class="svx-desc">' . $desc . '</span>'
                . '</a>';
        }

        return '<div class="svx-tile is-soon">'
            . '<span class="svx-logo">' . $logo . '</span>'
            . '<span class="svx-title">' . $title . '</span>'
            . '<span class="svx-desc">' . $desc . '</span>'
            . '<span class="svx-soon">Coming soon</span>'
            . '</div>';
    }
}
?>

<style>
/* ---------- TILES ---------- */

.svx-grid {
    display: grid;
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 14px;
}

.svx-tile {
    position: relative;
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 4px;
    width: 100%;
    min-height: 140px;
    padding: 18px 16px;
    border: 1px solid var(--dash-border, #e5edf5);
    border-radius: 14px;
    background: #fff;
    color: var(--dash-text, #24384b);
    text-decoration: none;
    text-align: left;
    font: inherit;
    cursor: pointer;
    transition: .2s ease;
    -webkit-appearance: none;
    appearance: none;
}

a.svx-tile:hover,
button.svx-tile:hover {
    border-color: #c8d9e9;
    background: #f8fbff;
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(35, 75, 115, .07);
    color: var(--dash-primary, #2366a0);
}

.svx-logo {
    display: block;
    margin-bottom: 8px;
    line-height: 0;
}

.svx-title {
    display: block;
    font-size: 14px;
    font-weight: 800;
}

.svx-desc {
    display: block;
    font-size: 12px;
    line-height: 1.45;
    color: var(--dash-muted, #6f8094);
}

.svx-arrow {
    position: absolute;
    top: 16px;
    right: 16px;
    font-size: 14px;
    color: #9db0c3;
}

.svx-soon {
    display: inline-block;
    margin-top: 6px;
    padding: 3px 9px;
    border-radius: 20px;
    background: #f1f3f5;
    color: var(--dash-muted, #6f8094);
    font-size: 12px;
    font-weight: 700;
}

.svx-tile.is-soon {
    background: #fbfcfe;
    cursor: default;
}

.svx-tile.is-soon .svx-logo {
    opacity: .7;
}

/* ---------- MORE PANEL ---------- */
/* The panel is moved to the end of <body> by the script below, and sits above
   everything, including the bottom navigation bar. */

.svx-overlay {
    position: fixed;
    top: 0;
    right: 0;
    bottom: 0;
    left: 0;
    z-index: 2147483000;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
    background: rgba(10, 25, 45, .55);
}

.svx-overlay[hidden] {
    display: none;
}

.svx-sheet {
    width: 100%;
    max-width: 640px;
    max-height: 86vh;
    overflow-y: auto;
    -webkit-overflow-scrolling: touch;
    padding: 22px;
    border-radius: 18px;
    background: #fff;
    box-shadow: 0 24px 60px rgba(0, 0, 0, .25);
}

.svx-sheet-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 18px;
}

.svx-sheet-head h5 {
    margin: 0;
    font-size: 17px;
    font-weight: 800;
    color: var(--dash-dark, #173b5c);
}

.svx-close {
    width: 36px;
    height: 36px;
    border: none;
    border-radius: 50%;
    background: #eef3f8;
    color: #42566d;
    font-size: 18px;
    cursor: pointer;
}

.svx-close:hover {
    background: #dde7f1;
}

.svx-sheet-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
}

/* ---------- TABLET ---------- */

@media (max-width: 1199px) {

    .svx-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
}

/* ---------- PHONES ---------- */

@media (max-width: 767px) {

    .svx-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }

    .svx-tile {
        min-height: 128px;
        padding: 15px 13px;
    }

    /* "More" stretches across the full width on its own row */
    .svx-grid > #svxMoreBtn {
        grid-column: 1 / -1;
        flex-direction: row;
        align-items: center;
        gap: 14px;
        min-height: 0;
        padding: 14px 16px;
    }

    .svx-grid > #svxMoreBtn .svx-logo {
        margin-bottom: 0;
    }

    .svx-grid > #svxMoreBtn .svx-text {
        display: block;
        text-align: left;
    }

    .svx-sheet-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }
}

@media (max-width: 600px) {

    .svx-overlay {
        align-items: flex-end;
        padding: 0;
    }

    .svx-sheet {
        max-width: 100%;
        max-height: 80vh;
        max-height: 80dvh;
        padding: 20px 16px calc(28px + env(safe-area-inset-bottom, 0px));
        border-radius: 20px 20px 0 0;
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

    <div class="svx-grid">

        <?php foreach ($fsFeatured as $fsItem): ?>
            <?php echo svxTile($fsItem); ?>
        <?php endforeach; ?>

        <?php if (count($fsAll) > count($fsFeatured)): ?>

            <button
                type="button"
                class="svx-tile"
                id="svxMoreBtn"
                aria-haspopup="dialog"
                aria-controls="svxPanel"
                aria-expanded="false"
            >
                <span class="svx-logo">
                    <span style="display:inline-flex;align-items:center;justify-content:center;width:46px;height:46px;border-radius:12px;background:#eaf3fc;color:#2366a0;font-size:22px;">
                        <i class="bi bi-grid-3x3-gap-fill"></i>
                    </span>
                </span>
                <span class="svx-text">
                    <span class="svx-title">More</span>
                    <span class="svx-desc">All <?php echo (int)count($fsAll); ?> services</span>
                </span>
            </button>

        <?php endif; ?>

    </div>

</div>

<?php if (count($fsAll) > count($fsFeatured)): ?>

<div class="svx-overlay" id="svxOverlay" hidden>

    <div class="svx-sheet" id="svxPanel" role="dialog" aria-modal="true" aria-labelledby="svxTitle">

        <div class="svx-sheet-head">
            <h5 id="svxTitle">All services</h5>
            <button type="button" class="svx-close" id="svxClose" aria-label="Close">&times;</button>
        </div>

        <div class="svx-sheet-grid">
            <?php foreach ($fsAll as $fsItem): ?>
                <?php echo svxTile($fsItem); ?>
            <?php endforeach; ?>
        </div>

    </div>

</div>

<script>
(function () {

    var openBtn = document.getElementById('svxMoreBtn');
    var overlay = document.getElementById('svxOverlay');
    var sheet = document.getElementById('svxPanel');
    var closeBtn = document.getElementById('svxClose');

    if (!openBtn || !overlay || !sheet || !closeBtn) {
        return;
    }

    /* Move the panel to the end of <body> so no parent element on the page
       can trap it underneath the bottom navigation bar. */
    document.body.appendChild(overlay);

    function openPanel() {
        overlay.hidden = false;
        document.body.style.overflow = 'hidden';
        openBtn.setAttribute('aria-expanded', 'true');
        closeBtn.focus();
    }

    function closePanel() {
        overlay.hidden = true;
        document.body.style.overflow = '';
        openBtn.setAttribute('aria-expanded', 'false');
        openBtn.focus();
    }

    openBtn.addEventListener('click', openPanel);
    closeBtn.addEventListener('click', closePanel);

    overlay.addEventListener('click', function (e) {
        if (e.target === overlay) {
            closePanel();
        }
    });

    document.addEventListener('keydown', function (e) {

        if (overlay.hidden) {
            return;
        }

        if (e.key === 'Escape') {
            closePanel();
            return;
        }

        if (e.key === 'Tab') {

            var items = sheet.querySelectorAll('a[href], button:not([disabled])');

            if (items.length === 0) {
                return;
            }

            var first = items[0];
            var last = items[items.length - 1];

            if (e.shiftKey && document.activeElement === first) {
                e.preventDefault();
                last.focus();
            } else if (!e.shiftKey && document.activeElement === last) {
                e.preventDefault();
                first.focus();
            }
        }
    });

})();
</script>

<?php endif; ?>