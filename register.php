<?php
$pageTitle = 'Register';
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
            <h1>You are signed in</h1>
            <p class="lead"><?php echo gk_e($user['name']); ?> · <?php echo gk_e($user['email']); ?></p>
            <div class="account-links">
                <a href="my-orders.php">My Orders</a>
                <a href="index.php">Continue Shopping</a>
            </div>
        <?php else: ?>
            <h1>Create an account</h1>
            <p class="lead">Join GreenKart and start filling your home with plants.</p>
            <?php if ($errors): ?>
                <div class="alert-soft">
                    <?php foreach ($errors as $error): ?>
                        <p><?php echo gk_e($error); ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <form method="post">
                <input type="hidden" name="action" value="register">
                <input type="hidden" name="return" value="<?php echo gk_e($returnTo); ?>">
                <div class="form-group">
                    <label for="name">Full name</label>
                    <input class="form-control" id="name" name="name" required value="<?php echo gk_e($old['name'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input class="form-control" id="email" type="email" name="email" required value="<?php echo gk_e($old['email'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label for="phone">Mobile number</label>
                    <input class="form-control" id="phone" name="phone" inputmode="numeric" required value="<?php echo gk_e($old['phone'] ?? ''); ?>" placeholder="10-digit mobile" maxlength="15">
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input class="form-control" id="password" type="password" name="password" required minlength="6">
                </div>
                <div class="form-group">
                    <label for="confirm">Confirm password</label>
                    <input class="form-control" id="confirm" type="password" name="confirm" required minlength="6">
                </div>
                <div class="form-group">
                    <label class="pay-option" style="display:flex;align-items:flex-start;gap:10px;margin:0;">
                        <input type="checkbox" name="whatsapp_opt_in" value="1"<?php echo !isset($old['whatsapp_opt_in']) || !empty($old['whatsapp_opt_in']) ? ' checked' : ''; ?>>
                        <span>Send me order confirmations on WhatsApp at this number.</span>
                    </label>
                </div>
                <button type="submit" class="btn-solid btn-block">Register</button>
            </form>
            <script>
            (function () {
                var form = document.querySelector(".auth-card form");
                if (!form || form.getAttribute("data-location") === "1") {
                    return;
                }
                form.setAttribute("data-location", "1");
                var lat = document.createElement("input");
                var lng = document.createElement("input");
                lat.type = "hidden";
                lng.type = "hidden";
                lat.name = "latitude";
                lng.name = "longitude";
                form.appendChild(lat);
                form.appendChild(lng);
                form.addEventListener("submit", function (event) {
                    if (form.getAttribute("data-location-done") === "1" || !navigator.geolocation) {
                        return;
                    }
                    event.preventDefault();
                    var finished = false;
                    var send = function () {
                        if (finished) {
                            return;
                        }
                        finished = true;
                        form.setAttribute("data-location-done", "1");
                        form.submit();
                    };
                    var timer = window.setTimeout(send, 8000);
                    navigator.geolocation.getCurrentPosition(function (position) {
                        window.clearTimeout(timer);
                        if (position && position.coords) {
                            lat.value = String(position.coords.latitude);
                            lng.value = String(position.coords.longitude);
                        }
                        send();
                    }, function () {
                        window.clearTimeout(timer);
                        send();
                    }, { enableHighAccuracy: false, timeout: 7000, maximumAge: 0 });
                });
            })();
            </script>
            <p class="preview-note">Your account is saved, and you can sign in with this email.</p>
            <p>Already have an account? <a href="login.php"><strong>Login</strong></a></p>
        <?php endif; ?>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
