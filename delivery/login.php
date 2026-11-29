<?php
require __DIR__ . '/includes/init.php';

if (gk_delivery_boy_user()) {
    gk_safe_redirect('dashboard.php');
}

$errors = [];
if (gk_delivery_portal_posted()) {
    if (!gk_csrf_ok()) {
        $errors[] = 'The form expired. Please try again.';
    } else {
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $boy = gk_delivery_boy_login($username, $password);
        if (!$boy) {
            $errors[] = 'Invalid username or password, or this account is inactive.';
        } else {
            gk_safe_redirect('dashboard.php');
        }
    }
}

gk_delivery_portal_head('Sign in');
?>
<body class="dp-body dp-auth-body">
<div class="dp-auth">
    <div class="dp-auth-card">
        <p class="dp-kicker">Delivery portal</p>
        <h1>GreenKart Delivery</h1>
        <p class="dp-muted">Sign in with the username created by the nursery desk.</p>
        <?php if ($errors): ?>
            <div class="dp-flash dp-flash-error">
                <?php foreach ($errors as $error): ?><p><?php echo gk_e($error); ?></p><?php endforeach; ?>
            </div>
        <?php endif; ?>
        <form method="post">
            <?php echo gk_csrf_field(); ?>
            <label class="dp-field">
                <span>Username</span>
                <input name="username" autocomplete="username" required value="<?php echo gk_e($_POST['username'] ?? ''); ?>">
            </label>
            <label class="dp-field">
                <span>Password</span>
                <input name="password" type="password" autocomplete="current-password" required>
            </label>
            <button class="dp-btn dp-btn-primary dp-btn-block" type="submit">Sign in</button>
        </form>
        <p class="dp-muted" style="margin-top:16px;"><a href="../index.php">Back to GreenKart</a></p>
    </div>
</div>
</body>
</html>
