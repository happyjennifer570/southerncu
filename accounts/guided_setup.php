<?php
session_start();
include("../inc/conn.php");

if(!isset($_SESSION['user_id'])){
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

$userQ = mysqli_query($conn,"SELECT * FROM users WHERE id='$user_id'");
$user = mysqli_fetch_assoc($userQ);

/*
Simulated onboarding states (later DB-driven)
*/
$setup = [
    "transfers" => "completed",
    "deposits"  => "completed",
    "alerts"    => "completed",
    "cards"     => "completed",
    "loans"     => "completed"
];

function statusUI($status){
    if($status == "completed"){
        return '<span class="badge bg-success">Completed</span>';
    }elseif($status == "pending"){
        return '<span class="badge bg-warning text-dark">Pending</span>';
    }else{
        return '<span class="badge bg-danger">Not Started</span>';
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

<style>

body{
background:#f4f6f9;
font-family:'Segoe UI',sans-serif;
}

/* MAIN LAYOUT (same as loan page) */
.main{
margin-top:10px;
margin-left:240px;
padding:20px;
display:flex;
justify-content:center;
}

.setup-wrapper{
width:100%;
max-width:900px;
}

/* SIDEBAR COLLAPSE SUPPORT */
.sidebar.collapsed ~ .main{
margin-left:0;
}

/* HEADER CARD */
.setup-header{
background:linear-gradient(135deg,#1f4e79,#163a5c);
color:#fff;
padding:25px;
border-radius:16px;
margin-bottom:20px;
box-shadow:0 10px 25px rgba(0,0,0,0.1);
}

.setup-header h4{
margin:0;
font-weight:700;
}

.setup-header p{
margin-top:5px;
font-size:14px;
opacity:.9;
}

/* PROGRESS */
.progress{
height:10px;
border-radius:10px;
margin-top:15px;
overflow:hidden;
}

/* CARD */
.setup-card{
background:#fff;
border-radius:14px;
padding:18px;
margin-bottom:15px;
display:flex;
align-items:center;
justify-content:space-between;
box-shadow:0 6px 18px rgba(0,0,0,0.08);
transition:.3s;
}

.setup-card:hover{
transform:translateY(-3px);
}

/* LEFT */
.setup-left{
display:flex;
align-items:center;
gap:15px;
}

.icon-box{
width:50px;
height:50px;
border-radius:12px;
display:flex;
align-items:center;
justify-content:center;
color:#fff;
font-size:22px;
}

.blue{background:#1f4e79;}
.green{background:#1abc9c;}
.orange{background:#f0ad4e;}
.red{background:#d9534f;}
.purple{background:#6f42c1;}

/* TEXT */
.setup-title{
font-weight:700;
color:#1f4e79;
}

.setup-desc{
font-size:13px;
color:#6c757d;
}

/* RIGHT */
.setup-right{
text-align:right;
}

/* BUTTON */
.action-btn{
margin-top:5px;
font-size:13px;
border-radius:8px;
}

/* MOBILE */
@media(max-width:992px){
.main{
margin-left:0;
}
.setup-card{
flex-direction:column;
align-items:flex-start;
gap:10px;
}
.setup-right{
width:100%;
text-align:left;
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

<div class="setup-wrapper">

<!-- HEADER BOX -->
<div class="setup-header">

<h4>Guided Account Setup</h4>
<p>Complete your banking setup for full access and better experience</p>

<?php
$completed = 0;
foreach($setup as $s){
    if($s == "completed") $completed++;
}
$progress = ($completed / count($setup)) * 100;
?>

<div class="progress">
    <div class="progress-bar bg-success" style="width:<?php echo $progress; ?>%"></div>
</div>

</div>

<!-- TRANSFERS -->
<div class="setup-card">
<div class="setup-left">
<div class="icon-box blue"><i class="bi bi-arrow-left-right"></i></div>
<div>
<div class="setup-title">Transfers</div>
<div class="setup-desc">Send and receive money securely</div>
</div>
</div>

<div class="setup-right">
<?php echo statusUI($setup['transfers']); ?><br>
<a href="transfer.php" class="btn btn-primary btn-sm action-btn">Continue</a>
</div>
</div>

<!-- DEPOSITS -->
<div class="setup-card">
<div class="setup-left">
<div class="icon-box green"><i class="bi bi-cash-stack"></i></div>
<div>
<div class="setup-title">Deposits</div>
<div class="setup-desc">Fund your account and track deposits</div>
</div>
</div>

<div class="setup-right">
<?php echo statusUI($setup['deposits']); ?><br>
<a href="transfer.php?id=<?php echo $user_id; ?>" class="btn btn-success btn-sm action-btn">View</a>
</div>
</div>

<!-- ALERTS -->
<div class="setup-card">
<div class="setup-left">
<div class="icon-box orange"><i class="bi bi-bell"></i></div>
<div>
<div class="setup-title">Alerts</div>
<div class="setup-desc">Enable email and SMS notifications</div>
</div>
</div>

<div class="setup-right">
<?php echo statusUI($setup['alerts']); ?><br>
<a href="alerts.php" class="btn btn-warning btn-sm action-btn">Set Up</a>
</div>
</div>

<!-- CARDS -->
<div class="setup-card">
<div class="setup-left">
<div class="icon-box red"><i class="bi bi-credit-card"></i></div>
<div>
<div class="setup-title">Cards</div>
<div class="setup-desc">Manage your debit and credit cards</div>
</div>
</div>

<div class="setup-right">
<?php echo statusUI($setup['cards']); ?><br>
<a href="cards.php" class="btn btn-danger btn-sm action-btn">Get Started</a>
</div>
</div>

<!-- LOANS -->
<div class="setup-card">
<div class="setup-left">
<div class="icon-box purple"><i class="bi bi-cash"></i></div>
<div>
<div class="setup-title">Loans</div>
<div class="setup-desc">Apply and manage your loans</div>
</div>
</div>

<div class="setup-right">
<?php echo statusUI($setup['loans']); ?><br>
<a href="loan.php" class="btn btn-dark btn-sm action-btn">Explore</a>
</div>
</div>

</div>

</div>

<!-- FOOTER -->
<?php include("inc/footer.php"); ?>

</body>
</html>