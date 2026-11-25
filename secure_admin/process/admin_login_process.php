
<?php
session_start();
require_once('../../inc/conn.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../login.php");
    exit();
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if ($username === '' || $password === '') {
    header("Location: ../login.php?error=1");
    exit();
}

// Secure username lookup
$stmt = mysqli_prepare(
    $conn,
    "SELECT id, username, password FROM admins WHERE username = ? LIMIT 1"
);

if (!$stmt) {
    error_log("Admin login query preparation failed: " . mysqli_error($conn));
    header("Location: ../login.php?error=1");
    exit();
}

mysqli_stmt_bind_param($stmt, "s", $username);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$admin = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$admin) {
    header("Location: ../login.php?error=1");
    exit();
}

$stored_password = $admin['password'];

// Determine whether the stored password is already hashed
$password_info = password_get_info($stored_password);

$is_hashed = !empty($password_info['algo']);

if ($is_hashed) {

    // Verify hashed password
    $password_correct = password_verify(
        $password,
        $stored_password
    );

} else {

    // Temporary compatibility with existing plain-text passwords
    $password_correct = hash_equals(
        (string)$stored_password,
        (string)$password
    );

    // Upgrade old password to a secure hash
    if ($password_correct) {

        $new_hash = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        $update = mysqli_prepare(
            $conn,
            "UPDATE admins SET password = ? WHERE id = ?"
        );

        if ($update) {
            mysqli_stmt_bind_param(
                $update,
                "si",
                $new_hash,
                $admin['id']
            );

            mysqli_stmt_execute($update);
            mysqli_stmt_close($update);
        }
    }
}

if (!$password_correct) {
    header("Location: ../login.php?error=1");
    exit();
}

// Successful login
session_regenerate_id(true);

$_SESSION['admin_id'] = $admin['id'];
$_SESSION['admin_username'] = $admin['username'];
$_SESSION['last_activity'] = time();

header("Location: ../dashboard.php");
exit();
?>
