<?php
require 'config.php';

$next = safe_next($_GET['next'] ?? $_POST['next'] ?? '');
if (current_user($conn)) { header('Location: ' . $next); exit; }

$err = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = mb_strtolower(trim($_POST['email'] ?? ''));
    $pwd   = $_POST['password'] ?? '';

    if (($_SESSION['ulogin_lock'] ?? 0) > time()) {
        $err = 'Too many failed attempts. Please wait a minute and try again.';
    } else {
        $st = $conn->prepare('SELECT id, name, pwdhash FROM users WHERE email = ? LIMIT 1');
        $st->bind_param('s', $email);
        $st->execute();
        $row = $st->get_result()->fetch_assoc();

        if ($row && password_verify($pwd, $row['pwdhash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id']   = (int)$row['id'];
            $_SESSION['user_name'] = $row['name'];
            unset($_SESSION['ulogin_fails'], $_SESSION['ulogin_lock']);
            header('Location: ' . $next);
            exit;
        }
        $_SESSION['ulogin_fails'] = ($_SESSION['ulogin_fails'] ?? 0) + 1;
        if ($_SESSION['ulogin_fails'] >= 5) { $_SESSION['ulogin_lock'] = time() + 60; $_SESSION['ulogin_fails'] = 0; }
        $err = 'Invalid email or password.';
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1"/>
  <title>Login — Pet Cuddle</title>
  <link rel="stylesheet" href="<?= asset('css/style.css') ?>"/>
</head>
<body>
<header class="site-header"><div class="wrap">
  <img src="images/logo.svg" alt="Pet Cuddle logo" style="width:140px"/>
  <nav><?= nav_links() ?></nav>
</div></header>

<main class="wrap">
  <div class="card form-card auth-card">
    <h2>Welcome back 🐾</h2>
    <p class="muted">Log in to adopt a pet, register a pet and track your requests.</p>
    <?php show_flash(); ?>
    <?php if ($err): ?><div class="notice" style="background:#ffecec;color:#a33"><?= e($err) ?></div><?php endif; ?>
    <form method="post" action="login.php">
      <?= csrf_field() ?>
      <input type="hidden" name="next" value="<?= e($next) ?>">
      <label>Email <input type="email" name="email" required autocomplete="email" value="<?= e($email) ?>"></label>
      <label>Password <input type="password" name="password" required autocomplete="current-password"></label>
      <div style="margin-top:14px"><button class="btn primary" type="submit" style="width:100%;padding:10px">Log in</button></div>
    </form>
    <p class="muted" style="margin-top:14px"><a href="forgot_password.php">Forgot your password?</a></p>
    <p class="muted" style="margin-top:6px">New here? <a href="signup.php?next=<?= e(urlencode($next)) ?>">Create an account</a></p>
  </div>
</main>
<footer class="site-footer"><div class="wrap"><p>© Pet Cuddle 2025</p></div></footer>
</body>
</html>
