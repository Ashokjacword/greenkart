<?php

require_once dirname(__DIR__, 2) . '/includes/data.php';
require_once dirname(__DIR__, 2) . '/includes/icons.php';
require_once dirname(__DIR__, 2) . '/includes/order-ui.php';
require_once __DIR__ . '/layout.php';

function gk_delivery_portal_flash($type, $message)
{
    $_SESSION['gk_delivery_flash'] = ['type' => $type, 'message' => $message];
}

function gk_delivery_portal_take_flash()
{
    if (empty($_SESSION['gk_delivery_flash']) || !is_array($_SESSION['gk_delivery_flash'])) {
        return null;
    }
    $flash = $_SESSION['gk_delivery_flash'];
    unset($_SESSION['gk_delivery_flash']);
    return $flash;
}

function gk_delivery_portal_posted()
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function gk_delivery_portal_begin($fallback = 'dashboard.php')
{
    gk_delivery_boy_require();
    if (gk_delivery_portal_posted() && !gk_csrf_ok()) {
        gk_delivery_portal_flash('error', 'The form expired. Please try again.');
        gk_safe_redirect($fallback);
    }
}
