<?php
require __DIR__ . '/includes/init.php';
gk_admin_begin('settings.php');

$limits = [
    'contact_title' => 80,
    'contact_intro' => 260,
    'nursery_name' => 80,
    'address' => 180,
    'email' => 120,
    'phone' => 40,
    'hours' => 80,
    'footer_tag' => 80,
    'footer_blurb' => 240,
    'footer_line' => 80,
];
$errors = [];
if (gk_admin_posted() && ($_POST['admin_action'] ?? '') === 'save') {
    $changes = [];
    foreach ($limits as $key => $max) {
        $changes[$key] = gk_clean_text($_POST[$key] ?? '', $max);
    }
    if (!filter_var($changes['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid nursery email.';
    }
    if ($changes['phone'] === '' || $changes['nursery_name'] === '' || $changes['address'] === '') {
        $errors[] = 'Nursery name, address, and phone are required.';
    }
    if (!$errors) {
        $ok = gk_save_content($changes);
        if ($ok) {
            gk_log_admin('Updated contact details');
        }
        gk_admin_flash($ok ? 'success' : 'error', $ok ? 'Contact details updated.' : 'Could not save these details.');
        gk_safe_redirect('settings.php');
    }
}
$content = gk_site_content();
if ($errors) {
    foreach ($limits as $key => $max) {
        $content[$key] = gk_clean_text($_POST[$key] ?? '', $max);
    }
}
gk_admin_open('Contact & delivery', 'pages', [['Pages', 'pages.php'], ['Contact']]);
gk_admin_errors($errors);
require __DIR__ . '/includes/delivery-rate-form.php';
?>
<form method="post" class="ap-stack">
    <?php echo gk_csrf_field(); ?>
    <input type="hidden" name="admin_action" value="save">
    <section class="ap-card">
        <p class="ap-kicker">Contact page</p>
        <h2>What visitors read</h2>
        <?php gk_admin_field('contact_title', 'Heading', $content['contact_title'] ?? '', false); ?>
        <?php gk_admin_field('contact_intro', 'Introduction', $content['contact_intro'] ?? '', true); ?>
    </section>
    <section class="ap-card">
        <p class="ap-kicker">Nursery</p>
        <h2>How to reach you</h2>
        <div class="ap-split">
            <div>
                <?php gk_admin_field('nursery_name', 'Nursery name', $content['nursery_name'] ?? '', false); ?>
                <?php gk_admin_field('address', 'Address', $content['address'] ?? '', true); ?>
                <?php gk_admin_field('hours', 'Hours', $content['hours'] ?? '', false); ?>
            </div>
            <div>
                <?php gk_admin_field('phone', 'Phone', $content['phone'] ?? '', false); ?>
                <?php gk_admin_field('email', 'Email', $content['email'] ?? '', false); ?>
                <?php gk_admin_field('footer_tag', 'Footer tag', $content['footer_tag'] ?? '', false); ?>
                <?php gk_admin_field('footer_blurb', 'Footer introduction', $content['footer_blurb'] ?? '', true); ?>
                <?php gk_admin_field('footer_line', 'Footer line', $content['footer_line'] ?? '', false); ?>
            </div>
        </div>
    </section>
    <div class="ap-savebar">
        <a class="ap-btn ap-btn-line" href="../contact.php" target="_blank" rel="noopener">Preview contact</a>
        <button class="ap-btn ap-btn-primary" type="submit">Save details</button>
    </div>
</form>
<?php gk_admin_close(); ?>
