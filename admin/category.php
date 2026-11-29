<?php
require __DIR__ . '/includes/init.php';

$slug = $_GET['slug'] ?? ($_POST['original'] ?? '');
gk_admin_begin($slug !== '' ? 'categories.php' : 'categories.php');
$existing = $slug !== '' ? gk_category_by_slug($slug) : null;
if (($_GET['slug'] ?? '') !== '' && !$existing && !gk_admin_posted()) {
    gk_admin_flash('error', 'That category could not be found.');
    gk_safe_redirect('categories.php');
}

$errors = [];
$category = $existing ?: ['slug' => '', 'name' => '', 'blurb' => '', 'image' => '', 'status' => 'active'];
if (gk_admin_posted() && ($_POST['admin_action'] ?? '') === 'save') {
    $name = gk_clean_text($_POST['name'] ?? '', 60);
    $blurb = gk_clean_text($_POST['blurb'] ?? '', 180);
    $rawSlug = strtolower(gk_clean_text($_POST['slug'] ?? '', 40));
    $newSlug = trim(preg_replace('/[^a-z0-9\-]+/', '-', $rawSlug), '-');
    $status = ($_POST['status'] ?? '') === 'hidden' ? 'hidden' : 'active';
    $original = $_POST['original'] ?? '';
    if (strlen($name) < 2) {
        $errors[] = 'Enter the category name.';
    }
    if (!preg_match('/^[a-z0-9\-]+$/', $newSlug)) {
        $errors[] = 'Use a short slug with lowercase letters and hyphens.';
    }
    $other = $newSlug !== '' ? gk_category_by_slug($newSlug) : null;
    if ($other && $other['slug'] !== $original) {
        $errors[] = 'That slug is already used.';
    }
    $image = gk_safe_image($existing['image'] ?? ($category['image'] ?? ''));
    $upload = gk_admin_image_upload('image_file', $errors, 'Category image');
    if (is_string($upload)) {
        $image = $upload;
    }
    if ($image === '') {
        $errors[] = 'Add a category image.';
    }
    $category = [
        'slug' => $newSlug,
        'name' => $name,
        'blurb' => $blurb,
        'image' => $image,
        'status' => $status,
    ];
    if (!$errors) {
        $ok = gk_upsert_category($category, $original);
        if ($ok) {
            gk_log_admin(($original !== '' ? 'Updated' : 'Added') . ' category ' . $name);
            gk_admin_flash('success', $name . ' was saved.');
            gk_safe_redirect('category.php?slug=' . rawurlencode($newSlug));
        }
        $errors[] = 'Could not save the category.';
    }
}

$title = $existing ? 'Edit category' : 'Add category';
gk_admin_open($title, 'categories', [['Categories', 'categories.php'], [$title, '']]);
gk_admin_errors($errors);
?>
<form method="post" enctype="multipart/form-data" class="ap-card">
    <?php echo gk_csrf_field(); ?>
    <input type="hidden" name="admin_action" value="save">
    <input type="hidden" name="original" value="<?php echo gk_e($existing['slug'] ?? ''); ?>">
    <div class="ap-split">
        <div>
            <?php gk_admin_field('name', 'Name', $category['name'], false); ?>
            <?php gk_admin_field('slug', 'Slug', $category['slug'], false); ?>
            <?php gk_admin_field('blurb', 'Short description', $category['blurb'], true); ?>
            <div class="ap-field">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="active"<?php echo $category['status'] !== 'hidden' ? ' selected' : ''; ?>>Active</option>
                    <option value="hidden"<?php echo $category['status'] === 'hidden' ? ' selected' : ''; ?>>Hidden</option>
                </select>
            </div>
        </div>
        <div><?php gk_admin_image('image', $category['image'], 'Photograph'); ?></div>
    </div>
    <div class="ap-actions">
        <a class="ap-btn ap-btn-line" href="categories.php">Back</a>
        <button class="ap-btn ap-btn-primary" type="submit">Save category</button>
    </div>
</form>
<?php gk_admin_close(); ?>
