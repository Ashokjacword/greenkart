<?php
require __DIR__ . '/bootstrap.php';
gk_chat_admin_api();
gk_chat_admin_require_post();

$id = (int) ($_POST['conversation_id'] ?? 0);
$status = (string) ($_POST['status'] ?? '');
$conversation = gk_chat_get_conversation($id);
if (!$conversation) {
    gk_chat_json(['ok' => false, 'message' => 'That conversation could not be found.'], 404);
}
if (!gk_chat_set_status($id, $status)) {
    gk_chat_json(['ok' => false, 'message' => 'Could not update the conversation.'], 422);
}
$fresh = gk_chat_get_conversation($id);
gk_chat_json([
    'ok' => true,
    'status' => (string) ($fresh['status'] ?? $status),
    'message' => $status === 'closed' ? 'Conversation closed.' : 'Conversation reopened.',
]);
