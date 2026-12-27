<?php
require_once __DIR__ . '/includes/checklists.php';
$message = flash();
$signup = $_SESSION['signup'] ?? null; // what they typed, when sign-up was refused
unset($_SESSION['signup']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign in | Safarny</title>
    <!-- font awesome icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css" integrity="sha512-KfkfwYDsLkIlwQp6LFnl8zNdLGxu9YAA1QvwINks4PhcElQSvqcyVLLD9aMhXd13uQjoXtEKNosOWaZqXgel0g==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <!-- css stylesheet -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" integrity="sha512-SnH5WK+bZxgPHs44uWIX+LLJAJ9/2PkPKZ5QiAj6Ta86w+fsb2TkcmfRyVX3pBnMFcV7oQPJkl9QevSCWr3W6A==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/lipis/flag-icons@7.0.0/css/flag-icons.min.css" />
    <link rel="stylesheet" href="css/signin-up.css">
</head>
<body>
    <!-- Navbar -->
    <header>
        <h1><img src="media/SAFARNY.png" alt="Logo" class="navbar-logo"></h1>
        <ul>
            <li><i class="fa fa-house"></i><a href="index.php">Home</a></li>
            <li><i class="fa fa-briefcase"></i><a href="Service.html">Services</a></li>
            <li><i class="fa fa-circle-info"></i><a href="About.html">About</a></li>
            <li><i class="fa-solid fa-address-book"></i><a class="helloBtn">Contact</a></li>
        </ul>
        <a href="signin-up.php"><button class="btn01" id="sign">User</button></a>
        <a href="admin/login.php"><button class="btn01" id="sign">Admin</button></a>
    </header>

<?php if ($message): ?>
    <p class="message" role="alert"><?= e($message) ?></p>
<?php endif ?>
<?php if (!empty($_SESSION['user_id'])): ?>
    <form action="logout.php" method="post" class="signed-in">
        <?= form_token() ?>

        <p>You're signed in as <?= e($_SESSION['username']) ?>.</p>
        <button>Sign Out</button>
    </form>
<?php if ($lists = saved_checklists()): ?>
    <div class="signed-in my-lists">
        <h2>Your checklists</h2>
        <ul>
<?php foreach ($lists as $slug => $list): ?>
            <li><a href="checklist.php?name=<?= e($slug) ?>"><?= e($list['name']) ?></a> <?= $list['ready'] ?> of <?= $list['total'] ?> ready</li>
<?php endforeach ?>
        </ul>
    </div>
<?php endif ?>
<?php else: ?>

    <!-- Sign in/Sign up Form -->
    <div class="container<?= $signup ? ' right-panel-active' : '' ?>" id="container">
        <div class="form-container sign-up-container">
            <form action="insertuser1.php" method="POST">
                <?= form_token() ?>

                <h1>Create Account</h1>
                <a href="google-login.php" class="google">
                    <svg viewBox="0 0 48 48" width="20" height="20" aria-hidden="true"><path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/><path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/><path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/><path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/></svg>
                    Continue with Google
                </a>
                <div class="social-container">
                    <a href="#" class="social"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" class="social"><i class="fab fa-linkedin-in"></i></a>
                </div>
                <span>or use your email for registration</span>
                <div class="infield">
                    <input type="text" name="name" placeholder="Name" value="<?= e($signup['name'] ?? '') ?>" required />
                    <label></label>
                </div>
                <div class="infield">
                    <input type="email" name="email" placeholder="Email" value="<?= e($signup['email'] ?? '') ?>" required />
                    <label></label>
                </div>
                <div class="infield">
                    <input type="date" name="dob" placeholder="Date Of Birth" value="<?= e($signup['dob'] ?? '') ?>" required />
                    <label></label>
                </div>
                <div class="infield">
                    <div class="gender-container">
                        Male <input type="radio" name="gender" value="0"<?= ($signup['gender'] ?? '') === '0' ? ' checked' : '' ?> required />
                        Female <input type="radio" name="gender" value="1"<?= ($signup['gender'] ?? '') === '1' ? ' checked' : '' ?> required />
                    </div>
                </div>
                <div class="infield">
                    <input type="text" name="city" placeholder="Address" value="<?= e($signup['city'] ?? '') ?>" required />
                    <label></label>
                </div>
                <div class="infield">
                    <input type="text" name="phone" placeholder="Phone" value="<?= e($signup['phone'] ?? '') ?>" required />
                    <label></label>
                </div>
                <div class="infield">
                    <input type="text" name="username" placeholder="Username" value="<?= e($signup['username'] ?? '') ?>" autocomplete="username" required />
                    <label></label>
                </div>
                <div class="infield">
                    <input type="password" name="password" placeholder="Password, 8 or more characters" minlength="8" autocomplete="new-password" required />
                    <label></label>
                </div>
                <div class="infield">
                    <input type="password" name="conpassword" placeholder="Confirm Password" autocomplete="new-password" required />
                    <label></label>
                </div>
                <div class="infield">
                    <input type="text" name="passport" placeholder="Passport" required />
                    <label></label>
                </div>
                <button>Sign Up</button>
            </form>
        </div>
        <div class="form-container sign-in-container">
            <form action="loginuser.php" method="POST">
                <?= form_token() ?>

                <h1>Sign in</h1>
                <a href="google-login.php" class="google">
                    <svg viewBox="0 0 48 48" width="20" height="20" aria-hidden="true"><path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/><path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/><path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/><path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/></svg>
                    Continue with Google
                </a>
                <div class="social-container">
                    <a href="#" class="social"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" class="social"><i class="fab fa-linkedin-in"></i></a>
                </div>
                <span>or use your account</span>
                <div class="infield">
                    <input type="text" placeholder="Username" name="username" required />
                    <label></label>
                </div>
                <div class="infield">
                    <input type="password" placeholder="Password" name="password" required />
                    <label></label>
                </div>
                <a href="#" class="forgot">Forgot your password?</a>
                <button>Sign In</button>
            </form>
        </div>
        <div class="overlay-container" id="overlayCon">
            <div class="overlay">
                <div class="overlay-panel overlay-left">
                    <h1>Welcome Back!</h1>
                    <p>To keep connected with us please login with your personal info</p>
                    <button>Sign In</button>
                </div>
                <div class="overlay-panel overlay-right">
                    <h1>Hello, Friend!</h1>
                    <p>Enter your personal details and start your journey with us</p>
                    <button>Sign Up</button>
                </div>
            </div>
            <button id="overlayBtn"></button>
        </div>
    </div>
<?php endif ?>
    <br>

    <!-- Footer -->
    <footer>
        <div class="f01">
            <div class="main">
                <div class="title">
                    <h1><img src="media/SAFARNYwi.png" alt="Logo" class="navbar-logo"></h1>
                    <p>Hustle Free Traveling Experience.</p>
                </div>
                <div class="social">
                    <a href="#"><i class="fa-brands fa-facebook"></i></a>
                    <a href="#"><i class="fa-brands fa-instagram"></i></a>
                    <a href="#"><i class="fa-brands fa-behance"></i></a>
                    <a href="#"><i class="fa-brands fa-twitter"></i></a>
                </div>
            </div>
            <div class="links">
                <section>
                    <h3>Project</h3>
                    <ul>
                        <li><a href="#">Vitrine</a></li>
                        <li><a href="#">Status</a></li>
                        <li><a href="#">License</a></li>
                    </ul>
                </section>
                <section>
                    <h3>Help</h3>
                    <ul>
                        <li><a href="#">Support</a></li>
                        <li><a href="#">Troubleshooting</a></li>
                    </ul>
                </section>
                <section>
                    <h3>Others</h3>
                    <ul>
                        <li><a href="#">Terms of services</a></li>
                        <li><a href="#">Privacy Policy</a></li>
                        <li><a href="#">License</a></li>
                    </ul>
                </section>
            </div>
        </div>
    </footer>

    <!-- JS code -->
    <script>
        const container = document.getElementById('container');
        const overlayCon = document.getElementById('overlayCon');
        const overlayBtn = document.getElementById('overlayBtn');

        overlayBtn?.addEventListener('click', () => {
            container.classList.toggle('right-panel-active');
            overlayBtn.classList.remove('btnScaled');
            window.requestAnimationFrame(() => {
                overlayBtn.classList.add('btnScaled');
            });
        });
    </script>
</body>
</html>