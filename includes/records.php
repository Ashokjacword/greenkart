<?php

function gk_db_stamp($value)
{
    $stamp = strtotime((string) $value);
    return $stamp ? date('c', $stamp) : '';
}

function gk_json_list($value)
{
    $decoded = json_decode((string) $value, true);
    return is_array($decoded) ? array_values($decoded) : [];
}

function gk_content_encode($value)
{
    if (is_array($value)) {
        return json_encode($value, JSON_UNESCAPED_UNICODE);
    }
    return (string) $value;
}

function gk_content_decode($key, $value)
{
    if ($key === 'trust' || $key === 'features') {
        $decoded = json_decode((string) $value, true);
        return is_array($decoded) ? $decoded : [];
    }
    if ($key === 'delivery_per_km') {
        $parsed = function_exists('gk_delivery_parse_rate') ? gk_delivery_parse_rate($value) : null;
        return $parsed === null ? '5.00' : $parsed;
    }
    if (in_array($key, ['free_delivery', 'delivery_fee', 'delivery_min_charge', 'delivery_max_charge', 'delivery_distance_enabled', 'upi_gpay', 'upi_phonepe', 'upi_paytm', 'upi_other', 'upi_qr'], true)) {
        return (int) $value;
    }
    return (string) $value;
}

function gk_product_row($row)
{
    return gk_normalize_product([
        'id' => (int) $row['id'],
        'sku' => $row['sku'],
        'name' => $row['name'],
        'group' => $row['product_group'],
        'category' => $row['category_slug'],
        'price' => $row['price'],
        'rating' => $row['rating'],
        'reviews' => $row['reviews'],
        'image' => $row['image'],
        'bestseller' => (int) $row['bestseller'] === 1,
        'tags' => gk_json_list($row['tags_json']),
        'filters' => gk_json_list($row['filters_json']),
        'sizes' => gk_json_list($row['sizes_json']),
        'light' => $row['light'],
        'description' => $row['description'],
        'status' => $row['status'],
    ]);
}

function gk_category_row($row)
{
    return gk_normalize_category($row);
}

