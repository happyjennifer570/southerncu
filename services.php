<?php
include("inc/conn.php"); 
$settings = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM website LIMIT 1"));
?>





<!doctype html>
<html lang="en">

<!-- Mirrored from finnetcu.com/services.php by HTTrack Website Copier/3.x [XR&CO'2014], Fri, 20 Mar 2026 12:25:34 GMT -->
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
                <li class="list-inline-item"> <a href="mailto:support@info.com"><i class="mdi mdi-email"></i>    <?php echo $settings['email'] ?? ''; ?></a>
                </li>
                <li class="list-inline-item"> <a href="tel:+123456789"><i class="mdi mdi-phone"></i> <?php echo $settings['phone']; ?></a> 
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
      <input type="email" class="form-control" name="email" placeholder="Enter your email" required>
    </div>

    <div class="col-md-12 form-group">
      <input type="password" class="form-control" name="password" placeholder="Enter your password" required>
    </div>
  </div>

  <div class="text-center">
    <button type="submit" name="login" class="btn btn-primary">Login Account</button>
  </div>

</form>

              

                               <div class="col-md-12 form-group"><hr>
 <div  style="text-align: right" >
                <label class="form-label-outside" for="contact-email-1">Don't have an account <a href="register.html"> Click here</a> to Create one</label></div>   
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



    <!-- Inner Banner -->
    <section class="bg-dark bg-img position-relative inner-banner py-5" style="background-image: url(images/services-bg-01.jpg);">
      <div class="bg_overlay bg-dark"></div>
      <div class="container">
        <div class="inner-banner-wrap d-table w-100">
          <div class="inner-banner-content d-table-cell align-middle w-100 text-center text-white">
            <div class="row">
              <div class="col-12">
                <h2 class="h1 mb-2">Services</h2>
                <nav aria-label="breadcrumb" class="d-flex justify-content-center">
                  <ol class="breadcrumb bg-transparent m-0 p-0">
                    <li class="breadcrumb-item">
                      <a href="index-3.html">Home</a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">Services</li>
                  </ol>
                </nav>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
    <!-- Inner Banner / END -->

    <!-- hiro_benner_Service -->
        <!-- hiro_benner_Service -->
    <div class="our_services py-100-70">
      <div class="container">
        <div class="section-title text-center mb-50">
          <h6 class="h5 font-weight-lighter">Our Services</h6>
          <h2 class="h1 mb-3">What We Do</h2>
          <div class="border-title"></div>
        </div>
        <div class="row">
          <!-- services_box -->
          <div class="col-md-6 col-sm-6 col-lg-4 col-xl-4 mb-30">
            <div class="services_box position-relative">
              <img src="images/service/01.jpg" alt="" class="mb-4 img-fluid">
              <h5 class="font-weight-bold h4">Digital Banking</h5>
              <p>With our digital banking services, we offer you the choice to access your account anytime, anywhere from your laptop or smartphone.</p>
            </div>
          </div>
          <!--End oF services_box -->
          <!-- services_box -->
          <div class="col-md-6 col-sm-6 col-lg-4 col-xl-4 mb-30">
            <div class="services_box position-relative">
              <img src="images/service/02.jpg" alt="" class="mb-4 img-fluid">
              <h5 class="font-weight-bold h4">Corporate Solutions</h5>
              <p>We are committed to the development of the real sectors of the economy. We offer a portfolio of corporate & commercial banking services.</p>
            </div>
          </div>
          <!--End oF services_box -->  <!-- services_box -->
          <div class="col-md-6 col-sm-6 col-lg-4 col-xl-4 mb-30">
            <div class="services_box position-relative">
              <img src="images/service/04.jpg" alt="" class="mb-4 img-fluid">
              <h5 class="font-weight-bold h4">Loans</h5>
              <p>With longer-tenure credit, flexible payment plan and lower equity, banking with us is a rewarding relationship that enables you to enjoy life.</p>
            </div>
          </div>
          <!--End oF services_box -->
          <!-- services_box -->
          <div class="col-md-6 col-sm-6 col-lg-4 col-xl-4 mb-30">
            <div class="services_box position-relative">
              <img src="images/service/03.jpg" alt="" class="mb-4 img-fluid">
              <h5 class="font-weight-bold h4">Personal Banking </h5>
              <p>We cater for your innermost needs by giving you an array of banking options that suit your personality.</p>
            </div>
          </div>
          <!--End oF services_box -->
        
          <!-- services_box -->
          <div class="col-md-6 col-sm-6 col-lg-4 col-xl-4 mb-30">
            <div class="services_box position-relative">
              <img src="images/service/05.jpg" alt="" class="mb-4 img-fluid">
              <h5 class="font-weight-bold h4">Money Transfers</h5>
              <p>With these services, you can securely send and receive funds quickly and conveniently to anyone across the world. </p>
            </div>
          </div>
          <!--End oF services_box -->
          <!-- services_box -->
          <div class="col-md-6 col-sm-6 col-lg-4 col-xl-4 mb-30">
            <div class="services_box position-relative">
              <img src="images/service/06.jpg" alt="" class="mb-4 img-fluid">
              <h5 class="font-weight-bold h4">Strategic Advisory & Research</h5>
              <p>Through the maintenance of a quality balance sheet, we will support infrastructural development across the continent and be the lead bank in Africa’s renaissance</p>
            </div>
          </div>
          <!--End oF services_box -->
        </div>
      </div>
    </div>
    <!-- End of hiro_benner_Service -->
    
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
                  <a href="index-3.html" class="logo-footer">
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
          


          
          <!-- Optional JavaScript -->
          <!-- jQuery first, then Popper.js, then Bootstrap JS -->
          <script src="js/jquery-3.3.1.slim.min.js"></script>
          <script src="js/popper.min.js"></script>
          <script src="assets/bootstrap/js/bootstrap.min.js"></script>
          <script src="assets/owlcarousel/owl.carousel.min.js"></script>
          <script src="assets/bsnav-master/dist/bsnav.min.js"></script>
          <script src="js/theme.js"></script>
        </body>
      

<!-- Mirrored from finnetcu.com/services.php by HTTrack Website Copier/3.x [XR&CO'2014], Fri, 20 Mar 2026 12:25:35 GMT -->
</html>