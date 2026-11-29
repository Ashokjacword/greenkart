<?php
require __DIR__ . '/includes/init.php';
gk_admin_begin('reviews.php');

$keep = [];
foreach (['q', 'status', 'product', 'rating'] as $key) {
    $value = trim((string) ($_POST[$key] ?? $_GET[$key] ?? ''));
    if ($value !== '') {
        $keep[$key] = $value;
    }
}
$back = 'reviews.php' . ($keep ? '?' . http_build_query($keep) : '');
if (!preg_match('/^[a-z0-9\-]+\.php(\?[a-zA-Z0-9_\-=&%\.\+]*)?$/', $back)) {
    $back = 'reviews.php';
}

if (gk_admin_posted()) {
    $action = (string) ($_POST['admin_action'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);
    if ($action === 'approve' || $action === 'reject') {
        $status = $action === 'approve' ? 'approved' : 'rejected';
        if (gk_set_review_status($id, $status)) {
            gk_log_admin(ucfirst($status) . ' review #' . $id);
            gk_admin_flash('success', $status === 'approved' ? 'Review approved. It is now visible on the product page.' : 'Review rejected. It is hidden from the shop.');
        } else {
            gk_admin_flash('error', 'That review could not be updated.');
        }
    } elseif ($action === 'delete') {
        if (gk_delete_review($id)) {
            gk_log_admin('Deleted review #' . $id);
            gk_admin_flash('success', 'Review deleted.');
        } else {
            gk_admin_flash('error', 'That review could not be deleted.');
        }
    }
    gk_safe_redirect($back);
}

$stats = gk_review_stats();
$q = strtolower(trim((string) ($_GET['q'] ?? '')));
$status = (string) ($_GET['status'] ?? 'all');
if (!in_array($status, array_merge(['all'], gk_review_statuses()), true)) {
    $status = 'all';
}
$productFilter = (int) ($_GET['product'] ?? 0);
$ratingFilter = (int) ($_GET['rating'] ?? 0);
if ($ratingFilter < 1 || $ratingFilter > 5) {
    $ratingFilter = 0;
}
$rows = [];
foreach (gk_admin_reviews() as $row) {
    if ($status !== 'all' && $row['status'] !== $status) {
        continue;
    }
    if ($productFilter > 0 && $row['product_id'] !== $productFilter) {
        continue;
    }
    if ($ratingFilter > 0 && $row['rating'] !== $ratingFilter) {
        continue;
    }
    $haystack = strtolower($row['product_name'] . ' ' . $row['member_name'] . ' ' . $row['review']);
    if ($q !== '' && strpos($haystack, $q) === false) {
        continue;
    }
    $rows[] = $row;
}
$list = gk_admin_slice($rows);
gk_admin_open('Product Reviews', 'reviews', [['Website', 'products.php'], ['Product Reviews', '']]);
?>
<section class="ap-stats">
    <article class="ap-stat"><div class="ap-stat-icon"><?php echo gk_admin_icon('star'); ?></div><div><p>Total reviews</p><strong><?php echo (int) $stats['total']; ?></strong><em>All statuses</em></div></article>
    <article class="ap-stat"><div class="ap-stat-icon"><?php echo gk_admin_icon('mail'); ?></div><div><p>Pending reviews</p><strong><?php echo (int) $stats['pending']; ?></strong><em>Waiting for a decision</em></div></article>
    <article class="ap-stat"><div class="ap-stat-icon"><?php echo gk_admin_icon('eye'); ?></div><div><p>Approved reviews</p><strong><?php echo (int) $stats['approved']; ?></strong><em>Visible on the shop</em></div></article>
    <article class="ap-stat"><div class="ap-stat-icon"><?php echo gk_admin_icon('chart'); ?></div><div><p>Average rating</p><strong><?php echo $stats['average'] === null ? '—' : gk_e(number_format($stats['average'], 1)); ?></strong><em>Approved reviews only</em></div></article>
</section>
<div class="ap-card">
    <div class="ap-card-head">
        <div>
            <p class="ap-kicker">Shoppers</p>
            <h2>Customer reviews</h2>
        </div>
    </div>
    <form class="ap-filters" method="get">
        <label class="sr-only" for="q">Search</label>
        <input id="q" type="search" name="q" value="<?php echo gk_e($_GET['q'] ?? ''); ?>" placeholder="Search reviews">
        <label class="sr-only" for="status">Status</label>
        <select id="status" name="status">
            <option value="all"<?php echo $status === 'all' ? ' selected' : ''; ?>>All statuses</option>
            <?php foreach (gk_review_statuses() as $item): ?>
                <option value="<?php echo gk_e($item); ?>"<?php echo $status === $item ? ' selected' : ''; ?>><?php echo gk_e(ucfirst($item)); ?></option>
            <?php endforeach; ?>
        </select>
        <label class="sr-only" for="product">Product</label>
        <select id="product" name="product">
            <option value="0">All products</option>
            <?php foreach (gk_stored_products() as $product): ?>
                <option value="<?php echo (int) $product['id']; ?>"<?php echo $productFilter === (int) $product['id'] ? ' selected' : ''; ?>><?php echo gk_e($product['name']); ?></option>
            <?php endforeach; ?>
        </select>
        <label class="sr-only" for="rating">Rating</label>
        <select id="rating" name="rating">
            <option value="0">All ratings</option>
            <?php for ($star = 5; $star >= 1; $star--): ?>
                <option value="<?php echo $star; ?>"<?php echo $ratingFilter === $star ? ' selected' : ''; ?>><?php echo $star; ?> star<?php echo $star === 1 ? '' : 's'; ?></option>
            <?php endfor; ?>
        </select>
        <button class="ap-btn ap-btn-primary ap-btn-sm" type="submit">Filter</button>
    </form>
    <?php if (!$list['rows']): ?>
        <p class="ap-empty">No reviews match this search.</p>
    <?php else: ?>
        <div class="ap-table-wrap">
            <table class="ap-table">
                <thead><tr><th>Product</th><th>Member</th><th>Rating</th><th>Review</th><th>Date</th><th>Status</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($list['rows'] as $row): ?>
                    <tr>
                        <td data-label="Product">
                            <div class="ap-person">
                                <?php $image = gk_admin_img($row['product_image']); ?>
                                <?php if ($image !== ''): ?><img class="ap-thumb" src="<?php echo gk_e($image); ?>" alt=""><?php endif; ?>
                                <strong><?php echo gk_e($row['product_name']); ?></strong>
                            </div>
                        </td>
                        <td data-label="Member"><?php echo gk_e($row['member_name']); ?></td>
                        <td data-label="Rating"><span class="ap-stars" aria-label="<?php echo (int) $row['rating']; ?> out of 5"><?php echo str_repeat('★', (int) $row['rating']) . str_repeat('☆', 5 - (int) $row['rating']); ?></span></td>
                        <td data-label="Review"><?php echo gk_e(function_exists('mb_strimwidth') ? mb_strimwidth($row['review'], 0, 120, '…') : substr($row['review'], 0, 120)); ?></td>
                        <td data-label="Date"><?php echo gk_e(gk_format_when($row['created_at'])); ?></td>
                        <td data-label="Status"><?php echo gk_admin_badge($row['status']); ?></td>
                        <td data-label="Actions">
                            <div class="ap-actions">
                                <?php if ($row['status'] !== 'approved'): ?>
                                    <form method="post">
                                        <?php echo gk_csrf_field(); ?>
                                        <input type="hidden" name="admin_action" value="approve">
                                        <input type="hidden" name="id" value="<?php echo (int) $row['id']; ?>">
                                        <?php foreach ($keep as $key => $value): ?><input type="hidden" name="<?php echo gk_e($key); ?>" value="<?php echo gk_e($value); ?>"><?php endforeach; ?>
                                        <button class="ap-btn ap-btn-primary ap-btn-sm" type="submit">Approve</button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($row['status'] !== 'rejected'): ?>
                                    <form method="post">
                                        <?php echo gk_csrf_field(); ?>
                                        <input type="hidden" name="admin_action" value="reject">
                                        <input type="hidden" name="id" value="<?php echo (int) $row['id']; ?>">
                                        <?php foreach ($keep as $key => $value): ?><input type="hidden" name="<?php echo gk_e($key); ?>" value="<?php echo gk_e($value); ?>"><?php endforeach; ?>
                                        <button class="ap-btn ap-btn-line ap-btn-sm" type="submit">Reject</button>
                                    </form>
                                <?php endif; ?>
                                <?php gk_admin_delete('reviews.php', $row['id'], $row['member_name']); ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="ap-meta">
            <span>Showing <?php echo (int) $list['from']; ?>–<?php echo (int) $list['to']; ?> of <?php echo (int) $list['total']; ?></span>
            <?php gk_admin_pager($list['page'], $list['pages']); ?>
        </div>
    <?php endif; ?>
</div>
<?php gk_admin_close(); ?>
