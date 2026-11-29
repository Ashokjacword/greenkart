<?php
require_once dirname(__DIR__) . '/includes/data.php';
if (gk_delivery_boy_user()) {
    gk_safe_redirect('dashboard.php');
}
gk_safe_redirect('login.php');
