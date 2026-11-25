<?php
include 'inc/header.php';


?>
     
		<!--End Consulting Form-->
        <!-- Start breadcumb Area -->
        <div class="page-area">
            <div class="breadcumb-overlay"></div>
            <div class="container">
                <div class="row">
                    <div class="col-md-12 col-sm-12 col-xs-12">
                        <div class="breadcrumb text-center">
                            <div class="section-headline white-headline">
                                <h3></h3>
                            </div>
                            <ul class="breadcrumb-bg">
                                <li class="home-bread">Home</li>
                                <li>Password Reset</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- End breadcumb Area -->



        <!-- Start contact Area -->
        <div class="contact-page area-padding">
            <div class="container">
                <div class="row">
                    
                    <!-- End contact Form -->
                    <div class="col-md-7 col-sm-12 col-xs-12">
                    	 <section class="section-50 section-sm-top-75 section-sm-bottom-85 novi-background bg-cover">
        <div class="shell">
          <p></p>
          <div class="range range-xs-center">
            <div class="cell-xs-12 cell-sm-11 cell-md-10 cell-lg-8">
              <?php if (isset($_SESSION['msg'])) {
   echo $_SESSION['msg'];
   unset($_SESSION['msg']);
} ?>
              <h3>Password Recovery</h3>
              <!-- RD Mailform-->
         <form class=" text-left offset-top-15" action="process/reset.php" method="POST">
                <div class="range">
                  <div class="cell-xs-12 cell-md-8-9">
                    <div class="form-group">
                      <label class="form-label-outside" for="contact-name-1">Enter Email</label>
                      <input class="form-control"  type="email" name="email" required="" />
                    </div>
                </div>
                 
                </div>
<hr >

<?php  

if (isset($_SESSION['passworderror'])) {
  echo ' <div  style="text-align: right" >
        <label class="form-label-outside" for="contact-email-1">Forgot Password?  <a href="reset.php"> Click here</a> to Reset</label></div>';
} else{
  echo '<div  style="text-align: right" >
                <label class="form-label-outside" for="contact-email-1">Don\'t have an account <a href="register.php"> Click here</a> to Create one</label></div>';
}


 ?>


       

                
                <div class="offset-top-34">
                  <button class="btn btn-sm btn-curious-blue" name="submit" type="submit">SEND LINK</button>
                </div>
              </form>
            </div>
          </div>
        </div>
      </section>
                    </div>
                    <!-- End contact icon -->
                </div>
            </div>
        </div>
        <!-- End Contact Area -->
        <!--Start Footer Area-->
          <?php

include 'inc/footer.php';
        ?>