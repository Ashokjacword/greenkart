<?php

function gk_delivery_portal_head($title)
{
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">';
    echo '<meta name="theme-color" content="#075B35">';
    echo '<title>' . gk_e($title) . ' | GreenKart Delivery</title>';
    echo '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>';
    echo '<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">';
    echo '<link rel="stylesheet" href="../assets/css/delivery-portal.css"></head>';
}

function gk_delivery_portal_open($title, $active = 'dashboard')
{
    $boy = gk_delivery_boy_user();
    gk_delivery_portal_head($title);
    echo '<body class="dp-body"><header class="dp-top">';
    echo '<a class="dp-brand" href="dashboard.php"><strong>GreenKart</strong><span>Delivery</span></a>';
    if ($boy) {
        echo '<div class="dp-user"><strong>' . gk_e($boy['name']) . '</strong><a href="logout.php">Logout</a></div>';
    }
    echo '</header>';
    if ($boy) {
        echo '<nav class="dp-nav">';
        $links = [
            'dashboard' => ['dashboard.php', 'Home'],
            'orders' => ['my-orders.php', 'My Orders'],
            'history' => ['my-orders.php?view=history', 'History'],
        ];
        foreach ($links as $key => $link) {
            $class = $active === $key ? ' class="is-active"' : '';
            echo '<a' . $class . ' href="' . gk_e($link[0]) . '">' . gk_e($link[1]) . '</a>';
        }
        echo '</nav>';
    }
    echo '<main class="dp-main">';
    $flash = gk_delivery_portal_take_flash();
    if ($flash) {
        $type = (($flash['type'] ?? '') === 'error') ? 'error' : 'success';
        echo '<div class="dp-flash dp-flash-' . $type . '"><p>' . gk_e($flash['message'] ?? '') . '</p></div>';
    }
}

function gk_delivery_portal_close()
{
    echo '</main><footer class="dp-foot"><p>GreenKart delivery portal</p></footer></body></html>';
}

function gk_delivery_portal_order_card($order)
{
    $maps = gk_delivery_maps_url($order);
    $call = gk_delivery_phone_href($order['phone'] ?? '');
    echo '<article class="dp-card">';
    echo '<div class="dp-card-top"><div><p class="dp-kicker">' . gk_e($order['placed_on'] !== '' ? $order['placed_on'] : gk_format_when($order['created_at'] ?? '')) . '</p>';
    echo '<h2>' . gk_e($order['id']) . '</h2></div>' . gk_order_badge($order['status'] ?? 'pending') . '</div>';
    echo '<p class="dp-name">' . gk_e($order['name'] ?? '') . '</p>';
    echo '<p class="dp-address">' . gk_e($order['address'] ?? '') . '<br>' . gk_e(($order['city'] ?? '') . ' ' . ($order['pincode'] ?? '')) . '</p>';
    echo '<ul class="dp-items">';
    foreach ((array) ($order['items'] ?? []) as $item) {
        echo '<li><span>' . gk_e($item['name'] ?? 'Item') . ' × ' . (int) ($item['qty'] ?? 1) . '</span><strong>' . gk_e(gk_money($item['line'] ?? 0)) . '</strong></li>';
    }
    echo '</ul>';
    echo '<div class="dp-meta">';
    echo '<span>' . gk_e(gk_money($order['totals']['total'] ?? 0)) . '</span>';
    echo '<span>' . gk_e(gk_payment_label($order['payment'] ?? '')) . '</span>';
    echo '<span>' . gk_e(gk_payment_status_label($order['payment_status'] ?? 'not_required')) . '</span>';
    echo '</div>';
    echo '<div class="dp-actions">';
    echo '<a class="dp-btn dp-btn-primary" href="order-details.php?id=' . gk_e(rawurlencode($order['id'])) . '">View details</a>';
    if ($call !== '') {
        echo '<a class="dp-btn" href="' . gk_e($call) . '">Call customer</a>';
    }
    if ($maps !== '') {
        echo '<a class="dp-btn" href="' . gk_e($maps) . '" target="_blank" rel="noopener noreferrer">Open Maps</a>';
    }
    echo '</div></article>';
}
