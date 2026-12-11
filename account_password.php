<?php
require 'config.php';
require 'auth_lib.php';
$user = require_user($conn);

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $current = $_POST['current'] ?? '';
    $new     = $_POST['new'] ?? '';
    $confirm = $_POST['confirm'] ?? '';

    $uid = (int)$user['id'];
    $st = $conn->prepare('SELECT pwdhash FROM users WHERE id = ? LIMIT 1');
    $st->bind_param('i', $uid);
    $st->execute();
    $row = $st->get_result()->fetch_assoc();

    if (!$row || !password_verify($current, $row['pwdhash'])) $errors[] = 'Your current password is incorrect.';
    if ($e = password_error($new, $confirm))                  $errors[] = $e;
    if ($new !== '' && $new === $current)                     $errors[] = 'The new password must be different from the current one.';

    if (!$errors) {
        if (set_user_password($conn, $uid, $new)) {
            session_regenerate_id(true);
            flash('Your password has been changed.');
            header('Location: account.php');
            exit;
        }
        $errors[] = 'Could not update the password. Please try again.';
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1"/>
  <title>Change password — Pet Cuddle</title>
  <link rel="stylesheet" href="<?= asset('css/style.css') ?>"/>
</head>
<body>
<header class="site-header"><div class="wrap">
  <img src="images/logo.svg" alt="Pet Cuddle logo" style="width:140px"/>
  <nav><?= nav_links() ?></nav>
</div></header>

<main class="wrap">
  <div class="card form-card auth-card">
    <h2>Change password</h2>
    <?php foreach ($errors as $er): ?><div class="notice" style="background:#ffecec;color:#a33"><?= e($er) ?></div><?php endforeach; ?>
    <form method="post" action="account_password.php">
      <?= csrf_field() ?>
      <label>Current password <input type="password" name="current" required autocomplete="current-password"></label>
      <label>New password (min 8 characters) <input type="password" name="new" required minlength="8" autocomplete="new-password"></label>
      <label>Confirm new password <input type="password" name="confirm" required minlength="8" autocomplete="new-password"></label>
      <div style="display:flex;gap:12px;margin-top:14px">
        <button class="btn primary" type="submit">Update password</button>
        <a class="btn" href="account.php">Cancel</a>
      </div>
    </form>
    <p class="muted" style="margin-top:14px">Forgot your current password? <a href="logout.php">Log out</a> and use <b>Forgot your password?</b> on the login page.</p>
  </div>
</main>
<footer class="site-footer"><div class="wrap"><p>© Pet Cuddle 2025</p></div></footer>
</body>
</html>
