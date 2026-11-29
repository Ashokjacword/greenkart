<?php

function gk_auth_return($candidate = null)
{
    $pattern = '/^[a-z0-9\-]+\.php(\?[a-zA-Z0-9_\-=&%\.\+]*)?$/';
    if ($candidate !== null) {
        $candidate = trim((string) $candidate);
        if (preg_match($pattern, $candidate) && !preg_match('/^(login|register)\.php$/', $candidate)) {
            $_SESSION['gk_auth_return'] = $candidate;
        }
    }
    $saved = $_SESSION['gk_auth_return'] ?? '';
    return is_string($saved) && preg_match($pattern, $saved) ? $saved : '';
}

function gk_auth_return_go()
{
    $url = gk_auth_return();
    unset($_SESSION['gk_auth_return']);
    gk_safe_redirect($url !== '' ? $url : 'index.php');
}

function gk_current_member()
{
    $user = gk_user();
    if (!is_array($user) || empty($user['email'])) {
        return null;
    }
    $member = gk_find_member_by_email($user['email']);
    if (!$member || ($member['status'] ?? 'active') !== 'active') {
        return null;
    }
    return $member;
}

function gk_review_statuses()
{
    return ['pending', 'approved', 'rejected'];
}

function gk_save_review($member, $productId, $rating, $review)
{
    $pdo = gk_db();
    $productId = (int) $productId;
    $rating = (int) $rating;
    $review = gk_clean_text($review, 1000);
    if (!$pdo || !is_array($member) || empty($member['id'])) {
        return ['ok' => false, 'message' => 'Sign in to review this product.'];
    }
    if (!gk_find_product($productId)) {
        return ['ok' => false, 'message' => 'That product is no longer available.'];
    }
    if ($rating < 1 || $rating > 5) {
        return ['ok' => false, 'message' => 'Choose a rating from 1 to 5 stars.'];
    }
    if (strlen($review) < 2) {
        return ['ok' => false, 'message' => 'Write a short review before submitting.'];
    }
    $memberId = (int) $member['id'];
    $existing = $pdo->prepare('SELECT id FROM product_reviews WHERE product_id = ? AND member_id = ?');
    $existing->execute([$productId, $memberId]);
    $id = (int) $existing->fetchColumn();
    if ($id > 0) {
        $update = $pdo->prepare(
            'UPDATE product_reviews SET rating = ?, review = ?, status = ? WHERE id = ? AND member_id = ?'
        );
        $ok = $update->execute([$rating, $review, 'pending', $id, $memberId]);
        return [
            'ok' => $ok,
            'updated' => true,
            'message' => $ok ? 'Your review was updated and is waiting for approval.' : 'Could not update your review.',
        ];
    }
    $insert = $pdo->prepare(
        'INSERT INTO product_reviews (product_id, member_id, rating, review, status) VALUES (?, ?, ?, ?, ?)'
    );
    try {
        $ok = $insert->execute([$productId, $memberId, $rating, $review, 'pending']);
    } catch (Throwable $e) {
        $ok = false;
    }
    return [
        'ok' => $ok,
        'updated' => false,
        'message' => $ok ? 'Your review was submitted and is waiting for approval.' : 'Could not save your review.',
    ];
}

function gk_member_review($productId, $memberId)
{
    $pdo = gk_db();
    if (!$pdo) {
        return null;
    }
    $stmt = $pdo->prepare(
        'SELECT id, product_id, member_id, rating, review, status, created_at, updated_at
         FROM product_reviews WHERE product_id = ? AND member_id = ?'
    );
    $stmt->execute([(int) $productId, (int) $memberId]);
    $row = $stmt->fetch();
    return $row ? gk_review_row($row) : null;
}

function gk_review_row($row)
{
    return [
        'id' => (int) $row['id'],
        'product_id' => (int) $row['product_id'],
        'member_id' => (int) $row['member_id'],
        'rating' => (int) $row['rating'],
        'review' => (string) $row['review'],
        'status' => (string) $row['status'],
        'created_at' => (string) ($row['created_at'] ?? ''),
        'updated_at' => (string) ($row['updated_at'] ?? ''),
        'member_name' => (string) ($row['member_name'] ?? ''),
        'product_name' => (string) ($row['product_name'] ?? ''),
        'product_image' => (string) ($row['product_image'] ?? ''),
        'verified' => !empty($row['verified']),
    ];
}

