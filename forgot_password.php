<?php
require 'config.php';
require 'auth_lib.php';

if (current_user($conn)) { header('Location: account_password.php'); exit; }

$err = ''; $done = false; $devLink = ''; $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = mb_strtolower(trim($_POST['email'] ?? ''));

    // At most 5 requests per hour per browser session
    $now  = time();
    $hits = array_values(array_filter($_SESSION['fp_hits'] ?? [], function ($t) use ($now) { return $t > $now - 3600; }));
    if (count($hits) >= 5) {
        $err = 'Too many requests. Please try again in a while.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $err = 'Please enter a valid email address.';
    } else {
        $hits[] = $now;
        $st = $conn->prepare('SELECT id, name, email FROM users WHERE email = ? LIMIT 1');
        $st->bind_param('s', $email);
        $st->execute();
        $u = $st->get_result()->fetch_assoc();
        if ($u) {
            $raw = create_reset_token($conn, $u['id'], PASSWORD_RESET_MINUTES);
            if ($raw !== '') {
                $url = reset_url($raw);
                if (reset_mail_possible()) {
                    notify_email($u['email'], 'Reset your Pet Cuddle password',
                        "Hi {$u['name']},\n\nUse this link to choose a new password (valid for " . PASSWORD_RESET_MINUTES . " minutes):\n$url\n\nIf you didn't ask for this, you can ignore this email.");
                }
                if (reset_link_on_screen()) $devLink = $url;
            }
        }
        $done = true;   // same answer whether or not the account exists
    }
    $_SESSION['fp_hits'] = $hits;
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1"/>
  <meta name="referrer" content="no-referrer"/>
  <title>Forgot password — Pet Cuddle</title>
  <link rel="stylesheet" href="<?= asset('css/style.css') ?>"/>
</head>
<body>
<header class="site-header"><div class="wrap">
  <img src="images/logo.svg" alt="Pet Cuddle logo" style="width:140px"/>
  <nav><?= nav_links() ?></nav>
</div></header>

<main class="wrap">
  <div class="card form-card auth-card">
    <h2>Forgot your password?</h2>
    <p class="muted">Enter the email you signed up with and we'll help you choose a new password.</p>

    <?php if ($err): ?><div class="notice" style="background:#ffecec;color:#a33"><?= e($err) ?></div><?php endif; ?>

    <?php if ($done): ?>
      <?php if (reset_mail_possible()): ?>
        <div class="notice">If an account exists for that email, we've sent a link to reset the password. It works for <?= (int)PASSWORD_RESET_MINUTES ?> minutes.</div>
      <?php elseif ($devLink === ''): ?>
        <div class="notice" style="background:#fff3d6;color:#8a5a00">Email isn't set up on this site yet, so we can't send the link. Please ask the site admin for a password reset link.</div>
      <?php endif; ?>
      <?php if ($devLink !== ''): ?>
        <div class="notice" style="background:#eef3ff;color:#274690">
          <strong>Local testing mode:</strong> because email isn't configured and you're on the server computer, here is your reset link (valid <?= (int)PASSWORD_RESET_MINUTES ?> minutes):<br>
          <a href="<?= e($devLink) ?>"><?= e($devLink) ?></a>
        </div>
      <?php endif; ?>
      <p><a href="login.php">← Back to login</a></p>
    <?php else: ?>
      <form method="post" action="forgot_password.php">
        <?= csrf_field() ?>
        <label>Email <input type="email" name="email" required maxlength="150" autocomplete="email" value="<?= e($email) ?>"></label>
        <div style="margin-top:14px"><button class="btn primary" type="submit" style="width:100%;padding:10px">Send reset link</button></div>
      </form>
      <p class="muted" style="margin-top:14px"><a href="login.php">← Back to login</a></p>
    <?php endif; ?>
  </div>
</main>
<footer class="site-footer"><div class="wrap"><p>© Pet Cuddle 2025</p></div></footer>
</body>
</html>
