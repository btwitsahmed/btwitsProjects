<?php
// One page for every country: country.php?name=canada. The countries are listed in countries.json.
require_once __DIR__ . '/visa_requirements.php';
$countries = json_decode(file_get_contents(__DIR__ . '/countries.json'), true);
$slug = $_GET['name'] ?? '';
$country = is_string($slug) ? ($countries[$slug] ?? null) : null;
if ($country === null) {
    http_response_code(404);
}
$e = fn(string $text): string => htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
$title = $country['name'] ?? 'Country not found';
?>
<!DOCTYPE html>
<html lang="en">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= $e($title) ?> | Safarny</title>
        <link rel="stylesheet" href="css/style.css">

        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
            integrity="sha512-SnH5WK+bZxgPHs44uWIX+LLJAJ9/2PkPKZ5QiAj6Ta86w+fsb2TkcmfRyVX3pBnMFcV7oQPJkl9QevSCWr3W6A=="
            crossorigin="anonymous" referrerpolicy="no-referrer" />
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/lipis/flag-icons@7.0.0/css/flag-icons.min.css" />

        <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"
            integrity="sha512-v2CJ7UaYy4JwqLDIrZUI/4hqeoQieOmAZNXBeQyjo21dadnwR+8ZaIJVT8EE2iyI61OV8e6M8PP2/4hpQINQ/g=="
            crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    </head>

    <body>
        <div id="blur">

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
    
                <a href="signin-up.php"><button class="btn01" id="sign">User</button></a>
                <a href="admin/Admin_form_tryout.html"><button class="btn01" id="sign">Admin</button></a>            </header>

            <div class="countryInfo">
                <h1><?php if ($country): ?><span class="fi fi-<?= $e($country['flag']) ?>"></span> <?php endif ?><?= $e($title) ?></h1>
<?php if (!$country): ?>
                <p>We don't have this country. <a href="index.php#cntry">See all countries</a>.</p>
<?php else: ?>

                <section>
                    <div class="description">
                        <div class="experience">
                            <table>
<?php if (!empty($country['highlights'])): ?>
                                <tr>
                                    <th>Highlights</th>
                                    <td colspan="2">
                                        <ul>
<?php foreach ($country['highlights'] as $highlight): ?>
                                            <li><?= $e($highlight) ?></li>
<?php endforeach ?>
                                        </ul>
                                    </td>
                                </tr>
<?php endif ?>
                                <tr>
                                    <th>Visa requirements</th>
                                    <td colspan="2">
<?php if (!empty($country['note'])): ?>
                                        <p><?= $e($country['note']) ?></p>
<?php endif ?>
                                        <?php show_visa_requirements($country['source']) ?>

                                    </td>
                                </tr>
<?php if (isset($country['appointments'])): ?>
                                <tr>
                                    <th>Appointments</th>
                                    <td>
<?php foreach ($country['appointments'] as $appointment): ?>
                                        <p><?= $e($appointment) ?></p>
<?php endforeach ?>
<?php if (!$country['appointments']): ?>
                                        No available appointments
<?php endif ?>
                                    </td>
                                    <td>
<?php if (!empty($country['map'])): ?>
                                        <img src="media/<?= $e(rawurlencode($country['map'])) ?>" class="image" alt="QR code for the embassy's location">
<?php endif ?>
                                    </td>
                                </tr>
<?php endif ?>
                            </table>
                        </div>
                    </div>
<?php if (!empty($country['photos'])): ?>
                    <div class="placeImg">
                        <div class="slideshow-container">
<?php foreach ($country['photos'] as $photo): ?>
                            <div class="mySlides fade">
                                <img src="media/<?= $e(rawurlencode($photo)) ?>" style="width:100%" alt="">
                            </div>
<?php endforeach ?>
                        </div>
                    </div>
<?php endif ?>
                </section>
<?php endif ?>
            </div>

            <footer>
                <div class="f01">
                    <div class="main">
                        <div class="title">
                            <h1><img src="media/SAFARNYwi.png" alt="Logo" class="navbar-logo"></h1>
                            <p>Choose your favorite destination</p>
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
                                <li>
                                    <a href="#">Vitrine</a>
                                </li>
                                <li>
                                    <a href="#">Status</a>
                                </li>
                                <li>
                                    <a href="#">License</a>
                                </li>
                            </ul>
                        </section>
                        <section>
                            <h3>Help</h3>
                            <ul>
                                <li>
                                    <a href="#">Support</a>
                                </li>
                                <li>
                                    <a href="#">Troubleshooting</a>
                                </li>
                               
                            </ul>
                        </section>
                        <section>
                            <h3>Others</h3>
                            <ul>
                                <li>
                                    <a href="#">Terms of services</a>
                                </li>
                                <li>
                                    <a href="#">Privacy Policy</a>
                                </li>
                                <li>
                                    <a href="#">License</a>
                                </li>
                            </ul>
                        </section>
                    </div>
                </div>
            </footer>
        </div>


        <div class="hello" id="hello-form">
            <span class="close">&times;</span>
            <h3>Say Hello!</h3>
            <p>Send us a message!</p>
            <br>
            <form action="">
                <input type="text" placeholder="Name">
                <input type="email" placeholder="Email">
                <input type="text" placeholder="Subject">
                <textarea placeholder="Message"></textarea>
                <input type="submit" value="Send" class="bn632-hover bn25">
            </form>
        </div>

        <script src="script/script.js"></script>
    </body>

</html>