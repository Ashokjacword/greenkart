<?php
require __DIR__ . '/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    gk_chat_json(['ok' => false, 'message' => 'Use POST to send a message.'], 405);
}

$member = gk_chat_member_api();
if (!gk_csrf_ok()) {
    gk_chat_json(['ok' => false, 'message' => 'The form expired. Refresh and try again.'], 403);
}
if (!gk_chat_rate_ok('member_' . (int) $member['id'])) {
    gk_chat_json(['ok' => false, 'message' => 'Please wait a moment before sending more messages.'], 429);
}

$conversation = gk_chat_conversation_for_member((int) $member['id'], true);
if (!$conversation) {
    gk_chat_json(['ok' => false, 'message' => 'Could not open the chat.'], 500);
}

$result = gk_chat_send((int) $conversation['id'], 'member', (int) $member['id'], $_POST['message'] ?? '');
if (empty($result['ok'])) {
    gk_chat_json(['ok' => false, 'message' => $result['message']], 422);
}

gk_chat_touch_presence((int) $conversation['id'], 'member');
gk_chat_json([
    'ok' => true,
    'item' => $result['item'],
    'unread' => gk_chat_unread_for_member((int) $member['id']),
    'conversation' => [
        'id' => (int) $conversation['id'],
        'status' => 'open',
    ],
]);
