<?php
require 'config.php';
require 'pet_lib.php';
$user = require_user($conn);

$id = intval($_GET['id'] ?? 0);
$st = $conn->prepare('SELECT * FROM pets WHERE id = ? LIMIT 1');
$st->bind_param('i', $id);
$st->execute();
$pet = $st->get_result()->fetch_assoc();
if (!$pet) { flash('Pet not found.'); header('Location: index.php'); exit; }

// This visitor's latest request for this pet
$rq = $conn->prepare('SELECT * FROM adoption_requests WHERE pet_id = ? AND requester_id = ? ORDER BY id DESC LIMIT 1');
$rq->bind_param('ii', $id, $user['id']);
$rq->execute();
$mine = $rq->get_result()->fetch_assoc();

$isOwner     = $pet['owner_id'] !== null && (int)$pet['owner_id'] === (int)$user['id'];
$isAvailable = $pet['status'] === 'available';
$adoptedByMe = $mine && $mine['status'] === 'approved';
$showContact = $isAvailable || $adoptedByMe || $isOwner;
$canRequest  = $isAvailable && !$isOwner && !($mine && $mine['status'] === 'pending');

$sent = $_SESSION['req_sent'] ?? null;
unset($_SESSION['req_sent']);
$showPopup = $sent && (int)$sent['pet'] === $id;

$links = contact_links($pet, $user, $showPopup ? $sent['msg'] : ($mine['message'] ?? ''));

$facts = ['Species' => $pet['species'], 'Breed' => $pet['breed'], 'Gender' => $pet['gender'], 'Age' => $pet['age'],
          'Size' => $pet['size'], 'Colour' => $pet['color'], 'Location' => $pet['city']];
$chips = [];
if ($pet['vaccinated'])     $chips[] = 'Vaccinated';
if ($pet['neutered'])       $chips[] = 'Neutered / spayed';
if ($pet['good_with_kids']) $chips[] = 'Good with kids';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1"/>
  <title><?= e($pet['name']) ?> — Pet Cuddle</title>
  <link rel="stylesheet" href="<?= asset('css/style.css') ?>"/>
</head>
<body>
<header class="site-header"><div class="wrap">
  <img src="images/logo.svg" alt="Pet Cuddle logo" style="width:140px"/>
  <nav><?= nav_links() ?></nav>
</div></header>

