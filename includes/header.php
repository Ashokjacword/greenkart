<?php
require_once __DIR__ . '/data.php';
require_once __DIR__ . '/icons.php';

$pageTitle = $pageTitle ?? 'Home';
$activeNav = $activeNav ?? '';
$bodyClass = $bodyClass ?? '';
$gkUser = gk_user();
$gkCartCount = gk_cart_count();
$gkWishCount = count(gk_wishlist_ids());
$gkFlash = gk_take_flash();
$gkSearch = trim($_GET['q'] ?? '');
$gkScript = basename($_SERVER['SCRIPT_NAME']);

if ($pageTitle === 'Home') {
    $fullTitle = 'GreenKart | Plants, Pots & A Greener Tomorrow';
} else {
    $fullTitle = $pageTitle . ' | GreenKart';
}

function gk_nav_class($key)
{
    global $activeNav;
    return $activeNav === $key ? ' is-active' : '';
}

function gk_tab_class($scripts)
{
    global $gkScript;
    return in_array($gkScript, (array) $scripts, true) ? ' is-active' : '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="GreenKart is a plant and gardening shop for indoor plants, outdoor plants, pots, and accessories.">
    <meta name="theme-color" content="#075B35">
    <title><?php echo gk_e($fullTitle); ?></title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%23075B35'/%3E%3Cpath d='M8 22c4-8 8-11 14-12-1 7-4 12-13 13 1-3 3-5 5-6' fill='none' stroke='%23EAF5E5' stroke-width='2' stroke-linecap='round'/%3E%3C/svg%3E">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Caveat:wght@600;700&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/responsive.css">
</head>
<body class="<?php echo gk_e($bodyClass); ?>">
<a class="skip-link" href="#main">Skip to content</a>

<header class="site-header">
    <div class="container header-bar">
        <a class="brand" href="index.php">
            <?php echo gk_logo(); ?>
            <span class="brand-name">GreenKart</span>
        </a>
        <nav class="main-nav" aria-label="Primary">
            <a class="<?php echo trim(gk_nav_class('home')); ?>" href="index.php">Home</a>
            <a class="<?php echo trim(gk_nav_class('plants')); ?>" href="plants.php">Plants</a>
            <a class="<?php echo trim(gk_nav_class('pots')); ?>" href="plants.php?category=pots">Pots</a>
            <a class="<?php echo trim(gk_nav_class('accessories')); ?>" href="plants.php?category=accessories">Accessories</a>
            <a class="<?php echo trim(gk_nav_class('about')); ?>" href="about.php">About Us</a>
        </nav>
        <form class="header-search" action="plants.php" method="get">
            <label class="sr-only" for="desktop-search">Search</label>
            <input id="desktop-search" type="search" name="q" value="<?php echo gk_e($gkSearch); ?>" placeholder="Search for plants, pots, accessories...">
            <button type="submit" aria-label="Search"><?php echo gk_icon('search'); ?></button>
        </form>
        <div class="header-actions">
            <a class="icon-btn<?php echo (($_GET['view'] ?? '') === 'wishlist') ? ' is-active' : ''; ?>" href="plants.php?view=wishlist" aria-label="Wishlist">
                <?php echo gk_icon('heart'); ?>
                <?php if ($gkWishCount > 0): ?><span class="badge-count"><?php echo (int) $gkWishCount; ?></span><?php endif; ?>
            </a>
            <a class="icon-btn<?php echo $gkScript === 'login.php' || $gkScript === 'register.php' ? ' is-active' : ''; ?>" href="login.php" aria-label="<?php echo $gkUser ? 'Account' : 'Sign in'; ?>">
                <?php if ($gkUser): ?>
                    <span class="avatar"><?php echo gk_e(strtoupper(substr($gkUser['name'], 0, 1))); ?></span>
                <?php else: ?>
                    <?php echo gk_icon('user'); ?>
                <?php endif; ?>
            </a>
            <a class="icon-btn<?php echo $gkScript === 'cart.php' ? ' is-active' : ''; ?>" href="cart.php" aria-label="Cart">
                <?php echo gk_icon('cart'); ?>
                <?php if ($gkCartCount > 0): ?><span class="badge-count"><?php echo (int) $gkCartCount; ?></span><?php endif; ?>
            </a>
        </div>
    </div>
</header>

<header class="mobile-header">
    <div class="container">
        <div class="mobile-header-top">
            <a class="brand" href="index.php">
                <?php echo gk_logo(); ?>
                <span class="brand-name">GreenKart</span>
            </a>
            <a class="icon-btn" href="cart.php" aria-label="Cart">
                <?php echo gk_icon('cart'); ?>
                <?php if ($gkCartCount > 0): ?><span class="badge-count"><?php echo (int) $gkCartCount; ?></span><?php endif; ?>
            </a>
        </div>
        <a class="deliver-to" href="about.php#delivery">
            <?php echo gk_icon('pin'); ?>
            <span>Deliver to <strong>Ranchi, Jharkhand</strong></span>
        </a>
        <form class="mobile-search" action="plants.php" method="get">
            <label class="sr-only" for="mobile-search">Search</label>
            <?php echo gk_icon('search'); ?>
            <input id="mobile-search" type="search" name="q" value="<?php echo gk_e($gkSearch); ?>" placeholder="Search for plants, pots...">
        </form>
    </div>
</header>

<?php if ($gkFlash !== ''): ?>
    <div class="gk-flash" role="status">
        <?php echo gk_e($gkFlash); ?>
        <button type="button" class="flash-close" aria-label="Dismiss">×</button>
    </div>
<?php endif; ?>

<main id="main">
