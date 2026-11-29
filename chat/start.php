<?php
require __DIR__ . '/bootstrap.php';

$member = gk_chat_member_api();
$conversation = gk_chat_conversation_for_member((int) $member['id'], true);
if (!$conversation) {
    gk_chat_json(['ok' => false, 'message' => 'Could not open the chat.'], 500);
}
gk_chat_json(gk_chat_member_payload($conversation, $member, 0));
