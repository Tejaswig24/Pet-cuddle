<?php
require 'config.php';
require 'pet_lib.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: index.php'); exit; }
$user = require_user($conn);
csrf_check();

$id      = intval($_POST['id'] ?? 0);
$message = mb_substr(trim($_POST['message'] ?? ''), 0, 500);
$back    = 'pet.php?id=' . $id;

$st = $conn->prepare("SELECT * FROM pets WHERE id = ? AND status = 'available' LIMIT 1");
$st->bind_param('i', $id);
$st->execute();
$pet = $st->get_result()->fetch_assoc();

if (!$pet) { flash('Sorry, this pet is no longer available.'); header('Location: index.php'); exit; }
if ($pet['owner_id'] !== null && (int)$pet['owner_id'] === (int)$user['id']) {
    flash("This is your own listing, so you can't adopt it."); header('Location: ' . $back); exit;
}

// Already has an open request?
$dup = $conn->prepare("SELECT id FROM adoption_requests WHERE pet_id = ? AND requester_id = ? AND status = 'pending' LIMIT 1");
$dup->bind_param('ii', $id, $user['id']);
$dup->execute();
if ($dup->get_result()->num_rows > 0) { flash('You have already sent a request for this pet. The contact person will get back to you.'); header('Location: ' . $back); exit; }

// Simple daily limit against spam
$cnt = $conn->prepare('SELECT COUNT(*) AS c FROM adoption_requests WHERE requester_id = ? AND created_at > (NOW() - INTERVAL 1 DAY)');
$cnt->bind_param('i', $user['id']);
$cnt->execute();
if ((int)$cnt->get_result()->fetch_assoc()['c'] >= 10) { flash('You have reached today\'s limit of 10 adoption requests. Please try again tomorrow.'); header('Location: ' . $back); exit; }

$ins = $conn->prepare('INSERT INTO adoption_requests (pet_id, pet_name, requester_id, requester_name, requester_email, requester_phone, message) VALUES (?, ?, ?, ?, ?, ?, ?)');
$ins->bind_param('isissss', $id, $pet['name'], $user['id'], $user['name'], $user['email'], $user['phone'], $message);
if (!$ins->execute()) { flash('Could not send your request. Please try again.'); header('Location: ' . $back); exit; }
$reqId = (int)$conn->insert_id;

// Message the contact person by email (optional, see MAIL_ENABLED in config.php).
// The request is also waiting in their account / the admin dashboard.
notify_email($pet['contact_email'], 'New adoption request for ' . $pet['name'],
    "Hi {$pet['contact_name']},\n\n{$user['name']} would like to adopt {$pet['name']} (listed on Pet Cuddle).\n\n"
    . "Phone: {$user['phone']}\nEmail: {$user['email']}\n"
    . ($message !== '' ? "\nMessage:\n$message\n" : '')
    . "\nPlease log in to Pet Cuddle to approve or decline this request.");

$_SESSION['req_sent'] = ['pet' => $id, 'msg' => $message];
header('Location: ' . $back);
exit;
