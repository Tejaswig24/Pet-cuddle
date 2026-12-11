<?php
require 'config.php';
require 'pet_lib.php';

// --- logout ---
if (isset($_GET['logout'])) {
    $_SESSION = [];
    session_destroy();
    header('Location: admin.php');
    exit;
}

$err = '';

// --- login attempt (with simple lockout: 5 failures = 60 seconds) ---
if (!is_admin() && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_SESSION['login_lock'] ?? 0) > time()) {
        $err = 'Too many failed attempts. Please wait a minute and try again.';
    } else {
        $user = trim($_POST['username'] ?? '');
        $pwd  = $_POST['password'] ?? '';
        $ok = false;

        $stmt = $conn->prepare('SELECT id, pwdhash FROM admin_users WHERE username = ? LIMIT 1');
        $stmt->bind_param('s', $user);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res && $row = $res->fetch_assoc()) {
            $stored = $row['pwdhash'];
            if (strpos($stored, '$2y$') === 0 || strpos($stored, '$argon') === 0) {
                // modern hash
                $ok = password_verify($pwd, $stored);
            } else {
                // legacy "salt$sha256" hash: verify, then upgrade to bcrypt
                $parts = explode('$', $stored);
                if (count($parts) === 2 && hash_equals($parts[1], hash('sha256', $parts[0] . $pwd))) {
                    $ok = true;
                    $new = password_hash($pwd, PASSWORD_DEFAULT);
                    $up = $conn->prepare('UPDATE admin_users SET pwdhash = ? WHERE id = ?');
                    $up->bind_param('si', $new, $row['id']);
                    $up->execute();
                }
            }
        }

        if ($ok) {
            session_regenerate_id(true);
            $_SESSION['admin'] = true;
            $_SESSION['admin_id'] = (int)$row['id'];
            $_SESSION['admin_since'] = time();
            $_SESSION['admin_last']  = time();
            unset($_SESSION['login_fails'], $_SESSION['login_lock']);
            header('Location: admin.php');
            exit;
        }

        $_SESSION['login_fails'] = ($_SESSION['login_fails'] ?? 0) + 1;
        if ($_SESSION['login_fails'] >= 5) {
            $_SESSION['login_lock'] = time() + 60;
            $_SESSION['login_fails'] = 0;
        }
        $err = 'Invalid credentials';
    }
}

$auth = is_admin();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1"/>
  <title>Admin — Pet Cuddle</title>
  <link rel="stylesheet" href="<?= asset('css/style.css') ?>"/>
</head>
<body>
<header class="site-header">
  <div class="wrap">
    <img src="images/logo.svg" alt="Pet Cuddle logo" style="width:140px"/>
    <nav><?= nav_links() ?></nav>
  </div>
</header>

