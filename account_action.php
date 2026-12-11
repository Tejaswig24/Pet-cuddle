<?php
require 'config.php';
require 'pet_lib.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: account.php'); exit; }
$user = require_user($conn);
csrf_check();

$action = $_POST['action'] ?? '';
$id     = intval($_POST['id'] ?? 0);

if ($id <= 0) { flash('Invalid request.'); header('Location: account.php'); exit; }

if ($action === 'approve' || $action === 'decline') {
    [$ok, $msg] = request_decide($conn, $id, $action, (int)$user['id'], false);
    flash($msg);
} elseif ($action === 'cancel') {
    $uid = (int)$user['id'];
    $st = $conn->prepare("UPDATE adoption_requests SET status = 'cancelled', decided_at = NOW() WHERE id = ? AND requester_id = ? AND status = 'pending'");
    $st->bind_param('ii', $id, $uid);
    $st->execute();
    flash($st->affected_rows > 0 ? 'Request cancelled.' : 'That request can no longer be cancelled.');
} else {
    flash('Unknown action.');
}
header('Location: account.php');
exit;