function gk_import_catalog_once()
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    $pdo = gk_db();
    if (!$pdo || !function_exists('gk_product_catalog') || !function_exists('gk_category_catalog')) {
        return;
    }
    $flag = $pdo->prepare('SELECT meta_value FROM app_meta WHERE meta_key = ?');
    $flag->execute(['catalog_imported']);
    if ($flag->fetchColumn() === '1') {
        return;
    }
    $pdo->beginTransaction();
    try {
        $categoryCount = (int) $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();
        if ($categoryCount === 0) {
            $insert = $pdo->prepare(
                'INSERT INTO categories (slug, name, blurb, image, status, sort_order) VALUES (?, ?, ?, ?, ?, ?)'
            );
            $sort = 0;
            foreach (gk_category_catalog() as $category) {
                $category = gk_normalize_category($category);
                $insert->execute([
                    $category['slug'],
                    $category['name'],
                    $category['blurb'],
                    $category['image'],
                    'active',
                    $sort,
                ]);
                $sort++;
            }
        }
        $productCount = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
        if ($productCount === 0) {
            $insert = $pdo->prepare(
                'INSERT INTO products
                    (id, sku, name, product_group, category_slug, price, rating, reviews, image, bestseller, tags_json, filters_json, sizes_json, light, description, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            foreach (gk_product_catalog() as $product) {
                $product = gk_normalize_product($product);
                $insert->execute([
                    (int) $product['id'],
                    $product['sku'],
                    $product['name'],
                    $product['group'],
                    $product['category'],
                    $product['price'],
                    $product['rating'],
                    $product['reviews'],
                    $product['image'],
                    $product['bestseller'] ? 1 : 0,
                    json_encode($product['tags'], JSON_UNESCAPED_UNICODE),
                    json_encode($product['filters'], JSON_UNESCAPED_UNICODE),
                    json_encode($product['sizes'], JSON_UNESCAPED_UNICODE),
                    $product['light'],
                    $product['description'],
                    $product['status'],
                ]);
            }
        }
        $mark = $pdo->prepare(
            'INSERT INTO app_meta (meta_key, meta_value) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE meta_value = VALUES(meta_value)'
        );
        $mark->execute(['catalog_imported', '1']);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
    }
}

function gk_site_content()
{
    $content = gk_content_defaults();
    $pdo = gk_db();
    if (!$pdo) {
        return $content;
    }
    $rows = $pdo->query('SELECT content_key, content_value FROM site_content')->fetchAll();
    foreach ($rows as $row) {
        $key = (string) $row['content_key'];
        if (!array_key_exists($key, $content) && $key !== 'trust' && $key !== 'features') {
            continue;
        }
        $content[$key] = gk_content_decode($key, $row['content_value']);
    }
    return $content;
}

function gk_save_content($changes)
{
    $pdo = gk_db();
    if (!$pdo) {
        return false;
    }
    $current = gk_site_content();
    foreach ($changes as $key => $value) {
        $current[$key] = $value;
    }
    $stmt = $pdo->prepare(
        'INSERT INTO site_content (content_key, content_value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE content_value = VALUES(content_value)'
    );
    foreach ($current as $key => $value) {
        $stmt->execute([(string) $key, gk_content_encode($value)]);
    }
    return true;
}

function gk_stored_products()
{
    $pdo = gk_db();
    if (!$pdo) {
        $products = [];
        foreach (function_exists('gk_product_catalog') ? gk_product_catalog() : [] as $row) {
            $products[] = gk_normalize_product($row);
        }
        return $products;
    }
    gk_import_catalog_once();
    $products = [];
    foreach ($pdo->query('SELECT * FROM products ORDER BY id ASC')->fetchAll() as $row) {
        $products[] = gk_product_row($row);
    }
    return $products;
}

function gk_product_by_id($id)
{
    $id = (int) $id;
    $pdo = gk_db();
    if (!$pdo) {
        foreach (gk_stored_products() as $product) {
            if ((int) $product['id'] === $id) {
                return $product;
            }
        }
        return null;
    }
    gk_import_catalog_once();
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ? gk_product_row($row) : null;
}

function gk_next_product_id()
{
    $pdo = gk_db();
    if (!$pdo) {
        return 1;
    }
    gk_import_catalog_once();
    return ((int) $pdo->query('SELECT COALESCE(MAX(id), 0) FROM products')->fetchColumn()) + 1;
}

function gk_upsert_product($product)
{
    $product = gk_normalize_product($product);
    $pdo = gk_db();
    if (!$pdo) {
        return false;
    }
    gk_import_catalog_once();
    $values = [
        $product['sku'],
        $product['name'],
        $product['group'],
        $product['category'],
        $product['price'],
        $product['rating'],
        $product['reviews'],
        $product['image'],
        $product['bestseller'] ? 1 : 0,
        json_encode($product['tags'], JSON_UNESCAPED_UNICODE),
        json_encode($product['filters'], JSON_UNESCAPED_UNICODE),
        json_encode($product['sizes'], JSON_UNESCAPED_UNICODE),
        $product['light'],
        $product['description'],
        $product['status'],
    ];
    $existing = (int) $product['id'] > 0 ? gk_product_by_id($product['id']) : null;
    if ($existing) {
        $values[] = (int) $product['id'];
        $stmt = $pdo->prepare(
            'UPDATE products SET sku = ?, name = ?, product_group = ?, category_slug = ?, price = ?, rating = ?, reviews = ?, image = ?, bestseller = ?, tags_json = ?, filters_json = ?, sizes_json = ?, light = ?, description = ?, status = ? WHERE id = ?'
        );
        return $stmt->execute($values);
    }
    if ((int) $product['id'] > 0) {
        array_unshift($values, (int) $product['id']);
        $stmt = $pdo->prepare(
            'INSERT INTO products (id, sku, name, product_group, category_slug, price, rating, reviews, image, bestseller, tags_json, filters_json, sizes_json, light, description, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        return $stmt->execute($values);
    }
    $stmt = $pdo->prepare(
        'INSERT INTO products (sku, name, product_group, category_slug, price, rating, reviews, image, bestseller, tags_json, filters_json, sizes_json, light, description, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    return $stmt->execute($values);
}

function gk_delete_product($id)
{
    $pdo = gk_db();
    if (!$pdo) {
        return false;
    }
    $stmt = $pdo->prepare('DELETE FROM products WHERE id = ?');
    $stmt->execute([(int) $id]);
    return $stmt->rowCount() > 0;
}

function gk_stored_categories()
{
    $pdo = gk_db();
    if (!$pdo) {
        $categories = [];
        foreach (function_exists('gk_category_catalog') ? gk_category_catalog() : [] as $row) {
            $categories[] = gk_normalize_category($row);
        }
        return $categories;
    }
    gk_import_catalog_once();
    $categories = [];
    foreach ($pdo->query('SELECT * FROM categories ORDER BY sort_order ASC, id ASC')->fetchAll() as $row) {
        $categories[] = gk_category_row($row);
    }
    return $categories;
}

function gk_category_by_slug($slug)
{
    foreach (gk_stored_categories() as $category) {
        if ($category['slug'] === $slug) {
            return $category;
        }
    }
    return null;
}

function gk_upsert_category($category, $previousSlug = '')
{
    $category = gk_normalize_category($category);
    $pdo = gk_db();
    if (!$pdo || $category['slug'] === '' || $category['name'] === '') {
        return false;
    }
    gk_import_catalog_once();
    $lookup = $previousSlug !== '' ? $previousSlug : $category['slug'];
    $existing = gk_category_by_slug($lookup);
    if ($existing) {
        $stmt = $pdo->prepare(
            'UPDATE categories SET slug = ?, name = ?, blurb = ?, image = ?, status = ? WHERE slug = ?'
        );
        return $stmt->execute([
            $category['slug'],
            $category['name'],
            $category['blurb'],
            $category['image'],
            $category['status'],
            $existing['slug'],
        ]);
    }
    $sort = ((int) $pdo->query('SELECT COALESCE(MAX(sort_order), 0) FROM categories')->fetchColumn()) + 1;
    $stmt = $pdo->prepare(
        'INSERT INTO categories (slug, name, blurb, image, status, sort_order) VALUES (?, ?, ?, ?, ?, ?)'
    );
    return $stmt->execute([
        $category['slug'],
        $category['name'],
        $category['blurb'],
        $category['image'],
        $category['status'],
        $sort,
    ]);
}

function gk_category_product_count($slug)
{
    $pdo = gk_db();
    if (!$pdo) {
        return 0;
    }
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM products WHERE category_slug = ?');
    $stmt->execute([(string) $slug]);
    return (int) $stmt->fetchColumn();
}

function gk_delete_category($slug)
{
    $pdo = gk_db();
    if (!$pdo) {
        return false;
    }
    if (gk_category_product_count($slug) > 0) {
        return false;
    }
    try {
        $stmt = $pdo->prepare('DELETE FROM categories WHERE slug = ?');
        $stmt->execute([(string) $slug]);
        return $stmt->rowCount() > 0;
    } catch (Throwable $e) {
        return false;
    }
}

function gk_order_items_for($orderIds)
{
    $grouped = [];
    $pdo = gk_db();
    if (!$pdo || !$orderIds) {
        return $grouped;
    }
    $marks = implode(',', array_fill(0, count($orderIds), '?'));
    $stmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id IN (' . $marks . ') ORDER BY id ASC');
    $stmt->execute(array_values($orderIds));
    foreach ($stmt->fetchAll() as $item) {
        $grouped[(int) $item['order_id']][] = [
            'product_id' => isset($item['product_id']) && $item['product_id'] !== null ? (int) $item['product_id'] : null,
            'name' => $item['product_name'],
            'image' => $item['image'],
            'size' => $item['size_label'],
            'qty' => (int) $item['qty'],
            'price' => (float) $item['price'],
            'line' => (float) $item['line_total'],
        ];
    }
    return $grouped;
}

function gk_order_from_row($row, $items)
{
    return [
        'id' => $row['order_code'],
        'db_id' => (int) ($row['id'] ?? 0),
        'member_id' => isset($row['member_id']) && $row['member_id'] !== null ? (int) $row['member_id'] : null,
        'status' => $row['status'],
        'name' => $row['customer_name'],
        'phone' => $row['phone'],
        'address' => $row['address'],
        'city' => $row['city'],
        'pincode' => $row['pincode'],
        'payment' => $row['payment'],
        'payment_status' => $row['payment_status'] ?? 'not_required',
        'payment_utr' => $row['payment_utr'] ?? '',
        'payment_app' => $row['payment_app'] ?? '',
        'customer_email' => $row['customer_email'],
        'items' => $items,
        'totals' => [
            'subtotal' => (float) $row['subtotal'],
            'delivery' => (float) $row['delivery_fee'],
            'total' => (float) $row['total'],
        ],
        'customer_latitude' => ($row['customer_latitude'] ?? null) !== null && $row['customer_latitude'] !== '' ? (string) $row['customer_latitude'] : null,
        'customer_longitude' => ($row['customer_longitude'] ?? null) !== null && $row['customer_longitude'] !== '' ? (string) $row['customer_longitude'] : null,
        'shop_id' => isset($row['delivery_shop_id']) && $row['delivery_shop_id'] !== null ? (int) $row['delivery_shop_id'] : null,
        'shop_name' => (string) ($row['delivery_shop_name'] ?? ''),
        'shop_address' => (string) ($row['delivery_shop_address'] ?? ''),
        'shop_latitude' => ($row['delivery_shop_latitude'] ?? null) !== null && $row['delivery_shop_latitude'] !== '' ? (string) $row['delivery_shop_latitude'] : null,
        'shop_longitude' => ($row['delivery_shop_longitude'] ?? null) !== null && $row['delivery_shop_longitude'] !== '' ? (string) $row['delivery_shop_longitude'] : null,
        'distance_km' => ($row['delivery_distance_km'] ?? null) !== null && $row['delivery_distance_km'] !== '' ? (float) $row['delivery_distance_km'] : null,
        'billable_km' => ($row['delivery_billable_km'] ?? null) !== null && $row['delivery_billable_km'] !== '' ? (int) $row['delivery_billable_km'] : null,
        'delivery_rate' => ($row['delivery_rate'] ?? null) !== null && $row['delivery_rate'] !== '' ? (float) $row['delivery_rate'] : null,
        'delivery_label' => $row['delivery_label'],
        'placed_on' => $row['placed_on'],
        'created_at' => gk_db_stamp($row['created_at']),
        'note' => $row['note'],
    ];
}

function gk_orders()
{
    $pdo = gk_db();
    if (!$pdo) {
        return [];
    }
    $rows = $pdo->query('SELECT * FROM orders ORDER BY created_at DESC, id DESC')->fetchAll();
    if (!$rows) {
        return [];
    }
    $items = gk_order_items_for(array_column($rows, 'id'));
    $orders = [];
    foreach ($rows as $row) {
        $orders[] = gk_order_from_row($row, $items[(int) $row['id']] ?? []);
    }
    return $orders;
}

function gk_find_order($id)
{
    $pdo = gk_db();
    if (!$pdo) {
        return null;
    }
    $stmt = $pdo->prepare('SELECT * FROM orders WHERE order_code = ?');
    $stmt->execute([(string) $id]);
    $row = $stmt->fetch();
    if (!$row) {
        return null;
    }
    $items = gk_order_items_for([(int) $row['id']]);
    return gk_order_from_row($row, $items[(int) $row['id']] ?? []);
}

function gk_save_order($order)
{
    $pdo = gk_db();
    if (!$pdo) {
        return false;
    }
    $code = gk_clean_text($order['id'] ?? '', 32);
    $name = gk_clean_text($order['name'] ?? '', 80);
    $phone = gk_clean_text($order['phone'] ?? '', 20);
    if ($code === '' || strlen($name) < 2 || $phone === '') {
        return false;
    }
    $status = (string) ($order['status'] ?? 'pending');
    if (!in_array($status, gk_order_statuses(), true)) {
        $status = 'pending';
    }
    $payment = (string) ($order['payment'] ?? 'upi');
    if (!in_array($payment, ['upi', 'card', 'cod'], true)) {
        $payment = 'upi';
    }
    $paymentStatus = (string) ($order['payment_status'] ?? ($payment === 'upi' ? 'pending' : 'not_required'));
    if (!in_array($paymentStatus, gk_payment_statuses(), true)) {
        $paymentStatus = $payment === 'upi' ? 'pending' : 'not_required';
    }
    $email = gk_clean_email($order['customer_email'] ?? '');
    $memberId = null;
    if ($email !== '') {
        $member = gk_find_member_by_email($email);
        if ($member) {
            $memberId = (int) $member['id'];
        }
    }
    $totals = is_array($order['totals'] ?? null) ? $order['totals'] : [];
    $subtotal = round((float) ($totals['subtotal'] ?? 0), 2);
    $deliveryFee = round((float) ($totals['delivery'] ?? 0), 2);
    $total = round((float) ($totals['total'] ?? 0), 2);
    if (abs(($subtotal + $deliveryFee) - $total) > 0.001) {
        return false;
    }
    $delivery = is_array($order['delivery'] ?? null) ? $order['delivery'] : [];
    [$customerLat, $customerLng] = gk_member_coordinates($delivery['customer_latitude'] ?? null, $delivery['customer_longitude'] ?? null);
    [$shopLat, $shopLng] = gk_member_coordinates($delivery['shop_latitude'] ?? null, $delivery['shop_longitude'] ?? null);
    $shopId = (int) ($delivery['shop_id'] ?? 0);
    $distance = isset($delivery['distance_km']) && $delivery['distance_km'] !== null && $delivery['distance_km'] !== ''
        ? number_format(round((float) $delivery['distance_km'], 3), 3, '.', '')
        : null;
    $billable = isset($delivery['billable_km']) && $delivery['billable_km'] !== null && $delivery['billable_km'] !== ''
        ? (int) $delivery['billable_km']
        : null;
    $rate = isset($delivery['rate']) && $delivery['rate'] !== null && $delivery['rate'] !== ''
        ? number_format((float) $delivery['rate'], 2, '.', '')
        : null;
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare(
            'INSERT INTO orders
                (order_code, member_id, customer_name, customer_email, phone, address, city, pincode, payment, payment_status, status, note, subtotal, delivery_fee, total, delivery_label, placed_on, customer_latitude, customer_longitude, delivery_shop_id, delivery_shop_name, delivery_shop_address, delivery_shop_latitude, delivery_shop_longitude, delivery_distance_km, delivery_billable_km, delivery_rate)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $code,
            $memberId,
            $name,
            $email,
            $phone,
            gk_clean_text($order['address'] ?? '', 255),
            gk_clean_text($order['city'] ?? '', 80),
            gk_clean_text($order['pincode'] ?? '', 12),
            $payment,
            $paymentStatus,
            $status,
            gk_clean_text($order['note'] ?? '', 400),
            number_format($subtotal, 2, '.', ''),
            number_format($deliveryFee, 2, '.', ''),
            number_format($total, 2, '.', ''),
            gk_clean_text($order['delivery_label'] ?? '', 80),
            gk_clean_text($order['placed_on'] ?? '', 40),
            $customerLat,
            $customerLng,
            $shopId > 0 ? $shopId : null,
            gk_clean_text($delivery['shop_name'] ?? '', 255),
            gk_clean_text($delivery['shop_address'] ?? '', 500),
            $shopLat,
            $shopLng,
            $distance,
            $billable,
            $rate,
        ]);
        $orderId = (int) $pdo->lastInsertId();
        $itemStmt = $pdo->prepare(
            'INSERT INTO order_items (order_id, product_id, product_name, image, size_label, qty, price, line_total) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        foreach ((array) ($order['items'] ?? []) as $item) {
            $itemName = gk_clean_text($item['name'] ?? '', 120);
            if ($itemName === '') {
                continue;
            }
            $qty = max(1, (int) ($item['qty'] ?? 1));
            $price = (float) ($item['price'] ?? 0);
            $productId = (int) ($item['id'] ?? 0);
            $itemStmt->execute([
                $orderId,
                $productId > 0 ? $productId : null,
                $itemName,
                gk_safe_image($item['image'] ?? ''),
                gk_clean_text($item['size'] ?? '', 40),
                $qty,
                $price,
                (float) ($item['line'] ?? ($qty * $price)),
            ]);
        }
        $pdo->commit();
        return true;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return false;
    }
}

function gk_update_order($id, $changes)
{
    $pdo = gk_db();
    if (!$pdo) {
        return false;
    }
    $sets = [];
    $params = [];
    if (isset($changes['status'])) {
        if (!in_array($changes['status'], gk_order_statuses(), true)) {
            return false;
        }
        $sets[] = 'status = ?';
        $params[] = $changes['status'];
    }
    if (array_key_exists('note', $changes)) {
        $sets[] = 'note = ?';
        $params[] = gk_clean_text($changes['note'], 400);
    }
    if (!$sets) {
        return false;
    }
    $params[] = (string) $id;
    $stmt = $pdo->prepare('UPDATE orders SET ' . implode(', ', $sets) . ' WHERE order_code = ?');
    return $stmt->execute($params);
}

function gk_payment_statuses()
{
    return ['not_required', 'pending', 'submitted', 'paid', 'rejected'];
}

function gk_submit_upi_reference($id, $utr, $app)
{
    $pdo = gk_db();
    if (!$pdo) {
        return false;
    }
    $utr = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $utr));
    if (strlen($utr) < 6 || strlen($utr) > 35) {
        return false;
    }
    $app = in_array($app, ['gpay', 'phonepe', 'paytm', 'other', 'qr'], true) ? $app : 'other';
    $stmt = $pdo->prepare(
        "UPDATE orders
         SET payment_status = 'submitted', payment_utr = ?, payment_app = ?
         WHERE order_code = ? AND payment = 'upi' AND payment_status IN ('pending', 'submitted', 'rejected')"
    );
    $stmt->execute([$utr, $app, (string) $id]);
    $fresh = gk_find_order($id);
    return is_array($fresh)
        && ($fresh['payment_status'] ?? '') === 'submitted'
        && strtoupper((string) ($fresh['payment_utr'] ?? '')) === $utr;
}