<main class="wrap">
  <div class="card" style="max-width:1000px;margin:18px auto">
    <h2>Admin Dashboard</h2>
    <?php show_flash(); ?>

    <?php if (!$auth): ?>

      <p>Login with your admin account</p>
      <?php if ($err): ?>
        <div class="notice" style="background:#ffecec;color:#a33"><?= e($err) ?></div>
      <?php endif; ?>

      <form method="post" action="admin.php" style="max-width:360px">
        <?= csrf_field() ?>
        <label>Username
          <input type="text" name="username" required autocomplete="username">
        </label><br>
        <label>Password
          <input type="password" name="password" required autocomplete="current-password">
        </label>
        <div style="margin-top:8px"><button class="btn primary" type="submit">Login</button></div>
      </form>

    <?php else:
      $availCount = (int)$conn->query("SELECT COUNT(*) c FROM pets WHERE status='available'")->fetch_assoc()['c'];
      $recCount   = (int)$conn->query('SELECT COUNT(*) c FROM adoption_records')->fetch_assoc()['c'];
    ?>

      <p>
        <a class="btn" href="admin.php?logout=1">Logout</a>
        <a class="btn" href="export.php">Export CSV</a>
        <a class="btn" href="admin_password.php">Change password</a>
        <a class="btn" href="register.php">+ Add pet</a>
      </p>
      <p class="muted"><?= $availCount ?> available · <?= $recCount ?> adoptions recorded</p>

      <h3>Adoption Requests</h3>
      <?php $rq = $conn->query("SELECT r.*, p.contact_name, p.owner_id FROM adoption_requests r LEFT JOIN pets p ON p.id = r.pet_id ORDER BY (r.status = 'pending') DESC, r.created_at DESC LIMIT 100"); ?>
      <div style="overflow-x:auto">
      <table class="table">
        <thead><tr><th>Pet</th><th>Requested by</th><th>Contact</th><th>Message</th><th>Status</th><th>Date</th><th>Actions</th></tr></thead>
        <tbody>
        <?php if ($rq && $rq->num_rows > 0): while ($q = $rq->fetch_assoc()): ?>
          <tr>
            <td><?= e($q['pet_name']) ?></td>
            <td><?= e($q['requester_name']) ?></td>
            <td><?= e($q['requester_email']) ?><br><small><?= e($q['requester_phone']) ?></small></td>
            <td><?= e(mb_strimwidth((string)$q['message'], 0, 60, '…')) ?></td>
            <td><?= status_badge($q['status']) ?></td>
            <td><?= e($q['created_at']) ?></td>
            <td style="white-space:nowrap">
              <?php if ($q['status'] === 'pending'): ?>
              <form method="post" action="admin_action.php" style="display:inline" onsubmit="return confirm('Approve this adoption?');">
                <?= csrf_field() ?><input type="hidden" name="action" value="approve_request"><input type="hidden" name="id" value="<?= (int)$q['id'] ?>">
                <button class="btn" type="submit">Approve</button>
              </form>
              <form method="post" action="admin_action.php" style="display:inline">
                <?= csrf_field() ?><input type="hidden" name="action" value="decline_request"><input type="hidden" name="id" value="<?= (int)$q['id'] ?>">
                <button class="btn" type="submit">Decline</button>
              </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endwhile; else: ?>
          <tr><td colspan="7">No adoption requests yet</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
      </div>

      <h3>Customers</h3>
      <?php $us = $conn->query('SELECT id, name, email, phone, created_at FROM users ORDER BY created_at DESC LIMIT 200'); ?>
      <div style="overflow-x:auto">
      <table class="table">
        <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Joined</th><th>Password</th></tr></thead>
        <tbody>
        <?php if ($us && $us->num_rows > 0): while ($cu = $us->fetch_assoc()): ?>
          <tr>
            <td><?= e($cu['name']) ?></td>
            <td><?= e($cu['email']) ?></td>
            <td><?= e($cu['phone']) ?></td>
            <td><?= e($cu['created_at']) ?></td>
            <td>
              <form method="post" action="admin_action.php" style="display:inline" onsubmit="return confirm('Create a one-time password reset link for this customer?');">
                <?= csrf_field() ?><input type="hidden" name="action" value="user_reset_link"><input type="hidden" name="id" value="<?= (int)$cu['id'] ?>">
                <button class="btn" type="submit">Reset link</button>
              </form>
            </td>
          </tr>
        <?php endwhile; else: ?>
          <tr><td colspan="5">No customers yet</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
      </div>

      <h3>Recent Adoptions</h3>
      <?php $res = $conn->query('SELECT * FROM adoption_records ORDER BY adopted_at DESC'); ?>
      <div style="overflow-x:auto">
      <table class="table">
        <thead><tr><th>Pet Name</th><th>Pet ID</th><th>Adopter Name</th><th>Feedback</th><th>Adopted At</th><th></th></tr></thead>
        <tbody>
        <?php if ($res && $res->num_rows > 0): while ($row = $res->fetch_assoc()): ?>
          <tr>
            <td><?= e($row['pet_name']) ?></td>
            <td><?= e($row['pet_id']) ?></td>
            <td><?= e($row['adopter_name']) ?></td>
            <td><?= e(mb_strimwidth((string)$row['adopter_feedback'], 0, 60, '…')) ?></td>
            <td><?= e($row['adopted_at']) ?></td>
            <td>
              <form method="post" action="admin_action.php" style="display:inline" onsubmit="return confirm('Delete this adoption record?');">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete_record">
                <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                <button class="btn" type="submit">Delete</button>
              </form>
            </td>
          </tr>
        <?php endwhile; else: ?>
          <tr><td colspan="6">No adoption records yet</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
      </div>

      <h3 style="margin-top:18px">All Pets</h3>
      <?php $res2 = $conn->query('SELECT * FROM pets ORDER BY created_at DESC'); ?>
      <div style="overflow-x:auto">
      <table class="table">
        <thead><tr><th>ID</th><th>Name</th><th>Species</th><th>Age</th><th>Contact</th><th>Status</th><th>Added</th><th>Actions</th></tr></thead>
        <tbody>
        <?php if ($res2 && $res2->num_rows > 0): while ($r = $res2->fetch_assoc()):
            $isAvail = $r['status'] === 'available'; ?>
          <tr>
            <td><?= (int)$r['id'] ?></td>
            <td><?= e($r['name']) ?></td>
            <td><?= e($r['species']) ?></td>
            <td><?= e($r['age']) ?></td>
            <td><?= e($r['contact_name']) ?><br><small><?= e($r['contact_phone']) ?></small></td>
            <td><span style="padding:2px 8px;border-radius:10px;font-size:12px;background:<?= $isAvail ? '#e6f6e6' : '#eee' ?>"><?= e($r['status']) ?></span></td>
            <td><?= e($r['created_at']) ?></td>
            <td style="white-space:nowrap">
              <a class="btn" href="admin_edit.php?id=<?= (int)$r['id'] ?>">Edit</a>
              <form method="post" action="admin_action.php" style="display:inline">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="set_status">
                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <input type="hidden" name="status" value="<?= $isAvail ? 'adopted' : 'available' ?>">
                <button class="btn" type="submit"><?= $isAvail ? 'Mark adopted' : 'Mark available' ?></button>
              </form>
              <form method="post" action="admin_action.php" style="display:inline" onsubmit="return confirm('Permanently delete this pet?');">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete_pet">
                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <button class="btn" type="submit">Delete</button>
              </form>
            </td>
          </tr>
        <?php endwhile; else: ?>
          <tr><td colspan="8">No pets yet</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
      </div>

    <?php endif; ?>
  </div>
</main>

<footer class="site-footer"><div class="wrap"><p>© Pet Cuddle 2025</p></div></footer>
</body>
</html>
