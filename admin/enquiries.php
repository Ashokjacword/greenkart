<?php
require __DIR__ . '/includes/init.php';
gk_admin_begin('enquiries.php');

if (gk_admin_posted() && ($_POST['admin_action'] ?? '') === 'delete') {
    $id = (string) ($_POST['id'] ?? '');
    $row = gk_find_enquiry($id);
    if (!$row) {
        gk_admin_flash('error', 'That enquiry could not be found.');
    } elseif (!gk_delete_enquiry($id)) {
        gk_admin_flash('error', 'Could not delete the enquiry.');
    } else {
        gk_log_admin('Deleted enquiry from ' . $row['name']);
        gk_admin_flash('success', 'Enquiry from ' . $row['name'] . ' was deleted.');
    }
    gk_safe_redirect('enquiries.php');
}

$q = gk_admin_query();
$status = gk_admin_status(array_merge(['all'], gk_enquiry_statuses()));
$rows = [];
foreach (gk_enquiries() as $row) {
    if ($status !== 'all' && ($row['status'] ?? '') !== $status) {
        continue;
    }
    $haystack = strtolower(($row['name'] ?? '') . ' ' . ($row['email'] ?? '') . ' ' . ($row['message'] ?? ''));
    if ($q !== '' && strpos($haystack, $q) === false) {
        continue;
    }
    $rows[] = $row;
}
$list = gk_admin_slice($rows);
gk_admin_open('Enquiries', 'enquiries');
?>
<div class="ap-card">
    <div class="ap-card-head">
        <div>
            <p class="ap-kicker">Contact form</p>
            <h2>Messages</h2>
        </div>
    </div>
    <?php gk_admin_filters($_GET['q'] ?? '', $status, gk_enquiry_statuses()); ?>
    <?php if (!$list['rows']): ?>
        <p class="ap-empty">No enquiries match this search.</p>
    <?php else: ?>
        <div class="ap-table-wrap">
            <table class="ap-table">
                <thead><tr><th>From</th><th>Message</th><th>Received</th><th>Status</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($list['rows'] as $row): ?>
                    <tr>
                        <td data-label="From"><strong><?php echo gk_e($row['name']); ?></strong><br><span class="ap-muted"><?php echo gk_e($row['email']); ?></span></td>
                        <td data-label="Message"><?php echo gk_e(function_exists('mb_strimwidth') ? mb_strimwidth($row['message'], 0, 90, '…') : substr($row['message'], 0, 90)); ?></td>
                        <td data-label="Received"><?php echo gk_e(gk_format_when($row['created_at'] ?? '')); ?></td>
                        <td data-label="Status"><?php echo gk_admin_badge($row['status'] ?? 'new'); ?></td>
                        <td data-label="Actions">
                            <div class="ap-actions">
                                <a class="ap-btn ap-btn-line ap-btn-sm" href="enquiry.php?id=<?php echo gk_e($row['id']); ?>">View</a>
                                <?php gk_admin_delete('enquiries.php', $row['id'], $row['name']); ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="ap-meta">
            <span>Showing <?php echo (int) $list['from']; ?>–<?php echo (int) $list['to']; ?> of <?php echo (int) $list['total']; ?></span>
            <?php gk_admin_pager($list['page'], $list['pages']); ?>
        </div>
    <?php endif; ?>
</div>
<?php gk_admin_close(); ?>