function gk_set_payment_status($id, $status)
{
    $pdo = gk_db();
    if (!$pdo || !in_array($status, ['pending', 'submitted', 'paid', 'rejected'], true)) {
        return false;
    }
    $stmt = $pdo->prepare(
        "UPDATE orders SET payment_status = ? WHERE order_code = ? AND payment = 'upi'"
    );
    $ok = $stmt->execute([$status, (string) $id]);
    $order = gk_find_order($id);
    return $ok && is_array($order) && ($order['payment'] ?? '') === 'upi' && ($order['payment_status'] ?? '') === $status;
}

function gk_delete_order($id)
{
    $pdo = gk_db();
    if (!$pdo) {
        return false;
    }
    $stmt = $pdo->prepare('DELETE FROM orders WHERE order_code = ?');
    $stmt->execute([(string) $id]);
    return $stmt->rowCount() > 0;
}

function gk_enquiry_from_row($row)
{
    return [
        'id' => $row['enquiry_code'],
        'name' => $row['name'],
        'email' => $row['email'],
        'message' => $row['message'],
        'status' => $row['status'],
        'note' => $row['note'],
        'created_at' => gk_db_stamp($row['created_at']),
    ];
}

function gk_enquiries()
{
    $pdo = gk_db();
    if (!$pdo) {
        return [];
    }
    $rows = [];
    foreach ($pdo->query('SELECT * FROM enquiries ORDER BY created_at DESC, id DESC')->fetchAll() as $row) {
        $rows[] = gk_enquiry_from_row($row);
    }
    return $rows;
}

