<?php

function gk_upi_settings()
{
    $content = gk_site_content();
    $id = strtolower(trim((string) ($content['upi_id'] ?? '')));
    $payee = gk_clean_text($content['upi_payee'] ?? 'GreenKart', 50);
    $note = gk_clean_text($content['upi_note'] ?? 'GreenKart order', 60);
    if ($payee === '') {
        $payee = 'GreenKart';
    }
    if ($note === '') {
        $note = 'GreenKart order';
    }
    return [
        'upi_id' => gk_upi_id_valid($id) ? $id : '',
        'upi_payee' => $payee,
        'upi_note' => $note,
        'upi_gpay' => (int) ($content['upi_gpay'] ?? 1) === 1,
        'upi_phonepe' => (int) ($content['upi_phonepe'] ?? 1) === 1,
        'upi_paytm' => (int) ($content['upi_paytm'] ?? 1) === 1,
        'upi_other' => (int) ($content['upi_other'] ?? 1) === 1,
        'upi_qr' => (int) ($content['upi_qr'] ?? 1) === 1,
    ];
}

function gk_upi_id_valid($id)
{
    return (bool) preg_match('/^[a-z0-9.\-_]{2,256}@[a-z][a-z0-9.\-]{1,63}$/', strtolower(trim((string) $id)));
}

function gk_upi_amount($order)
{
    $amount = round((float) ($order['totals']['total'] ?? 0), 2);
    if ($amount <= 0 || $amount > 1000000) {
        return '';
    }
    return number_format($amount, 2, '.', '');
}

function gk_upi_reference($orderId)
{
    $orderId = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $orderId));
    if (!preg_match('/^GK[0-9]{8,16}$/', $orderId)) {
        return '';
    }
    return $orderId;
}

function gk_upi_note_for($settings, $orderId)
{
    $note = preg_replace('/[^A-Za-z0-9 .\-]/', '', (string) ($settings['upi_note'] ?? 'GreenKart order'));
    $note = trim(preg_replace('/\s+/', ' ', $note . ' ' . $orderId));
    if (function_exists('mb_substr')) {
        return mb_substr($note, 0, 80);
    }
    return substr($note, 0, 80);
}

function gk_upi_query($order, $mode)
{
    $settings = gk_upi_settings();
    $amount = gk_upi_amount($order);
    $reference = gk_upi_reference($order['id'] ?? '');
    if ($settings['upi_id'] === '' || $amount === '' || $reference === '') {
        return '';
    }
    $params = [
        'pa' => $settings['upi_id'],
        'pn' => $settings['upi_payee'],
        'am' => $amount,
        'cu' => 'INR',
        'tn' => gk_upi_note_for($settings, $reference),
        'tr' => $reference,
        'mode' => $mode === '01' ? '01' : '04',
    ];
    $parts = [];
    foreach ($params as $key => $value) {
        $parts[] = rawurlencode($key) . '=' . rawurlencode($value);
    }
    return implode('&', $parts);
}

function gk_upi_uri($order, $mode = '04')
{
    $query = gk_upi_query($order, $mode);
    return $query === '' ? '' : 'upi://pay?' . $query;
}

function gk_upi_static_uri()
{
    $settings = gk_upi_settings();
    if ($settings['upi_id'] === '') {
        return '';
    }
    $params = [
        'pa' => $settings['upi_id'],
        'pn' => $settings['upi_payee'],
        'cu' => 'INR',
    ];
    $parts = [];
    foreach ($params as $key => $value) {
        $parts[] = rawurlencode($key) . '=' . rawurlencode($value);
    }
    return 'upi://pay?' . implode('&', $parts);
}

function gk_upi_pay_url($orderId, $missing = '')
{
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/pay.php'));
    $dir = str_replace('\\', '/', dirname($script));
    if (substr($dir, -6) === '/admin') {
        $dir = dirname($dir);
    }
    if ($dir === '/' || $dir === '.' || $dir === '\\') {
        $dir = '';
    } elseif ($dir !== '' && $dir[0] !== '/') {
        $dir = '/' . $dir;
    }
    $url = ($https ? 'https://' : 'http://') . $host . rtrim($dir, '/') . '/pay.php?order=' . rawurlencode((string) $orderId);
    if (in_array($missing, ['gpay', 'phonepe', 'paytm', 'other'], true)) {
        $url .= '&missing=' . $missing;
    }
    return $url;
}

function gk_upi_links($order)
{
    $query = gk_upi_query($order, '04');
    if ($query === '') {
        return [];
    }
    $reference = gk_upi_reference($order['id'] ?? '');
    $apps = [
        'gpay' => [
            'label' => 'Google Pay',
            'package' => 'com.google.android.apps.nbu.paisa.user',
            'ios' => 'gpay://upi/pay?' . $query,
        ],
        'phonepe' => [
            'label' => 'PhonePe',
            'package' => 'com.phonepe.app',
            'ios' => 'upi://pay?' . $query,
        ],
        'paytm' => [
            'label' => 'Paytm',
            'package' => 'net.one97.paytm',
            'ios' => 'upi://pay?' . $query,
        ],
        'other' => [
            'label' => 'Other UPI apps',
            'package' => '',
            'ios' => 'upi://pay?' . $query,
        ],
    ];
    $links = [];
    foreach ($apps as $key => $app) {
        if ($app['package'] === '') {
            $android = 'upi://pay?' . $query;
        } else {
            $fallback = rawurlencode(gk_upi_pay_url($reference, $key));
            $android = 'intent://pay?' . $query . '#Intent;scheme=upi;package=' . $app['package'] . ';S.browser_fallback_url=' . $fallback . ';end';
        }
        $links[$key] = [
            'label' => $app['label'],
            'android' => $android,
            'ios' => $app['ios'],
        ];
    }
    return $links;
}

function gk_upi_device()
{
    $agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    if (preg_match('/Android/i', $agent)) {
        return 'android';
    }
    if (preg_match('/iPhone|iPad|iPod/i', $agent)) {
        return 'ios';
    }
    return 'desktop';
}

function gk_upi_qr_svg($uri)
{
    if ($uri === '' || !is_file(dirname(__DIR__) . '/vendor/autoload.php')) {
        return '';
    }
    require_once dirname(__DIR__) . '/vendor/autoload.php';
    $options = new chillerlan\QRCode\QROptions([
        'outputType' => chillerlan\QRCode\QRCode::OUTPUT_MARKUP_SVG,
        'eccLevel' => chillerlan\QRCode\QRCode::ECC_M,
        'scale' => 6,
        'addQuietzone' => true,
        'imageBase64' => false,
    ]);
    $svg = (new chillerlan\QRCode\QRCode($options))->render($uri);
    $svg = preg_replace('/<\?xml[^>]*>\s*/', '', (string) $svg);
    return is_string($svg) ? $svg : '';
}

function gk_customer_can_view_order($order)
{
    if (!is_array($order) || empty($order['id'])) {
        return false;
    }
    if (!empty($_SESSION['gk_pay_orders'][$order['id']])) {
        return true;
    }
    $user = function_exists('gk_user') ? gk_user() : null;
    $email = strtolower((string) ($order['customer_email'] ?? ''));
    return is_array($user) && $email !== '' && strtolower((string) ($user['email'] ?? '')) === $email;
}

function gk_payment_status_label($status)
{
    $labels = [
        'not_required' => 'Not required',
        'pending' => 'Pending payment',
        'submitted' => 'Reference submitted',
        'paid' => 'Paid',
        'rejected' => 'Not matched',
    ];
    return $labels[$status] ?? 'Pending payment';
}
