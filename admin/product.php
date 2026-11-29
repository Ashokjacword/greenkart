<?php
require __DIR__ . '/includes/init.php';

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$editing = isset($_GET['edit']) || isset($_POST['edit']) || $id === 0;
gk_admin_begin($id ? 'product.php?id=' . $id : 'products.php');

$existing = $id ? gk_product_by_id($id) : null;
if ($id && !$existing) {
    gk_admin_flash('error', 'That product could not be found.');
    gk_safe_redirect('products.php');
}

$errors = [];
$posted = $existing ?: [
    'id' => 0, 'sku' => '', 'name' => '', 'group' => 'plants', 'category' => '',
    'price' => '', 'rating' => '4.5', 'reviews' => '0', 'image' => '',
    'bestseller' => false, 'tags' => [], 'filters' => [], 'sizes' => [],
    'light' => '', 'description' => '', 'status' => 'active',
];

if (gk_admin_posted() && ($_POST['admin_action'] ?? '') === 'save') {
    $name = gk_clean_text($_POST['name'] ?? '', 80);
    $sku = strtoupper(gk_clean_text($_POST['sku'] ?? '', 24));
    $group = $_POST['group'] ?? 'plants';
    $category = $_POST['category'] ?? '';
    $priceRaw = trim((string) ($_POST['price'] ?? ''));
    $ratingRaw = trim((string) ($_POST['rating'] ?? ''));
    $reviewsRaw = trim((string) ($_POST['reviews'] ?? '0'));
    $status = ($_POST['status'] ?? '') === 'hidden' ? 'hidden' : 'active';
    $light = gk_clean_text($_POST['light'] ?? '', 80);
    $description = gk_clean_text($_POST['description'] ?? '', 800);
    $tags = gk_split_list($_POST['tags'] ?? '', 8);
    $sizes = gk_split_list($_POST['sizes'] ?? '', 6);
    $filters = [];
    foreach ((array) ($_POST['filters'] ?? []) as $filter) {
        if (in_array($filter, ['low-light', 'air-purifying', 'easy-care'], true)) {
            $filters[] = $filter;
        }
    }
    if (strlen($name) < 2) {
        $errors[] = 'Enter the product name.';
    }
    if (!preg_match('/^[A-Z0-9\-]+$/', $sku)) {
        $errors[] = 'Use a SKU made of letters, numbers, and hyphens.';
    }
    if (!in_array($group, ['plants', 'pots', 'accessories'], true)) {
        $errors[] = 'Choose a product group.';
    }
    if (!gk_category_by_slug($category)) {
        $errors[] = 'Choose a category.';
    }
    if (!preg_match('/^\d+$/', $priceRaw) || (int) $priceRaw > 1000000) {
        $errors[] = 'Enter a whole-rupee price.';
    }
    if (!is_numeric($ratingRaw) || (float) $ratingRaw < 0 || (float) $ratingRaw > 5) {
        $errors[] = 'Rating must be between 0 and 5.';
    }
    if (!preg_match('/^\d+$/', $reviewsRaw)) {
        $errors[] = 'Reviews must be a whole number.';
    }
    foreach (gk_stored_products() as $row) {
        if (strcasecmp($row['sku'], $sku) === 0 && (int) $row['id'] !== (int) ($existing['id'] ?? 0)) {
            $errors[] = 'That SKU is already used.';
            break;
        }
    }
    $image = gk_safe_image($existing['image'] ?? '');
    $upload = gk_admin_image_upload('image_file', $errors, 'Product image');
    if (is_string($upload)) {
        $image = $upload;
    }
    if ($image === '') {
        $errors[] = 'Add a product image.';
    }
    $posted = [
        'id' => $existing['id'] ?? gk_next_product_id(),
        'sku' => $sku,
        'name' => $name,
        'group' => $group,
        'category' => $category,
        'price' => preg_match('/^\d+$/', $priceRaw) ? (int) $priceRaw : $priceRaw,
        'rating' => is_numeric($ratingRaw) ? round((float) $ratingRaw, 1) : $ratingRaw,
        'reviews' => preg_match('/^\d+$/', $reviewsRaw) ? (int) $reviewsRaw : 0,
        'image' => $image,
        'bestseller' => isset($_POST['bestseller']),
        'tags' => $tags,
        'filters' => $filters,
        'sizes' => $sizes,
        'light' => $light,
        'description' => $description,
        'status' => $status,
    ];
    if (!$errors) {
        $ok = gk_upsert_product($posted);
        if ($ok) {
            gk_log_admin(($existing ? 'Updated' : 'Added') . ' product ' . $name);
            gk_admin_flash('success', $name . ' was saved.');
            gk_safe_redirect('product.php?id=' . (int) $posted['id']);
        }
        $errors[] = 'Could not save the product.';
    }
    $editing = true;
}

