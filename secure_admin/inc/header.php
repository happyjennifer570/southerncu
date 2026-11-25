
<?php
// Load database connection
require_once __DIR__ . '/../../inc/conn.php';

// Get bank name from website settings
$settingsResult = mysqli_query($conn, "SELECT bank_name FROM website LIMIT 1");
$settings = $settingsResult ? (mysqli_fetch_assoc($settingsResult) ?: []) : [];

$bankName = htmlspecialchars(
    $settings['bank_name'] ?? 'Bank',
    ENT_QUOTES,
    'UTF-8'
);
?>

<div class="admin-header">

    <button
        type="button"
        id="menuToggle"
        class="menu-btn"
        aria-label="Toggle navigation menu"
        aria-controls="sidebar"
        aria-expanded="false"
    >
        <span class="menu-icon">&#9776;</span>
    </button>

    <div class="brand">
        <?php echo $bankName; ?> Admin
    </div>

    <div class="admin-user">
        <span class="admin-user-icon">&#128100;</span>
        <span>Administrator</span>
    </div>

</div>

<style>
.admin-header {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 65px;
    box-sizing: border-box;
    background: #102f55;
    display: flex;
    align-items: center;
    gap: 18px;
    padding: 0 22px;
    color: #fff;
    z-index: 1200;
    box-shadow: 0 3px 12px rgba(0,0,0,.16);
}

.brand {
    font-size: 19px;
    font-weight: 700;
    letter-spacing: .3px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.admin-user {
    margin-left: auto;
    display: flex;
    align-items: center;
    gap: 9px;
    font-size: 14px;
    font-weight: 500;
    flex-shrink: 0;
}

.admin-user-icon {
    width: 32px;
    height: 32px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: rgba(255,255,255,.15);
    border-radius: 50%;
    font-size: 17px;
}

.menu-btn {
    width: 40px;
    height: 40px;
    flex-shrink: 0;
    background: transparent;
    border: 0;
    border-radius: 6px;
    color: #fff;
    font-size: 25px;
    cursor: pointer;
}

.menu-btn:hover {
    background: rgba(255,255,255,.13);
}

@media (max-width: 600px) {
    .admin-header {
        padding: 0 13px;
        gap: 10px;
    }

    .brand {
        font-size: 16px;
    }

    .admin-user {
        font-size: 12px;
        gap: 6px;
    }
}
</style>

<script>
document.addEventListener("DOMContentLoaded", function () {

    const menuToggle = document.getElementById("menuToggle");
    const sidebar = document.getElementById("sidebar");
    const overlay = document.getElementById("sidebarOverlay");
    const main = document.getElementById("mainContent");

    if (!menuToggle || !sidebar) return;

    function isMobile() {
        return window.innerWidth <= 992;
    }

    function openMenu() {

        sidebar.classList.remove("hide");
        sidebar.classList.add("show");

        if (isMobile() && overlay) {
            overlay.classList.add("visible");
        }

        menuToggle.setAttribute("aria-expanded", "true");
    }

    function closeMenu() {

        sidebar.classList.remove("show");

        if (overlay) {
            overlay.classList.remove("visible");
        }

        menuToggle.setAttribute("aria-expanded", "false");
    }

    menuToggle.addEventListener("click", function () {

        if (isMobile()) {

            if (sidebar.classList.contains("show")) {
                closeMenu();
            } else {
                openMenu();
            }

        } else {

            sidebar.classList.toggle("hide");

            if (main) {
                main.classList.toggle("full");
            }

            menuToggle.setAttribute(
                "aria-expanded",
                sidebar.classList.contains("hide") ? "false" : "true"
            );
        }

    });

    if (overlay) {
        overlay.addEventListener("click", closeMenu);
    }

    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape") {
            closeMenu();
        }
    });

    window.addEventListener("resize", function () {

        sidebar.classList.remove("show", "hide");

        if (overlay) {
            overlay.classList.remove("visible");
        }

        if (main) {
            main.classList.remove("full");
        }

        menuToggle.setAttribute("aria-expanded", "false");

    });

});
</script>
