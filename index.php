<?php
require 'config.php';

$q       = trim($_GET['q'] ?? '');
$species = trim($_GET['species'] ?? '');

$sql = "SELECT id, name, species, breed, gender, age, city, description, image FROM pets WHERE status = 'available'";
$types = ''; $params = [];
if ($q !== '') {
    $sql .= ' AND (name LIKE ? OR description LIKE ? OR breed LIKE ? OR city LIKE ?)';
    $like = '%' . $q . '%';
    $types .= 'ssss'; array_push($params, $like, $like, $like, $like);
}
if ($species !== '') {
    $sql .= ' AND species = ?';
    $types .= 's'; $params[] = $species;
}
$sql .= ' ORDER BY created_at DESC';

$stmt = $conn->prepare($sql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$res = $stmt->get_result();
$total = $res ? $res->num_rows : 0;

// Featured pet for the hero card: a random available pet whose photo file exists
$hero = null;
$hr = $conn->query("SELECT name, species, image FROM pets WHERE status = 'available' AND image <> '' ORDER BY RAND() LIMIT 10");
while ($hr && $row = $hr->fetch_assoc()) {
    if (is_file(__DIR__ . '/images/' . basename($row['image']))) { $hero = $row; break; }
}

$speciesList = $conn->query("SELECT DISTINCT species FROM pets WHERE status = 'available' ORDER BY species");
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Pet Cuddle — Home</title>
  <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
</head>
<body>
  <header class="wrap header-inner">
    <div class="brand">
      <img src="images/logo.svg" alt="Pet Cuddle logo" style="width:280px;height:100px"/>
    </div>
    <nav><?= nav_links() ?></nav>
  </header>

  <main class="wrap">
    <?php show_flash(); ?>

    <section class="hero">
      <div class="hero-card">
        <h1>Find a warm companion today</h1>
        <p>All pets shown are registered by our community. Click <strong>Adopt Now</strong> to see the pet's full story and contact details, then send an adoption request to the person looking after them.</p>
        <?php if (!is_user()): ?>
          <p><a class="btn primary" href="signup.php">Create an account</a> <a class="btn" href="login.php">Log in</a></p>
        <?php endif; ?>
      </div>
      <div class="hero-card">
        <?php if ($hero): ?>
          <img src="images/<?= e(basename($hero['image'])) ?>" alt="Featured pet: <?= e($hero['name']) ?>">
        <?php else: ?>
          <img src="images/dog.svg" alt="Pet illustration">
        <?php endif; ?>
      </div>
    </section>

    <section style="margin-top:18px">
      <h2>Available Pets</h2>

      <form method="get" action="index.php" style="display:flex;gap:10px;flex-wrap:wrap;margin:12px 0">
        <input type="search" name="q" placeholder="Search by name, breed, city or description" value="<?= e($q) ?>"
               style="flex:1;min-width:200px;padding:8px;border-radius:6px;border:1px solid #ddd">
        <select name="species" style="padding:8px;border-radius:6px;border:1px solid #ddd">
          <option value="">All species</option>
          <?php while ($speciesList && $s = $speciesList->fetch_assoc()): ?>
            <option value="<?= e($s['species']) ?>" <?= $s['species'] === $species ? 'selected' : '' ?>><?= e($s['species']) ?></option>
          <?php endwhile; ?>
        </select>
        <button class="btn primary" type="submit">Search</button>
        <?php if ($q !== '' || $species !== ''): ?><a class="btn" href="index.php">Clear</a><?php endif; ?>
      </form>

      <?php if ($q !== '' || $species !== ''): ?>
        <p class="muted"><?= (int)$total ?> pet<?= $total === 1 ? '' : 's' ?> found</p>
      <?php endif; ?>

      <div class="pets-grid">
        <?php if ($res && $total > 0): while ($row = $res->fetch_assoc()):
            $meta = array_filter([$row['breed'], $row['gender'], $row['age'], $row['city']], function ($x) { return trim((string)$x) !== ''; }); ?>
          <article class="pet-card">
            <div class="imgwrap"><img src="<?= e(pet_image_url($row['image'], $row['species'])) ?>" alt="<?= e($row['name']) ?>"></div>
            <div class="body">
              <h3><?= e($row['name']) ?><span class="species"><?= e($row['species']) ?></span></h3>
              <p class="pet-meta"><?= e(implode(' · ', $meta)) ?></p>
              <p><?= e(mb_strimwidth((string)$row['description'], 0, 110, '…')) ?></p>
              <div class="actions">
                <a class="adopt-btn" href="pet.php?id=<?= (int)$row['id'] ?>">Adopt Now</a>
              </div>
            </div>
          </article>
        <?php endwhile; else: ?>
          <p class="muted">No pets available right now. Try a different search, or register a pet.</p>
        <?php endif; ?>
      </div>
    </section>
  </main>

  <footer class="site-footer">
    <div class="wrap"><p>© Pet Cuddle 2025</p></div>
  </footer>

  <script src="<?= asset('js/script.js') ?>"></script>
<?php include 'chatbot_widget.php'; ?>
</body>
</html>
