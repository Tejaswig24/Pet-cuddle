<?php
require 'config.php';
if (!is_admin()) { header('Location: admin.php'); exit; }

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="adoption_records.csv"');

// Stop spreadsheet formula injection (cells starting with = + - @)
function csv_safe($v) {
    $v = (string)$v;
    return ($v !== '' && strpos("=+-@\t\r", $v[0]) !== false) ? "'" . $v : $v;
}

$out = fopen('php://output', 'w');
fputcsv($out, ['pet_id','pet_name','adopter_ip','adopter_name','adopter_feedback','adopted_at']);

$res = $conn->query('SELECT pet_id, pet_name, adopter_ip, adopter_name, adopter_feedback, adopted_at FROM adoption_records ORDER BY adopted_at DESC');
while ($res && $row = $res->fetch_assoc()) {
    fputcsv($out, [
        $row['pet_id'], csv_safe($row['pet_name']), $row['adopter_ip'],
        csv_safe($row['adopter_name']), csv_safe($row['adopter_feedback']), $row['adopted_at']
    ]);
}
fclose($out);
exit;
