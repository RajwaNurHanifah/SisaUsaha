
<?php

if (!defined('SISAUSAHA_ENTRY')) {
    http_response_code(403);
    exit;
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (!$u || !in_array($role, ['Pembeli', 'Penjual'], true)) {
    http_response_code(403);
    echo json_encode(['error' => 'Akses ditolak']);
    exit;
}

$contactId = (int)($_GET['with'] ?? 0);
$messages = [];

if ($contactId > 0) {

    $targetRole = $role === 'Pembeli'
        ? 'Penjual' : 'Pembeli';

    $contact = q(
        "SELECT id FROM users
         WHERE id = ? AND role = ?
         AND status = 'Aktif'",
        [$contactId, $targetRole]
    )->fetch();

    if (!$contact) {
        http_response_code(404);
        echo json_encode(['error' => 'Kontak tidak ditemukan']);
        exit;
    }

    q(
        "UPDATE messages SET is_read = 1
         WHERE sender_id = ?
         AND receiver_id = ?",
        [$contactId, $id]
    );

    $messages = rows(
        "SELECT id, sender_id, message, created_at
         FROM messages
         WHERE (sender_id = ? AND receiver_id = ?)
         OR (sender_id = ? AND receiver_id = ?)
         ORDER BY id ASC",
        [$id, $contactId, $contactId, $id]
    );
}

$unread = q(
    "SELECT COUNT(*) FROM messages
     WHERE receiver_id = ?
     AND is_read = 0",
    [$id]
)->fetchColumn();

echo json_encode([
    'user_id' => (int)$id,
    'unread' => (int)$unread,
    'messages' => $messages
]);

exit;
