<?php
session_start();
include 'inc/conn.php';

$sql = "SELECT * FROM website"; 
$result = mysqli_query($conn, $sql);

$row = mysqli_fetch_assoc($result);

$_SESSION['address'] = $row['address'];
$_SESSION['phone'] = $row['phone'];
$_SESSION['email'] = $row['email'];
$_SESSION['bankname'] = $row['bankname'];
$_SESSION['domainname'] = $row['domainname'];

?>
<style>
@import url('https://fonts.googleapis.com/css?family=Montserrat:400,500,600,700,800|Open+Sans:400,400i,600,700');

/*--------------------------------*/
/* 1. Appionment area
/*--------------------------------*/
.header-right-link .slice-btn{
	color:#444;
	position: relative;
    top: 0;
    font-size: 22px;
    cursor: pointer;
    right: -11px;
    display: inline-block;
    padding: 34px 0px;
}
.header-right-link {
    float: right;
    width: 60px;
}
.header-area .header-right-link .slice-btn {
    color: #444;
}
.header-area-2 .header-right-link .slice-btn {
    color: #fff;
}
.header-area.stick .header-right-link .slice-btn {
    padding: 28px 0px;
}
.appointment-wrapper{
	position: fixed;
    right: -400px;
    top: 0px;
    width: 380px;
    max-width: 100%;
	height:100%;
	overflow-y:auto;
    z-index: 99999999;
    opacity: 0;
    visibility: hidden;
    transition: all 0.5s ease;
    -moz-transition: all 0.5s ease;
    -webkit-transition: all 0.5s ease;
    -ms-transition: all 0.5s ease;
    -o-transition: all 0.5s ease;
}
.visible-appointment .appointment-wrapper{
	right:0px;
	opacity:1;
	visibility:visible;
}
.appointment-wrapper .appoint-box{
	position:relative;
	background-color: #062241;
	padding:80px 30px 30px;
}
.appointment-wrapper .appoint-box .cross-icon{
	position:absolute;
	right:20px;
	top:20px;
	cursor:pointer;
	color:#ffffff;
	font-size:20px;
}
.appointment-wrapper .appoint-box h2{
	position:relative;
	font-size:28px;
	font-weight:600;
	line-height:1.2em;
	color:#ffffff;
	margin-bottom:20px;
	font-family: 'Poppins', sans-serif;
}
.layer-drop {
    position: fixed;
    right: 0px;
    top: 0px;
    width: 100%;
    height: 100%;
    opacity: 0;
    background: rgba(10,24,40,0.80);
    visibility: hidden;
    z-index: 9999999;
    transition: all 0.5s ease;
    -moz-transition: all 0.5s ease;
    -webkit-transition: all 0.5s ease;
    -ms-transition: all 0.5s ease;
    -o-transition: all 0.5s ease;
}
.visible-appointment .layer-drop{
    opacity: 1;
    visibility: visible;
}
.appointment-wrapper .single-contact span {
    color: #fff;
    font-size: 17px;
}
.appointment-wrapper .single-contact h5 {
    color: #ddd;
    text-transform: capitalize;
    margin-bottom: 20px;
}
.quote-icons {
    margin-top: 30px;
}
.quote-icons h5 {
    color: #ddd;
	margin-bottom: 20px;
}
.quote-icons ul li {
    display: inline-block;
}
.quote-icons ul li a {
    color: #ddd;
    display: block;
    font-size: 18px;
    line-height: 34px;
    text-align: center;
    margin-right: 5px;
    width: 36px;
    height: 36px;
    border: 1px solid #ddd;
    border-radius: 50%;
}
.quote-icons ul li a:hover{
	background: #FFA100;
    border: 1px solid #FFA100;
    color: #ddd;
}
.appointment-wrapper .single-contact {
    width: 100%;
    float: none;
}
.appointment-wrapper .quote-btn {
    background: #FFA100;
    border: 1px solid #FFA100;
    color: #fff;
    padding: 9px 20px;
    font-size: 18px;
    font-weight: 600;
    display: block;
    width: 140px;
    transition: 0.4s;
	border-radius: 3px;
}
.appointment-wrapper .quote-btn:hover {
    background: #062241;
    border: 1px solid #fff;
}
.appointment-wrapper .contact-icon {
    padding: 30px 0px;
}
.appointment-wrapper .help-block {
    margin-top: 15px;
    margin-bottom: 0px;
}
.appointment-wrapper .contact-form input[type="text"], 
.appointment-wrapper .contact-form input[type="email"] {
    border: 1px solid #062241;
    border-radius: 3px;
    height: 44px;
    margin-bottom: 15px;
    padding-left: 20px;
}
.appointment-wrapper .contact-form textarea#message {
    border: 1px solid #062241;
    border-radius: 3px;
    height: 120px;
    padding: 20px;
    width: 100%;
}
.header-area-3.stick  .header-right-link .slice-btn,
.header-area-3  .header-right-link .slice-btn {
    padding: 18px 0px;
}
.header-area-4 .header-right-link .slice-btn,
.header-area-6 .header-right-link .slice-btn{
	color:#fff;
}
</style>
<!doctype html>
<html class="no-js" lang="en">
	<head>
		<meta charset="utf-8">
		<meta http-equiv="x-ua-compatible" content="ie=edge">
		<title><?php echo $_SESSION['bankname'];  ?> </title>
		<meta name="description" content="">
		<meta name="viewport" content="width=device-width, initial-scale=1">

		<!-- favicon -->		
		<link rel="shortcut icon" type="image/x-icon" href="img/logo/favicon.png">

		<!-- all css here -->

		<!-- bootstrap v3.3.6 css -->
		<link rel="stylesheet" href="css/bootstrap.min.css">
		<!-- owl.carousel css -->
		<link rel="stylesheet" href="css/owl.carousel.css">
		<link rel="stylesheet" href="css/owl.transitions.css">
        <!-- meanmenu css -->
        <link rel="stylesheet" href="css/meanmenu.min.css">
		<!-- font-awesome css -->
		<link rel="stylesheet" href="css/font-awesome.min.css">
		<link rel="stylesheet" href="css/icon.css">
		<link rel="stylesheet" href="css/flaticon.css">
		<!-- magnific css -->
        <link rel="stylesheet" href="css/magnific.min.css">
		<!-- venobox css -->
		<link rel="stylesheet" href="css/venobox.css">
		<!-- style css -->
		<link rel="stylesheet" href="style.css">
		<!-- responsive css -->
		<link rel="stylesheet" href="css/responsive.css">


		  <div id="google_translate_element" class="mt-3"></div>
