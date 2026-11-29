<?php
require __DIR__ . '/includes/init.php';
gk_delivery_portal_begin('my-orders.php');
$boy = gk_delivery_boy_user();
$view = (($_GET['view'] ?? '') === 'history') ? 'history' : 'active';
$orders = gk_delivery_boy_orders((int) $boy['id'], $view === 'history' ? 'completed' : 'active');

gk_delivery_portal_open($view === 'history' ? 'Delivery history' : 'My Orders', $view === 'history' ? 'history' : 'orders');
?>
<section class="dp-hero">
    <h1><?php echo $view === 'history' ? 'Completed deliveries' : 'My orders'; ?></h1>
    <p><?php echo $view === 'history' ? 'Orders you have delivered.' : 'Only orders assigned to you.'; ?></p>
</section>
<section class="dp-list">
    <?php if (!$orders): ?>
        <div class="dp-empty"><p><?php echo $view === 'history' ? 'No completed deliveries yet.' : 'No active assignments.'; ?></p></div>
    <?php else: ?>
        <?php foreach ($orders as $order): ?>
            <?php gk_delivery_portal_order_card($order); ?>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
<?php gk_delivery_portal_close(); ?>
