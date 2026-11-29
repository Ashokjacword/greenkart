<?php
require __DIR__ . '/bootstrap.php';

$member = gk_chat_member_api();
$conversation = gk_chat_conversation_for_member((int) $member['id'], false);
if (!$conversation) {
    gk_chat_json([
        'ok' => true,
        'conversation' => null,
        'messages' => [],
        'unread' => 0,
    ]);
}
$afterId = (int) ($_GET['after_id'] ?? 0);
gk_chat_json(gk_chat_member_payload($conversation, $member, $afterId));
