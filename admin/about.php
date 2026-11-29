<?php
require __DIR__ . '/includes/init.php';
gk_admin_begin('about.php');

$limits = [
    'about_script' => 80, 'about_title' => 140, 'about_lead' => 260,
    'about_p1' => 600, 'about_p2' => 600, 'about_p3' => 600, 'about_button' => 40,
    'partner_script' => 80, 'partner_title' => 100, 'partner_text' => 280, 'partner_button' => 40,
];
$errors = [];
if (gk_admin_posted() && ($_POST['admin_action'] ?? '') === 'save') {
    $changes = [];
    foreach ($limits as $key => $max) {
        $changes[$key] = gk_clean_text($_POST[$key] ?? '', $max);
    }
    $current = gk_site_content();
    $features = $current['features'];
    $titles = $_POST['feature_title'] ?? [];
    $texts = $_POST['feature_text'] ?? [];
    foreach ($features as $index => $feature) {
        $features[$index]['title'] = gk_clean_text($titles[$index] ?? '', 80);
        $features[$index]['text'] = gk_clean_text($texts[$index] ?? '', 200);
        if ($features[$index]['title'] === '') {
            $errors[] = 'Each promise needs a title.';
        }
    }
    $changes['features'] = $features;
    if ($changes['about_title'] === '') {
        $errors[] = 'The about page needs a heading.';
    }
    $upload = gk_admin_image_upload('about_image_file', $errors, 'About photograph');
    if (is_string($upload)) {
        $changes['about_image'] = $upload;
    }
    if (!$errors) {
        $ok = gk_save_content($changes);
        if ($ok) {
            gk_log_admin('Updated the about page');
        }
        gk_admin_flash($ok ? 'success' : 'error', $ok ? 'About page updated.' : 'Could not save the about page.');
        gk_safe_redirect('about.php');
    }
}
$content = gk_site_content();
if ($errors) {
    foreach ($limits as $key => $max) {
        $content[$key] = gk_clean_text($_POST[$key] ?? '', $max);
    }
    $titles = $_POST['feature_title'] ?? [];
    $texts = $_POST['feature_text'] ?? [];
    foreach ($content['features'] as $index => $feature) {
        $content['features'][$index]['title'] = gk_clean_text($titles[$index] ?? '', 80);
        $content['features'][$index]['text'] = gk_clean_text($texts[$index] ?? '', 200);
    }
}
gk_admin_open('About', 'pages', [['Pages', 'pages.php'], ['About']]);
gk_admin_errors($errors);
?>
<form method="post" enctype="multipart/form-data" class="ap-stack">
    <?php echo gk_csrf_field(); ?>
    <input type="hidden" name="admin_action" value="save">
    <section class="ap-card">
        <p class="ap-kicker">Story</p>
        <h2>Introduction</h2>
        <div class="ap-split">
            <div>
                <?php gk_admin_field('about_script', 'Script line', $content['about_script'] ?? '', false); ?>
                <?php gk_admin_field('about_title', 'Heading', $content['about_title'] ?? '', false); ?>
                <?php gk_admin_field('about_lead', 'Lead', $content['about_lead'] ?? '', true); ?>
                <?php gk_admin_field('about_p1', 'First paragraph', $content['about_p1'] ?? '', true); ?>
                <?php gk_admin_field('about_p2', 'Second paragraph', $content['about_p2'] ?? '', true); ?>
                <?php gk_admin_field('about_p3', 'Third paragraph', $content['about_p3'] ?? '', true); ?>
                <?php gk_admin_field('about_button', 'Button', $content['about_button'] ?? '', false); ?>
            </div>
            <div><?php gk_admin_image('about_image', $content['about_image'] ?? '', 'Photograph'); ?></div>
        </div>
    </section>
    <section class="ap-card">
        <p class="ap-kicker">Promises</p>
        <h2>Four notes</h2>
        <p class="ap-help">Use {{delivery}} in the last note if you want the free-delivery amount to stay current.</p>
        <?php foreach ($content['features'] as $index => $feature): ?>
            <div class="ap-split">
                <div class="ap-field">
                    <label for="ft<?php echo (int) $index; ?>">Title</label>
                    <input id="ft<?php echo (int) $index; ?>" name="feature_title[<?php echo (int) $index; ?>]" value="<?php echo gk_e($feature['title'] ?? ''); ?>">
                </div>
                <div class="ap-field">
                    <label for="fx<?php echo (int) $index; ?>">Text</label>
                    <textarea id="fx<?php echo (int) $index; ?>" name="feature_text[<?php echo (int) $index; ?>]" rows="3"><?php echo gk_e($feature['text'] ?? ''); ?></textarea>
                </div>
            </div>
        <?php endforeach; ?>
    </section>
    <section class="ap-card">
        <p class="ap-kicker">Close</p>
        <h2>Partner band</h2>
        <?php gk_admin_field('partner_script', 'Script line', $content['partner_script'] ?? '', false); ?>
        <?php gk_admin_field('partner_title', 'Heading', $content['partner_title'] ?? '', false); ?>
        <?php gk_admin_field('partner_text', 'Text', $content['partner_text'] ?? '', true); ?>
        <?php gk_admin_field('partner_button', 'Button', $content['partner_button'] ?? '', false); ?>
    </section>
    <div class="ap-savebar">
        <a class="ap-btn ap-btn-line" href="../about.php" target="_blank" rel="noopener">Preview</a>
        <button class="ap-btn ap-btn-primary" type="submit">Save about page</button>
    </div>
</form>
<?php gk_admin_close(); ?>
