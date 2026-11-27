<?php
/*
|--------------------------------------------------------------------------
| BACK BUTTON "DO YOU WANT TO LOG OUT?" POP-UP
|--------------------------------------------------------------------------
| Save as: accounts/inc/back_logout.php
| Include it near the end of the dashboard page (see index.php).
|
| The text is normal page HTML (not a browser confirm box), so browser
| translators such as Google Translate can translate it.
*/
?>

<style>
.bl-overlay {
    position: fixed;
    top: 0;
    right: 0;
    bottom: 0;
    left: 0;
    z-index: 2147483500;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 20px;
    background: rgba(10, 25, 45, .6);
    font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
}

.bl-overlay.show {
    display: flex;
}

.bl-box {
    width: 100%;
    max-width: 400px;
    padding: 28px 24px 22px;
    border-radius: 18px;
    background: #fff;
    text-align: center;
    box-shadow: 0 24px 60px rgba(0, 0, 0, .3);
}

.bl-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 58px;
    height: 58px;
    margin: 0 auto 14px;
    border-radius: 50%;
    background: #fdeeee;
    color: #c0392b;
    font-size: 26px;
}

.bl-box h2 {
    margin: 0 0 10px;
    color: #102e4d;
    font-size: 20px;
    font-weight: 800;
}

.bl-box p {
    margin: 0 0 6px;
    color: #5b6b7d;
    font-size: 14px;
    line-height: 1.65;
}

.bl-actions {
    display: flex;
    gap: 10px;
    margin-top: 20px;
}

.bl-actions button {
    flex: 1;
    min-height: 46px;
    border: none;
    border-radius: 12px;
    font-family: inherit;
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
}

.bl-stay {
    background: #173f68;
    color: #fff;
}

.bl-stay:hover {
    background: #102e4d;
}

.bl-out {
    border: 1.5px solid #cdd9e5 !important;
    background: #fff;
    color: #c0392b;
}

.bl-out:hover {
    background: #fdf1f0;
}

@media (max-width: 480px) {

    .bl-actions {
        flex-direction: column-reverse;
    }
}
</style>

<div class="bl-overlay" id="blOverlay" role="alertdialog" aria-modal="true" aria-labelledby="blTitle">

    <div class="bl-box">

        <div class="bl-icon">&#10140;</div>

        <h2 id="blTitle">Do you want to log out?</h2>

        <p>
            Going back will take you out of your online banking session.
            Choose Stay signed in to keep using your account.
        </p>

        <div class="bl-actions">
            <button type="button" class="bl-stay" id="blStay">Stay signed in</button>
            <button type="button" class="bl-out" id="blOut">Log out</button>
        </div>

    </div>

</div>

<script>
(function () {

    var overlay = document.getElementById("blOverlay");
    var stayBtn = document.getElementById("blStay");
    var outBtn = document.getElementById("blOut");

    if (!overlay || !stayBtn || !outBtn) {
        return;
    }

    var leaving = false;

    /* Keep the pop-up above everything else on the page */
    document.body.appendChild(overlay);

    /* Add one extra history entry, so Back stays on this page and asks first */
    history.pushState({ stay: true }, "", location.href);

    function show() {

        overlay.classList.add("show");

        try { stayBtn.focus(); } catch (e) {}
    }

    function hide() {
        overlay.classList.remove("show");
    }

    window.addEventListener("popstate", function () {

        if (leaving) {
            return;
        }

        /* Put the page back where it was, then ask */
        history.pushState({ stay: true }, "", location.href);

        show();
    });

    stayBtn.addEventListener("click", hide);

    outBtn.addEventListener("click", function () {

        leaving = true;

        window.location.href = "logout.php";
    });

    /* Escape or a tap outside the box also means "stay" */
    document.addEventListener("keydown", function (event) {

        if (event.key === "Escape" && overlay.classList.contains("show")) {
            hide();
        }
    });

    overlay.addEventListener("click", function (event) {

        if (event.target === overlay) {
            hide();
        }
    });

})();
</script>