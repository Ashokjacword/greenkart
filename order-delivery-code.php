<?php
require_once __DIR__ . '/includes/data.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Method not allowed.']);
    exit;
}

$member = gk_current_member();
if (!$member) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'message' => 'Please sign in.']);
    exit;
}

if (!gk_csrf_ok()) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'The form expired. Please refresh and try again.']);
    exit;
}

$orderCode = trim((string) ($_POST['order_id'] ?? ''));
$result = gk_delivery_reveal_code_for_member($member, $orderCode);
if (empty($result['ok'])) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => $result['message'] ?? 'Unable to reveal code.']);
    exit;
}

echo json_encode([
    'ok' => true,
    'code' => $result['code'],
    'message' => 'Share this code with the delivery boy only after you receive your order.',
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
