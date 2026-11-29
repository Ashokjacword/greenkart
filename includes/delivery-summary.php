<?php
$quote = is_array($deliveryQuote ?? null) ? $deliveryQuote : gk_delivery_for_cart();
$ready = !empty($quote['ok']) && !empty($quote['enabled']) && ($quote['shop_name'] ?? '') !== '';
$state = 'error';
if (!empty($quote['needs_location'])) {
    $state = 'need';
} elseif (!empty($quote['ok']) && empty($quote['enabled'])) {
    $state = 'off';
} elseif ($ready) {
    $state = 'ready';
}
$dash = '—';
$locationText = (!empty($quote['latitude']) && !empty($quote['longitude'])) ? $quote['latitude'] . ', ' . $quote['longitude'] : $dash;
?>
<?php if (($quote['message'] ?? '') !== ''): ?>
    <p class="free-note" id="delivery-message"><?php echo gk_e($quote['message']); ?></p>
<?php else: ?>
    <p class="free-note" id="delivery-message"></p>
<?php endif; ?>
<div class="totals" id="delivery-totals" data-state="<?php echo gk_e($state); ?>">
    <div><span>Customer location</span><span id="delivery-location"><?php echo gk_e($ready || $locationText !== $dash ? $locationText : $dash); ?></span></div>
    <div><span>Nearest shop</span><span id="delivery-shop"><?php echo gk_e($ready ? $quote['shop_name'] : $dash); ?></span></div>
    <div><span>Shop address</span><span id="delivery-shop-address"><?php echo gk_e($ready ? $quote['shop_address'] : $dash); ?></span></div>
    <div><span>Distance</span><span id="delivery-distance"><?php echo $ready ? gk_e(gk_delivery_km_label($quote['distance_km']) . ' KM') : $dash; ?></span></div>
    <div><span>Billable distance</span><span id="delivery-billable"><?php echo $ready ? gk_e((int) $quote['billable_km'] . ' KM') : $dash; ?></span></div>
    <div><span>Delivery rate</span><span id="delivery-rate"><?php echo gk_e(gk_delivery_rate_text($quote['rate'] ?? 0)); ?></span></div>
    <div><span>Item Total</span><span id="delivery-subtotal"><?php echo gk_e(gk_money($quote['subtotal'] ?? 0)); ?></span></div>
    <div><span>Delivery Charges</span><span id="delivery-charge"><?php echo !empty($quote['ok']) ? gk_e(gk_delivery_money($quote['charge'])) : $dash; ?></span></div>
    <div class="grand"><span>Total</span><span id="delivery-total"><?php echo !empty($quote['ok']) ? gk_e(gk_delivery_money($quote['total'])) : $dash; ?></span></div>
</div>
<?php
if ($state === 'need') {
    gk_delivery_script();
}
