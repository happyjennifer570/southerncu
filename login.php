<?php
/* Start the session first so login messages can be shown */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include("inc/conn.php");
$settings = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM website LIMIT 1"));

/* Messages saved by process/login_process.php (shown once) */
$loginError   = $_SESSION['error'] ?? '';
$loginSuccess = $_SESSION['success'] ?? '';
$loginIdValue = $_SESSION['login_id'] ?? '';

unset($_SESSION['error'], $_SESSION['success'], $_SESSION['login_id']);

/* Sent here by the inactivity logout */
$timedOut = isset($_GET['timeout']) && $_GET['timeout'] !== '0';

function loginEsc($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>





<!doctype html>
<html lang="en">

<!-- Mirrored from finnetcu.com/login.php by HTTrack Website Copier/3.x [XR&CO'2014], Fri, 20 Mar 2026 12:25:39 GMT -->
<!-- Added by HTTrack --><meta http-equiv="content-type" content="text/html;charset=UTF-8" /><!-- /Added by HTTrack -->
<head>
    <!-- Required meta tags -->
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
     <title><?php echo $settings['bank_name']; ?> </title>
    <link rel="icon" type="image/png" href="images/favicon.png">
    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="assets/bootstrap/css/bootstrap.min.css" >
    <link rel="stylesheet" href="assets/webfont/css/materialdesignicons.min.css" >
    <link rel="stylesheet" href="assets/owlcarousel/assets/owl.carousel.min.css" >
    <link rel="stylesheet" href="assets/owlcarousel/assets/owl.theme.default.css" >
    <link rel="stylesheet" href="assets/webfont/css/materialdesignicons.min.css" >
    <link rel="stylesheet" href="assets/bsnav-master/dist/bsnav.min.css" >
    <!-- Custom CSS -->
    <link rel="stylesheet" href="css/style.css" >
    
  </head>
  <body>

    <!-- header  -->
    <div class="bsnav-mobile">
      <div class="bsnav-mobile-overlay"></div>
      <div class="navbar">
        <button class="navbar-toggler toggler-spring active"><span class="navbar-toggler-icon"></span>
        </button>
      </div>
    </div>
    <div class="bsnav">
      <div class="collapse navbar-collapse">
        <button class="navbar-toggler toggler-spring"><span class="navbar-toggler-icon"></span>
        </button>
        <ul class="navbar-nav navbar-mobile mr-0">
          <li class="nav-item list-inline-item active"><a class="nav-link" href="index.php">Home</a></li>
          <li class="nav-item list-inline-item"><a class="nav-link" href="services.php">Services</a></li>
          <li class="nav-item list-inline-item"><a class="nav-link" href="about-us.php">About</a></li>
          <li class="nav-item list-inline-item"><a class="nav-link" href="contact-us.php">Contact Us</a></li>
          <li class="nav-item list-inline-item"><a href="login.php">Login</a></li>
  <li class="nav-item list-inline-item"><a href="register.php">OPEN AN ACCOUNT </a></li>        </ul>
      </div>
    </div>
    <header id="header" class="fixed-top header">
      <div class="container">
        <div class="top-bar b-bottom py-2">
          <div class="row d-flex align-items-center">
            <div class="col-md-4 d-flex text-md-left text-center justify-content-center justify-content-lg-start">
              <ul class="list-inline m-0 socail_links">
                <li class="list-inline-item"><a href="#"><i class="mdi mdi-facebook"></i></a>
                </li>
                <li class="list-inline-item"><a href="#"><i class="mdi mdi-twitter"></i></a>
                </li>
                <li class="list-inline-item"><a href="#"><i class="mdi mdi-google-plus"></i></a>
                </li>
                <li class="list-inline-item"><a href="#"><i class="mdi mdi-instagram"></i></a>
                </li>
                <li class="list-inline-item"><a href="#"><i class="mdi mdi-pinterest"></i></a>
                </li>
                <li class="list-inline-item"><a href="#"><i class="mdi mdi-linkedin"></i></a>
                </li>
              </ul>
            </div>
            <div class="col-md-8 d-flex text-md-right text-center justify-content-center justify-content-lg-end">
              <ul class="list-inline mb-0 text-white">
                <li class="list-inline-item"> <a href="mailto:<?php echo loginEsc($settings['email'] ?? ''); ?>"><i class="mdi mdi-email"></i> <?php echo $settings['email'] ?? ''; ?></a>
                </li>
                <li class="list-inline-item"> <a href="tel:<?php echo $settings['phone']; ?>"><i class="mdi mdi-phone"></i> <?php echo $settings['phone']; ?></a>
                </li>
                </li>
                <li class="list-inline-item dropdown"> <a class="nav-link dropdown-toggle p-0" href="#" id="navbarDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"><i class="mdi mdi-earth"></i> language</a>

                </li>
              </ul>
            </div>
          </div>
        </div>
        <div class="navbar-main d-flex align-items-center py-3">
          <a class="navbar-brand logo pr-3" href="index.php">
            <img src="images/logo.png" alt="logo" >
          </a>
          <div class="justify-content-lg-end d-none d-lg-flex ml-auto">
            <ul class="list-unstyled nav-menu m-0 pr-lg-3 pr-2">
           <li class="nav-item list-inline-item active"><a class="nav-link" href="index.php">Home</a></li>
          <li class="nav-item list-inline-item"><a class="nav-link" href="services.php">Service</a></li>
          <li class="nav-item list-inline-item"><a class="nav-link" href="about-us.php">About</a></li>
          <li class="nav-item list-inline-item"><a class="nav-link" href="contact-us.php">Contact Us</a></li>

<li class="nav-item list-inline-item"><a href="login.php">Login</a></li>
  <li class="nav-item list-inline-item"><a href="register.php">OPEN AN ACCOUNT </a></li>
            </ul>
          </div>
          <div class="d-flex ml-lg-0 ml-auto">
            <button class="navbar-toggler toggler-spring toggler_bg-white"><span class="navbar-toggler-icon"></span></button>

            <div class="dropdown cart-dropdown ml-4">
              <a class="nav-link navbar-icon-link p-0 text-white" href="#" id="cart">

<span>ONLINE BANKING</span>

                
              </a>
              <div class="shopping-cart">


                  <ul class="list-unstyled mb-0 shopping-cart-items">
                  <li>
                    <span class="item-name">Account Login</span>
                  </li>

                </ul>
                    <form class="contact_form" action="process/login_process.php" method="POST">

  <div class="row">
    <div class="col-md-12 form-group">
      <input type="text" class="form-control" name="login_id" placeholder="Email or account number" autocomplete="username" autocapitalize="none" spellcheck="false" required>
    </div>

    <div class="col-md-12 form-group">
      <input type="password" class="form-control" name="password" placeholder="Enter your password" autocomplete="current-password" required>
    </div>
  </div>

  <div class="text-center">
    <button type="submit" name="login" class="btn btn-primary">Login Account</button>
  </div>

</form>

              

                               <div class="col-md-12 form-group"><hr>
 <div  style="text-align: right" >
                <label class="form-label-outside" for="contact-email-1">Don't have an account <a href="register.php"> Click here</a> to Create one</label></div>   
 </div>
 
              </div> <!--end shopping-cart -->
            </div><!-- 
            <div class="search_field ml-3">
              <a href="#search"><i class="mdi mdi-magnify search_button"></i></a>
            </div> -->
          </div>
        </div>
      </div>
    </header>
    <!-- Search Form -->
    <div id="search"> 
      <span class="close">X</span>
      <form role="search" id="searchform"  method="get">
        <input value="" name="q" type="search" placeholder="Type to search"/>
      </form>
    </div><!-- Search Form / END -->
    <!-- header / END -->





<section class="bg-dark bg-img position-relative inner-banner py-5" style="background-image: url(images/login.jpg);">
      <div class="bg_overlay bg-dark d-none"></div>
      <div class="container">
        <div class="inner-banner-wrap d-table w-100">
          <div class="inner-banner-content d-table-cell align-middle w-100 text-center text-white">
         
          </div>
        </div>
      </div>
    </section>

<div class="contact_us py-100-70">
      <div class="container">
        <div class="section-title text-center mb-50">
          <h2 class="h1 mb-3">Welcome to <?php echo $settings['bank_name']; ?>  Internet Banking</h2>
          <h6 class="h5 font-weight-lighter"><?php echo $settings['bank_name'] ?? ''; ?> Online Services is the easy, convenient and secure way to manage your banking - you'll spend less time banking and have more time to spend on what's important to you. Enrolling in Online Services takes just a few minutes.</h6>
          <div class="border-title"></div>
        </div>
            

       <div class="row justify-content-center">
  <div class="col-md-10 col-lg-9 col-xl-8 col-12 mb-30">

    <div style="max-width:420px;margin:auto;background:#fff;padding:35px;border-radius:10px;box-shadow:0 10px 30px rgba(0,0,0,0.08);">

      <h4 style="text-align:center;color:#1f4e79;font-weight:700;"><?php echo $settings['bank_name']; ?></h4>
      <p style="text-align:center;color:#777;font-size:13px;">Secure Online Banking</p>

      <?php if ($timedOut): ?>
        <div class="alert alert-warning" role="alert">
          <strong>You were logged out.</strong><br>
          For your security, we signed you out after 15 minutes of inactivity. Please log in again to continue.
        </div>
      <?php endif; ?>

      <?php if ($loginError !== ''): ?>
        <div class="alert alert-danger" role="alert"><?php echo loginEsc($loginError); ?></div>
      <?php endif; ?>

      <?php if ($loginSuccess !== ''): ?>
        <div class="alert alert-success" role="alert"><?php echo loginEsc($loginSuccess); ?></div>
      <?php endif; ?>

      <?php if (isset($_GET['registered']) && $_GET['registered'] == 'success'): ?>
        <div class="alert alert-success" role="alert">
          Account created successfully. Please check your email for login details.
        </div>
      <?php endif; ?>

      <form action="process/login_process.php" method="POST">

        <div class="form-group mb-3">
          <input type="text" name="login_id" class="form-control" placeholder="Email or account number" value="<?php echo loginEsc($loginIdValue); ?>" autocomplete="username" autocapitalize="none" spellcheck="false" required>
        </div>

        <div class="form-group mb-3">
          <input type="password" name="password" class="form-control" placeholder="Enter your password" autocomplete="current-password" required>
        </div>

        <button type="submit" name="login" class="btn btn-primary w-100" style="height:45px;font-weight:600;">
          Login to Account
        </button>

      </form>

      <div style="text-align:right;margin-top:10px;">
        <small>Don't have an account? <a href="register.php">Create one</a></small>
      </div>

    </div>

  </div>
</div> 





      </div>
    </div>

 
    
    
    <div class="contact-info">
      <div class="bg-primary container position-relative">
        <div class="row">
          <div class="col-md-4 mb-30">
            <div class="media">
              <div class="d-flex mr-3">
                <i class="mdi mdi-home"></i>
              </div>
              <div class="media-body">
                <h5 class="mt-0 f-e-gilory">Head Office</h5>                
<?php echo $settings['address']; ?>              </div>
            </div>
            </div><!--/.col-->
            <div class="col-md-4 mb-30"> 
              <div class="media">
                <div class="d-flex mr-3">
                  <i class="mdi mdi-phone-in-talk"></i>
                </div>
                <div class="media-body">
                  <h5 class="mt-0 f-e-gilory">Call Us</h5>
                  <?php echo $settings['phone']; ?>                </div>
              </div>
              </div><!--/.col-->
              <div class="col-md-4 mb-30">
                <div class="media">
                  <div class="d-flex mr-3">
                    <i class="mdi mdi-email"></i>
                  </div>
                  <div class="media-body">
                    <h5 class="mt-0 f-e-gilory">Mail Us</h5>
                    <?php echo $settings['email'] ?? ''; ?>                  </div>
                </div>
                </div><!--/.col-->
              </div>
            </div>
          </div>
          <!--End Map-->
            <div class="section footer py-100-70 pb-0 position-relative bg-img" style="background-image: url(images/footer-bg-01.jpg);" >
            <div class="bg_overlay bg-dark"></div>
            <div class="container">
              <div class="row pt-4">
                <div class="col-lg-4 col-md-6 mb-30">
                  <a href="index.php" class="logo-footer">
                     <img src="images/logo.png" class="img-fluid" alt="logo">
                  </a>
                  <div class="footer_address">
                    <address class="add info d-flex">
                      <i class="mdi mdi-map-marker"></i> <span class="text">
<?php echo $settings['address']; ?></span>
                    </address>
                    <div class="phone info d-flex"><i class="mdi mdi-phone-in-talk"></i> <span class="text">Phone: <a href="#">
<?php echo $settings['phone']; ?></a></span></div>
                    <div class="email info d-flex"><i class="mdi mdi-email"></i> <span class="text">Email: <a href="#">
<?php echo $settings['email']; ?></a></span></div>
                  </div>
                </div>
                <div class="col-lg-4 col-md-6 mb-30">
                  <div class="list_post">
                    <div class="item">
                      <div class="date"> 
We have a very clear vision – to be the best bank for customers. Our support of businesses continues to be recognised by many of the leading publications within the financial services industry.
                      </div>
                    </div>
                    <div class="item">
                      <div class="date">We have created a corporate culture founded upon strong organisational values and performance-driven operating standards.
                      </div>
                    </div>
                  </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-30">
                  <h3>Our Services</h3>
                  <ul class="list-unstyled f_services_list">
                    <li><a href="about-us.php">Loans </a></li>
                    <li><a href="about-us.php">Personal Banking </a></li>
                    <li><a href="about-us.php">Money Transfers</a></li>
                    <li><a href="about-us.php">Investment</a></li>
                    <li><a href="about-us.php">Strategic Advisory & Research</a></li>
                  </ul>
                  
                </div>
              </div>
            </div>
            <div class="footer-bottom py-4 mt-4">
              <div class="container">
                <div class="row align-items-center">
                  <div class="col-md-6 text-md-left text-center">
                    <p class="m-0 copyright_text">Copyright 2008 - 2026 <?php echo $settings['bank_name']; ?>. All Rights Reserved</p>
                  </div>
                  <div class="col-md-6 text-md-right text-center pt-4 pt-md-0">
                    <ul class="list-inline m-0 social_links">
                      <li class="list-inline-item"><a href="#"><i class="mdi mdi-facebook"></i></a></li>
                      <li class="list-inline-item"><a href="#"><i class="mdi mdi-twitter"></i></a></li>
                      <li class="list-inline-item"><a href="#"><i class="mdi mdi-google-plus"></i></a></li>
                      <li class="list-inline-item"><a href="#"><i class="mdi mdi-instagram"></i></a></li>
                      <li class="list-inline-item"><a href="#"><i class="mdi mdi-pinterest"></i></a></li>
                      <li class="list-inline-item"><a href="#"><i class="mdi mdi-linkedin"></i></a></li>
                    </ul>
                  </div>
                </div>
              </div>
            </div>
          </div>
          
<div class="gtranslate_wrapper"></div>
<script>window.gtranslateSettings = {"default_language":"en","wrapper_selector":".gtranslate_wrapper","float_switcher_open_direction":"bottom","alt_flags":{"en":"usa"}}</script>
<script src="https://cdn.gtranslate.net/widgets/latest/float.js" defer></script>
        
          
          <!-- Optional JavaScript -->
          <!-- jQuery first, then Popper.js, then Bootstrap JS -->
          <script src="js/jquery-3.3.1.slim.min.js"></script>
          <script src="js/popper.min.js"></script>
          <script src="assets/bootstrap/js/bootstrap.min.js"></script>
          <script src="assets/owlcarousel/owl.carousel.min.js"></script>
          <script src="assets/bsnav-master/dist/bsnav.min.js"></script>
          <script src="js/theme.js"></script>

          <script>
            /* Remove ?timeout=1 from the address so a refresh does not show the notice again */
            if (window.location.search.indexOf('timeout') !== -1 && window.history && window.history.replaceState) {
                window.history.replaceState(null, '', window.location.pathname);
            }
          </script>
        </body>
      


</html>