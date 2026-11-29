<?php

require_once __DIR__ . '/db.php';

/**
 * Shared helpers for GreenKart.
 * Catalog, orders, members, enquiries, and page copy are stored in MySQL.
 */

function gk_project_root()
{
    return dirname(__DIR__);
}

function gk_storage_dir()
{
    return gk_project_root() . DIRECTORY_SEPARATOR . 'storage';
}

function gk_storage_writable()
{
    return gk_db() instanceof PDO;
}

function gk_store_path($name)
{
    return gk_storage_dir() . DIRECTORY_SEPARATOR . $name . '.php';
}

function gk_store_read($name)
{
    $path = gk_store_path($name);
    if (!is_file($path)) {
        return null;
    }
    $data = include $path;
    return is_array($data) ? $data : null;
}

function gk_store_write($name, $data)
{
    $dir = gk_storage_dir();
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
        return false;
    }
    $php = "<?php\nreturn " . var_export($data, true) . ";\n";
    $path = gk_store_path($name);
    $tmp = $dir . DIRECTORY_SEPARATOR . $name . '.' . bin2hex(random_bytes(4)) . '.tmp';
    if (file_put_contents($tmp, $php, LOCK_EX) === false) {
        return false;
    }
    if (is_file($path)) {
        @unlink($path);
    }
    if (!@rename($tmp, $path)) {
        @unlink($tmp);
        return file_put_contents($path, $php, LOCK_EX) !== false;
    }
    return true;
}

function gk_clean_text($value, $max = 500)
{
    $value = str_replace(["\r\n", "\r"], "\n", (string) $value);
    $value = trim(strip_tags($value));
    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, $max);
    }
    return substr($value, 0, $max);
}

function gk_clean_email($value)
{
    return strtolower(trim((string) $value));
}

function gk_split_list($value, $limit = 8)
{
    $parts = preg_split('/\s*,\s*/', trim((string) $value));
    $clean = [];
    foreach ($parts as $part) {
        $part = gk_clean_text($part, 40);
        if ($part !== '' && !in_array($part, $clean, true)) {
            $clean[] = $part;
        }
        if (count($clean) >= $limit) {
            break;
        }
    }
    return $clean;
}

function gk_safe_image($file)
{
    $file = str_replace('\\', '/', (string) $file);
    if (!preg_match('/^[a-zA-Z0-9_\\-\\/]+\\.(jpg|jpeg|png|webp|gif)$/', $file)) {
        return '';
    }
    if (strpos($file, '..') !== false) {
        return '';
    }
    return $file;
}

