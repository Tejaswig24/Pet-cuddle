<?php
require 'config.php';

$availCount   = (int)($conn->query("SELECT COUNT(*) AS c FROM pets WHERE status = 'available'")->fetch_assoc()['c'] ?? 0);
$adoptedCount = (int)($conn->query('SELECT COUNT(*) AS c FROM adoption_records')->fetch_assoc()['c'] ?? 0);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1"/>
  <title>About — Pet Cuddle</title>
  <link rel="stylesheet" href="<?= asset('css/style.css') ?>"/>
</head>
<body>
  <header class="wrap header-inner">
    <div class="brand"><img src="images/logo.svg" alt="logo"></div>
    <nav><?= nav_links() ?></nav>
  </header>

  <main class="wrap">
    <?php show_flash(); ?>

    <section class="card about-hero" style="margin-top:18px">
      <div>
        <h2>Our Mission</h2>
        <p>To connect caring people with pets in need, creating safe, loving forever homes.</p>
        <p class="tagline" style="color:var(--accent);font-weight:700;margin-top:6px">"Adopt Love • Save a Life"</p>
      </div>
      <img class="about-img" src="images/cat.svg" alt="cat illustration"/>
    </section>

    <section class="card about-desc" style="margin-top:18px">
      <h2>About Pet Cuddle</h2>
      <p>Pet Cuddle is a warm, community-driven pet adoption platform dedicated to connecting loving families with animals in need of forever homes. We believe every pet deserves a safe, compassionate home where they can thrive.</p>
      <p>We carefully showcase each pet's story — including temperament, age, and special needs — to ensure the right match. Pet Cuddle makes it simple to register a pet, browse available companions, and complete an adoption while preserving transparency by recording adoption details.</p>
    </section>

    <section class="card stats" style="margin-top:18px">
      <h3>Impact at a glance</h3>
      <div class="stat-grid">
        <div class="stat"><strong><?= $availCount ?></strong><div>Pets Available</div></div>
        <div class="stat"><strong><?= $adoptedCount ?></strong><div>Adoptions Recorded</div></div>
        <div class="stat"><strong>15</strong><div>Rescue Partners</div></div>
      </div>
      <div class="chart-wrap"><canvas id="adoptionChart" style="width:100%;height:320px"></canvas></div>
    </section>

    <section class="card" style="margin-top:18px">
      <h3>Registered Pets</h3>
      <div class="pets-grid">
        <?php
          $res = $conn->query("SELECT * FROM pets WHERE status = 'available' ORDER BY created_at DESC");
          if ($res && $res->num_rows > 0):
            while ($row = $res->fetch_assoc()): ?>
          <article class="pet-card">
            <div class="imgwrap"><img src="<?= e(pet_image_url($row['image'], $row['species'])) ?>" alt="<?= e($row['name']) ?>"></div>
            <div class="body">
              <h3><?= e($row['name']) ?><span class="species"><?= e($row['species']) ?></span></h3>
              <p class="pet-meta">Age: <?= e($row['age']) ?></p>
              <p><?= e($row['description']) ?></p>
            </div>
          </article>
        <?php endwhile; else: ?>
          <p class="muted">No registered pets yet.</p>
        <?php endif; ?>
      </div>
    </section>

    <section class="card" style="margin-top:18px">
      <h3>Recent Adoption Feedback</h3>
      <?php
        $res = $conn->query('SELECT pet_name, adopter_name, adopter_feedback, adopted_at FROM adoption_records ORDER BY adopted_at DESC LIMIT 6');
        if ($res && $res->num_rows > 0): ?>
        <div style="display:flex;flex-direction:column;gap:12px">
          <?php while ($row = $res->fetch_assoc()): ?>
            <div style="background:#fff;padding:12px;border-radius:10px;box-shadow:0 6px 14px rgba(80,60,60,0.03)">
              <strong><?= e($row['adopter_name']) ?></strong> adopted <em><?= e($row['pet_name']) ?></em>
              <span style="color:var(--muted);font-size:12px;margin-left:8px"><?= e($row['adopted_at']) ?></span>
              <?php if (trim((string)$row['adopter_feedback']) !== ''): ?>
                <p style="margin-top:8px;color:var(--muted)"><?= nl2br(e($row['adopter_feedback'])) ?></p>
              <?php else: ?>
                <p style="margin-top:8px;color:var(--muted);font-style:italic">No feedback provided.</p>
              <?php endif; ?>
            </div>
          <?php endwhile; ?>
        </div>
      <?php else: ?>
        <p class="muted">No adoptions yet — encourage your adopters to leave feedback when adopting.</p>
      <?php endif; ?>
    </section>
  </main>

  <footer class="site-footer"><div class="wrap"><p>© Pet Cuddle 2025</p></div></footer>

  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script>
    fetch('chart_data.php').then(r => r.json()).then(json => {
      new Chart(document.getElementById('adoptionChart').getContext('2d'), {
        type: 'line',
        data: { labels: json.labels, datasets: [{ label: 'Adoptions', data: json.data, fill: true, tension: 0.3,
                backgroundColor: 'rgba(230,168,107,0.12)', borderColor: 'rgba(103,58,45,0.9)' }] },
        options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
      });
    }).catch(err => console.error(err));
  </script>
<?php include 'chatbot_widget.php'; ?>
</body>
</html>