function gk_product_reviews($productId, $memberId = 0)
{
    $pdo = gk_db();
    if (!$pdo) {
        return [];
    }
    $stmt = $pdo->prepare(
        'SELECT r.id, r.product_id, r.member_id, r.rating, r.review, r.status, r.created_at, r.updated_at, m.name AS member_name
         FROM product_reviews r
         JOIN members m ON m.id = r.member_id
         WHERE r.product_id = ? AND r.status = ?
         ORDER BY r.created_at DESC, r.id DESC'
    );
    $stmt->execute([(int) $productId, 'approved']);
    $rows = [];
    foreach ($stmt->fetchAll() as $row) {
        $row['verified'] = gk_review_is_verified((int) $row['member_id'], (int) $row['product_id']);
        $rows[] = gk_review_row($row);
    }
    return $rows;
}

function gk_review_is_verified($memberId, $productId)
{
    $pdo = gk_db();
    $memberId = (int) $memberId;
    $productId = (int) $productId;
    if (!$pdo || $memberId < 1 || $productId < 1) {
        return false;
    }
    $product = gk_product_by_id($productId);
    $name = $product['name'] ?? '';
    $stmt = $pdo->prepare(
        'SELECT 1
         FROM orders o
         JOIN order_items oi ON oi.order_id = o.id
         WHERE o.member_id = ?
           AND o.status IN (\'confirmed\', \'packed\', \'shipped\', \'delivered\')
           AND o.payment_status IN (\'paid\', \'not_required\')
           AND (oi.product_id = ? OR (oi.product_id IS NULL AND oi.product_name = ?))
         LIMIT 1'
    );
    $stmt->execute([$memberId, $productId, $name]);
    return (bool) $stmt->fetchColumn();
}

function gk_product_rank_stats()
{
    $stats = ['reviews' => [], 'orders' => []];
    $pdo = gk_db();
    if (!$pdo) {
        return $stats;
    }
    $reviewRows = $pdo->query(
        'SELECT product_id, COUNT(*) AS total, AVG(rating) AS average
         FROM product_reviews WHERE status = \'approved\' GROUP BY product_id'
    )->fetchAll();
    foreach ($reviewRows as $row) {
        $stats['reviews'][(int) $row['product_id']] = [
            'count' => (int) $row['total'],
            'average' => round((float) $row['average'], 1),
        ];
    }
    $names = [];
    foreach (gk_stored_products() as $product) {
        $names[$product['name']][] = (int) $product['id'];
    }
    $orderRows = $pdo->query(
        'SELECT o.id AS order_id, oi.product_id, oi.product_name
         FROM orders o
         JOIN order_items oi ON oi.order_id = o.id
         WHERE o.status IN (\'confirmed\', \'packed\', \'shipped\', \'delivered\')
           AND o.payment_status IN (\'paid\', \'not_required\')'
    )->fetchAll();
    $seen = [];
    foreach ($orderRows as $row) {
        $productId = (int) ($row['product_id'] ?? 0);
        if ($productId < 1) {
            $matches = $names[(string) $row['product_name']] ?? [];
            if (count($matches) !== 1) {
                continue;
            }
            $productId = $matches[0];
        }
        $key = $productId . ':' . (int) $row['order_id'];
        if (isset($seen[$key])) {
            continue;
        }
        $seen[$key] = true;
        $stats['orders'][$productId] = ($stats['orders'][$productId] ?? 0) + 1;
    }
    return $stats;
}

function gk_product_with_stats($product, $stats = null)
{
    if ($stats === null) {
        $stats = gk_product_rank_stats();
    }
    $id = (int) ($product['id'] ?? 0);
    $review = $stats['reviews'][$id] ?? null;
    $product['rating'] = $review ? (float) $review['average'] : 0;
    $product['reviews'] = $review ? (int) $review['count'] : 0;
    $product['order_count'] = (int) ($stats['orders'][$id] ?? 0);
    return $product;
}

function gk_product_rank_score($product)
{
    $average = (float) ($product['rating'] ?? 0);
    $reviews = (int) ($product['reviews'] ?? 0);
    $orders = (int) ($product['order_count'] ?? 0);
    $quality = $reviews > 0 ? ($average * $reviews) / ($reviews + 8) : 0;
    return ($quality * 2) + (log(1 + $orders) * 1.15);
}

function gk_rank_products($products)
{
    usort($products, function ($a, $b) {
        $score = gk_product_rank_score($b) <=> gk_product_rank_score($a);
        if ($score !== 0) {
            return $score;
        }
        $orders = ((int) ($b['order_count'] ?? 0)) <=> ((int) ($a['order_count'] ?? 0));
        if ($orders !== 0) {
            return $orders;
        }
        return ((int) $a['id']) <=> ((int) $b['id']);
    });
    return $products;
}

function gk_ranked_products($limit = 5)
{
    return array_slice(gk_rank_products(gk_products()), 0, max(1, (int) $limit));
}

function gk_popular_products($limit = 5)
{
    $items = [];
    foreach (gk_products() as $product) {
        if ((int) ($product['order_count'] ?? 0) > 0) {
            $items[] = $product;
        }
    }
    usort($items, function ($a, $b) {
        $orders = ((int) $b['order_count']) <=> ((int) $a['order_count']);
        if ($orders !== 0) {
            return $orders;
        }
        $score = gk_product_rank_score($b) <=> gk_product_rank_score($a);
        if ($score !== 0) {
            return $score;
        }
        return ((int) $a['id']) <=> ((int) $b['id']);
    });
    return array_slice($items, 0, max(1, (int) $limit));
}

function gk_review_stats()
{
    $empty = ['total' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0, 'average' => null];
    $pdo = gk_db();
    if (!$pdo) {
        return $empty;
    }
    $row = $pdo->query(
        'SELECT COUNT(*) AS total,
                SUM(status = \'pending\') AS pending,
                SUM(status = \'approved\') AS approved,
                SUM(status = \'rejected\') AS rejected,
                AVG(CASE WHEN status = \'approved\' THEN rating END) AS average
         FROM product_reviews'
    )->fetch();
    if (!$row) {
        return $empty;
    }
    return [
        'total' => (int) $row['total'],
        'pending' => (int) $row['pending'],
        'approved' => (int) $row['approved'],
        'rejected' => (int) $row['rejected'],
        'average' => $row['average'] === null ? null : round((float) $row['average'], 1),
    ];
}

function gk_admin_reviews()
{
    $pdo = gk_db();
    if (!$pdo) {
        return [];
    }
    $rows = $pdo->query(
        'SELECT r.id, r.product_id, r.member_id, r.rating, r.review, r.status, r.created_at, r.updated_at,
                m.name AS member_name, p.name AS product_name, p.image AS product_image
         FROM product_reviews r
         JOIN members m ON m.id = r.member_id
         JOIN products p ON p.id = r.product_id
         ORDER BY r.created_at DESC, r.id DESC'
    )->fetchAll();
    $reviews = [];
    foreach ($rows as $row) {
        $reviews[] = gk_review_row($row);
    }
    return $reviews;
}

function gk_set_review_status($id, $status)
{
    $pdo = gk_db();
    if (!$pdo || !in_array($status, ['approved', 'rejected'], true)) {
        return false;
    }
    $stmt = $pdo->prepare('UPDATE product_reviews SET status = ? WHERE id = ?');
    return $stmt->execute([$status, (int) $id]) && $stmt->rowCount() > 0;
}

function gk_delete_review($id)
{
    $pdo = gk_db();
    if (!$pdo) {
        return false;
    }
    $stmt = $pdo->prepare('DELETE FROM product_reviews WHERE id = ?');
    return $stmt->execute([(int) $id]) && $stmt->rowCount() > 0;
}
