<?php
/*
|--------------------------------------------------------------------------
| SHARED LOOK FOR THE CUSTOMER PAGES
|--------------------------------------------------------------------------
| Save as: accounts/inc/ui_kit.php
*/

if (!function_exists('bkEsc')) {

    function bkEsc($value) {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('bkStyles')) {

    function bkStyles() {
?>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
body {
    background: #f4f7fb;
}

.main {
    padding: 28px 28px 40px;
}

.bk,
.bk * {
    box-sizing: border-box;
}

.bk {
    --bk-navy: #173f68;
    --bk-navy-dark: #102e4d;
    --bk-navy-light: #245f97;
    --bk-blue: #2366a0;
    --bk-green: #159b72;
    --bk-red: #d9534f;
    --bk-amber: #b7791f;
    --bk-text: #24384b;
    --bk-muted: #6f8094;
    --bk-border: #e5edf5;

    width: 100%;
    max-width: 1000px;
    margin: 0 auto;
    color: var(--bk-text);
    font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
    -webkit-font-smoothing: antialiased;
}

.bk-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 14px;
    margin-bottom: 22px;
}

.bk-head h2 {
    margin: 0;
    color: var(--bk-navy-dark);
    font-size: 26px;
    font-weight: 800;
    letter-spacing: -.3px;
}

.bk-head p {
    margin: 6px 0 0;
    color: var(--bk-muted);
    font-size: 14px;
}

.bk-hero {
    position: relative;
    overflow: hidden;
    padding: 26px 28px;
    border-radius: 20px;
    color: #fff;
    background: linear-gradient(125deg, #102e4d 0%, #173f68 45%, #2f7bb8 100%);
    box-shadow: 0 16px 40px rgba(23, 63, 104, .22);
}

.bk-hero::before,
.bk-hero::after {
    content: "";
    position: absolute;
    border: 1px solid rgba(255, 255, 255, .13);
    border-radius: 50%;
    pointer-events: none;
}

.bk-hero::before {
    width: 280px;
    height: 280px;
    top: -130px;
    right: -70px;
}

.bk-hero::after {
    width: 210px;
    height: 210px;
    bottom: -140px;
    right: 70px;
}

.bk-hero > * {
    position: relative;
    z-index: 1;
}

.bk-card {
    padding: 22px;
    border: 1px solid var(--bk-border);
    border-radius: 16px;
    background: #fff;
    box-shadow: 0 6px 22px rgba(35, 75, 115, .06);
}

.bk-card-title {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 0 0 16px;
    color: var(--bk-navy-dark);
    font-size: 15px;
    font-weight: 800;
}

.bk-card-title i {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 32px;
    height: 32px;
    border-radius: 10px;
    background: #eaf3fc;
    color: var(--bk-blue);
    font-size: 16px;
}

.bk-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    min-height: 46px;
    padding: 0 20px;
    border: none;
    border-radius: 12px;
    background: linear-gradient(135deg, var(--bk-navy-light), var(--bk-navy));
    color: #fff;
    font-family: inherit;
    font-size: 14px;
    font-weight: 700;
    text-decoration: none;
    cursor: pointer;
    box-shadow: 0 8px 20px rgba(23, 63, 104, .22);
    transition: transform .15s, box-shadow .15s;
}

.bk-btn:hover {
    color: #fff;
    transform: translateY(-1px);
    box-shadow: 0 12px 24px rgba(23, 63, 104, .28);
}

.bk-btn:disabled {
    opacity: .6;
    cursor: not-allowed;
    transform: none;
}

.bk-btn-light {
    border: 1.5px solid #cdd9e5;
    background: #fff;
    color: var(--bk-navy);
    box-shadow: none;
}

.bk-btn-light:hover {
    background: #f3f7fb;
    color: var(--bk-navy);
    box-shadow: none;
}

.bk-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 12px;
    border-radius: 20px;
    background: #eef3f8;
    color: #51647a;
    font-size: 12px;
    font-weight: 700;
}

.bk-pill.ok { background: #e5f7f0; color: #0f7a58; }
.bk-pill.wait { background: #fff5e5; color: #b87919; }
.bk-pill.bad { background: #fff0f0; color: #c33e3e; }

.bk-alert {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    margin-bottom: 16px;
    padding: 13px 16px;
    border-radius: 12px;
    font-size: 14px;
    font-weight: 600;
    line-height: 1.55;
}

.bk-alert.ok { background: #e5f7f0; color: #0f7a58; }
.bk-alert.bad { background: #fdf1f0; color: #a02e24; border: 1px solid #f3c9c4; }
.bk-alert.wait { background: #fff5e5; color: #96660b; }
.bk-alert.info { background: #edf5fc; color: #173b5c; }

@media (max-width: 767px) {

    .main {
        padding: 19px 14px 110px;
    }

    .bk-head h2 {
        font-size: 22px;
    }

    .bk-card {
        padding: 18px;
    }

    .bk-hero {
        padding: 22px 18px;
    }
}
</style>
<?php
    }
}