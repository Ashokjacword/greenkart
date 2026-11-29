<?php
require __DIR__ . '/includes/init.php';

$id = (string) ($_GET['id'] ?? $_POST['id'] ?? '');
gk_admin_begin('orders.php');
$order = gk_find_order($id);
if (!$order) {
    gk_admin_flash('error', 'That order could not be found.');
    gk_safe_redirect('orders.php');
}

$errors = [];
if (gk_admin_posted() && ($_POST['admin_action'] ?? '') === 'assign_delivery') {
    $boyId = (int) ($_POST['delivery_boy_id'] ?? 0);
    $admin = gk_admin_account();
    $result = gk_delivery_assign_order($id, $boyId, $admin['id'] ?? null);
    if (!empty($result['ok'])) {
        gk_log_admin('Assigned ' . $id . ' to delivery boy #' . $boyId);
        gk_admin_flash('success', $result['message']);
    } else {
        gk_admin_flash('error', $result['message'] ?? 'Assignment failed.');
    }
    gk_safe_redirect('order.php?id=' . rawurlencode($id));
}

if (gk_admin_posted() && ($_POST['admin_action'] ?? '') === 'whatsapp_retry') {
    $summary = gk_whatsapp_admin_summary($id);
    if (!$summary['can_retry']) {
        gk_admin_flash('error', 'A WhatsApp confirmation was already sent for this order.');
        gk_safe_redirect('order.php?id=' . rawurlencode($id));
    }
    $result = gk_whatsapp_send_order_confirmation($order, true);
    if (!empty($result['ok']) && ($result['status'] ?? '') === 'sent') {
        gk_log_admin('Retried WhatsApp confirmation for ' . $id);
        gk_admin_flash('success', 'WhatsApp order confirmation sent.');
    } else {
        $msg = trim((string) ($result['message'] ?? 'WhatsApp send failed.'));
        gk_log_admin('WhatsApp retry failed for ' . $id . ': ' . gk_whatsapp_safe_error($msg));
        gk_admin_flash('error', $msg !== '' ? $msg : 'WhatsApp send failed.');
    }
    gk_safe_redirect('order.php?id=' . rawurlencode($id));
}

if (gk_admin_posted() && ($_POST['admin_action'] ?? '') === 'payment') {
    $payStatus = (string) ($_POST['payment_status'] ?? '');
    if (!in_array($payStatus, ['pending', 'submitted', 'paid', 'rejected'], true)) {
        $errors[] = 'Choose a valid payment status.';
    } elseif (!gk_set_payment_status($id, $payStatus)) {
        $errors[] = 'Could not update the payment.';
    } else {
        gk_log_admin('Set payment for ' . $id . ' to ' . $payStatus);
        gk_admin_flash('success', $payStatus === 'paid' ? 'Payment marked as paid after verification.' : 'Payment status updated.');
        gk_safe_redirect('order.php?id=' . rawurlencode($id));
    }
}

if (gk_admin_posted() && ($_POST['admin_action'] ?? '') === 'save') {
    $status = $_POST['status'] ?? '';
    $note = gk_clean_text($_POST['note'] ?? '', 400);
    if (!in_array($status, gk_order_statuses(), true)) {
        $errors[] = 'Choose a valid status.';
    }
    if (!$errors) {
        $ok = gk_update_order($id, ['status' => $status, 'note' => $note]);
        if ($ok) {
            gk_log_admin('Updated order ' . $id . ' to ' . $status);
            gk_admin_flash('success', 'Order updated.');
            gk_safe_redirect('order.php?id=' . rawurlencode($id));
        }
        $errors[] = 'Could not update the order.';
    }
    $order['status'] = $status;
    $order['note'] = $note;
}

