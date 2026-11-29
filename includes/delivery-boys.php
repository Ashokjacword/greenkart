<?php
/**
 * Delivery boy accounts, order assignment, and secret delivery code verification.
 */

function gk_delivery_boy_from_row($row)
{
    return [
        'id' => (int) $row['id'],
        'name' => (string) $row['name'],
        'mobile' => (string) $row['mobile'],
        'email' => (string) ($row['email'] ?? ''),
        'username' => (string) $row['username'],
        'password' => (string) ($row['password_hash'] ?? ''),
        'image' => gk_safe_image($row['image'] ?? ''),
        'address' => (string) ($row['address'] ?? ''),
        'status' => (($row['status'] ?? '') === 'inactive') ? 'inactive' : 'active',
        'created_at' => gk_db_stamp($row['created_at'] ?? ''),
        'updated_at' => gk_db_stamp($row['updated_at'] ?? ''),
    ];
}

function gk_delivery_boys($status = null)
{
    $pdo = gk_db();
    if (!$pdo) {
        return [];
    }
    $sql = 'SELECT * FROM delivery_boys';
    $params = [];
    if ($status === 'active' || $status === 'inactive') {
        $sql .= ' WHERE status = ?';
        $params[] = $status;
    }
    $sql .= ' ORDER BY name ASC, id ASC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = [];
    foreach ($stmt->fetchAll() as $row) {
        $rows[] = gk_delivery_boy_from_row($row);
    }
    return $rows;
}

function gk_find_delivery_boy($id)
{
    $pdo = gk_db();
    if (!$pdo) {
        return null;
    }
    $stmt = $pdo->prepare('SELECT * FROM delivery_boys WHERE id = ?');
    $stmt->execute([(int) $id]);
    $row = $stmt->fetch();
    return $row ? gk_delivery_boy_from_row($row) : null;
}

function gk_find_delivery_boy_by_username($username)
{
    $pdo = gk_db();
    if (!$pdo) {
        return null;
    }
    $stmt = $pdo->prepare('SELECT * FROM delivery_boys WHERE username = ?');
    $stmt->execute([gk_clean_text($username, 60)]);
    $row = $stmt->fetch();
    return $row ? gk_delivery_boy_from_row($row) : null;
}

function gk_normalize_delivery_mobile($mobile)
{
    return gk_normalize_member_phone($mobile);
}

function gk_delivery_boy_username_taken($username, $ignoreId = 0)
{
    $pdo = gk_db();
    if (!$pdo) {
        return true;
    }
    $stmt = $pdo->prepare('SELECT id FROM delivery_boys WHERE username = ? AND id <> ? LIMIT 1');
    $stmt->execute([gk_clean_text($username, 60), (int) $ignoreId]);
    return (bool) $stmt->fetchColumn();
}

function gk_delivery_boy_mobile_taken($mobile, $ignoreId = 0)
{
    $pdo = gk_db();
    if (!$pdo) {
        return true;
    }
    $mobile = gk_normalize_delivery_mobile($mobile);
    if ($mobile === '') {
        return false;
    }
    $stmt = $pdo->prepare('SELECT id FROM delivery_boys WHERE mobile = ? AND id <> ? LIMIT 1');
    $stmt->execute([$mobile, (int) $ignoreId]);
    return (bool) $stmt->fetchColumn();
}