function gk_find_enquiry($id)
{
    $pdo = gk_db();
    if (!$pdo) {
        return null;
    }
    $stmt = $pdo->prepare('SELECT * FROM enquiries WHERE enquiry_code = ?');
    $stmt->execute([(string) $id]);
    $row = $stmt->fetch();
    return $row ? gk_enquiry_from_row($row) : null;
}

function gk_save_enquiry($data)
{
    $pdo = gk_db();
    if (!$pdo) {
        return null;
    }
    $name = gk_clean_text($data['name'] ?? '', 80);
    $email = gk_clean_email($data['email'] ?? '');
    $message = gk_clean_text($data['message'] ?? '', 2000);
    if (strlen($name) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($message) < 10) {
        return null;
    }
    $code = 'ENQ' . date('ymd') . random_int(1000, 9999);
    $stmt = $pdo->prepare(
        'INSERT INTO enquiries (enquiry_code, name, email, message, status, note) VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$code, $name, $email, $message, 'new', '']);
    return gk_find_enquiry($code);
}

function gk_update_enquiry($id, $changes)
{
    $pdo = gk_db();
    if (!$pdo) {
        return false;
    }
    $sets = [];
    $params = [];
    if (isset($changes['status'])) {
        if (!in_array($changes['status'], gk_enquiry_statuses(), true)) {
            return false;
        }
        $sets[] = 'status = ?';
        $params[] = $changes['status'];
    }
    if (array_key_exists('note', $changes)) {
        $sets[] = 'note = ?';
        $params[] = gk_clean_text($changes['note'], 400);
    }
    if (!$sets) {
        return false;
    }
    $params[] = (string) $id;
    $stmt = $pdo->prepare('UPDATE enquiries SET ' . implode(', ', $sets) . ' WHERE enquiry_code = ?');
    return $stmt->execute($params);
}

function gk_delete_enquiry($id)
{
    $pdo = gk_db();
    if (!$pdo) {
        return false;
    }
    $stmt = $pdo->prepare('DELETE FROM enquiries WHERE enquiry_code = ?');
    $stmt->execute([(string) $id]);
    return $stmt->rowCount() > 0;
}

function gk_client_ip()
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '';
}

