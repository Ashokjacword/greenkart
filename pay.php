<?php
require_once __DIR__ . '/includes/data.php';

$orderId = gk_upi_reference($_GET['order'] ?? $_POST['order'] ?? '');
$order = $orderId !== '' ? gk_find_order($orderId) : null;
if (!$order || !gk_customer_can_view_order($order) || ($order['payment'] ?? '') !== 'upi') {
    $pageTitle = 'Payment';
    $activeNav = '';
    $bodyClass = 'page-checkout';
    require __DIR__ . '/includes/header.php';
    echo '<div class="container page-wrap"><div class="empty-state panel"><h2>This payment page is not available</h2><p class="muted">Open it from your checkout confirmation in this browser.</p><a class="btn-solid" href="index.php">Back to GreenKart</a></div></div>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$errors = [];
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['action'] ?? '') === 'submit_utr') {
    if (!gk_csrf_ok()) {
        $errors[] = 'The form expired. Please try again.';
    } else {
        $utr = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) ($_POST['utr'] ?? '')));
        $app = (string) ($_POST['paid_with'] ?? 'other');
        if (strlen($utr) < 6 || strlen($utr) > 35) {
            $errors[] = 'Enter the UPI reference or UTR from your payment app.';
        } elseif (!gk_submit_upi_reference($order['id'], $utr, $app)) {
            $errors[] = 'This payment can no longer be updated.';
        } else {
            gk_safe_redirect('pay.php?order=' . rawurlencode($order['id']) . '&submitted=1');
        }
    }
    $order = gk_find_order($order['id']);
}

$settings = gk_upi_settings();
$amount = gk_upi_amount($order);
$links = gk_upi_links($order);
$device = gk_upi_device();
$qr = ($settings['upi_qr'] && $amount !== '') ? gk_upi_qr_svg(gk_upi_uri($order, '01')) : '';
$status = $order['payment_status'] ?? 'pending';
$missing = (string) ($_GET['missing'] ?? '');
$missingLabels = ['gpay' => 'Google Pay', 'phonepe' => 'PhonePe', 'paytm' => 'Paytm', 'other' => 'The UPI app'];
$returned = isset($_GET['Status']) || isset($_GET['txnId']) || isset($_GET['ApprovalRefNo']);

$pageTitle = 'Pay ' . gk_money($order['totals']['total']);
$activeNav = '';
$bodyClass = 'page-checkout';
require __DIR__ . '/includes/header.php';

