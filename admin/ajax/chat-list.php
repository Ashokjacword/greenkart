<?php
require __DIR__ . '/bootstrap.php';
gk_chat_admin_api();

$query = trim((string) ($_GET['q'] ?? ''));
$unreadOnly = (($_GET['unread'] ?? '') === '1');
gk_chat_json([
    'ok' => true,
    'conversations' => gk_chat_inbox($query, $unreadOnly),
    'unread_total' => gk_chat_unread_for_admin(),
]);