function gk_member_coordinates($latitude, $longitude)
{
    $lat = gk_member_coordinate($latitude, -90, 90);
    $lng = gk_member_coordinate($longitude, -180, 180);
    if ($lat === null || $lng === null) {
        return [null, null];
    }
    return [$lat, $lng];
}

function gk_member_coordinate($value, $min, $max)
{
    if ($value === null) {
        return null;
    }
    $value = trim((string) $value);
    if ($value === '' || !preg_match('/^-?\d+(\.\d+)?$/', $value)) {
        return null;
    }
    $number = (float) $value;
    if ($number < $min || $number > $max) {
        return null;
    }
    return number_format($number, 8, '.', '');
}

function gk_member_map_url($member)
{
    [$lat, $lng] = gk_member_coordinates($member['latitude'] ?? null, $member['longitude'] ?? null);
    if ($lat === null || $lng === null) {
        return '';
    }
    return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($lat . ',' . $lng);
}

function gk_member_from_row($row)
{
    [$lat, $lng] = gk_member_coordinates($row['latitude'] ?? null, $row['longitude'] ?? null);
    $phone = trim((string) ($row['phone'] ?? ($row['mobile'] ?? '')));
    return [
        'id' => (int) $row['id'],
        'name' => $row['name'],
        'email' => $row['email'],
        'phone' => $phone,
        'whatsapp_opt_in' => isset($row['whatsapp_opt_in']) ? (int) $row['whatsapp_opt_in'] === 1 : true,
        'password' => $row['password_hash'],
        'status' => $row['status'],
        'ip_address' => filter_var((string) ($row['ip_address'] ?? ''), FILTER_VALIDATE_IP) ? (string) $row['ip_address'] : '',
        'latitude' => $lat,
        'longitude' => $lng,
        'created_at' => gk_db_stamp($row['created_at']),
    ];
}