<main class="wrap">
  <?php show_flash(); ?>
  <p style="margin-top:14px"><a href="index.php">← Back to all pets</a></p>

  <div class="pet-detail">
    <div class="pd-photo">
      <img src="<?= e(pet_image_url($pet['image'], $pet['species'])) ?>" alt="<?= e($pet['name']) ?>">
    </div>

    <div class="pd-info">
      <h1><?= e($pet['name']) ?> <?= status_badge($pet['status']) ?></h1>

      <dl class="facts">
        <?php foreach ($facts as $label => $val): if (trim((string)$val) === '') continue; ?>
          <div><dt><?= e($label) ?></dt><dd><?= e($val) ?></dd></div>
        <?php endforeach; ?>
      </dl>

      <?php if ($chips): ?>
        <div class="chips"><?php foreach ($chips as $c): ?><span class="chip">✔ <?= e($c) ?></span><?php endforeach; ?></div>
      <?php endif; ?>

      <h3>About <?= e($pet['name']) ?></h3>
      <p class="pd-text"><?= nl2br(e($pet['description'])) ?></p>

      <?php if (trim((string)$pet['health_notes']) !== ''): ?>
        <h3>Health &amp; care notes</h3>
        <p class="pd-text"><?= nl2br(e($pet['health_notes'])) ?></p>
      <?php endif; ?>
    </div>
  </div>

  <?php if (!$isAvailable && !$adoptedByMe && !$isOwner): ?>
    <div class="card" style="margin-top:18px"><strong><?= e($pet['name']) ?> has already found a home. 🎉</strong>
      <p class="muted" style="margin:6px 0 0">Browse our other pets on the <a href="index.php">home page</a>.</p></div>
  <?php endif; ?>

  <?php if ($adoptedByMe): ?>
    <div class="card success-card" style="margin-top:18px"><strong>🎉 Adoption completed!</strong> Your request for <?= e($pet['name']) ?> was approved. Please contact the person below to arrange the handover.</div>
  <?php endif; ?>

  <div class="pd-lower">
    <?php if ($showContact): ?>
    <section class="card contact-box">
      <h3>Contact details</h3>
      <?php if (trim($pet['contact_name'] . $pet['contact_phone'] . $pet['contact_email']) === ''): ?>
        <p class="muted">No contact details were added for this pet. Please contact the site admin.</p>
      <?php else: ?>
        <?php if ($pet['contact_name'] !== ''): ?><p><strong><?= e($pet['contact_name']) ?></strong></p><?php endif; ?>
        <?php if ($pet['contact_phone'] !== ''): ?><p>📞 <a href="<?= e($links['call']) ?>"><?= e($pet['contact_phone']) ?></a></p><?php endif; ?>
        <?php if ($pet['contact_email'] !== ''): ?><p>✉️ <a href="<?= e($links['email']) ?>"><?= e($pet['contact_email']) ?></a></p><?php endif; ?>
        <div class="contact-actions">
          <?php if ($links['whatsapp']): ?><a class="btn" href="<?= e($links['whatsapp']) ?>" target="_blank" rel="noopener">💬 WhatsApp</a><?php endif; ?>
          <?php if ($links['call']): ?><a class="btn" href="<?= e($links['call']) ?>">📞 Call</a><?php endif; ?>
          <?php if ($links['email']): ?><a class="btn" href="<?= e($links['email']) ?>">✉️ Email</a><?php endif; ?>
        </div>
      <?php endif; ?>
    </section>
    <?php endif; ?>

    <?php if ($isOwner): ?>
      <section class="card adopt-box"><h3>This is your listing</h3>
        <p class="muted">Adoption requests for <?= e($pet['name']) ?> appear in <a href="account.php">My Account</a>.</p></section>
    <?php elseif ($canRequest): ?>
      <section class="card adopt-box">
        <h3>Adopt <?= e($pet['name']) ?></h3>
        <p class="muted">Confirming sends your request, with your name, phone and email, to the contact person. They will approve it or get in touch.</p>
        <form method="post" action="adopt.php" onsubmit="return confirm(<?= e(json_encode('Send an adoption request for ' . $pet['name'] . '?')) ?>);">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int)$pet['id'] ?>">
          <label>Message to the contact person (optional)
            <textarea name="message" rows="4" maxlength="500" placeholder="Tell them a little about yourself, your home and why you'd like to adopt..."></textarea>
          </label>
          <button class="btn primary" type="submit" style="margin-top:12px;width:100%;padding:11px">Confirm Adoption Request</button>
        </form>
      </section>
    <?php elseif ($mine && $mine['status'] === 'pending'): ?>
      <section class="card adopt-box"><h3>Request sent ✅</h3>
        <p>You asked to adopt <?= e($pet['name']) ?> on <?= e($mine['created_at']) ?>. The contact person has been notified.</p>
        <p class="muted">You can also message them using the contact buttons. Track the status in <a href="account.php">My Account</a>.</p></section>
    <?php endif; ?>
  </div>
</main>

<?php if ($showPopup): ?>
<div id="sent-backdrop" class="pc-done-backdrop" role="dialog" aria-modal="true" aria-labelledby="sent-title">
  <div class="pc-done">
    <div class="pc-done-check">&#10003;</div>
    <h2 id="sent-title">Adoption Request Sent! &#127881;</h2>
    <p>Your request for <strong><?= e($pet['name']) ?></strong> has been sent to <strong><?= e($pet['contact_name'] ?: 'the contact person') ?></strong>.</p>
    <p class="pc-done-sub">They will review it and get back to you. You can also message them right now:</p>
    <div class="pc-done-actions">
      <?php if ($links['whatsapp']): ?><a href="<?= e($links['whatsapp']) ?>" target="_blank" rel="noopener">&#128172; WhatsApp</a><?php endif; ?>
      <?php if ($links['email']): ?><a href="<?= e($links['email']) ?>">&#9993;&#65039; Email</a><?php endif; ?>
      <?php if ($links['call']): ?><a href="<?= e($links['call']) ?>">&#128222; Call</a><?php endif; ?>
      <button id="sent-close" type="button">Close</button>
    </div>
  </div>
</div>
<script>
  (function () {
    var b = document.getElementById('sent-backdrop');
    function close() { b.remove(); }
    document.getElementById('sent-close').addEventListener('click', close);
    b.addEventListener('click', function (e) { if (e.target === b) close(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
  })();
</script>
<?php endif; ?>

<footer class="site-footer"><div class="wrap"><p>© Pet Cuddle 2025</p></div></footer>
<?php include 'chatbot_widget.php'; ?>
</body>
</html>
