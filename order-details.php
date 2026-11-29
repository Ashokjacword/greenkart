<?php
require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/order-ui.php';

$member = gk_member_require_login('my-orders.php');
$orderId = trim((string) ($_GET['id'] ?? ''));
$order = $orderId !== '' ? gk_member_find_order($member, $orderId) : null;

if (!$order) {
    $pageTitle = 'Order not found';
    $activeNav = '';
    $bodyClass = 'page-orders';
    require __DIR__ . '/includes/header.php';
    echo '<link rel="stylesheet" href="assets/css/orders.css">';
    echo '<div class="container page-wrap"><div class="empty-state panel"><div class="empty-icon">' . gk_icon('cart') . '</div>';
    echo '<h2>Order not available</h2><p class="muted">That order was not found in your account.</p>';
    echo '<a class="btn-solid" href="my-orders.php">Back to My Orders</a></div></div>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$pageTitle = 'Order ' . $order['id'];
$activeNav = '';
$bodyClass = 'page-orders';
require __DIR__ . '/includes/header.php';
?>
<link rel="stylesheet" href="assets/css/orders.css">
<div class="container page-wrap gk-orders-page">
    <div class="gk-orders-hero">
        <div>
            <p class="crumbs"><a href="index.php">Home</a> / <a href="my-orders.php">My Orders</a> / <?php echo gk_e($order['id']); ?></p>
            <h1><?php echo gk_e($order['id']); ?></h1>
            <p><?php echo gk_e($order['placed_on'] !== '' ? $order['placed_on'] : gk_format_when($order['created_at'] ?? '')); ?></p>
        </div>
        <div class="gk-order-badges">
            <?php echo gk_order_badge($order['status'] ?? 'pending'); ?>
            <?php echo gk_order_badge($order['payment_status'] ?? 'not_required', 'payment'); ?>
        </div>
    </div>

    <div class="gk-order-detail-grid">
        <div>
            <section class="gk-order-panel">
                <h2>Order tracking</h2>
                <?php gk_order_tracker($order['status'] ?? 'pending'); ?>
                <p class="muted">Status updates when the nursery moves your order forward.</p>
            </section>

            <section class="gk-order-panel">
                <h2>Items ordered</h2>
                <div class="gk-order-items">
                    <?php foreach ((array) ($order['items'] ?? []) as $item): ?>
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
                </div>
                <div class="gk-order-totals">
                    <div><span>Items subtotal</span><span><?php echo gk_e(gk_money($order['totals']['subtotal'] ?? 0)); ?></span></div>
                    <div><span>Delivery charges</span><span><?php echo gk_e(gk_money($order['totals']['delivery'] ?? 0)); ?></span></div>
                    <div class="grand"><span>Total paid / payable</span><span><?php echo gk_e(gk_money($order['totals']['total'] ?? 0)); ?></span></div>
                </div>
            </section>
        </div>

        <div>
            <section class="gk-order-panel">
                <h2>Delivery details</h2>
                <div class="gk-order-meta-list">
                    <div><span>Name</span><strong><?php echo gk_e($order['name']); ?></strong></div>
                    <div><span>Mobile</span><strong><?php echo gk_e($order['phone']); ?></strong></div>
                    <div><span>Address</span><strong><?php echo gk_e($order['address']); ?><br><?php echo gk_e($order['city']); ?> <?php echo gk_e($order['pincode']); ?></strong></div>
                    <div><span>Arriving</span><strong><?php echo gk_e($order['delivery_label'] !== '' ? $order['delivery_label'] : '—'); ?></strong></div>
                    <?php if ($order['distance_km'] !== null): ?>
                        <div><span>Distance</span><strong><?php echo gk_e(gk_delivery_km_label($order['distance_km']) . ' KM'); ?></strong></div>
                    <?php endif; ?>
                    <?php if ($order['billable_km'] !== null): ?>
                        <div><span>Billable distance</span><strong><?php echo (int) $order['billable_km']; ?> KM</strong></div>
                    <?php endif; ?>
                    <?php if (($order['shop_name'] ?? '') !== ''): ?>
                        <div><span>Nearest shop</span><strong><?php echo gk_e($order['shop_name']); ?></strong></div>
                    <?php endif; ?>
                </div>
            </section>

            <section class="gk-order-panel">
                <h2>Payment</h2>
                <div class="gk-order-meta-list">
                    <div><span>Method</span><strong><?php echo gk_e(gk_payment_label($order['payment'] ?? '')); ?></strong></div>
                    <div><span>Status</span><strong><?php echo gk_e(gk_payment_status_label($order['payment_status'] ?? 'not_required')); ?></strong></div>
                </div>
                <?php if (($order['payment'] ?? '') === 'upi' && in_array(($order['payment_status'] ?? ''), ['pending', 'submitted', 'rejected'], true)): ?>
                    <p style="margin-top:14px;"><a class="btn-solid" href="pay.php?order=<?php echo gk_e(rawurlencode($order['id'])); ?>">Open Payment Page</a></p>
                <?php endif; ?>
            </section>

            <?php
            $activeAssignment = gk_delivery_active_assignment_for_order((int) ($order['db_id'] ?? 0));
            $canRevealCode = $activeAssignment
                && !in_array(($order['status'] ?? ''), ['delivered', 'cancelled'], true);
            ?>
            <?php if ($canRevealCode): ?>
            <section class="gk-order-panel" id="gk-delivery-code-panel"
                     data-order-id="<?php echo gk_e($order['id']); ?>"
                     data-csrf="<?php echo gk_e(gk_csrf_token()); ?>">
                <h2>Secret delivery code</h2>
                <p class="muted">Your delivery boy will ask for this code after handing over your order.</p>
                <div class="gk-order-actions" style="margin-top:12px;">
                    <button type="button" class="btn-solid" id="gk-reveal-delivery-code">Show Secret Delivery Code</button>
                </div>
                <div id="gk-delivery-code-result" hidden style="margin-top:14px;">
                    <p><strong>Your Delivery Code: <span id="gk-delivery-code-value"></span></strong></p>
                    <p class="muted">Share this code with your delivery boy after receiving your parcel.</p>
                </div>
                <p id="gk-delivery-code-error" class="muted" hidden style="margin-top:10px;color:#8a1f1a;"></p>
            </section>
            <?php endif; ?>

            <section class="gk-order-panel">
                <h2>Need help?</h2>
                <p class="muted">Ask the nursery about this order in live chat.</p>
                <div class="gk-order-actions">
                    <a class="btn-line" href="my-orders.php">Back to My Orders</a>
                    <a class="btn-solid" href="plants.php">Shop again</a>
                </div>
            </section>
        </div>
    </div>
</div>
<?php if (!empty($canRevealCode)): ?>
<script>
(function () {
    var panel = document.getElementById('gk-delivery-code-panel');
    var btn = document.getElementById('gk-reveal-delivery-code');
    if (!panel || !btn) return;
    btn.addEventListener('click', function () {
        btn.disabled = true;
        var body = new FormData();
        body.append('csrf', panel.getAttribute('data-csrf') || '');
        body.append('order_id', panel.getAttribute('data-order-id') || '');
        fetch('order-delivery-code.php', { method: 'POST', body: body, credentials: 'same-origin' })
            .then(function (res) { return res.json().then(function (data) { return { ok: res.ok, data: data }; }); })
            .then(function (result) {
                var err = document.getElementById('gk-delivery-code-error');
                if (!result.ok || !result.data || !result.data.ok) {
                    err.hidden = false;
                    err.textContent = (result.data && result.data.message) ? result.data.message : 'Could not reveal the code.';
                    btn.disabled = false;
                    return;
                }
                err.hidden = true;
                document.getElementById('gk-delivery-code-value').textContent = result.data.code;
                document.getElementById('gk-delivery-code-result').hidden = false;
                btn.hidden = true;
            })
            .catch(function () {
                var err = document.getElementById('gk-delivery-code-error');
                err.hidden = false;
                err.textContent = 'Could not reveal the code. Please try again.';
                btn.disabled = false;
            });
    });
})();
</script>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
