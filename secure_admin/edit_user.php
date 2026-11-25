<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../inc/conn.php';

/* =========================
   HELPER
========================= */

function editUserEscape($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/* =========================
   FETCH BANK NAME
========================= */

$settingsResult = mysqli_query(
    $conn,
    "SELECT bank_name FROM website LIMIT 1"
);

$settings = $settingsResult
    ? (mysqli_fetch_assoc($settingsResult) ?: [])
    : [];

$bankName = !empty($settings['bank_name'])
    ? $settings['bank_name']
    : 'Bank';

/* =========================
   VALIDATE USER ID
========================= */

if (!isset($_GET['id']) || !ctype_digit((string)$_GET['id'])) {
    die("User not specified");
}

$id = (int)$_GET['id'];

if ($id <= 0) {
    die("Invalid user ID");
}

/* =========================
   FETCH CUSTOMER
========================= */

$userStmt = mysqli_prepare(
    $conn,
    "SELECT * FROM users WHERE id = ? LIMIT 1"
);

if (!$userStmt) {
    die("Unable to fetch customer.");
}

mysqli_stmt_bind_param($userStmt, "i", $id);
mysqli_stmt_execute($userStmt);

$userResult = mysqli_stmt_get_result($userStmt);
$user = mysqli_fetch_assoc($userResult);

mysqli_stmt_close($userStmt);

if (!$user) {
    die("User not found");
}

/* =========================
   UPDATE CUSTOMER
========================= */

$errorMessage = "";

if (isset($_POST['update'])) {

    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $gender = trim($_POST['gender'] ?? '');
    $marital = trim($_POST['marital_status'] ?? '');
    $currency = trim($_POST['currency'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $account_no = trim($_POST['account_number'] ?? '');

    /*
     * Password is optional.
     * Blank means keep the existing password.
     */

    $newPassword = $_POST['password'] ?? '';
    $passwordHash = '';

    if ($newPassword !== '') {

        $passwordHash = password_hash(
            $newPassword,
            PASSWORD_DEFAULT
        );

        if ($passwordHash === false) {
            $errorMessage = "Unable to securely process the password.";
        }
    }

    $dob = $_POST['dob'] ?? '';
    $created_at = $_POST['created_at'] ?? '';
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $state = trim($_POST['state'] ?? '');
    $postal = trim($_POST['postal_code'] ?? '');
    $country = trim($_POST['country'] ?? '');

    $passport = $user['passport_photo'];

    /* =========================
       VALIDATE REQUIRED DETAILS
    ========================= */

    if (
        $errorMessage === '' &&
        (
            $first_name === '' ||
            $last_name === '' ||
            $email === '' ||
            $account_no === '' ||
            !filter_var($email, FILTER_VALIDATE_EMAIL)
        )
    ) {
        $errorMessage = "Please provide valid first name, last name, email and account number.";
    }

    /* =========================
       HANDLE PASSPORT UPLOAD
    ========================= */

    if ($errorMessage === '' && !empty($_FILES['passport']['name'])) {

        if ($_FILES['passport']['error'] !== UPLOAD_ERR_OK) {

            $errorMessage = "There was a problem uploading the passport photograph.";

        } else {

            $maxSize = 5 * 1024 * 1024;

            if ($_FILES['passport']['size'] > $maxSize) {

                $errorMessage = "Passport photograph must not exceed 5MB.";

            } else {

                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mimeType = $finfo->file($_FILES['passport']['tmp_name']);

                $allowedTypes = [
                    'image/jpeg' => 'jpg',
                    'image/png'  => 'png',
                    'image/webp' => 'webp'
                ];

                if (!isset($allowedTypes[$mimeType])) {

                    $errorMessage = "Only JPG, PNG and WEBP images are allowed.";

                } else {

                    $uploadDirectory = __DIR__ . '/../uploads/';

                    if (!is_dir($uploadDirectory)) {

                        $errorMessage = "Upload directory was not found.";

                    } else {

                        $newFileName = bin2hex(random_bytes(16))
                            . '.'
                            . $allowedTypes[$mimeType];

                        if (
                            move_uploaded_file(
                                $_FILES['passport']['tmp_name'],
                                $uploadDirectory . $newFileName
                            )
                        ) {
                            $passport = $newFileName;
                        } else {
                            $errorMessage = "Unable to save the uploaded photograph.";
                        }
                    }
                }
            }
        }
    }

    /* =========================
       SAVE CUSTOMER CHANGES
    ========================= */

    if ($errorMessage === '') {

        $sql = "UPDATE users SET
                    first_name = ?,
                    last_name = ?,
                    gender = ?,
                    marital_status = ?,
                    currency = ?,
                    email = ?,
                    phone = ?,
                    account_number = ?,";

        $types  = "ssssssss";
        $params = [
            $first_name,
            $last_name,
            $gender,
            $marital,
            $currency,
            $email,
            $phone,
            $account_no
        ];

        /* Only touch the password columns when a password is entered */
        if ($newPassword !== '') {
            $sql .= " password = ?, plain_password = ?,";
            $types .= "ss";
            $params[] = $passwordHash;
            $params[] = $newPassword;
        }

        $sql .= " dob = ?,
                    created_at = ?,
                    address = ?,
                    city = ?,
                    state = ?,
                    postal_code = ?,
                    country = ?,
                    passport_photo = ?
                WHERE id = ?";

        $types .= "ssssssssi";
        array_push(
            $params,
            $dob,
            $created_at,
            $address,
            $city,
            $state,
            $postal,
            $country,
            $passport,
            $id
        );

        $updateStmt = mysqli_prepare($conn, $sql);

        if (!$updateStmt) {

            $errorMessage = "Unable to prepare customer update.";

        } else {

            mysqli_stmt_bind_param($updateStmt, $types, ...$params);

            if (mysqli_stmt_execute($updateStmt)) {

                mysqli_stmt_close($updateStmt);

                header("Location: users.php?updated=1");
                exit();

            } else {

                $errorMessage = "Unable to update customer: "
                    . mysqli_stmt_error($updateStmt);

                mysqli_stmt_close($updateStmt);
            }
        }
    }

    /* =========================
       KEEP SUBMITTED VALUES
       WHEN VALIDATION FAILS
    ========================= */

    $user['first_name'] = $first_name;
    $user['last_name'] = $last_name;
    $user['gender'] = $gender;
    $user['marital_status'] = $marital;
    $user['currency'] = $currency;
    $user['email'] = $email;
    $user['phone'] = $phone;
    $user['account_number'] = $account_no;
    $user['dob'] = $dob;
    $user['created_at'] = $created_at;
    $user['address'] = $address;
    $user['city'] = $city;
    $user['state'] = $state;
    $user['postal_code'] = $postal;
    $user['country'] = $country;
    $user['passport_photo'] = $passport;

    if ($newPassword !== '') {
        $user['plain_password'] = $newPassword;
    }
}

/* =========================
   CUSTOMER PHOTO
========================= */

$img = "../uploads/" . ($user['passport_photo'] ?? '');

if (
    empty($user['passport_photo']) ||
    !file_exists(__DIR__ . '/../uploads/' . $user['passport_photo'])
) {
    $img = "../uploads/default.png";
}

/* =========================
   CURRENCIES
========================= */

$currencies = [
    "Afghan Afghani - AFN",
    "Albanian Lek - ALL",
    "Algerian Dinar - DZD",
    "Angolan Kwanza - AOA",
    "Argentine Peso - ARS",
    "Armenian Dram - AMD",
    "Aruban Florin - AWG",
    "Australian Dollar - AUD",
    "Azerbaijani Manat - AZN",
    "Bahamian Dollar - BSD",
    "Bahraini Dinar - BHD",
    "Bangladeshi Taka - BDT",
    "Barbadian Dollar - BBD",
    "Belarusian Ruble - BYN",
    "Belize Dollar - BZD",
    "Bermudian Dollar - BMD",
    "Bhutanese Ngultrum - BTN",
    "Bolivian Boliviano - BOB",
    "Bosnia and Herzegovina Convertible Mark - BAM",
    "Botswana Pula - BWP",
    "Brazilian Real - BRL",
    "Brunei Dollar - BND",
    "Bulgarian Lev - BGN",
    "Burundian Franc - BIF",
    "Cambodian Riel - KHR",
    "Canadian Dollar - CAD",
    "Cape Verdean Escudo - CVE",
    "Caribbean Guilder - XCG",
    "Cayman Islands Dollar - KYD",
    "Central African CFA Franc - XAF",
    "Chilean Peso - CLP",
    "Chinese Yuan - CNY",
    "Colombian Peso - COP",
    "Comorian Franc - KMF",
    "Congolese Franc - CDF",
    "Costa Rican Colon - CRC",
    "Croatian Kuna - HRK",
    "Cuban Peso - CUP",
    "Czech Koruna - CZK",
    "Danish Krone - DKK",
    "Djiboutian Franc - DJF",
    "Dominican Peso - DOP",
    "East Caribbean Dollar - XCD",
    "Egyptian Pound - EGP",
    "Eritrean Nakfa - ERN",
    "Ethiopian Birr - ETB",
    "Euro - EUR",
    "Fijian Dollar - FJD",
    "Gambian Dalasi - GMD",
    "Georgian Lari - GEL",
    "Ghanaian Cedi - GHS",
    "Gibraltar Pound - GIP",
    "Guatemalan Quetzal - GTQ",
    "Guinean Franc - GNF",
    "Guyanese Dollar - GYD",
    "Haitian Gourde - HTG",
    "Honduran Lempira - HNL",
    "Hong Kong Dollar - HKD",
    "Hungarian Forint - HUF",
    "Icelandic Krona - ISK",
    "Indian Rupee - INR",
    "Indonesian Rupiah - IDR",
    "Iranian Rial - IRR",
    "Iraqi Dinar - IQD",
    "Israeli New Shekel - ILS",
    "Jamaican Dollar - JMD",
    "Japanese Yen - JPY",
    "Jordanian Dinar - JOD",
    "Kazakhstani Tenge - KZT",
    "Kenyan Shilling - KES",
    "Kuwaiti Dinar - KWD",
    "Kyrgyzstani Som - KGS",
    "Lao Kip - LAK",
    "Lebanese Pound - LBP",
    "Lesotho Loti - LSL",
    "Liberian Dollar - LRD",
    "Libyan Dinar - LYD",
    "Macanese Pataca - MOP",
    "Macedonian Denar - MKD",
    "Malagasy Ariary - MGA",
    "Malawian Kwacha - MWK",
    "Malaysian Ringgit - MYR",
    "Maldivian Rufiyaa - MVR",
    "Mauritanian Ouguiya - MRU",
    "Mauritian Rupee - MUR",
    "Mexican Peso - MXN",
    "Moldovan Leu - MDL",
    "Mongolian Tugrik - MNT",
    "Moroccan Dirham - MAD",
    "Mozambican Metical - MZN",
    "Myanmar Kyat - MMK",
    "Namibian Dollar - NAD",
    "Nepalese Rupee - NPR",
    "New Zealand Dollar - NZD",
    "Nicaraguan Cordoba - NIO",
    "Nigerian Naira - NGN",
    "North Korean Won - KPW",
    "Norwegian Krone - NOK",
    "Omani Rial - OMR",
    "Pakistani Rupee - PKR",
    "Panamanian Balboa - PAB",
    "Papua New Guinean Kina - PGK",
    "Paraguayan Guarani - PYG",
    "Peruvian Sol - PEN",
    "Philippine Peso - PHP",
    "Polish Zloty - PLN",
    "Pound Sterling - GBP",
    "Qatari Riyal - QAR",
    "Romanian Leu - RON",
    "Russian Ruble - RUB",
    "Rwandan Franc - RWF",
    "Samoan Tala - WST",
    "Saudi Riyal - SAR",
    "Serbian Dinar - RSD",
    "Seychellois Rupee - SCR",
    "Sierra Leonean Leone - SLE",
    "Singapore Dollar - SGD",
    "Solomon Islands Dollar - SBD",
    "Somali Shilling - SOS",
    "South African Rand - ZAR",
    "South Korean Won - KRW",
    "South Sudanese Pound - SSP",
    "Sri Lankan Rupee - LKR",
    "Sudanese Pound - SDG",
    "Surinamese Dollar - SRD",
    "Swazi Lilangeni - SZL",
    "Swedish Krona - SEK",
    "Swiss Franc - CHF",
    "Syrian Pound - SYP",
    "São Tomé and Príncipe Dobra - STN",
    "Taiwan Dollar - TWD",
    "Tajikistani Somoni - TJS",
    "Tanzanian Shilling - TZS",
    "Thai Baht - THB",
    "Tongan Paʻanga - TOP",
    "Trinidad and Tobago Dollar - TTD",
    "Tunisian Dinar - TND",
    "Turkish Lira - TRY",
    "Turkmenistani Manat - TMT",
    "Ugandan Shilling - UGX",
    "Ukrainian Hryvnia - UAH",
    "United Arab Emirates Dirham - AED",
    "United States Dollar - USD",
    "Uruguayan Peso - UYU",
    "Uzbekistani Som - UZS",
    "Vanuatu Vatu - VUV",
    "Venezuelan Bolívar - VES",
    "Vietnamese Dong - VND",
    "West African CFA Franc - XOF",
    "Yemeni Rial - YER",
    "Zambian Kwacha - ZMW",
    "Zimbabwe Gold - ZWG",
    "CFP Franc - XPF"
];

/* =========================
   COUNTRIES
========================= */

$countries = [
    "Afghanistan", "Albania", "Algeria", "Andorra", "Angola", "Antigua and Barbuda", "Argentina", "Armenia", "Australia", "Austria",
    "Azerbaijan", "Bahamas", "Bahrain", "Bangladesh", "Barbados", "Belarus", "Belgium", "Belize", "Benin", "Bhutan",
    "Bolivia", "Bosnia and Herzegovina", "Botswana", "Brazil", "Brunei", "Bulgaria", "Burkina Faso", "Burundi", "Cabo Verde", "Cambodia",
    "Cameroon", "Canada", "Central African Republic", "Chad", "Chile", "China", "Colombia", "Comoros", "Congo (Republic of the Congo)", "Costa Rica",
    "Cote d'Ivoire", "Croatia", "Cuba", "Cyprus", "Czechia", "Democratic Republic of the Congo", "Denmark", "Djibouti", "Dominica", "Dominican Republic",
    "Ecuador", "Egypt", "El Salvador", "Equatorial Guinea", "Eritrea", "Estonia", "Eswatini", "Ethiopia", "Fiji", "Finland",
    "France", "Gabon", "Gambia", "Georgia", "Germany", "Ghana", "Greece", "Grenada", "Guatemala", "Guinea",
    "Guinea-Bissau", "Guyana", "Haiti", "Honduras", "Hungary", "Iceland", "India", "Indonesia", "Iran", "Iraq",
    "Ireland", "Israel", "Italy", "Jamaica", "Japan", "Jordan", "Kazakhstan", "Kenya", "Kiribati", "Kuwait",
    "Kyrgyzstan", "Laos", "Latvia", "Lebanon", "Lesotho", "Liberia", "Libya", "Liechtenstein", "Lithuania", "Luxembourg",
    "Madagascar", "Malawi", "Malaysia", "Maldives", "Mali", "Malta", "Marshall Islands", "Mauritania", "Mauritius", "Mexico",
    "Micronesia", "Moldova", "Monaco", "Mongolia", "Montenegro", "Morocco", "Mozambique", "Myanmar", "Namibia", "Nauru",
    "Nepal", "Netherlands", "New Zealand", "Nicaragua", "Niger", "Nigeria", "North Korea", "North Macedonia", "Norway", "Oman",
    "Pakistan", "Palau", "Palestine", "Panama", "Papua New Guinea", "Paraguay", "Peru", "Philippines", "Poland", "Portugal",
    "Qatar", "Romania", "Russia", "Rwanda", "Saint Kitts and Nevis", "Saint Lucia", "Saint Vincent and the Grenadines", "Samoa", "San Marino", "Sao Tome and Principe",
    "Saudi Arabia", "Senegal", "Serbia", "Seychelles", "Sierra Leone", "Singapore", "Slovakia", "Slovenia", "Solomon Islands", "Somalia",
    "South Africa", "South Korea", "South Sudan", "Spain", "Sri Lanka", "Sudan", "Suriname", "Sweden", "Switzerland", "Syria",
    "Tajikistan", "Tanzania", "Thailand", "Timor-Leste", "Togo", "Tonga", "Trinidad and Tobago", "Tunisia", "Turkey", "Turkmenistan",
    "Tuvalu", "Uganda", "Ukraine", "United Arab Emirates", "United Kingdom", "United States", "Uruguay", "Uzbekistan", "Vanuatu", "Vatican City",
    "Venezuela", "Vietnam", "Yemen", "Zambia", "Zimbabwe"
];

?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Edit Customer Account | <?php echo editUserEscape($bankName); ?> Admin</title>

<style>
* {
    box-sizing: border-box;
}

html,
body {
    min-height: 100%;
    margin: 0;
}

body {
    background: #f4f6f9;
    font-family: 'Segoe UI', Arial, sans-serif;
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

.page-wrapper {
    width: 100%;
    max-width: 1200px;
    margin: 0 auto 30px;
}

.page-header {
    margin-bottom: 25px;
}

.page-header h2 {
    margin: 0;
    font-size: 26px;
    font-weight: 700;
    color: #1f4e79;
}

.page-header p {
    margin: 7px 0 0;
    color: #6c757d;
    font-size: 14px;
}

.layout-grid {
    display: grid;
    grid-template-columns: 300px minmax(0, 1fr);
    gap: 25px;
    align-items: start;
}

.left,
.right {
    min-width: 0;
}

.card {
    background: #fff;
    border-radius: 14px;
    padding: 22px;
    margin-bottom: 20px;
    border: 1px solid #e4ebf2;
    box-shadow: 0 5px 18px rgba(31, 78, 121, .04);
}

.card h4 {
    font-size: 16px;
    font-weight: 700;
    margin: 0 0 20px;
    color: #1f4e79;
}

.profile-card {
    text-align: center;
}

.avatar {
    width: 120px;
    height: 120px;
    border-radius: 12px;
    object-fit: cover;
    display: block;
    margin: 0 auto 12px;
    border: 1px solid #e4ebf2;
}

.file {
    width: 100%;
    font-size: 14px;
}

.profile-card p {
    color: #6c757d;
    font-size: 13px;
    margin: 8px 0 0;
}

.form-field {
    min-width: 0;
}

label {
    font-size: 14px;
    font-weight: 600;
    display: block;
    margin-bottom: 7px;
    color: #34495e;
}

input,
select {
    width: 100%;
    height: 46px;
    border: 1px solid #dce3ea;
    border-radius: 10px;
    padding: 0 12px;
    margin-bottom: 16px;
    background: #fff;
    color: #333;
    font-size: 16px;
    outline: none;
    min-width: 0;
}

input:focus,
select:focus {
    border-color: #1f4e79;
}

.grid-2 {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0 15px;
}

.error-alert {
    background: #fdeaea;
    color: #d9534f;
    border-radius: 10px;
    padding: 14px 18px;
    margin-bottom: 20px;
    font-size: 14px;
    font-weight: 600;
}

.actions {
    margin-top: 5px;
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
}

.actions button,
.actions a {
    min-height: 48px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 12px 24px;
    border-radius: 10px;
    font-size: 15px;
    font-weight: 600;
    text-decoration: none;
    cursor: pointer;
}

.actions button {
    background: #1f4e79;
    color: #fff;
    border: none;
}

.actions button:hover {
    background: #163a5c;
}

.actions a {
    background: #e9ecef;
    color: #333;
}

.main-content > .admin-footer {
    width: 100%;
    margin-top: auto;
}

@media (max-width: 992px) {
    .main-content {
        margin-left: 0;
        width: 100%;
        padding: 85px 18px 0;
    }

    .main-content.full {
        width: 100%;
    }

    .layout-grid {
        grid-template-columns: 250px minmax(0, 1fr);
        gap: 18px;
    }
}

@media (max-width: 600px) {
    .main-content {
        padding: 85px 12px 0;
    }

    .page-header h2 {
        font-size: 22px;
    }

    .layout-grid {
        grid-template-columns: 1fr;
        gap: 0;
    }

    .card {
        padding: 20px 16px;
    }

    .grid-2 {
        grid-template-columns: 1fr;
        gap: 0;
    }

    .actions {
        flex-direction: column;
    }

    .actions button,
    .actions a {
        width: 100%;
    }
}
</style>

</head>

<body>

<?php include __DIR__ . '/inc/header.php'; ?>
<?php include __DIR__ . '/inc/sidebar.php'; ?>

<div class="main-content" id="mainContent">

    <div class="page-wrapper">

        <div class="page-header">
            <h2>Edit Customer Account</h2>
            <p>Manage user profile, banking details and credentials</p>
        </div>

        <?php if ($errorMessage !== ''): ?>
            <div class="error-alert">
                <?php echo editUserEscape($errorMessage); ?>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">

            <div class="layout-grid">

                <!-- LEFT COLUMN -->
                <div class="left">

                    <div class="card profile-card">

                        <img
                            src="<?php echo editUserEscape($img); ?>"
                            class="avatar"
                            alt="Customer passport"
                        >

                        <label for="passport">Passport Photograph</label>

                        <input
                            type="file"
                            id="passport"
                            name="passport"
                            class="file"
                            accept="image/jpeg,image/png,image/webp"
                        >

                        <p>Upload a JPG, PNG or WEBP image (maximum 5MB).</p>

                    </div>

                    <div class="card">

                        <h4>Account Details</h4>

                        <label>Account Number</label>

                        <input
                            type="text"
                            name="account_number"
                            value="<?php echo editUserEscape($user['account_number']); ?>"
                            required
                        >

                        <label>Currency</label>

                        <select name="currency" required>
                            <?php foreach ($currencies as $currencyOption): ?>
                                <option
                                    value="<?php echo editUserEscape($currencyOption); ?>"
                                    <?php echo ($user['currency'] === $currencyOption) ? 'selected' : ''; ?>
                                >
                                    <?php echo editUserEscape($currencyOption); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <label>Password</label>

                        <input
                            type="text"
                            name="password"
                            value="<?php echo editUserEscape($user['plain_password'] ?? ''); ?>"
                            autocomplete="off"
                        >

                    </div>

                </div>

                <!-- RIGHT COLUMN -->
                <div class="right">

                    <div class="card">

                        <h4>Personal Information</h4>

                        <div class="grid-2">

                            <div class="form-field">
                                <label>First Name</label>

                                <input
                                    type="text"
                                    name="first_name"
                                    value="<?php echo editUserEscape($user['first_name']); ?>"
                                    required
                                >
                            </div>

                            <div class="form-field">
                                <label>Last Name</label>

                                <input
                                    type="text"
                                    name="last_name"
                                    value="<?php echo editUserEscape($user['last_name']); ?>"
                                    required
                                >
                            </div>

                            <div class="form-field">
                                <label>Gender</label>

                                <select name="gender">
                                    <option value="Male" <?php echo ($user['gender'] === 'Male') ? 'selected' : ''; ?>>
                                        Male
                                    </option>

                                    <option value="Female" <?php echo ($user['gender'] === 'Female') ? 'selected' : ''; ?>>
                                        Female
                                    </option>
                                </select>
                            </div>

                            <div class="form-field">
                                <label>Marital Status</label>

                                <select name="marital_status">
                                    <?php
                                    $maritalOptions = [
                                        'Single',
                                        'Married',
                                        'Divorced',
                                        'Widow'
                                    ];

                                    foreach ($maritalOptions as $option):
                                    ?>
                                        <option
                                            value="<?php echo editUserEscape($option); ?>"
                                            <?php echo ($user['marital_status'] === $option) ? 'selected' : ''; ?>
                                        >
                                            <?php echo editUserEscape($option); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                        </div>

                    </div>

                    <div class="card">

                        <h4>Contact Information</h4>

                        <div class="grid-2">

                            <div class="form-field">
                                <label>Email Address</label>

                                <input
                                    type="email"
                                    name="email"
                                    value="<?php echo editUserEscape($user['email']); ?>"
                                    required
                                >
                            </div>

                            <div class="form-field">
                                <label>Phone Number</label>

                                <input
                                    type="text"
                                    name="phone"
                                    value="<?php echo editUserEscape($user['phone']); ?>"
                                >
                            </div>

                        </div>

                    </div>

                    <div class="card">

                        <h4>Address Information</h4>

                        <div class="grid-2">

                            <div class="form-field">
                                <label>Address</label>

                                <input
                                    type="text"
                                    name="address"
                                    value="<?php echo editUserEscape($user['address']); ?>"
                                >
                            </div>

                            <div class="form-field">
                                <label>City</label>

                                <input
                                    type="text"
                                    name="city"
                                    value="<?php echo editUserEscape($user['city']); ?>"
                                >
                            </div>

                            <div class="form-field">
                                <label>State</label>

                                <input
                                    type="text"
                                    name="state"
                                    value="<?php echo editUserEscape($user['state']); ?>"
                                >
                            </div>

                            <div class="form-field">
                                <label>Postal Code</label>

                                <input
                                    type="text"
                                    name="postal_code"
                                    value="<?php echo editUserEscape($user['postal_code']); ?>"
                                >
                            </div>

                            <div class="form-field" style="grid-column: 1 / -1;">

                                <label>Country</label>

                                <select name="country">
                                    <?php foreach ($countries as $countryOption): ?>
                                        <option
                                            value="<?php echo editUserEscape($countryOption); ?>"
                                            <?php echo ($user['country'] === $countryOption) ? 'selected' : ''; ?>
                                        >
                                            <?php echo editUserEscape($countryOption); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>

                            </div>

                        </div>

                    </div>

                    <div class="card">

                        <h4>Dates</h4>

                        <div class="grid-2">

                            <div class="form-field">
                                <label>Date of Birth</label>

                                <input
                                    type="date"
                                    name="dob"
                                    value="<?php echo editUserEscape($user['dob']); ?>"
                                >
                            </div>

                            <div class="form-field">
                                <label>Registration Date</label>

                                <input
                                    type="date"
                                    name="created_at"
                                    value="<?php echo editUserEscape(
                                        !empty($user['created_at'])
                                            ? date('Y-m-d', strtotime($user['created_at']))
                                            : ''
                                    ); ?>"
                                >
                            </div>

                        </div>

                    </div>

                </div>

            </div>

            <div class="actions">

                <button type="submit" name="update">
                    Update Account
                </button>

                <a href="users.php">
                    Back to Users
                </a>

            </div>

        </form>

    </div>

    <?php include __DIR__ . '/inc/footer.php'; ?>

</div>

</body>
</html>