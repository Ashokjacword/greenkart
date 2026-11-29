<?php

require_once dirname(__DIR__, 2) . '/includes/data.php';
require_once dirname(__DIR__, 2) . '/includes/icons.php';
require_once __DIR__ . '/layout.php';

function gk_admin_user()
{
    $admin = $_SESSION['gk_admin'] ?? null;
    return is_array($admin) ? $admin : null;
}

function gk_admin_require()
{
    if (!gk_admin_user()) {
        gk_safe_redirect('login.php');
    }
}

function gk_admin_flash($type, $message)
{
    $_SESSION['gk_admin_flash'] = ['type' => $type, 'message' => $message];
}

function gk_admin_take_flash()
{
    if (empty($_SESSION['gk_admin_flash']) || !is_array($_SESSION['gk_admin_flash'])) {
        return null;
    }
    $flash = $_SESSION['gk_admin_flash'];
    unset($_SESSION['gk_admin_flash']);
    return $flash;
}

function gk_admin_posted()
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function gk_admin_begin($fallback = '')
{
    gk_admin_require();
    if (gk_admin_posted() && !gk_csrf_ok()) {
        gk_admin_flash('error', 'The form expired. Please try again.');
        gk_safe_redirect($fallback !== '' ? $fallback : basename($_SERVER['SCRIPT_NAME']));
    }
}

function gk_admin_img($file)
{
    $file = gk_safe_image($file);
    if ($file === '') {
        return '';
    }
    return '../assets/images/' . $file;
}

function gk_admin_slice($rows, $per = 8)
{
    $total = count($rows);
    $pages = max(1, (int) ceil($total / $per));
    $page = min(max(1, (int) ($_GET['page'] ?? 1)), $pages);
    $offset = ($page - 1) * $per;
    return [
        'rows' => array_slice($rows, $offset, $per),
        'page' => $page,
        'pages' => $pages,
        'total' => $total,
        'from' => $total ? $offset + 1 : 0,
        'to' => min($total, $offset + $per),
    ];
}

function gk_admin_query()
{
    return strtolower(trim($_GET['q'] ?? ''));
}

function gk_admin_status($allowed)
{
    $status = $_GET['status'] ?? 'all';
    return in_array($status, $allowed, true) ? $status : 'all';
}

function gk_admin_image_upload($field, &$errors, $label)
{
    $upload = gk_upload_image($field);
    if ($upload === false) {
        $errors[] = $label . ' must be a JPG, PNG, WEBP, or GIF under 2 MB.';
        return null;
    }
    return $upload;
}
