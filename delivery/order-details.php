<?php
require __DIR__ . '/includes/init.php';

$id = trim((string) ($_GET['id'] ?? $_POST['id'] ?? ''));
gk_delivery_portal_begin('order-details.php?id=' . rawurlencode($id));
$boy = gk_delivery_boy_user();
$order = $id !== '' ? gk_delivery_boy_find_order((int) $boy['id'], $id) : null;

if (!$order) {
    gk_delivery_portal_flash('error', 'That order is not assigned to you.');
    gk_safe_redirect('my-orders.php');
}

$errors = [];
if (gk_delivery_portal_posted()) {
    $action = (string) ($_POST['delivery_action'] ?? '');
    if ($action === 'start') {
        $result = gk_delivery_start_out_for_delivery((int) $boy['id'], $order['id']);
        if (!empty($result['ok'])) {
            gk_delivery_portal_flash('success', $result['message']);
            gk_safe_redirect('order-details.php?id=' . rawurlencode($order['id']));
        }
        $errors[] = $result['message'] ?? 'Could not update status.';
    } elseif ($action === 'verify') {
        $result = gk_delivery_verify_and_complete((int) $boy['id'], $order['id'], $_POST['delivery_code'] ?? '');
        if (!empty($result['ok'])) {
            gk_delivery_portal_flash('success', $result['message']);
            gk_safe_redirect('order-details.php?id=' . rawurlencode($order['id']));
        }
        $errors[] = $result['message'] ?? 'Verification failed.';
    }
    $order = gk_delivery_boy_find_order((int) $boy['id'], $order['id']);
}

$maps = gk_delivery_maps_url($order);
$call = gk_delivery_phone_href($order['phone'] ?? '');
$canStart = ($order['assignment_status'] ?? '') === 'active'
    && !in_array(($order['status'] ?? ''), ['shipped', 'delivered', 'cancelled'], true);
$canVerify = ($order['assignment_status'] ?? '') === 'active'
    && !in_array(($order['status'] ?? ''), ['delivered', 'cancelled'], true);

gk_delivery_portal_open('Order ' . $order['id'], 'orders');
?>
<section class="dp-hero">
    <p class="dp-kicker"><?php echo gk_e($order['placed_on'] !== '' ? $order['placed_on'] : gk_format_when($order['created_at'] ?? '')); ?></p>
    <h1><?php echo gk_e($order['id']); ?></h1>
    <div class="dp-badges"><?php echo gk_order_badge($order['status'] ?? 'pending'); ?></div>
</section>

<?php if ($errors): ?>
    <div class="dp-flash dp-flash-error">
        <?php foreach ($errors as $error): ?><p><?php echo gk_e($error); ?></p><?php endforeach; ?>
    </div>
<?php endif; ?>

<section class="dp-card">
    <h2>Customer</h2>
    <p class="dp-name"><?php echo gk_e($order['name']); ?></p>
    <p class="dp-address"><?php echo gk_e($order['address']); ?><br><?php echo gk_e($order['city'] . ' ' . $order['pincode']); ?></p>
    <p><strong><?php echo gk_e($order['phone']); ?></strong></p>
    <div class="dp-actions">
        <?php if ($call !== ''): ?><a class="dp-btn" href="<?php echo gk_e($call); ?>">Call customer</a><?php endif; ?>
        <?php if ($maps !== ''): ?><a class="dp-btn" href="<?php echo gk_e($maps); ?>" target="_blank" rel="noopener noreferrer">Open Maps</a><?php endif; ?>
    </div>
</section>

<section class="dp-card">
    <h2>Items</h2>
    <ul class="dp-items">
        <?php foreach ((array) ($order['items'] ?? []) as $item): ?>
            <li>
                <span><?php echo gk_e($item['name'] ?? 'Item'); ?> × <?php echo (int) ($item['qty'] ?? 1); ?></span>
                <strong><?php echo gk_e(gk_money($item['line'] ?? 0)); ?></strong>
            </li>
        <?php endforeach; ?>
    </ul>
    <div class="dp-meta">
        <span>Total <?php echo gk_e(gk_money($order['totals']['total'] ?? 0)); ?></span>
        <span><?php echo gk_e(gk_payment_label($order['payment'] ?? '')); ?></span>
        <span><?php echo gk_e(gk_payment_status_label($order['payment_status'] ?? 'not_required')); ?></span>
    </div>
</section>

<?php if (($order['assignment_status'] ?? '') === 'completed' || ($order['status'] ?? '') === 'delivered'): ?>
    <section class="dp-card dp-success-card">
        <h2>Delivered</h2>
        <p>This order was completed<?php echo !empty($order['completed_at']) ? ' on ' . gk_e(gk_format_when($order['completed_at'])) : ''; ?>.</p>
    </section>
<?php else: ?>
    <?php if ($canStart): ?>
        <section class="dp-card">
            <h2>Start delivery</h2>
            <p class="dp-muted">Mark this order out for delivery when you leave with the parcel.</p>
            <form method="post">
                <?php echo gk_csrf_field(); ?>
                <input type="hidden" name="id" value="<?php echo gk_e($order['id']); ?>">
                <input type="hidden" name="delivery_action" value="start">
                <button class="dp-btn dp-btn-primary dp-btn-block" type="submit">Mark out for delivery</button>
            </form>
        </section>
    <?php endif; ?>

    <?php if ($canVerify): ?>
        <section class="dp-card">
            <h2>Complete delivery</h2>
            <p class="dp-muted">Ask the customer for their secret delivery code only after handing over the order. The code is never shown here.</p>
            <form method="post" class="dp-otp-form">
                <?php echo gk_csrf_field(); ?>
                <input type="hidden" name="id" value="<?php echo gk_e($order['id']); ?>">
                <input type="hidden" name="delivery_action" value="verify">
                <label class="dp-field">
                    <span>6-digit secret code</span>
                    <input name="delivery_code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" minlength="6" required autocomplete="one-time-code" placeholder="••••••">
                </label>
                <button class="dp-btn dp-btn-primary dp-btn-block" type="submit">Verify &amp; complete delivery</button>
            </form>
        </section>
    <?php endif; ?>
<?php endif; ?>

<p class="dp-back"><a href="my-orders.php">← Back to my orders</a></p>
<?php gk_delivery_portal_close(); ?>
