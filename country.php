<?php
// One page for every country: country.php?name=canada. The countries are listed in countries.json.
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/checklists.php';
require_once __DIR__ . '/visa_requirements.php';
$countries = json_decode(file_get_contents(__DIR__ . '/countries.json'), true);
$slug = $_GET['name'] ?? '';
$country = is_string($slug) ? ($countries[$slug] ?? null) : null;
if ($country === null) {
    http_response_code(404);
}
$title = $country['name'] ?? 'Country not found';
?>
<!DOCTYPE html>
<html lang="en">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= e($title) ?> | Safarny</title>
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

<?php require __DIR__ . '/includes/header.php' ?>

            <div class="countryInfo">
                <h1><?php if ($country): ?><span class="fi fi-<?= e($country['flag']) ?>"></span> <?php endif ?><?= e($title) ?></h1>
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
                                            <li><?= e($highlight) ?></li>
<?php endforeach ?>
                                        </ul>
                                    </td>
                                </tr>
<?php endif ?>
                                <tr>
                                    <th>Visa requirements</th>
                                    <td colspan="2">
<?php if (checklist_items($country['source'])): ?>
                                        <p><a class="open-checklist" href="checklist.php?name=<?= e($slug) ?>">Open the checklist</a></p>
<?php endif ?>
<?php if (!empty($country['note'])): ?>
                                        <p><?= e($country['note']) ?></p>
<?php endif ?>
                                        <?php show_visa_requirements($country['source']) ?>

                                    </td>
                                </tr>
<?php if (isset($country['appointments'])): ?>
                                <tr>
                                    <th>Appointments</th>
                                    <td>
<?php foreach ($country['appointments'] as $appointment): ?>
                                        <p><?= e($appointment) ?></p>
<?php endforeach ?>
<?php if (!$country['appointments']): ?>
                                        No available appointments
<?php endif ?>
                                    </td>
                                    <td>
<?php if (!empty($country['map'])): ?>
                                        <img src="media/<?= e(rawurlencode($country['map'])) ?>" class="image" alt="QR code for the embassy's location">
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
                                <img src="media/<?= e(rawurlencode($photo)) ?>" style="width:100%" alt="">
                            </div>
<?php endforeach ?>
                        </div>
                    </div>
<?php endif ?>
                </section>
<?php endif ?>
            </div>

<?php require __DIR__ . '/includes/footer.php' ?>

        <script src="script/script.js"></script>
    </body>

</html>