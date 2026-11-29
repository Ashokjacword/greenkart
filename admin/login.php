<?php
require __DIR__ . '/includes/init.php';

if (gk_admin_user()) {
    gk_safe_redirect('index.php');
}

$errors = [];
if (gk_admin_posted()) {
    if (!gk_csrf_ok()) {
        $errors[] = 'The form expired. Please try again.';
    } else {
        $email = gk_clean_email($_POST['email'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        $account = gk_admin_account();
        if (!empty($account['write_failed'])) {
            $errors[] = 'The database is not available, so the nursery desk cannot sign you in.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || !password_verify($password, (string) ($account['password'] ?? '')) || $email !== gk_clean_email($account['email'] ?? '')) {
            $errors[] = 'Those sign-in details do not match.';
        } else {
            session_regenerate_id(true);
            $_SESSION['gk_admin'] = [
                'name' => $account['name'],
                'email' => $account['email'],
            ];
            gk_safe_redirect('index.php');
        }
    }
}

gk_admin_head('Sign in');
$flash = gk_admin_take_flash();
?>
<body class="ap-body">
<div class="ap-auth">
    <section class="ap-auth-story">
        <a class="ap-brand" href="../index.php"><?php echo gk_logo(); ?><span><strong>GreenKart</strong><small>Nursery desk</small></span></a>
        <div>
            <p class="ap-kicker" style="color:rgba(234,245,229,.72)">Admin</p>
            <h1>The nursery desk.</h1>
            <ul class="ap-points">
                <li>Pages and photographs</li>
                <li>Plants, pots, and orders</li>
                <li>Enquiries from the shop</li>
            </ul>
        </div>
        <p>Plants · Pots · A greener tomorrow</p>
    </section>
    <section class="ap-auth-panel">
        <div class="ap-auth-card">
            <p class="ap-kicker">Sign in</p>
            <h2>Welcome back.</h2>
            <p class="ap-muted">Use the nursery account to manage GreenKart.</p>
            <?php if ($flash): ?><div class="ap-flash ap-flash-<?php echo ($flash['type'] ?? '') === 'error' ? 'error' : 'success'; ?>"><p><?php echo gk_e($flash['message']); ?></p></div><?php endif; ?>
            <?php gk_admin_errors($errors); ?>
            <form method="post">
                <?php echo gk_csrf_field(); ?>
                <div class="ap-field">
                    <label for="email">Email</label>
                    <input id="email" name="email" type="email" autocomplete="username" required value="<?php echo gk_e($_POST['email'] ?? ''); ?>">
                </div>
                <div class="ap-field">
                    <label for="password">Password</label>
                    <input id="password" name="password" type="password" autocomplete="current-password" required>
                </div>
                <button class="ap-btn ap-btn-primary" type="submit">Enter the desk</button>
            </form>
            <div class="ap-note" style="margin-top:18px">
                <strong>Nursery account</strong><br>
                admin@greenkart.example<br>
                GreenKart@123
            </div>
        </div>
    </section>
</div>
<?php gk_admin_foot(); ?>