function gk_members()
{
    $pdo = gk_db();
    if (!$pdo) {
        return [];
    }
    $rows = [];
    foreach ($pdo->query('SELECT * FROM members ORDER BY created_at DESC, id DESC')->fetchAll() as $row) {
        $rows[] = gk_member_from_row($row);
    }
    return $rows;
}

function gk_find_member($id)
{
    $pdo = gk_db();
    if (!$pdo) {
        return null;
    }
    $stmt = $pdo->prepare('SELECT * FROM members WHERE id = ?');
    $stmt->execute([(int) $id]);
    $row = $stmt->fetch();
    return $row ? gk_member_from_row($row) : null;
}

function gk_find_member_by_email($email)
{
    $pdo = gk_db();
    if (!$pdo) {
        return null;
    }
    $stmt = $pdo->prepare('SELECT * FROM members WHERE email = ?');
    $stmt->execute([gk_clean_email($email)]);
    $row = $stmt->fetch();
    return $row ? gk_member_from_row($row) : null;
}

function gk_normalize_member_phone($phone)
{
    $digits = preg_replace('/\D+/', '', (string) $phone);
    if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
        $digits = substr($digits, 2);
    }
    if (strlen($digits) === 11 && str_starts_with($digits, '0')) {
        $digits = substr($digits, 1);
    }
    if (!preg_match('/^[6-9]\d{9}$/', $digits)) {
        return '';
    }
    return $digits;
}

function gk_register_member($name, $email, $password, $location = [])
{
    $pdo = gk_db();
    if (!$pdo) {
        return null;
    }
    $name = gk_clean_text($name, 80);
    $email = gk_clean_email($email);
    if (strlen($name) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen((string) $password) < 6) {
        return null;
    }
    if (gk_find_member_by_email($email)) {
        return null;
    }
    $location = is_array($location) ? $location : [];
    $phone = gk_normalize_member_phone($location['phone'] ?? '');
    $optIn = !isset($location['whatsapp_opt_in']) || !empty($location['whatsapp_opt_in']) ? 1 : 0;
    [$latitude, $longitude] = gk_member_coordinates($location['latitude'] ?? null, $location['longitude'] ?? null);
    $ip = gk_client_ip();
    $stmt = $pdo->prepare(
        'INSERT INTO members (name, email, password_hash, phone, whatsapp_opt_in, status, ip_address, latitude, longitude)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $name,
        $email,
        password_hash($password, PASSWORD_DEFAULT),
        $phone,
        $optIn,
        'active',
        $ip === '' ? null : $ip,
        $latitude,
        $longitude,
    ]);
    return gk_find_member((int) $pdo->lastInsertId());
}

function gk_update_member($id, $changes)
{
    $pdo = gk_db();
    if (!$pdo) {
        return false;
    }
    unset($changes['ip_address'], $changes['latitude'], $changes['longitude'], $changes['ip']);
    $sets = [];
    $params = [];
    if (isset($changes['name'])) {
        $name = gk_clean_text($changes['name'], 80);
        if (strlen($name) < 2) {
            return false;
        }
        $sets[] = 'name = ?';
        $params[] = $name;
    }
    if (array_key_exists('phone', $changes)) {
        $phone = gk_normalize_member_phone($changes['phone']);
        if ($phone === '' && trim((string) $changes['phone']) !== '') {
            return false;
        }
        $sets[] = 'phone = ?';
        $params[] = $phone;
    }
    if (array_key_exists('whatsapp_opt_in', $changes)) {
        $sets[] = 'whatsapp_opt_in = ?';
        $params[] = !empty($changes['whatsapp_opt_in']) ? 1 : 0;
    }
    if (isset($changes['status'])) {
        $status = $changes['status'] === 'blocked' ? 'blocked' : 'active';
        $sets[] = 'status = ?';
        $params[] = $status;
    }
    if (!empty($changes['password'])) {
        $sets[] = 'password_hash = ?';
        $params[] = (string) $changes['password'];
    }
    if (!$sets) {
        return false;
    }
    $params[] = (int) $id;
    $stmt = $pdo->prepare('UPDATE members SET ' . implode(', ', $sets) . ' WHERE id = ?');
    return $stmt->execute($params);
}

function gk_delete_member($id)
{
    $pdo = gk_db();
    if (!$pdo) {
        return false;
    }
    $stmt = $pdo->prepare('DELETE FROM members WHERE id = ?');
    $stmt->execute([(int) $id]);
    return $stmt->rowCount() > 0;
}

