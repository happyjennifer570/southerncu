
<?php
session_start();

require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../inc/conn.php';

if (!isset($_SESSION['admin_id'])) {
    exit();
}

$user_id = filter_input(INPUT_GET, 'user_id', FILTER_VALIDATE_INT);

if (!$user_id || $user_id < 1) {
    exit('Invalid user ID.');
}

// Fetch user
$userStmt = mysqli_prepare($conn, "SELECT * FROM users WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($userStmt, "i", $user_id);
mysqli_stmt_execute($userStmt);
$userResult = mysqli_stmt_get_result($userStmt);
$user = mysqli_fetch_assoc($userResult);

if (!$user) {
    exit('User not found.');
}

// Fetch transfer code records
$codesStmt = mysqli_prepare(
    $conn,
    "SELECT * FROM transfer_codes WHERE user_id = ? ORDER BY id DESC"
);
mysqli_stmt_bind_param($codesStmt, "i", $user_id);
mysqli_stmt_execute($codesStmt);
$codes = mysqli_stmt_get_result($codesStmt);

// Fetch code settings
$code_settings_result = mysqli_query(
    $conn,
    "SELECT * FROM transfer_code_settings ORDER BY code_number ASC"
);

$code_settings = [];

if ($code_settings_result) {
    while ($cs = mysqli_fetch_assoc($code_settings_result)) {
        $code_settings[$cs['code_number']] = $cs;
    }
}

// Get the user's saved required-code setting
$latestCodeStmt = mysqli_prepare(
    $conn,
    "SELECT required_codes FROM transfer_codes WHERE user_id = ? ORDER BY id DESC LIMIT 1"
);
mysqli_stmt_bind_param($latestCodeStmt, "i", $user_id);
mysqli_stmt_execute($latestCodeStmt);
$latestCodeResult = mysqli_stmt_get_result($latestCodeStmt);
$latestCodeRow = mysqli_fetch_assoc($latestCodeResult);

$currentRequiredCodes = isset($latestCodeRow['required_codes'])
    ? (int)$latestCodeRow['required_codes']
    : 4;

if ($currentRequiredCodes < 0 || $currentRequiredCodes > 4) {
    $currentRequiredCodes = 4;
}

function transferCodesEscape($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$fullName = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transfer Codes Management</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #f4f6f9;
            font-family: 'Segoe UI', Arial, sans-serif;
            color: #263445;
        }

        .main-content {
            margin-left: 260px;
            width: calc(100% - 260px);
            min-height: 100vh;
            padding: 95px 28px 0;
            display: flex;
            flex-direction: column;
            transition: .3s ease;
        }

        .main-content.full {
            margin-left: 0;
            width: 100%;
        }

        .fund-wrapper {
            width: 100%;
            max-width: 1600px;
            margin: 0 auto;
            background: #fff;
            border-radius: 16px;
            padding: 28px;
            box-shadow: 0 8px 30px rgba(31, 78, 121, .07);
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
            margin: 0 0 7px;
            font-size: 23px;
            font-weight: 700;
            color: #173c65;
        }

        .fund-top p {
            margin: 0;
            color: #687789;
            font-size: 14px;
        }

        .user-label {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            background: #edf5ff;
            color: #174b80;
            padding: 9px 14px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
        }

        .rule-card {
            background: #f8fafc;
            border: 1px solid #e5ebf2;
            border-radius: 12px;
            padding: 22px;
            margin-bottom: 25px;
        }

        .rule-card h5 {
            margin: 0 0 7px;
            font-size: 17px;
            color: #173c65;
            font-weight: 700;
        }

        .rule-card p {
            color: #718096;
            font-size: 13px;
            margin: 0 0 16px;
        }

        .rule-controls {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .rule-controls select {
            width: 230px;
            max-width: 100%;
            padding: 11px 13px;
            border: 1px solid #d6dee8;
            border-radius: 8px;
            background: #fff;
            font-size: 14px;
            outline: none;
        }

        .rule-controls select:focus,
        .setting-name:focus,
        .setting-desc:focus,
        .custom-code-input:focus {
            border-color: #2768a6;
            box-shadow: 0 0 0 3px rgba(39, 104, 166, .1);
        }

        .primary-btn {
            background: #1763a6;
            color: #fff;
            border: 0;
            padding: 11px 17px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
        }

        .primary-btn:hover {
            background: #104d83;
        }

        .table-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin: 5px 0 15px;
        }

        .table-heading h5 {
            margin: 0;
            color: #173c65;
            font-size: 17px;
        }

        .table-shell {
            width: 100%;
            overflow-x: auto;
            border: 1px solid #e8edf3;
            border-radius: 12px;
        }

        .bank-table {
            width: 100%;
            min-width: 1100px;
            border-collapse: collapse;
        }

        .bank-table th {
            background: #f1f5f9;
            color: #42566d;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: .4px;
            font-weight: 700;
            padding: 15px 12px;
            text-align: left;
            white-space: nowrap;
            border-bottom: 1px solid #e5ebf2;
        }

        .bank-table td {
            padding: 15px 12px;
            vertical-align: top;
            border-bottom: 1px solid #edf1f5;
            font-size: 13px;
        }

        .bank-table tbody tr:last-child td {
            border-bottom: 0;
        }

        .bank-table tbody tr:hover {
            background: #fbfdff;
        }

        .code-column {
            min-width: 190px;
        }

        .free-code {
            background: #eaf7ff;
            color: #145b86;
            padding: 10px;
            border-radius: 8px;
            font-weight: 700;
            overflow-wrap: anywhere;
        }

        .used-code {
            background: #fce8e8;
            color: #a12d35;
            padding: 10px;
            border-radius: 8px;
            font-weight: 700;
            overflow-wrap: anywhere;
        }

        .used-label {
            display: inline-block;
            margin-top: 8px;
            color: #c03942;
            font-weight: 700;
            font-size: 12px;
        }

        .free-label {
            display: inline-block;
            margin-top: 8px;
            color: #16804a;
            font-weight: 600;
            font-size: 12px;
        }

        .setting-name,
        .setting-desc,
        .custom-code-input {
            display: block;
            width: 100%;
            margin-top: 9px;
            padding: 9px 10px;
            border: 1px solid #dce3eb;
            border-radius: 7px;
            font-family: inherit;
            font-size: 12px;
            outline: none;
        }

        .setting-desc {
            height: 75px;
            resize: vertical;
        }

        .save-code-btn,
        .save-setting-btn {
            display: inline-block;
            margin-top: 9px;
            padding: 8px 11px;
            border: 0;
            border-radius: 7px;
            color: #fff;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
        }

        .save-code-btn {
            background: #198754;
        }

        .save-setting-btn {
            background: #263b53;
        }

        .save-code-btn:hover {
            background: #126b40;
        }

        .save-setting-btn:hover {
            background: #17283b;
        }

        .required-count {
            display: inline-block;
            background: #edf5ff;
            color: #17558c;
            padding: 7px 11px;
            border-radius: 7px;
            font-weight: 700;
        }

        .empty-state {
            padding: 35px 20px;
            text-align: center;
            color: #718096;
        }

        .empty-state strong {
            display: block;
            color: #34495e;
            margin-bottom: 6px;
        }

        .table-note {
            margin-top: 12px;
            color: #7b8794;
            font-size: 12px;
        }

        @media (max-width: 992px) {
            .main-content {
                margin-left: 0;
                width: 100%;
                padding: 85px 18px 0;
            }
        }

        @media (max-width: 600px) {
            .main-content {
                padding: 82px 12px 0;
            }

            .fund-wrapper {
                padding: 17px 13px;
                border-radius: 12px;
            }

            .fund-top {
                align-items: flex-start;
                flex-direction: column;
            }

            .fund-top h3 {
                font-size: 20px;
            }

            .rule-card {
                padding: 16px;
            }

            .rule-controls {
                align-items: stretch;
                flex-direction: column;
            }

            .rule-controls select,
            .rule-controls button {
                width: 100%;
            }

            .table-heading {
                align-items: flex-start;
                flex-direction: column;
            }
        }
    </style>
</head>

<body>

<?php include __DIR__ . '/inc/header.php'; ?>
<?php include __DIR__ . '/inc/sidebar.php'; ?>

<main class="main-content" id="mainContent">

    <div class="fund-wrapper">

        <div class="fund-top">
            <div>
                <h3>Transfer Codes Management</h3>
                <p>Manage transfer verification rules and codes for this customer.</p>
            </div>

            <div class="user-label">
                Customer: <?php echo transferCodesEscape($fullName); ?>
            </div>
        </div>

        <section class="rule-card">
            <h5>Set Required Codes for User</h5>
            <p>
                Choose how many verification codes this user must enter
                before a transfer can be completed.
            </p>

            <div class="rule-controls">
                <select id="requiredCodesSelect">
                    <option value="0" <?php echo $currentRequiredCodes === 0 ? 'selected' : ''; ?>>
                        No Code Required
                    </option>
                    <option value="1" <?php echo $currentRequiredCodes === 1 ? 'selected' : ''; ?>>
                        1 Code Required
                    </option>
                    <option value="2" <?php echo $currentRequiredCodes === 2 ? 'selected' : ''; ?>>
                        2 Codes Required
                    </option>
                    <option value="3" <?php echo $currentRequiredCodes === 3 ? 'selected' : ''; ?>>
                        3 Codes Required
                    </option>
                    <option value="4" <?php echo $currentRequiredCodes === 4 ? 'selected' : ''; ?>>
                        All 4 Codes Required
                    </option>
                </select>

                <button type="button" class="primary-btn" id="saveRequiredCodesBtn">
                    Save Transfer Rule
                </button>
            </div>
        </section>

        <div class="table-heading">
            <h5>Customer Transfer Codes</h5>
        </div>

        <div class="table-shell">
            <table class="bank-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Code 1</th>
                        <th>Code 2</th>
                        <th>Code 3</th>
                        <th>Code 4</th>
                        <th>Required Codes</th>
                        <th>Last Updated</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if ($codes && mysqli_num_rows($codes) > 0): ?>

                        <?php while ($row = mysqli_fetch_assoc($codes)): ?>
                            <tr>
                                <td><?php echo (int)$row['id']; ?></td>

                                <?php for ($i = 1; $i <= 4; $i++): ?>
                                    <td class="code-column">

                                        <div class="<?php echo !empty($row['used_' . $i]) ? 'used-code' : 'free-code'; ?>">
                                            <?php echo transferCodesEscape($row['code_' . $i] ?? ''); ?>
                                        </div>

                                        <?php if (empty($row['used_' . $i])): ?>

                                            <span class="free-label">Available</span>

                                            <input
                                                type="text"
                                                class="custom-code-input"
                                                data-row="<?php echo (int)$row['id']; ?>"
                                                data-num="<?php echo $i; ?>"
                                                placeholder="Enter custom code"
                                            >

                                            <button
                                                type="button"
                                                class="save-code-btn"
                                                data-row="<?php echo (int)$row['id']; ?>"
                                                data-num="<?php echo $i; ?>"
                                            >
                                                Save Code
                                            </button>

                                        <?php else: ?>

                                            <span class="used-label">Used</span>

                                        <?php endif; ?>

                                        <hr style="border:0;border-top:1px solid #e8edf3;margin:15px 0;">

                                        <input
                                            type="text"
                                            class="setting-name"
                                            data-code="<?php echo $i; ?>"
                                            placeholder="Code Name"
                                            value="<?php echo transferCodesEscape($code_settings[$i]['name'] ?? ''); ?>"
                                        >

                                        <textarea
                                            class="setting-desc"
                                            data-code="<?php echo $i; ?>"
                                            placeholder="Code Explanation"
                                        ><?php echo transferCodesEscape($code_settings[$i]['description'] ?? ''); ?></textarea>

                                        <button
                                            type="button"
                                            class="save-setting-btn"
                                            data-code="<?php echo $i; ?>"
                                        >
                                            Save Label
                                        </button>

                                    </td>
                                <?php endfor; ?>

                                <td>
                                    <span class="required-count">
                                        <?php echo (int)$row['required_codes']; ?>
                                    </span>
                                </td>

                                <td>
                                    <?php echo transferCodesEscape($row['updated_at'] ?? ''); ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7">
                                <div class="empty-state">
                                    <strong>No transfer codes found</strong>
                                    There are currently no transfer code records for this customer.
                                </div>
                            </td>
                        </tr>

                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <p class="table-note">
            Scroll horizontally on smaller screens to view all four code columns.
        </p>

    </div>

    <?php include __DIR__ . '/inc/footer.php'; ?>

</main>

<script>
document.addEventListener('DOMContentLoaded', function () {

    // Save code labels and explanations
    document.querySelectorAll('.save-setting-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {

            const code = btn.dataset.code;
            const nameInput = document.querySelector(
                '.setting-name[data-code="' + code + '"]'
            );
            const descInput = document.querySelector(
                '.setting-desc[data-code="' + code + '"]'
            );

            const formData = new FormData();
            formData.append('code_number', code);
            formData.append('name', nameInput.value);
            formData.append('description', descInput.value);

            btn.disabled = true;
            btn.textContent = 'Saving...';

            fetch('process/save_transfer_code_settings.php', {
                method: 'POST',
                body: formData
            })
            .then(function (res) {
                return res.text();
            })
            .then(function (data) {
                if (data.trim() === 'success') {
                    alert('Code label saved successfully.');
                } else {
                    alert('Unable to save the code label. Please try again.');
                }
            })
            .catch(function () {
                alert('A connection error occurred. Please try again.');
            })
            .finally(function () {
                btn.disabled = false;
                btn.textContent = 'Save Label';
            });

        });
    });

    // Save required codes for this user
    const saveRequiredCodesBtn = document.getElementById('saveRequiredCodesBtn');

    saveRequiredCodesBtn.addEventListener('click', function () {

        const requiredCodes = document.getElementById('requiredCodesSelect').value;

        const formData = new FormData();
        formData.append('user_id', '<?php echo (int)$user_id; ?>');
        formData.append('required_codes', requiredCodes);
        formData.append('update_required_codes', '1');

        saveRequiredCodesBtn.disabled = true;
        saveRequiredCodesBtn.textContent = 'Saving...';

        fetch('process/process_transfer_code.php', {
            method: 'POST',
            body: formData
        })
        .then(function (res) {
            return res.text();
        })
        .then(function (data) {
            if (data.trim() === 'success') {
                alert('Transfer rule updated successfully.');
                location.reload();
            } else {
                alert('Unable to update the transfer rule. Please try again.');
            }
        })
        .catch(function () {
            alert('A connection error occurred. Please try again.');
        })
        .finally(function () {
            saveRequiredCodesBtn.disabled = false;
            saveRequiredCodesBtn.textContent = 'Save Transfer Rule';
        });

    });

    // Save custom transfer codes
    document.querySelectorAll('.save-code-btn').forEach(function (btn) {

        btn.addEventListener('click', function () {

            const row = btn.dataset.row;
            const num = btn.dataset.num;

            const input = document.querySelector(
                '.custom-code-input[data-row="' + row + '"][data-num="' + num + '"]'
            );

            const customCode = input.value.trim();

            if (!customCode) {
                alert('Please enter a custom code first.');
                input.focus();
                return;
            }

            const formData = new FormData();
            formData.append('code_id', row);
            formData.append('code_num', num);
            formData.append('custom_code', customCode);

            btn.disabled = true;
            btn.textContent = 'Saving...';

            fetch('process/process_transfer_code.php', {
                method: 'POST',
                body: formData
            })
            .then(function (res) {
                return res.text();
            })
            .then(function (data) {
                if (data.trim() === 'success') {
                    alert('Transfer code updated successfully.');
                    location.reload();
                } else {
                    alert('Unable to update the transfer code. Please try again.');
                }
            })
            .catch(function () {
                alert('A connection error occurred. Please try again.');
            })
            .finally(function () {
                btn.disabled = false;
                btn.textContent = 'Save Code';
            });

        });

    });

});
</script>

</body>
</html>
