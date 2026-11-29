<?php
require_once __DIR__ . '/includes/data.php';

$product = gk_find_product($_GET['id'] ?? 0);
$pageTitle = $product ? $product['name'] : 'Plant not found';
$activeNav = 'plants';
if ($product && $product['group'] === 'pots') {
    $activeNav = 'pots';
} elseif ($product && $product['group'] === 'accessories') {
    $activeNav = 'accessories';
}
$bodyClass = 'page-product';

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/cards.php';

$category = $product ? gk_find_category($product['category']) : null;
$defaultSize = '';
if ($product && !empty($product['sizes'])) {
    $defaultSize = in_array('Medium', $product['sizes'], true) ? 'Medium' : $product['sizes'][0];
}
?>
<div class="container page-wrap">
    <?php if (!$product): ?>
        <div class="empty-state panel">
            <div class="empty-icon"><?php echo gk_icon('leaf'); ?></div>
            <h2>We could not find that plant</h2>
            <p class="muted">It may have been removed from this preview catalog.</p>
            <a class="btn-solid" href="plants.php">Back to Plants</a>
        </div>
    <?php else: ?>
        <p class="crumbs">
            <a href="index.php">Home</a> /
            <a href="plants.php?category=<?php echo gk_e($product['category']); ?>"><?php echo gk_e($category['name'] ?? 'Shop'); ?></a> /
            <?php echo gk_e($product['name']); ?>
        </p>
        <div class="detail-layout">
            <div class="detail-photo">
                <img src="<?php echo gk_e(gk_img($product['image'])); ?>" alt="<?php echo gk_e($product['name']); ?>">
            </div>
            <div class="detail-info">
                <h1><?php echo gk_e($product['name']); ?></h1>
                <p class="rating-row"><?php echo gk_rating_summary($product); ?></p>
                <p class="detail-price"><?php echo gk_e(gk_money($product['price'])); ?></p>
                <p class="detail-copy"><?php echo gk_e($product['description']); ?></p>
                <?php if (!empty($product['tags'])): ?>
                    <div class="tag-row">
                        <?php foreach ($product['tags'] as $tag): ?>
                            <span class="tag"><?php echo gk_e($tag); ?></span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form method="post" id="buy-form">
                    <input type="hidden" name="action" value="add_cart">
                    <input type="hidden" name="product_id" value="<?php echo (int) $product['id']; ?>">
                    <input type="hidden" name="redirect" value="product-details.php?id=<?php echo (int) $product['id']; ?>">
                    <?php if (!empty($product['sizes'])): ?>
                        <p class="option-label">Select Size</p>
                        <div class="size-row">
                            <?php foreach ($product['sizes'] as $size): ?>
                                <label class="size-option">
                                    <input type="radio" name="size" value="<?php echo gk_e($size); ?>"<?php echo $size === $defaultSize ? ' checked' : ''; ?>>
                                    <span><?php echo gk_e($size); ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <div class="qty-row">
                        <span class="option-label" style="margin:0;">Quantity</span>
                        <div class="qty-picker">
                            <button type="button" data-qty="-1" data-target="qty" aria-label="Decrease quantity">−</button>
                            <input id="qty" name="qty" value="1" inputmode="numeric" readonly>
                            <button type="button" data-qty="1" data-target="qty" aria-label="Increase quantity">+</button>
                        </div>
                    </div>
                    <button type="submit" class="btn-solid btn-block inline-buy">Add to Cart</button>
                </form>
                <p class="care-note">
                    <?php if ($product['light'] !== ''): ?>Light: <?php echo gk_e($product['light']); ?>. <?php endif; ?>
                    Delivery is calculated from your location at checkout.
                </p>
                <div class="inline-links">
                    <a href="cart.php">Go to cart</a>
                    <a href="plants.php?category=<?php echo gk_e($product['category']); ?>">More in this category</a>
                </div>
            </div>
        </div>

        <div class="mobile-buy">
            <div>
                <small>Price</small>
                <strong><?php echo gk_e(gk_money($product['price'])); ?></strong>
            </div>
            <button type="submit" form="buy-form" class="btn-solid">Add to Cart</button>
        </div>

        <?php require __DIR__ . '/includes/review-block.php'; ?>

        <?php $related = gk_related_products($product, 4); ?>
        <?php if ($related): ?>
            <section class="section">
                <div class="section-head">
                    <div>
                        <h2><span class="title-leaf"><?php echo gk_icon('leaf'); ?></span> You May Also Like</h2>
                        <p>More from this collection</p>
                    </div>
                </div>
                <div class="grid-cards grid-list">
                    <?php foreach ($related as $item): ?>
                        <?php gk_product_card($item); ?>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