$buttons = [];
if ($settings['upi_gpay']) {
    $buttons[] = 'gpay';
}
if ($settings['upi_phonepe']) {
    $buttons[] = 'phonepe';
}
if ($settings['upi_paytm']) {
    $buttons[] = 'paytm';
}
if ($settings['upi_other']) {
    $buttons[] = 'other';
}
$marks = ['gpay' => 'G', 'phonepe' => 'Pe', 'paytm' => 'प', 'other' => 'UPI', 'qr' => 'QR'];
?>
<div class="container page-wrap">
    <div class="page-intro">
        <p class="crumbs"><a href="index.php">Home</a> / Pay</p>
        <h1>Pay <?php echo gk_e(gk_money($order['totals']['total'])); ?></h1>
        <p class="muted">Order <?php echo gk_e($order['id']); ?> · <?php echo gk_e(gk_payment_status_label($status)); ?></p>
        <p class="muted">Your order has been placed successfully. WhatsApp order confirmation will be sent to your registered mobile number.</p>
        <?php if (gk_current_member()): ?>
            <p class="muted"><a href="order-details.php?id=<?php echo gk_e(rawurlencode($order['id'])); ?>">View order details</a> · <a href="my-orders.php">My Orders</a></p>
        <?php endif; ?>
    </div>
    <?php if ($errors): ?>
        <div class="alert-soft">
            <?php foreach ($errors as $error): ?><p><?php echo gk_e($error); ?></p><?php endforeach; ?>
        </div>
    <?php endif; ?>
    <?php if ($returned): ?>
        <div class="alert-soft"><p>Coming back from a payment app is not proof that the money arrived. Enter the UPI reference so the nursery can check it.</p></div>
    <?php elseif (isset($missingLabels[$missing])): ?>
        <div class="alert-soft"><p><?php echo gk_e($missingLabels[$missing]); ?> did not open on this device. Scan the QR code, or choose another app.</p></div>
    <?php endif; ?>
    <div class="checkout-layout">
        <div class="panel">
            <?php if ($status === 'paid'): ?>
                <div class="success-mark"><?php echo gk_icon('check'); ?></div>
                <h2>Payment confirmed</h2>
                <p>The nursery checked this payment and marked order <?php echo gk_e($order['id']); ?> as paid.</p>
            <?php elseif ($settings['upi_id'] === '' || $amount === ''): ?>
                <h2>UPI is not ready</h2>
                <p>Your order is saved as pending payment. The nursery has not added a UPI ID yet.</p>
            <?php else: ?>
                <h2>Pay with UPI</h2>
                <p class="muted">Your UPI app opens with the payee, amount, and order reference filled in. You only confirm it with your UPI PIN.</p>
                <?php if ($status !== 'paid'): ?>
                    <div class="upi-apps" style="margin-top:14px;">
                        <?php foreach ($buttons as $key): ?>
                            <?php
                            $href = '#upi-qr';
                            if ($device === 'android') {
                                $href = $links[$key]['android'];
                            } elseif ($device === 'ios') {
                                $href = $links[$key]['ios'];
                            }
                            ?>
                            <a class="upi-app" data-upi-app="<?php echo gk_e($key); ?>" data-upi-name="<?php echo gk_e($links[$key]['label']); ?>" href="<?php echo gk_e($href); ?>">
                                <span class="upi-mark upi-mark-<?php echo gk_e($key); ?>"><?php echo gk_e($marks[$key]); ?></span>
                                <span><?php echo gk_e($links[$key]['label']); ?></span>
                            </a>
                        <?php endforeach; ?>
                        <?php if ($settings['upi_qr'] && $qr !== ''): ?>
                            <a class="upi-app" href="#upi-qr">
                                <span class="upi-mark upi-mark-qr">QR</span>
                                <span>Scan UPI QR code</span>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                <?php if ($status === 'submitted'): ?>
                    <p class="preview-note" style="margin-top:16px;">Reference <?php echo gk_e($order['payment_utr']); ?> was submitted. The nursery confirms it in their UPI account. This is not a payment receipt.</p>
                <?php elseif ($status === 'rejected'): ?>
                    <p class="preview-note" style="margin-top:16px;">The nursery could not match the previous reference. If the money left your account, submit the reference shown in your UPI app.</p>
                <?php endif; ?>
                <?php if ($status !== 'paid'): ?>
                    <h2 style="margin-top:22px;">Payment reference</h2>
                    <p class="muted">After you authorise the payment, enter the UTR or UPI reference number.</p>
                    <form method="post">
                        <?php echo gk_csrf_field(); ?>
                        <input type="hidden" name="action" value="submit_utr">
                        <input type="hidden" name="order" value="<?php echo gk_e($order['id']); ?>">
                        <div class="form-group">
                            <label for="utr">UTR / UPI reference</label>
                            <input class="form-control" id="utr" name="utr" required minlength="6" maxlength="35" autocomplete="off" value="<?php echo gk_e($order['payment_utr'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="paid_with">Paid with</label>
                            <select class="form-control" id="paid_with" name="paid_with">
                                <option value="gpay">Google Pay</option>
                                <option value="phonepe">PhonePe</option>
                                <option value="paytm">Paytm</option>
                                <option value="qr">QR code</option>
                                <option value="other">Other UPI app</option>
                            </select>
                        </div>
                        <button class="btn-solid" type="submit"><?php echo $status === 'submitted' ? 'Update reference' : 'Submit reference'; ?></button>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        <aside class="summary-card" id="upi-qr">
            <h2>Your order</h2>
            <p class="upi-amount"><?php echo gk_e(gk_money($order['totals']['total'])); ?></p>
            <?php foreach ($order['items'] as $item): ?>
                <div class="summary-item">
                    <div>
                        <p class="item-name"><?php echo gk_e($item['name']); ?></p>
                        <p class="muted">Qty <?php echo (int) $item['qty']; ?></p>
                    </div>
                    <strong><?php echo gk_e(gk_money($item['line'])); ?></strong>
                </div>
            <?php endforeach; ?>
            <div class="totals">
                <div><span>Item Total</span><span><?php echo gk_e(gk_money($order['totals']['subtotal'] ?? 0)); ?></span></div>
                <div><span>Delivery</span><span><?php echo gk_e(gk_money($order['totals']['delivery'] ?? 0)); ?></span></div>
                <div class="grand"><span>Total payable</span><span><?php echo gk_e(gk_money($order['totals']['total'])); ?></span></div>
            </div>
            <?php if ($qr !== '' && $status !== 'paid'): ?>
                <div class="upi-qr">
                    <?php echo $qr; ?>
                    <p class="muted">Scan with any UPI app. The amount and order <?php echo gk_e($order['id']); ?> are inside the code.</p>
                </div>
            <?php elseif ($device === 'desktop' && $status !== 'paid' && $settings['upi_id'] !== ''): ?>
                <p class="care-note">On a computer, scan the QR with Google Pay, PhonePe, or Paytm on your phone.</p>
            <?php endif; ?>
            <p id="upi-fallback" class="care-note" hidden></p>
        </aside>
    </div>
</div>
<script>
document.querySelectorAll('[data-upi-app]').forEach(function (link) {
    link.addEventListener('click', function (event) {
        var desktop = window.matchMedia('(hover: hover) and (pointer: fine)').matches && !/Android|iPhone|iPad|iPod/i.test(navigator.userAgent);
        var note = document.getElementById('upi-fallback');
        var qr = document.getElementById('upi-qr');
        if (desktop) {
            event.preventDefault();
            if (note) {
                note.hidden = false;
                note.textContent = link.getAttribute('data-upi-name') + ' opens on a phone. Scan the QR code with that app.';
            }
            if (qr) { qr.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
            return;
        }
        window.setTimeout(function () {
            if (!document.hidden && note) {
                note.hidden = false;
                note.textContent = link.getAttribute('data-upi-name') + ' did not open. Scan the QR code, or choose another app.';
            }
        }, 1600);
    });
});
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
