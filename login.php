<?php
$pageTitle = 'Login';
$activeNav = '';
$bodyClass = 'page-auth';
require __DIR__ . '/includes/header.php';
$errors = gk_errors();
$old = gk_old_input();
$user = gk_user();
if (isset($_GET['return'])) {
    gk_auth_return($_GET['return']);
}
$returnTo = gk_auth_return();
?>
<div class="container page-wrap">
    <div class="auth-card">
        <?php if ($user): ?>
            <h1>Hello, <?php echo gk_e($user['name']); ?></h1>
            <p class="lead"><?php echo gk_e($user['email']); ?></p>
            <div class="account-links">
                <a href="my-orders.php">My Orders</a>
                <a href="cart.php">My Cart</a>
                <a href="plants.php?view=wishlist">Wishlist</a>
                <a href="about.php">About GreenKart</a>
                <a href="contact.php">Contact</a>
                <a href="login.php?logout=1">Log out</a>
            </div>
        <?php else: ?>
            <h1>Welcome back</h1>
            <p class="lead">Sign in to keep shopping on this device.</p>
            <?php if ($errors): ?>
                <div class="alert-soft">
                    <?php foreach ($errors as $error): ?>
                        <p><?php echo gk_e($error); ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <form method="post">
                <input type="hidden" name="action" value="login">
                <input type="hidden" name="return" value="<?php echo gk_e($returnTo); ?>">
                <div class="form-group">
                    <label for="email">Email</label>
                    <input class="form-control" id="email" type="email" name="email" required value="<?php echo gk_e($old['email'] ?? ''); ?>" autocomplete="username">
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input class="form-control" id="password" type="password" name="password" required minlength="6" autocomplete="current-password">
                </div>
                <button type="submit" class="btn-solid btn-block">Login</button>
            </form>
            <p class="preview-note">Sign in with the email and password you registered.</p>
            <p>New here? <a href="register.php<?php echo $returnTo !== '' ? '?return=' . gk_e(rawurlencode($returnTo)) : ''; ?>"><strong>Create an account</strong></a></p>
        <?php endif; ?>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
