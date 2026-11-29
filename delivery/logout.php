<?php
require __DIR__ . '/includes/init.php';
gk_delivery_boy_logout();
gk_safe_redirect('login.php');
