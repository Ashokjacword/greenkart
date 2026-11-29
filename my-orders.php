<?php
require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/order-ui.php';

$member = gk_member_require_login('my-orders.php');
$filters = [
    'q' => trim((string) ($_GET['q'] ?? '')),
    'status' => (string) ($_GET['status'] ?? ''),
    'from' => trim((string) ($_GET['from'] ?? '')),
    'to' => trim((string) ($_GET['to'] ?? '')),
];
if ($filters['status'] !== '' && !in_array($filters['status'], gk_order_statuses(), true)) {
    $filters['status'] = '';
}
if ($filters['from'] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters['from'])) {
    $filters['from'] = '';
}
if ($filters['to'] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters['to'])) {
    $filters['to'] = '';
}

$orders = gk_member_orders($member, $filters);
$allOrders = gk_member_orders($member);
$stats = gk_member_order_stats($allOrders);

$pageTitle = 'My Orders';
$activeNav = '';
$bodyClass = 'page-orders';
require __DIR__ . '/includes/header.php';
?>
<link rel="stylesheet" href="assets/css/orders.css">
<div class="container page-wrap gk-orders-page">
    <div class="gk-orders-hero">
        <div>
            <p class="crumbs"><a href="index.php">Home</a> / <a href="login.php">Account</a> / My Orders</p>
            <h1>My Orders</h1>
            <p>Track plants you ordered from GreenKart.</p>
        </div>
        <a class="btn-solid" href="plants.php">Continue Shopping</a>
    </div>

    <section class="gk-orders-stats" aria-label="Order summary">
        <article class="gk-orders-stat"><span>Total orders</span><strong><?php echo (int) $stats['total']; ?></strong></article>
        <article class="gk-orders-stat"><span>Pending</span><strong><?php echo (int) $stats['pending']; ?></strong></article>
        <article class="gk-orders-stat"><span>Delivered</span><strong><?php echo (int) $stats['delivered']; ?></strong></article>
        <article class="gk-orders-stat"><span>Spent on delivered</span><strong><?php echo gk_e(gk_money($stats['spent'])); ?></strong></article>
    </section>

    <form class="gk-orders-filters" method="get">
        <label class="sr-only" for="order-q">Search order ID</label>
        <input id="order-q" type="search" name="q" value="<?php echo gk_e($filters['q']); ?>" placeholder="Search order ID">
        <label class="sr-only" for="order-status">Status</label>
        <select id="order-status" name="status">
            <option value="">All statuses</option>
            <?php foreach (gk_order_statuses() as $status): ?>
                <option value="<?php echo gk_e($status); ?>"<?php echo $filters['status'] === $status ? ' selected' : ''; ?>><?php echo gk_e(gk_order_status_label($status)); ?></option>
            <?php endforeach; ?>
        </select>
        <label class="sr-only" for="order-from">From date</label>
        <input id="order-from" type="date" name="from" value="<?php echo gk_e($filters['from']); ?>">
        <label class="sr-only" for="order-to">To date</label>
        <input id="order-to" type="date" name="to" value="<?php echo gk_e($filters['to']); ?>">
        <button class="btn-solid" type="submit">Filter</button>
    </form>

    <?php if (!$orders && !$allOrders): ?>
        <div class="empty-state panel">
            <div class="empty-icon"><?php echo gk_icon('cart'); ?></div>
            <h2>No orders yet</h2>
            <p class="muted">When you place an order, it will appear here with live status updates.</p>
            <a class="btn-solid" href="plants.php">Browse Plants</a>
        </div>
    <?php elseif (!$orders): ?>
        <div class="empty-state panel">
            <div class="empty-icon"><?php echo gk_icon('search'); ?></div>
            <h2>No matching orders</h2>
            <p class="muted">Try another order ID, status, or date range.</p>
            <a class="btn-line" href="my-orders.php">Clear filters</a>
        </div>
    <?php else: ?>
        <?php foreach ($orders as $order): ?>
            <?php
            $preview = array_slice((array) ($order['items'] ?? []), 0, 3);
            $extra = max(0, count($order['items'] ?? []) - count($preview));
            ?>
            <article class="gk-order-card">
                <div class="gk-order-card-top">
                    <div>
                        <h2><?php echo gk_e($order['id']); ?></h2>
                        <p><?php echo gk_e($order['placed_on'] !== '' ? $order['placed_on'] : gk_format_when($order['created_at'] ?? '')); ?> · <?php echo gk_e(gk_payment_label($order['payment'] ?? '')); ?></p>
                    </div>
                    <div class="gk-order-badges">
                        <?php echo gk_order_badge($order['status'] ?? 'pending'); ?>
                        <?php echo gk_order_badge($order['payment_status'] ?? 'not_required', 'payment'); ?>
                    </div>
                </div>
                <?php gk_order_tracker($order['status'] ?? 'pending'); ?>
                <div class="gk-order-items">
                    <?php foreach ($preview as $item): ?>
                        <div class="gk-order-item">
                            <?php echo gk_order_image_html($item['image'] ?? '', $item['name'] ?? ''); ?>
                            <div>
                                <strong><?php echo gk_e($item['name'] ?? 'Plant'); ?></strong>
                                <span>
                                    Qty <?php echo (int) ($item['qty'] ?? 1); ?>
                                    <?php if (($item['size'] ?? '') !== ''): ?> · <?php echo gk_e($item['size']); ?><?php endif; ?>
                                    · <?php echo gk_e(gk_money($item['price'] ?? 0)); ?> each
                                </span>
                            </div>
                            <em><?php echo gk_e(gk_money($item['line'] ?? 0)); ?></em>
                        </div>
                    <?php endforeach; ?>
                    <?php if ($extra > 0): ?>
                        <p class="muted">+<?php echo (int) $extra; ?> more item<?php echo $extra === 1 ? '' : 's'; ?></p>
                    <?php endif; ?>
                </div>
                <div class="gk-order-totals">
                    <div><span>Items subtotal</span><span><?php echo gk_e(gk_money($order['totals']['subtotal'] ?? 0)); ?></span></div>
                    <div><span>Delivery charges</span><span><?php echo gk_e(gk_money($order['totals']['delivery'] ?? 0)); ?></span></div>
                    <div class="grand"><span>Total</span><span><?php echo gk_e(gk_money($order['totals']['total'] ?? 0)); ?></span></div>
                </div>
                <div class="gk-order-actions">
                    <a class="btn-solid" href="order-details.php?id=<?php echo gk_e(rawurlencode($order['id'])); ?>">View Details</a>
                    <?php
                    $hasActiveDelivery = gk_delivery_active_assignment_for_order((int) ($order['db_id'] ?? 0))
                        && !in_array(($order['status'] ?? ''), ['delivered', 'cancelled'], true);
                    ?>
                    <?php if ($hasActiveDelivery): ?>
                        <a class="btn-line" href="order-details.php?id=<?php echo gk_e(rawurlencode($order['id'])); ?>#gk-delivery-code-panel">Secret delivery code</a>
                    <?php endif; ?>
                    <?php if (($order['payment'] ?? '') === 'upi' && in_array(($order['payment_status'] ?? ''), ['pending', 'submitted', 'rejected'], true)): ?>
                        <a class="btn-line" href="pay.php?order=<?php echo gk_e(rawurlencode($order['id'])); ?>">Open Payment</a>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
