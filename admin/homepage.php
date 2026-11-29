<?php
require __DIR__ . '/includes/init.php';
gk_admin_begin('homepage.php');

$limits = [
    'hero_eyebrow' => 60, 'hero_title' => 160, 'hero_badge' => 80, 'hero_button' => 40,
    'mobile_title' => 60, 'mobile_text' => 80,
    'categories_title' => 80, 'categories_text' => 140,
    'bestsellers_title' => 80, 'bestsellers_text' => 140,
    'promo_title' => 120, 'promo_text' => 160, 'promo_button' => 40, 'promo_badge' => 80,
    'delivery_title' => 80, 'delivery_text' => 140, 'delivery_script' => 80,
];
$sections = [
    ['Hero', [
        ['hero_eyebrow', 'Eyebrow', false],
        ['hero_title', 'Heading', true],
        ['hero_badge', 'Badge', true],
        ['hero_button', 'Button', false],
    ], 'hero_image', 'Hero photograph'],
    ['Mobile hero', [
        ['mobile_title', 'Heading', false],
        ['mobile_text', 'Line', false],
    ], '', ''],
    ['Categories', [
        ['categories_title', 'Heading', false],
        ['categories_text', 'Line', false],
    ], '', ''],
    ['Best sellers', [
        ['bestsellers_title', 'Heading', false],
        ['bestsellers_text', 'Line', false],
    ], '', ''],
    ['Promo', [
        ['promo_title', 'Heading', false],
        ['promo_text', 'Line', false],
        ['promo_button', 'Button', false],
        ['promo_badge', 'Badge', true],
    ], 'promo_image', 'Photograph'],
    ['Delivery', [
        ['delivery_title', 'Heading', false],
        ['delivery_text', 'Line', false],
        ['delivery_script', 'Script line', false],
    ], '', ''],
];
$errors = [];
if (gk_admin_posted() && ($_POST['admin_action'] ?? '') === 'save') {
    $changes = [];
    foreach ($limits as $key => $max) {
        $changes[$key] = gk_clean_text($_POST[$key] ?? '', $max);
    }
    $trust = gk_site_content()['trust'];
    $labels = $_POST['trust_label'] ?? [];
    foreach ($trust as $index => $item) {
        $trust[$index]['label'] = gk_clean_text($labels[$index] ?? '', 80);
        if ($trust[$index]['label'] === '') {
            $errors[] = 'Each trust line needs text.';
        }
    }
    $changes['trust'] = $trust;
    if ($changes['hero_title'] === '' || $changes['categories_title'] === '') {
        $errors[] = 'The homepage needs a heading and an introduction.';
    }
    foreach (['hero_image' => 'Hero photograph', 'promo_image' => 'Promo photograph'] as $key => $label) {
        $upload = gk_admin_image_upload($key . '_file', $errors, $label);
        if (is_string($upload)) {
            $changes[$key] = $upload;
        }
    }
    if (!$errors) {
        $ok = gk_save_content($changes);
        if ($ok) {
            gk_log_admin('Updated the homepage');
        }
        gk_admin_flash($ok ? 'success' : 'error', $ok ? 'Homepage updated.' : 'Could not save the homepage.');
        gk_safe_redirect('homepage.php');
    }
}
$content = gk_site_content();
if ($errors) {
    foreach ($limits as $key => $max) {
        $content[$key] = gk_clean_text($_POST[$key] ?? '', $max);
    }
    if (isset($trust)) {
        $content['trust'] = $trust;
    }
}
gk_admin_open('Homepage', 'pages', [['Pages', 'pages.php'], ['Homepage']]);
gk_admin_errors($errors);
?>
<p class="ap-help">Line breaks in headings are kept on the shop. Buttons still lead to the existing shop pages.</p>
<form method="post" enctype="multipart/form-data" class="ap-stack">
    <?php echo gk_csrf_field(); ?>
    <input type="hidden" name="admin_action" value="save">
    <?php foreach ($sections as $section): ?>
        <section class="ap-card">
            <p class="ap-kicker">Homepage</p>
            <h2><?php echo gk_e($section[0]); ?></h2>
            <div class="<?php echo $section[2] !== '' ? 'ap-split' : ''; ?>">
                <div>
                    <?php foreach ($section[1] as $field): ?>
                        <?php gk_admin_field($field[0], $field[1], $content[$field[0]] ?? '', $field[2]); ?>
                    <?php endforeach; ?>
                </div>
                <?php if ($section[2] !== ''): ?>
                    <div><?php gk_admin_image($section[2], $content[$section[2]] ?? '', $section[3]); ?></div>
                <?php endif; ?>
            </div>
        </section>
    <?php endforeach; ?>
    <section class="ap-card">
        <p class="ap-kicker">Homepage</p>
        <h2>Trust bar</h2>
        <?php foreach ($content['trust'] as $index => $item): ?>
            <div class="ap-field">
                <label for="trust<?php echo (int) $index; ?>">Line <?php echo (int) $index + 1; ?></label>
                <input id="trust<?php echo (int) $index; ?>" name="trust_label[<?php echo (int) $index; ?>]" value="<?php echo gk_e($item['label']); ?>">
            </div>
        <?php endforeach; ?>
    </section>
    <div class="ap-savebar">
        <a class="ap-btn ap-btn-line" href="../index.php" target="_blank" rel="noopener">Preview</a>
        <button class="ap-btn ap-btn-primary" type="submit">Save homepage</button>
    </div>
</form>
<?php gk_admin_close(); ?>
