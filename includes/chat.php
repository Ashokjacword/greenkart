<?php

function gk_chat_admin_id($admin = null)
{
    if ($admin === null && function_exists('gk_admin_user')) {
        $admin = gk_admin_user();
    }
    if (!is_array($admin) || empty($admin['email'])) {
        return 0;
    }
    $pdo = gk_db();
    if (!$pdo) {
        return 0;
    }
    $stmt = $pdo->prepare('SELECT id FROM admins WHERE email = ?');
    $stmt->execute([gk_clean_email($admin['email'])]);
    return (int) $stmt->fetchColumn();
}

function gk_chat_json($payload, $status = 200)
{
    http_response_code((int) $status);
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    echo json_encode($payload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    exit;
}

function gk_chat_clean_message($value)
{
    $value = gk_clean_text($value, 1000);
    $value = preg_replace("/\n{3,}/", "\n\n", $value);
    return trim((string) $value);
}

function gk_chat_rate_ok($bucket, $limit = 8, $window = 30)
{
    $key = 'gk_chat_rate_' . $bucket;
    $now = time();
    $stamps = $_SESSION[$key] ?? [];
    if (!is_array($stamps)) {
        $stamps = [];
    }
    $stamps = array_values(array_filter($stamps, function ($stamp) use ($now, $window) {
        return is_int($stamp) && ($now - $stamp) < $window;
    }));
    if (count($stamps) >= $limit) {
        $_SESSION[$key] = $stamps;
        return false;
    }
    $stamps[] = $now;
    $_SESSION[$key] = $stamps;
    return true;
}

function gk_chat_is_online($stamp)
{
    $time = strtotime((string) $stamp);
    return $time && (time() - $time) <= 45;
}

function gk_chat_format_when($stamp)
{
    $time = strtotime((string) $stamp);
    if (!$time) {
        return '';
    }
    if (date('Y-m-d') === date('Y-m-d', $time)) {
        return date('g:i A', $time);
    }
    if (date('Y') === date('Y', $time)) {
        return date('d M, g:i A', $time);
    }
    return date('d M Y, g:i A', $time);
}

function gk_chat_message_row($row)
{
    return [
        'id' => (int) $row['id'],
        'conversation_id' => (int) $row['conversation_id'],
        'sender_type' => (string) $row['sender_type'],
        'sender_id' => (int) $row['sender_id'],
        'message' => (string) $row['message'],
        'is_read' => (int) $row['is_read'] === 1,
        'created_at' => (string) $row['created_at'],
        'time_label' => gk_chat_format_when($row['created_at'] ?? ''),
    ];
}

function gk_chat_conversation_for_member($memberId, $create = true)
{
    $pdo = gk_db();
    $memberId = (int) $memberId;
    if (!$pdo || $memberId < 1) {
        return null;
    }
    $stmt = $pdo->prepare('SELECT * FROM chat_conversations WHERE member_id = ?');
    $stmt->execute([$memberId]);
    $row = $stmt->fetch();
    if ($row) {
        return $row;
    }
    if (!$create) {
        return null;
    }
    try {
        $insert = $pdo->prepare(
            'INSERT INTO chat_conversations (member_id, status, last_message_at) VALUES (?, ?, NULL)'
        );
        $insert->execute([$memberId, 'open']);
    } catch (Throwable $e) {
        $stmt->execute([$memberId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }
    $stmt->execute([$memberId]);
    return $stmt->fetch() ?: null;
}

function gk_chat_get_conversation($id)
{
    $pdo = gk_db();
    if (!$pdo) {
        return null;
    }
    $stmt = $pdo->prepare('SELECT * FROM chat_conversations WHERE id = ?');
    $stmt->execute([(int) $id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function gk_chat_touch_presence($conversationId, $who)
{
    $pdo = gk_db();
    $column = $who === 'admin' ? 'admin_last_seen_at' : 'member_last_seen_at';
    if (!$pdo || !in_array($column, ['admin_last_seen_at', 'member_last_seen_at'], true)) {
        return false;
    }
    $stmt = $pdo->prepare('UPDATE chat_conversations SET ' . $column . ' = NOW() WHERE id = ?');
    return $stmt->execute([(int) $conversationId]);
}

function gk_chat_mark_read($conversationId, $readerType)
{
    $pdo = gk_db();
    if (!$pdo || !in_array($readerType, ['member', 'admin'], true)) {
        return 0;
    }
    $other = $readerType === 'admin' ? 'member' : 'admin';
    $stmt = $pdo->prepare(
        'UPDATE chat_messages SET is_read = 1
         WHERE conversation_id = ? AND sender_type = ? AND is_read = 0'
    );
    $stmt->execute([(int) $conversationId, $other]);
    return (int) $stmt->rowCount();
}

function gk_chat_send($conversationId, $senderType, $senderId, $message)
{
    $pdo = gk_db();
    $conversationId = (int) $conversationId;
    $senderId = (int) $senderId;
    $message = gk_chat_clean_message($message);
    if (!$pdo || $conversationId < 1 || $senderId < 1 || !in_array($senderType, ['member', 'admin'], true)) {
        return ['ok' => false, 'message' => 'Could not send the message.'];
    }
    if ($message === '') {
        return ['ok' => false, 'message' => 'Write a message before sending.'];
    }
    $conversation = gk_chat_get_conversation($conversationId);
    if (!$conversation) {
        return ['ok' => false, 'message' => 'That conversation could not be found.'];
    }
    try {
        $pdo->beginTransaction();
        $insert = $pdo->prepare(
            'INSERT INTO chat_messages (conversation_id, sender_type, sender_id, message, is_read)
             VALUES (?, ?, ?, ?, 0)'
        );
        $insert->execute([$conversationId, $senderType, $senderId, $message]);
        $id = (int) $pdo->lastInsertId();
        $update = $pdo->prepare(
            'UPDATE chat_conversations
             SET last_message_at = NOW(), status = ?, updated_at = NOW()
             WHERE id = ?'
        );
        $update->execute(['open', $conversationId]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'message' => 'Could not send the message.'];
    }
    $stmt = $pdo->prepare('SELECT * FROM chat_messages WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return [
        'ok' => true,
        'message' => 'Message sent.',
        'item' => $row ? gk_chat_message_row($row) : null,
    ];
}

function gk_chat_messages($conversationId, $afterId = 0, $limit = 80)
{
    $pdo = gk_db();
    if (!$pdo) {
        return [];
    }
    $conversationId = (int) $conversationId;
    $afterId = max(0, (int) $afterId);
    $limit = max(1, min(120, (int) $limit));
    if ($afterId > 0) {
        $stmt = $pdo->prepare(
            'SELECT * FROM chat_messages
             WHERE conversation_id = ? AND id > ?
             ORDER BY id ASC
             LIMIT ' . $limit
        );
        $stmt->execute([$conversationId, $afterId]);
    } else {
        $stmt = $pdo->prepare(
            'SELECT * FROM (
                SELECT * FROM chat_messages
                WHERE conversation_id = ?
                ORDER BY id DESC
                LIMIT ' . $limit . '
             ) recent ORDER BY id ASC'
        );
        $stmt->execute([$conversationId]);
    }
    $rows = [];
    foreach ($stmt->fetchAll() as $row) {
        $rows[] = gk_chat_message_row($row);
    }
    return $rows;
}

function gk_chat_unread_for_member($memberId)
{
    $pdo = gk_db();
    $memberId = (int) $memberId;
    if (!$pdo || $memberId < 1) {
        return 0;
    }
    $stmt = $pdo->prepare(
        'SELECT COUNT(*)
         FROM chat_messages m
         JOIN chat_conversations c ON c.id = m.conversation_id
         WHERE c.member_id = ? AND m.sender_type = \'admin\' AND m.is_read = 0'
    );
    $stmt->execute([$memberId]);
    return (int) $stmt->fetchColumn();
}

function gk_chat_unread_for_admin($conversationId = 0)
{
    $pdo = gk_db();
    if (!$pdo) {
        return 0;
    }
    if ((int) $conversationId > 0) {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM chat_messages
             WHERE conversation_id = ? AND sender_type = \'member\' AND is_read = 0'
        );
        $stmt->execute([(int) $conversationId]);
        return (int) $stmt->fetchColumn();
    }
    return (int) $pdo->query(
        'SELECT COUNT(*) FROM chat_messages WHERE sender_type = \'member\' AND is_read = 0'
    )->fetchColumn();
}

function gk_chat_set_status($conversationId, $status)
{
    $pdo = gk_db();
    if (!$pdo || !in_array($status, ['open', 'closed'], true)) {
        return false;
    }
    $stmt = $pdo->prepare('UPDATE chat_conversations SET status = ? WHERE id = ?');
    return $stmt->execute([$status, (int) $conversationId]);
}

function gk_chat_inbox($query = '', $unreadOnly = false)
{
    $pdo = gk_db();
    if (!$pdo) {
        return [];
    }
    $sql = 'SELECT c.id, c.member_id, c.status, c.last_message_at, c.member_last_seen_at, c.admin_last_seen_at,
                   c.created_at, m.name AS member_name, m.email AS member_email,
                   (SELECT COUNT(*) FROM chat_messages um
                    WHERE um.conversation_id = c.id AND um.sender_type = \'member\' AND um.is_read = 0) AS unread_count,
                   (SELECT cm.message FROM chat_messages cm
                    WHERE cm.conversation_id = c.id ORDER BY cm.id DESC LIMIT 1) AS last_message,
                   (SELECT cm.sender_type FROM chat_messages cm
                    WHERE cm.conversation_id = c.id ORDER BY cm.id DESC LIMIT 1) AS last_sender_type
            FROM chat_conversations c
            JOIN members m ON m.id = c.member_id
            WHERE 1 = 1';
    $params = [];
    $query = trim((string) $query);
    if ($query !== '') {
        $sql .= ' AND (m.name LIKE ? OR m.email LIKE ? OR CAST(m.id AS CHAR) = ?)';
        $like = '%' . $query . '%';
        $params[] = $like;
        $params[] = $like;
        $params[] = $query;
    }
    if ($unreadOnly) {
        $sql .= ' AND EXISTS (
            SELECT 1 FROM chat_messages um
            WHERE um.conversation_id = c.id AND um.sender_type = \'member\' AND um.is_read = 0
        )';
    }
    $sql .= ' ORDER BY COALESCE(c.last_message_at, c.created_at) DESC, c.id DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = [];
    foreach ($stmt->fetchAll() as $row) {
        $member = gk_find_member((int) $row['member_id']);
        $phone = is_array($member) ? trim((string) ($member['phone'] ?? '')) : '';
        $preview = trim((string) ($row['last_message'] ?? ''));
        if (function_exists('mb_strimwidth')) {
            $preview = mb_strimwidth($preview, 0, 90, '…');
        } elseif (strlen($preview) > 90) {
            $preview = substr($preview, 0, 87) . '…';
        }
        $rows[] = [
            'id' => (int) $row['id'],
            'member_id' => (int) $row['member_id'],
            'member_name' => (string) $row['member_name'],
            'member_email' => (string) $row['member_email'],
            'member_phone' => $phone !== '' ? $phone : '—',
            'member_initial' => strtoupper(substr((string) $row['member_name'], 0, 1)),
            'status' => (string) $row['status'],
            'unread_count' => (int) $row['unread_count'],
            'last_message' => $preview,
            'last_sender_type' => (string) ($row['last_sender_type'] ?? ''),
            'last_message_at' => (string) ($row['last_message_at'] ?? ''),
            'time_label' => gk_chat_format_when($row['last_message_at'] ?: $row['created_at']),
            'online' => gk_chat_is_online($row['member_last_seen_at'] ?? ''),
        ];
    }
    return $rows;
}

function gk_chat_member_payload($conversation, $member, $afterId = 0)
{
    $conversationId = (int) $conversation['id'];
    gk_chat_touch_presence($conversationId, 'member');
    gk_chat_mark_read($conversationId, 'member');
    $messages = gk_chat_messages($conversationId, $afterId);
    $fresh = gk_chat_get_conversation($conversationId);
    return [
        'ok' => true,
        'conversation' => [
            'id' => $conversationId,
            'status' => (string) ($fresh['status'] ?? 'open'),
            'support_online' => gk_chat_is_online($fresh['admin_last_seen_at'] ?? ''),
            'support_label' => gk_chat_is_online($fresh['admin_last_seen_at'] ?? '') ? 'Support is online' : 'We usually reply soon',
        ],
        'messages' => $messages,
        'unread' => gk_chat_unread_for_member((int) $member['id']),
        'server_time' => date('c'),
    ];
}

function gk_chat_admin_payload($conversation, $afterId = 0)
{
    $conversationId = (int) $conversation['id'];
    gk_chat_touch_presence($conversationId, 'admin');
    gk_chat_mark_read($conversationId, 'admin');
    $member = gk_find_member((int) $conversation['member_id']);
    $fresh = gk_chat_get_conversation($conversationId);
    return [
        'ok' => true,
        'conversation' => [
            'id' => $conversationId,
            'status' => (string) ($fresh['status'] ?? 'open'),
            'member_id' => (int) $conversation['member_id'],
            'member_name' => (string) ($member['name'] ?? 'Member'),
            'member_email' => (string) ($member['email'] ?? ''),
            'member_phone' => trim((string) ($member['phone'] ?? '')) !== '' ? (string) $member['phone'] : '—',
            'online' => gk_chat_is_online($fresh['member_last_seen_at'] ?? ''),
        ],
        'messages' => gk_chat_messages($conversationId, $afterId),
        'unread_total' => gk_chat_unread_for_admin(),
        'unread_conversation' => 0,
        'server_time' => date('c'),
    ];
}
