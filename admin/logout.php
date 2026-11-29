<?php
require __DIR__ . '/includes/init.php';

if (!gk_admin_user()) {
    gk_safe_redirect('login.php');
}
if (gk_admin_posted() && gk_csrf_ok()) {
    unset($_SESSION['gk_admin']);
    session_regenerate_id(true);
    gk_admin_flash('success', 'You have signed out.');
    gk_safe_redirect('login.php');
}
gk_safe_redirect('index.php');
