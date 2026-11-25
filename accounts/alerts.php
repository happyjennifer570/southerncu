<?php
session_start();
include("../inc/conn.php");
require_once __DIR__ . "/inc/auth_check.php";

/* 🔐 REQUIRE LOGIN */
if(!isset($_SESSION['user_id'])){
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

/* 🔥 FETCH USER */
$userQuery = mysqli_query($conn,"SELECT * FROM users WHERE id='$user_id'");
$user = mysqli_fetch_assoc($userQuery);

/* 🔥 GET OR CREATE ALERT SETTINGS */
$check = mysqli_query($conn,"SELECT * FROM user_alert_settings WHERE user_id='$user_id'");

if(mysqli_num_rows($check) == 0){

    mysqli_query($conn,"
        INSERT INTO user_alert_settings (
            user_id,
            email_alert,
            sms_alert,
            login_alert,
            transfer_alert,
            debit_alert,
            credit_alert
        ) VALUES (
            '$user_id',
            1,
            0,
            1,
            1,
            1,
            1
        )
    ");

    $check = mysqli_query($conn,"SELECT * FROM user_alert_settings WHERE user_id='$user_id'");
}

$alert = mysqli_fetch_assoc($check);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Alert Preferences</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

<style>

:root{
--primary-blue:#1f4e79;
--light-bg:#f4f6f9;
--accent-red:#d9534f;
--accent-green:#1abc9c;
--dark-text:#1e293b;
--muted:#64748b;
}

body{
background:var(--light-bg);
font-family:'Segoe UI',sans-serif;
margin:0;
}

/* MAIN */
.main{
margin-top:10px;
margin-left:240px;
padding:20px;
transition:.3s;
min-height:100vh;
}

.sidebar.collapsed ~ .main{
margin-left:0 !important;
}

@media(max-width:992px){
.main{
margin-left:0;
padding:15px 15px 110px;
}
}

/* PAGE WRAPPER */
.alert-wrapper{
max-width:980px;
margin:auto;
}

/* HERO */
.alert-hero{
background:linear-gradient(135deg,#1f4e79,#163a5c);
border-radius:22px;
padding:35px;
color:#fff;
position:relative;
overflow:hidden;
box-shadow:0 15px 40px rgba(0,0,0,.12);
margin-bottom:25px;
}

.alert-hero::before{
content:'';
position:absolute;
right:-40px;
top:-40px;
width:180px;
height:180px;
background:rgba(255,255,255,.08);
border-radius:50%;
}

.alert-hero h3{
font-weight:700;
margin-bottom:10px;
}

.alert-hero p{
margin:0;
opacity:.9;
font-size:15px;
max-width:650px;
}

/* CARD */
.alert-card{
background:#fff;
border-radius:22px;
padding:28px;
box-shadow:0 10px 30px rgba(0,0,0,.07);
border:1px solid #edf2f7;
}

/* SECTION TITLE */
.section-title{
font-size:14px;
font-weight:700;
letter-spacing:.8px;
color:var(--accent-red);
margin-bottom:25px;
}

/* ALERT ITEM */
.alert-item{
display:flex;
justify-content:space-between;
align-items:center;
padding:22px 0;
border-bottom:1px solid #eef2f7;
gap:20px;
}

.alert-item:last-child{
border-bottom:none;
}

.alert-left{
display:flex;
align-items:flex-start;
gap:18px;
}

.alert-icon{
width:55px;
height:55px;
border-radius:16px;
display:flex;
align-items:center;
justify-content:center;
font-size:22px;
flex-shrink:0;
}

.icon-blue{
background:rgba(31,78,121,.1);
color:#1f4e79;
}

.icon-green{
background:rgba(26,188,156,.12);
color:#1abc9c;
}

.icon-red{
background:rgba(217,83,79,.1);
color:#d9534f;
}

.icon-orange{
background:rgba(240,173,78,.12);
color:#f0ad4e;
}

.alert-content h5{
margin:0;
font-size:16px;
font-weight:700;
color:var(--dark-text);
}

.alert-content p{
margin:5px 0 0;
font-size:13px;
color:var(--muted);
line-height:1.5;
}

/* TOGGLE */
.switch{
position:relative;
display:inline-block;
width:58px;
height:30px;
flex-shrink:0;
}

.switch input{
opacity:0;
width:0;
height:0;
}

.slider{
position:absolute;
cursor:pointer;
top:0;
left:0;
right:0;
bottom:0;
background:#dbe2ea;
transition:.3s;
border-radius:30px;
}

.slider:before{
position:absolute;
content:"";
height:24px;
width:24px;
left:3px;
bottom:3px;
background:white;
transition:.3s;
border-radius:50%;
box-shadow:0 2px 6px rgba(0,0,0,.15);
}

input:checked + .slider{
background:#1f4e79;
}

input:checked + .slider:before{
transform:translateX(28px);
}

.slider.disabled{
background:#b8c2cc !important;
cursor:not-allowed;
}

/* STATUS */
.status-badge{
display:inline-block;
padding:6px 10px;
border-radius:30px;
font-size:11px;
font-weight:700;
letter-spacing:.5px;
margin-top:10px;
}

.status-live{
background:rgba(26,188,156,.12);
color:#1abc9c;
}

.status-coming{
background:rgba(240,173,78,.15);
color:#f0ad4e;
}

/* SECURITY BOX */
.security-box{
margin-top:25px;
background:#f8fafc;
border:1px solid #e2e8f0;
border-radius:18px;
padding:20px;
display:flex;
align-items:flex-start;
gap:15px;
}

.security-box i{
font-size:22px;
color:#1f4e79;
}

.security-box h6{
margin:0;
font-weight:700;
color:#1e293b;
}

.security-box p{
margin:5px 0 0;
font-size:13px;
color:#64748b;
line-height:1.6;
}

/* MOBILE */
@media(max-width:768px){

.alert-hero{
padding:25px;
border-radius:18px;
}

.alert-card{
padding:20px;
border-radius:18px;
}

.alert-item{
flex-direction:column;
align-items:flex-start;
}

.switch{
margin-left:72px;
}

.alert-left{
gap:14px;
}

.alert-icon{
width:48px;
height:48px;
font-size:18px;
}

}

</style>
</head>

<body>

<!-- HEADER -->
<?php include("inc/header.php"); ?>

<!-- SIDEBAR -->
<?php include("inc/sidebar.php"); ?>

<!-- MAIN -->
<div class="main" id="main">

<div class="alert-wrapper">

<!-- HERO -->
<div class="alert-hero">

<h3>Notification & Alert Center</h3>

<p>
Manage your banking alerts and stay informed about account activities,
transactions, login attempts, and important security updates in real time.
</p>

</div>

<!-- CARD -->
<div class="alert-card">

<div class="section-title">
ACCOUNT ALERT PREFERENCES
</div>

<!-- EMAIL ALERT -->
<div class="alert-item">

<div class="alert-left">

<div class="alert-icon icon-blue">
<i class="bi bi-envelope-paper"></i>
</div>

<div class="alert-content">
<h5>Email Notifications</h5>

<p>
Receive secure banking alerts, account updates, transfer confirmations,
and important notifications directly to your registered email address.
</p>

<span class="status-badge status-live">
ACTIVE SERVICE
</span>

</div>

</div>

<label class="switch">
<input type="checkbox"
class="toggle"
data-field="email_alert"
<?php if($alert['email_alert']) echo "checked"; ?>>
<span class="slider"></span>
</label>

</div>

<!-- SMS ALERT -->
<div class="alert-item">

<div class="alert-left">

<div class="alert-icon icon-orange">
<i class="bi bi-phone"></i>
</div>

<div class="alert-content">
<h5>SMS Banking Alerts</h5>

<p>
SMS notifications for debit alerts, login verification,
and transaction updates will be available soon.
</p>

<span class="status-badge status-coming">
COMING SOON
</span>

</div>

</div>

<label class="switch">
<input type="checkbox" disabled>
<span class="slider disabled"></span>
</label>

</div>

<!-- LOGIN -->
<div class="alert-item">

<div class="alert-left">

<div class="alert-icon icon-green">
<i class="bi bi-shield-lock"></i>
</div>

<div class="alert-content">
<h5>Login Activity Alert</h5>

<p>
Receive instant alerts whenever your online banking profile
is accessed from a browser or device.
</p>

</div>

</div>

<label class="switch">
<input type="checkbox"
class="toggle"
data-field="login_alert"
<?php if($alert['login_alert']) echo "checked"; ?>>
<span class="slider"></span>
</label>

</div>

<!-- TRANSFER -->
<div class="alert-item">

<div class="alert-left">

<div class="alert-icon icon-blue">
<i class="bi bi-arrow-left-right"></i>
</div>

<div class="alert-content">
<h5>Transfer Notifications</h5>

<p>
Get notified immediately when transfers are initiated,
processed, completed, or declined.
</p>

</div>

</div>

<label class="switch">
<input type="checkbox"
class="toggle"
data-field="transfer_alert"
<?php if($alert['transfer_alert']) echo "checked"; ?>>
<span class="slider"></span>
</label>

</div>

<!-- DEBIT -->
<div class="alert-item">

<div class="alert-left">

<div class="alert-icon icon-red">
<i class="bi bi-arrow-up-right-circle"></i>
</div>

<div class="alert-content">
<h5>Debit Transaction Alert</h5>

<p>
Receive notifications whenever money leaves your account
through transfers, payments, or withdrawals.
</p>

</div>

</div>

<label class="switch">
<input type="checkbox"
class="toggle"
data-field="debit_alert"
<?php if($alert['debit_alert']) echo "checked"; ?>>
<span class="slider"></span>
</label>

</div>

<!-- CREDIT -->
<div class="alert-item">

<div class="alert-left">

<div class="alert-icon icon-green">
<i class="bi bi-arrow-down-left-circle"></i>
</div>

<div class="alert-content">
<h5>Credit Transaction Alert</h5>

<p>
Stay informed whenever funds are credited into your account
from deposits or incoming transfers.
</p>

</div>

</div>

<label class="switch">
<input type="checkbox"
class="toggle"
data-field="credit_alert"
<?php if($alert['credit_alert']) echo "checked"; ?>>
<span class="slider"></span>
</label>

</div>

<!-- SECURITY -->
<div class="security-box">

<i class="bi bi-shield-check"></i>

<div>
<h6>Banking Security Notice</h6>

<p>
For your protection, important security notifications remain enabled
at all times. Alert preferences can be updated anytime from your
online banking dashboard.
</p>
</div>

</div>

</div>

</div>

</div><br><br></br>

<script>

/* SAVE SETTINGS */
document.querySelectorAll('.toggle').forEach(el=>{

el.addEventListener('change', function(){

let field = this.dataset.field;
let value = this.checked ? 1 : 0;

let formData = new FormData();
formData.append('field', field);
formData.append('value', value);

fetch('process/save_alert_settings.php',{
method:'POST',
body:formData
})
.then(res=>res.text())
.then(data=>{

if(data.trim() !== 'success'){
alert('Unable to save setting');
}

});

});

});

</script>

<!-- MOBILE BOTTOM NAVIGATION -->
<?php require_once __DIR__ . "/inc/mobile_nav.php"; ?>

<!-- FOOTER -->
<?php include("inc/footer.php"); ?>

</body>
</html>