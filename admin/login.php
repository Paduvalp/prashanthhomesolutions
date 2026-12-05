<?php
require __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect('index.php');
}

$error = '';
$credentials = admin_credentials();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    $wait = login_locked_for();

    if ($credentials === null) {
        $error = 'The admin login is not set up yet.';
    } elseif ($wait > 0) {
        $error = 'Too many failed attempts. Please try again in ' . ceil($wait / 60) . ' minute(s).';
    } else {
        $username = post('username');
        $password = $_POST['password'] ?? '';
        $password = is_string($password) ? $password : '';

        $userOk = hash_equals((string) $credentials['username'], $username);
        $passOk = admin_password_matches($credentials, $password);

        if ($userOk && $passOk) {
            clear_login_failures();
            log_in($username);
            redirect('index.php');
        }
        record_login_failure();
        $error = 'Wrong username or password.';
    }
}

$site = settings();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Admin Login | <?= e($site['business_name']) ?></title>
<link rel="stylesheet" href="admin.css?v=<?= @filemtime(__DIR__ . '/admin.css') ?: '1' ?>">
</head>
<body class="login-page">
  <form class="login-box" method="post" action="login.php">
    <h1><?= e($site['business_name']) ?></h1>
    <p class="muted">Admin Panel Login</p>
<?php if ($credentials === null): ?>
    <div class="alert error">The admin login is not set up yet. Copy <code>admin-config.example.php</code> to <code>admin-config.php</code> and set a username and password.</div>
<?php elseif ($error !== ''): ?>
    <div class="alert error"><?= e($error) ?></div>
<?php endif; ?>
    <?= csrf_field() ?>
    <label for="username">Username</label>
    <input id="username" name="username" required autocomplete="username" autofocus value="<?= e(post('username')) ?>">
    <label for="password">Password</label>
    <input id="password" name="password" type="password" required autocomplete="current-password">
    <button class="btn primary block" type="submit">Log In</button>
    <p class="muted small"><a href="../index.php">← Back to website</a></p>
  </form>
</body>
</html>