function gk_save_delivery_boy($data, $id = 0)
{
    $pdo = gk_db();
    if (!$pdo) {
        return false;
    }
    $id = (int) $id;
    $name = gk_clean_text($data['name'] ?? '', 80);
    $mobile = gk_normalize_delivery_mobile($data['mobile'] ?? '');
    $email = gk_clean_email($data['email'] ?? '');
    $username = strtolower(gk_clean_text($data['username'] ?? '', 60));
    $address = gk_clean_text($data['address'] ?? '', 255);
    $image = gk_safe_image($data['image'] ?? '');
    $status = (($data['status'] ?? '') === 'inactive') ? 'inactive' : 'active';
    $password = (string) ($data['password'] ?? '');

    if (strlen($name) < 2 || $mobile === '' || !preg_match('/^[a-z0-9._-]{3,60}$/', $username)) {
        return false;
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    if (gk_delivery_boy_username_taken($username, $id) || gk_delivery_boy_mobile_taken($mobile, $id)) {
        return false;
    }

    if ($id > 0) {
        $existing = gk_find_delivery_boy($id);
        if (!$existing) {
            return false;
        }
        if ($password !== '') {
            if (strlen($password) < 6) {
                return false;
            }
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare(
                'UPDATE delivery_boys
                 SET name = ?, mobile = ?, email = ?, username = ?, password_hash = ?, image = ?, address = ?, status = ?
                 WHERE id = ?'
            );
            return $stmt->execute([$name, $mobile, $email, $username, $hash, $image, $address, $status, $id]);
        }
        $stmt = $pdo->prepare(
            'UPDATE delivery_boys
             SET name = ?, mobile = ?, email = ?, username = ?, image = ?, address = ?, status = ?
             WHERE id = ?'
        );
        return $stmt->execute([$name, $mobile, $email, $username, $image, $address, $status, $id]);
    }

    if (strlen($password) < 6) {
        return false;
    }
    $stmt = $pdo->prepare(
        'INSERT INTO delivery_boys (name, mobile, email, username, password_hash, image, address, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $ok = $stmt->execute([
        $name,
        $mobile,
        $email,
        $username,
        password_hash($password, PASSWORD_DEFAULT),
        $image,
        $address,
        $status,
    ]);
    return $ok ? (int) $pdo->lastInsertId() : false;
}

function gk_delivery_boy_session()
{
    $boy = $_SESSION['gk_delivery_boy'] ?? null;
    return is_array($boy) ? $boy : null;
}

function gk_delivery_boy_user()
{
    $session = gk_delivery_boy_session();
    if (!$session || empty($session['id'])) {
        return null;
    }
    $boy = gk_find_delivery_boy((int) $session['id']);
    if (!$boy || $boy['status'] !== 'active') {
        unset($_SESSION['gk_delivery_boy']);
        return null;
    }
    return $boy;
}

function gk_delivery_boy_login($username, $password)
{
    $boy = gk_find_delivery_boy_by_username($username);
    if (!$boy || $boy['status'] !== 'active') {
        return null;
    }
    if (!password_verify((string) $password, (string) $boy['password'])) {
        return null;
    }
    session_regenerate_id(true);
    $_SESSION['gk_delivery_boy'] = [
        'id' => (int) $boy['id'],
        'name' => $boy['name'],
        'username' => $boy['username'],
    ];
    return $boy;
}

function gk_delivery_boy_logout()
{
    unset($_SESSION['gk_delivery_boy']);
}

function gk_delivery_boy_require()
{
    $boy = gk_delivery_boy_user();
    if (!$boy) {
        gk_safe_redirect('login.php');
    }
    return $boy;
}

function gk_delivery_otp_key()
{
    static $key = null;
    if ($key !== null) {
        return $key;
    }
    $material = 'greenkart-delivery-otp-v1|' . GK_DB_NAME . '|' . GK_DB_USER . '|' . GK_DB_PASS;
    $key = hash('sha256', $material, true);
    return $key;
}

