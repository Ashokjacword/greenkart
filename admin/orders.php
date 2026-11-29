<?php
require __DIR__ . '/includes/init.php';
gk_admin_begin('orders.php');

if (gk_admin_posted() && ($_POST['admin_action'] ?? '') === 'delete') {
    $id = (string) ($_POST['id'] ?? '');
    $order = gk_find_order($id);
    if (!$order) {
        gk_admin_flash('error', 'That order could not be found.');
    } elseif (!gk_delete_order($id)) {
        gk_admin_flash('error', 'Could not delete the order.');
    } else {
        gk_log_admin('Deleted order ' . $id);
        gk_admin_flash('success', 'Order ' . $id . ' was deleted.');
    }
    gk_safe_redirect('orders.php');
}

$q = gk_admin_query();
$status = gk_admin_status(array_merge(['all'], gk_order_statuses()));
$rows = [];
foreach (gk_orders() as $order) {
    if ($status !== 'all' && ($order['status'] ?? '') !== $status) {
        continue;
    }
    $haystack = strtolower(($order['id'] ?? '') . ' ' . ($order['name'] ?? '') . ' ' . ($order['city'] ?? '') . ' ' . ($order['phone'] ?? ''));
    if ($q !== '' && strpos($haystack, $q) === false) {
        continue;
    }
    $rows[] = $order;
}
$list = gk_admin_slice($rows);
gk_admin_open('Orders', 'orders');
?>
<div class="ap-card">
    <div class="ap-card-head">
        <div>
            <p class="ap-kicker">Checkout</p>
            <h2>Customer orders</h2>
        </div>
    </div>
    <?php gk_admin_filters($_GET['q'] ?? '', $status, gk_order_statuses()); ?>
    <?php if (!$list['rows']): ?>
        <p class="ap-empty">No orders match this search.</p>
    <?php else: ?>
        <div class="ap-table-wrap">
            <table class="ap-table">
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Customer</th>
                        <th>Mobile</th>
                        <th>Location</th>
                        <th>Nearest shop</th>
                        <th>Distance</th>
                        <th>Rate</th>
                        <th>Delivery</th>
                        <th>Subtotal</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Payment</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($list['rows'] as $order): ?>
                    <?php
                    $customerMap = gk_member_map_url(['latitude' => $order['customer_latitude'] ?? null, 'longitude' => $order['customer_longitude'] ?? null]);
                    $shopMap = gk_member_map_url(['latitude' => $order['shop_latitude'] ?? null, 'longitude' => $order['shop_longitude'] ?? null]);
                    ?>
                    <tr>
                        <td data-label="Order"><a href="order.php?id=<?php echo gk_e($order['id']); ?>"><strong><?php echo gk_e($order['id']); ?></strong></a></td>
                        <td data-label="Customer"><strong><?php echo gk_e($order['name']); ?></strong></td>
                        <td data-label="Mobile"><?php echo gk_e($order['phone'] ?? ''); ?></td>
                        <td data-label="Location">
                            <?php if ($customerMap !== ''): ?>
                                <?php echo gk_e($order['customer_latitude'] . ', ' . $order['customer_longitude']); ?><br>
                                <a href="<?php echo gk_e($customerMap); ?>" target="_blank" rel="noopener noreferrer">Customer map</a>
                            <?php else: ?>
                                <span class="ap-muted">Not recorded</span>
                            <?php endif; ?>
                        </td>
                        <td data-label="Nearest shop">
                            <?php if (($order['shop_name'] ?? '') !== ''): ?>
                                <?php echo gk_e($order['shop_name']); ?>
                                <?php if ($shopMap !== ''): ?><br><a href="<?php echo gk_e($shopMap); ?>" target="_blank" rel="noopener noreferrer">Shop map</a><?php endif; ?>
                            <?php else: ?>
                                <span class="ap-muted">Not recorded</span>
                            <?php endif; ?>
                        </td>
                        <td data-label="Distance"><?php echo $order['distance_km'] !== null ? gk_e(gk_delivery_km_label($order['distance_km']) . ' KM') : '—'; ?></td>
                        <td data-label="Rate"><?php echo $order['delivery_rate'] !== null ? gk_e(gk_delivery_rate_text($order['delivery_rate'])) : '—'; ?></td>
                        <td data-label="Delivery"><?php echo gk_e(gk_money($order['totals']['delivery'] ?? 0)); ?></td>
                        <td data-label="Subtotal"><?php echo gk_e(gk_money($order['totals']['subtotal'] ?? 0)); ?></td>
                        <td data-label="Total"><?php echo gk_e(gk_money($order['totals']['total'] ?? 0)); ?></td>
                        <td data-label="Status"><?php echo gk_admin_badge($order['status'] ?? 'pending'); ?></td>
                        <td data-label="Payment"><?php echo ($order['payment_status'] ?? 'not_required') === 'not_required' ? '<span class="ap-muted">—</span>' : gk_admin_badge($order['payment_status']); ?></td>
                        <td data-label="Actions">
                            <div class="ap-actions">
                                <a class="ap-btn ap-btn-line ap-btn-sm" href="order.php?id=<?php echo gk_e($order['id']); ?>">View</a>
                                <?php gk_admin_delete('orders.php', $order['id'], $order['id']); ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="ap-meta">
            <span>Showing <?php echo (int) $list['from']; ?>–<?php echo (int) $list['to']; ?> of <?php echo (int) $list['total']; ?></span>
            <?php gk_admin_pager($list['page'], $list['pages']); ?>
        </div>
    <?php endif; ?>
</div>
<?php gk_admin_close(); ?>
