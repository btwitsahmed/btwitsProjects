<?php
/** Creates a customer from the sign-up form: one row in user, one in account. */
require_once __DIR__ . '/includes/session.php';
require_own_form();

$form = [];
foreach (['name', 'email', 'dob', 'gender', 'city', 'phone', 'passport', 'username'] as $field) {
    $form[$field] = posted($field);
}
$password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

// The browser checks some of this too, but anyone can skip the browser.
$problem = match (true) {
    in_array('', $form, true) => 'Fill in every field.',
    max(array_map('mb_strlen', $form)) > 255 => 'One of the fields is too long.',
    !filter_var($form['email'], FILTER_VALIDATE_EMAIL) => 'Check the email address.',
    !valid_date($form['dob']) || $form['dob'] > date('Y-m-d') => 'Check the date of birth.',
    !in_array($form['gender'], ['0', '1'], true) => 'Choose a gender.',
    $password !== ($_POST['conpassword'] ?? null) => 'The two passwords are not the same.',
    default => password_problem($password),
};

if (!$problem) {
    // Both rows or neither, so a failure cannot leave a user without an account.
    db()->begin_transaction();
    try {
        query(
            'INSERT INTO user (name, user_gender, user_mail, user_dob, user_address, user_phone, passport) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$form['name'], $form['gender'], $form['email'], $form['dob'], $form['city'], $form['phone'], password_hash($form['passport'], PASSWORD_BCRYPT)]
        );
        $user_id = db()->insert_id;
        query(
            'INSERT INTO account (user_id, username, password) VALUES (?, ?, ?)',
            [$user_id, $form['username'], password_hash($password, PASSWORD_BCRYPT)]
        );
        db()->commit();
    } catch (mysqli_sql_exception $error) {
        db()->rollback();
        if ($error->getCode() === 1062) { // duplicate entry
            $problem = 'That username is taken. Choose another.';
        } else {
            error_log('Sign-up failed: ' . $error->getMessage());
            $problem = 'Something went wrong on our side. Try again later.';
        }
    }
}

if ($problem) {
    flash($problem);
    unset($form['passport']);
    $_SESSION['signup'] = $form; // so they do not have to type it all again
    redirect('signin-up.php');
}

session_regenerate_id(true);
$_SESSION['user_id'] = $user_id;
$_SESSION['username'] = $form['username'];
redirect(after_login());
