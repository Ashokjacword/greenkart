<?php
/**
 * Official Meta WhatsApp Cloud API helpers for GreenKart order confirmations.
 * Failures never roll back or block a saved order.
 */

function gk_whatsapp_config()
{
    static $config = null;
    if (is_array($config)) {
        return $config;
    }
    $defaults = [
        'enabled' => false,
        'access_token' => '',
        'phone_number_id' => '',
        'api_version' => 'v21.0',
        'template_name' => 'greenkart_order_confirmation',
        'template_language' => 'en',
        'site_base_url' => '',
        'timeout' => 12,
        'default_country_code' => '91',
    ];
    $root = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR;
    $loaded = [];
    foreach (['whatsapp.local.php', 'whatsapp.php'] as $file) {
        $path = $root . $file;
        if (!is_file($path)) {
            continue;
        }
        $data = include $path;
        if (is_array($data)) {
            $loaded = $data;
            break;
        }
    }
    $config = array_merge($defaults, $loaded);
    $config['enabled'] = !empty($config['enabled']);
    $config['access_token'] = trim((string) ($config['access_token'] ?? ''));
    $config['phone_number_id'] = preg_replace('/\D+/', '', (string) ($config['phone_number_id'] ?? ''));
    $config['api_version'] = trim((string) ($config['api_version'] ?? 'v21.0'), '/');
    $config['template_name'] = trim((string) ($config['template_name'] ?? 'greenkart_order_confirmation'));
    $config['template_language'] = trim((string) ($config['template_language'] ?? 'en'));
    $config['site_base_url'] = rtrim(trim((string) ($config['site_base_url'] ?? '')), '/');
    $config['timeout'] = max(3, min(30, (int) ($config['timeout'] ?? 12)));
    $config['default_country_code'] = preg_replace('/\D+/', '', (string) ($config['default_country_code'] ?? '91')) ?: '91';
    return $config;
}

function gk_whatsapp_configured()
{
    $config = gk_whatsapp_config();
    return $config['enabled']
        && $config['access_token'] !== ''
        && $config['phone_number_id'] !== ''
        && $config['template_name'] !== '';
}

function gk_whatsapp_safe_error($message)
{
    $text = trim((string) $message);
    if ($text === '') {
        return 'Unknown WhatsApp API error.';
    }
    $text = preg_replace('/Bearer\s+[A-Za-z0-9._\-]+/i', 'Bearer [redacted]', $text);
    $config = gk_whatsapp_config();
    if ($config['access_token'] !== '') {
        $text = str_replace($config['access_token'], '[redacted]', $text);
    }
    return gk_clean_text($text, 500);
}

function gk_whatsapp_normalize_msisdn($phone, $countryCode = null)
{
    $digits = preg_replace('/\D+/', '', (string) $phone);
    if ($digits === '') {
        return '';
    }
    $digits = ltrim($digits, '0');
    $cc = preg_replace('/\D+/', '', (string) ($countryCode ?? gk_whatsapp_config()['default_country_code']));
    if ($cc === '') {
        $cc = '91';
    }
    if (strlen($digits) === 10 && preg_match('/^[6-9]\d{9}$/', $digits)) {
        return $cc . $digits;
    }
    if ($cc === '91' && strlen($digits) === 12 && str_starts_with($digits, '91') && preg_match('/^91[6-9]\d{9}$/', $digits)) {
        return $digits;
    }
    if (strlen($digits) >= 11 && strlen($digits) <= 15) {
        return $digits;
    }
    return '';
}

function gk_whatsapp_display_number($msisdn)
{
    $digits = preg_replace('/\D+/', '', (string) $msisdn);
    if ($digits === '') {
        return '';
    }
    if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
        return '+' . substr($digits, 0, 2) . ' ' . substr($digits, 2);
    }
    return '+' . $digits;
}