<style>
  /* Softly hide Google branding text */
  .goog-logo-link,
  .goog-te-gadget span {
    display: none; /* hides the visible text */
  }
</style>
	</head>

	
   		<body>

	

        <header class="header-two" style="top: 35px;">
            <!-- Start top bar -->
            <div class="topbar-area topbar-area-2 fix hidden-xs">
                <div class="container">
                    <div class="row">
                        <div class=" col-md-8 col-sm-6">
                            <div class="topbar-left">
                                <ul>
                                    <li><a href="#"><i class="fa fa-envelope"></i> <?php echo $_SESSION['email'];  ?></a></li>
                                    <li><a href="#"><i class="fa fa-phone"></i> <?php echo $_SESSION['phone'];  ?></a></li>
                                    <li><a href="#"><i class="fa fa-map-marker"></i> <?php echo $_SESSION['address'];  ?></a></li>
                                </ul>  
                            </div>
                        </div>

                        
                        <div class="col-md-4 col-sm-6">
                            <div class="top-social">
                                <span class="share-link">Social share:</span>
								<ul>
									<li><a href="#"><i class="fa fa-skype"></i></a></li>
									<li><a href="#"><i class="fa fa-pinterest"></i></a></li>
									<li><a href="#"><i class="fa fa-google"></i></a></li>
									<li><a href="#"><i class="fa fa-twitter"></i></a></li>
									<li><a href="#"><i class="fa fa-facebook"></i></a></li>
								</ul> 
							</div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- End top bar -->
            <!-- header-area start -->
            <div id="sticker" class="header-area header-area-2 hidden-xs">
                <div class="container">
                    <div class="row">
                        <!-- logo start -->
                        <div class="col-md-3 col-sm-3">
                            <div class="logo">
                                <!-- Brand -->
                                <a class="navbar-brand page-scroll sticky-logo" href="index.php">
                                    <img src="img/logo/logo2.png" alt="">
                                </a>
                            </div>
                        </div>
                        <!-- logo end -->
                        <div class="col-md-9 col-sm-9">
                            <div class="header-right-link">
                                <!-- search option start -->
                                <form action="#">
                                    <div class="search-option">
                                        <input type="text" placeholder="Search...">
                                        <button class="button" type="submit"><i class="fa fa-search"></i></button>
                                    </div>
                                    <a class="main-search" href="#"><i class="fa fa-search"></i></a>
                                </form>
                                <!-- search option end -->
                                <div class="slice-btn"><span class="icon icon-menu"></span></div>
                            </div>
                            <!-- mainmenu start -->
                            <nav class="navbar navbar-default">
                                <div class="collapse navbar-collapse" id="navbar-example">
                                    <div class="main-menu">
                                        <ul class="nav navbar-nav navbar-right">
                                            <li><a class="pagess" href="index.php">Home</a>
												
											</li>
											<li><a class="pagess" href="about.php">About us</a>
												
											</li>
											<li><a class="pagess" href="services.php">Services</a>
												
											</li>

