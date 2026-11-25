<?php
include("inc/conn.php"); 
$settings = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM website LIMIT 1"));
?>




<!doctype html>
<html lang="en">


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
                <li class="list-inline-item"> <a href="<?php echo $settings['email'] ?? ''; ?>"><i class="mdi mdi-email"></i> <?php echo $settings['email'] ?? ''; ?></a>
                </li>
                <li class="list-inline-item"> <a href="tel:<?php echo $settings['phone']; ?>"><i class="mdi mdi-phone"></i> <?php echo $settings['phone']; ?></a>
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



    <!-- Inner Banner -->
    <section class="bg-dark bg-img position-relative inner-banner py-5" style="background-image: url(images/about_us-bg-01.jpg);">
      <div class="bg_overlay bg-dark"></div>
      <div class="container">
        <div class="inner-banner-wrap d-table w-100">
          <div class="inner-banner-content d-table-cell align-middle w-100 text-center text-white">
            <div class="row">
              <div class="col-12">
                <h2 class="h1 mb-2">About Us</h2>
                <nav aria-label="breadcrumb" class="d-flex justify-content-center">
                  <ol class="breadcrumb bg-transparent m-0 p-0">
                    <li class="breadcrumb-item">
                      <a href="index.php">Home</a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">About Us</li>
                  </ol>
                </nav>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
    <!-- Inner Banner / END -->

    <!-- block_section -->
    <section class="block_section py-100-70">
      <div class="container ">
        <div class="slider_block">
          <div class="item">
            <div class="row align-items-center">
              <div class="col-md-12 mb-md-5 mb-lg-0 col-lg-6 mb-30">
            <div class="block_con col-12 pr-lg-5  ml-auto">
              
              <h3 class="font-weight-bold h2 mb-3 text-primary">Strenght & Ratings</h3>
              <ul class="mb-3 p-0 list-unstyled list-square d-flex flex-wrap">
                <li class="col-12 col-md-12">We have created a corporate culture founded upon strong organisational values and performance-driven operating standards. </li>
              </ul>
              <h3 class="font-weight-bold h2 mb-3 text-primary">Our Services</h3>
              <ul class="mb-3 p-0 list-unstyled list-square d-flex flex-wrap">
                <li class="col-12 col-md-12">We offer the following services and solutions: Trade & Treasury Products, Digital Banking, Corporate Solutions, amongst many others.</li>
              </ul>
            </div>
          </div>


          <div class="col-md-12 mb-md-5 mb-lg-0 col-lg-6">
            <div class="block_img">
              <img src="images/about-us.jpg" alt="" class="img-fluid w-100">
            </div>
          </div>

          
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
    <!-- block_section -->

    <!-- block_section -->
    <section class="block_section our_exp_and_mission_section bg-light-dark">
      <div class="container-fluid p-0">
        <div class="row align-items-center no-gutters">
          <div class="col-md-12 mb-md-5 mb-lg-0 col-lg-6 mb-30">
            <div class="block_con col-12 pr-lg-5  ml-auto">
              
              <h3 class="font-weight-bold h2 mb-3 text-primary">Our mission</h3>
              <ul class="mb-3 p-0 list-unstyled list-square d-flex flex-wrap">
                <li class="col-12 col-md-12">To be a role model in the financial business by creating superior value for all our stakeholders, abiding by the utmost professional and ethical standards, and by building an enduring institution.</li>
              </ul>
              <h3 class="font-weight-bold h2 mb-3 text-primary">Our Vision</h3>
              <ul class="mb-3 p-0 list-unstyled list-square d-flex flex-wrap">
                <li class="col-12 col-md-12">To be the undisputed leading and dominant financial services institution in the world</li>
              </ul>
            </div>
          </div>


              <div class="col-md-12  col-lg-6 pl-lg-5 mb-30">
                <div class="block_con">
                  <h3 class="font-weight-bold h2 mb-4">We Provide The Solutions To <br>
                  Grow Your Business</h3>
                  <p class="mb-4 text-light"> For more than seven decades, we have been providing superior financial services to small businesses, corporations, governments, institutions and individuals globally</p>
                     <p class="mb-4 text-light"> 
                  </p>
                  



          
        </div>
      </div>
    </section>
    <!-- block_section -->

    
    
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
                    </i> <?php echo $settings['email'] ?? ''; ?>                  </div>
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
        </body>
      


</html>