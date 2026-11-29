<?php

require_once dirname(__DIR__) . '/includes/data.php';

function gk_chat_member_api()
{
    $member = gk_current_member();
    if (!$member) {
        gk_chat_json(['ok' => false, 'auth' => false, 'message' => 'Sign in to chat with GreenKart Support.'], 401);
    }
    return $member;
}
