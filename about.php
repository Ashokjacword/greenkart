<?php
$pageTitle = 'About Us';
$activeNav = 'about';
$bodyClass = 'page-about';
require __DIR__ . '/includes/header.php';
$c = gk_site_content();
$deliveryLine = gk_money(GK_FREE_DELIVERY);
?>
<div class="container page-wrap">
    <div class="page-intro">
        <p class="script-accent"><?php echo gk_e($c['about_script']); ?></p>
        <h1><?php echo gk_e($c['about_title']); ?></h1>
        <p><?php echo gk_e($c['about_lead']); ?></p>
    </div>

    <section class="story">
        <div>
            <?php if ($c['about_p1'] !== ''): ?><p><?php echo gk_e($c['about_p1']); ?></p><?php endif; ?>
            <?php if ($c['about_p2'] !== ''): ?><p><?php echo gk_e($c['about_p2']); ?></p><?php endif; ?>
            <?php if ($c['about_p3'] !== ''): ?><p><?php echo gk_e($c['about_p3']); ?></p><?php endif; ?>
            <a class="btn-solid" href="plants.php"><?php echo gk_e($c['about_button']); ?></a>
        </div>
        <img src="<?php echo gk_e(gk_img($c['about_image'])); ?>" alt="Houseplants arranged in a bright room">
    </section>

    <section class="section">
        <div class="feature-grid">
            <?php foreach ($c['features'] as $index => $feature): ?>
                <article class="feature-card"<?php echo $index === 3 ? ' id="delivery"' : ''; ?>>
                    <span><?php echo gk_icon($feature['icon']); ?></span>
                    <h2><?php echo gk_e($feature['title']); ?></h2>
                    <p class="muted"><?php echo gk_e(str_replace('{{delivery}}', $deliveryLine, $feature['text'])); ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="partner-band">
        <p class="script-line"><?php echo gk_e($c['partner_script']); ?></p>
        <h2><?php echo gk_e($c['partner_title']); ?></h2>
        <p><?php echo gk_e($c['partner_text']); ?></p>
        <a class="btn-line" href="contact.php"><?php echo gk_e($c['partner_button']); ?></a>
    </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
