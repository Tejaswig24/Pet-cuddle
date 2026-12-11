<?php
require 'config.php';
require 'pet_lib.php';
require 'auth_lib.php';
if (!is_admin()) { header('Location: admin.php'); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: admin.php'); exit; }
csrf_check();

$action = $_POST['action'] ?? '';
$id     = intval($_POST['id'] ?? 0);

if ($id <= 0) { flash('Invalid ID.'); header('Location: admin.php'); exit; }

switch ($action) {
    case 'set_status':
        $status = $_POST['status'] ?? '';
        if (!in_array($status, ['available', 'adopted'], true)) { flash('Invalid status.'); break; }
        $st = $conn->prepare('UPDATE pets SET status = ? WHERE id = ?');
        $st->bind_param('si', $status, $id);
        $st->execute();
        flash('Pet marked as ' . $status . '.');
        break;

    case 'delete_pet':
        $st = $conn->prepare('SELECT image FROM pets WHERE id = ? LIMIT 1');
        $st->bind_param('i', $id);
        $st->execute();
        $row = $st->get_result()->fetch_assoc();
        if ($row) {
            $del = $conn->prepare('DELETE FROM pets WHERE id = ?');
            $del->bind_param('i', $id);
            if ($del->execute()) {
                $dr = $conn->prepare('DELETE FROM adoption_requests WHERE pet_id = ?');
                $dr->bind_param('i', $id);
                $dr->execute();
                delete_pet_image($row['image']);
                flash('Pet deleted.');
            } else {
                flash('Could not delete the pet.');
            }
        } else {
            flash('Pet not found.');
        }
        break;

    case 'approve_request':
    case 'decline_request':
        [$ok, $msg] = request_decide($conn, $id, $action === 'approve_request' ? 'approve' : 'decline', 0, true);
        flash($msg);
        break;

    case 'user_reset_link':
        $st = $conn->prepare('SELECT name FROM users WHERE id = ? LIMIT 1');
        $st->bind_param('i', $id);
        $st->execute();
        $cu = $st->get_result()->fetch_assoc();
        $raw = $cu ? create_reset_token($conn, $id, 60 * 24) : '';
        flash($raw !== ''
            ? 'Password reset link for ' . $cu['name'] . ' (single use, valid 24 hours). Send it to them: ' . reset_url($raw)
            : 'Could not create a reset link.');
        break;

    case 'delete_record':
        $st = $conn->prepare('DELETE FROM adoption_records WHERE id = ?');
        $st->bind_param('i', $id);
        $st->execute();
        flash('Adoption record deleted.');
        break;

    default:
        flash('Unknown action.');
}
header('Location: admin.php');
exit;
