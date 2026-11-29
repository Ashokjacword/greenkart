<?php
require __DIR__ . '/includes/init.php';
gk_admin_begin();
gk_admin_open('Pages', 'pages');
$cards = [
    ['Homepage', 'Hero, section headings, and the photographs that open the shop.', 'homepage.php'],
    ['About', 'The nursery story, four promises, and the closing note.', 'about.php'],
    ['Contact & delivery', 'Address, phone, email, footer line, and delivery charge settings.', 'settings.php'],
    ['UPI payments', 'Your UPI ID, payee name, and which payment buttons are shown.', 'payments.php'],
];
?>
<div class="ap-pages">
    <?php foreach ($cards as $card): ?>
        <a class="ap-page-card" href="<?php echo gk_e($card[2]); ?>">
            <p class="ap-kicker">Edit</p>
            <h2><?php echo gk_e($card[0]); ?></h2>
            <p><?php echo gk_e($card[1]); ?></p>
            <span class="ap-btn ap-btn-line ap-btn-sm">Open</span>
        </a>
    <?php endforeach; ?>
</div>
<?php gk_admin_close(); ?>
