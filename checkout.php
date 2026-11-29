<?php
require_once __DIR__ . '/includes/data.php';

$placedId = $_GET['placed'] ?? '';
$order = null;
if ($placedId !== '' && !empty($_SESSION['last_order']) && $_SESSION['last_order']['id'] === $placedId) {
    $order = $_SESSION['last_order'];
}

$pageTitle = $order ? 'Order Placed' : 'Checkout';
$activeNav = '';
$bodyClass = 'page-checkout';
require __DIR__ . '/includes/header.php';

$items = gk_cart_items();
$totals = gk_cart_totals();
$errors = gk_errors();
$old = gk_old_input();
$user = gk_user();
$tomorrow = date('D, d M', strtotime('+1 day'));
$later = date('D, d M', strtotime('+2 days'));
$payment = $old['payment'] ?? 'upi';
$deliveryDay = $old['delivery_day'] ?? 'tomorrow';
if (empty($_SESSION['gk_checkout_token']) || !is_string($_SESSION['gk_checkout_token'])) {
    $_SESSION['gk_checkout_token'] = bin2hex(random_bytes(16));
}
$upiReady = gk_upi_settings()['upi_id'] !== '';
$member = gk_current_member();
$defaultPhone = $old['phone'] ?? ($member['phone'] ?? '');
?>
<div class="container page-wrap">
    <?php if ($order): ?>
        <div class="panel success-state">
            <div class="success-mark"><?php echo gk_icon('check'); ?></div>
            <h1>Order placed</h1>
            <p class="muted">Order <?php echo gk_e($order['id']); ?> · <?php echo gk_e($order['placed_on']); ?></p>
            <p>Deliver to <?php echo gk_e($order['name']); ?>, <?php echo gk_e($order['address']); ?>, <?php echo gk_e($order['city']); ?> - <?php echo gk_e($order['pincode']); ?></p>
            <p>Arriving <?php echo gk_e($order['delivery_label']); ?> · <?php echo gk_e(gk_payment_label($order['payment'])); ?></p>
            <div class="totals" style="max-width:360px;margin:16px auto 20px;text-align:left;">
                <?php foreach ($order['items'] as $item): ?>
                    <div>
                        <span><?php echo gk_e($item['name']); ?> × <?php echo (int) $item['qty']; ?></span>
                        <span><?php echo gk_e(gk_money($item['line'])); ?></span>
                    </div>
                <?php endforeach; ?>
                <div><span>Item Total</span><span><?php echo gk_e(gk_money($order['totals']['subtotal'] ?? 0)); ?></span></div>
                <div><span>Delivery Charges</span><span><?php echo gk_e(gk_money($order['totals']['delivery'] ?? 0)); ?></span></div>
                <div class="grand"><span>Total</span><span><?php echo gk_e(gk_money($order['totals']['total'])); ?></span></div>
            </div>
            <p class="preview-note">Your order is saved. Card and cash payments are confirmed by the nursery.</p>
            <p class="preview-note">Your order has been placed successfully. WhatsApp order confirmation will be sent to your registered mobile number.</p>
            <div style="display:flex;flex-wrap:wrap;gap:10px;justify-content:center;">
                <?php if ($user): ?>
                    <a class="btn-solid" href="order-details.php?id=<?php echo gk_e(rawurlencode($order['id'])); ?>">View Order Details</a>
                    <a class="btn-line" href="my-orders.php">View My Orders</a>
                <?php endif; ?>
                <a class="<?php echo $user ? 'btn-line' : 'btn-solid'; ?>" href="plants.php">Continue Shopping</a>
            </div>
        </div>
    <?php elseif (!$items): ?>
        <div class="empty-state panel">
            <div class="empty-icon"><?php echo gk_icon('cart'); ?></div>
            <h2>Your cart is empty</h2>
            <p class="muted">Add something you love before checkout.</p>
            <a class="btn-solid" href="plants.php">Browse Plants</a>
        </div>
    <?php else: ?>
        <div class="page-intro">
            <p class="crumbs"><a href="index.php">Home</a> / <a href="cart.php">Cart</a> / Checkout</p>
            <h1>Checkout</h1>
        </div>
        <?php if ($errors): ?>
            <div class="alert-soft">
                <?php foreach ($errors as $error): ?>
                    <p><?php echo gk_e($error); ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <form method="post" class="checkout-layout">
            <input type="hidden" name="action" value="place_order">
            <input type="hidden" name="checkout_token" value="<?php echo gk_e($_SESSION['gk_checkout_token']); ?>">
            <div class="panel">
                <h2>Delivery Address</h2>
                <div class="form-group">
                    <label for="name">Full name</label>
                    <input class="form-control" id="name" name="name" required value="<?php echo gk_e($old['name'] ?? ($user['name'] ?? '')); ?>">
                </div>
                <div class="form-group">
                    <label for="phone">Mobile number</label>
                    <input class="form-control" id="phone" name="phone" inputmode="numeric" required value="<?php echo gk_e($defaultPhone); ?>" placeholder="10-digit mobile">
                </div>
                <div class="form-group">
                    <label for="address">Address</label>
                    <textarea class="form-control" id="address" name="address" rows="3" required><?php echo gk_e($old['address'] ?? ''); ?></textarea>
                </div>
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label for="city">City</label>
                        <input class="form-control" id="city" name="city" required value="<?php echo gk_e($old['city'] ?? 'Ranchi'); ?>">
                    </div>
                    <div class="col-md-6 form-group">
                        <label for="pincode">PIN code</label>
                        <input class="form-control" id="pincode" name="pincode" inputmode="numeric" required value="<?php echo gk_e($old['pincode'] ?? '834001'); ?>">
                    </div>
                </div>

                <h2>Delivery Date</h2>
                <div class="pay-list">
                    <label class="pay-option">
                        <input type="radio" name="delivery_day" value="tomorrow"<?php echo $deliveryDay === 'tomorrow' ? ' checked' : ''; ?>>
                        <span>Tomorrow, <?php echo gk_e($tomorrow); ?></span>
                    </label>
                    <label class="pay-option">
                        <input type="radio" name="delivery_day" value="later"<?php echo $deliveryDay === 'later' ? ' checked' : ''; ?>>
                        <span><?php echo gk_e($later); ?></span>
                    </label>
                </div>

                <h2 style="margin-top:18px;">Payment Method</h2>
                <div class="pay-list">
                    <?php
                    $methods = [
                        'upi' => 'UPI (PhonePe/Google Pay)',
                        'card' => 'Card / Debit Card',
                        'cod' => 'Cash on Delivery',
                    ];
                    foreach ($methods as $code => $label):
                    ?>
                        <label class="pay-option">
                            <input type="radio" name="payment" value="<?php echo gk_e($code); ?>"<?php echo $payment === $code ? ' checked' : ''; ?>>
                            <span><?php echo gk_e($label); ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <p class="care-note"><?php echo $upiReady ? 'UPI opens your payment app with the amount filled in.' : 'Add a UPI ID in the nursery desk before customers can pay by UPI.'; ?></p>
            </div>
            <aside class="summary-card">
                <h2>Your Order</h2>
                <?php foreach ($items as $item): ?>
                    <div class="summary-item">
                        <img src="<?php echo gk_e(gk_img($item['product']['image'])); ?>" alt="">
                        <div>
                            <p class="item-name"><?php echo gk_e($item['product']['name']); ?></p>
                            <p class="muted">Qty <?php echo (int) $item['qty']; ?><?php echo $item['size'] !== '' ? ' · ' . gk_e($item['size']) : ''; ?></p>
                        </div>
                        <strong><?php echo gk_e(gk_money($item['line'])); ?></strong>
                    </div>
                <?php endforeach; ?>
                <?php $deliveryQuote = $totals['quote']; require __DIR__ . '/includes/delivery-summary.php'; ?>
                <button type="submit" class="btn-solid btn-block">Place Order</button>
            </aside>
        </form>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
