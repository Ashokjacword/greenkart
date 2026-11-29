<?php
$pageTitle = 'Contact';
$activeNav = '';
$bodyClass = 'page-contact';
require __DIR__ . '/includes/header.php';
$errors = gk_errors();
$old = gk_old_input();
$user = gk_user();
$c = gk_site_content();
?>
<div class="container page-wrap">
    <div class="page-intro">
        <p class="crumbs"><a href="index.php">Home</a> / Contact</p>
        <h1><?php echo gk_e($c['contact_title']); ?></h1>
        <p><?php echo gk_e($c['contact_intro']); ?></p>
    </div>
    <div class="contact-grid">
        <div class="info-list">
            <article class="info-card">
                <h2>Nursery</h2>
                <p><?php echo gk_e($c['nursery_name']); ?><br><?php echo gk_br($c['address']); ?></p>
            </article>
            <article class="info-card">
                <h2>Call</h2>
                <p><a href="<?php echo gk_e(gk_phone_href($c['phone'])); ?>"><?php echo gk_e($c['phone']); ?></a><br><?php echo gk_e($c['hours']); ?></p>
            </article>
            <article class="info-card">
                <h2>Email</h2>
                <p><a href="mailto:<?php echo gk_e($c['email']); ?>"><?php echo gk_e($c['email']); ?></a></p>
            </article>
        </div>
        <form method="post" class="panel">
            <input type="hidden" name="action" value="contact">
            <?php if ($errors): ?>
                <div class="alert-soft">
                    <?php foreach ($errors as $error): ?>
                        <p><?php echo gk_e($error); ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <div class="form-group">
                <label for="name">Name</label>
                <input class="form-control" id="name" name="name" required value="<?php echo gk_e($old['name'] ?? ($user['name'] ?? '')); ?>">
            </div>
            <div class="form-group">
                <label for="email">Email</label>
                <input class="form-control" id="email" type="email" name="email" required value="<?php echo gk_e($old['email'] ?? ($user['email'] ?? '')); ?>">
            </div>
            <div class="form-group">
                <label for="message">Message</label>
                <textarea class="form-control" id="message" name="message" rows="5" required><?php echo gk_e($old['message'] ?? ''); ?></textarea>
            </div>
            <button type="submit" class="btn-solid">Send Message</button>
        </form>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
