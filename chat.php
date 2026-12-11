<?php
require 'config.php';
require 'chatbot_lib.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function chat_out($arr, $code = 200) {
    http_response_code($code);
    echo json_encode($arr, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') chat_out(['reply' => 'POST only.'], 405);

$in = json_decode(file_get_contents('php://input'), true);
if (!is_array($in)) chat_out(['reply' => 'Bad request.'], 400);

$token = $in['csrf'] ?? '';
$sessTok = $_SESSION['csrf'] ?? '';
if (!is_string($token) || $token === '' || $sessTok === '' || !hash_equals($sessTok, $token))
    chat_out(['reply' => 'Your session expired. Please refresh the page and try again.'], 403);

// Rate limit: 15 messages per minute per session
$now  = time();
$hits = array_values(array_filter($_SESSION['chat_hits'] ?? [], function ($t) use ($now) { return $t > $now - 60; }));
if (count($hits) >= 15) chat_out(['reply' => "You're chatting fast! Please wait a few seconds and try again."], 429);
$hits[] = $now;
$_SESSION['chat_hits'] = $hits;

$msg = mb_substr(trim((string)($in['message'] ?? '')), 0, 500);
$pets = chat_pets($conn);
$history = $_SESSION['chat_hist'] ?? [];

$result = chat_reply_rules($msg, $pets);

if ($msg !== '' && CHATBOT_API_KEY !== '') {
    session_write_close();                 // don't lock the session during the API call
    $ai = chat_reply_ai($msg, $pets, $history);
    session_start();
    if ($ai !== null) {
        $result['reply'] = $ai;
        $history[] = ['role' => 'user', 'content' => $msg];
        $history[] = ['role' => 'assistant', 'content' => $ai];
        $_SESSION['chat_hist'] = array_slice($history, -10);
    }
}

chat_out($result);
