<?php
require 'config.php';
if (!is_admin()) { header('Location: admin.php'); exit; }

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $current = $_POST['current'] ?? '';
    $new     = $_POST['new'] ?? '';
    $confirm = $_POST['confirm'] ?? '';
    $adminId = (int)($_SESSION['admin_id'] ?? 0);

    $st = $conn->prepare('SELECT id, pwdhash FROM admin_users WHERE id = ? LIMIT 1');
    $st->bind_param('i', $adminId);
    $st->execute();
    $row = $st->get_result()->fetch_assoc();

    if (!$row)                                       $errors[] = 'Please log out and log in again, then retry.';
    elseif (!admin_pwd_ok($row['pwdhash'], $current)) $errors[] = 'Your current password is incorrect.';
    if (strlen($new) < 8)                            $errors[] = 'The new password must be at least 8 characters.';
    if ($new !== $confirm)                           $errors[] = 'The new passwords do not match.';
    if ($new !== '' && $new === $current)            $errors[] = 'The new password must be different from the current one.';

    if (!$errors) {
        $hash = password_hash($new, PASSWORD_DEFAULT);
        $up = $conn->prepare('UPDATE admin_users SET pwdhash = ? WHERE id = ?');
        $up->bind_param('si', $hash, $row['id']);
        if ($up->execute()) {
            session_regenerate_id(true);
            flash('Password changed successfully.');
            header('Location: admin.php'); exit;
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
  <title>Change Password — Pet Cuddle</title>
  <link rel="stylesheet" href="<?= asset('css/style.css') ?>"/>
</head>
<body>
<header class="site-header"><div class="wrap">
  <img src="images/logo.svg" alt="Pet Cuddle logo" style="width:140px"/>
  <nav><?= nav_links() ?></nav>
</div></header>

<main class="wrap">
  <div class="card form-card" style="max-width:460px;margin:18px auto">
    <h2>Change password</h2>
    <?php foreach ($errors as $er): ?>
      <div class="notice" style="background:#ffecec;color:#a33"><?= e($er) ?></div>
    <?php endforeach; ?>
    <form method="post">
      <?= csrf_field() ?>
      <label>Current password <input type="password" name="current" required autocomplete="current-password"></label>
      <label>New password (min 8 characters) <input type="password" name="new" required minlength="8" autocomplete="new-password"></label>
      <label>Confirm new password <input type="password" name="confirm" required minlength="8" autocomplete="new-password"></label>
      <div style="display:flex;gap:12px;margin-top:14px">
        <button class="btn primary" type="submit">Update password</button>
        <a class="btn" href="admin.php">Cancel</a>
      </div>
    </form>
  </div>
</main>
<footer class="site-footer"><div class="wrap"><p>© Pet Cuddle 2025</p></div></footer>
</body>
</html>
