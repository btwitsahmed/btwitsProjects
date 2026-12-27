<?php /** The menu. Used by the pages that have moved to it, see FUTURE_PLANS.md. */ ?>
            <header>
                <h1><img src="media/SAFARNY.png" alt="Logo" class="navbar-logo"></h1>
    
                <ul>
                    <li>
                        <i class="fa fa-house"></i>
                        <a href="index.php">Home</a>
                    </li>
    
                    <li>
                        <i class="fa fa-briefcase"></i>
                        <a href="Service.html">Services</a>
                    </li>
    
                    <li>
                        <i class="fa fa-circle-info"></i>
                        <a href="About.html">About</a>
                    </li>
                    <li>
                        <i class="fa-solid fa-address-book"></i>
                        <a class="helloBtn">Contact</a>
                    </li>
                </ul>
    
                <a href="signin-up.php"><button class="btn01" id="sign"><?= e($_SESSION['username'] ?? 'User') ?></button></a>
                <a href="admin/login.php"><button class="btn01" id="sign">Admin</button></a>
            </header>
