<?php
require __DIR__ . '/includes/init.php';
gk_admin_begin('assign-orders.php');

$errors = [];
if (gk_admin_posted() && ($_POST['admin_action'] ?? '') === 'assign') {
    $orderCode = trim((string) ($_POST['order_code'] ?? ''));
    $boyId = (int) ($_POST['delivery_boy_id'] ?? 0);
    $admin = gk_admin_account();
    $result = gk_delivery_assign_order($orderCode, $boyId, $admin['id'] ?? null);
    if (!empty($result['ok'])) {
        gk_log_admin('Assigned ' . $orderCode . ' to delivery boy #' . $boyId);
        gk_admin_flash('success', $result['message']);
        gk_safe_redirect('assign-orders.php');
    }
    $errors[] = $result['message'] ?? 'Assignment failed.';
}

$boys = gk_delivery_boys('active');
$orders = gk_delivery_assignable_orders();
$q = gk_admin_query();
if ($q !== '') {
    $orders = array_values(array_filter($orders, static function ($order) use ($q) {
        $hay = strtolower(($order['id'] ?? '') . ' ' . ($order['name'] ?? '') . ' ' . ($order['phone'] ?? ''));
        return strpos($hay, $q) !== false;
    }));
}
$slice = gk_admin_slice($orders, 15);

gk_admin_open('Assign Orders', 'assign_orders', [['Assign Orders', '']]);
gk_admin_errors($errors);
?>
<section class="ap-card">
    <div class="ap-card-head">
        <div>
            <p class="ap-kicker"><?php echo (int) $slice['total']; ?> eligible</p>
            <h2>Assign delivery boys</h2>
        </div>
    </div>
    <?php if (!$boys): ?>
        <p class="ap-muted">Create an active delivery boy before assigning orders. <a href="delivery-boy.php">Add delivery boy</a></p>
    <?php endif; ?>
    <form method="get" class="ap-filters" style="margin-bottom:16px;">
        <input type="search" name="q" value="<?php echo gk_e($_GET['q'] ?? ''); ?>" placeholder="Search order or customer">
        <button class="ap-btn" type="submit">Search</button>
    </form>
    <?php if (!$slice['rows']): ?>
        <p class="ap-muted">No assignable orders right now.</p>
    <?php else: ?>
        <div class="ap-table-wrap">
            <table class="ap-table">
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Customer</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Assigned to</th>
                        <th>Assign</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($slice['rows'] as $order): ?>
                        <?php $asg = $order['active_assignment'] ?? null; ?>
                        <tr>
                            <td data-label="Order"><a href="order.php?id=<?php echo gk_e(rawurlencode($order['id'])); ?>"><strong><?php echo gk_e($order['id']); ?></strong></a></td>
                            <td data-label="Customer"><?php echo gk_e($order['name']); ?><br><span class="ap-muted"><?php echo gk_e($order['phone']); ?></span></td>
                            <td data-label="Amount"><?php echo gk_e(gk_money($order['totals']['total'] ?? 0)); ?></td>
                            <td data-label="Status"><?php echo gk_admin_badge($order['status'] ?? 'pending'); ?></td>
                            <td data-label="Assigned to"><?php echo $asg ? gk_e($asg['boy_name'] ?? '') : '<span class="ap-muted">Unassigned</span>'; ?></td>
                            <td data-label="Assign">
                                <?php if ($boys): ?>
                                    <form method="post" class="ap-inline-form">
                                        <?php echo gk_csrf_field(); ?>
                                        <input type="hidden" name="admin_action" value="assign">
                                        <input type="hidden" name="order_code" value="<?php echo gk_e($order['id']); ?>">
                                        <select name="delivery_boy_id" required>
                                            <option value="">Select rider</option>
                                            <?php foreach ($boys as $boy): ?>
                                                <option value="<?php echo (int) $boy['id']; ?>"<?php echo $asg && (int) ($asg['delivery_boy_id'] ?? 0) === (int) $boy['id'] ? ' selected' : ''; ?>><?php echo gk_e($boy['name']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button class="ap-btn ap-btn-primary" type="submit"><?php echo $asg ? 'Reassign' : 'Assign'; ?></button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php gk_admin_pager($slice['page'], $slice['pages']); ?>
    <?php endif; ?>
</section>
<?php gk_admin_close(); ?>
