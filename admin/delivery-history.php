<?php
require __DIR__ . '/includes/init.php';
gk_admin_begin('delivery-history.php');

$filters = [
    'q' => trim((string) ($_GET['q'] ?? '')),
    'status' => (string) ($_GET['status'] ?? ''),
    'boy_id' => (int) ($_GET['boy_id'] ?? 0),
];
$rows = gk_delivery_history_rows($filters);
$boys = gk_delivery_boys();
$slice = gk_admin_slice($rows, 20);

gk_admin_open('Delivery History', 'delivery_history', [['Delivery History', '']]);
?>
<section class="ap-card">
    <div class="ap-card-head">
        <div>
            <p class="ap-kicker">Assignments</p>
            <h2>Delivery history</h2>
        </div>
    </div>
    <form method="get" class="ap-filters" style="margin-bottom:16px;display:flex;flex-wrap:wrap;gap:8px;">
        <input type="search" name="q" value="<?php echo gk_e($filters['q']); ?>" placeholder="Order, customer, rider">
        <select name="status">
            <option value="">All assignment statuses</option>
            <?php foreach (['active', 'completed', 'reassigned', 'cancelled'] as $st): ?>
                <option value="<?php echo gk_e($st); ?>"<?php echo $filters['status'] === $st ? ' selected' : ''; ?>><?php echo gk_e(ucfirst($st)); ?></option>
            <?php endforeach; ?>
        </select>
        <select name="boy_id">
            <option value="0">All delivery boys</option>
            <?php foreach ($boys as $boy): ?>
                <option value="<?php echo (int) $boy['id']; ?>"<?php echo $filters['boy_id'] === (int) $boy['id'] ? ' selected' : ''; ?>><?php echo gk_e($boy['name']); ?></option>
            <?php endforeach; ?>
        </select>
        <button class="ap-btn" type="submit">Filter</button>
    </form>
    <?php if (!$slice['rows']): ?>
        <p class="ap-muted">No delivery assignment history yet.</p>
    <?php else: ?>
        <div class="ap-table-wrap">
            <table class="ap-table">
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Member</th>
                        <th>Delivery boy</th>
                        <th>Assigned</th>
                        <th>Delivered</th>
                        <th>Status</th>
                        <th>Attempts</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($slice['rows'] as $row): ?>
                        <tr>
                            <td><a href="order.php?id=<?php echo gk_e(rawurlencode($row['order_code'])); ?>"><?php echo gk_e($row['order_code']); ?></a></td>
                            <td><?php echo gk_e($row['customer_name']); ?></td>
                            <td><?php echo gk_e($row['boy_name']); ?></td>
                            <td><?php echo gk_e(gk_format_when($row['assigned_at'] ?? '')); ?></td>
                            <td><?php echo !empty($row['completed_at']) ? gk_e(gk_format_when($row['completed_at'])) : '—'; ?></td>
                            <td><?php echo gk_admin_badge($row['assignment_status']); ?></td>
                            <td><?php echo (int) ($row['verify_attempts'] ?? 0); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php gk_admin_pager($slice['page'], $slice['pages']); ?>
    <?php endif; ?>
</section>
<?php gk_admin_close(); ?>
