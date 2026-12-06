
<?php
if (!defined('SISAUSAHA_ENTRY')) {
    http_response_code(403);
    exit;
}

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['action'] ?? '') === 'send_message'
) {
    if (!$u || !in_array($role, ['Pembeli', 'Penjual'], true)) {
        http_response_code(403);
        exit('Akses ditolak.');
    }

    if (!hash_equals(
        $_SESSION['csrf'],
        (string)($_POST['csrf'] ?? '')
    )) {
        http_response_code(403);
        exit('Token keamanan tidak valid.');
    }

    $receiver = (int)($_POST['receiver_id'] ?? 0);
    $message = trim((string)($_POST['message'] ?? ''));

    $targetRole = $role === 'Pembeli'
        ? 'Penjual'
        : 'Pembeli';

    $validReceiver = q(
        "SELECT id FROM users
         WHERE id = ? AND role = ?
         AND status = 'Aktif'",
        [$receiver, $targetRole]
    )->fetch();

    if (
        !$validReceiver
        || $message === ''
        || mb_strlen($message) > 2000
    ) {
        http_response_code(400);
        exit('Pesan atau penerima tidak valid.');
    }

    q(
        "INSERT INTO messages
         (sender_id, receiver_id, message)
         VALUES (?, ?, ?)",
        [$id, $receiver, $message]
    );

    header('Location: index.php?page=chat&with=' . $receiver);
    exit;
}
