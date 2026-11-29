<?php
require __DIR__ . '/bootstrap.php';
$admin = gk_chat_admin_api();
gk_chat_admin_require_post();

$adminId = gk_chat_admin_id($admin);
if ($adminId < 1) {
    gk_chat_json(['ok' => false, 'message' => 'The admin account could not be verified.'], 403);
}
if (!gk_chat_rate_ok('admin_' . $adminId, 20, 30)) {
    gk_chat_json(['ok' => false, 'message' => 'Please wait a moment before sending more messages.'], 429);
}

$id = (int) ($_POST['conversation_id'] ?? 0);
$conversation = gk_chat_get_conversation($id);
if (!$conversation) {
    gk_chat_json(['ok' => false, 'message' => 'That conversation could not be found.'], 404);
}

$result = gk_chat_send($id, 'admin', $adminId, $_POST['message'] ?? '');
if (empty($result['ok'])) {
    gk_chat_json(['ok' => false, 'message' => $result['message']], 422);
}

gk_chat_touch_presence($id, 'admin');
gk_chat_json([
    'ok' => true,
    'item' => $result['item'],
    'unread_total' => gk_chat_unread_for_admin(),
]);
