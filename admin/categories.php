<?php
require __DIR__ . '/includes/init.php';
gk_admin_begin('categories.php');

if (gk_admin_posted() && ($_POST['admin_action'] ?? '') === 'delete') {
    $slug = $_POST['id'] ?? '';
    $category = gk_category_by_slug($slug);
    if (!$category) {
        gk_admin_flash('error', 'That category could not be found.');
    } elseif (gk_category_product_count($slug) > 0) {
        gk_admin_flash('error', 'Move or delete the products in ' . $category['name'] . ' first.');
    } elseif (!gk_delete_category($slug)) {
        gk_admin_flash('error', 'Could not delete the category.');
    } else {
        gk_log_admin('Deleted category ' . $category['name']);
        gk_admin_flash('success', $category['name'] . ' was deleted.');
    }
    gk_safe_redirect('categories.php');
}

$q = gk_admin_query();
$status = gk_admin_status(['all', 'active', 'hidden']);
$rows = [];
foreach (gk_stored_categories() as $category) {
    if ($status !== 'all' && $category['status'] !== $status) {
        continue;
    }
    $haystack = strtolower($category['name'] . ' ' . $category['slug']);
    if ($q !== '' && strpos($haystack, $q) === false) {
        continue;
    }
    $rows[] = $category;
}
$list = gk_admin_slice($rows, 10);
gk_admin_open('Categories', 'categories');
?>
<div class="ap-card">
    <div class="ap-card-head">
        <div>
            <p class="ap-kicker">Collections</p>
            <h2>Shop categories</h2>
        </div>
        <a class="ap-btn ap-btn-primary ap-btn-sm" href="category.php">Add category</a>
    </div>
    <?php gk_admin_filters($_GET['q'] ?? '', $status, ['active', 'hidden']); ?>
    <?php if (!$list['rows']): ?>
        <p class="ap-empty">No categories match this search.</p>
    <?php else: ?>
        <div class="ap-table-wrap">
            <table class="ap-table">
                <thead><tr><th>Category</th><th>Products</th><th>Status</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($list['rows'] as $category): ?>
                    <tr>
                        <td data-label="Category">
                            <div class="ap-person">
                                <?php $src = gk_admin_img($category['image']); ?>
                                <?php if ($src !== ''): ?><img class="ap-thumb" src="<?php echo gk_e($src); ?>" alt=""><?php endif; ?>
                                <span><strong><?php echo gk_e($category['name']); ?></strong><span><?php echo gk_e($category['slug']); ?></span></span>
                            </div>
                        </td>
                        <td data-label="Products"><?php echo (int) gk_category_product_count($category['slug']); ?></td>
                        <td data-label="Status"><?php echo gk_admin_badge($category['status']); ?></td>
                        <td data-label="Actions">
                            <div class="ap-actions">
                                <a class="ap-btn ap-btn-line ap-btn-sm" href="category.php?slug=<?php echo gk_e($category['slug']); ?>">Edit</a>
                                <?php gk_admin_delete('categories.php', $category['slug'], $category['name']); ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php gk_admin_close(); ?>
