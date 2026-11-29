<?php
/**
 * GreenKart catalog helpers and storefront request handling.
 * Products, categories, members, orders, and enquiries are stored in MySQL.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('GK_FREE_DELIVERY', 499);
define('GK_DELIVERY_FEE', 0);

require_once __DIR__ . '/store.php';
require_once __DIR__ . '/upi.php';
require_once __DIR__ . '/delivery.php';
require_once __DIR__ . '/reviews.php';
require_once __DIR__ . '/chat.php';
require_once __DIR__ . '/whatsapp.php';
require_once __DIR__ . '/delivery-boys.php';

function gk_e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function gk_br($value)
{
    return nl2br(gk_e($value), false);
}

function gk_phone_href($phone)
{
    return 'tel:' . preg_replace('/[^0-9+]/', '', (string) $phone);
}

function gk_img($file)
{
    return 'assets/images/' . $file;
}

function gk_money($amount)
{
    return '₹' . number_format((float) $amount, 0);
}

function gk_reviews($count)
{
    $count = (int) $count;
    if ($count >= 1000) {
        $value = $count / 1000;
        $text = abs($value - round($value)) < 0.05 ? (string) round($value) : number_format($value, 1);
        return $text . 'k';
    }
    return (string) $count;
}

function gk_category_catalog()
{
    return [
        [
            'slug' => 'indoor',
            'name' => 'Indoor Plants',
            'blurb' => 'Air-purifying plants for rooms, desks, and quiet corners.',
            'image' => 'cat-indoor.jpg',
        ],
        [
            'slug' => 'outdoor',
            'name' => 'Outdoor Plants',
            'blurb' => 'Sun-loving plants for balconies, verandahs, and gardens.',
            'image' => 'tool-set.jpg',
        ],
        [
            'slug' => 'flowering',
            'name' => 'Flowering Plants',
            'blurb' => 'Seasonal color and blooms that brighten the home.',
            'image' => 'cat-flowering.jpg',
        ],
        [
            'slug' => 'pots',
            'name' => 'Pots & Planters',
            'blurb' => 'Ceramic, terracotta, and hanging planters.',
            'image' => 'cat-pots.jpg',
        ],
        [
            'slug' => 'accessories',
            'name' => 'Plant Accessories',
            'blurb' => 'Tools, plant food, and simple care essentials.',
            'image' => 'watering-can.jpg',
        ],
    ];
}

function gk_categories()
{
    $visible = [];
    foreach (gk_stored_categories() as $category) {
        if (($category['status'] ?? 'active') !== 'hidden') {
            $visible[] = $category;
        }
    }
    return $visible;
}

function gk_find_category($slug)
{
    foreach (gk_categories() as $category) {
        if ($category['slug'] === $slug) {
            return $category;
        }
    }
    return null;
}

function gk_product_catalog()
{
    return [
        [
            'id' => 1,
            'sku' => 'GK-1001',
            'name' => 'Money Plant',
            'group' => 'plants',
            'category' => 'indoor',
            'price' => 199,
            'rating' => 4.8,
            'reviews' => 1260,
            'image' => 'cat-indoor.jpg',
            'bestseller' => true,
            'tags' => ['Indoor Plant', 'Low Maintenance', 'Air Purifier'],
            'filters' => ['low-light', 'air-purifying', 'easy-care'],
            'sizes' => ['Small', 'Medium', 'Large'],
            'light' => 'Low to medium light',
            'description' => 'A beautiful indoor plant that purifies air and brings positive energy to your home.',
        ],
        [
            'id' => 2,
            'sku' => 'GK-1002',
            'name' => 'Snake Plant',
            'group' => 'plants',
            'category' => 'indoor',
            'price' => 349,
            'rating' => 4.7,
            'reviews' => 980,
            'image' => 'snake-plant.jpg',
            'bestseller' => true,
            'tags' => ['Indoor Plant', 'Air Purifier', 'Easy Care'],
            'filters' => ['low-light', 'air-purifying', 'easy-care'],
            'sizes' => ['Small', 'Medium', 'Large'],
            'light' => 'Low light',
            'description' => 'Upright leaves that stay happy with little water and keep rooms feeling fresh.',
        ],
        [
            'id' => 3,
            'sku' => 'GK-1003',
            'name' => 'Peace Lily',
            'group' => 'plants',
            'category' => 'flowering',
            'price' => 249,
            'rating' => 4.6,
            'reviews' => 860,
            'image' => 'peace-lily.jpg',
            'bestseller' => true,
            'tags' => ['Flowering', 'Air Purifier', 'Indoor Plant'],
            'filters' => ['low-light', 'air-purifying'],
            'sizes' => ['Small', 'Medium', 'Large'],
            'light' => 'Indirect light',
            'description' => 'Glossy leaves and white blooms for calm corners that do not get harsh sun.',
        ],
        [
            'id' => 4,
            'sku' => 'GK-1004',
            'name' => 'Areca Palm',
            'group' => 'plants',
            'category' => 'indoor',
            'price' => 499,
            'rating' => 4.8,
            'reviews' => 720,
            'image' => 'areca-palm.jpg',
            'bestseller' => true,
            'tags' => ['Indoor Plant', 'Statement Plant', 'Air Purifier'],
            'filters' => ['air-purifying'],
            'sizes' => ['Small', 'Medium', 'Large'],
            'light' => 'Bright indirect light',
            'description' => 'A feathery palm that fills a bright room with a soft, tropical feel.',
        ],
        [
            'id' => 5,
            'sku' => 'GK-1005',
            'name' => 'Jade Plant',
            'group' => 'plants',
            'category' => 'indoor',
            'price' => 249,
            'rating' => 4.5,
            'reviews' => 640,
            'image' => 'jade-plant.jpg',
            'bestseller' => true,
            'tags' => ['Succulent', 'Easy Care', 'Sunny Window'],
            'filters' => ['easy-care'],
            'sizes' => ['Small', 'Medium', 'Large'],
            'light' => 'Bright light',
            'description' => 'A compact succulent with plump leaves, happiest on a sunny windowsill.',
        ],
        [
            'id' => 6,
            'sku' => 'GK-1006',
            'name' => 'ZZ Plant',
            'group' => 'plants',
            'category' => 'indoor',
            'price' => 399,
            'rating' => 4.7,
            'reviews' => 540,
            'image' => 'zz-plant.jpg',
            'bestseller' => false,
            'tags' => ['Indoor Plant', 'Low Maintenance'],
            'filters' => ['low-light', 'easy-care'],
            'sizes' => ['Small', 'Medium', 'Large'],
            'light' => 'Low to bright indirect light',
            'description' => 'Glossy dark leaves that tolerate missed waterings and dimmer rooms.',
        ],
        [
            'id' => 7,
            'sku' => 'GK-1007',
            'name' => 'Spider Plant',
            'group' => 'plants',
            'category' => 'indoor',
            'price' => 179,
            'rating' => 4.6,
            'reviews' => 410,
            'image' => 'spider-plant.jpg',
            'bestseller' => false,
            'tags' => ['Indoor Plant', 'Hanging', 'Easy Care'],
            'filters' => ['easy-care', 'air-purifying'],
            'sizes' => ['Small', 'Medium', 'Large'],
            'light' => 'Medium light',
            'description' => 'Arching striped leaves that look lovely on a shelf or in a hanging pot.',
        ],
        [
            'id' => 8,
            'sku' => 'GK-1008',
            'name' => 'Tulsi',
            'group' => 'plants',
            'category' => 'outdoor',
            'price' => 149,
            'rating' => 4.9,
            'reviews' => 1100,
            'image' => 'tulsi.jpg',
            'bestseller' => false,
            'tags' => ['Outdoor', 'Herb', 'Easy Care'],
            'filters' => ['easy-care'],
            'sizes' => ['Small', 'Medium', 'Large'],
            'light' => 'Full sun',
            'description' => 'A fragrant holy basil plant for balconies, courtyards, and kitchen gardens.',
        ],
        [
            'id' => 9,
            'sku' => 'GK-1009',
            'name' => 'Seedling Pots',
            'group' => 'accessories',
            'category' => 'accessories',
            'price' => 399,
            'rating' => 4.4,
            'reviews' => 370,
            'image' => 'bougainvillea.jpg',
            'bestseller' => false,
            'tags' => ['Outdoor', 'Starter', 'Garden'],
            'filters' => ['easy-care'],
            'sizes' => ['Set of 6'],
            'light' => 'Bright light',
            'description' => 'A tray of young seedlings in nursery pots, ready for a balcony or garden bed.',
        ],
        [
            'id' => 10,
            'sku' => 'GK-1010',
            'name' => 'Yellow Blooms',
            'group' => 'plants',
            'category' => 'flowering',
            'price' => 299,
            'rating' => 4.5,
            'reviews' => 580,
            'image' => 'hibiscus.jpg',
            'bestseller' => false,
            'tags' => ['Flowering', 'Outdoor', 'Seasonal'],
            'filters' => [],
            'sizes' => ['Small', 'Medium', 'Large'],
            'light' => 'Full sun',
            'description' => 'A bright cluster of seasonal flowers for a sunny balcony or garden edge.',
        ],
        [
            'id' => 11,
            'sku' => 'GK-1011',
            'name' => 'Sunflower',
            'group' => 'plants',
            'category' => 'flowering',
            'price' => 349,
            'rating' => 4.7,
            'reviews' => 910,
            'image' => 'rose.jpg',
            'bestseller' => false,
            'tags' => ['Flowering', 'Outdoor', 'Sunny'],
            'filters' => [],
            'sizes' => ['Small', 'Medium', 'Large'],
            'light' => 'Full sun',
            'description' => 'Cheerful sunflowers that love a full day of sun on a terrace or in the garden.',
        ],
        [
            'id' => 12,
            'sku' => 'GK-1012',
            'name' => 'Fiddle Leaf Fig',
            'group' => 'plants',
            'category' => 'indoor',
            'price' => 599,
            'rating' => 4.8,
            'reviews' => 440,
            'image' => 'orchid.jpg',
            'bestseller' => false,
            'tags' => ['Indoor Plant', 'Statement Plant'],
            'filters' => [],
            'sizes' => ['Small', 'Medium'],
            'light' => 'Bright indirect light',
            'description' => 'A tall indoor tree with broad violin-shaped leaves for a bright living room.',
        ],
        [
            'id' => 13,
            'sku' => 'GK-2001',
            'name' => 'Ceramic Pot',
            'group' => 'pots',
            'category' => 'pots',
            'price' => 149,
            'rating' => 4.6,
            'reviews' => 730,
            'image' => 'ceramic-pot.jpg',
            'bestseller' => false,
            'tags' => ['Pot', 'Ceramic', 'Indoor'],
            'filters' => [],
            'sizes' => ['Small', 'Medium', 'Large'],
            'light' => '',
            'description' => 'A glazed ceramic pot with a drainage hole, sized for desks and side tables.',
        ],
        [
            'id' => 14,
            'sku' => 'GK-2002',
            'name' => 'Houseplant Shelf',
            'group' => 'plants',
            'category' => 'indoor',
            'price' => 899,
            'rating' => 4.5,
            'reviews' => 400,
            'image' => 'money-plant.jpg',
            'bestseller' => false,
            'tags' => ['Indoor Plant', 'Collection'],
            'filters' => ['easy-care'],
            'sizes' => ['Set'],
            'light' => 'Bright indirect light',
            'description' => 'A styled row of easy houseplants for a sideboard or living room shelf.',
        ],
        [
            'id' => 15,
            'sku' => 'GK-2003',
            'name' => 'Terracotta Cactus Pot',
            'group' => 'pots',
            'category' => 'pots',
            'price' => 279,
            'rating' => 4.4,
            'reviews' => 280,
            'image' => 'hanging-planter.jpg',
            'bestseller' => false,
            'tags' => ['Pot', 'Terracotta', 'Cactus'],
            'filters' => [],
            'sizes' => ['Small', 'Medium'],
            'light' => '',
            'description' => 'A classic terracotta pot paired with a small cactus for a sunny shelf.',
        ],
        [
            'id' => 16,
            'sku' => 'GK-2004',
            'name' => 'Succulent Garden',
            'group' => 'plants',
            'category' => 'indoor',
            'price' => 449,
            'rating' => 4.7,
            'reviews' => 330,
            'image' => 'pebbles.jpg',
            'bestseller' => false,
            'tags' => ['Succulent', 'Easy Care'],
            'filters' => ['easy-care'],
            'sizes' => ['Bowl'],
            'light' => 'Bright light',
            'description' => 'A tight cluster of rosette succulents for a bright window.',
        ],
        [
            'id' => 17,
            'sku' => 'GK-3001',
            'name' => 'Garden Tool Set',
            'group' => 'accessories',
            'category' => 'accessories',
            'price' => 349,
            'rating' => 4.6,
            'reviews' => 520,
            'image' => 'watering-can.jpg',
            'bestseller' => false,
            'tags' => ['Tools', 'Care'],
            'filters' => [],
            'sizes' => [],
            'light' => '',
            'description' => 'A soil scoop and snips for repotting houseplants and balcony pots.',
        ],
        [
            'id' => 18,
            'sku' => 'GK-3002',
            'name' => 'Rubber Plant',
            'group' => 'plants',
            'category' => 'indoor',
            'price' => 199,
            'rating' => 4.5,
            'reviews' => 610,
            'image' => 'plant-food.jpg',
            'bestseller' => false,
            'tags' => ['Indoor Plant', 'Statement Plant'],
            'filters' => [],
            'sizes' => ['Small', 'Medium', 'Large'],
            'light' => 'Bright indirect light',
            'description' => 'Glossy oval leaves on a tidy indoor plant that likes a bright corner.',
        ],
        [
            'id' => 19,
            'sku' => 'GK-3003',
            'name' => 'Herb Garden',
            'group' => 'plants',
            'category' => 'outdoor',
            'price' => 599,
            'rating' => 4.7,
            'reviews' => 240,
            'image' => 'tool-set.jpg',
            'bestseller' => false,
            'tags' => ['Outdoor', 'Herbs', 'Garden'],
            'filters' => ['easy-care'],
            'sizes' => ['Bed'],
            'light' => 'Full sun',
            'description' => 'A raised bed of lettuce, chives, and herbs for a sunny kitchen garden.',
        ],
        [
            'id' => 20,
            'sku' => 'GK-3004',
            'name' => 'Ginseng Ficus',
            'group' => 'plants',
            'category' => 'indoor',
            'price' => 129,
            'rating' => 4.3,
            'reviews' => 190,
            'image' => 'cat-accessories.jpg',
            'bestseller' => false,
            'tags' => ['Indoor Plant', 'Desk Plant'],
            'filters' => ['easy-care'],
            'sizes' => ['Small', 'Medium'],
            'light' => 'Bright indirect light',
            'description' => 'A compact ficus with a sculpted trunk, happy on a desk or side table.',
        ],
    ];
}

function gk_products()
{
    $visible = [];
    foreach (gk_stored_products() as $product) {
        if (($product['status'] ?? 'active') !== 'hidden') {
            $visible[] = $product;
        }
    }
    $stats = gk_product_rank_stats();
    foreach ($visible as $index => $product) {
        $visible[$index] = gk_product_with_stats($product, $stats);
    }
    return $visible;
}

function gk_find_product($id)
{
    $id = (int) $id;
    foreach (gk_products() as $product) {
        if ((int) $product['id'] === $id) {
            return $product;
        }
    }
    return null;
}

function gk_count_category($slug)
{
    $count = 0;
    foreach (gk_products() as $product) {
        if ($product['category'] === $slug) {
            $count++;
        }
    }
    return $count;
}

function gk_bestsellers($limit = 5)
{
    $items = [];
    foreach (gk_products() as $product) {
        if (!empty($product['bestseller'])) {
            $items[] = $product;
        }
    }
    return array_slice($items, 0, $limit);
}

function gk_related_products($product, $limit = 4)
{
    $related = [];
    foreach (gk_products() as $item) {
        if ((int) $item['id'] === (int) $product['id']) {
            continue;
        }
        if ($item['category'] === $product['category']) {
            $related[] = $item;
        }
    }
    if (count($related) < $limit) {
        foreach (gk_products() as $item) {
            if ((int) $item['id'] === (int) $product['id']) {
                continue;
            }
            if ($item['group'] !== $product['group']) {
                continue;
            }
            $already = false;
            foreach ($related as $picked) {
                if ((int) $picked['id'] === (int) $item['id']) {
                    $already = true;
                    break;
                }
            }
            if (!$already) {
                $related[] = $item;
            }
            if (count($related) >= $limit) {
                break;
            }
        }
    }
    return array_slice($related, 0, $limit);
}

function gk_filter_products($options)
{
    $items = gk_products();
    $result = [];
    $query = strtolower(trim($options['q'] ?? ''));
    $category = $options['category'] ?? '';
    $group = $options['group'] ?? '';
    $filter = $options['filter'] ?? '';
    $ids = $options['ids'] ?? null;
    $sort = $options['sort'] ?? 'featured';

    foreach ($items as $product) {
        if (is_array($ids) && !in_array((int) $product['id'], $ids, true)) {
            continue;
        }
        if ($category !== '' && $product['category'] !== $category) {
            continue;
        }
        if ($group !== '' && $product['group'] !== $group) {
            continue;
        }
        if ($filter !== '' && !in_array($filter, $product['filters'], true)) {
            continue;
        }
        if ($query !== '') {
            $haystack = strtolower(
                $product['name'] . ' ' . $product['description'] . ' ' . $product['category'] . ' ' . implode(' ', $product['tags'])
            );
            if (strpos($haystack, $query) === false) {
                continue;
            }
        }
        $result[] = $product;
    }

    usort($result, function ($a, $b) use ($sort) {
        if ($sort === 'price_asc') {
            return $a['price'] <=> $b['price'];
        }
        if ($sort === 'price_desc') {
            return $b['price'] <=> $a['price'];
        }
        if ($sort === 'rating' || $sort === 'orders') {
            if ($sort === 'orders') {
                $orders = ((int) ($b['order_count'] ?? 0)) <=> ((int) ($a['order_count'] ?? 0));
                if ($orders !== 0) {
                    return $orders;
                }
            }
            $score = gk_product_rank_score($b) <=> gk_product_rank_score($a);
            if ($score !== 0) {
                return $score;
            }
            return ((int) $a['id']) <=> ((int) $b['id']);
        }
        if ($a['bestseller'] !== $b['bestseller']) {
            return $a['bestseller'] ? -1 : 1;
        }
        $score = gk_product_rank_score($b) <=> gk_product_rank_score($a);
        if ($score !== 0) {
            return $score;
        }
        return ((int) $a['id']) <=> ((int) $b['id']);
    });

    return $result;
}

function gk_filter_labels()
{
    return [
        'low-light' => 'Low Light',
        'air-purifying' => 'Air Purifying',
        'easy-care' => 'Easy Care',
    ];
}

function gk_listing_query()
{
    $allowedCategory = ['indoor', 'outdoor', 'flowering', 'pots', 'accessories'];
    $allowedFilter = array_keys(gk_filter_labels());
    $allowedSort = ['featured', 'price_asc', 'price_desc', 'rating', 'orders'];

    $category = $_GET['category'] ?? '';
    $filter = $_GET['filter'] ?? '';
    $sort = $_GET['sort'] ?? 'featured';
    $query = trim($_GET['q'] ?? '');
    $view = ($_GET['view'] ?? '') === 'wishlist' ? 'wishlist' : '';

    if (!in_array($category, $allowedCategory, true)) {
        $category = '';
    }
    if (!in_array($filter, $allowedFilter, true)) {
        $filter = '';
    }
    if (!in_array($sort, $allowedSort, true)) {
        $sort = 'featured';
    }

    $nav = 'plants';
    $title = 'Plants';
    $intro = 'Fresh indoor, outdoor, and flowering plants for every room.';

    if ($view === 'wishlist') {
        $title = 'Wishlist';
        $intro = 'Plants and pots you saved for later.';
    } elseif ($query !== '') {
        $title = 'Search';
        $intro = '';
        $nav = 'plants';
    } elseif ($category !== '') {
        $found = gk_find_category($category);
        if ($found) {
            $title = $found['name'];
            $intro = $found['blurb'];
        }
        if ($category === 'pots') {
            $nav = 'pots';
        } elseif ($category === 'accessories') {
            $nav = 'accessories';
        }
    }

    return [
        'category' => $category,
        'filter' => $filter,
        'sort' => $sort,
        'q' => $query,
        'view' => $view,
        'nav' => $nav,
        'title' => $title,
        'intro' => $intro,
    ];
}

function gk_plants_url($params)
{
    $clean = [];
    foreach ($params as $key => $value) {
        if ($value === '' || $value === null) {
            continue;
        }
        $clean[$key] = $value;
    }
    $query = http_build_query($clean);
    return 'plants.php' . ($query !== '' ? '?' . $query : '');
}

function gk_current_url()
{
    $file = basename($_SERVER['SCRIPT_NAME']);
    $query = $_SERVER['QUERY_STRING'] ?? '';
    return $query !== '' ? $file . '?' . $query : $file;
}

function gk_flash($message)
{
    $_SESSION['flash'] = $message;
}

function gk_take_flash()
{
    if (empty($_SESSION['flash'])) {
        return '';
    }
    $message = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $message;
}

function gk_set_errors($errors, $old)
{
    $_SESSION['form_errors'] = array_values($errors);
    $_SESSION['form_old'] = $old;
}

function gk_errors()
{
    $errors = $_SESSION['form_errors'] ?? [];
    unset($_SESSION['form_errors']);
    return $errors;
}

function gk_old_input()
{
    $old = $_SESSION['form_old'] ?? [];
    unset($_SESSION['form_old']);
    return $old;
}

function gk_user()
{
    return $_SESSION['user'] ?? null;
}

function gk_safe_redirect($url)
{
    $url = trim((string) $url);
    if (!preg_match('/^[a-z0-9\-]+\.php(\?[a-zA-Z0-9_\-=&%\.\+]*)?$/', $url)) {
        $url = 'index.php';
    }
    header('Location: ' . $url);
    exit;
}

function gk_wishlist_ids()
{
    if (empty($_SESSION['wishlist']) || !is_array($_SESSION['wishlist'])) {
        return [];
    }
    return array_values(array_unique(array_map('intval', $_SESSION['wishlist'])));
}

function gk_cart_items()
{
    if (empty($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        return [];
    }
    $items = [];
    foreach ($_SESSION['cart'] as $key => $row) {
        $product = gk_find_product($row['id'] ?? 0);
        if (!$product) {
            continue;
        }
        $qty = (int) ($row['qty'] ?? 1);
        if ($qty < 1) {
            continue;
        }
        $items[] = [
            'key' => $key,
            'product' => $product,
            'size' => $row['size'] ?? '',
            'qty' => $qty,
            'line' => $product['price'] * $qty,
        ];
    }
    return $items;
}

function gk_cart_count()
{
    $count = 0;
    foreach (gk_cart_items() as $item) {
        $count += $item['qty'];
    }
    return $count;
}

function gk_cart_totals()
{
    $quote = gk_delivery_for_cart();
    return [
        'subtotal' => (float) $quote['subtotal'],
        'delivery' => !empty($quote['ok']) ? (float) $quote['charge'] : 0,
        'total' => !empty($quote['ok']) ? (float) $quote['total'] : (float) $quote['subtotal'],
        'quote' => $quote,
    ];
}

function gk_payment_label($code)
{
    $labels = [
        'upi' => 'UPI (PhonePe/Google Pay)',
        'card' => 'Card / Debit Card',
        'cod' => 'Cash on Delivery',
    ];
    return $labels[$code] ?? 'UPI (PhonePe/Google Pay)';
}

function gk_handle_request()
{
    $script = basename($_SERVER['SCRIPT_NAME']);
    $inAdmin = strpos(str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? ''), '/admin/') !== false;

    if (!$inAdmin && $script === 'login.php' && isset($_GET['logout'])) {
        unset($_SESSION['user']);
        gk_flash('You have been logged out.');
        gk_safe_redirect('index.php');
    }

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        return;
    }

    $action = $_POST['action'] ?? '';
    $redirect = $_POST['redirect'] ?? gk_current_url();

    if ($action === 'add_cart') {
        $product = gk_find_product($_POST['product_id'] ?? 0);
        if (!$product) {
            gk_flash('That item is no longer available.');
            gk_safe_redirect($redirect);
        }
        $qty = (int) ($_POST['qty'] ?? 1);
        if ($qty < 1) {
            $qty = 1;
        }
        if ($qty > 10) {
            $qty = 10;
        }
        $size = trim($_POST['size'] ?? '');
        if (!empty($product['sizes']) && !in_array($size, $product['sizes'], true)) {
            $size = in_array('Medium', $product['sizes'], true) ? 'Medium' : $product['sizes'][0];
        }
        if (empty($product['sizes'])) {
            $size = '';
        }
        if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
        $key = (int) $product['id'] . '|' . $size;
        if (!isset($_SESSION['cart'][$key])) {
            $_SESSION['cart'][$key] = [
                'id' => (int) $product['id'],
                'size' => $size,
                'qty' => 0,
            ];
        }
        $_SESSION['cart'][$key]['qty'] += $qty;
        if ($_SESSION['cart'][$key]['qty'] > 10) {
            $_SESSION['cart'][$key]['qty'] = 10;
        }
        gk_flash($product['name'] . ' added to cart.');
        gk_safe_redirect($redirect);
    }

    if ($action === 'update_cart') {
        $key = $_POST['key'] ?? '';
        $delta = (int) ($_POST['delta'] ?? 0);
        if (isset($_SESSION['cart'][$key])) {
            $_SESSION['cart'][$key]['qty'] += ($delta < 0 ? -1 : 1);
            if ($_SESSION['cart'][$key]['qty'] <= 0) {
                unset($_SESSION['cart'][$key]);
            } elseif ($_SESSION['cart'][$key]['qty'] > 10) {
                $_SESSION['cart'][$key]['qty'] = 10;
            }
        }
        gk_safe_redirect('cart.php');
    }

    if ($action === 'remove_cart') {
        $key = $_POST['key'] ?? '';
        if (isset($_SESSION['cart'][$key])) {
            unset($_SESSION['cart'][$key]);
            gk_flash('Item removed from cart.');
        }
        gk_safe_redirect('cart.php');
    }

    if ($action === 'toggle_wish') {
        $id = (int) ($_POST['product_id'] ?? 0);
        $product = gk_find_product($id);
        if (!$product) {
            gk_safe_redirect($redirect);
        }
        $ids = gk_wishlist_ids();
        if (in_array($id, $ids, true)) {
            $ids = array_values(array_diff($ids, [$id]));
            gk_flash($product['name'] . ' removed from wishlist.');
        } else {
            $ids[] = $id;
            gk_flash($product['name'] . ' saved to wishlist.');
        }
        $_SESSION['wishlist'] = $ids;
        gk_safe_redirect($redirect);
    }

    if ($action === 'login') {
        gk_auth_return($_POST['return'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        $errors = [];
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Enter a valid email address.';
        }
        if (strlen($password) < 6) {
            $errors[] = 'Password must be at least 6 characters.';
        }
        if (!$errors) {
            $member = gk_find_member_by_email($email);
            if (!$member || !password_verify($password, (string) ($member['password'] ?? ''))) {
                $errors[] = 'Those sign-in details do not match.';
            } elseif (($member['status'] ?? 'active') !== 'active') {
                $errors[] = 'This account has been blocked. Please contact the nursery.';
            } else {
                $_SESSION['user'] = ['name' => $member['name'], 'email' => $member['email']];
                gk_flash('Welcome back, ' . $member['name'] . '.');
                gk_auth_return_go();
            }
        }
        if ($errors) {
            gk_set_errors($errors, ['email' => $email]);
            gk_safe_redirect('login.php');
        }
    }

    if ($action === 'save_review') {
        $productId = (int) ($_POST['product_id'] ?? 0);
        $back = $productId > 0 ? 'product-details.php?id=' . $productId : 'plants.php';
        if (!gk_csrf_ok()) {
            gk_flash('The form expired. Please try again.');
            gk_safe_redirect($back);
        }
        $member = gk_current_member();
        if (!$member) {
            gk_auth_return($back);
            gk_flash('Sign in to review this product.');
            gk_safe_redirect('login.php');
        }
        $result = gk_save_review($member, $productId, $_POST['rating'] ?? 0, $_POST['review'] ?? '');
        if (empty($result['ok'])) {
            gk_set_errors([$result['message']], ['review' => gk_clean_text($_POST['review'] ?? '', 1000), 'rating' => (int) ($_POST['rating'] ?? 0)]);
        } else {
            gk_flash($result['message']);
        }
        gk_safe_redirect($back);
    }

    if ($action === 'register') {
        gk_auth_return($_POST['return'] ?? '');
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = gk_normalize_member_phone($_POST['phone'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['confirm'] ?? '');
        $whatsappOptIn = isset($_POST['whatsapp_opt_in']) ? 1 : 0;
        $errors = [];
        if (strlen($name) < 2) {
            $errors[] = 'Please enter your name.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Enter a valid email address.';
        }
        if ($phone === '') {
            $errors[] = 'Enter a valid 10-digit Indian mobile number.';
        }
        if (strlen($password) < 6) {
            $errors[] = 'Password must be at least 6 characters.';
        }
        if ($password !== $confirm) {
            $errors[] = 'Passwords do not match.';
        }
        if (!$errors && gk_find_member_by_email($email)) {
            $errors[] = 'An account with this email already exists. Please log in.';
        }
        if ($errors) {
            gk_set_errors($errors, [
                'name' => $name,
                'email' => $email,
                'phone' => trim($_POST['phone'] ?? ''),
                'whatsapp_opt_in' => $whatsappOptIn,
            ]);
            gk_safe_redirect('register.php');
        }
        $member = gk_register_member($name, $email, $password, [
            'phone' => $phone,
            'whatsapp_opt_in' => $whatsappOptIn,
            'latitude' => $_POST['latitude'] ?? null,
            'longitude' => $_POST['longitude'] ?? null,
        ]);
        if (!$member) {
            gk_set_errors(['An account with this email already exists. Please log in.'], [
                'name' => $name,
                'email' => $email,
                'phone' => trim($_POST['phone'] ?? ''),
                'whatsapp_opt_in' => $whatsappOptIn,
            ]);
            gk_safe_redirect('register.php');
        }
        $_SESSION['user'] = ['name' => $member['name'], 'email' => $member['email']];
        gk_flash('Account created. Welcome to GreenKart.');
        gk_auth_return_go();
    }

    if ($action === 'contact') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $message = trim($_POST['message'] ?? '');
        $errors = [];
        if (strlen($name) < 2) {
            $errors[] = 'Please enter your name.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Enter a valid email address.';
        }
        if (strlen($message) < 10) {
            $errors[] = 'Message should be at least 10 characters.';
        }
        if ($errors) {
            gk_set_errors($errors, ['name' => $name, 'email' => $email, 'message' => $message]);
            gk_safe_redirect('contact.php');
        }
        gk_save_enquiry([
            'name' => $name,
            'email' => $email,
            'message' => $message,
        ]);
        gk_flash('Thanks, ' . $name . '. Your message has been sent to the nursery.');
        gk_safe_redirect('contact.php');
    }

    if (!$inAdmin && $action === 'delivery_location') {
        [$lat, $lng] = gk_member_coordinates($_POST['latitude'] ?? null, $_POST['longitude'] ?? null);
        header('Content-Type: application/json; charset=UTF-8');
        if ($lat === null || $lng === null) {
            echo json_encode([
                'ok' => false,
                'needs_location' => true,
                'message' => 'Those coordinates are not valid. Location is required to calculate delivery charges.',
            ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
            exit;
        }
        $_SESSION['gk_delivery_location'] = ['latitude' => $lat, 'longitude' => $lng];
        gk_delivery_remember_member($lat, $lng);
        echo json_encode(gk_delivery_public(gk_delivery_for_cart()), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        exit;
    }

    if ($action === 'place_order') {
        $token = (string) ($_POST['checkout_token'] ?? '');
        $knownToken = $_SESSION['gk_checkout_token'] ?? '';
        if (!is_string($knownToken) || $knownToken === '' || !hash_equals($knownToken, $token)) {
            gk_set_errors(['Checkout expired. Please review the order and try again.'], []);
            gk_safe_redirect('checkout.php');
        }
        if (!empty($_SESSION['gk_checkout_done'][$token]['id'])) {
            $done = $_SESSION['gk_checkout_done'][$token];
            if (($done['payment'] ?? '') === 'upi') {
                gk_safe_redirect('pay.php?order=' . rawurlencode($done['id']));
            }
            gk_safe_redirect('checkout.php?placed=' . rawurlencode($done['id']));
        }
        $items = gk_cart_items();
        if (!$items) {
            gk_flash('Your cart is empty.');
            gk_safe_redirect('cart.php');
        }
        $name = trim($_POST['name'] ?? '');
        $phone = preg_replace('/\D+/', '', $_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $city = trim($_POST['city'] ?? '');
        $pincode = preg_replace('/\D+/', '', $_POST['pincode'] ?? '');
        $payment = $_POST['payment'] ?? 'upi';
        $deliveryDay = ($_POST['delivery_day'] ?? 'tomorrow') === 'later' ? 'later' : 'tomorrow';
        $allowedPay = ['upi', 'card', 'cod'];
        if (!in_array($payment, $allowedPay, true)) {
            $payment = 'upi';
        }
        $errors = [];
        if (strlen($name) < 2) {
            $errors[] = 'Enter the recipient name.';
        }
        if (strlen($phone) < 10) {
            $errors[] = 'Enter a valid 10-digit mobile number.';
        }
        if (strlen($address) < 5) {
            $errors[] = 'Enter the delivery address.';
        }
        if ($city === '') {
            $errors[] = 'Enter the city.';
        }
        if (strlen($pincode) !== 6) {
            $errors[] = 'Enter a 6-digit PIN code.';
        }
        if ($payment === 'upi' && gk_upi_settings()['upi_id'] === '') {
            $errors[] = 'UPI is not ready yet. Choose another payment method or ask the nursery to add a UPI ID.';
        }
        $old = [
            'name' => $name,
            'phone' => trim($_POST['phone'] ?? ''),
            'address' => $address,
            'city' => $city,
            'pincode' => trim($_POST['pincode'] ?? ''),
            'payment' => $payment,
            'delivery_day' => $deliveryDay,
        ];
        if ($errors) {
            gk_set_errors($errors, $old);
            gk_safe_redirect('checkout.php');
        }
        $quote = gk_delivery_for_cart();
        if (empty($quote['ok'])) {
            gk_set_errors([$quote['message'] !== '' ? $quote['message'] : 'The delivery charge could not be calculated.'], $old);
            gk_safe_redirect('checkout.php');
        }
        $totals = [
            'subtotal' => round((float) $quote['subtotal'], 2),
            'delivery' => round((float) $quote['charge'], 2),
            'total' => round((float) $quote['total'], 2),
        ];
        if (abs(($totals['subtotal'] + $totals['delivery']) - $totals['total']) > 0.001 || $totals['total'] <= 0) {
            gk_set_errors(['The order total could not be confirmed.'], $old);
            gk_safe_redirect('checkout.php');
        }
        $snapshot = [];
        foreach ($items as $item) {
            $snapshot[] = [
                'id' => (int) $item['product']['id'],
                'name' => $item['product']['name'],
                'image' => $item['product']['image'],
                'size' => $item['size'],
                'qty' => $item['qty'],
                'price' => $item['product']['price'],
                'line' => $item['line'],
            ];
        }
        $offset = $deliveryDay === 'later' ? '+2 days' : '+1 day';
        $saved = false;
        $orderId = '';
        for ($attempt = 0; $attempt < 3 && !$saved; $attempt++) {
            $orderId = 'GK' . date('ymd') . random_int(1000, 9999);
            $record = [
                'id' => $orderId,
                'items' => $snapshot,
                'totals' => $totals,
                'name' => $name,
                'phone' => $phone,
                'address' => $address,
                'city' => $city,
                'pincode' => $pincode,
                'payment' => $payment,
                'payment_status' => $payment === 'upi' ? 'pending' : 'not_required',
                'customer_email' => gk_user()['email'] ?? '',
                'status' => 'pending',
                'note' => '',
                'delivery_label' => date('l, d M Y', strtotime($offset)),
                'delivery' => [
                    'customer_latitude' => $quote['latitude'],
                    'customer_longitude' => $quote['longitude'],
                    'shop_id' => $quote['shop_id'],
                    'shop_name' => $quote['shop_name'],
                    'shop_address' => $quote['shop_address'],
                    'shop_latitude' => $quote['shop_latitude'],
                    'shop_longitude' => $quote['shop_longitude'],
                    'distance_km' => $quote['distance_km'],
                    'billable_km' => $quote['billable_km'],
                    'rate' => $quote['rate'],
                ],
                'placed_on' => date('d M Y, h:i A'),
                'created_at' => date('c'),
            ];
            $saved = gk_save_order($record);
        }
        if (!$saved) {
            gk_set_errors(['The order could not be saved. Please try again.'], $old);
            gk_safe_redirect('checkout.php');
        }
        $member = gk_current_member();
        if ($member) {
            $memberPhone = gk_normalize_member_phone($phone);
            $updates = [];
            if ($memberPhone !== '' && trim((string) ($member['phone'] ?? '')) !== $memberPhone) {
                $updates['phone'] = $memberPhone;
            }
            if ($updates) {
                gk_update_member((int) $member['id'], $updates);
            }
        }
        // WhatsApp must never affect order success / payment flow.
        gk_whatsapp_notify_order_saved($orderId);
        $_SESSION['last_order'] = $record;
        $_SESSION['gk_pay_orders'][$orderId] = true;
        $_SESSION['gk_checkout_done'][$token] = ['id' => $orderId, 'payment' => $payment];
        unset($_SESSION['gk_checkout_token']);
        $_SESSION['cart'] = [];
        if ($payment === 'upi') {
            gk_safe_redirect('pay.php?order=' . rawurlencode($orderId));
        }
        gk_safe_redirect('checkout.php?placed=' . rawurlencode($orderId));
    }
}

gk_handle_request();
