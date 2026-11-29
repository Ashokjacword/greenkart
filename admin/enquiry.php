<?php
require __DIR__ . '/includes/init.php';

$id = (string) ($_GET['id'] ?? $_POST['id'] ?? '');
gk_admin_begin('enquiries.php');
$row = gk_find_enquiry($id);
if (!$row) {
    gk_admin_flash('error', 'That enquiry could not be found.');
    gk_safe_redirect('enquiries.php');
}
if (!gk_admin_posted() && ($row['status'] ?? '') === 'new') {
    gk_update_enquiry($id, ['status' => 'read']);
    $row['status'] = 'read';
}

$errors = [];
if (gk_admin_posted() && ($_POST['admin_action'] ?? '') === 'save') {
    $status = $_POST['status'] ?? '';
    $note = gk_clean_text($_POST['note'] ?? '', 400);
    if (!in_array($status, gk_enquiry_statuses(), true)) {
        $errors[] = 'Choose a valid status.';
    }
    if (!$errors) {
        $ok = gk_update_enquiry($id, ['status' => $status, 'note' => $note]);
        if ($ok) {
            gk_log_admin('Updated enquiry from ' . $row['name']);
            gk_admin_flash('success', 'Enquiry updated.');
            gk_safe_redirect('enquiry.php?id=' . rawurlencode($id));
        }
        $errors[] = 'Could not update the enquiry.';
    }
    $row['status'] = $status;
    $row['note'] = $note;
}

gk_admin_open('Enquiry', 'enquiries', [['Enquiries', 'enquiries.php'], [$row['name'], '']]);
gk_admin_errors($errors);
?>
<div class="ap-grid">
    <section class="ap-card">
        <p class="ap-kicker"><?php echo gk_e(gk_format_when($row['created_at'] ?? '')); ?></p>
        <h2><?php echo gk_e($row['name']); ?></h2>
        <p><a href="mailto:<?php echo gk_e($row['email']); ?>"><?php echo gk_e($row['email']); ?></a></p>
        <p><?php echo gk_br($row['message'] ?? ''); ?></p>
    </section>
    <section class="ap-card">
        <p class="ap-kicker">Follow up</p>
        <h2>Status</h2>
        <form method="post">
            <?php echo gk_csrf_field(); ?>
            <input type="hidden" name="admin_action" value="save">
            <input type="hidden" name="id" value="<?php echo gk_e($row['id']); ?>">
            <div class="ap-field">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <?php foreach (gk_enquiry_statuses() as $status): ?>
                        <option value="<?php echo gk_e($status); ?>"<?php echo ($row['status'] ?? '') === $status ? ' selected' : ''; ?>><?php echo gk_e(ucfirst($status)); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="ap-field">
                <label for="note">Internal note</label>
                <textarea id="note" name="note" rows="5"><?php echo gk_e($row['note'] ?? ''); ?></textarea>
            </div>
            <p class="ap-help">Notes stay on the nursery desk. They are not emailed.</p>
            <div class="ap-actions">
                <button class="ap-btn ap-btn-primary" type="submit">Save enquiry</button>
                <?php gk_admin_delete('enquiries.php', $row['id'], $row['name']); ?>
            </div>
        </form>
    </section>
</div>
<?php gk_admin_close(); ?>
