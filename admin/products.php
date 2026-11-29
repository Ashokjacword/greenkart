<?php
require __DIR__ . '/includes/init.php';
gk_admin_begin('products.php');

if (gk_admin_posted() && ($_POST['admin_action'] ?? '') === 'delete') {
    $id = (int) ($_POST['id'] ?? 0);
    $product = gk_product_by_id($id);
    if (!$product) {
        gk_admin_flash('error', 'That product could not be found.');
    } elseif (!gk_delete_product($id)) {
        gk_admin_flash('error', 'Could not delete the product.');
    } else {
        gk_log_admin('Deleted product ' . $product['name']);
        gk_admin_flash('success', $product['name'] . ' was deleted.');
    }
    gk_safe_redirect('products.php');
}

$q = gk_admin_query();
$status = gk_admin_status(['all', 'active', 'hidden']);
$category = $_GET['category'] ?? 'all';
$known = [];
foreach (gk_stored_categories() as $row) {
    $known[] = $row['slug'];
}
if (!in_array($category, $known, true)) {
    $category = 'all';
}
$rows = [];
foreach (gk_stored_products() as $product) {
    if ($status !== 'all' && ($product['status'] ?? '') !== $status) {
        continue;
    }
    if ($category !== 'all' && $product['category'] !== $category) {
        continue;
    }
    $haystack = strtolower($product['name'] . ' ' . $product['sku'] . ' ' . $product['category']);
    if ($q !== '' && strpos($haystack, $q) === false) {
        continue;
    }
    $rows[] = $product;
}
$list = gk_admin_slice($rows);
gk_admin_open('Products', 'products');
?>
<div class="ap-card">
    <div class="ap-card-head">
        <div>
            <p class="ap-kicker">Catalog</p>
            <h2>Plants, pots, and tools</h2>
        </div>
        <a class="ap-btn ap-btn-primary ap-btn-sm" href="product.php">Add product</a>
    </div>
    <form class="ap-filters" method="get">
        <label class="sr-only" for="q">Search</label>
        <input id="q" type="search" name="q" value="<?php echo gk_e($_GET['q'] ?? ''); ?>" placeholder="Search name or SKU">
        <label class="sr-only" for="category">Category</label>
        <select id="category" name="category">
            <option value="all">All categories</option>
            <?php foreach (gk_stored_categories() as $row): ?>
                <option value="<?php echo gk_e($row['slug']); ?>"<?php echo $category === $row['slug'] ? ' selected' : ''; ?>><?php echo gk_e($row['name']); ?></option>
            <?php endforeach; ?>
        </select>
        <label class="sr-only" for="status">Status</label>
        <select id="status" name="status">
            <option value="all"<?php echo $status === 'all' ? ' selected' : ''; ?>>All statuses</option>
            <option value="active"<?php echo $status === 'active' ? ' selected' : ''; ?>>Active</option>
            <option value="hidden"<?php echo $status === 'hidden' ? ' selected' : ''; ?>>Hidden</option>
        </select>
        <button class="ap-btn ap-btn-primary ap-btn-sm" type="submit">Filter</button>
    </form>
    <?php if (!$list['rows']): ?>
        <p class="ap-empty">No products match this search.</p>
    <?php else: ?>
        <div class="ap-table-wrap">
            <table class="ap-table">
                <thead>
                    <tr><th>Product</th><th>Price</th><th>Category</th><th>Status</th><th></th></tr>
                </thead>
                <tbody>
                <?php foreach ($list['rows'] as $product): ?>
                    <tr>
                        <td data-label="Product">
                            <div class="ap-person">
                                <?php $src = gk_admin_img($product['image']); ?>
                                <?php if ($src !== ''): ?><img class="ap-thumb" src="<?php echo gk_e($src); ?>" alt=""><?php endif; ?>
                                <span><strong><?php echo gk_e($product['name']); ?></strong><span><?php echo gk_e($product['sku']); ?></span></span>
                            </div>
                        </td>
                        <td data-label="Price"><?php echo gk_e(gk_money($product['price'])); ?></td>
                        <td data-label="Category"><?php echo gk_e(ucfirst($product['category'])); ?></td>
                        <td data-label="Status">
                            <?php echo gk_admin_badge($product['status']); ?>
                            <?php if (!empty($product['bestseller'])): ?><span class="ap-badge ap-badge-best">Bestseller</span><?php endif; ?>
                        </td>
                        <td data-label="Actions">
                            <div class="ap-actions">
                                <a class="ap-btn ap-btn-line ap-btn-sm" href="product.php?id=<?php echo (int) $product['id']; ?>">View</a>
                                <a class="ap-btn ap-btn-line ap-btn-sm" href="product.php?id=<?php echo (int) $product['id']; ?>&edit=1">Edit</a>
                                <?php gk_admin_delete('products.php', $product['id'], $product['name']); ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="ap-meta">
            <span>Showing <?php echo (int) $list['from']; ?>–<?php echo (int) $list['to']; ?> of <?php echo (int) $list['total']; ?></span>
            <?php gk_admin_pager($list['page'], $list['pages']); ?>
        </div>
    <?php endif; ?>
</div>
<?php gk_admin_close(); ?>
