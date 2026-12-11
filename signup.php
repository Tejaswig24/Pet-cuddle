<?php
require 'config.php';
require 'pet_lib.php';

$next = safe_next($_GET['next'] ?? $_POST['next'] ?? '');
if (current_user($conn)) { header('Location: ' . $next); exit; }

$errors = [];
$old = ['name' => '', 'email' => '', 'phone' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $old['name']  = trim($_POST['name'] ?? '');
    $old['email'] = mb_strtolower(trim($_POST['email'] ?? ''));
    $old['phone'] = trim($_POST['phone'] ?? '');
    $pwd  = $_POST['password'] ?? '';
    $pwd2 = $_POST['confirm'] ?? '';

    if ($old['name'] === '' || mb_strlen($old['name']) > 100)         $errors[] = 'Please enter your name (max 100 characters).';
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($old['email']) > 150) $errors[] = 'Please enter a valid email address.';
    if (!valid_phone($old['phone']))                                   $errors[] = 'Please enter a valid phone number.';
    if (strlen($pwd) < 8)                                              $errors[] = 'Password must be at least 8 characters.';
    if ($pwd !== $pwd2)                                                $errors[] = 'Passwords do not match.';

    if (!$errors) {
        $hash = password_hash($pwd, PASSWORD_DEFAULT);
        $ins = $conn->prepare('INSERT INTO users (name, email, phone, pwdhash) VALUES (?, ?, ?, ?)');
        $ins->bind_param('ssss', $old['name'], $old['email'], $old['phone'], $hash);
        if ($ins->execute()) {
            session_regenerate_id(true);
            $_SESSION['user_id']   = (int)$conn->insert_id;
            $_SESSION['user_name'] = $old['name'];
            flash('Welcome to Pet Cuddle, ' . $old['name'] . '! Your account is ready.');
            header('Location: ' . $next);
            exit;
        }
        $errors[] = ($conn->errno === 1062) ? 'An account with this email already exists. Try logging in.' : 'Could not create your account. Please try again.';
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1"/>
  <title>Sign up — Pet Cuddle</title>
  <link rel="stylesheet" href="<?= asset('css/style.css') ?>"/>
</head>
<body>
<header class="site-header"><div class="wrap">
  <img src="images/logo.svg" alt="Pet Cuddle logo" style="width:140px"/>
  <nav><?= nav_links() ?></nav>
</div></header>

<main class="wrap">
  <div class="card form-card auth-card">
    <h2>Create your account</h2>
    <p class="muted">Your name, phone and email are shared with a pet's contact person when you send an adoption request.</p>
    <?php foreach ($errors as $er): ?><div class="notice" style="background:#ffecec;color:#a33"><?= e($er) ?></div><?php endforeach; ?>
    <form method="post" action="signup.php">
      <?= csrf_field() ?>
      <input type="hidden" name="next" value="<?= e($next) ?>">
      <label>Full name <input type="text" name="name" required maxlength="100" autocomplete="name" value="<?= e($old['name']) ?>"></label>
      <label>Email <input type="email" name="email" required maxlength="150" autocomplete="email" value="<?= e($old['email']) ?>"></label>
      <label>Phone / WhatsApp <input type="text" name="phone" required maxlength="30" autocomplete="tel" placeholder="e.g. +91 98765 43210" value="<?= e($old['phone']) ?>"></label>
      <label>Password (min 8 characters) <input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
      <label>Confirm password <input type="password" name="confirm" required minlength="8" autocomplete="new-password"></label>
      <div style="margin-top:14px"><button class="btn primary" type="submit" style="width:100%;padding:10px">Create account</button></div>
    </form>
    <p class="muted" style="margin-top:14px">Already registered? <a href="login.php?next=<?= e(urlencode($next)) ?>">Log in</a> &middot; <a href="forgot_password.php">Forgot your password?</a></p>
  </div>
</main>
<footer class="site-footer"><div class="wrap"><p>© Pet Cuddle 2025</p></div></footer>
</body>
</html>
