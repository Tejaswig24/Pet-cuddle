<?php
require 'config.php';
require 'pet_lib.php';
if (!is_admin()) { header('Location: admin.php'); exit; }

$id = intval($_GET['id'] ?? $_POST['id'] ?? 0);
$st = $conn->prepare('SELECT * FROM pets WHERE id = ? LIMIT 1');
$st->bind_param('i', $id);
$st->execute();
$pet = $st->get_result()->fetch_assoc();
if (!$pet) { flash('Pet not found.'); header('Location: admin.php'); exit; }

$errors = [];
$v = array_intersect_key($pet, pet_defaults());
$status = $pet['status'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $v = pet_read_post($_POST, $errors);
    $status = $_POST['status'] ?? 'available';
    if (!in_array($status, ['available', 'adopted'], true)) $errors[] = 'Invalid status.';

    $newImage = '';
    if (!$errors) {
        $newImage = handle_image_upload($_FILES['image'] ?? [], $imgErr);
        if ($newImage === null) $errors[] = $imgErr;
    }

    if (!$errors) {
        $image = $newImage !== '' ? $newImage : $pet['image'];
        $up = $conn->prepare('UPDATE pets SET name=?, species=?, breed=?, gender=?, age=?, size=?, color=?, city=?, description=?, vaccinated=?, neutered=?, good_with_kids=?, health_notes=?, contact_name=?, contact_phone=?, contact_email=?, image=?, status=? WHERE id=?');
        $up->bind_param('sssssssssiiissssssi',
            $v['name'], $v['species'], $v['breed'], $v['gender'], $v['age'], $v['size'], $v['color'], $v['city'], $v['description'],
            $v['vaccinated'], $v['neutered'], $v['good_with_kids'], $v['health_notes'],
            $v['contact_name'], $v['contact_phone'], $v['contact_email'], $image, $status, $id);
        if ($up->execute()) {
            if ($newImage !== '' && $pet['image'] !== $newImage) delete_pet_image($pet['image']);
            flash('Pet updated.');
            header('Location: admin.php'); exit;
        }
        if ($newImage !== '') delete_pet_image($newImage);
        $errors[] = 'Could not update the pet.';
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1"/>
  <title>Edit Pet — Pet Cuddle</title>
  <link rel="stylesheet" href="<?= asset('css/style.css') ?>"/>
</head>
<body>
<header class="site-header"><div class="wrap">
  <img src="images/logo.svg" alt="Pet Cuddle logo" style="width:140px"/>
  <nav><?= nav_links() ?></nav>
</div></header>

<main class="wrap">
  <div class="card form-card" style="max-width:820px;margin:18px auto">
    <h2>Edit <?= e($pet['name']) ?></h2>
    <?php foreach ($errors as $er): ?>
      <div class="notice" style="background:#ffecec;color:#a33"><?= e($er) ?></div>
    <?php endforeach; ?>

    <form method="post" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= (int)$pet['id'] ?>">
      <?php pet_form_fields($v); ?>

      <h3 class="form-section">Status &amp; photo</h3>
      <label>Status
        <select name="status">
          <option value="available" <?= $status === 'available' ? 'selected' : '' ?>>available</option>
          <option value="adopted" <?= $status === 'adopted' ? 'selected' : '' ?>>adopted</option>
        </select>
      </label>
      <p>Current image:<br>
        <img src="<?= e(pet_image_url($pet['image'], $pet['species'])) ?>" alt="" style="max-width:160px;border-radius:8px;margin-top:6px">
      </p>
      <label>Replace image (optional, max 3 MB) <input type="file" name="image" accept=".png,.jpg,.jpeg,.gif,.webp"></label>
      <div style="display:flex;gap:12px;margin-top:18px">
        <button class="btn primary" type="submit">Save changes</button>
        <a class="btn" href="admin.php">Cancel</a>
      </div>
    </form>
  </div>
</main>
<footer class="site-footer"><div class="wrap"><p>© Pet Cuddle 2025</p></div></footer>
</body>
</html>
