<?php
require __DIR__ . '/includes/init.php';

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$existing = $id ? gk_find_delivery_boy($id) : null;
if ($id && !$existing) {
    gk_admin_flash('error', 'That delivery boy could not be found.');
    gk_safe_redirect('delivery-boys.php');
}

gk_admin_begin($id ? 'delivery-boy.php?id=' . $id : 'delivery-boys.php');
$errors = [];
$posted = $existing ?: [
    'id' => 0,
    'name' => '',
    'mobile' => '',
    'email' => '',
    'username' => '',
    'image' => '',
    'address' => '',
    'status' => 'active',
];

if (gk_admin_posted() && ($_POST['admin_action'] ?? '') === 'save') {
    $name = gk_clean_text($_POST['name'] ?? '', 80);
    $mobileRaw = trim((string) ($_POST['mobile'] ?? ''));
    $mobile = gk_normalize_delivery_mobile($mobileRaw);
    $email = trim((string) ($_POST['email'] ?? ''));
    $username = strtolower(trim((string) ($_POST['username'] ?? '')));
    $address = gk_clean_text($_POST['address'] ?? '', 255);
    $status = ($_POST['status'] ?? '') === 'inactive' ? 'inactive' : 'active';
    $password = (string) ($_POST['password'] ?? '');
    $image = gk_safe_image($existing['image'] ?? '');
    $upload = gk_admin_image_upload('image_file', $errors, 'Profile image');
    if (is_string($upload)) {
        $image = $upload;
    }

    if (strlen($name) < 2) {
        $errors[] = 'Enter the full name.';
    }
    if ($mobile === '') {
        $errors[] = 'Enter a valid 10-digit mobile number.';
    } elseif (gk_delivery_boy_mobile_taken($mobile, $id)) {
        $errors[] = 'That mobile number is already used.';
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email or leave it blank.';
    }
    if (!preg_match('/^[a-z0-9._-]{3,60}$/', $username)) {
        $errors[] = 'Username must be 3–60 characters: letters, numbers, dot, underscore, or hyphen.';
    } elseif (gk_delivery_boy_username_taken($username, $id)) {
        $errors[] = 'That username is already taken.';
    }
    if (!$existing && strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters.';
    }
    if ($existing && $password !== '' && strlen($password) < 6) {
        $errors[] = 'New password must be at least 6 characters.';
    }

    $posted = [
        'name' => $name,
        'mobile' => $mobile !== '' ? $mobile : $mobileRaw,
        'email' => $email,
        'username' => $username,
        'image' => $image,
        'address' => $address,
        'status' => $status,
        'password' => $password,
    ];

    if (!$errors) {
        $result = gk_save_delivery_boy($posted, $id);
        if ($result) {
            $savedId = $id ?: (int) $result;
            gk_log_admin(($existing ? 'Updated' : 'Added') . ' delivery boy ' . $name);
            gk_admin_flash('success', $existing ? 'Delivery boy updated.' : 'Delivery boy created.');
            gk_safe_redirect('delivery-boy.php?id=' . $savedId);
        }
        $errors[] = 'Could not save the delivery boy.';
    }
}

$history = $existing ? gk_delivery_history_rows(['boy_id' => $existing['id']]) : [];
$activeNav = $existing ? 'delivery_boys' : 'delivery_boy_add';
gk_admin_open($existing ? $existing['name'] : 'Add Delivery Boy', $activeNav, [
    ['Delivery Boys', 'delivery-boys.php'],
    [$existing ? $existing['name'] : 'Add', ''],
]);
gk_admin_errors($errors);
?>
<div class="ap-grid">
    <section class="ap-card">
        <p class="ap-kicker"><?php echo $existing ? 'Edit account' : 'New account'; ?></p>
        <h2><?php echo $existing ? 'Update delivery boy' : 'Create delivery boy'; ?></h2>
        <form method="post" enctype="multipart/form-data">
            <?php echo gk_csrf_field(); ?>
            <input type="hidden" name="admin_action" value="save">
            <input type="hidden" name="id" value="<?php echo (int) $id; ?>">
            <?php gk_admin_field('name', 'Full name', $posted['name'], false); ?>
            <?php gk_admin_field('mobile', 'Mobile number', $posted['mobile'], false); ?>
            <?php gk_admin_field('email', 'Email (optional)', $posted['email'], false); ?>
            <?php gk_admin_field('username', 'Username', $posted['username'], false); ?>
            <div class="ap-field">
                <label for="password"><?php echo $existing ? 'Reset password' : 'Password'; ?></label>
                <input id="password" name="password" type="password" autocomplete="new-password" <?php echo $existing ? '' : 'required'; ?> placeholder="<?php echo $existing ? 'Leave blank to keep current password' : ''; ?>">
            </div>
            <?php gk_admin_field('address', 'Address (optional)', $posted['address'], true); ?>
            <?php gk_admin_image('image', $posted['image'] ?? '', 'Profile image (optional)'); ?>
            <div class="ap-field">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="active"<?php echo ($posted['status'] ?? '') !== 'inactive' ? ' selected' : ''; ?>>Active</option>
                    <option value="inactive"<?php echo ($posted['status'] ?? '') === 'inactive' ? ' selected' : ''; ?>>Inactive</option>
                </select>
            </div>
            <div class="ap-actions">
                <button class="ap-btn ap-btn-primary" type="submit">Save delivery boy</button>
                <a class="ap-btn" href="delivery-boys.php">Back</a>
            </div>
        </form>
        <?php if ($existing): ?>
            <p class="ap-help" style="margin-top:16px;">Portal login: <code>/delivery/login.php</code> with username <strong><?php echo gk_e($existing['username']); ?></strong></p>
        <?php endif; ?>
    </section>
    <?php if ($existing): ?>
        <section class="ap-card">
            <p class="ap-kicker">Assignments</p>
            <h2>History for this rider</h2>
            <?php if (!$history): ?>
                <p class="ap-muted">No assignments yet.</p>
            <?php else: ?>
                <div class="ap-table-wrap">
                    <table class="ap-table">
                        <thead>
                            <tr>
                                <th>Order</th>
                                <th>Customer</th>
                                <th>Assignment</th>
                                <th>Assigned</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (array_slice($history, 0, 20) as $row): ?>
                                <tr>
                                    <td><a href="order.php?id=<?php echo gk_e(rawurlencode($row['order_code'])); ?>"><?php echo gk_e($row['order_code']); ?></a></td>
                                    <td><?php echo gk_e($row['customer_name']); ?></td>
                                    <td><?php echo gk_admin_badge($row['assignment_status']); ?></td>
                                    <td><?php echo gk_e(gk_format_when($row['assigned_at'] ?? '')); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</div>
<?php gk_admin_close(); ?>
