<?php
require __DIR__ . '/includes/init.php';
gk_delivery_portal_begin('dashboard.php');
$boy = gk_delivery_boy_user();
$stats = gk_delivery_boy_dashboard_stats((int) $boy['id']);
$orders = gk_delivery_boy_orders((int) $boy['id'], 'active');

gk_delivery_portal_open('Dashboard', 'dashboard');
?>
<section class="dp-hero">
    <h1>Hi, <?php echo gk_e($boy['name']); ?></h1>
    <p>Your assigned deliveries for today.</p>
</section>
<section class="dp-stats" aria-label="Delivery summary">
    <article><span>Assigned</span><strong><?php echo (int) $stats['assigned']; ?></strong></article>
    <article><span>Pending</span><strong><?php echo (int) $stats['pending']; ?></strong></article>
    <article><span>Out for delivery</span><strong><?php echo (int) $stats['out']; ?></strong></article>
    <article><span>Delivered today</span><strong><?php echo (int) $stats['delivered_today']; ?></strong></article>
</section>
<section class="dp-list">
    <div class="dp-section-head">
        <h2>My assigned orders</h2>
        <a href="my-orders.php">See all</a>
    </div>
    <?php if (!$orders): ?>
        <div class="dp-empty"><p>No active deliveries assigned to you yet.</p></div>
    <?php else: ?>
        <?php foreach (array_slice($orders, 0, 8) as $order): ?>
            <?php gk_delivery_portal_order_card($order); ?>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
<?php gk_delivery_portal_close(); ?>
