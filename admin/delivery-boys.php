<?php
require __DIR__ . '/includes/init.php';
gk_admin_begin('delivery-boys.php');

$q = gk_admin_query();
$status = gk_admin_status(['all', 'active', 'inactive']);
$rows = [];
foreach (gk_delivery_boys($status === 'all' ? null : $status) as $boy) {
    $hay = strtolower($boy['name'] . ' ' . $boy['mobile'] . ' ' . $boy['username'] . ' ' . $boy['email']);
    if ($q !== '' && strpos($hay, $q) === false) {
        continue;
    }
    $rows[] = $boy;
}
$slice = gk_admin_slice($rows, 12);

gk_admin_open('Delivery Boys', 'delivery_boys', [['Delivery Boys', '']]);
?>
<div class="ap-toolbar">
    <a class="ap-btn ap-btn-primary" href="delivery-boy.php"><?php echo gk_admin_icon('plus'); ?> Add delivery boy</a>
</div>
<?php gk_admin_filters($_GET['q'] ?? '', $status, ['active', 'inactive']); ?>
<section class="ap-card">
    <div class="ap-card-head">
        <div>
            <p class="ap-kicker"><?php echo (int) $slice['total']; ?> accounts</p>
            <h2>Delivery boys</h2>
        </div>
    </div>
    <?php if (!$slice['rows']): ?>
        <p class="ap-muted">No delivery boys yet. Add one to start assigning orders.</p>
    <?php else: ?>
        <div class="ap-table-wrap">
            <table class="ap-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Username</th>
                        <th>Mobile</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($slice['rows'] as $boy): ?>
                        <tr>
                            <td data-label="Name"><strong><?php echo gk_e($boy['name']); ?></strong></td>
                            <td data-label="Username"><?php echo gk_e($boy['username']); ?></td>
                            <td data-label="Mobile"><?php echo gk_e($boy['mobile']); ?></td>
                            <td data-label="Status"><?php echo gk_admin_badge($boy['status']); ?></td>
                            <td data-label=""><a class="ap-btn" href="delivery-boy.php?id=<?php echo (int) $boy['id']; ?>">Manage</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php gk_admin_pager($slice['page'], $slice['pages']); ?>
    <?php endif; ?>
</section>
<?php gk_admin_close(); ?>
