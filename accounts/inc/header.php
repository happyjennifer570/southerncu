
<?php
/*
|--------------------------------------------------------------------------
| SOUTHERN WELLS CREDIT UNION - SHARED CUSTOMER HEADER
|--------------------------------------------------------------------------
| Location: accounts/inc/header.php
*/

if (!isset($settings) || !is_array($settings)) {
    $settingsResult = mysqli_query($conn, "SELECT * FROM website LIMIT 1");
    $settings = $settingsResult ? mysqli_fetch_assoc($settingsResult) : [];
}

$bankName = $settings['bank_name'] ?? 'Southern Wells Credit Union';
$customerName = $user['first_name'] ?? 'Customer';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title><?php echo htmlspecialchars($bankName); ?> | Online Banking</title>

<link rel="icon" type="image/png" href="/brinkscu/images/favicon.png">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

<style>
:root {
    --primary: #1f4e79;
    --primary-dark: #143653;
    --primary-light: #eaf2fa;
    --success: #159b72;
    --danger: #d9534f;
    --background: #f4f7fb;
    --surface: #ffffff;
    --text: #243447;
    --muted: #718096;
    --border: #e6ebf1;
    --sidebar-width: 255px;
    --header-height: 70px;
}

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding-top: var(--header-height);
    background: var(--background);
    color: var(--text);
    font-family: "Segoe UI", Arial, sans-serif;
    overflow-x: hidden;
}

button, input, select, textarea {
    font-family: inherit;
}

a {
    -webkit-tap-highlight-color: transparent;
}

.topbar {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    height: var(--header-height);
    padding: 0 25px;
    background: linear-gradient(110deg, var(--primary-dark), var(--primary));
    color: #fff;
    display: flex;
    align-items: center;
    z-index: 1050;
    box-shadow: 0 3px 14px rgba(15, 39, 64, .16);
}

.menu-toggle {
    width: 42px;
    height: 42px;
    border: 1px solid rgba(255,255,255,.22);
    background: rgba(255,255,255,.10);
    color: #fff;
    border-radius: 10px;
    font-size: 22px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
}

.menu-toggle:hover {
    background: rgba(255,255,255,.2);
}

.brand-area {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-left: 15px;
    min-width: 0;
}

.brand-mark {
    width: 38px;
    height: 38px;
    border-radius: 11px;
    background: rgba(255,255,255,.16);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 21px;
}

.brand-name {
    font-size: 17px;
    font-weight: 750;
    letter-spacing: .2px;
    white-space: normal;
    line-height: 1.2;
}

.brand-caption {
    display: block;
    font-size: 10px;
    font-weight: 500;
    opacity: .75;
    margin-top: 2px;
    letter-spacing: 1px;
}

.topbar-right {
    margin-left: auto;
    display: flex;
    align-items: center;
    gap: 16px;
}

.secure-indicator {
    font-size: 12px;
    color: rgba(255,255,255,.85);
    display: flex;
    align-items: center;
    gap: 6px;
}

.secure-indicator i {
    color: #75e0b6;
}

.profile-toggle {
    border: 1px solid rgba(255,255,255,.2);
    background: rgba(255,255,255,.12);
    color: #fff;
    border-radius: 12px;
    padding: 7px 12px;
    display: flex;
    align-items: center;
    gap: 9px;
}

.profile-toggle:hover,
.profile-toggle:focus {
    color: #fff;
    background: rgba(255,255,255,.2);
}

.profile-avatar {
    width: 33px;
    height: 33px;
    border-radius: 50%;
    background: #fff;
    color: var(--primary);
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
}

.profile-name {
    font-size: 13px;
    font-weight: 650;
}

.dropdown-menu {
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 8px;
    box-shadow: 0 12px 30px rgba(0,0,0,.12);
    min-width: 190px;
}

.dropdown-item {
    padding: 10px 12px;
    border-radius: 8px;
    font-size: 14px;
}

.dropdown-item i {
    margin-right: 8px;
}

@media(max-width: 600px) {
    .topbar {
        padding: 0 12px;
        height: 64px;
    }

    body {
        padding-top: 64px;
    }

    .brand-area {
        margin-left: 9px;
        gap: 8px;
    }

    .brand-mark {
        width: 34px;
        height: 34px;
        font-size: 18px;
    }

    .brand-name {
        font-size: 13px;
    }

    .brand-caption {
        font-size: 8px;
    }

    .secure-indicator {
        display: none;
    }

    .profile-toggle {
        padding: 5px;
        border: none;
        background: transparent;
    }

    .profile-name,
    .profile-toggle .dropdown-caret {
        display: none;
    }
}
</style>
</head>

<body>

<header class="topbar">

    <button type="button" class="menu-toggle" id="menuBtn" aria-label="Toggle navigation">
        <i class="bi bi-list"></i>
    </button>

    <div class="brand-area">
        <div class="brand-mark">
            <i class="bi bi-bank2"></i>
        </div>

        <div class="brand-name">
            <?php echo htmlspecialchars($bankName); ?>
            <span class="brand-caption">SECURE ONLINE BANKING</span>
        </div>
    </div>

    <div class="topbar-right">

        <div class="secure-indicator">
            <i class="bi bi-shield-lock-fill"></i>
            Secure Banking
        </div>

        <div class="dropdown">

            <button class="profile-toggle dropdown-toggle"
                    type="button"
                    data-bs-toggle="dropdown"
                    aria-expanded="false">

                <span class="profile-avatar">
                    <?php echo strtoupper(substr($customerName, 0, 1)); ?>
                </span>

                <span class="profile-name">
                    <?php echo htmlspecialchars(strtoupper($customerName)); ?>
                </span>

            </button>

            <ul class="dropdown-menu dropdown-menu-end">

                <li>
                    <a class="dropdown-item" href="profile.php">
                        <i class="bi bi-person"></i> My Profile
                    </a>
                </li>

                <li>
                    <a class="dropdown-item" href="settings.php">
                        <i class="bi bi-gear"></i> Settings
                    </a>
                </li>

                <li><hr class="dropdown-divider"></li>

                <li>
                    <a class="dropdown-item text-danger" href="logout.php">
                        <i class="bi bi-box-arrow-right"></i> Logout
                    </a>
                </li>

            </ul>

        </div>

    </div>

</header>