function gk_delivery_otp_encrypt($code)
{
    $key = gk_delivery_otp_key();
    $iv = random_bytes(12);
    $tag = '';
    $cipher = openssl_encrypt($code, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
    if ($cipher === false || $tag === '') {
        return '';
    }
    return base64_encode($iv . $tag . $cipher);
}

function gk_delivery_otp_decrypt($blob)
{
    $raw = base64_decode((string) $blob, true);
    if ($raw === false || strlen($raw) < 29) {
        return '';
    }
    $iv = substr($raw, 0, 12);
    $tag = substr($raw, 12, 16);
    $cipher = substr($raw, 28);
    $plain = openssl_decrypt($cipher, 'aes-256-gcm', gk_delivery_otp_key(), OPENSSL_RAW_DATA, $iv, $tag);
    return is_string($plain) ? $plain : '';
}

function gk_delivery_generate_code()
{
    return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
}

function gk_delivery_ensure_secret($orderDbId, $forceNew = false)
{
    $pdo = gk_db();
    $orderDbId = (int) $orderDbId;
    if (!$pdo || $orderDbId < 1) {
        return false;
    }
    if (!$forceNew) {
        $stmt = $pdo->prepare('SELECT order_id FROM order_delivery_secrets WHERE order_id = ?');
        $stmt->execute([$orderDbId]);
        if ($stmt->fetchColumn()) {
            return true;
        }
    }
    $code = gk_delivery_generate_code();
    $cipher = gk_delivery_otp_encrypt($code);
    if ($cipher === '') {
        return false;
    }
    $hash = password_hash($code, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare(
        'INSERT INTO order_delivery_secrets (order_id, code_cipher, code_hash, verified_at)
         VALUES (?, ?, ?, NULL)
         ON DUPLICATE KEY UPDATE code_cipher = VALUES(code_cipher), code_hash = VALUES(code_hash), verified_at = NULL, created_at = CURRENT_TIMESTAMP'
    );
    return $stmt->execute([$orderDbId, $cipher, $hash]);
}

function gk_delivery_reveal_code_for_member($member, $orderCode)
{
    $order = gk_member_find_order($member, $orderCode);
    if (!$order) {
        return ['ok' => false, 'message' => 'Order not found.'];
    }
    if (($order['status'] ?? '') === 'cancelled') {
        return ['ok' => false, 'message' => 'This order is cancelled.'];
    }
    if (($order['status'] ?? '') === 'delivered') {
        return ['ok' => false, 'message' => 'This order is already delivered.'];
    }
    $assignment = gk_delivery_active_assignment_for_order((int) ($order['db_id'] ?? 0));
    if (!$assignment) {
        return ['ok' => false, 'message' => 'A delivery boy has not been assigned yet.'];
    }
    $pdo = gk_db();
    if (!$pdo) {
        return ['ok' => false, 'message' => 'Service unavailable.'];
    }
    $stmt = $pdo->prepare('SELECT code_cipher FROM order_delivery_secrets WHERE order_id = ?');
    $stmt->execute([(int) $order['db_id']]);
    $cipher = (string) ($stmt->fetchColumn() ?: '');
    if ($cipher === '') {
        if (!gk_delivery_ensure_secret((int) $order['db_id'])) {
            return ['ok' => false, 'message' => 'Delivery code is not ready yet.'];
        }
        $stmt->execute([(int) $order['db_id']]);
        $cipher = (string) ($stmt->fetchColumn() ?: '');
    }
    $code = gk_delivery_otp_decrypt($cipher);
    if (!preg_match('/^\d{6}$/', $code)) {
        return ['ok' => false, 'message' => 'Delivery code could not be loaded.'];
    }
    return ['ok' => true, 'code' => $code];
}

function gk_delivery_active_assignment_for_order($orderDbId)
{
    $pdo = gk_db();
    if (!$pdo) {
        return null;
    }
    $stmt = $pdo->prepare(
        "SELECT a.*, b.name AS boy_name, b.mobile AS boy_mobile, b.username AS boy_username, b.status AS boy_status
         FROM delivery_assignments a
         JOIN delivery_boys b ON b.id = a.delivery_boy_id
         WHERE a.order_id = ? AND a.assignment_status = 'active'
         ORDER BY a.id DESC LIMIT 1"
    );
    $stmt->execute([(int) $orderDbId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function gk_delivery_assignment_history_for_order($orderDbId)
{
    $pdo = gk_db();
    if (!$pdo) {
        return [];
    }
    $stmt = $pdo->prepare(
        "SELECT a.*, b.name AS boy_name, b.mobile AS boy_mobile, b.username AS boy_username
         FROM delivery_assignments a
         JOIN delivery_boys b ON b.id = a.delivery_boy_id
         WHERE a.order_id = ?
         ORDER BY a.id DESC"
    );
    $stmt->execute([(int) $orderDbId]);
    return $stmt->fetchAll() ?: [];
}

function gk_delivery_order_assignable($order)
{
    if (!$order) {
        return false;
    }
    $status = (string) ($order['status'] ?? '');
    if (in_array($status, ['delivered', 'cancelled'], true)) {
        return false;
    }
    if (($order['payment_status'] ?? '') === 'rejected') {
        return false;
    }
    return true;
}

function gk_delivery_assign_order($orderCode, $deliveryBoyId, $adminId = null)
{
    $pdo = gk_db();
    $order = gk_find_order($orderCode);
    $boy = gk_find_delivery_boy($deliveryBoyId);
    if (!$pdo || !$order || !$boy) {
        return ['ok' => false, 'message' => 'Order or delivery boy not found.'];
    }
    if ($boy['status'] !== 'active') {
        return ['ok' => false, 'message' => 'Choose an active delivery boy.'];
    }
    if (!gk_delivery_order_assignable($order)) {
        return ['ok' => false, 'message' => 'This order cannot be assigned for delivery.'];
    }
    $orderDbId = (int) ($order['db_id'] ?? 0);
    if ($orderDbId < 1) {
        return ['ok' => false, 'message' => 'Invalid order.'];
    }

    $current = gk_delivery_active_assignment_for_order($orderDbId);
    if ($current && (int) $current['delivery_boy_id'] === (int) $boy['id']) {
        return ['ok' => true, 'message' => 'Order is already assigned to this delivery boy.'];
    }

    try {
        $pdo->beginTransaction();
        if ($current) {
            $close = $pdo->prepare(
                "UPDATE delivery_assignments SET assignment_status = 'reassigned', updated_at = NOW() WHERE id = ? AND assignment_status = 'active'"
            );
            $close->execute([(int) $current['id']]);
        }
        $insert = $pdo->prepare(
            'INSERT INTO delivery_assignments (order_id, delivery_boy_id, assigned_by_admin_id, assignment_status, assigned_at)
             VALUES (?, ?, ?, \'active\', NOW())'
        );
        $insert->execute([
            $orderDbId,
            (int) $boy['id'],
            $adminId ? (int) $adminId : null,
        ]);
        if (!gk_delivery_ensure_secret($orderDbId, false)) {
            throw new RuntimeException('Could not create delivery secret code.');
        }
        $newStatus = (string) ($order['status'] ?? 'pending');
        if (in_array($newStatus, ['pending', 'confirmed'], true)) {
            $newStatus = 'packed';
        }
        if ($newStatus !== (string) ($order['status'] ?? '')) {
            $upd = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ? AND status NOT IN (\'delivered\', \'cancelled\')');
            $upd->execute([$newStatus, $orderDbId]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'message' => 'Could not assign the order.'];
    }

    return [
        'ok' => true,
        'message' => 'Order assigned to ' . $boy['name'] . '.',
        'boy' => $boy,
        'status' => $newStatus ?? ($order['status'] ?? ''),
    ];
}

function gk_delivery_boy_orders($deliveryBoyId, $mode = 'active')
{
    $pdo = gk_db();
    if (!$pdo) {
        return [];
    }
    $sql = "SELECT o.*, a.id AS assignment_id, a.assignment_status, a.assigned_at, a.started_at, a.completed_at,
                   a.verify_attempts, a.locked_until
            FROM delivery_assignments a
            JOIN orders o ON o.id = a.order_id
            WHERE a.delivery_boy_id = ?";
    if ($mode === 'completed') {
        $sql .= " AND a.assignment_status = 'completed'";
    } elseif ($mode === 'active') {
        $sql .= " AND a.assignment_status = 'active' AND o.status <> 'cancelled'";
    }
    $sql .= ' ORDER BY a.assigned_at DESC, o.id DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([(int) $deliveryBoyId]);
    $rows = $stmt->fetchAll();
    if (!$rows) {
        return [];
    }
    $items = gk_order_items_for(array_column($rows, 'id'));
    $orders = [];
    foreach ($rows as $row) {
        $order = gk_order_from_row($row, $items[(int) $row['id']] ?? []);
        $order['assignment_id'] = (int) $row['assignment_id'];
        $order['assignment_status'] = (string) $row['assignment_status'];
        $order['assigned_at'] = gk_db_stamp($row['assigned_at'] ?? '');
        $order['started_at'] = gk_db_stamp($row['started_at'] ?? '');
        $order['completed_at'] = gk_db_stamp($row['completed_at'] ?? '');
        $order['verify_attempts'] = (int) ($row['verify_attempts'] ?? 0);
        $order['locked_until'] = (string) ($row['locked_until'] ?? '');
        $orders[] = $order;
    }
    return $orders;
}

function gk_delivery_boy_find_order($deliveryBoyId, $orderCode)
{
    foreach (gk_delivery_boy_orders($deliveryBoyId, 'all') as $order) {
        if (($order['id'] ?? '') === (string) $orderCode) {
            return $order;
        }
    }
    // Explicit query covering active + completed for this boy only.
    $pdo = gk_db();
    if (!$pdo) {
        return null;
    }
    $stmt = $pdo->prepare(
        "SELECT o.*, a.id AS assignment_id, a.assignment_status, a.assigned_at, a.started_at, a.completed_at,
                a.verify_attempts, a.locked_until
         FROM delivery_assignments a
         JOIN orders o ON o.id = a.order_id
         WHERE a.delivery_boy_id = ? AND o.order_code = ?
           AND a.assignment_status IN ('active', 'completed')
         ORDER BY a.id DESC LIMIT 1"
    );
    $stmt->execute([(int) $deliveryBoyId, (string) $orderCode]);
    $row = $stmt->fetch();
    if (!$row) {
        return null;
    }
    $items = gk_order_items_for([(int) $row['id']]);
    $order = gk_order_from_row($row, $items[(int) $row['id']] ?? []);
    $order['assignment_id'] = (int) $row['assignment_id'];
    $order['assignment_status'] = (string) $row['assignment_status'];
    $order['assigned_at'] = gk_db_stamp($row['assigned_at'] ?? '');
    $order['started_at'] = gk_db_stamp($row['started_at'] ?? '');
    $order['completed_at'] = gk_db_stamp($row['completed_at'] ?? '');
    $order['verify_attempts'] = (int) ($row['verify_attempts'] ?? 0);
    $order['locked_until'] = (string) ($row['locked_until'] ?? '');
    return $order;
}

function gk_delivery_boy_dashboard_stats($deliveryBoyId)
{
    $active = gk_delivery_boy_orders($deliveryBoyId, 'active');
    $completed = gk_delivery_boy_orders($deliveryBoyId, 'completed');
    $pending = 0;
    $out = 0;
    $deliveredToday = 0;
    $today = date('Y-m-d');
    foreach ($active as $order) {
        $status = (string) ($order['status'] ?? '');
        if ($status === 'shipped') {
            $out++;
        } else {
            $pending++;
        }
    }
    foreach ($completed as $order) {
        $stamp = $order['completed_at'] !== '' ? $order['completed_at'] : ($order['created_at'] ?? '');
        if ($stamp !== '' && strpos($stamp, $today) === 0) {
            $deliveredToday++;
        } elseif ($stamp !== '') {
            $ts = strtotime($stamp);
            if ($ts && date('Y-m-d', $ts) === $today) {
                $deliveredToday++;
            }
        }
    }
    return [
        'assigned' => count($active),
        'pending' => $pending,
        'out' => $out,
        'delivered_today' => $deliveredToday,
        'completed_total' => count($completed),
    ];
}

function gk_delivery_start_out_for_delivery($deliveryBoyId, $orderCode)
{
    $pdo = gk_db();
    $order = gk_delivery_boy_find_order($deliveryBoyId, $orderCode);
    if (!$pdo || !$order) {
        return ['ok' => false, 'message' => 'Order not found.'];
    }
    if (($order['assignment_status'] ?? '') !== 'active') {
        return ['ok' => false, 'message' => 'This assignment is not active.'];
    }
    if (in_array(($order['status'] ?? ''), ['delivered', 'cancelled'], true)) {
        return ['ok' => false, 'message' => 'This order cannot be started.'];
    }
    try {
        $pdo->beginTransaction();
        $upd = $pdo->prepare(
            "UPDATE orders SET status = 'shipped' WHERE id = ? AND status NOT IN ('delivered', 'cancelled')"
        );
        $upd->execute([(int) $order['db_id']]);
        $asg = $pdo->prepare(
            "UPDATE delivery_assignments SET started_at = COALESCE(started_at, NOW()), updated_at = NOW()
             WHERE id = ? AND delivery_boy_id = ? AND assignment_status = 'active'"
        );
        $asg->execute([(int) $order['assignment_id'], (int) $deliveryBoyId]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'message' => 'Could not update delivery status.'];
    }
    if (function_exists('gk_whatsapp_notify_delivery_status')) {
        try {
            gk_whatsapp_notify_delivery_status($orderCode, 'shipped');
        } catch (Throwable $e) {
            // Never block delivery flow.
        }
    }
    return ['ok' => true, 'message' => 'Order marked out for delivery.'];
}

function gk_delivery_verify_and_complete($deliveryBoyId, $orderCode, $code)
{
    $pdo = gk_db();
    $order = gk_delivery_boy_find_order($deliveryBoyId, $orderCode);
    if (!$pdo || !$order) {
        return ['ok' => false, 'message' => 'Order not found.'];
    }
    if (($order['assignment_status'] ?? '') !== 'active') {
        return ['ok' => false, 'message' => 'This assignment is not active.'];
    }
    if (($order['status'] ?? '') === 'delivered') {
        return ['ok' => false, 'message' => 'This order is already delivered.'];
    }
    if (($order['status'] ?? '') === 'cancelled') {
        return ['ok' => false, 'message' => 'This order is cancelled.'];
    }

    $code = preg_replace('/\D+/', '', (string) $code);
    if (!preg_match('/^\d{6}$/', $code)) {
        return ['ok' => false, 'message' => 'Enter the 6-digit delivery code.'];
    }

    $lockedUntil = (string) ($order['locked_until'] ?? '');
    if ($lockedUntil !== '' && strtotime($lockedUntil) > time()) {
        $mins = max(1, (int) ceil((strtotime($lockedUntil) - time()) / 60));
        return ['ok' => false, 'message' => 'Too many incorrect attempts. Try again in about ' . $mins . ' minute(s).'];
    }

    $stmt = $pdo->prepare('SELECT code_cipher, code_hash, verified_at FROM order_delivery_secrets WHERE order_id = ?');
    $stmt->execute([(int) $order['db_id']]);
    $secret = $stmt->fetch();
    if (!$secret) {
        return ['ok' => false, 'message' => 'Delivery code is not available for this order.'];
    }

    $plain = gk_delivery_otp_decrypt((string) $secret['code_cipher']);
    $match = ($plain !== '' && hash_equals($plain, $code))
        || password_verify($code, (string) $secret['code_hash']);

    if (!$match) {
        $attempts = (int) ($order['verify_attempts'] ?? 0) + 1;
        $lockSql = '';
        $params = [$attempts];
        if ($attempts >= 5) {
            $lockSql = ', locked_until = DATE_ADD(NOW(), INTERVAL 15 MINUTE)';
            $attempts = 0;
            $params = [0];
        }
        $fail = $pdo->prepare(
            'UPDATE delivery_assignments SET verify_attempts = ?' . $lockSql . ', updated_at = NOW()
             WHERE id = ? AND delivery_boy_id = ? AND assignment_status = \'active\''
        );
        $params[] = (int) $order['assignment_id'];
        $params[] = (int) $deliveryBoyId;
        $fail->execute($params);
        return ['ok' => false, 'message' => 'Incorrect delivery code. Please try again.'];
    }

    try {
        $pdo->beginTransaction();
        $lock = $pdo->prepare(
            "SELECT id, status FROM orders WHERE id = ? AND status NOT IN ('delivered', 'cancelled') FOR UPDATE"
        );
        $lock->execute([(int) $order['db_id']]);
        $lockedOrder = $lock->fetch();
        if (!$lockedOrder) {
            throw new RuntimeException('Order already completed or cancelled.');
        }
        $asgLock = $pdo->prepare(
            "SELECT id FROM delivery_assignments
             WHERE id = ? AND delivery_boy_id = ? AND assignment_status = 'active' FOR UPDATE"
        );
        $asgLock->execute([(int) $order['assignment_id'], (int) $deliveryBoyId]);
        if (!$asgLock->fetch()) {
            throw new RuntimeException('Assignment is no longer active.');
        }
        $pdo->prepare("UPDATE orders SET status = 'delivered' WHERE id = ?")->execute([(int) $order['db_id']]);
        $pdo->prepare(
            "UPDATE delivery_assignments
             SET assignment_status = 'completed', completed_at = NOW(), verify_attempts = 0, locked_until = NULL, updated_at = NOW()
             WHERE id = ?"
        )->execute([(int) $order['assignment_id']]);
        $pdo->prepare(
            'UPDATE order_delivery_secrets SET verified_at = NOW() WHERE order_id = ?'
        )->execute([(int) $order['db_id']]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'message' => 'Could not complete delivery. Please try again.'];
    }

    if (function_exists('gk_whatsapp_notify_delivery_status')) {
        try {
            gk_whatsapp_notify_delivery_status($orderCode, 'delivered');
        } catch (Throwable $e) {
            // Never block delivery completion.
        }
    }

    return ['ok' => true, 'message' => 'Delivery completed successfully.'];
}

function gk_delivery_maps_url($order)
{
    $lat = $order['customer_latitude'] ?? null;
    $lng = $order['customer_longitude'] ?? null;
    if ($lat !== null && $lng !== null && $lat !== '' && $lng !== '') {
        return 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($lat . ',' . $lng);
    }
    $address = trim(($order['address'] ?? '') . ', ' . ($order['city'] ?? '') . ' ' . ($order['pincode'] ?? ''));
    if ($address === ',' || trim($address) === '') {
        return '';
    }
    return 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($address);
}

function gk_delivery_phone_href($phone)
{
    $digits = preg_replace('/\D+/', '', (string) $phone);
    if ($digits === '') {
        return '';
    }
    if (strlen($digits) === 10) {
        $digits = '91' . $digits;
    }
    return 'tel:+' . $digits;
}

function gk_delivery_history_rows($filters = [])
{
    $pdo = gk_db();
    if (!$pdo) {
        return [];
    }
    $sql = "SELECT a.*, o.order_code, o.customer_name, o.phone, o.total, o.status AS order_status, o.payment, o.payment_status,
                   b.name AS boy_name, b.mobile AS boy_mobile, b.username AS boy_username
            FROM delivery_assignments a
            JOIN orders o ON o.id = a.order_id
            JOIN delivery_boys b ON b.id = a.delivery_boy_id
            WHERE 1=1";
    $params = [];
    $q = trim((string) ($filters['q'] ?? ''));
    if ($q !== '') {
        $sql .= ' AND (o.order_code LIKE ? OR o.customer_name LIKE ? OR b.name LIKE ? OR b.username LIKE ?)';
        $like = '%' . $q . '%';
        array_push($params, $like, $like, $like, $like);
    }
    $status = (string) ($filters['status'] ?? '');
    if (in_array($status, ['active', 'reassigned', 'completed', 'cancelled'], true)) {
        $sql .= ' AND a.assignment_status = ?';
        $params[] = $status;
    }
    $boyId = (int) ($filters['boy_id'] ?? 0);
    if ($boyId > 0) {
        $sql .= ' AND a.delivery_boy_id = ?';
        $params[] = $boyId;
    }
    $sql .= ' ORDER BY a.assigned_at DESC, a.id DESC LIMIT 300';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll() ?: [];
}

function gk_delivery_assignable_orders()
{
    $rows = [];
    foreach (gk_orders() as $order) {
        if (!gk_delivery_order_assignable($order)) {
            continue;
        }
        $assignment = gk_delivery_active_assignment_for_order((int) ($order['db_id'] ?? 0));
        $order['active_assignment'] = $assignment;
        $rows[] = $order;
    }
    return $rows;
}
