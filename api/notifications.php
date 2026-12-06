
<?php

if (!defined('SISAUSAHA_ENTRY')) {
    http_response_code(403);
    exit;
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (!$u || !in_array(
    $role,
    ['Pembeli', 'Penjual', 'Admin'],
    true
)) {
    http_response_code(403);
    echo json_encode(['error' => 'Akses ditolak']);
    exit;
}

$sql = "
    SELECT
        o.id,
        o.status,
        o.payment_method,
        m.name AS material_name,
        p.status AS payment_status
    FROM orders o
    JOIN materials m ON m.id = o.material_id
    LEFT JOIN order_payments p ON p.order_id = o.id
";

if ($role === 'Pembeli') {

    $orders = rows(
        $sql . ' WHERE o.buyer_id = ?
                 ORDER BY o.id DESC',
        [$id]
    );

} elseif ($role === 'Penjual') {

    $orders = rows(
        $sql . ' WHERE m.seller_id = ?
                 ORDER BY o.id DESC',
        [$id]
    );

} else {

    $orders = rows(
        $sql . " WHERE o.payment_method IN
                 ('QRIS', 'Transfer Bank')
                 ORDER BY o.id DESC"
    );
}

echo json_encode([
    'user_id' => (int)$id,
    'role' => $role,
    'orders' => $orders
], JSON_INVALID_UTF8_SUBSTITUTE);

exit;