function gk_csrf_token()
{
    if (empty($_SESSION['gk_csrf']) || !is_string($_SESSION['gk_csrf'])) {
        $_SESSION['gk_csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['gk_csrf'];
}

function gk_csrf_ok()
{
    $sent = $_POST['csrf'] ?? '';
    $known = $_SESSION['gk_csrf'] ?? '';
    return is_string($sent) && is_string($known) && $known !== '' && hash_equals($known, $sent);
}

function gk_csrf_field()
{
    return '<input type="hidden" name="csrf" value="' . gk_e(gk_csrf_token()) . '">';
}

function gk_format_when($iso)
{
    $stamp = strtotime((string) $iso);
    if (!$stamp) {
        return '';
    }
    return date('d M Y, h:i A', $stamp);
}

function gk_past_stamp($monthsAgo, $day, $hour = 11)
{
    $base = strtotime(date('Y-m-01') . ' -' . (int) $monthsAgo . ' months');
    $day = min(max(1, (int) $day), (int) date('t', $base));
    $stamp = mktime((int) $hour, 20, 0, (int) date('n', $base), $day, (int) date('Y', $base));
    if ($stamp > time()) {
        $stamp = time() - 3600;
    }
    return date('c', $stamp);
}

function gk_content_defaults()
{
    $free = defined('GK_FREE_DELIVERY') ? (int) GK_FREE_DELIVERY : 499;
    $fee = defined('GK_DELIVERY_FEE') ? (int) GK_DELIVERY_FEE : 0;
    return [
        'hero_eyebrow' => '100% Natural & Fresh',
        'hero_title' => "GreenKart\nPlants for a\nBetter Tomorrow",
        'hero_image' => 'hero.jpg',
        'hero_badge' => "From Our Garden\nto Your Home",
        'hero_button' => 'Shop Now',
        'mobile_title' => 'Bring Nature Home',
        'mobile_text' => 'Fresh Plants · Happy Homes',
        'trust' => [
            ['icon' => 'leaf', 'label' => 'Wide Variety of Plants'],
            ['icon' => 'pot', 'label' => 'Premium Quality Pots'],
            ['icon' => 'shield', 'label' => 'Safe & Secure Packaging'],
            ['icon' => 'truck', 'label' => 'Fast & Reliable Delivery'],
            ['icon' => 'pin', 'label' => 'Pan India Delivery'],
        ],
        'categories_title' => 'Popular Categories',
        'categories_text' => 'Find the perfect plant for your space',
        'bestsellers_title' => 'Best Selling Plants',
        'bestsellers_text' => 'Loved by plant parents',
        'promo_title' => 'Make Your Home Greener & Happier',
        'promo_text' => 'Fresh Plants · Better Air · A Healthier You',
        'promo_button' => 'Explore Collection',
        'promo_image' => 'promo.jpg',
        'promo_badge' => "Small Plants\nBig Happiness",
        'delivery_title' => 'Fast & Reliable Delivery',
        'delivery_text' => 'From our nursery to your doorstep',
        'delivery_script' => 'Green Living ♥ Made Easy',
        'about_script' => 'Bring Nature Closer to You',
        'about_title' => 'GreenKart, your green lifestyle partner',
        'about_lead' => 'Plants, pots, and a greener tomorrow — packed with care for homes across India.',
        'about_p1' => 'GreenKart started as a simple idea: make it easy to bring a healthy plant home. We gather indoor plants, outdoor plants, flowering pots, and the tools that keep them well.',
        'about_p2' => 'Every plant in this shop is shown with a clear price, a care note, and a size you can choose. Delivery is tracked from our Ranchi nursery to your doorstep.',
        'about_p3' => 'This website is the storefront. Product data is sample content for now, ready to be replaced with a MySQL catalog later.',
        'about_button' => 'Explore the Collection',
        'about_image' => 'promo.jpg',
        'features' => [
            ['icon' => 'leaf', 'title' => 'Fresh & Healthy Plants', 'text' => 'Nursery-grown plants chosen for Indian homes and balconies.'],
            ['icon' => 'shield', 'title' => 'Safe & Secure Delivery', 'text' => 'Packed so leaves and pots arrive in good shape.'],
            ['icon' => 'pot', 'title' => 'Premium Quality', 'text' => 'Pots, planters, and care tools that match the plants.'],
            ['icon' => 'truck', 'title' => 'Fast Delivery Across India', 'text' => 'Delivery is calculated from your location at checkout.'],
        ],
        'partner_script' => 'Your Green Lifestyle Partner',
        'partner_title' => 'Small plants. Big happiness.',
        'partner_text' => 'From a single money plant for the desk to a full balcony refresh, GreenKart keeps the next step simple.',
        'partner_button' => 'Talk to Us',
        'contact_title' => 'Contact Us',
        'contact_intro' => 'Questions about a plant, a pot, or an order? Send a note to the nursery.',
        'nursery_name' => 'GreenKart Nursery',
        'address' => "Main Road, Ranchi\nJharkhand 834001",
        'email' => 'hello@greenkart.example',
        'phone' => '+91 98765 43210',
        'hours' => 'Mon–Sat, 9:00 AM – 7:00 PM',
        'footer_tag' => 'Plants · Pots · A Greener Tomorrow',
        'footer_blurb' => 'Fresh plants packed with care and delivered from our nursery to your doorstep.',
        'footer_line' => 'Plants · Pots · A Greener Tomorrow',
        'free_delivery' => $free,
        'delivery_fee' => $fee,
        'delivery_per_km' => 5,
        'delivery_min_charge' => 0,
        'delivery_max_charge' => 0,
        'delivery_distance_enabled' => 1,
        'upi_id' => '',
        'upi_payee' => 'GreenKart',
        'upi_note' => 'GreenKart order',
        'upi_gpay' => 1,
        'upi_phonepe' => 1,
        'upi_paytm' => 1,
        'upi_other' => 1,
        'upi_qr' => 1,
    ];
}

function gk_normalize_product($product)
{
    $filters = [];
    foreach ((array) ($product['filters'] ?? []) as $filter) {
        $filter = (string) $filter;
        if (in_array($filter, ['low-light', 'air-purifying', 'easy-care'], true)) {
            $filters[] = $filter;
        }
    }
    return [
        'id' => (int) ($product['id'] ?? 0),
        'sku' => (string) ($product['sku'] ?? ''),
        'name' => (string) ($product['name'] ?? ''),
        'group' => (string) ($product['group'] ?? 'plants'),
        'category' => (string) ($product['category'] ?? ''),
        'price' => (float) ($product['price'] ?? 0),
        'rating' => (float) ($product['rating'] ?? 0),
        'reviews' => (int) ($product['reviews'] ?? 0),
        'image' => (string) ($product['image'] ?? ''),
        'bestseller' => !empty($product['bestseller']),
        'tags' => array_values((array) ($product['tags'] ?? [])),
        'filters' => $filters,
        'sizes' => array_values((array) ($product['sizes'] ?? [])),
        'light' => (string) ($product['light'] ?? ''),
        'description' => (string) ($product['description'] ?? ''),
        'status' => (($product['status'] ?? 'active') === 'hidden') ? 'hidden' : 'active',
    ];
}

function gk_normalize_category($category)
{
    return [
        'slug' => (string) ($category['slug'] ?? ''),
        'name' => (string) ($category['name'] ?? ''),
        'blurb' => (string) ($category['blurb'] ?? ''),
        'image' => (string) ($category['image'] ?? ''),
        'status' => (($category['status'] ?? 'active') === 'hidden') ? 'hidden' : 'active',
    ];
}

require_once __DIR__ . '/records.php';

function gk_upload_image($field)
{
    if (!isset($_FILES[$field]) || !is_array($_FILES[$field])) {
        return null;
    }
    $file = $_FILES[$field];
    $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($error !== UPLOAD_ERR_OK || (int) ($file['size'] ?? 0) > 2 * 1024 * 1024) {
        return false;
    }
    $ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
    $map = ['jpg' => 'jpg', 'jpeg' => 'jpg', 'png' => 'png', 'webp' => 'webp', 'gif' => 'gif'];
    if (!isset($map[$ext])) {
        return false;
    }
    $info = @getimagesize($file['tmp_name']);
    $types = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF];
    if (defined('IMAGETYPE_WEBP')) {
        $types[] = IMAGETYPE_WEBP;
    }
    if ($info === false || !in_array($info[2] ?? 0, $types, true)) {
        return false;
    }
    $dir = gk_project_root() . '/assets/images/uploads';
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
        return false;
    }
    $filename = date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.' . $map[$ext];
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $filename)) {
        return false;
    }
    return 'uploads/' . $filename;
}
