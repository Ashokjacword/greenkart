<?php
require_once __DIR__ . '/includes/data.php';

$list = gk_listing_query();
$pageTitle = $list['title'];
$activeNav = $list['nav'];
$bodyClass = 'page-listing';

$options = [
    'q' => $list['q'],
    'filter' => $list['filter'],
    'sort' => $list['sort'],
];

if ($list['view'] === 'wishlist') {
    $options['ids'] = gk_wishlist_ids();
} elseif ($list['category'] !== '') {
    $options['category'] = $list['category'];
} elseif ($list['q'] === '') {
    $options['group'] = 'plants';
}

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/cards.php';

$products = gk_filter_products($options);
$filters = gk_filter_labels();
$base = [
    'category' => $list['category'],
    'q' => $list['q'],
    'sort' => $list['sort'],
    'view' => $list['view'],
];
?>
<div class="container page-wrap">
    <div class="page-intro">
        <p class="crumbs"><a href="index.php">Home</a> / <?php echo gk_e($list['title']); ?></p>
        <h1><span class="title-leaf"><?php echo gk_icon('leaf'); ?></span> <?php echo gk_e($list['title']); ?></h1>
        <?php if ($list['q'] !== ''): ?>
            <p>Results for “<?php echo gk_e($list['q']); ?>”.</p>
        <?php elseif ($list['intro'] !== ''): ?>
            <p><?php echo gk_e($list['intro']); ?></p>
        <?php endif; ?>
    </div>

    <div class="listing-bar">
        <div class="chip-row">
            <a class="chip<?php echo $list['filter'] === '' ? ' is-active' : ''; ?>" href="<?php echo gk_e(gk_plants_url($base)); ?>">All</a>
            <?php foreach ($filters as $key => $label): ?>
                <?php $chip = $base; $chip['filter'] = $key; ?>
                <a class="chip<?php echo $list['filter'] === $key ? ' is-active' : ''; ?>" href="<?php echo gk_e(gk_plants_url($chip)); ?>"><?php echo gk_e($label); ?></a>
            <?php endforeach; ?>
        </div>
        <form class="sort-form" method="get" action="plants.php">
            <?php foreach (['category', 'filter', 'q', 'view'] as $key): ?>
                <?php if ($list[$key] !== ''): ?>
                    <input type="hidden" name="<?php echo gk_e($key); ?>" value="<?php echo gk_e($list[$key]); ?>">
                <?php endif; ?>
            <?php endforeach; ?>
            <label class="sr-only" for="sort-select">Sort</label>
            <select id="sort-select" name="sort" onchange="this.form.submit()">
                <option value="featured"<?php echo $list['sort'] === 'featured' ? ' selected' : ''; ?>>Featured</option>
                <option value="price_asc"<?php echo $list['sort'] === 'price_asc' ? ' selected' : ''; ?>>Price: Low to High</option>
                <option value="price_desc"<?php echo $list['sort'] === 'price_desc' ? ' selected' : ''; ?>>Price: High to Low</option>
                <option value="rating"<?php echo $list['sort'] === 'rating' ? ' selected' : ''; ?>>Top Rated</option>
                <option value="orders"<?php echo $list['sort'] === 'orders' ? ' selected' : ''; ?>>Most Ordered</option>
            </select>
        </form>
    </div>

    <p class="result-count"><?php echo count($products); ?> item<?php echo count($products) === 1 ? '' : 's'; ?></p>

    <?php if (!$products): ?>
        <div class="empty-state panel">
            <div class="empty-icon"><?php echo gk_icon('leaf'); ?></div>
            <?php if ($list['view'] === 'wishlist'): ?>
                <h2>Your wishlist is empty</h2>
                <p class="muted">Tap the heart on a plant to save it here.</p>
            <?php else: ?>
                <h2>No plants found</h2>
                <p class="muted">Try another search or browse the full collection.</p>
            <?php endif; ?>
            <a class="btn-solid" href="plants.php">Browse Plants</a>
        </div>
    <?php else: ?>
        <div class="grid-cards grid-list">
            <?php foreach ($products as $product): ?>
                <?php gk_product_card($product); ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
