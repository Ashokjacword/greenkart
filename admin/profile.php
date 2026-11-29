<?php
require __DIR__ . '/includes/init.php';
gk_admin_begin('profile.php');

$account = gk_admin_account();
$errors = [];
if (gk_admin_posted() && ($_POST['admin_action'] ?? '') === 'save') {
    $name = gk_clean_text($_POST['name'] ?? '', 80);
    $email = gk_clean_email($_POST['email'] ?? '');
    $current = (string) ($_POST['current_password'] ?? '');
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');
    if (strlen($name) < 2) {
        $errors[] = 'Enter your name.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email.';
    }
    if (!password_verify($current, (string) ($account['password'] ?? ''))) {
        $errors[] = 'Current password does not match.';
    }
    if ($password !== '' || $confirm !== '') {
        if (strlen($password) < 6) {
            $errors[] = 'New password must be at least 6 characters.';
        }
        if ($password !== $confirm) {
            $errors[] = 'New passwords do not match.';
        }
    }
    if (!$errors) {
        $account['name'] = $name;
        $account['email'] = $email;
        unset($account['write_failed']);
        if ($password !== '') {
            $account['password'] = password_hash($password, PASSWORD_DEFAULT);
        }
        $ok = gk_save_admin_account($account);
        if ($ok) {
            $_SESSION['gk_admin'] = ['name' => $name, 'email' => $email];
            gk_log_admin('Updated the admin profile');
            gk_admin_flash('success', 'Profile updated.');
            gk_safe_redirect('profile.php');
        }
        $errors[] = 'Could not save the profile.';
    }
}

gk_admin_open('Profile', 'profile');
gk_admin_errors($errors);
?>
<section class="ap-card" style="max-width:640px">
    <p class="ap-kicker">Nursery account</p>
    <h2>Your sign-in</h2>
    <form method="post">
        <?php echo gk_csrf_field(); ?>
        <input type="hidden" name="admin_action" value="save">
        <?php gk_admin_field('name', 'Name', $errors ? ($_POST['name'] ?? '') : $account['name'], false); ?>
        <?php gk_admin_field('email', 'Email', $errors ? ($_POST['email'] ?? '') : $account['email'], false); ?>
        <div class="ap-field">
            <label for="current_password">Current password</label>
            <input id="current_password" name="current_password" type="password" autocomplete="current-password" required>
        </div>
        <div class="ap-field">
            <label for="password">New password</label>
            <input id="password" name="password" type="password" autocomplete="new-password">
        </div>
        <div class="ap-field">
            <label for="confirm_password">Confirm new password</label>
            <input id="confirm_password" name="confirm_password" type="password" autocomplete="new-password">
        </div>
        <p class="ap-help">Leave the new password blank to keep the current one.</p>
        <button class="ap-btn ap-btn-primary" type="submit">Save profile</button>
    </form>
</section>
<?php gk_admin_close(); ?>
