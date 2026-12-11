<?php
// Password helpers: validation, reset tokens, links.

function password_error($new, $confirm) {
    if (strlen($new) < 8)   return 'The new password must be at least 8 characters.';
    if (strlen($new) > 128) return 'The new password is too long (max 128 characters).';
    if ($new !== $confirm)  return 'The new passwords do not match.';
    return '';
}

function is_localhost() {
    return in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
}

// No email set up, and the visitor is on the same computer as the server (local testing):
// show the reset link on screen. On a real website this is never shown.
function reset_link_on_screen() { return !MAIL_ENABLED && is_localhost(); }

// Emailing a reset link needs working mail AND a fixed SITE_URL (so a forged Host header can't poison the link)
function reset_mail_possible() { return MAIL_ENABLED && SITE_URL !== ''; }

function reset_url($raw) {
    if (SITE_URL !== '') {
        $base = rtrim(SITE_URL, '/');
    } else {
        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        $host  = $_SERVER['HTTP_HOST'] ?? 'localhost';
        if (!preg_match('/^[a-z0-9.\-:\[\]]+$/i', $host)) $host = 'localhost';
        $dir   = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
        $base  = ($https ? 'https' : 'http') . '://' . $host . $dir;
    }
    return $base . '/reset_password.php?token=' . $raw;
}

// Creates a single-use token (only its hash is stored). Returns the raw token, or '' on failure.
function create_reset_token($conn, $userId, $minutes) {
    $userId  = (int)$userId;
    $minutes = (int)$minutes;
    $raw  = bin2hex(random_bytes(32));
    $hash = hash('sha256', $raw);

    $del = $conn->prepare('DELETE FROM password_resets WHERE user_id = ?');
    $del->bind_param('i', $userId);
    $del->execute();

    $ins = $conn->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL ? MINUTE))');
    $ins->bind_param('isi', $userId, $hash, $minutes);
    return $ins->execute() ? $raw : '';
}

// Returns the matching, unused, unexpired reset (with the user's name), or null
function find_reset($conn, $raw) {
    if (!is_string($raw) || !preg_match('/^[a-f0-9]{64}$/', $raw)) return null;
    $hash = hash('sha256', $raw);
    $st = $conn->prepare('SELECT pr.id, pr.user_id, u.name FROM password_resets pr JOIN users u ON u.id = pr.user_id
                          WHERE pr.token_hash = ? AND pr.used_at IS NULL AND pr.expires_at > NOW() LIMIT 1');
    $st->bind_param('s', $hash);
    $st->execute();
    return $st->get_result()->fetch_assoc() ?: null;
}

function set_user_password($conn, $userId, $new) {
    $userId = (int)$userId;
    $hash = password_hash($new, PASSWORD_DEFAULT);
    $up = $conn->prepare('UPDATE users SET pwdhash = ? WHERE id = ?');
    $up->bind_param('si', $hash, $userId);
    $ok = $up->execute();
    if ($ok) {
        $del = $conn->prepare('DELETE FROM password_resets WHERE user_id = ?');   // old reset links stop working
        $del->bind_param('i', $userId);
        $del->execute();
    }
    return $ok;
}
