<?php
/** First time with Google: create an account, or connect Google to one that exists. */
require_once __DIR__ . '/includes/google.php';

$google = $_SESSION['google'] ?? null;
if (!$google || $google['until'] < time()) {
    unset($_SESSION['google']);
    flash('That Google sign-in has expired. Try again.');
    redirect('signin-up.php');
}

/** Remembers that this Google account belongs to this customer. */
function connect(int $account_id, string $google_id): void
{
    query("INSERT INTO social_login (provider, provider_id, account_id) VALUES ('google', ?, ?)", [$google_id, $account_id]);
}

$username = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_own_form();
    $username = posted('username');

    if (posted('action') === 'connect') {
        // The same email is not proof enough, because sign-up never checked emails. The password is.
        $account = check_login('account');
        if ($account) {
            try {
                connect((int) $account['account_id'], $google['id']);
                sign_in((int) $account['user_id'], $account['username']);
            } catch (mysqli_sql_exception $error) {
                if ($error->getCode() !== 1062) {
                    throw $error;
                }
                flash('That account is already connected to a Google account.');
            }
        }
    } elseif ($username === '' || mb_strlen($username) > 255) {
        flash('Choose a username.');
    } else {
        db()->begin_transaction();
        try {
            query(
                "INSERT INTO user (name, user_mail, user_gender, user_dob, user_address, user_phone) VALUES (?, ?, NULL, '', '', '')",
                [$google['name'], $google['email']]
            );
            $user_id = db()->insert_id;
            // An empty password matches nothing, so this account only opens through Google.
            query("INSERT INTO account (user_id, username, password) VALUES (?, ?, '')", [$user_id, $username]);
            connect(db()->insert_id, $google['id']);
            db()->commit();
            sign_in($user_id, $username);
        } catch (mysqli_sql_exception $error) {
            db()->rollback();
            if ($error->getCode() !== 1062) {
                throw $error;
            }
            flash('That username is taken. Choose another.');
        }
    }
}
$message = flash();
$connecting = posted('action') === 'connect';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Finish signing in | Safarny</title>
    <link rel="stylesheet" href="css/Payment.css">
</head>
<body>
    <div class="container">
        <div class="box">
            <a href="signin-up.php" class="back">Back to sign in</a>
            <h1>Choose a username</h1>
            <p>Google says you are <?= e($google['email']) ?>.</p>
<?php if ($message): ?>
            <p class="problem" role="alert"><?= e($message) ?></p>
<?php endif ?>
            <form method="post">
                <?= form_token() ?>

                <label>Username<input type="text" name="username" value="<?= e($connecting ? '' : $username) ?>" maxlength="255" autocomplete="username" required></label>
                <button type="submit" class="btn">Create account</button>
            </form>
            <details<?= $connecting ? ' open' : '' ?>>
                <summary>I already have a Safarny account</summary>
                <form method="post">
                    <?= form_token() ?>

                    <input type="hidden" name="action" value="connect">
                    <p>Sign in once with your password. After that, Google is enough.</p>
                    <label>Username<input type="text" name="username" value="<?= e($connecting ? $username : '') ?>" autocomplete="username" required></label>
                    <label>Password<input type="password" name="password" autocomplete="current-password" required></label>
                    <button type="submit" class="btn">Connect and sign in</button>
                </form>
            </details>
        </div>
    </div>
</body>
</html>
