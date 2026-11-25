<?php 
session_start();

/* 🔐 LOGIN CHECK */
if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

/* 🔌 DATABASE CONNECTION */
include("inc/conn.php"); 

/* 📦 GET WEBSITE SETTINGS (clean version) */
$sql = "SELECT * FROM website LIMIT 1";
$result = mysqli_query($conn, $sql);

$settings = [];

if($result && mysqli_num_rows($result) > 0){
    $settings = mysqli_fetch_assoc($result);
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
                <li class="list-inline-item"> <a href="<?php echo $settings['email'] ?? ''; ?>"><i class="mdi mdi-email"></i> <?php echo $settings['email'] ?? ''; ?></a>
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
 <a href="#" onclick="window.open('https://www.sitelock.com/verify.php?site=briinks-us.com','SiteLock','width=600,height=600,left=160,top=170');" ><img class="img-fluid" alt="SiteLock" title="SiteLock" src="https://shield.sitelock.com/shield/briinks-us.com" /></a>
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

   
   





<style>
:root{
    --primary-blue:#1f4e79;
    --light-bg:#f4f6f9;
    --accent-red:#d9534f;
    --accent-green:#1abc9c;
}

body{
    background:var(--light-bg);
    font-family:'Segoe UI',sans-serif;
}

.wrapper{
    max-width:900px;
    margin:50px auto;
    padding:0 15px;
}

.card-custom{
    border:none;
    border-radius:12px;
    box-shadow:0 10px 30px rgba(0,0,0,0.08);
    overflow:hidden;
    background:#fff;
}

.form-header{
    background:var(--primary-blue);
    color:#fff;
    padding:20px 30px;
}

.form-header h4{
    margin:0;
    font-weight:700;
}

.notice{
    background:#fff3cd;
    border-left:4px solid #ffc107;
    padding:15px;
    border-radius:6px;
    font-size:14px;
    margin-bottom:20px;
}

/* GRID REPLACEMENT (Bootstrap removed) */
.form-grid{
    display:flex;
    flex-wrap:wrap;
    gap:15px;
}

.form-group{
    flex:1 1 calc(50% - 15px);
    min-width:250px;
}

.form-group.full{
    flex:1 1 100%;
}

label{
    display:block;
    margin-bottom:6px;
    font-weight:600;
}

input, select, textarea{
    width:100%;
    height:48px;
    border-radius:8px;
    border:1px solid #ccc;
    padding:10px;
    font-size:14px;
    outline:none;
}

textarea{
    height:100px;
    resize:vertical;
}

.section-title{
    color:var(--accent-red);
    font-weight:700;
    margin-top:25px;
    margin-bottom:10px;
}

.submit-btn{
    background:var(--accent-red);
    border:none;
    height:52px;
    font-size:16px;
    font-weight:600;
    border-radius:8px;
    color:#fff;
    width:100%;
    cursor:pointer;
}

.submit-btn:hover{
    background:#c9302c;
}

hr{
    margin:25px 0;
}
</style>

<div class="wrapper">

<div class="card-custom">

    <div class="form-header">
        <h4>Complete Your Account Setup</h4>
    </div>

    <div style="padding:20px;">

        <div class="notice">
            <strong>Action Required:</strong><br>
            To activate your account, please complete your identity verification below.
        </div>

        <form action="process/complete_registration_process.php" method="POST" enctype="multipart/form-data">

        <!-- PERSONAL INFO -->
        <div class="form-grid">

            <div class="form-group">
                <label>Gender</label>
                <select name="gender" required>
                    <option value="">Select Gender</option>
                    <option>Male</option>
                    <option>Female</option>
                </select>
            </div>

            <div class="form-group">
                <label>Date of Birth</label>
                <input type="date" name="dob" required>
            </div>

            <div class="form-group">
                <label>Marital Status</label>
                <select name="marital_status">
                    <option value="Single">Single</option>
                    <option value="Married">Married</option>
                    <option value="Divorced">Divorced</option>
                    <option value="Widowed">Widowed</option>
                    <option value="Separated">Separated</option>
                    <option value="Domestic Partnership">Domestic Partnership</option>
        
                </select>
            </div>

            <div class="form-group">
                <label>Phone Number</label>
                <input type="text" name="phone" required>
            </div>

            <div class="form-group full">
                <label>Residential Address</label>
                <textarea name="address" required></textarea>
            </div>

            <div class="form-group">
                <label>City</label>
                <input type="text" name="city" required>
            </div>

            <div class="form-group">
                <label>State</label>
                <input type="text" name="state" required>
            </div>

            <div class="form-group">
                <label>Postal Code</label>
                <input type="text" name="postal_code" required>
            </div>

            <div class="form-group">
                <label>Country</label>
                <select name="country" required>
                    <option value="">Select Country</option>
                    <option value="Afghanistan">Afghanistan</option>
    <option value="Albania">Albania</option>
    <option value="Algeria">Algeria</option>
    <option value="American Samoa">American Samoa</option>
    <option value="Andorra">Andorra</option>
    <option value="Angola">Angola</option>
    <option value="Anguilla">Anguilla</option>
    <option value="Antartica">Antarctica</option>
    <option value="Antigua and Barbuda">Antigua and Barbuda</option>
    <option value="Argentina">Argentina</option>
    <option value="Armenia">Armenia</option>
    <option value="Aruba">Aruba</option>
    <option value="Australia">Australia</option>
    <option value="Austria">Austria</option>
    <option value="Azerbaijan">Azerbaijan</option>
    <option value="Bahamas">Bahamas</option>
    <option value="Bahrain">Bahrain</option>
    <option value="Bangladesh">Bangladesh</option>
    <option value="Barbados">Barbados</option>
    <option value="Belarus">Belarus</option>
    <option value="Belgium">Belgium</option>
    <option value="Belize">Belize</option>
    <option value="Benin">Benin</option>
    <option value="Bermuda">Bermuda</option>
    <option value="Bhutan">Bhutan</option>
    <option value="Bolivia">Bolivia</option>
    <option value="Bosnia and Herzegowina">Bosnia and Herzegowina</option>
    <option value="Botswana">Botswana</option>
    <option value="Bouvet Island">Bouvet Island</option>
    <option value="Brazil">Brazil</option>
    <option value="British Indian Ocean Territory">British Indian Ocean Territory</option>
    <option value="Brunei Darussalam">Brunei Darussalam</option>
    <option value="Bulgaria">Bulgaria</option>
    <option value="Burkina Faso">Burkina Faso</option>
    <option value="Burundi">Burundi</option>
    <option value="Cambodia">Cambodia</option>
    <option value="Cameroon">Cameroon</option>
    <option value="Canada">Canada</option>
    <option value="Cape Verde">Cape Verde</option>
    <option value="Cayman Islands">Cayman Islands</option>
    <option value="Central African Republic">Central African Republic</option>
    <option value="Chad">Chad</option>
    <option value="Chile">Chile</option>
    <option value="China">China</option>
    <option value="Christmas Island">Christmas Island</option>
    <option value="Cocos Islands">Cocos (Keeling) Islands</option>
    <option value="Colombia">Colombia</option>
    <option value="Comoros">Comoros</option>
    <option value="Congo">Congo</option>
    <option value="Congo">Congo, the Democratic Republic of the</option>
    <option value="Cook Islands">Cook Islands</option>
    <option value="Costa Rica">Costa Rica</option>
    <option value="Cota D'Ivoire">Cote d'Ivoire</option>
    <option value="Croatia">Croatia (Hrvatska)</option>
    <option value="Cuba">Cuba</option>
    <option value="Cyprus">Cyprus</option>
    <option value="Czech Republic">Czech Republic</option>
    <option value="Denmark">Denmark</option>
    <option value="Djibouti">Djibouti</option>
    <option value="Dominica">Dominica</option>
    <option value="Dominican Republic">Dominican Republic</option>
    <option value="East Timor">East Timor</option>
    <option value="Ecuador">Ecuador</option>
    <option value="Egypt">Egypt</option>
    <option value="El Salvador">El Salvador</option>
    <option value="Equatorial Guinea">Equatorial Guinea</option>
    <option value="Eritrea">Eritrea</option>
    <option value="Estonia">Estonia</option>
    <option value="Ethiopia">Ethiopia</option>
    <option value="Falkland Islands">Falkland Islands (Malvinas)</option>
    <option value="Faroe Islands">Faroe Islands</option>
    <option value="Fiji">Fiji</option>
    <option value="Finland">Finland</option>
    <option value="France">France</option>
    <option value="France Metropolitan">France, Metropolitan</option>
    <option value="French Guiana">French Guiana</option>
    <option value="French Polynesia">French Polynesia</option>
    <option value="French Southern Territories">French Southern Territories</option>
    <option value="Gabon">Gabon</option>
    <option value="Gambia">Gambia</option>
    <option value="Georgia">Georgia</option>
    <option value="Germany">Germany</option>
    <option value="Ghana">Ghana</option>
    <option value="Gibraltar">Gibraltar</option>
    <option value="Greece">Greece</option>
    <option value="Greenland">Greenland</option>
    <option value="Grenada">Grenada</option>
    <option value="Guadeloupe">Guadeloupe</option>
    <option value="Guam">Guam</option>
    <option value="Guatemala">Guatemala</option>
    <option value="Guinea">Guinea</option>
    <option value="Guinea-Bissau">Guinea-Bissau</option>
    <option value="Guyana">Guyana</option>
    <option value="Haiti">Haiti</option>
    <option value="Heard and McDonald Islands">Heard and Mc Donald Islands</option>
    <option value="Holy See">Holy See (Vatican City State)</option>
    <option value="Honduras">Honduras</option>
    <option value="Hong Kong">Hong Kong</option>
    <option value="Hungary">Hungary</option>
    <option value="Iceland">Iceland</option>
    <option value="India">India</option>
    <option value="Indonesia">Indonesia</option>
    <option value="Iran">Iran (Islamic Republic of)</option>
    <option value="Iraq">Iraq</option>
    <option value="Ireland">Ireland</option>
    <option value="Israel">Israel</option>
    <option value="Italy">Italy</option>
    <option value="Jamaica">Jamaica</option>
    <option value="Japan">Japan</option>
    <option value="Jordan">Jordan</option>
    <option value="Kazakhstan">Kazakhstan</option>
    <option value="Kenya">Kenya</option>
    <option value="Kiribati">Kiribati</option>
    <option value="Democratic People's Republic of Korea">Korea, Democratic People's Republic of</option>
    <option value="Korea">Korea, Republic of</option>
    <option value="Kuwait">Kuwait</option>
    <option value="Kyrgyzstan">Kyrgyzstan</option>
    <option value="Lao">Lao People's Democratic Republic</option>
    <option value="Latvia">Latvia</option>
    <option value="Lebanon">Lebanon</option>
    <option value="Lesotho">Lesotho</option>
    <option value="Liberia">Liberia</option>
    <option value="Libyan Arab Jamahiriya">Libyan Arab Jamahiriya</option>
    <option value="Liechtenstein">Liechtenstein</option>
    <option value="Lithuania">Lithuania</option>
    <option value="Luxembourg">Luxembourg</option>
    <option value="Macau">Macau</option>
    <option value="Macedonia">Macedonia, The Former Yugoslav Republic of</option>
    <option value="Madagascar">Madagascar</option>
    <option value="Malawi">Malawi</option>
    <option value="Malaysia">Malaysia</option>
    <option value="Maldives">Maldives</option>
    <option value="Mali">Mali</option>
    <option value="Malta">Malta</option>
    <option value="Marshall Islands">Marshall Islands</option>
    <option value="Martinique">Martinique</option>
    <option value="Mauritania">Mauritania</option>
    <option value="Mauritius">Mauritius</option>
    <option value="Mayotte">Mayotte</option>
    <option value="Mexico">Mexico</option>
    <option value="Micronesia">Micronesia, Federated States of</option>
    <option value="Moldova">Moldova, Republic of</option>
    <option value="Monaco">Monaco</option>
    <option value="Mongolia">Mongolia</option>
    <option value="Montserrat">Montserrat</option>
    <option value="Morocco">Morocco</option>
    <option value="Mozambique">Mozambique</option>
    <option value="Myanmar">Myanmar</option>
    <option value="Namibia">Namibia</option>
    <option value="Nauru">Nauru</option>
    <option value="Nepal">Nepal</option>
    <option value="Netherlands">Netherlands</option>
    <option value="Netherlands Antilles">Netherlands Antilles</option>
    <option value="New Caledonia">New Caledonia</option>
    <option value="New Zealand">New Zealand</option>
    <option value="Nicaragua">Nicaragua</option>
    <option value="Niger">Niger</option>
    <option value="Nigeria">Nigeria</option>
    <option value="Niue">Niue</option>
    <option value="Norfolk Island">Norfolk Island</option>
    <option value="Northern Mariana Islands">Northern Mariana Islands</option>
    <option value="Norway">Norway</option>
    <option value="Oman">Oman</option>
    <option value="Pakistan">Pakistan</option>
    <option value="Palau">Palau</option>
    <option value="Panama">Panama</option>
    <option value="Papua New Guinea">Papua New Guinea</option>
    <option value="Paraguay">Paraguay</option>
    <option value="Peru">Peru</option>
    <option value="Philippines">Philippines</option>
    <option value="Pitcairn">Pitcairn</option>
    <option value="Poland">Poland</option>
    <option value="Portugal">Portugal</option>
    <option value="Puerto Rico">Puerto Rico</option>
    <option value="Qatar">Qatar</option>
    <option value="Reunion">Reunion</option>
    <option value="Romania">Romania</option>
    <option value="Russia">Russian Federation</option>
    <option value="Rwanda">Rwanda</option>
    <option value="Saint Kitts and Nevis">Saint Kitts and Nevis</option> 
    <option value="Saint LUCIA">Saint LUCIA</option>
    <option value="Saint Vincent">Saint Vincent and the Grenadines</option>
    <option value="Samoa">Samoa</option>
    <option value="San Marino">San Marino</option>
    <option value="Sao Tome and Principe">Sao Tome and Principe</option> 
    <option value="Saudi Arabia">Saudi Arabia</option>
    <option value="Senegal">Senegal</option>
    <option value="Seychelles">Seychelles</option>
    <option value="Sierra">Sierra Leone</option>
    <option value="Singapore">Singapore</option>
    <option value="Slovakia">Slovakia (Slovak Republic)</option>
    <option value="Slovenia">Slovenia</option>
    <option value="Solomon Islands">Solomon Islands</option>
    <option value="Somalia">Somalia</option>
    <option value="South Africa">South Africa</option>
    <option value="South Georgia">South Georgia and the South Sandwich Islands</option>
    <option value="Span">Spain</option>
    <option value="SriLanka">Sri Lanka</option>
    <option value="St. Helena">St. Helena</option>
    <option value="St. Pierre and Miguelon">St. Pierre and Miquelon</option>
    <option value="Sudan">Sudan</option>
    <option value="Suriname">Suriname</option>
    <option value="Svalbard">Svalbard and Jan Mayen Islands</option>
    <option value="Swaziland">Swaziland</option>
    <option value="Sweden">Sweden</option>
    <option value="Switzerland">Switzerland</option>
    <option value="Syria">Syrian Arab Republic</option>
    <option value="Taiwan">Taiwan, Province of China</option>
    <option value="Tajikistan">Tajikistan</option>
    <option value="Tanzania">Tanzania, United Republic of</option>
    <option value="Thailand">Thailand</option>
    <option value="Togo">Togo</option>
    <option value="Tokelau">Tokelau</option>
    <option value="Tonga">Tonga</option>
    <option value="Trinidad and Tobago">Trinidad and Tobago</option>
    <option value="Tunisia">Tunisia</option>
    <option value="Turkey">Turkey</option>
    <option value="Turkmenistan">Turkmenistan</option>
    <option value="Turks and Caicos">Turks and Caicos Islands</option>
    <option value="Tuvalu">Tuvalu</option>
    <option value="Uganda">Uganda</option>
    <option value="Ukraine">Ukraine</option>
    <option value="United Arab Emirates">United Arab Emirates</option>
    <option value="United Kingdom">United Kingdom</option>
    <option value="United States" selected>United States</option>
    <option value="United States Minor Outlying Islands">United States Minor Outlying Islands</option>
    <option value="Uruguay">Uruguay</option>
    <option value="Uzbekistan">Uzbekistan</option>
    <option value="Vanuatu">Vanuatu</option>
    <option value="Venezuela">Venezuela</option>
    <option value="Vietnam">Viet Nam</option>
    <option value="Virgin Islands (British)">Virgin Islands (British)</option>
    <option value="Virgin Islands (U.S)">Virgin Islands (U.S.)</option>
    <option value="Wallis and Futana Islands">Wallis and Futuna Islands</option>
    <option value="Western Sahara">Western Sahara</option>
    <option value="Yemen">Yemen</option>
    <option value="Yugoslavia">Yugoslavia</option>
    <option value="Zambia">Zambia</option>
    <option value="Zimbabwe">Zimbabwe</option>
                </select>
            </div>

            <div class="form-group">
                <label>Preferred Currency</label>
                <select name="currency" required>
                    <option>US Dollar - USD</option>
<option>Euro - EUR</option>
<option>British Pound - GBP</option>
<option>Nigerian Naira - NGN</option>
<option>Canadian Dollar - CAD</option>
<option>Australian Dollar - AUD</option>
                </select>
            </div>

        </div>

        <hr>

        <!-- ID SECTION -->
        <h5 class="section-title">Identity Verification</h5>

        <div class="form-grid">

            <div class="form-group">
                <label>ID Type</label>
                <select name="id_type" required>
                    <option value="">Select ID Type</option>
                    <option>International Passport</option>
                    <option>Driver License</option>
                    <option>National ID Card</option>
                </select>
            </div>

            <div class="form-group">
                <label>Upload ID Document</label>
                <input type="file" name="id_card" required>
            </div>

            <div class="form-group">
                <label>Passport Photo</label>
                <input type="file" name="passport_photo" required>
            </div>

        </div>

        <div style="margin-top:25px;">
            <button type="submit" name="submit_kyc" class="submit-btn">
                Complete Verification & Continue
            </button>
        </div>

        </form>

    </div>

</div>

</div><br><br>



 
    
    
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
        </body>
      

<!-- Mirrored from finnetcu.com/login.php by HTTrack Website Copier/3.x [XR&CO'2014], Fri, 20 Mar 2026 12:25:43 GMT -->
</html>