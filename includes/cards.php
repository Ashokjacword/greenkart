<?php

require_once __DIR__ . '/icons.php';

function gk_stars($rating)
{
    $rating = max(0, min(5, (float) $rating));
    $percent = ($rating / 5) * 100;
    return '<span class="stars" style="--percent:' . $percent . '%" aria-hidden="true"></span>';
}

function gk_rating_summary($product)
{
    $count = (int) ($product['reviews'] ?? 0);
    $orders = (int) ($product['order_count'] ?? 0);
    $stars = '';
    if ($count > 0) {
        $stars = gk_stars($product['rating']);
        $text = number_format((float) $product['rating'], 1) . ' (' . gk_reviews($count) . ')';
    } else {
        $text = 'New Product';
    }
    if ($orders > 0) {
        $text .= ' · ' . $orders . ' order' . ($orders === 1 ? '' : 's');
    }
    return $stars . '<span>' . gk_e($text) . '</span>';
}

function gk_product_card($product)
{
    $wished = in_array((int) $product['id'], gk_wishlist_ids(), true);
    $url = 'product-details.php?id=' . (int) $product['id'];
    ?>
    <article class="product-card">
        <div class="product-media">
            <a href="<?php echo gk_e($url); ?>">
                <img src="<?php echo gk_e(gk_img($product['image'])); ?>" alt="<?php echo gk_e($product['name']); ?>">
            </a>
            <form method="post" class="wish-form">
                <input type="hidden" name="action" value="toggle_wish">
                <input type="hidden" name="product_id" value="<?php echo (int) $product['id']; ?>">
                <input type="hidden" name="redirect" value="<?php echo gk_e(gk_current_url()); ?>">
                <button type="submit" class="wish-btn<?php echo $wished ? ' is-on' : ''; ?>" aria-label="<?php echo $wished ? 'Remove from wishlist' : 'Save to wishlist'; ?>">
                    <?php echo gk_icon('heart'); ?>
                </button>
            </form>
        </div>
        <div class="product-body">
            <h3><a href="<?php echo gk_e($url); ?>"><?php echo gk_e($product['name']); ?></a></h3>
            <p class="rating-row"><?php echo gk_rating_summary($product); ?></p>
            <p class="price"><?php echo gk_e(gk_money($product['price'])); ?></p>
            <form method="post">
                <input type="hidden" name="action" value="add_cart">
                <input type="hidden" name="product_id" value="<?php echo (int) $product['id']; ?>">
                <input type="hidden" name="qty" value="1">
                <input type="hidden" name="size" value="<?php echo gk_e(in_array('Medium', $product['sizes'], true) ? 'Medium' : ($product['sizes'][0] ?? '')); ?>">
                <input type="hidden" name="redirect" value="<?php echo gk_e(gk_current_url()); ?>">
                <button type="submit" class="btn-add">Add to Cart</button>
            </form>
        </div>
    </article>
    <?php
}

function gk_category_card($category, $showBlurb = false)
{
    $count = gk_count_category($category['slug']);
    $noun = ($category['slug'] === 'pots' || $category['slug'] === 'accessories') ? 'products' : 'plants';
    ?>
    <a class="category-card<?php echo $showBlurb ? ' is-rich' : ''; ?>" href="plants.php?category=<?php echo gk_e($category['slug']); ?>">
        <span class="category-media">
            <img src="<?php echo gk_e(gk_img($category['image'])); ?>" alt="<?php echo gk_e($category['name']); ?>">
        </span>
        <span class="category-body">
            <strong><?php echo gk_e($category['name']); ?></strong>
            <?php if ($showBlurb): ?>
                <em><?php echo gk_e($category['blurb']); ?></em>
                <span class="category-count"><?php echo (int) $count; ?> <?php echo gk_e($noun); ?></span>
            <?php endif; ?>
            <span class="shop-now">Shop Now</span>
        </span>
    </a>
    <?php
}
