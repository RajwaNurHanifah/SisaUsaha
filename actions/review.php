
<?php
if (!defined('SISAUSAHA_ENTRY')) {
    http_response_code(403);
    exit;
}

if ($role !== 'Pembeli') {
    throw new Exception('Hanya pembeli yang dapat memberikan ulasan.');
}

$orderId = (int)($_POST['oid'] ?? 0);

$rating = filter_var(
    $_POST['rating'] ?? '',
    FILTER_VALIDATE_INT
);

$comment = trim($_POST['comment'] ?? '');

if (
    $rating === false ||
    $rating < 1 ||
    $rating > 5
) {
    throw new Exception('Pilih rating antara 1 sampai 5.');
}

if ($comment === '' || mb_strlen($comment) > 1000) {
    throw new Exception('Ulasan wajib diisi, maksimal 1000 karakter.');
}

$order = q(
    "SELECT * FROM orders
     WHERE id = ?
     AND buyer_id = ?
     AND status = 'Selesai'",
    [$orderId, $id]
)->fetch();

if (!$order) {
    throw new Exception('Pesanan belum selesai atau tidak ditemukan.');
}

$existing = q(
    "SELECT id FROM reviews WHERE order_id = ?",
    [$orderId]
)->fetch();

if ($existing) {
    throw new Exception('Pesanan ini sudah diberikan ulasan.');
}

q(
    "INSERT INTO reviews
    (order_id, buyer_id, material_id, rating, comment)
    VALUES (?, ?, ?, ?, ?)",
    [
        $orderId,
        $id,
        $order['material_id'],
        $rating,
        $comment
    ]
);

go('history');