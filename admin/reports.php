<?php
require __DIR__ . '/includes/init.php';
gk_admin_begin();

$orders = gk_orders();
$paid = [];
foreach ($orders as $order) {
    if (($order['status'] ?? '') !== 'cancelled') {
        $paid[] = $order;
    }
}
$revenue = 0;
foreach ($paid as $order) {
    $revenue += (float) ($order['totals']['total'] ?? 0);
}
$average = $paid ? $revenue / count($paid) : 0;
$months = gk_sales_by_month();
$thisKey = date('Y-m');
$lastKey = date('Y-m', strtotime(date('Y-m-01') . ' -1 month'));
$thisMonth = 0;
$lastMonth = 0;
foreach ($orders as $order) {
    if (($order['status'] ?? '') === 'cancelled') {
        continue;
    }
    $key = date('Y-m', strtotime($order['created_at'] ?? 'now'));
    $total = (float) ($order['totals']['total'] ?? 0);
    if ($key === $thisKey) {
        $thisMonth += $total;
    } elseif ($key === $lastKey) {
        $lastMonth += $total;
    }
}
$mix = gk_catalog_mix();
$maxMix = 1;
foreach ($mix as $row) {
    $maxMix = max($maxMix, (int) $row['count']);
}
$enquiryCounts = gk_status_counts(gk_enquiries());

gk_admin_open('Reports', 'reports');
?>
<section class="ap-stats">
    <article class="ap-stat"><div class="ap-stat-icon"><?php echo gk_admin_icon('chart'); ?></div><div><p>Revenue</p><strong><?php echo gk_e(gk_money($revenue)); ?></strong><em>Completed and open orders</em></div></article>
    <article class="ap-stat"><div class="ap-stat-icon"><?php echo gk_admin_icon('cart'); ?></div><div><p>Average order</p><strong><?php echo gk_e(gk_money($average)); ?></strong><em><?php echo count($paid); ?> orders counted</em></div></article>
    <article class="ap-stat"><div class="ap-stat-icon"><?php echo gk_admin_icon('leaf'); ?></div><div><p>This month</p><strong><?php echo gk_e(gk_money($thisMonth)); ?></strong><em>Last month <?php echo gk_e(gk_money($lastMonth)); ?></em></div></article>
</section>
<div class="ap-grid">
    <section class="ap-card">
        <p class="ap-kicker">Revenue</p>
        <h2>By month</h2>
        <?php gk_admin_bars($months, 'total', true); ?>
    </section>
    <section class="ap-card">
        <p class="ap-kicker">Catalog</p>
        <h2>Products</h2>
        <div class="ap-bars">
            <?php foreach ($mix as $row): ?>
                <div class="ap-bar">
                    <span><?php echo gk_e($row['name']); ?></span>
                    <div class="ap-bar-track"><div style="width:<?php echo (int) round(($row['count'] / $maxMix) * 100); ?>%"></div></div>
                    <strong><?php echo (int) $row['count']; ?></strong>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
</div>
<div class="ap-grid ap-grid-even">
    <section class="ap-card">
        <p class="ap-kicker">Bestsellers</p>
        <h2>From orders</h2>
        <div class="ap-table-wrap">
            <table class="ap-table">
                <thead><tr><th>Product</th><th>Qty</th><th>Revenue</th></tr></thead>
                <tbody>
                <?php foreach (gk_top_products(6) as $row): ?>
                    <tr>
                        <td data-label="Product">
                            <div class="ap-person">
                                <?php $src = gk_admin_img($row['image']); ?>
                                <?php if ($src !== ''): ?><img class="ap-thumb" src="<?php echo gk_e($src); ?>" alt=""><?php endif; ?>
                                <strong><?php echo gk_e($row['name']); ?></strong>
                            </div>
                        </td>
                        <td data-label="Qty"><?php echo (int) $row['qty']; ?></td>
                        <td data-label="Revenue"><?php echo gk_e(gk_money($row['revenue'])); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
    <section class="ap-card">
        <p class="ap-kicker">Inbox</p>
        <h2>Enquiries</h2>
        <ul class="ap-legend">
            <?php foreach (gk_enquiry_statuses() as $status): ?>
                <li><span><?php echo gk_e(ucfirst($status)); ?></span><strong><?php echo (int) ($enquiryCounts[$status] ?? 0); ?></strong></li>
            <?php endforeach; ?>
        </ul>
        <p class="ap-muted" style="margin-top:18px"><?php echo count(gk_members()); ?> registered members.</p>
    </section>
</div>
<?php gk_admin_close(); ?>