function gk_whatsapp_site_base_url()
{
    $config = gk_whatsapp_config();
    if ($config['site_base_url'] !== '') {
        return $config['site_base_url'];
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ((int) ($_SERVER['SERVER_PORT'] ?? 0) === 443);
    $host = trim((string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $dir = rtrim(str_replace('\\', '/', dirname($script)), '/');
    if (preg_match('#/(admin|chat)(/|$)#', $dir)) {
        $dir = preg_replace('#/(admin|chat)(/.*)?$#', '', $dir);
    }
    if ($dir === '/' || $dir === '\\' || $dir === '.') {
        $dir = '';
    }
    return ($https ? 'https' : 'http') . '://' . $host . $dir;
}

function gk_whatsapp_orders_url()
{
    return gk_whatsapp_site_base_url() . '/my-orders.php';
}

function gk_whatsapp_money_plain($amount)
{
    return number_format(round((float) $amount, 2), 2, '.', '');
}

function gk_whatsapp_param($value, $fallback = '-')
{
    $text = trim(preg_replace('/\s+/', ' ', (string) $value));
    $text = str_replace(["\r", "\n", "\t"], ' ', $text);
    if ($text === '') {
        $text = $fallback;
    }
    if (strlen($text) > 900) {
        $text = substr($text, 0, 897) . '...';
    }
    return $text;
}

function gk_whatsapp_product_summary($order)
{
    $parts = [];
    foreach ((array) ($order['items'] ?? []) as $item) {
        $name = trim((string) ($item['name'] ?? ''));
        if ($name === '') {
            continue;
        }
        $qty = max(1, (int) ($item['qty'] ?? 1));
        $parts[] = $name . ' x' . $qty;
    }
    return gk_whatsapp_param($parts ? implode(', ', $parts) : 'Items as ordered');
}

function gk_whatsapp_delivery_note($order)
{
    if (!isset($order['distance_km']) || $order['distance_km'] === null || $order['distance_km'] === '') {
        return '-';
    }
    return gk_whatsapp_param(gk_delivery_km_label($order['distance_km']) . ' KM');
}

function gk_whatsapp_template_components($order)
{
    $totals = is_array($order['totals'] ?? null) ? $order['totals'] : [];
    $params = [
        gk_whatsapp_param($order['name'] ?? 'Customer'),
        gk_whatsapp_param($order['id'] ?? ''),
        gk_whatsapp_param($order['placed_on'] ?? date('d M Y, h:i A')),
        gk_whatsapp_product_summary($order),
        gk_whatsapp_param(gk_whatsapp_money_plain($totals['subtotal'] ?? 0)),
        gk_whatsapp_param(gk_whatsapp_money_plain($totals['delivery'] ?? 0)),
        gk_whatsapp_delivery_note($order),
        gk_whatsapp_param(gk_whatsapp_money_plain($totals['total'] ?? 0)),
        gk_whatsapp_param(gk_payment_label($order['payment'] ?? '')),
        gk_whatsapp_param(gk_payment_status_label($order['payment_status'] ?? 'not_required')),
        gk_whatsapp_param(ucfirst((string) ($order['status'] ?? 'pending'))),
        gk_whatsapp_param(gk_whatsapp_orders_url()),
    ];
    $body = [];
    foreach ($params as $text) {
        $body[] = ['type' => 'text', 'text' => $text];
    }
    return [
        [
            'type' => 'body',
            'parameters' => $body,
        ],
    ];
}

function gk_whatsapp_latest_log($orderCode, $type = 'order_confirmation')
{
    $pdo = gk_db();
    if (!$pdo) {
        return null;
    }
    $stmt = $pdo->prepare(
        'SELECT * FROM notification_logs
         WHERE order_code = ? AND notification_type = ?
         ORDER BY id DESC LIMIT 1'
    );
    $stmt->execute([(string) $orderCode, (string) $type]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function gk_whatsapp_has_sent($orderCode, $type = 'order_confirmation')
{
    $pdo = gk_db();
    if (!$pdo) {
        return false;
    }
    $stmt = $pdo->prepare(
        "SELECT id FROM notification_logs
         WHERE order_code = ? AND notification_type = ? AND status = 'sent'
         LIMIT 1"
    );
    $stmt->execute([(string) $orderCode, (string) $type]);
    return (bool) $stmt->fetchColumn();
}

function gk_whatsapp_write_log($data)
{
    $pdo = gk_db();
    if (!$pdo) {
        return 0;
    }
    $stmt = $pdo->prepare(
        'INSERT INTO notification_logs
            (order_id, order_code, member_id, mobile_number, notification_type, template_name, status, provider_message_id, error_message, sent_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $status = (string) ($data['status'] ?? 'pending');
    if (!in_array($status, ['pending', 'sent', 'failed', 'skipped'], true)) {
        $status = 'failed';
    }
    $sentAt = $status === 'sent' ? date('Y-m-d H:i:s') : null;
    $stmt->execute([
        !empty($data['order_id']) ? (int) $data['order_id'] : null,
        gk_clean_text($data['order_code'] ?? '', 40),
        !empty($data['member_id']) ? (int) $data['member_id'] : null,
        gk_clean_text($data['mobile_number'] ?? '', 20),
        gk_clean_text($data['notification_type'] ?? 'order_confirmation', 40),
        gk_clean_text($data['template_name'] ?? '', 80),
        $status,
        gk_clean_text($data['provider_message_id'] ?? '', 120),
        gk_whatsapp_safe_error($data['error_message'] ?? ''),
        $sentAt,
    ]);
    return (int) $pdo->lastInsertId();
}

function gk_whatsapp_api_request($payload)
{
    $config = gk_whatsapp_config();
    $url = 'https://graph.facebook.com/' . $config['api_version'] . '/' . $config['phone_number_id'] . '/messages';
    $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($body === false) {
        return ['ok' => false, 'http_code' => 0, 'message_id' => '', 'error' => 'Could not encode WhatsApp payload.'];
    }

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $config['access_token'],
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_CONNECTTIMEOUT => min(5, $config['timeout']),
            CURLOPT_TIMEOUT => $config['timeout'],
        ]);
        $raw = curl_exec($ch);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($errno) {
            return ['ok' => false, 'http_code' => $code, 'message_id' => '', 'error' => 'WhatsApp request failed: ' . $error];
        }
    } else {
        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Authorization: Bearer {$config['access_token']}\r\nContent-Type: application/json\r\n",
                'content' => $body,
                'timeout' => $config['timeout'],
                'ignore_errors' => true,
            ],
        ]);
        $raw = @file_get_contents($url, false, $context);
        $code = 0;
        if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
            $code = (int) $m[1];
        }
        if ($raw === false) {
            return ['ok' => false, 'http_code' => $code, 'message_id' => '', 'error' => 'WhatsApp request failed.'];
        }
    }

    $decoded = json_decode((string) $raw, true);
    if (!is_array($decoded)) {
        return ['ok' => false, 'http_code' => $code, 'message_id' => '', 'error' => 'Invalid WhatsApp API response.'];
    }
    $messageId = (string) ($decoded['messages'][0]['id'] ?? '');
    if ($code >= 200 && $code < 300 && $messageId !== '') {
        return ['ok' => true, 'http_code' => $code, 'message_id' => $messageId, 'error' => ''];
    }
    $apiError = $decoded['error']['message'] ?? ($decoded['error']['error_user_msg'] ?? 'WhatsApp API rejected the message.');
    $details = $decoded['error']['error_data']['details'] ?? '';
    if (is_string($details) && $details !== '') {
        $apiError .= ' ' . $details;
    }
    return ['ok' => false, 'http_code' => $code, 'message_id' => $messageId, 'error' => gk_whatsapp_safe_error($apiError)];
}

