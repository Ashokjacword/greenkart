<?php
$pageTitle = 'Cart';
$activeNav = '';
$bodyClass = 'page-cart';
require __DIR__ . '/includes/header.php';

$items = gk_cart_items();
$totals = gk_cart_totals();
?>
<div class="container page-wrap">
    <div class="page-intro">
        <p class="crumbs"><a href="index.php">Home</a> / Cart</p>
        <h1><span class="title-leaf"><?php echo gk_icon('cart'); ?></span> My Cart</h1>
    </div>

    <?php if (!$items): ?>
        <div class="empty-state panel">
            <div class="empty-icon"><?php echo gk_icon('cart'); ?></div>
            <h2>Your cart is empty</h2>
            <p class="muted">Add a plant, pot, or accessory to get started.</p>
            <a class="btn-solid" href="plants.php">Browse Plants</a>
        </div>
    <?php else: ?>
        <div class="cart-layout">
            <div class="panel">
                <?php foreach ($items as $item): ?>
                    <article class="cart-line">
                        <a href="product-details.php?id=<?php echo (int) $item['product']['id']; ?>">
                            <img src="<?php echo gk_e(gk_img($item['product']['image'])); ?>" alt="<?php echo gk_e($item['product']['name']); ?>">
                        </a>
                        <div>
                            <h2><a href="product-details.php?id=<?php echo (int) $item['product']['id']; ?>"><?php echo gk_e($item['product']['name']); ?></a></h2>
                            <p class="muted"><?php echo gk_e(gk_money($item['product']['price'])); ?><?php echo $item['size'] !== '' ? ' · ' . gk_e($item['size']) : ''; ?></p>
                            <form method="post" class="qty-form">
                                <input type="hidden" name="action" value="update_cart">
                                <input type="hidden" name="key" value="<?php echo gk_e($item['key']); ?>">
                                <button type="submit" name="delta" value="-1" aria-label="Decrease quantity">−</button>
                                <strong><?php echo (int) $item['qty']; ?></strong>
                                <button type="submit" name="delta" value="1" aria-label="Increase quantity">+</button>
                            </form>
                        </div>
                        <div class="line-side">
                            <p class="price"><?php echo gk_e(gk_money($item['line'])); ?></p>
                            <form method="post">
                                <input type="hidden" name="action" value="remove_cart">
                                <input type="hidden" name="key" value="<?php echo gk_e($item['key']); ?>">
                                <button type="submit" class="text-btn">Remove</button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <aside class="summary-card">
                <h2>Order Summary</h2>
                <?php $deliveryQuote = $totals['quote']; require __DIR__ . '/includes/delivery-summary.php'; ?>
                <a class="btn-solid btn-block" href="checkout.php">Proceed to Checkout</a>
            </aside>
        </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
