<?php
require __DIR__ . '/includes/init.php';
gk_admin_begin('members.php');

if (gk_admin_posted() && ($_POST['admin_action'] ?? '') === 'delete') {
    $id = (int) ($_POST['id'] ?? 0);
    $member = gk_find_member($id);
    if (!$member) {
        gk_admin_flash('error', 'That member could not be found.');
    } elseif (!gk_delete_member($id)) {
        gk_admin_flash('error', 'Could not delete the member.');
    } else {
        gk_log_admin('Deleted member ' . $member['name']);
        gk_admin_flash('success', $member['name'] . ' was deleted.');
    }
    gk_safe_redirect('members.php');
}

$q = gk_admin_query();
$status = gk_admin_status(['all', 'active', 'blocked']);
$rows = [];
foreach (gk_members() as $member) {
    if ($status !== 'all' && ($member['status'] ?? '') !== $status) {
        continue;
    }
    $haystack = strtolower(($member['name'] ?? '') . ' ' . ($member['email'] ?? ''));
    if ($q !== '' && strpos($haystack, $q) === false) {
        continue;
    }
    $rows[] = $member;
}
$list = gk_admin_slice($rows);
gk_admin_open('Members', 'members');
?>
<div class="ap-card">
    <div class="ap-card-head">
        <div>
            <p class="ap-kicker">Accounts</p>
            <h2>Registered members</h2>
        </div>
    </div>
    <div class="ap-note">Accounts appear here after someone registers on the shop.</div>
    <?php gk_admin_filters($_GET['q'] ?? '', $status, ['active', 'blocked']); ?>
    <?php if (!$list['rows']): ?>
        <p class="ap-empty">No members match this search.</p>
    <?php else: ?>
        <div class="ap-table-wrap">
            <table class="ap-table">
                <thead>
                    <tr>
                        <th>Member ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Mobile</th>
                        <th>IP Address</th>
                        <th>Latitude</th>
                        <th>Longitude</th>
                        <th>Location</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($list['rows'] as $member): ?>
                    <?php
                    $phone = trim((string) ($member['phone'] ?? ''));
                    $ip = trim((string) ($member['ip_address'] ?? ''));
                    $map = gk_member_map_url($member);
                    ?>
                    <tr>
                        <td data-label="Member ID"><?php echo (int) $member['id']; ?></td>
                        <td data-label="Name"><strong><?php echo gk_e($member['name']); ?></strong></td>
                        <td data-label="Email"><?php echo gk_e($member['email']); ?></td>
                        <td data-label="Mobile"><?php echo $phone !== '' ? gk_e($phone) : '—'; ?></td>
                        <td data-label="IP Address"><?php echo $ip !== '' ? gk_e($ip) : '—'; ?></td>
                        <td data-label="Latitude"><?php echo ($member['latitude'] ?? '') !== '' && ($member['latitude'] ?? null) !== null ? gk_e($member['latitude']) : '—'; ?></td>
                        <td data-label="Longitude"><?php echo ($member['longitude'] ?? '') !== '' && ($member['longitude'] ?? null) !== null ? gk_e($member['longitude']) : '—'; ?></td>
                        <td data-label="Location">
                            <?php if ($map !== ''): ?>
                                <a href="<?php echo gk_e($map); ?>" target="_blank" rel="noopener noreferrer">View Location</a>
                            <?php else: ?>
                                Location unavailable
                            <?php endif; ?>
                        </td>
                        <td data-label="Status"><?php echo gk_admin_badge($member['status'] ?? 'active'); ?></td>
                        <td data-label="Actions">
                            <div class="ap-actions">
                                <a class="ap-btn ap-btn-line ap-btn-sm" href="member.php?id=<?php echo (int) $member['id']; ?>">View</a>
                                <?php gk_admin_delete('members.php', $member['id'], $member['name']); ?>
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
