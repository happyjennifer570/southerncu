<?php
session_start();
include("inc/conn.php");

$msg = "";

if(isset($_POST['credit'])){

$user_id = intval($_POST['user_id']);
$amount = floatval($_POST['amount']);
$remark = mysqli_real_escape_string($conn,$_POST['remark']);

if($user_id > 0 && $amount > 0){

mysqli_query($conn,"UPDATE users SET balance = balance + $amount WHERE id='$user_id'");

mysqli_query($conn,"INSERT INTO transactions(user_id,description,amount,transaction_type,status,created_at)
VALUES('$user_id','$remark','$amount','credit','completed',NOW())");

$msg = "User credited successfully";

}

}

$users = mysqli_query($conn,"SELECT id,first_name,last_name,account_number FROM users ORDER BY id DESC");
?>

<?php include("inc/header.php"); ?>
<?php include("inc/sidebar.php"); ?>

<div class="main-content" id="mainContent">

<div class="card-box">

<h4 class="mb-4">Credit User Account</h4>

<?php if($msg){ ?>
<div class="alert alert-success"><?php echo $msg; ?></div>
<?php } ?>

<form method="POST">

<div class="mb-3">
<label>Select User</label>
<select name="user_id" class="form-control" required>

<option value="">Choose User</option>

<?php while($u = mysqli_fetch_assoc($users)){ ?>

<option value="<?php echo $u['id']; ?>">
<?php echo $u['first_name']." ".$u['last_name']." - ".$u['account_number']; ?>
</option>

<?php } ?>

</select>
</div>

<div class="mb-3">
<label>Amount</label>
<input type="number" step="0.01" name="amount" class="form-control" required>
</div>

<div class="mb-3">
<label>Remark</label>
<input type="text" name="remark" class="form-control" required>
</div>

<button name="credit" class="btn btn-primary w-100">Credit Account</button>

</form>

</div>

</div>

<style>
body{
margin:0;
background:#f4f6f9;
font-family:'Segoe UI',sans-serif;
overflow-x:hidden;
}

.main-content{
margin-left:240px;
padding:90px 25px 25px;
transition:.3s;
}

.main-content.full{
margin-left:0;
}

.card-box{
background:#fff;
padding:25px;
border-radius:14px;
box-shadow:0 8px 25px rgba(0,0,0,.08);
max-width:650px;
margin:auto;
}

@media(max-width:768px){
.main-content{
margin-left:0;
padding:90px 15px;
}
}
</style>

<script>
document.addEventListener("DOMContentLoaded", function(){

const menuBtn = document.getElementById("menuToggle");
const sidebar = document.getElementById("sidebar");
const main = document.getElementById("mainContent");

menuBtn.addEventListener("click", function(){

if(window.innerWidth <= 768){
sidebar.classList.toggle("show");
}else{
sidebar.classList.toggle("hide");
main.classList.toggle("full");
}

});

});
</script>