<?php

function gk_admin_icon($name)
{
    $icons = [
        'mail' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 7.5h16v10H4z"/><path d="m5 8 7 6 7-6"/></svg>',
        'chart' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M4 19h16"/><path d="M7 16V9"/><path d="M12 16V5"/><path d="M17 16v-4"/></svg>',
        'cog' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="3"/><path d="M12 3.5v2.2M12 18.3v2.2M3.5 12h2.2M18.3 12h2.2M6 6l1.6 1.6M16.4 16.4 18 18M18 6l-1.6 1.6M7.6 16.4 6 18"/></svg>',
        'out' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M10 7V5.5A1.5 1.5 0 0 1 11.5 4h7A1.5 1.5 0 0 1 20 5.5v13a1.5 1.5 0 0 1-1.5 1.5h-7A1.5 1.5 0 0 1 10 18.5V17"/><path d="M13 12H4m0 0 2.5-2.5M4 12l2.5 2.5"/></svg>',
        'plus' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M12 6v12M6 12h12"/></svg>',
        'pen' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M4 20h4l10-10-4-4L4 16v4z"/><path d="m13 7 4 4"/></svg>',
        'trash' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M5 7h14"/><path d="M9 7V5h6v2"/><path d="M8 7l.7 12h6.6L16 7"/></svg>',
        'eye' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M2.8 12S6.2 6.8 12 6.8 21.2 12 21.2 12 17.8 17.2 12 17.2 2.8 12 2.8 12z"/><circle cx="12" cy="12" r="2.4"/></svg>',
        'menu' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg>',
        'upi' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M7 7h7l-3 10H4L7 7zM14 7h6l-3 10h-6l3-10z"/></svg>',
    ];
    if (isset($icons[$name])) {
        return $icons[$name];
    }
    return gk_icon($name);
}

function gk_admin_badge($status)
{
    $status = strtolower(preg_replace('/[^a-z]/', '', (string) $status));
    if ($status === '') {
        $status = 'active';
    }
    return '<span class="ap-badge ap-badge-' . $status . '">' . gk_e(ucfirst($status)) . '</span>';
}

function gk_admin_head($title)
{
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<meta name="theme-color" content="#075B35">';
    echo '<title>' . gk_e($title) . ' | GreenKart</title>';
    echo '<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 32 32\'%3E%3Crect width=\'32\' height=\'32\' rx=\'8\' fill=\'%23075B35\'/%3E%3Cpath d=\'M8 22c4-8 8-11 14-12-1 7-4 12-13 13 1-3 3-5 5-6\' fill=\'none\' stroke=\'%23EAF5E5\' stroke-width=\'2\' stroke-linecap=\'round\'/%3E%3C/svg%3E">';
    echo '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>';
    echo '<link href="https://fonts.googleapis.com/css2?family=Caveat:wght@600;700&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">';
    echo '<link rel="stylesheet" href="../assets/css/admin.css"></head>';
}

function gk_admin_foot()
{
    echo '<script src="../assets/js/admin.js"></script></body></html>';
}