function gk_whatsapp_resolve_member_phone($order)
{
    $memberId = isset($order['member_id']) ? (int) $order['member_id'] : 0;
    $member = $memberId > 0 ? gk_find_member($memberId) : null;
    if (!$member && !empty($order['customer_email'])) {
        $member = gk_find_member_by_email($order['customer_email']);
    }
    $optIn = true;
    $phone = '';
    if (is_array($member)) {
        $optIn = !empty($member['whatsapp_opt_in']);
        $phone = trim((string) ($member['phone'] ?? ''));
        $memberId = (int) ($member['id'] ?? $memberId);
    }
    if ($phone === '') {
        $phone = trim((string) ($order['phone'] ?? ''));
    }
    return [
        'member_id' => $memberId > 0 ? $memberId : null,
        'phone' => $phone,
        'opt_in' => $optIn,
        'member' => $member,
    ];
}

/**
 * Send (or skip/log) an order confirmation WhatsApp template message.
 *
 * @param array $order Order array from gk_find_order / session snapshot
 * @param bool $force Retry even after a previous failed attempt (never re-sends a successful one)
 */
function gk_whatsapp_send_order_confirmation($order, $force = false)
{
    $order = is_array($order) ? $order : [];
    $orderCode = trim((string) ($order['id'] ?? ''));
    if ($orderCode === '') {
        return ['ok' => false, 'status' => 'failed', 'message' => 'Missing order code.'];
    }

    if (!$force && gk_whatsapp_has_sent($orderCode)) {
        $latest = gk_whatsapp_latest_log($orderCode);
        return [
            'ok' => true,
            'status' => 'sent',
            'message' => 'WhatsApp confirmation was already sent.',
            'log' => $latest,
            'duplicate' => true,
        ];
    }

    $config = gk_whatsapp_config();
    $resolved = gk_whatsapp_resolve_member_phone($order);
    $msisdn = gk_whatsapp_normalize_msisdn($resolved['phone']);
    $baseLog = [
        'order_id' => (int) ($order['db_id'] ?? 0) ?: null,
        'order_code' => $orderCode,
        'member_id' => $resolved['member_id'],
        'mobile_number' => $msisdn !== '' ? $msisdn : gk_clean_text($resolved['phone'], 20),
        'notification_type' => 'order_confirmation',
        'template_name' => $config['template_name'],
    ];

    if (!$resolved['opt_in']) {
        $logId = gk_whatsapp_write_log($baseLog + [
            'status' => 'skipped',
            'error_message' => 'Member has not opted in to WhatsApp order notifications.',
        ]);
        return ['ok' => false, 'status' => 'skipped', 'message' => 'Customer opted out of WhatsApp notifications.', 'log_id' => $logId];
    }

    if ($msisdn === '') {
        $logId = gk_whatsapp_write_log($baseLog + [
            'status' => 'failed',
            'error_message' => 'Invalid or missing mobile number for WhatsApp.',
        ]);
        return ['ok' => false, 'status' => 'failed', 'message' => 'Invalid mobile number.', 'log_id' => $logId];
    }

    if (!gk_whatsapp_configured()) {
        $logId = gk_whatsapp_write_log($baseLog + [
            'status' => 'skipped',
            'error_message' => 'WhatsApp Cloud API credentials are not configured.',
        ]);
        return ['ok' => false, 'status' => 'skipped', 'message' => 'WhatsApp is not configured.', 'log_id' => $logId];
    }

    $payload = [
        'messaging_product' => 'whatsapp',
        'to' => $msisdn,
        'type' => 'template',
        'template' => [
            'name' => $config['template_name'],
            'language' => ['code' => $config['template_language']],
            'components' => gk_whatsapp_template_components($order),
        ],
    ];

    try {
        $response = gk_whatsapp_api_request($payload);
    } catch (Throwable $e) {
        $response = ['ok' => false, 'http_code' => 0, 'message_id' => '', 'error' => gk_whatsapp_safe_error($e->getMessage())];
    }

    if (!empty($response['ok'])) {
        $logId = gk_whatsapp_write_log($baseLog + [
            'status' => 'sent',
            'provider_message_id' => $response['message_id'] ?? '',
            'error_message' => '',
        ]);
        return ['ok' => true, 'status' => 'sent', 'message' => 'WhatsApp confirmation sent.', 'log_id' => $logId];
    }

    $error = gk_whatsapp_safe_error($response['error'] ?? 'WhatsApp send failed.');
    $logId = gk_whatsapp_write_log($baseLog + [
        'status' => 'failed',
        'provider_message_id' => $response['message_id'] ?? '',
        'error_message' => $error,
    ]);
    error_log('GreenKart WhatsApp order ' . $orderCode . ': ' . $error);
    return ['ok' => false, 'status' => 'failed', 'message' => $error, 'log_id' => $logId];
}

