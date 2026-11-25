
<?php
session_start();

require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../inc/conn.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

// Search and pagination
$search = trim($_GET['search'] ?? '');

$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;

$limit = 10;
$start = ($page - 1) * $limit;

// Build search condition
$where = "";

if ($search !== '') {
    $safeSearch = mysqli_real_escape_string($conn, $search);

    $where = "WHERE u.first_name LIKE '%$safeSearch%'
              OR u.last_name LIKE '%$safeSearch%'
              OR u.email LIKE '%$safeSearch%'";
}

// Count users
$countQuery = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM users u $where"
);

$total = $countQuery
    ? (int)mysqli_fetch_assoc($countQuery)['total']
    : 0;

$pages = (int)ceil($total / $limit);

if ($pages > 0 && $page > $pages) {
    $page = $pages;
    $start = ($page - 1) * $limit;
}

// Get users and their transfer-block information
$users = mysqli_query($conn, "
    SELECT
        u.id,
        u.first_name,
        u.last_name,
        u.email,
        bt.transfer_block AS block_status,
        bt.block_reason AS reason
    FROM users u
    LEFT JOIN block_transfer bt ON u.id = bt.user_id
    $where
    ORDER BY u.id DESC
    LIMIT $start, $limit
");

if (!$users) {
    die("Unable to load users: " . htmlspecialchars(mysqli_error($conn)));
}

function blockPageEscape($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Transfer Block Control</title>

    <style>
        body {
            margin: 0;
            background: #f4f6f9;
            font-family: 'Segoe UI', Arial, sans-serif;
            color: #263445;
        }

        .main-content {
            min-height: 100vh;
            margin-left: 260px;
            width: calc(100% - 260px);
            box-sizing: border-box;
            padding: 95px 28px 0;
            display: flex;
            flex-direction: column;
            transition: margin-left .3s ease, width .3s ease;
        }

        .main-content.full {
            margin-left: 0;
            width: 100%;
        }

        .fund-wrapper {
            width: 100%;
            box-sizing: border-box;
            background: #fff;
            border: 1px solid #e7edf3;
            border-radius: 16px;
            padding: 28px;
            box-shadow: 0 12px 35px rgba(31, 78, 121, .07);
        }

        .fund-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
            margin-bottom: 25px;
        }

        .fund-top h3 {
            margin: 0;
            font-size: 24px;
            font-weight: 700;
            color: #1f4e79;
        }

        .fund-top p {
            margin: 6px 0 0;
            color: #718096;
            font-size: 14px;
        }

        .search-area {
            display: flex;
            gap: 10px;
        }

        .search-area input {
            height: 44px;
            width: 250px;
            box-sizing: border-box;
            padding: 0 14px;
            border: 1px solid #d9e3ec;
            border-radius: 9px;
            outline: none;
            font-size: 14px;
        }

        .search-area input:focus,
        .reason-input:focus {
            border-color: #1f4e79;
            box-shadow: 0 0 0 3px rgba(31, 78, 121, .08);
        }

        .search-area button {
            height: 44px;
            padding: 0 20px;
            border: none;
            border-radius: 9px;
            background: #1f4e79;
            color: #fff;
            font-weight: 600;
            cursor: pointer;
        }

        .search-area button:hover {
            background: #163c60;
        }

        .table-shell {
            width: 100%;
            overflow-x: auto;
            border: 1px solid #edf2f7;
            border-radius: 10px;
        }

        .bank-table {
            width: 100%;
            min-width: 850px;
            border-collapse: collapse;
        }

        .bank-table thead th {
            padding: 15px 14px;
            background: #f5f8fc;
            color: #1f4e79;
            font-size: 12px;
            font-weight: 700;
            text-align: left;
            text-transform: uppercase;
            letter-spacing: .4px;
            border-bottom: 1px solid #e5edf5;
            white-space: nowrap;
        }

        .bank-table tbody td {
            padding: 16px 14px;
            font-size: 13px;
            border-bottom: 1px solid #edf2f7;
            vertical-align: middle;
        }

        .bank-table tbody tr:last-child td {
            border-bottom: none;
        }

        .bank-table tbody tr:hover {
            background: #fafcff;
        }

        .status-allowed,
        .status-blocked {
            display: inline-block;
            padding: 6px 11px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
        }

        .status-allowed {
            color: #18794e;
            background: #e8f7ef;
        }

        .status-blocked {
            color: #c0392b;
            background: #fdecea;
        }

        .reason-input {
            width: 100%;
            min-width: 170px;
            box-sizing: border-box;
            padding: 9px 10px;
            border: 1px solid #d9e3ec;
            border-radius: 7px;
            outline: none;
            font-size: 13px;
        }

        .action-btn {
            padding: 9px 13px;
            border: none;
            border-radius: 7px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            white-space: nowrap;
        }

        .btn-danger {
            color: #fff;
            background: #dc3545;
        }

        .btn-danger:hover {
            background: #bd2635;
        }

        .btn-success {
            color: #fff;
            background: #198754;
        }

        .btn-success:hover {
            background: #146c43;
        }

        .action-btn:disabled {
            opacity: .6;
            cursor: not-allowed;
        }

        .empty-state {
            padding: 35px 15px !important;
            text-align: center;
            color: #718096;
        }

        .pagination-box {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 24px;
        }

        .page-link-btn {
            min-width: 36px;
            padding: 9px 12px;
            box-sizing: border-box;
            border: 1px solid #d9e3ec;
            border-radius: 7px;
            color: #1f4e79;
            text-decoration: none;
            text-align: center;
            font-size: 13px;
        }

        .page-link-btn:hover,
        .page-link-btn.active {
            color: #fff;
            background: #1f4e79;
            border-color: #1f4e79;
        }

        .toast {
            position: fixed;
            top: 82px;
            right: 20px;
            max-width: calc(100% - 40px);
            padding: 13px 18px;
            background: #1f4e79;
            color: #fff;
            border-radius: 8px;
            box-shadow: 0 6px 15px rgba(0, 0, 0, .15);
            opacity: 0;
            visibility: hidden;
            transform: translateY(-8px);
            transition: .25s ease;
            z-index: 2000;
            font-size: 13px;
        }

        .toast.show {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        .toast.error {
            background: #b42318;
        }

        .admin-footer {
            margin-top: auto !important;
        }

        @media (max-width: 992px) {
            .main-content {
                margin-left: 0;
                width: 100%;
                padding: 85px 18px 0;
            }

            .main-content.full {
                margin-left: 0;
                width: 100%;
            }
        }

        @media (max-width: 600px) {
            .main-content {
                padding: 85px 12px 0;
            }

            .fund-wrapper {
                padding: 18px 13px;
                border-radius: 12px;
            }

            .fund-top {
                align-items: stretch;
                flex-direction: column;
                gap: 16px;
            }

            .fund-top h3 {
                font-size: 20px;
            }

            .search-area {
                width: 100%;
                flex-direction: column;
            }

            .search-area input,
            .search-area button {
                width: 100%;
            }

            .toast {
                right: 12px;
                max-width: calc(100% - 24px);
            }
        }
    </style>
</head>

<body>

<?php include __DIR__ . "/inc/header.php"; ?>
<?php include __DIR__ . "/inc/sidebar.php"; ?>

<main class="main-content" id="mainContent">

    <div class="fund-wrapper">

        <div class="fund-top">
            <div>
                <h3>Transfer Block Control</h3>
                <p>Manage which users can make transfers.</p>
            </div>

            <form method="GET" class="search-area">
                <input
                    type="text"
                    name="search"
                    placeholder="Search user..."
                    value="<?php echo blockPageEscape($search); ?>"
                >
                <button type="submit">Search</button>
            </form>
        </div>

        <div class="table-shell">
            <table class="bank-table">
                <thead>
                    <tr>
                        <th>S/N</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Status</th>
                        <th>Reason</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (mysqli_num_rows($users) > 0): ?>

                    <?php $sn = $start + 1; ?>

                    <?php while ($u = mysqli_fetch_assoc($users)): ?>

                        <?php
                        $isBlocked = (int)($u['block_status'] ?? 0) === 1;
                        $userId = (int)$u['id'];
                        ?>

                        <tr>
                            <td><?php echo $sn++; ?></td>

                            <td>
                                <?php
                                echo blockPageEscape(
                                    $u['first_name'] . ' ' . $u['last_name']
                                );
                                ?>
                            </td>

                            <td><?php echo blockPageEscape($u['email']); ?></td>

                            <td>
                                <span class="<?php echo $isBlocked ? 'status-blocked' : 'status-allowed'; ?>">
                                    <?php echo $isBlocked ? 'Blocked' : 'Allowed'; ?>
                                </span>
                            </td>

                            <td>
                                <input
                                    type="text"
                                    class="reason-input"
                                    value="<?php echo blockPageEscape($u['reason']); ?>"
                                    data-user="<?php echo $userId; ?>"
                                    placeholder="Reason for block or update"
                                >
                            </td>

                            <td>
                                <button
                                    type="button"
                                    class="action-btn <?php echo $isBlocked ? 'btn-success' : 'btn-danger'; ?>"
                                    data-user="<?php echo $userId; ?>"
                                    data-status="<?php echo $isBlocked ? 0 : 1; ?>"
                                >
                                    <?php echo $isBlocked ? 'Allow Transfer' : 'Block Transfer'; ?>
                                </button>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6" class="empty-state">
                            No users found.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>
            </table>
        </div>

        <?php if ($pages > 1): ?>
            <div class="pagination-box">

                <?php for ($i = 1; $i <= $pages; $i++): ?>

                    <a
                        href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>"
                        class="page-link-btn <?php echo $page === $i ? 'active' : ''; ?>"
                    >
                        <?php echo $i; ?>
                    </a>

                <?php endfor; ?>

            </div>
        <?php endif; ?>

    </div>

    <?php include __DIR__ . "/inc/footer.php"; ?>

</main>

<div class="toast" id="toastMsg"></div>

<script>
function showToast(message, isError = false) {
    const toast = document.getElementById('toastMsg');

    toast.textContent = message;
    toast.classList.toggle('error', isError);
    toast.classList.add('show');

    clearTimeout(window.blockToastTimer);

    window.blockToastTimer = setTimeout(() => {
        toast.classList.remove('show');
    }, 3000);
}

function updateUser(userId, newStatus) {

    const reasonInput = document.querySelector(
        `.reason-input[data-user="${userId}"]`
    );

    const btn = document.querySelector(
        `.action-btn[data-user="${userId}"]`
    );

    if (!reasonInput || !btn) {
        return;
    }

    const reason = reasonInput.value.trim();

    if (newStatus === 1 && reason === '') {
        showToast("Please enter a reason for blocking this user.", true);
        reasonInput.focus();
        return;
    }

    const originalText = btn.textContent;

    btn.disabled = true;
    btn.textContent = 'Please wait...';

    const formData = new FormData();

    formData.append("user_id", userId);
    formData.append("status", newStatus);
    formData.append("reason", reason);

    fetch("./process/block_transfer_action.php", {
        method: "POST",
        body: formData
    })
    .then(response => {
        if (!response.ok) {
            throw new Error("Server returned an error.");
        }

        return response.text();
    })
    .then(data => {

        if (data.trim() === 'success') {

            const row = reasonInput.closest('tr');
            const statusSpan = row.querySelector('td:nth-child(4) span');

            if (newStatus === 1) {

                statusSpan.textContent = 'Blocked';
                statusSpan.className = 'status-blocked';

                btn.textContent = 'Allow Transfer';
                btn.className = 'action-btn btn-success';
                btn.dataset.status = '0';

            } else {

                statusSpan.textContent = 'Allowed';
                statusSpan.className = 'status-allowed';

                btn.textContent = 'Block Transfer';
                btn.className = 'action-btn btn-danger';
                btn.dataset.status = '1';

            }

            showToast("Transfer permission updated successfully!");

        } else {

            btn.textContent = originalText;
            showToast(data.trim() || "Unable to update this user.", true);

        }

    })
    .catch(error => {

        btn.textContent = originalText;
        showToast("An error occurred. Please try again.", true);

    })
    .finally(() => {
        btn.disabled = false;
    });
}

// Handle action button clicks
document.querySelectorAll('.action-btn').forEach(btn => {

    btn.addEventListener('click', function () {

        const userId = this.dataset.user;
        const newStatus = parseInt(this.dataset.status, 10);

        updateUser(userId, newStatus);

    });

});

// Allow Enter key to submit the reason and update the user
document.querySelectorAll('.reason-input').forEach(input => {

    input.addEventListener('keydown', function(event) {

        if (event.key === 'Enter') {

            event.preventDefault();

            const userId = this.dataset.user;

            const btn = document.querySelector(
                `.action-btn[data-user="${userId}"]`
            );

            if (btn) {
                updateUser(userId, parseInt(btn.dataset.status, 10));
            }

        }

    });

});
</script>

</body>
</html>
