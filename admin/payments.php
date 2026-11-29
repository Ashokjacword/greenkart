<?php
require __DIR__ . '/includes/init.php';
gk_admin_begin('payments.php');

$errors = [];
if (gk_admin_posted() && ($_POST['admin_action'] ?? '') === 'save') {
    $upiId = strtolower(gk_clean_text($_POST['upi_id'] ?? '', 120));
    $payee = gk_clean_text($_POST['upi_payee'] ?? '', 50);
    $note = gk_clean_text($_POST['upi_note'] ?? '', 60);
    if ($upiId !== '' && !gk_upi_id_valid($upiId)) {
        $errors[] = 'Enter a UPI ID such as name@bank.';
    }
    if ($payee === '') {
        $errors[] = 'Enter the name customers should see in the payment app.';
    }
    if ($note === '') {
        $errors[] = 'Enter a short payment note.';
    }
    if (!$errors) {
        $changes = [
            'upi_id' => $upiId,
            'upi_payee' => $payee,
            'upi_note' => $note,
            'upi_gpay' => isset($_POST['upi_gpay']) ? 1 : 0,
            'upi_phonepe' => isset($_POST['upi_phonepe']) ? 1 : 0,
            'upi_paytm' => isset($_POST['upi_paytm']) ? 1 : 0,
            'upi_other' => isset($_POST['upi_other']) ? 1 : 0,
            'upi_qr' => isset($_POST['upi_qr']) ? 1 : 0,
        ];
        $ok = gk_save_content($changes);
        if ($ok) {
            gk_log_admin('Updated UPI payment settings');
        }
        gk_admin_flash($ok ? 'success' : 'error', $ok ? 'UPI settings saved.' : 'Could not save UPI settings.');
        gk_safe_redirect('payments.php');
    }
}

$content = gk_site_content();
if ($errors) {
    $content['upi_id'] = strtolower(gk_clean_text($_POST['upi_id'] ?? '', 120));
    $content['upi_payee'] = gk_clean_text($_POST['upi_payee'] ?? '', 50);
    $content['upi_note'] = gk_clean_text($_POST['upi_note'] ?? '', 60);
    $content['upi_gpay'] = isset($_POST['upi_gpay']) ? 1 : 0;
    $content['upi_phonepe'] = isset($_POST['upi_phonepe']) ? 1 : 0;
    $content['upi_paytm'] = isset($_POST['upi_paytm']) ? 1 : 0;
    $content['upi_other'] = isset($_POST['upi_other']) ? 1 : 0;
    $content['upi_qr'] = isset($_POST['upi_qr']) ? 1 : 0;
}
$settings = gk_upi_settings();
if ($errors) {
    $settings['upi_id'] = gk_upi_id_valid($content['upi_id']) ? $content['upi_id'] : '';
    $settings['upi_payee'] = $content['upi_payee'] !== '' ? $content['upi_payee'] : 'GreenKart';
    $settings['upi_note'] = $content['upi_note'];
}
$staticQr = gk_upi_qr_svg(gk_upi_static_uri());

gk_admin_open('UPI payments', 'payments', [['Pages', 'pages.php'], ['UPI']]);
gk_admin_errors($errors);
?>
<form method="post" class="ap-stack">
    <?php echo gk_csrf_field(); ?>
    <input type="hidden" name="admin_action" value="save">
    <section class="ap-card">
        <p class="ap-kicker">Nursery</p>
        <h2>UPI account</h2>
        <p class="ap-help">These details are filled into every payment app and QR code. Nothing here is written into the shop code.</p>
        <?php gk_admin_field('upi_id', 'UPI ID', $content['upi_id'] ?? '', false); ?>
        <?php gk_admin_field('upi_payee', 'Payee name', $content['upi_payee'] ?? 'GreenKart', false); ?>
        <?php gk_admin_field('upi_note', 'Payment note', $content['upi_note'] ?? 'GreenKart order', false); ?>
        <p class="ap-help">The order number is added to the note automatically. The amount always comes from the saved order.</p>
    </section>
    <section class="ap-card">
        <p class="ap-kicker">Checkout</p>
        <h2>Payment buttons</h2>
        <label class="ap-check"><input type="checkbox" name="upi_gpay" value="1"<?php echo !empty($content['upi_gpay']) ? ' checked' : ''; ?>> Google Pay</label>
        <label class="ap-check"><input type="checkbox" name="upi_phonepe" value="1"<?php echo !empty($content['upi_phonepe']) ? ' checked' : ''; ?>> PhonePe</label>
        <label class="ap-check"><input type="checkbox" name="upi_paytm" value="1"<?php echo !empty($content['upi_paytm']) ? ' checked' : ''; ?>> Paytm</label>
        <label class="ap-check"><input type="checkbox" name="upi_other" value="1"<?php echo !empty($content['upi_other']) ? ' checked' : ''; ?>> Other UPI apps</label>
        <label class="ap-check"><input type="checkbox" name="upi_qr" value="1"<?php echo !isset($content['upi_qr']) || !empty($content['upi_qr']) ? ' checked' : ''; ?>> QR code</label>
    </section>
    <div class="ap-savebar">
        <button class="ap-btn ap-btn-primary" type="submit">Save UPI settings</button>
    </div>
</form>
<?php if ($staticQr !== ''): ?>
    <section class="ap-card" style="margin-top:16px;">
        <p class="ap-kicker">Your UPI ID</p>
        <h2><?php echo gk_e($settings['upi_payee']); ?></h2>
        <p class="ap-help">This code identifies <?php echo gk_e($settings['upi_id']); ?> and does not include an order amount. Each customer order gets its own code with the exact total.</p>
        <div class="ap-upi-qr"><?php echo $staticQr; ?></div>
    </section>
<?php endif; ?>
<?php gk_admin_close(); ?>