<?php
if (isset($_SESSION["bank_logged"])) {
	echo '	<li><a class="pagess" href="account/secured/index.php">My Account</a>
											</li>
											

											<li><a class="pagess" href="process/logout.php">Log out</a>
											</li>';
} else{
echo '	<li><a class="pagess" href="register.php">Register</a>
											</li>
											

											<li><a class="pagess" href="login.php">Login</a>
											</li>';
}
?>

										
											

											<li><a href="contact.php">Contacts</a></li>
                                        </ul>
                                    </div>
                                </div>
                            </nav>
                            <!-- mainmenu end -->
                        </div>
                    </div>
                </div>
            </div>
            <!-- header-area end -->
            <!-- mobile-menu-area start -->
            <div class="mobile-menu-area hidden-lg hidden-md hidden-sm">
                <div class="container">
                    <div class="row">
                        <div class="col-md-12">
                            <div class="header-right-link">
                                <!-- search option start -->
                                <form action="#">
                                    <div class="search-option">
                                        <input type="text" placeholder="Search...">
                                        <button class="button" type="submit"><i class="fa fa-search"></i></button>
                                    </div>
                                    <a class="main-search" href="#"><i class="fa fa-search"></i></a>
                                </form>
                                <!-- search option end -->
                                <div class="slice-btn"><span class="icon icon-menu"></span></div>
                            </div>
                            <div class="mobile-menu">
                                <div class="logo">
                                    <a href="index.php"><img src="img/logo/logo.png" alt="" /></a>
                                </div>
                                <nav id="dropdown">
                                    <ul>
                                    	
                                            <li><a class="pagess" href="index.php">Home</a>
												
											</li>
											<li><a class="pagess" href="about.php">About us</a>
												
											</li>
											<li><a class="pagess" href="services.php">Services</a>
												
											</li>

<?php
if (isset($_SESSION["bank_logged"])) {
	echo '	<li><a class="pagess" href="account/secured/index.php">My Account</a>
											</li>
											

											<li><a class="pagess" href="process/logout.php">Log out</a>
											</li>';
} else{
echo '	<li><a class="pagess" href="register.php">Register</a>
											</li>
											

											<li><a class="pagess" href="login.php">Login</a>
											</li>';
}
?>

										
											

											<li><a href="contact.php">Contacts</a></li>
                                        
                                    </ul>
                                </nav>
                            </div>					
                        </div>
                    </div>
                </div>
            </div>
            <!-- mobile-menu-area end -->		
        </header>
        <!-- header end -->
        <div class="layer-drop"></div>
        <!--Appointment Box-->
		<div class="appointment-wrapper">
			<div class="appoint-box">
				<div class="cross-icon"><span class="icon icon-cross"></span></div>
				<div class="title">
					<h2>Get Appointment</h2>
					<div class="separator"></div>
				</div>
				<div class="contact-icon">
					<div class="single-contact">
						<h5>Head Office</h5>
						<a href="#"><i class="fa fa-map"></i><span><?php echo $_SESSION['address'];  ?></span></a>
						<a href="#"><i class="fa fa-phone"></i><span><?php echo $_SESSION['phone'];  ?></span></a>
						<a href="#"><i class="fa fa-envelope"></i><span><?php echo $_SESSION['email'];  ?></span></a>
					</div>
					<div class="quote-icons">
						<h5>Follow us</h5>
						<ul>
							<li>
								<a href="#">
									<i class="fa fa-facebook"></i>
								</a>
							</li>
							<li>
								<a href="#">
									<i class="fa fa-twitter"></i>
								</a>
							</li>
							<li>
								<a href="#">
									<i class="fa fa-google"></i>
								</a>
							</li>
							<li>
								<a href="#">
									<i class="fa fa-pinterest"></i>
								</a>
							</li>
							<li>
								<a href="#">
									<i class="fa fa-instagram"></i>
								</a>
							</li>
						</ul>
					</div>
				</div>
				<div class="row form-row">
					<form  method="POST" action="process//contact.php" class="contact-form">
						<div class="col-md-12 inner-column col-sm-12 col-xs-12">
							<input type="text" id="name" class="form-control" name="name" placeholder="Name" required data-error="Please enter your name">
							<div class="help-block with-errors"></div>
							<input type="email" class="email form-control" name="email" id="email" placeholder="Email" required data-error="Please enter your email">
							<div class="help-block with-errors"></div>
							<input type="number" id="msg_subject" class="form-control" name="number" placeholder="Phone Number" required data-error="Please enter your message subject">
							<div class="help-block with-errors"></div>
						</div>
						<div class="col-md-12 inner-column col-sm-12 col-xs-12">
							<textarea id="message" rows="7" placeholder="Massage" name="message" class="form-control" required data-error="Write your message"></textarea>
							<div class="help-block with-errors"></div>
							<button type="submit" id="submit" class="quote-btn">Submit</button>
							<div id="msgSubmit" class="h3 hidden"></div> 
							<div class="clearfix"></div>
						</div>   
					</form>
				</div>
			</div>
		</div><br><br><br>