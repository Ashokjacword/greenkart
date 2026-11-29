<?php
require __DIR__ . '/bootstrap.php';
gk_chat_admin_api();

$id = (int) ($_GET['conversation_id'] ?? 0);
$conversation = gk_chat_get_conversation($id);
if (!$conversation) {
    gk_chat_json(['ok' => false, 'message' => 'That conversation could not be found.'], 404);
}
$afterId = (int) ($_GET['after_id'] ?? 0);
gk_chat_json(gk_chat_admin_payload($conversation, $afterId));
