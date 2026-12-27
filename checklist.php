<?php
/** The documents for one country, to tick off: checklist.php?name=france */
require_once __DIR__ . '/includes/checklists.php';

$slug = is_string($_GET['name'] ?? null) ? $_GET['name'] : '';
$country = countries()[$slug] ?? null;
$all = $country ? checklist_items($country['source']) : [];
if (!$all) {
    http_response_code(404);
    exit('We have no checklist for this country yet.');
}
$questions = questions_for($all);
$state = checklist_state($slug);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_own_form();
    $shown = array_column(items_for($all, $state['answers']), 'id'); // what their page showed
    $answers = [];
    foreach ($questions as $name => $question) {
        if (isset($question['options'][posted($name)])) {
            $answers[$name] = posted($name);
        }
    }
    $sent = is_array($_POST['ticked'] ?? null) ? $_POST['ticked'] : [];
    // Items hidden by an answer keep their tick, so changing the answer back loses nothing.
    $ticked = [...array_diff($state['ticked'], $shown), ...array_intersect($shown, $sent)];
    save_checklist($slug, ['answers' => $answers, 'ticked' => array_values($ticked)]);
    if (isset($_POST['quiet'])) { // sent by script/checklist.js, which stays on the page
        http_response_code(204);
        exit;
    }
    redirect('checklist.php?name=' . urlencode($slug));
}

$signed_in = my_account_id() !== null;
if (!$signed_in) {
    $_SESSION['next'] = 'checklist.php?name=' . urlencode($slug); // come back here after signing in
}
$items = items_for($all, $state['answers']);
$changes = checklist_changes($country['source']);
$ready = count(array_intersect(array_column($items, 'id'), $state['ticked']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($country['name']) ?> visa checklist | Safarny</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/checklist.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
        integrity="sha512-SnH5WK+bZxgPHs44uWIX+LLJAJ9/2PkPKZ5QiAj6Ta86w+fsb2TkcmfRyVX3pBnMFcV7oQPJkl9QevSCWr3W6A=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"
        integrity="sha512-v2CJ7UaYy4JwqLDIrZUI/4hqeoQieOmAZNXBeQyjo21dadnwR+8ZaIJVT8EE2iyI61OV8e6M8PP2/4hpQINQ/g=="
        crossorigin="anonymous" referrerpolicy="no-referrer"></script>
</head>
<body>
        <div id="blur">

<?php require __DIR__ . '/includes/header.php' ?>

            <main class="checklist">
                <a href="country.php?name=<?= e($slug) ?>" class="back">Back to <?= e($country['name']) ?></a>
                <h1><?= e($country['name']) ?> tourist visa checklist</h1>
<?php if ($changes['changed']): ?>
                <p class="warning" role="alert">The official list has changed since we wrote this checklist. Compare it with the <a href="<?= e($changes['url']) ?>" target="_blank" rel="noopener">official page</a>.</p>
<?php endif ?>

                <form method="post" id="checklist">
                    <?= form_token() ?>

                    <div class="questions">
<?php foreach ($questions as $name => $question): ?>
                        <label><?= e($question['text']) ?>
                            <select name="<?= e($name) ?>">
                                <option value="">Choose</option>
<?php foreach ($question['options'] as $value => $label): ?>
                                <option value="<?= e($value) ?>"<?= ($state['answers'][$name] ?? '') === $value ? ' selected' : '' ?>><?= e($label) ?></option>
<?php endforeach ?>
                            </select>
                        </label>
<?php endforeach ?>
                    </div>
                    <p class="progress"><strong><span id="ready"><?= $ready ?></span> of <?= count($items) ?> ready</strong> <span id="saved" role="status"></span></p>
                    <p class="hint">Tick what you have, or what does not apply to you.</p>
                    <ul class="items">
<?php foreach ($items as $item): ?>
                        <li>
                            <label>
                                <input type="checkbox" name="ticked[]" value="<?= e($item['id']) ?>"<?= in_array($item['id'], $state['ticked'], true) ? ' checked' : '' ?>>
                                <span>
                                    <span class="name"><?= e($item['text']) ?></span>
<?php if (!empty($item['optional'])): ?>
                                    <span class="tag">Recommended</span>
<?php endif ?>
<?php foreach (array_diff_key($item['if'] ?? [], $state['answers']) as $question => $wanted): ?>
                                    <span class="only"><?= e($questions[$question]['tags'][implode(',', $wanted)]) ?></span>
<?php endforeach ?>
<?php if (isset($item['only'])): ?>
                                    <span class="only">Only if <?= e($item['only']) ?></span>
<?php endif ?>
<?php if (isset($item['detail'])): ?>
                                    <span class="detail"><?= e($item['detail']) ?></span>
<?php endif ?>
<?php if (in_array($item['id'], $changes['items'], true)): ?>
                                    <span class="lost">The official text for this one has changed.</span>
<?php endif ?>
                                </span>
                            </label>
                        </li>
<?php endforeach ?>
                    </ul>
                    <button type="submit" class="save">Save</button>
                </form>

<?php if (!$signed_in): ?>
                <p class="keep"><a href="signin-up.php">Sign in</a> to keep this list. Otherwise it is gone when you close the browser.</p>
<?php endif ?>
                <button type="button" class="print" onclick="print()">Print</button>
                <p class="source">
                    A shorter version, in our own words, of the <a href="<?= e($changes['url']) ?>" target="_blank" rel="noopener">official list</a><?= $changes['checked'] ? ' we copied on ' . $changes['checked']->format('j F Y') : '' ?>.
                    The embassy decides and can ask for more, so <a href="country.php?name=<?= e($slug) ?>">read the full text</a> before you apply.
<?php if ($link = array_column($all, 'link')[0] ?? null): ?>
                    Passport, form, photo and insurance come from the <a href="<?= e($link) ?>" target="_blank" rel="noopener">EU's rules for every applicant</a>.
<?php endif ?>
                </p>
            </main>

<?php require __DIR__ . '/includes/footer.php' ?>

        <script src="script/script.js"></script>
        <script src="script/checklist.js"></script>
</body>
</html>
