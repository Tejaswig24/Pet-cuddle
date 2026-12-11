<?php
require 'config.php';
require 'auth_lib.php';

$token = (string)($_GET['token'] ?? $_POST['token'] ?? '');
$reset = find_reset($conn, $token);
$err = '';

if ($reset && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $new = $_POST['password'] ?? '';
    $err = password_error($new, $_POST['confirm'] ?? '');
    if ($err === '') {
        if (set_user_password($conn, $reset['user_id'], $new)) {
            unset($_SESSION['ulogin_fails'], $_SESSION['ulogin_lock']);
            flash('Your password has been changed. Please log in with your new password.');
            header('Location: login.php');
            exit;
        }
        $err = 'Could not update the password. Please try again.';
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1"/>
  <meta name="referrer" content="no-referrer"/>
  <title>Reset password — Pet Cuddle</title>
  <link rel="stylesheet" href="<?= asset('css/style.css') ?>"/>
</head>
<body>
<header class="site-header"><div class="wrap">
  <img src="images/logo.svg" alt="Pet Cuddle logo" style="width:140px"/>
  <nav><?= nav_links() ?></nav>
</div></header>

<main class="wrap">
  <div class="card form-card auth-card">
    <?php if (!$reset): ?>
      <h2>Link not valid</h2>
      <p>This password reset link is invalid, has expired, or was already used.</p>
      <p><a class="btn primary" href="forgot_password.php">Request a new link</a></p>
    <?php else: ?>
      <h2>Choose a new password</h2>
      <p class="muted">Hi <?= e($reset['name']) ?>, enter your new password below.</p>
      <?php if ($err): ?><div class="notice" style="background:#ffecec;color:#a33"><?= e($err) ?></div><?php endif; ?>
      <form method="post" action="reset_password.php">
        <?= csrf_field() ?>
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <label>New password (min 8 characters) <input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
        <label>Confirm new password <input type="password" name="confirm" required minlength="8" autocomplete="new-password"></label>
        <div style="margin-top:14px"><button class="btn primary" type="submit" style="width:100%;padding:10px">Change password</button></div>
      </form>
    <?php endif; ?>
  </div>
</main>
<footer class="site-footer"><div class="wrap"><p>© Pet Cuddle 2025</p></div></footer>
</body>
</html>
