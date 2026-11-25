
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

<footer class="admin-footer">
    <div class="footer-content">

        <span>
            &copy; <?php echo date('Y'); ?>
            <?php echo $bankName; ?>.
            All rights reserved.
        </span>

        <span class="footer-label">Admin Panel</span>

    </div>
</footer>

<style>
.admin-footer {
    width: 100%;
    margin-top: 35px;
    padding: 18px 25px;
    background: #fff;
    border-top: 1px solid #e7edf3;
    color: #718096;
    font-size: 13px;
    box-sizing: border-box;
}

.admin-footer .footer-content {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    max-width: 1400px;
    margin: 0 auto;
}

.admin-footer .footer-label {
    color: #173b63;
    font-weight: 600;
}

@media (max-width: 600px) {
    .admin-footer {
        padding: 16px 13px;
        text-align: center;
    }

    .admin-footer .footer-content {
        flex-direction: column;
        justify-content: center;
        gap: 7px;
    }
}
</style>
