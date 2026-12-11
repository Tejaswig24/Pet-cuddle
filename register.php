<?php
require 'config.php';
require 'pet_lib.php';
$user = require_user($conn);

$errors = [];
$v = pet_defaults();
// Pre-fill the contact person from the logged-in account (they can change it)
$v['contact_name'] = $user['name'];
$v['contact_phone'] = $user['phone'];
$v['contact_email'] = $user['email'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $v = pet_read_post($_POST, $errors);

    $imageName = '';
    if (!$errors) {
        $imageName = handle_image_upload($_FILES['image'] ?? [], $imgErr);
        if ($imageName === null) $errors[] = $imgErr;
    }

    if (!$errors) {
        $uid = (int)$user['id'];
        $stmt = $conn->prepare('INSERT INTO pets (name, species, breed, gender, age, size, color, city, description, vaccinated, neutered, good_with_kids, health_notes, contact_name, contact_phone, contact_email, owner_id, image)
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->bind_param('sssssssssiiissssis',
            $v['name'], $v['species'], $v['breed'], $v['gender'], $v['age'], $v['size'], $v['color'], $v['city'], $v['description'],
            $v['vaccinated'], $v['neutered'], $v['good_with_kids'], $v['health_notes'],
            $v['contact_name'], $v['contact_phone'], $v['contact_email'], $uid, $imageName);
        if ($stmt->execute()) {
            $_SESSION['registered'] = ['name' => $v['name'], 'species' => $v['species'], 'age' => $v['age']];
            header('Location: register.php'); exit;
        }
        delete_pet_image($imageName);
        $errors[] = 'Could not save the pet. Please try again.';
    }
}

// One-time "registration successful" popup data
$done = $_SESSION['registered'] ?? null;
unset($_SESSION['registered']);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1"/>
  <title>Register a Pet — Pet Cuddle</title>
  <link rel="stylesheet" href="<?= asset('css/style.css') ?>"/>
</head>
<body>
  <header class="site-header"><div class="wrap">
    <img src="images/logo.svg" alt="Pet Cuddle logo" style="width:140px;height:auto"/>
    <nav><?= nav_links() ?></nav>
  </div></header>

  <main class="wrap">
    <div class="card form-card" style="max-width:820px;margin:18px auto">
      <h2>Register a Pet</h2>
      <p class="muted">Tell adopters about the pet and who to contact. Fields marked * are required.</p>
      <?php show_flash(); ?>
      <?php foreach ($errors as $er): ?>
        <div class="notice" style="background:#ffecec;color:#a33"><?= e($er) ?></div>
      <?php endforeach; ?>

      <form method="post" enctype="multipart/form-data" onsubmit="return (typeof validateRegister !== 'function') || validateRegister();">
        <?= csrf_field() ?>
        <?php pet_form_fields($v); ?>

        <h3 class="form-section">Photo</h3>
        <label>Pet photo (optional, max 3 MB) <input type="file" name="image" accept=".png,.jpg,.jpeg,.gif,.webp"></label>

        <div style="display:flex;gap:12px;margin-top:18px">
          <button class="btn primary" type="submit">Register Pet</button>
          <a class="btn" href="index.php">Cancel</a>
        </div>
      </form>
    </div>
  </main>

  <footer class="site-footer"><div class="wrap"><p>© Pet Cuddle 2025</p></div></footer>
  <script src="<?= asset('js/script.js') ?>"></script>

  <?php if ($done): ?>
  <div id="reg-backdrop" class="pc-done-backdrop" role="dialog" aria-modal="true" aria-labelledby="reg-title">
    <div class="pc-done">
      <div class="pc-done-check">&#10003;</div>
      <h2 id="reg-title">Registration Successful! &#127881;</h2>
      <p><strong><?= e($done['name']) ?></strong> (<?= e($done['species']) ?>, <?= e($done['age']) ?>) has been registered.</p>
      <p class="pc-done-sub">They are now listed on the home page. You'll see adoption requests in <b>My Account</b>. &#128062;</p>
      <div class="pc-done-actions">
        <a href="index.php">View pets</a>
        <a href="account.php">My Account</a>
        <button id="reg-close" type="button">Register another</button>
      </div>
    </div>
  </div>
  <script>
    (function () {
      var b = document.getElementById('reg-backdrop');
      function close() { b.remove(); }
      document.getElementById('reg-close').addEventListener('click', close);
      b.addEventListener('click', function (e) { if (e.target === b) close(); });
      document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
    })();
  </script>
  <?php endif; ?>
<?php include 'chatbot_widget.php'; ?>
</body>
</html>