function gk_admin_open($title, $active, $crumbs = [])
{
    $admin = gk_admin_user();
    $pending = 0;
    foreach (gk_orders() as $order) {
        if (($order['status'] ?? '') === 'pending') {
            $pending++;
        }
    }
    $fresh = 0;
    foreach (gk_enquiries() as $row) {
        if (($row['status'] ?? '') === 'new') {
            $fresh++;
        }
    }
    $pendingReviews = (int) (gk_review_stats()['pending'] ?? 0);
    $chatUnread = function_exists('gk_chat_unread_for_admin') ? (int) gk_chat_unread_for_admin() : 0;
    $groups = [
        ['Overview', [
            ['dashboard', 'index.php', 'home', 'Dashboard', 0],
        ]],
        ['Website', [
            ['pages', 'pages.php', 'grid', 'Pages', 0],
            ['products', 'products.php', 'pot', 'Products', 0],
            ['reviews', 'reviews.php', 'star', 'Product Reviews', $pendingReviews],
            ['categories', 'categories.php', 'leaf', 'Categories', 0],
        ]],
        ['Shop', [
            ['orders', 'orders.php', 'cart', 'Orders', $pending],
            ['chat', 'live-chat.php', 'mail', 'Live Chat / Member Support', $chatUnread],
            ['delivery', 'delivery.php', 'truck', 'Delivery Charge Settings', 0],
            ['payments', 'payments.php', 'upi', 'UPI', 0],
            ['enquiries', 'enquiries.php', 'mail', 'Enquiries', $fresh],
            ['members', 'members.php', 'user', 'Members', 0],
        ]],
        ['Delivery Management', [
            ['delivery_boys', 'delivery-boys.php', 'user', 'Delivery Boys', 0],
            ['delivery_boy_add', 'delivery-boy.php', 'plus', 'Add Delivery Boy', 0],
            ['assign_orders', 'assign-orders.php', 'truck', 'Assign Orders', 0],
            ['delivery_history', 'delivery-history.php', 'chart', 'Delivery History', 0],
        ]],
        ['Insights', [
            ['reports', 'reports.php', 'chart', 'Reports', 0],
            ['profile', 'profile.php', 'cog', 'Profile', 0],
        ]],
    ];
    gk_admin_head($title);
    echo '<body class="ap-body"><div class="ap-shell">';
    echo '<aside class="ap-sidebar"><a class="ap-brand" href="index.php">' . gk_logo();
    echo '<span><strong>GreenKart</strong><small>Nursery desk</small></span></a><nav class="ap-nav">';
    foreach ($groups as $group) {
        echo '<p class="ap-nav-label">' . gk_e($group[0]) . '</p>';
        foreach ($group[1] as $item) {
            $class = $active === $item[0] ? ' class="is-active"' : '';
            echo '<a' . $class . ' href="' . gk_e($item[1]) . '">' . gk_admin_icon($item[2]) . '<span>' . gk_e($item[3]) . '</span>';
            if ($item[4] > 0) {
                echo '<em class="ap-count">' . (int) $item[4] . '</em>';
            }
            echo '</a>';
        }
    }
    echo '</nav><div class="ap-side-foot"><form method="post" action="logout.php">';
    echo gk_csrf_field();
    echo '<button class="ap-nav-link" type="submit">' . gk_admin_icon('out') . '<span>Logout</span></button>';
    echo '</form></div></aside><div class="ap-backdrop"></div><div class="ap-main">';
    echo '<header class="ap-top"><button class="ap-menu" type="button" data-nav-toggle aria-expanded="false" aria-label="Open menu"><span></span></button>';
    echo '<div class="ap-crumb">';
    if ($crumbs) {
        echo '<p>';
        foreach ($crumbs as $index => $crumb) {
            if ($index > 0) {
                echo ' / ';
            }
            if (!empty($crumb[1])) {
                echo '<a href="' . gk_e($crumb[1]) . '">' . gk_e($crumb[0]) . '</a>';
            } else {
                echo gk_e($crumb[0]);
            }
        }
        echo '</p>';
    }
    echo '<h1>' . gk_e($title) . '</h1></div><div class="ap-top-actions">';
    echo '<a class="ap-btn ap-btn-line ap-btn-sm" href="../index.php" target="_blank" rel="noopener">View shop</a>';
    echo '<a class="ap-profile" href="profile.php"><span class="ap-avatar">' . gk_e(strtoupper(substr($admin['name'] ?? 'A', 0, 1))) . '</span>';
    echo '<span><strong>' . gk_e($admin['name'] ?? '') . '</strong><span>' . gk_e($admin['email'] ?? '') . '</span></span></a>';
    echo '</div></header><main class="ap-content" id="main">';
    if (!gk_storage_writable()) {
        echo '<div class="ap-alert ap-alert-error"><p>The database is not available, so changes cannot be saved.</p></div>';
    }
    $flash = gk_admin_take_flash();
    if ($flash) {
        $type = ($flash['type'] ?? '') === 'error' ? 'error' : 'success';
        echo '<div class="ap-flash ap-flash-' . $type . '" role="status"><p>' . gk_e($flash['message'] ?? '') . '</p></div>';
    }
}

function gk_admin_close()
{
    echo '</main></div></div>';
    echo '<div class="ap-modal" id="ap-delete" hidden><div class="ap-modal-card" role="dialog" aria-modal="true" aria-labelledby="ap-delete-title">';
    echo '<p class="ap-kicker">Please confirm</p><h2 id="ap-delete-title">Delete this record?</h2>';
    echo '<p><strong id="ap-delete-name">This record</strong> will be removed from the nursery desk.</p>';
    echo '<form method="post" id="ap-delete-form">';
    echo gk_csrf_field();
    echo '<input type="hidden" name="admin_action" value="delete">';
    echo '<input type="hidden" name="id" id="ap-delete-id" value="">';
    echo '<div class="ap-modal-actions"><button class="ap-btn ap-btn-line" type="button" data-close-modal>Cancel</button>';
    echo '<button class="ap-btn ap-btn-danger" type="submit">Delete</button></div></form></div></div>';
    gk_admin_foot();
}

