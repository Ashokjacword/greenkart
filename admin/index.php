<?php
require __DIR__ . '/includes/init.php';
gk_admin_begin();

$orders = gk_orders();
$enquiries = gk_enquiries();
$members = gk_members();
$products = gk_stored_products();
$revenue = 0;
$pending = 0;
foreach ($orders as $order) {
    if (($order['status'] ?? '') === 'pending') {
        $pending++;
    }
    if (($order['status'] ?? '') !== 'cancelled') {
        $revenue += (float) ($order['totals']['total'] ?? 0);
    }
}
$fresh = 0;
foreach ($enquiries as $row) {
    if (($row['status'] ?? '') === 'new') {
        $fresh++;
    }
}
$reviewStats = gk_review_stats();
$stats = [
    ['Revenue', gk_money($revenue), 'Excludes cancelled orders', 'chart'],
    ['Orders', (string) count($orders), $pending . ' waiting', 'cart'],
    ['Enquiries', (string) count($enquiries), $fresh . ' unread', 'mail'],
    ['Members', (string) count($members), 'Registered accounts', 'user'],
    ['Products', (string) count($products), count(gk_stored_categories()) . ' categories', 'pot'],
    ['Reviews', (string) $reviewStats['total'], $reviewStats['pending'] . ' pending', 'star'],
    ['Pending', (string) $pending, 'Orders to confirm', 'truck'],
];
$months = gk_sales_by_month();
$statusCounts = gk_status_counts($orders);

gk_admin_open('Dashboard', 'dashboard');
?>
<section class="ap-stats">
    <?php foreach ($stats as $stat): ?>
        <article class="ap-stat">
            <div class="ap-stat-icon"><?php echo gk_admin_icon($stat[3]); ?></div>
            <div>
                <p><?php echo gk_e($stat[0]); ?></p>
                <strong><?php echo gk_e($stat[1]); ?></strong>
                <em><?php echo gk_e($stat[2]); ?></em>
            </div>
        </article>
    <?php endforeach; ?>
</section>

<div class="ap-grid">
    <section class="ap-card">
        <div class="ap-card-head">
            <div>
                <p class="ap-kicker">Six months</p>
                <h2>Sales</h2>
            </div>
        </div>
        <?php gk_admin_bars($months, 'total', true); ?>
    </section>
    <section class="ap-card">
        <div class="ap-card-head">
            <div>
                <p class="ap-kicker">Orders</p>
                <h2>Status</h2>
            </div>
        </div>
        <?php
        $totalOrders = count($orders);
        $colors = [
            'pending' => '#c4a574',
            'confirmed' => '#1f4d38',
            'packed' => '#6e8f78',
            'shipped' => '#143028',
            'delivered' => '#8eae96',
            'cancelled' => '#c9b8b2',
        ];
        if ($totalOrders < 1) {
            echo '<p class="ap-empty">No orders yet.</p>';
        } else {
            $stops = [];
            $cursor = 0;
            foreach (gk_order_statuses() as $status) {
                $count = $statusCounts[$status] ?? 0;
                if ($count < 1) {
                    continue;
                }
                $next = $cursor + ($count / $totalOrders * 100);
                $stops[] = $colors[$status] . ' ' . round($cursor, 2) . '% ' . round($next, 2) . '%';
                $cursor = $next;
            }
            echo '<div class="ap-donut-wrap"><div class="ap-donut" style="background:conic-gradient(' . implode(',', $stops) . ')"></div><ul class="ap-legend">';
            foreach (gk_order_statuses() as $status) {
                $count = $statusCounts[$status] ?? 0;
                if ($count < 1) {
                    continue;
                }
                echo '<li><span><i class="ap-swatch" style="background:' . $colors[$status] . '"></i>' . gk_e(ucfirst($status)) . '</span><strong>' . (int) $count . '</strong></li>';
            }
            echo '</ul></div>';
        }
        ?>
    </section>
</div>

<div class="ap-grid ap-grid-even">
    <section class="ap-card">
        <div class="ap-card-head">
            <div>
                <p class="ap-kicker">Latest</p>
                <h2>Orders</h2>
            </div>
            <a class="ap-btn ap-btn-line ap-btn-sm" href="orders.php">All orders</a>
        </div>
        <div class="ap-table-wrap">
            <table class="ap-table">
                <thead><tr><th>Order</th><th>Total</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach (array_slice($orders, 0, 5) as $order): ?>
                    <tr>
                        <td data-label="Order"><a href="order.php?id=<?php echo gk_e($order['id']); ?>"><strong><?php echo gk_e($order['id']); ?></strong></a><br><span class="ap-muted"><?php echo gk_e($order['name']); ?></span></td>
                        <td data-label="Total"><?php echo gk_e(gk_money($order['totals']['total'] ?? 0)); ?></td>
                        <td data-label="Status"><?php echo gk_admin_badge($order['status'] ?? 'pending'); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
    <section class="ap-card">
        <div class="ap-card-head">
            <div>
                <p class="ap-kicker">Inbox</p>
                <h2>Enquiries</h2>
            </div>
            <a class="ap-btn ap-btn-line ap-btn-sm" href="enquiries.php">All enquiries</a>
        </div>
        <div class="ap-table-wrap">
            <table class="ap-table">
                <thead><tr><th>From</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach (array_slice($enquiries, 0, 5) as $row): ?>
                    <tr>
                        <td data-label="From"><a href="enquiry.php?id=<?php echo gk_e($row['id']); ?>"><strong><?php echo gk_e($row['name']); ?></strong></a><br><span class="ap-muted"><?php echo gk_e(gk_format_when($row['created_at'])); ?></span></td>
                        <td data-label="Status"><?php echo gk_admin_badge($row['status'] ?? 'new'); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<div class="ap-grid ap-grid-even">
    <section class="ap-card">
        <p class="ap-kicker">Recent</p>
        <h2>Activity</h2>
        <ul class="ap-activity">
            <?php foreach (gk_recent_activity(7) as $event): ?>
                <li>
                    <i class="ap-dot ap-dot-<?php echo gk_e(preg_replace('/[^a-z]/', '', $event['type'] ?? 'admin')); ?>"></i>
                    <div>
                        <strong><?php echo gk_e($event['text'] ?? ''); ?></strong>
                        <p class="ap-muted"><?php echo gk_e(gk_format_when($event['created_at'] ?? '')); ?></p>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
    <section class="ap-card">
        <p class="ap-kicker">Start here</p>
        <h2>Quick actions</h2>
        <div class="ap-quick">
            <a href="product.php">Add a product <span>→</span></a>
            <a href="homepage.php">Edit the homepage <span>→</span></a>
            <a href="orders.php">Review orders <span>→</span></a>
            <a href="enquiries.php">Read enquiries <span>→</span></a>
        </div>
    </section>
</div>
<?php gk_admin_close(); ?>