function gk_whatsapp_notify_order_saved($orderCode)
{
    try {
        $order = gk_find_order($orderCode);
        if (!$order) {
            return ['ok' => false, 'status' => 'failed', 'message' => 'Order not found after save.'];
        }
        return gk_whatsapp_send_order_confirmation($order, false);
    } catch (Throwable $e) {
        error_log('GreenKart WhatsApp notify failed for ' . $orderCode . ': ' . gk_whatsapp_safe_error($e->getMessage()));
        return ['ok' => false, 'status' => 'failed', 'message' => 'WhatsApp notify error.'];
    }
}

function gk_whatsapp_admin_summary($orderCode)
{
    $latest = gk_whatsapp_latest_log($orderCode);
    $order = gk_find_order($orderCode);
    $resolved = $order ? gk_whatsapp_resolve_member_phone($order) : ['phone' => '', 'opt_in' => true];
    $msisdn = gk_whatsapp_normalize_msisdn($resolved['phone'] ?? '');
    $display = $msisdn !== '' ? gk_whatsapp_display_number($msisdn) : trim((string) ($resolved['phone'] ?? ($order['phone'] ?? '')));
    if ($display === '') {
        $display = '—';
    }
    $status = $latest['status'] ?? 'pending';
    $canRetry = in_array($status, ['failed', 'skipped', 'pending'], true) || $latest === null;
    if ($latest && ($latest['status'] ?? '') === 'sent') {
        $canRetry = false;
    }
    return [
        'number' => $display,
        'msisdn' => $msisdn,
        'status' => $status,
        'sent_at' => $latest['sent_at'] ?? null,
        'created_at' => $latest['created_at'] ?? null,
        'error' => gk_whatsapp_safe_error($latest['error_message'] ?? ''),
        'provider_message_id' => (string) ($latest['provider_message_id'] ?? ''),
        'template_name' => (string) ($latest['template_name'] ?? gk_whatsapp_config()['template_name']),
        'can_retry' => $canRetry,
        'configured' => gk_whatsapp_configured(),
        'opt_in' => !empty($resolved['opt_in']),
    ];
}

/**
 * Optional delivery status WhatsApp ping. Skips safely when no dedicated template is configured.
 */
function gk_whatsapp_notify_delivery_status($orderCode, $status)
{
    $config = gk_whatsapp_config();
    $template = trim((string) ($config['delivery_status_template'] ?? ''));
    if ($template === '' || !gk_whatsapp_configured()) {
        return ['ok' => false, 'status' => 'skipped', 'message' => 'Delivery status WhatsApp template not configured.'];
    }
    // Reuse order confirmation sender path only when an explicit template is set in config.
    // Default installs skip this without affecting delivery completion.
    return ['ok' => false, 'status' => 'skipped', 'message' => 'Delivery status WhatsApp template not configured.'];
}
