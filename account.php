<?php
require 'config.php';
require 'pet_lib.php';
$user = require_user($conn);
$uid = (int)$user['id'];

$received = $conn->prepare('SELECT r.*, p.name AS pname FROM adoption_requests r JOIN pets p ON p.id = r.pet_id WHERE p.owner_id = ? ORDER BY (r.status = \'pending\') DESC, r.created_at DESC');
$received->bind_param('i', $uid); $received->execute(); $received = $received->get_result();

$mine = $conn->prepare('SELECT r.*, p.contact_name, p.contact_phone, p.contact_email, p.image, p.species FROM adoption_requests r LEFT JOIN pets p ON p.id = r.pet_id WHERE r.requester_id = ? ORDER BY r.created_at DESC');
$mine->bind_param('i', $uid); $mine->execute(); $mine = $mine->get_result();

$pets = $conn->prepare("SELECT p.*, (SELECT COUNT(*) FROM adoption_requests r WHERE r.pet_id = p.id AND r.status = 'pending') AS pending FROM pets p WHERE p.owner_id = ? ORDER BY p.created_at DESC");
$pets->bind_param('i', $uid); $pets->execute(); $pets = $pets->get_result();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1"/>
  <title>My Account — Pet Cuddle</title>
  <link rel="stylesheet" href="<?= asset('css/style.css') ?>"/>
</head>
<body>
<header class="site-header"><div class="wrap">
  <img src="images/logo.svg" alt="Pet Cuddle logo" style="width:140px"/>
  <nav><?= nav_links() ?></nav>
</div></header>

<main class="wrap">
  <?php show_flash(); ?>
  <section class="card" style="margin-top:18px">
    <h2>Hello, <?= e($user['name']) ?> 👋</h2>
    <p class="muted"><?= e($user['email']) ?> · <?= e($user['phone']) ?></p>
    <a class="btn primary" href="register.php">+ Register a pet</a>
    <a class="btn" href="account_password.php">Change password</a>
    <a class="btn" href="logout.php">Logout</a>
  </section>

  <section class="card" style="margin-top:18px">
    <h3>My adoption requests</h3>
    <?php if ($mine->num_rows === 0): ?>
      <p class="muted">You haven't requested any pets yet. <a href="index.php">Browse available pets</a>.</p>
    <?php else: while ($r = $mine->fetch_assoc()): ?>
      <div class="req-row <?= $r['status'] === 'approved' ? 'req-approved' : '' ?>">
        <div>
          <strong><a href="pet.php?id=<?= (int)$r['pet_id'] ?>"><?= e($r['pet_name']) ?></a></strong>
          <?= status_badge($r['status']) ?>
          <div class="muted" style="font-size:13px">Requested <?= e($r['created_at']) ?></div>
          <?php if ($r['status'] === 'approved'): ?>
            <p style="margin:8px 0 0">🎉 <strong>Adoption completed!</strong> Contact <?= e($r['contact_name']) ?> on <?= e($r['contact_phone']) ?> to arrange the handover.</p>
          <?php elseif ($r['status'] === 'pending'): ?>
            <p class="muted" style="margin:8px 0 0">Waiting for <?= e($r['contact_name'] ?: 'the contact person') ?> to respond.</p>
          <?php endif; ?>
        </div>
        <?php if ($r['status'] === 'pending'): ?>
          <form method="post" action="account_action.php" onsubmit="return confirm('Cancel this adoption request?');">
            <?= csrf_field() ?><input type="hidden" name="action" value="cancel"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <button class="btn" type="submit">Cancel request</button>
          </form>
        <?php endif; ?>
      </div>
    <?php endwhile; endif; ?>
  </section>

  <section class="card" style="margin-top:18px">
    <h3>Requests for my pets</h3>
    <?php if ($received->num_rows === 0): ?>
      <p class="muted">No one has requested your pets yet.</p>
    <?php else: while ($r = $received->fetch_assoc()):
        $rphone = preg_replace('/[^0-9+]/', '', (string)$r['requester_phone']);
        $wa = phone_intl($r['requester_phone']); ?>
      <div class="req-row">
        <div>
          <strong><?= e($r['pname']) ?></strong> <?= status_badge($r['status']) ?>
          <div>👤 <strong><?= e($r['requester_name']) ?></strong> · <a href="mailto:<?= e($r['requester_email']) ?>"><?= e($r['requester_email']) ?></a>
            · <a href="tel:<?= e($rphone) ?>"><?= e($r['requester_phone']) ?></a>
            <?php if ($wa !== ''): ?> · <a href="https://wa.me/<?= e($wa) ?>" target="_blank" rel="noopener">WhatsApp</a><?php endif; ?></div>
          <?php if (trim((string)$r['message']) !== ''): ?><p class="req-msg">“<?= nl2br(e($r['message'])) ?>”</p><?php endif; ?>
          <div class="muted" style="font-size:13px"><?= e($r['created_at']) ?></div>
        </div>
        <?php if ($r['status'] === 'pending'): ?>
          <div class="req-actions">
            <form method="post" action="account_action.php" onsubmit="return confirm('Approve this adoption? The pet will be marked as adopted and other requests declined.');">
              <?= csrf_field() ?><input type="hidden" name="action" value="approve"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <button class="btn primary" type="submit">Approve</button>
            </form>
            <form method="post" action="account_action.php">
              <?= csrf_field() ?><input type="hidden" name="action" value="decline"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <button class="btn" type="submit">Decline</button>
            </form>
          </div>
        <?php endif; ?>
      </div>
    <?php endwhile; endif; ?>
  </section>

  <section class="card" style="margin-top:18px">
    <h3>My registered pets</h3>
    <?php if ($pets->num_rows === 0): ?>
      <p class="muted">You haven't registered any pets. <a href="register.php">Register one now</a>.</p>
    <?php else: ?>
      <div style="overflow-x:auto"><table class="table">
        <thead><tr><th>Name</th><th>Species</th><th>Status</th><th>Pending requests</th><th>Added</th></tr></thead>
        <tbody>
        <?php while ($p = $pets->fetch_assoc()): ?>
          <tr>
            <td><a href="pet.php?id=<?= (int)$p['id'] ?>"><?= e($p['name']) ?></a></td>
            <td><?= e($p['species']) ?></td>
            <td><?= status_badge($p['status']) ?></td>
            <td><?= (int)$p['pending'] ?></td>
            <td><?= e($p['created_at']) ?></td>
          </tr>
        <?php endwhile; ?>
        </tbody>
      </table></div>
    <?php endif; ?>
  </section>
</main>

<footer class="site-footer"><div class="wrap"><p>© Pet Cuddle 2025</p></div></footer>
<?php include 'chatbot_widget.php'; ?>
</body>
</html>