gk_admin_open($order['id'], 'orders', [['Orders', 'orders.php'], [$order['id'], '']]);
gk_admin_errors($errors);
?>
<div class="ap-grid">
    <section class="ap-card">
        <div class="ap-card-head">
            <div>
                <p class="ap-kicker"><?php echo gk_e(gk_format_when($order['created_at'] ?? '')); ?></p>
                <h2><?php echo gk_e($order['name']); ?></h2>
            </div>
            <?php echo gk_admin_badge($order['status'] ?? 'pending'); ?>
        </div>
        <div class="ap-lines">
            <?php foreach ((array) ($order['items'] ?? []) as $item): ?>
                <article class="ap-line">
                    <?php $src = gk_admin_img($item['image'] ?? ''); ?>
                    <?php if ($src !== ''): ?><img src="<?php echo gk_e($src); ?>" alt=""><?php else: ?><span></span><?php endif; ?>
                    <div>
                        <strong><?php echo gk_e($item['name'] ?? ''); ?></strong>
                        <p class="ap-muted"><?php echo gk_e(($item['size'] ?? '') !== '' ? $item['size'] : 'One size'); ?> · Qty <?php echo (int) ($item['qty'] ?? 1); ?></p>
                    </div>
                    <strong><?php echo gk_e(gk_money($item['line'] ?? 0)); ?></strong>
                </article>
            <?php endforeach; ?>
        </div>
        <div class="ap-meta">
            <span>Delivery <?php echo gk_e(gk_money($order['totals']['delivery'] ?? 0)); ?></span>
            <strong><?php echo gk_e(gk_money($order['totals']['total'] ?? 0)); ?></strong>
        </div>
    </section>
    <div class="ap-stack">
        <section class="ap-card">
            <p class="ap-kicker">Deliver to</p>
            <h2>Address</h2>
            <p><?php echo gk_e($order['address']); ?><br><?php echo gk_e($order['city']); ?> <?php echo gk_e($order['pincode']); ?></p>
            <p>Mobile <?php echo gk_e($order['phone']); ?></p>
            <?php if (!empty($order['customer_email'])): ?><p><?php echo gk_e($order['customer_email']); ?></p><?php endif; ?>
            <p class="ap-muted"><?php echo gk_e(gk_payment_label($order['payment'] ?? '')); ?> · <?php echo gk_e(gk_payment_status_label($order['payment_status'] ?? 'not_required')); ?><?php if (!empty($order['payment_utr'])): ?> · <?php echo gk_e($order['payment_utr']); ?><?php endif; ?> · Arriving <?php echo gk_e($order['delivery_label'] ?? ''); ?></p>
        </section>
        <section class="ap-card">
            <p class="ap-kicker">Distance</p>
            <h2>Delivery charge</h2>
            <?php
            $customerMap = gk_member_map_url(['latitude' => $order['customer_latitude'] ?? null, 'longitude' => $order['customer_longitude'] ?? null]);
            $shopMap = gk_member_map_url(['latitude' => $order['shop_latitude'] ?? null, 'longitude' => $order['shop_longitude'] ?? null]);
            ?>
            <?php if ($order['distance_km'] === null && $customerMap === ''): ?>
                <p class="ap-muted">This order has no saved distance snapshot.</p>
            <?php else: ?>
                <p>Customer location: <?php echo $customerMap !== '' ? gk_e($order['customer_latitude'] . ', ' . $order['customer_longitude']) : 'Not recorded'; ?></p>
                <?php if ($customerMap !== ''): ?><p><a href="<?php echo gk_e($customerMap); ?>" target="_blank" rel="noopener noreferrer">View customer location</a></p><?php endif; ?>
                <p>Nearest shop: <?php echo ($order['shop_name'] ?? '') !== '' ? gk_e($order['shop_name']) : 'Not recorded'; ?></p>
                <?php if (($order['shop_address'] ?? '') !== ''): ?><p><?php echo gk_e($order['shop_address']); ?></p><?php endif; ?>
                <?php if ($shopMap !== ''): ?><p><a href="<?php echo gk_e($shopMap); ?>" target="_blank" rel="noopener noreferrer">View shop location</a></p><?php endif; ?>
                <p>Distance: <?php echo $order['distance_km'] !== null ? gk_e(gk_delivery_km_label($order['distance_km']) . ' KM') : '—'; ?></p>
                <p>Billable distance: <?php echo $order['billable_km'] !== null ? gk_e((int) $order['billable_km'] . ' KM') : '—'; ?></p>
                <p>Delivery rate: <?php echo $order['delivery_rate'] !== null ? gk_e(gk_delivery_rate_text($order['delivery_rate'])) : '—'; ?></p>
            <?php endif; ?>
            <p>Subtotal <?php echo gk_e(gk_money($order['totals']['subtotal'] ?? 0)); ?></p>
            <p>Delivery charges <?php echo gk_e(gk_money($order['totals']['delivery'] ?? 0)); ?></p>
            <p><strong>Grand total <?php echo gk_e(gk_money($order['totals']['total'] ?? 0)); ?></strong></p>
        </section>
        <?php
        $activeAssignment = gk_delivery_active_assignment_for_order((int) ($order['db_id'] ?? 0));
        $assignmentHistory = gk_delivery_assignment_history_for_order((int) ($order['db_id'] ?? 0));
        $activeBoys = gk_delivery_boys('active');
        $wa = gk_whatsapp_admin_summary($order['id']);
        $waStatusLabel = [
            'sent' => 'Sent',
            'failed' => 'Failed',
            'skipped' => 'Skipped',
            'pending' => 'Pending',
        ];
        ?>
        <section class="ap-card">
            <p class="ap-kicker">Delivery</p>
            <h2>Assign delivery boy</h2>
            <?php if ($activeAssignment): ?>
                <p>Assigned to <strong><?php echo gk_e($activeAssignment['boy_name'] ?? ''); ?></strong></p>
                <p class="ap-muted">Since <?php echo gk_e(gk_format_when($activeAssignment['assigned_at'] ?? '')); ?></p>
            <?php else: ?>
                <p class="ap-muted">Not assigned yet.</p>
            <?php endif; ?>
            <?php if (gk_delivery_order_assignable($order) && $activeBoys): ?>
                <form method="post" style="margin-top:12px;">
                    <?php echo gk_csrf_field(); ?>
                    <input type="hidden" name="admin_action" value="assign_delivery">
                    <input type="hidden" name="id" value="<?php echo gk_e($order['id']); ?>">
                    <div class="ap-field">
                        <label for="delivery_boy_id">Delivery boy</label>
                        <select id="delivery_boy_id" name="delivery_boy_id" required>
                            <option value="">Select rider</option>
                            <?php foreach ($activeBoys as $boy): ?>
                                <option value="<?php echo (int) $boy['id']; ?>"<?php echo $activeAssignment && (int) ($activeAssignment['delivery_boy_id'] ?? 0) === (int) $boy['id'] ? ' selected' : ''; ?>><?php echo gk_e($boy['name'] . ' · ' . $boy['mobile']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button class="ap-btn ap-btn-primary" type="submit"><?php echo $activeAssignment ? 'Reassign' : 'Assign'; ?></button>
                </form>
            <?php elseif (!gk_delivery_order_assignable($order)): ?>
                <p class="ap-muted">This order is not eligible for delivery assignment.</p>
            <?php else: ?>
                <p class="ap-muted">Add an active delivery boy first.</p>
            <?php endif; ?>
            <?php if ($assignmentHistory): ?>
                <p class="ap-kicker" style="margin-top:18px;">Assignment history</p>
                <?php foreach (array_slice($assignmentHistory, 0, 6) as $hist): ?>
                    <p class="ap-muted"><?php echo gk_e(($hist['boy_name'] ?? '') . ' · ' . ucfirst((string) ($hist['assignment_status'] ?? '')) . ' · ' . gk_format_when($hist['assigned_at'] ?? '')); ?></p>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
        <section class="ap-card">
            <p class="ap-kicker">WhatsApp</p>
            <h2>Order confirmation</h2>
            <p>Number: <strong><?php echo gk_e($wa['number']); ?></strong></p>
            <p>Status: <strong><?php echo gk_e($waStatusLabel[$wa['status']] ?? ucfirst($wa['status'])); ?></strong><?php echo !$wa['configured'] ? ' · API not configured' : ''; ?><?php echo empty($wa['opt_in']) ? ' · Opted out' : ''; ?></p>
            <?php if (!empty($wa['sent_at'])): ?>
                <p>Sent: <?php echo gk_e(gk_format_when($wa['sent_at'])); ?></p>
            <?php elseif (!empty($wa['created_at'])): ?>
                <p>Logged: <?php echo gk_e(gk_format_when($wa['created_at'])); ?></p>
            <?php else: ?>
                <p class="ap-muted">No notification log yet.</p>
            <?php endif; ?>
            <?php if ($wa['error'] !== ''): ?>
                <p class="ap-muted">Response: <?php echo gk_e($wa['error']); ?></p>
            <?php endif; ?>
            <?php if ($wa['provider_message_id'] !== ''): ?>
                <p class="ap-muted">Provider message: <?php echo gk_e($wa['provider_message_id']); ?></p>
            <?php endif; ?>
            <?php if (!empty($wa['can_retry'])): ?>
                <form method="post" style="margin-top:12px;">
                    <?php echo gk_csrf_field(); ?>
                    <input type="hidden" name="admin_action" value="whatsapp_retry">
                    <input type="hidden" name="id" value="<?php echo gk_e($order['id']); ?>">
                    <button class="ap-btn ap-btn-primary" type="submit">Retry WhatsApp confirmation</button>
                </form>
            <?php endif; ?>
        </section>
        <?php if (($order['payment'] ?? '') === 'upi'): ?>
        <section class="ap-card">
            <p class="ap-kicker">UPI</p>
            <h2>Verify payment</h2>
            <p class="ap-help">Match the reference with your UPI account before marking this paid. Changing this does not change the delivery status.</p>
            <?php if (!empty($order['payment_utr'])): ?><p>Customer reference: <strong><?php echo gk_e($order['payment_utr']); ?></strong></p><?php else: ?><p class="ap-muted">No reference submitted yet.</p><?php endif; ?>
            <form method="post">
                <?php echo gk_csrf_field(); ?>
                <input type="hidden" name="admin_action" value="payment">
                <input type="hidden" name="id" value="<?php echo gk_e($order['id']); ?>">
                <div class="ap-field">
                    <label for="payment_status">Payment status</label>
                    <select id="payment_status" name="payment_status">
                        <?php foreach (['pending', 'submitted', 'paid', 'rejected'] as $payStatus): ?>
                            <option value="<?php echo gk_e($payStatus); ?>"<?php echo ($order['payment_status'] ?? '') === $payStatus ? ' selected' : ''; ?>><?php echo gk_e(gk_payment_status_label($payStatus)); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button class="ap-btn ap-btn-primary" type="submit">Save payment</button>
            </form>
        </section>
        <?php endif; ?>
        <section class="ap-card">
            <p class="ap-kicker">Nursery</p>
            <h2>Update</h2>
            <form method="post">
                <?php echo gk_csrf_field(); ?>
                <input type="hidden" name="admin_action" value="save">
                <input type="hidden" name="id" value="<?php echo gk_e($order['id']); ?>">
                <div class="ap-field">
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <?php foreach (gk_order_statuses() as $status): ?>
                            <option value="<?php echo gk_e($status); ?>"<?php echo ($order['status'] ?? '') === $status ? ' selected' : ''; ?>><?php echo gk_e(ucfirst($status)); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="ap-field">
                    <label for="note">Internal note</label>
                    <textarea id="note" name="note" rows="4"><?php echo gk_e($order['note'] ?? ''); ?></textarea>
                </div>
                <div class="ap-actions">
                    <button class="ap-btn ap-btn-primary" type="submit">Save order</button>
                    <?php gk_admin_delete('orders.php', $order['id'], $order['id']); ?>
                </div>
            </form>
        </section>
    </div>
</div>
<?php gk_admin_close(); ?>
