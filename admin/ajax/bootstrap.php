<?php

require_once dirname(__DIR__) . '/includes/init.php';

function gk_chat_admin_api()
{
    if (!gk_admin_user()) {
        gk_chat_json(['ok' => false, 'auth' => false, 'message' => 'Admin sign-in is required.'], 401);
    }
    return gk_admin_user();
}

function gk_chat_admin_require_post()
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        gk_chat_json(['ok' => false, 'message' => 'Use POST for this action.'], 405);
    }
    if (!gk_csrf_ok()) {
        gk_chat_json(['ok' => false, 'message' => 'The form expired. Refresh and try again.'], 403);
    }
}