function gk_admin_account()
{
    $pdo = gk_db();
    if (!$pdo) {
        return [
            'name' => 'Nursery Admin',
            'email' => 'admin@greenkart.example',
            'password' => '',
            'write_failed' => true,
        ];
    }
    $count = (int) $pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn();
    if ($count === 0) {
        $stmt = $pdo->prepare('INSERT INTO admins (name, email, password_hash) VALUES (?, ?, ?)');
        $stmt->execute([
            'Nursery Admin',
            'admin@greenkart.example',
            password_hash('GreenKart@123', PASSWORD_DEFAULT),
        ]);
    }
    $row = $pdo->query('SELECT * FROM admins ORDER BY id ASC LIMIT 1')->fetch();
    if (!$row) {
        return ['name' => '', 'email' => '', 'password' => '', 'write_failed' => true];
    }
    return [
        'id' => (int) $row['id'],
        'name' => $row['name'],
        'email' => $row['email'],
        'password' => $row['password_hash'],
        'updated_at' => gk_db_stamp($row['updated_at']),
    ];
}

function gk_save_admin_account($account)
{
    $pdo = gk_db();
    if (!$pdo) {
        return false;
    }
    $current = gk_admin_account();
    if (!empty($current['write_failed'])) {
        return false;
    }
    $name = gk_clean_text($account['name'] ?? $current['name'], 80);
    $email = gk_clean_email($account['email'] ?? $current['email']);
    $password = (string) ($account['password'] ?? $current['password']);
    if (strlen($name) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        return false;
    }
    $stmt = $pdo->prepare('UPDATE admins SET name = ?, email = ?, password_hash = ? WHERE id = ?');
    return $stmt->execute([$name, $email, $password, (int) $current['id']]);
}

function gk_admin_logs()
{
    $pdo = gk_db();
    if (!$pdo) {
        return [];
    }
    $rows = [];
    foreach ($pdo->query('SELECT * FROM admin_activity ORDER BY created_at DESC, id DESC LIMIT 40')->fetchAll() as $row) {
        $rows[] = [
            'text' => $row['event_text'],
            'type' => $row['event_type'],
            'created_at' => gk_db_stamp($row['created_at']),
        ];
    }
    return $rows;
}

function gk_log_admin($text)
{
    $pdo = gk_db();
    if (!$pdo) {
        return false;
    }
    $text = gk_clean_text($text, 180);
    if ($text === '') {
        return false;
    }
    $stmt = $pdo->prepare('INSERT INTO admin_activity (event_text, event_type) VALUES (?, ?)');
    return $stmt->execute([$text, 'admin']);
}

function gk_recent_activity($limit = 8)
{
    $events = [];
    foreach (gk_orders() as $order) {
        $events[] = [
            'created_at' => $order['created_at'] ?? '',
            'type' => 'order',
            'text' => 'Order ' . ($order['id'] ?? '') . ' from ' . ($order['name'] ?? 'a customer'),
        ];
    }
    foreach (gk_enquiries() as $row) {
        $events[] = [
            'created_at' => $row['created_at'] ?? '',
            'type' => 'enquiry',
            'text' => 'Enquiry from ' . ($row['name'] ?? 'a visitor'),
        ];
    }
    foreach (gk_members() as $row) {
        $events[] = [
            'created_at' => $row['created_at'] ?? '',
            'type' => 'member',
            'text' => ($row['name'] ?? 'A member') . ' registered',
        ];
    }
    foreach (gk_admin_logs() as $row) {
        $events[] = $row;
    }
    usort($events, 'gk_sort_newest');
    return array_slice($events, 0, $limit);
}

function gk_sort_newest($a, $b)
{
    return strcmp($b['created_at'] ?? '', $a['created_at'] ?? '');
}

function gk_sales_by_month($count = 6)
{
    $buckets = [];
    for ($i = $count - 1; $i >= 0; $i--) {
        $stamp = strtotime(date('Y-m-01') . ' -' . $i . ' months');
        $key = date('Y-m', $stamp);
        $buckets[$key] = [
            'label' => date('M', $stamp),
            'total' => 0,
            'orders' => 0,
        ];
    }
    foreach (gk_orders() as $order) {
        if (($order['status'] ?? '') === 'cancelled') {
            continue;
        }
        $key = date('Y-m', strtotime($order['created_at'] ?? 'now'));
        if (!isset($buckets[$key])) {
            continue;
        }
        $buckets[$key]['total'] += (float) ($order['totals']['total'] ?? 0);
        $buckets[$key]['orders']++;
    }
    return array_values($buckets);
}

function gk_status_counts($rows)
{
    $counts = [];
    foreach ($rows as $row) {
        $status = (string) ($row['status'] ?? 'unknown');
        if (!isset($counts[$status])) {
            $counts[$status] = 0;
        }
        $counts[$status]++;
    }
    return $counts;
}

function gk_top_products($limit = 5)
{
    $totals = [];
    foreach (gk_orders() as $order) {
        if (($order['status'] ?? '') === 'cancelled') {
            continue;
        }
        foreach ((array) ($order['items'] ?? []) as $item) {
            $name = (string) ($item['name'] ?? '');
            if ($name === '') {
                continue;
            }
            if (!isset($totals[$name])) {
                $totals[$name] = [
                    'name' => $name,
                    'image' => (string) ($item['image'] ?? ''),
                    'qty' => 0,
                    'revenue' => 0,
                ];
            }
            $totals[$name]['qty'] += (int) ($item['qty'] ?? 0);
            $totals[$name]['revenue'] += (float) ($item['line'] ?? 0);
        }
    }
    $rows = array_values($totals);
    usort($rows, function ($a, $b) {
        return $b['revenue'] <=> $a['revenue'];
    });
    return array_slice($rows, 0, $limit);
}

function gk_catalog_mix()
{
    $mix = [];
    foreach (gk_stored_categories() as $category) {
        $mix[$category['slug']] = ['name' => $category['name'], 'count' => 0];
    }
    foreach (gk_stored_products() as $product) {
        $slug = $product['category'];
        if (!isset($mix[$slug])) {
            $mix[$slug] = ['name' => $slug !== '' ? $slug : 'Unsorted', 'count' => 0];
        }
        $mix[$slug]['count']++;
    }
    return array_values($mix);
}

