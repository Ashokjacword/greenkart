<?php
require __DIR__ . '/bootstrap.php';

$member = gk_chat_member_api();
gk_chat_json([
    'ok' => true,
    'unread' => gk_chat_unread_for_member((int) $member['id']),
]);
