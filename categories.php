<?php
$pageTitle = 'Categories';
$activeNav = '';
$bodyClass = 'page-categories';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/cards.php';
?>
<div class="container page-wrap">
    <div class="page-intro">
        <p class="crumbs"><a href="index.php">Home</a> / Categories</p>
        <h1><span class="title-leaf"><?php echo gk_icon('leaf'); ?></span> Popular Categories</h1>
        <p>Indoor plants, outdoor plants, blooms, pots, and care essentials.</p>
    </div>
    <div class="grid-cats">
        <?php foreach (gk_categories() as $category): ?>
            <?php gk_category_card($category, true); ?>
        <?php endforeach; ?>
    </div>
    <div class="section" style="text-align:center;">
        <a class="btn-solid" href="plants.php">Shop All Plants</a>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
