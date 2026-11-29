</main>

<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <a class="brand brand-light" href="index.php">
                <?php echo gk_logo(); ?>
                <span class="brand-name">GreenKart</span>
            </a>
            <p class="footer-tag"><?php echo gk_e(gk_site_content()['footer_tag']); ?></p>
            <p><?php echo gk_e(gk_site_content()['footer_blurb']); ?></p>
        </div>
        <div>
            <h2>Shop</h2>
            <a href="plants.php">Plants</a>
            <a href="plants.php?category=pots">Pots & Planters</a>
            <a href="plants.php?category=accessories">Accessories</a>
            <a href="plants.php?sort=rating">Best Sellers</a>
            <a href="categories.php">All Categories</a>
        </div>
        <div>
            <h2>Help</h2>
            <a href="about.php">About Us</a>
            <a href="about.php#delivery">Delivery</a>
            <a href="contact.php">Contact</a>
            <?php if (!empty($gkUser)): ?>
                <a href="my-orders.php">My Orders</a>
            <?php endif; ?>
            <a href="cart.php">Your Cart</a>
            <a href="plants.php?view=wishlist">Wishlist</a>
        </div>
        <div>
            <h2>Nursery</h2>
            <p><?php $gkFooter = gk_site_content(); echo gk_e($gkFooter['nursery_name']); ?><br><?php echo gk_br($gkFooter['address']); ?></p>
            <p><a href="mailto:<?php echo gk_e($gkFooter['email']); ?>"><?php echo gk_e($gkFooter['email']); ?></a><br><a href="<?php echo gk_e(gk_phone_href($gkFooter['phone'])); ?>"><?php echo gk_e($gkFooter['phone']); ?></a></p>
        </div>
    </div>
    <div class="footer-bottom">
        <div class="container">
            <p>© <?php echo date('Y'); ?> GreenKart · <?php echo gk_e($gkFooter['footer_line']); ?></p>
        </div>
    </div>
</footer>

<nav class="bottom-nav" aria-label="Mobile">
    <a class="<?php echo trim(gk_tab_class(['index.php'])); ?>" href="index.php">
        <?php echo gk_icon('home'); ?>
        <span>Home</span>
    </a>
    <a class="<?php echo trim(gk_tab_class(['categories.php', 'plants.php', 'product-details.php'])); ?>" href="categories.php">
        <?php echo gk_icon('grid'); ?>
        <span>Categories</span>
    </a>
    <a class="<?php echo trim(gk_tab_class(['cart.php', 'checkout.php'])); ?>" href="cart.php">
        <?php echo gk_icon('cart'); ?>
        <span>Cart</span>
        <?php if ($gkCartCount > 0): ?><em><?php echo (int) $gkCartCount; ?></em><?php endif; ?>
    </a>
    <a class="<?php echo trim(gk_tab_class(['login.php', 'register.php', 'my-orders.php', 'order-details.php'])); ?>" href="login.php">
        <?php echo gk_icon('user'); ?>
        <span>Profile</span>
    </a>
</nav>

<script src="https://cdn.jsdelivr.net/npm/jquery@3.5.1/dist/jquery.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/script.js"></script>
<?php require __DIR__ . '/../chat/widget.php'; ?>
</body>
</html>
