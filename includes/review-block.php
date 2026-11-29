<?php
$reviewMember = gk_current_member();
$reviewMine = $reviewMember ? gk_member_review($product['id'], $reviewMember['id']) : null;
$reviewList = gk_product_reviews($product['id']);
$reviewErrors = gk_errors();
$reviewOld = gk_old_input();
$reviewText = $reviewOld['review'] ?? ($reviewMine['review'] ?? '');
$reviewRating = (int) ($reviewOld['rating'] ?? ($reviewMine['rating'] ?? 0));
$reviewReturn = 'product-details.php?id=' . (int) $product['id'];
$reviewVerified = $reviewMember ? gk_review_is_verified($reviewMember['id'], $product['id']) : false;
?>
<section class="section product-reviews" id="reviews">
    <div class="section-head">
        <div>
            <h2><span class="title-leaf"><?php echo gk_icon('leaf'); ?></span> Reviews</h2>
            <p><?php echo (int) $product['reviews'] > 0 ? gk_e(number_format((float) $product['rating'], 1) . ' from ' . (int) $product['reviews'] . ' approved ' . ((int) $product['reviews'] === 1 ? 'review' : 'reviews')) : 'No approved reviews yet'; ?></p>
        </div>
    </div>
    <div class="review-layout">
        <div class="review-form panel">
            <?php if ($reviewErrors): ?>
                <div class="alert-soft">
                    <?php foreach ($reviewErrors as $error): ?>
                        <p><?php echo gk_e($error); ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <?php if (!$reviewMember): ?>
                <h2>Write a Review</h2>
                <p class="muted">Sign in to rate this product from 1 to 5 stars.</p>
                <a class="btn-solid" href="login.php?return=<?php echo gk_e(rawurlencode($reviewReturn)); ?>">Write a Review</a>
            <?php else: ?>
                <h2><?php echo $reviewMine ? 'Edit Review' : 'Write a Review'; ?></h2>
                <?php if ($reviewMine && $reviewMine['status'] !== 'approved'): ?>
                    <p class="muted"><?php echo $reviewMine['status'] === 'rejected' ? 'This review is not visible in the shop. Saving it sends it for approval again.' : 'Waiting for approval. Shoppers will see it after the nursery approves it.'; ?></p>
                <?php elseif ($reviewVerified): ?>
                    <p class="review-verified">Verified Purchase</p>
                <?php endif; ?>
                <form method="post" action="product-details.php?id=<?php echo (int) $product['id']; ?>">
                    <?php echo gk_csrf_field(); ?>
                    <input type="hidden" name="action" value="save_review">
                    <input type="hidden" name="product_id" value="<?php echo (int) $product['id']; ?>">
                    <fieldset class="rate-pick">
                        <legend>Your rating</legend>
                        <div class="rate-stars">
                            <?php for ($star = 5; $star >= 1; $star--): ?>
                                <input id="rate-<?php echo $star; ?>" type="radio" name="rating" value="<?php echo $star; ?>"<?php echo $reviewRating === $star ? ' checked' : ''; ?> required>
                                <label for="rate-<?php echo $star; ?>"><span class="sr-only"><?php echo $star; ?> star<?php echo $star === 1 ? '' : 's'; ?></span></label>
                            <?php endfor; ?>
                        </div>
                    </fieldset>
                    <div class="form-group">
                        <label for="review-text">Your review</label>
                        <textarea class="form-control" id="review-text" name="review" rows="4" maxlength="1000" required><?php echo gk_e($reviewText); ?></textarea>
                    </div>
                    <button type="submit" class="btn-solid"><?php echo $reviewMine ? 'Save Review' : 'Submit Review'; ?></button>
                </form>
            <?php endif; ?>
        </div>
        <div class="review-list">
            <?php if (!$reviewList): ?>
                <p class="muted">Approved reviews from other customers will appear here.</p>
            <?php endif; ?>
            <?php foreach ($reviewList as $review): ?>
                <article class="review-card">
                    <div class="review-card-top">
                        <strong><?php echo gk_e($review['member_name']); ?></strong>
                        <time datetime="<?php echo gk_e($review['created_at']); ?>"><?php echo gk_e(date('d M Y', strtotime($review['created_at']) ?: time())); ?></time>
                    </div>
                    <p class="rating-row"><?php echo gk_stars($review['rating']); ?><span><?php echo gk_e(number_format($review['rating'], 1)); ?></span></p>
                    <?php if (!empty($review['verified'])): ?>
                        <p class="review-verified">Verified Purchase</p>
                    <?php endif; ?>
                    <p><?php echo gk_e($review['review']); ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
