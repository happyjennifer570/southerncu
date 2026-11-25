<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>

<div class="sidebar-overlay" id="sidebarOverlay"></div>

<aside class="admin-sidebar" id="sidebar">

    <div class="sidebar-profile">
        <div class="sidebar-avatar">&#128100;</div>
        <div>
            <div class="profile-name">Administrator</div>
            <div class="profile-role">Admin Panel</div>
        </div>
    </div>

    <div class="sidebar-section">MAIN MENU</div>

    <a href="dashboard.php" class="<?php echo ($current_page == 'dashboard.php') ? 'active' : ''; ?>">
        <span class="nav-icon">&#9632;</span> Dashboard
    </a>

    <a href="users.php" class="<?php echo ($current_page == 'users.php') ? 'active' : ''; ?>">
        <span class="nav-icon">&#128101;</span> Users
    </a>

    <a href="user_otp_control.php" class="<?php echo ($current_page == 'user_otp_control.php') ? 'active' : ''; ?>">
        <span class="nav-icon">&#128274;</span> Control Logins
    </a>

    <div class="sidebar-section">ACCOUNT MANAGEMENT</div>

    <a href="fund_accounts.php" class="<?php echo ($current_page == 'fund_accounts.php') ? 'active' : ''; ?>">
        <span class="nav-icon">&#128176;</span> Fund Accounts
    </a>

    <a href="debit_accounts.php" class="<?php echo ($current_page == 'debit_accounts.php') ? 'active' : ''; ?>">
        <span class="nav-icon">&#128179;</span> Debit Accounts
    </a>

    <a href="transaction_history_account.php" class="<?php echo ($current_page == 'transaction_history_account.php') ? 'active' : ''; ?>">
        <span class="nav-icon">&#128196;</span> Transaction History
    </a>

    <div class="sidebar-section">TRANSFER MANAGEMENT</div>

    <a href="admin_transfer_codes.php" class="<?php echo ($current_page == 'admin_transfer_codes.php' || $current_page == 'admin_transfer_codes_manage.php') ? 'active' : ''; ?>">
        <span class="nav-icon">&#128273;</span> Transfer Codes Mgt
    </a>

    <a href="admin_transfer_block.php" class="<?php echo ($current_page == 'admin_transfer_block.php') ? 'active' : ''; ?>">
        <span class="nav-icon">&#128683;</span> Block Transfer
    </a>

    <div class="sidebar-section">SERVICES</div>

    <a href="service_users.php" class="<?php echo ($current_page == 'service_users.php' || $current_page == 'service_user_requests.php' || $current_page == 'service_requests.php') ? 'active' : ''; ?>">
        <span class="nav-icon">&#128203;</span> Service Requests
    </a>

    <div class="sidebar-section">CARDS & LOANS</div>

    <a href="card_users.php" class="<?php echo ($current_page == 'card_users.php' || $current_page == 'card_requests.php') ? 'active' : ''; ?>">
        <span class="nav-icon">&#128179;</span> Cards
    </a>

    <a href="loan_accounts.php" class="<?php echo ($current_page == 'loan_accounts.php' || $current_page == 'loan_requests.php') ? 'active' : ''; ?>">
        <span class="nav-icon">&#128181;</span> Approve Loan
    </a>

    <a href="loan_settings.php" class="<?php echo ($current_page == 'loan_settings.php') ? 'active' : ''; ?>">
    <span class="nav-icon">&#9881;</span> General Loan Settings
    </a>

    <a href="user_loan_settings.php" class="<?php echo ($current_page == 'user_loan_settings.php' || $current_page == 'edit_user_loan_limit.php') ? 'active' : ''; ?>">
        <span class="nav-icon">&#9881;</span> User Loan Limit
    </a>

    <div class="sidebar-section">SYSTEM</div>

    <a href="reset.php" class="<?php echo ($current_page == 'reset.php') ? 'active' : ''; ?>">
        <span class="nav-icon">&#128273;</span> Reset Password
    </a>

    <a href="settings.php" class="<?php echo ($current_page == 'settings.php') ? 'active' : ''; ?>">
        <span class="nav-icon">&#9881;</span> Settings
    </a>

    <a href="logout.php" class="logout-link">
        <span class="nav-icon">&#10140;</span> Logout
    </a>

</aside>

<style>
.admin-sidebar {
    position: fixed;
    top: 65px;
    left: 0;
    bottom: 0;
    width: 260px;
    box-sizing: border-box;
    background: #123b68;
    padding: 18px 12px 25px;
    overflow-y: auto;
    overflow-x: hidden;
    z-index: 1100;
    transition: transform .3s ease;
    scrollbar-width: thin;
    scrollbar-color: rgba(255,255,255,.3) transparent;
}

.sidebar-profile {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 10px 20px;
    margin-bottom: 12px;
    border-bottom: 1px solid rgba(255,255,255,.16);
}

.sidebar-avatar {
    width: 42px;
    height: 42px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(255,255,255,.15);
    border-radius: 50%;
    font-size: 21px;
}

.profile-name {
    color: #fff;
    font-size: 14px;
    font-weight: 700;
}

.profile-role {
    color: #c3d4e8;
    font-size: 12px;
    margin-top: 4px;
}

.sidebar-section {
    color: #9db8d6;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 1.1px;
    padding: 17px 12px 8px;
}

.admin-sidebar a {
    display: flex;
    align-items: center;
    gap: 12px;
    min-height: 44px;
    box-sizing: border-box;
    padding: 11px 13px;
    margin: 3px 0;
    color: #e5edf7;
    text-decoration: none;
    font-size: 13px;
    font-weight: 500;
    border-radius: 6px;
    border-left: 3px solid transparent;
    transition: background .2s, color .2s;
}

.admin-sidebar a:hover {
    background: rgba(255,255,255,.11);
    color: #fff;
}

.admin-sidebar a.active {
    background: #fff;
    color: #123b68;
    border-left-color: #4da3ff;
    font-weight: 700;
}

.nav-icon {
    width: 20px;
    flex-shrink: 0;
    text-align: center;
    font-size: 16px;
}

.admin-sidebar .logout-link {
    margin-top: 18px;
    color: #ffd1d1;
    border-top: 1px solid rgba(255,255,255,.14);
    border-radius: 0 0 6px 6px;
    padding-top: 16px;
}

.admin-sidebar .logout-link:hover {
    background: rgba(255,70,70,.15);
    color: #fff;
}

.sidebar-overlay {
    display: none;
    position: fixed;
    inset: 65px 0 0;
    background: rgba(0,0,0,.48);
    z-index: 1050;
}

.sidebar-overlay.visible {
    display: block;
}

@media (max-width: 992px) {
    .admin-sidebar {
        transform: translateX(-100%);
        width: 260px;
    }

    .admin-sidebar.show {
        transform: translateX(0);
    }
}

@media (min-width: 993px) {
    .admin-sidebar {
        transform: translateX(0);
    }

    .sidebar-overlay {
        display: none !important;
    }

    .admin-sidebar.hide {
        transform: translateX(-100%);
    }
}
</style>