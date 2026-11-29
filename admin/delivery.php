<?php
require __DIR__ . '/includes/init.php';
gk_admin_begin('delivery.php');

$deliveryRateInput = null;
$errors = [];
if (gk_admin_posted() && ($_POST['admin_action'] ?? '') === 'save_rate') {
    $deliveryRateInput = trim((string) ($_POST['delivery_per_km'] ?? ''));
    $parsed = gk_delivery_parse_rate($deliveryRateInput);
    if ($parsed === null) {
        $errors[] = 'Enter a delivery rate such as 5.00, 10, or 15.';
    } else {
        $ok = gk_save_content(['delivery_per_km' => $parsed]);
        if ($ok) {
            gk_log_admin('Set delivery rate to ₹' . $parsed . ' per KM');
        }
        gk_admin_flash($ok ? 'success' : 'error', $ok ? 'Delivery rate saved. New orders will use ' . gk_delivery_rate_text($parsed) . '.' : 'Could not save the delivery rate.');
        gk_safe_redirect('delivery.php');
    }
}

gk_admin_open('Delivery Charge Settings', 'delivery', [['Shop', 'orders.php'], ['Delivery Charge Settings', '']]);
gk_admin_errors($errors);
require __DIR__ . '/includes/delivery-rate-form.php';
gk_admin_close();