function gk_order_statuses()
{
    return ['pending', 'confirmed', 'packed', 'shipped', 'delivered', 'cancelled'];
}

function gk_order_status_label($status)
{
    $labels = [
        'pending' => 'Order Placed',
        'confirmed' => 'Confirmed',
        'packed' => 'Processing',
        'shipped' => 'Out for Delivery',
        'delivered' => 'Delivered',
        'cancelled' => 'Cancelled',
    ];
    $status = (string) $status;
    return $labels[$status] ?? ucfirst($status);
}

function gk_order_progress_steps($status)
{
    $stages = [
        ['key' => 'pending', 'label' => 'Order Placed'],
        ['key' => 'confirmed', 'label' => 'Confirmed'],
        ['key' => 'packed', 'label' => 'Processing'],
        ['key' => 'shipped', 'label' => 'Out for Delivery'],
        ['key' => 'delivered', 'label' => 'Delivered'],
    ];
    $status = (string) $status;
    if ($status === 'cancelled') {
        return [
            ['key' => 'pending', 'label' => 'Order Placed', 'state' => 'done'],
            ['key' => 'cancelled', 'label' => 'Cancelled', 'state' => 'cancelled'],
        ];
    }
    $order = array_column($stages, 'key');
    $index = array_search($status, $order, true);
    if ($index === false) {
        $index = 0;
    }
    $steps = [];
    foreach ($stages as $i => $stage) {
        if ($i < $index) {
            $state = 'done';
        } elseif ($i === $index) {
            $state = 'current';
        } else {
            $state = 'todo';
        }
        $steps[] = [
            'key' => $stage['key'],
            'label' => $stage['label'],
            'state' => $state,
        ];
    }
    return $steps;
}

function gk_member_owns_order_row($member, $row)
{
    if (!is_array($member) || empty($member['id']) || !is_array($row)) {
        return false;
    }
    if (isset($row['member_id']) && $row['member_id'] !== null && (int) $row['member_id'] === (int) $member['id']) {
        return true;
    }
    $email = gk_clean_email($member['email'] ?? '');
    $orderEmail = gk_clean_email($row['customer_email'] ?? '');
    return $email !== '' && $orderEmail !== '' && $email === $orderEmail;
}

function gk_member_orders($member, $filters = [])
{
    $pdo = gk_db();
    if (!$pdo || !is_array($member) || empty($member['id'])) {
        return [];
    }
    $sql = 'SELECT * FROM orders WHERE (member_id = ? OR (member_id IS NULL AND customer_email = ?))';
    $params = [(int) $member['id'], gk_clean_email($member['email'] ?? '')];
    $status = (string) ($filters['status'] ?? '');
    if ($status !== '' && in_array($status, gk_order_statuses(), true)) {
        $sql .= ' AND status = ?';
        $params[] = $status;
    }
    $q = trim((string) ($filters['q'] ?? ''));
    if ($q !== '') {
        $sql .= ' AND order_code LIKE ?';
        $params[] = '%' . $q . '%';
    }
    $from = trim((string) ($filters['from'] ?? ''));
    if ($from !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
        $sql .= ' AND DATE(created_at) >= ?';
        $params[] = $from;
    }
    $to = trim((string) ($filters['to'] ?? ''));
    if ($to !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
        $sql .= ' AND DATE(created_at) <= ?';
        $params[] = $to;
    }
    $sql .= ' ORDER BY created_at DESC, id DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
    if (!$rows) {
        return [];
    }
    $items = gk_order_items_for(array_column($rows, 'id'));
    $orders = [];
    foreach ($rows as $row) {
        if (!gk_member_owns_order_row($member, $row)) {
            continue;
        }
        $orders[] = gk_order_from_row($row, $items[(int) $row['id']] ?? []);
    }
    return $orders;
}

function gk_member_find_order($member, $orderCode)
{
    $pdo = gk_db();
    if (!$pdo || !is_array($member) || empty($member['id'])) {
        return null;
    }
    $stmt = $pdo->prepare('SELECT * FROM orders WHERE order_code = ? LIMIT 1');
    $stmt->execute([(string) $orderCode]);
    $row = $stmt->fetch();
    if (!$row || !gk_member_owns_order_row($member, $row)) {
        return null;
    }
    $items = gk_order_items_for([(int) $row['id']]);
    return gk_order_from_row($row, $items[(int) $row['id']] ?? []);
}

function gk_member_order_stats($orders)
{
    $stats = [
        'total' => count($orders),
        'pending' => 0,
        'delivered' => 0,
        'spent' => 0.0,
    ];
    foreach ($orders as $order) {
        $status = (string) ($order['status'] ?? '');
        if (in_array($status, ['pending', 'confirmed', 'packed', 'shipped'], true)) {
            $stats['pending']++;
        }
        if ($status === 'delivered') {
            $stats['delivered']++;
            $stats['spent'] += (float) ($order['totals']['total'] ?? 0);
        }
    }
    return $stats;
}

function gk_member_require_login($return = 'my-orders.php')
{
    $member = gk_current_member();
    if ($member) {
        return $member;
    }
    gk_auth_return($return);
    gk_flash('Sign in to view your orders.');
    gk_safe_redirect('login.php');
}

function gk_enquiry_statuses()
{
    return ['new', 'read', 'replied', 'archived'];
}