function gk_admin_errors($errors)
{
    if (!$errors) {
        return;
    }
    echo '<div class="ap-alert ap-alert-error">';
    foreach ($errors as $error) {
        echo '<p>' . gk_e($error) . '</p>';
    }
    echo '</div>';
}

function gk_admin_field($name, $label, $value, $area = false)
{
    echo '<div class="ap-field"><label for="' . gk_e($name) . '">' . gk_e($label) . '</label>';
    if ($area) {
        echo '<textarea id="' . gk_e($name) . '" name="' . gk_e($name) . '" rows="3">' . gk_e($value) . '</textarea>';
    } else {
        echo '<input id="' . gk_e($name) . '" name="' . gk_e($name) . '" type="text" value="' . gk_e($value) . '">';
    }
    echo '</div>';
}

function gk_admin_image($name, $file, $label = 'Image')
{
    $src = gk_admin_img($file);
    echo '<div class="ap-field"><label for="' . gk_e($name) . '_file">' . gk_e($label) . '</label><div class="ap-upload">';
    if ($src !== '') {
        echo '<img src="' . gk_e($src) . '" alt="" data-preview-target="' . gk_e($name) . '">';
    } else {
        echo '<img alt="" hidden data-preview-target="' . gk_e($name) . '">';
    }
    echo '<input id="' . gk_e($name) . '_file" name="' . gk_e($name) . '_file" type="file" accept="image/jpeg,image/png,image/webp,image/gif" data-preview="' . gk_e($name) . '">';
    echo '<p class="ap-help">JPG, PNG, WEBP, or GIF. Up to 2 MB.</p></div></div>';
}

function gk_admin_filters($q, $status, $statuses)
{
    echo '<form class="ap-filters" method="get">';
    echo '<label class="sr-only" for="q">Search</label>';
    echo '<input id="q" type="search" name="q" value="' . gk_e($q) . '" placeholder="Search">';
    if ($statuses) {
        echo '<label class="sr-only" for="status">Status</label><select id="status" name="status">';
        echo '<option value="all"' . ($status === 'all' ? ' selected' : '') . '>All statuses</option>';
        foreach ($statuses as $item) {
            echo '<option value="' . gk_e($item) . '"' . ($status === $item ? ' selected' : '') . '>' . gk_e(ucfirst($item)) . '</option>';
        }
        echo '</select>';
    }
    echo '<button class="ap-btn ap-btn-primary ap-btn-sm" type="submit">Filter</button></form>';
}

function gk_admin_pager($page, $pages)
{
    if ($pages < 2) {
        return;
    }
    echo '<nav class="ap-pager" aria-label="Pagination">';
    $link = function ($number, $label, $class) {
        $params = $_GET;
        $params['page'] = $number;
        $href = basename($_SERVER['SCRIPT_NAME']) . '?' . http_build_query($params);
        echo '<a class="' . $class . '" href="' . gk_e($href) . '">' . gk_e($label) . '</a>';
    };
    if ($page > 1) {
        $link($page - 1, 'Prev', 'ap-page');
    }
    $start = max(1, $page - 2);
    $end = min($pages, $start + 4);
    $start = max(1, $end - 4);
    for ($i = $start; $i <= $end; $i++) {
        $link($i, (string) $i, 'ap-page' . ($i === $page ? ' is-active' : ''));
    }
    if ($page < $pages) {
        $link($page + 1, 'Next', 'ap-page');
    }
    echo '</nav>';
}

function gk_admin_bars($rows, $valueKey, $money = false)
{
    $max = 1;
    foreach ($rows as $row) {
        $max = max($max, (float) ($row[$valueKey] ?? 0));
    }
    echo '<div class="ap-bars">';
    foreach ($rows as $row) {
        $value = (float) ($row[$valueKey] ?? 0);
        $width = (int) round(($value / $max) * 100);
        $shown = $money ? gk_money($value) : (string) (int) $value;
        echo '<div class="ap-bar"><span>' . gk_e($row['label'] ?? '') . '</span>';
        echo '<div class="ap-bar-track"><div style="width:' . $width . '%"></div></div>';
        echo '<strong>' . gk_e($shown) . '</strong></div>';
    }
    echo '</div>';
}

function gk_admin_delete($action, $id, $name)
{
    echo '<button class="ap-btn ap-btn-danger ap-btn-sm" type="button" data-delete data-action="' . gk_e($action) . '" data-id="' . gk_e($id) . '" data-name="' . gk_e($name) . '">Delete</button>';
}
