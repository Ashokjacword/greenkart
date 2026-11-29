<?php
$pageTitle = 'Home';
$activeNav = 'home';
$bodyClass = 'page-home';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/cards.php';

$ranked = gk_ranked_products(5);
$popular = gk_popular_products(5);
$rankedIds = array_map(function ($product) {
    return (int) $product['id'];
}, $ranked);
$popularIds = array_map(function ($product) {
    return (int) $product['id'];
}, $popular);
$showPopular = $popular && $popularIds !== $rankedIds;
$c = gk_site_content();
?>
<div class="container">
    <section class="hero-desktop">
        <div class="hero-frame">
            <img class="hero-photo" src="<?php echo gk_e(gk_img($c['hero_image'])); ?>" alt="A table of fresh GreenKart houseplants">
            <div class="hero-shade"></div>
            <div class="hero-copy">
                <span class="eyebrow"><?php echo gk_e($c['hero_eyebrow']); ?></span>
                <h1><?php echo gk_br($c['hero_title']); ?></h1>
                <p class="hero-links">
                    <a href="plants.php?category=indoor">Indoor Plants</a>
                    <span>|</span>
                    <a href="plants.php?category=outdoor">Outdoor Plants</a>
                    <span>|</span>
                    <a href="plants.php?category=pots">Pots & Accessories</a>
                </p>
                <a class="btn-solid" href="plants.php"><?php echo gk_e($c['hero_button']); ?></a>
            </div>
            <div class="hero-badge">
                <?php echo gk_icon('pin'); ?>
                <span><?php echo gk_br($c['hero_badge']); ?></span>
            </div>
        </div>
    </section>

    <section class="hero-mobile">
        <div class="hero-mobile-card">
            <img src="<?php echo gk_e(gk_img($c['hero_image'])); ?>" alt="">
            <div class="hero-mobile-copy">
                <h2><?php echo gk_e($c['mobile_title']); ?></h2>
                <p><?php echo gk_e($c['mobile_text']); ?></p>
                <a class="btn-solid" href="plants.php"><?php echo gk_e($c['hero_button']); ?></a>
            </div>
        </div>
    </section>

    <section class="trust-bar" aria-label="Why GreenKart">
        <ul>
            <?php foreach ($c['trust'] as $item): ?>
                <li><span class="trust-icon"><?php echo gk_icon($item['icon']); ?></span><strong><?php echo gk_e($item['label']); ?></strong></li>
            <?php endforeach; ?>
        </ul>
    </section>

    <section class="section">
        <div class="section-head">
            <div>
                <h2><span class="title-leaf"><?php echo gk_icon('leaf'); ?></span> <?php echo gk_e($c['categories_title']); ?></h2>
                <p><?php echo gk_e($c['categories_text']); ?></p>
            </div>
            <a class="view-all" href="categories.php">View All</a>
        </div>
        <div class="grid-cards cats">
            <?php foreach (gk_categories() as $category): ?>
                <?php gk_category_card($category); ?>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="section">
        <div class="section-head">
            <div>
                <h2><span class="title-leaf"><?php echo gk_icon('leaf'); ?></span> <?php echo gk_e($c['bestsellers_title']); ?></h2>
                <p><?php echo gk_e($c['bestsellers_text']); ?></p>
            </div>
            <a class="view-all" href="plants.php?sort=rating">View All</a>
        </div>
        <div class="grid-cards">
            <?php foreach ($ranked as $product): ?>
                <?php gk_product_card($product); ?>
            <?php endforeach; ?>
        </div>
    </section>

    <?php if ($showPopular): ?>
    <section class="section">
        <div class="section-head">
            <div>
                <h2><span class="title-leaf"><?php echo gk_icon('leaf'); ?></span> Most Popular Plants</h2>
                <p>Plants customers order most often</p>
            </div>
            <a class="view-all" href="plants.php?sort=orders">View All</a>
        </div>
        <div class="grid-cards">
            <?php foreach ($popular as $product): ?>
                <?php gk_product_card($product); ?>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <section class="promo">
        <div class="promo-copy">
            <h2><?php echo gk_e($c['promo_title']); ?></h2>
            <p><?php echo gk_e($c['promo_text']); ?></p>
            <a class="btn-solid" href="plants.php"><?php echo gk_e($c['promo_button']); ?></a>
        </div>
        <div class="promo-photo">
            <img src="<?php echo gk_e(gk_img($c['promo_image'])); ?>" alt="A bright living room filled with houseplants">
            <span class="promo-badge"><?php echo gk_br($c['promo_badge']); ?></span>
        </div>
    </section>

    <section class="delivery-band" id="delivery">
        <div class="delivery-art" aria-hidden="true"><?php echo gk_icon('pin'); ?></div>
        <div>
            <h2><?php echo gk_e($c['delivery_title']); ?></h2>
            <p><?php echo gk_e($c['delivery_text']); ?></p>
        </div>
        <p class="script-line"><?php echo gk_e($c['delivery_script']); ?></p>
    </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
