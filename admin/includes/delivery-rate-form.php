<?php
$deliverySettings = gk_delivery_settings();
$rateValue = number_format((float) $deliverySettings['rate'], 2, '.', '');
if (isset($deliveryRateInput)) {
    $rateValue = (string) $deliveryRateInput;
}
?>
<form method="post" action="delivery.php" class="ap-stack">
    <?php echo gk_csrf_field(); ?>
    <input type="hidden" name="admin_action" value="save_rate">
    <section class="ap-card">
        <p class="ap-kicker">Checkout</p>
        <h2>Delivery Charge Settings</h2>
        <p class="ap-help">New carts and new orders use this rate. Distance is rounded up to the next kilometer, then multiplied by the rate. Orders already placed keep the rate saved on that order.</p>
        <div class="ap-field">
            <label for="delivery_per_km">Delivery Charge Per Kilometer (₹)</label>
            <input id="delivery_per_km" name="delivery_per_km" type="number" inputmode="decimal" min="0" max="10000" step="0.01" required value="<?php echo gk_e($rateValue); ?>">
        </div>
        <p>Current Rate: <?php echo gk_e(gk_delivery_rate_text($deliverySettings['rate'])); ?></p>
        <div class="ap-actions">
            <button class="ap-btn ap-btn-primary" type="submit">Save Changes</button>
        </div>
    </section>
</form>
