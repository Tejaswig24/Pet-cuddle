<?php
require 'config.php';
header('Content-Type: application/json');

// One query for the last 12 months instead of 12 separate queries
$start = new DateTime('first day of this month 00:00:00');
$start->modify('-11 months');
$from = $start->format('Y-m-d H:i:s');

$counts = [];
$stmt = $conn->prepare("SELECT DATE_FORMAT(adopted_at, '%Y-%m') AS ym, COUNT(*) AS cnt FROM adoption_records WHERE adopted_at >= ? GROUP BY ym");
if ($stmt) {
    $stmt->bind_param('s', $from);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($r = $res->fetch_assoc()) $counts[$r['ym']] = (int)$r['cnt'];
}

$labels = []; $data = [];
$d = clone $start;
for ($i = 0; $i < 12; $i++) {
    $labels[] = $d->format('M Y');
    $data[]   = $counts[$d->format('Y-m')] ?? 0;
    $d->modify('+1 month');
}
echo json_encode(['labels' => $labels, 'data' => $data]);
