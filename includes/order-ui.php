<?php

function gk_order_image_html($image, $alt = '')
{
    $file = gk_safe_image($image ?? '');
    if ($file !== '' && is_file(dirname(__DIR__) . '/assets/images/' . $file)) {
        return '<img src="' . gk_e(gk_img($file)) . '" alt="' . gk_e($alt) . '">';
    }
    return '<span class="gk-order-thumb" aria-hidden="true">' . gk_icon('leaf') . '</span>';
}

function gk_order_badge($status, $type = 'status')
{
    $status = preg_replace('/[^a-z_]/', '', strtolower((string) $status));
    if ($status === '') {
        $status = 'pending';
    }
    $label = $type === 'payment' ? gk_payment_status_label($status) : gk_order_status_label($status);
    return '<span class="gk-badge gk-badge-' . gk_e($status) . '">' . gk_e($label) . '</span>';
}

function gk_order_tracker($status)
{
    $steps = gk_order_progress_steps($status);
    $cancelled = ((string) $status) === 'cancelled';
    echo '<div class="gk-order-track' . ($cancelled ? ' is-cancelled' : '') . '" aria-label="Order progress">';
    foreach ($steps as $step) {
        echo '<div class="gk-order-step is-' . gk_e($step['state']) . '">' . gk_e($step['label']) . '</div>';
    }
    echo '</div>';
}