if (!$editing && $existing) {
    gk_admin_open($existing['name'], 'products', [['Products', 'products.php'], [$existing['name'], '']]);
    $src = gk_admin_img($existing['image']);
    ?>
    <section class="ap-card">
        <div class="ap-card-head">
            <div>
                <p class="ap-kicker"><?php echo gk_e($existing['sku']); ?></p>
                <h2><?php echo gk_e($existing['name']); ?></h2>
            </div>
            <div class="ap-actions">
                <a class="ap-btn ap-btn-primary ap-btn-sm" href="product.php?id=<?php echo (int) $existing['id']; ?>&edit=1">Edit</a>
                <?php gk_admin_delete('products.php', $existing['id'], $existing['name']); ?>
            </div>
        </div>
        <div class="ap-split">
            <div>
                <?php if ($src !== ''): ?><img src="<?php echo gk_e($src); ?>" alt="" style="width:100%;height:320px;object-fit:cover;border-radius:16px"><?php endif; ?>
            </div>
            <dl class="ap-dl">
                <dt>Price</dt><dd><?php echo gk_e(gk_money($existing['price'])); ?></dd>
                <dt>Category</dt><dd><?php echo gk_e(ucfirst($existing['category'])); ?></dd>
                <dt>Group</dt><dd><?php echo gk_e(ucfirst($existing['group'])); ?></dd>
                <dt>Status</dt><dd><?php echo gk_admin_badge($existing['status']); ?></dd>
                <dt>Rating</dt><dd><?php echo gk_e($existing['rating']); ?> · <?php echo gk_e(gk_reviews($existing['reviews'])); ?> reviews</dd>
                <dt>Light</dt><dd><?php echo gk_e($existing['light'] !== '' ? $existing['light'] : '—'); ?></dd>
                <dt>Sizes</dt><dd><?php echo gk_e($existing['sizes'] ? implode(', ', $existing['sizes']) : '—'); ?></dd>
                <dt>Tags</dt><dd><?php echo gk_e($existing['tags'] ? implode(', ', $existing['tags']) : '—'); ?></dd>
            </dl>
        </div>
        <p style="margin-top:16px"><?php echo gk_e($existing['description']); ?></p>
    </section>
    <?php
    gk_admin_close();
    exit;
}

$product = $posted;
$title = $existing ? 'Edit product' : 'Add product';
gk_admin_open($title, 'products', [['Products', 'products.php'], [$title, '']]);
gk_admin_errors($errors);
$labels = gk_filter_labels();
?>
<form method="post" enctype="multipart/form-data" class="ap-stack">
    <?php echo gk_csrf_field(); ?>
    <input type="hidden" name="admin_action" value="save">
    <input type="hidden" name="id" value="<?php echo (int) ($product['id'] ?? 0); ?>">
    <input type="hidden" name="edit" value="1">
    <section class="ap-card">
        <div class="ap-split">
            <div>
                <?php gk_admin_field('name', 'Name', $product['name'], false); ?>
                <?php gk_admin_field('sku', 'SKU', $product['sku'], false); ?>
                <div class="ap-split">
                    <div class="ap-field">
                        <label for="price">Price (₹)</label>
                        <input id="price" name="price" inputmode="numeric" value="<?php echo gk_e($product['price']); ?>">
                    </div>
                    <div class="ap-field">
                        <label for="group">Group</label>
                        <select id="group" name="group">
                            <?php foreach (['plants' => 'Plants', 'pots' => 'Pots', 'accessories' => 'Accessories'] as $value => $label): ?>
                                <option value="<?php echo gk_e($value); ?>"<?php echo $product['group'] === $value ? ' selected' : ''; ?>><?php echo gk_e($label); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="ap-split">
                    <div class="ap-field">
                        <label for="category">Category</label>
                        <select id="category" name="category">
                            <?php foreach (gk_stored_categories() as $category): ?>
                                <option value="<?php echo gk_e($category['slug']); ?>"<?php echo $product['category'] === $category['slug'] ? ' selected' : ''; ?>><?php echo gk_e($category['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="ap-field">
                        <label for="status">Status</label>
                        <select id="status" name="status">
                            <option value="active"<?php echo ($product['status'] ?? '') !== 'hidden' ? ' selected' : ''; ?>>Active</option>
                            <option value="hidden"<?php echo ($product['status'] ?? '') === 'hidden' ? ' selected' : ''; ?>>Hidden</option>
                        </select>
                    </div>
                </div>
            </div>
            <div><?php gk_admin_image('image', $product['image'], 'Photograph'); ?></div>
        </div>
    </section>
    <section class="ap-card">
        <h2>Details</h2>
        <?php gk_admin_field('description', 'Description', $product['description'], true); ?>
        <?php gk_admin_field('light', 'Light', $product['light'], false); ?>
        <?php gk_admin_field('sizes', 'Sizes', implode(', ', (array) $product['sizes']), false); ?>
        <?php gk_admin_field('tags', 'Tags', implode(', ', (array) $product['tags']), false); ?>
        <p class="ap-help">Separate sizes and tags with commas.</p>
        <div class="ap-split">
            <div class="ap-field">
                <label for="rating">Rating</label>
                <input id="rating" name="rating" inputmode="decimal" value="<?php echo gk_e($product['rating']); ?>">
            </div>
            <div class="ap-field">
                <label for="reviews">Review count</label>
                <input id="reviews" name="reviews" inputmode="numeric" value="<?php echo gk_e($product['reviews']); ?>">
            </div>
        </div>
        <label class="ap-check"><input type="checkbox" name="bestseller"<?php echo !empty($product['bestseller']) ? ' checked' : ''; ?>> Bestseller</label>
        <p class="ap-kicker" style="margin-top:14px">Care filters</p>
        <div class="ap-checks">
            <?php foreach ($labels as $value => $label): ?>
                <label class="ap-check"><input type="checkbox" name="filters[]" value="<?php echo gk_e($value); ?>"<?php echo in_array($value, (array) $product['filters'], true) ? ' checked' : ''; ?>> <?php echo gk_e($label); ?></label>
            <?php endforeach; ?>
        </div>
    </section>
    <div class="ap-savebar">
        <a class="ap-btn ap-btn-line" href="products.php">Back</a>
        <button class="ap-btn ap-btn-primary" type="submit">Save product</button>
    </div>
</form>
<?php gk_admin_close(); ?>
