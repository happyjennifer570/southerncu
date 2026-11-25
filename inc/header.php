<!-- BANK HEADER -->

<style>

/* HEADER */
.bank-header{
    background:#1f4e79;
    padding:15px 0;
    color:#fff;
}

.header-wrapper{
    display:flex;
    align-items:center;
    justify-content:space-between;
}

.logo{
    display:flex;
    align-items:center;
    gap:10px;
    font-weight:700;
    font-size:18px;
}

.logo img{
    height:35px;
}

.nav-links a{
    color:#fff;
    text-decoration:none;
    margin:0 15px;
    font-weight:500;
}

.nav-links a:hover{
    text-decoration:underline;
}

.header-login-btn{
    background:#d9534f;
    padding:8px 18px;
    border-radius:6px;
    color:#fff;
    text-decoration:none;
    font-weight:600;
}

.header-login-btn:hover{
    background:#c9302c;
}

/* MOBILE */
.menu-toggle{
    display:none;
    background:none;
    border:none;
    color:#fff;
    font-size:28px;
    cursor:pointer;
}

@media(max-width:768px){
    .nav-links{
        display:none;
        flex-direction:column;
        background:#1f4e79;
        position:absolute;
        top:70px;
        left:0;
        width:100%;
        padding:15px 0;
        text-align:center;
    }
    .nav-links a{
        display:block;
        margin:10px 0;
    }
    .nav-links.active{
        display:flex;
    }

    .menu-toggle{
        display:block;
    }
}

</style>

<header class="bank-header">

<div class="container">

<div class="header-wrapper">

    <!-- LOGO -->
    <div class="logo">
        <img src="logo.png" alt="Brinks Bank Logo">
        <span>Brinks Bank</span>
    </div>

    <!-- MOBILE MENU BUTTON -->
    <button class="menu-toggle" id="menuToggle">
        <i class="bi bi-list"></i>
    </button>

    <!-- NAVIGATION -->
    <nav class="nav-links" id="navMenu">
        <a href="#">Home</a>
        <a href="#">Accounts</a>
        <a href="#">Transfers</a>
        <a href="#">Security</a>
        <a href="#">Support</a>
    </nav>

    <!-- LOGIN BUTTON -->
    <div class="auth-btn">
        <a href="login.php" class="header-login-btn">Online Banking</a>
    </div>

</div>

</div>

</header>

<script>
    // Mobile menu toggle
    const menuToggle = document.getElementById("menuToggle");
    const navMenu = document.getElementById("navMenu");

    menuToggle.addEventListener("click", function(){
        navMenu.classList.toggle("active");
    });
</script>