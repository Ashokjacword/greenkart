<?php
require __DIR__ . '/includes/init.php';

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
gk_admin_begin('members.php');
$member = gk_find_member($id);
if (!$member) {
    gk_admin_flash('error', 'That member could not be found.');
    gk_safe_redirect('members.php');
}

$errors = [];
if (gk_admin_posted() && ($_POST['admin_action'] ?? '') === 'save') {
    $name = gk_clean_text($_POST['name'] ?? '', 80);
    $phoneRaw = trim((string) ($_POST['phone'] ?? ''));
    $phone = $phoneRaw === '' ? '' : gk_normalize_member_phone($phoneRaw);
    $status = ($_POST['status'] ?? '') === 'blocked' ? 'blocked' : 'active';
    $whatsappOptIn = isset($_POST['whatsapp_opt_in']) ? 1 : 0;
    $password = (string) ($_POST['password'] ?? '');
    if (strlen($name) < 2) {
        $errors[] = 'Enter the member name.';
    }
    if ($phoneRaw !== '' && $phone === '') {
        $errors[] = 'Enter a valid 10-digit Indian mobile number.';
    }
    if ($password !== '' && strlen($password) < 6) {
        $errors[] = 'A new password needs at least 6 characters.';
    }
    if (!$errors) {
        $changes = [
            'name' => $name,
            'status' => $status,
            'phone' => $phone,
            'whatsapp_opt_in' => $whatsappOptIn,
        ];
        if ($password !== '') {
            $changes['password'] = password_hash($password, PASSWORD_DEFAULT);
        }
        $ok = gk_update_member($id, $changes);
        if ($ok) {
            gk_log_admin('Updated member ' . $name);
            gk_admin_flash('success', 'Member updated.');
            gk_safe_redirect('member.php?id=' . $id);
        }
        $errors[] = 'Could not update the member.';
    }
    $member['name'] = $name;
    $member['status'] = $status;
    $member['phone'] = $phone;
    $member['whatsapp_opt_in'] = (bool) $whatsappOptIn;
}

gk_admin_open($member['name'], 'members', [['Members', 'members.php'], [$member['name'], '']]);
gk_admin_errors($errors);
?>
<div class="ap-grid">
    <section class="ap-card">
        <p class="ap-kicker">Joined <?php echo gk_e(gk_format_when($member['created_at'] ?? '')); ?></p>
        <h2><?php echo gk_e($member['name']); ?></h2>
        <p><?php echo gk_e($member['email']); ?></p>
        <p><?php echo $member['phone'] !== '' ? gk_e($member['phone']) : '—'; ?></p>
        <p>WhatsApp <?php echo !empty($member['whatsapp_opt_in']) ? 'opted in' : 'opted out'; ?></p>
        <p><?php echo gk_admin_badge($member['status'] ?? 'active'); ?></p>
        <p>IP <?php echo $member['ip_address'] !== '' ? gk_e($member['ip_address']) : '—'; ?></p>
        <?php $map = gk_member_map_url($member); ?>
        <?php if ($map !== ''): ?>
            <p><?php echo gk_e($member['latitude']); ?>, <?php echo gk_e($member['longitude']); ?></p>
            <p><a href="<?php echo gk_e($map); ?>" target="_blank" rel="noopener noreferrer">View Location</a></p>
        <?php else: ?>
            <p>Location unavailable</p>
        <?php endif; ?>
    </section>
    <section class="ap-card">
        <p class="ap-kicker">Account</p>
        <h2>Update</h2>
        <form method="post">
            <?php echo gk_csrf_field(); ?>
            <input type="hidden" name="admin_action" value="save">
            <input type="hidden" name="id" value="<?php echo (int) $member['id']; ?>">
            <?php gk_admin_field('name', 'Name', $member['name'], false); ?>
            <?php gk_admin_field('phone', 'Mobile number', $member['phone'] ?? '', false); ?>
            <div class="ap-field">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="active"<?php echo ($member['status'] ?? '') !== 'blocked' ? ' selected' : ''; ?>>Active</option>
                    <option value="blocked"<?php echo ($member['status'] ?? '') === 'blocked' ? ' selected' : ''; ?>>Blocked</option>
                </select>
            </div>
            <div class="ap-field">
                <label><input type="checkbox" name="whatsapp_opt_in" value="1"<?php echo !empty($member['whatsapp_opt_in']) ? ' checked' : ''; ?>> WhatsApp order confirmations</label>
            </div>
            <div class="ap-field">
                <label for="password">New password</label>
                <input id="password" name="password" type="password" autocomplete="new-password" placeholder="Leave blank to keep the current password">
            </div>
            <div class="ap-actions">
                <button class="ap-btn ap-btn-primary" type="submit">Save member</button>
                <?php gk_admin_delete('members.php', $member['id'], $member['name']); ?>
            </div>
        </form>
    </section>
</div>
<?php gk_admin_close(); ?>
