
<?php
if (!defined('SISAUSAHA_ENTRY')) {
    http_response_code(403);
    exit;
}

if (!$u) {
    http_response_code(403);
    exit('Silakan login terlebih dahulu.');
}

$oid = (int)($_GET['oid'] ?? 0);

$proof = q(
    "SELECT
        p.proof,
        p.mime,
        o.buyer_id,
        o.payment_method,
        m.seller_id
    FROM order_payments p
    JOIN orders o ON o.id = p.order_id
    JOIN materials m ON m.id = o.material_id
    WHERE o.id = ?",
    [$oid]
)->fetch();

if (!$proof) {
    http_response_code(404);
    exit('Bukti pembayaran tidak ditemukan.');
}

$allowed = false;

// Pembeli hanya boleh melihat bukti miliknya
if (
    $role === 'Pembeli' &&
    (int)$proof['buyer_id'] === (int)$id
) {
    $allowed = true;
}

// Penjual hanya melihat pembayaran lama miliknya
if (
    $role === 'Penjual' &&
    (int)$proof['seller_id'] === (int)$id &&
    empty($proof['payment_method'])
) {
    $allowed = true;
}

// Admin melihat pembayaran digital sistem baru
if (
    $role === 'Admin' &&
    in_array(
        $proof['payment_method'],
        ['QRIS', 'Transfer Bank'],
        true
    )
) {
    $allowed = true;
}

if (!$allowed) {
    http_response_code(403);
    exit('Anda tidak memiliki akses.');
}

if (
    empty($proof['proof']) ||
    !in_array($proof['mime'], [
        'image/jpeg',
        'image/png',
        'image/webp'
    ], true)
) {
    http_response_code(404);
    exit('Bukti pembayaran tidak tersedia.');
}

header('Content-Type: ' . $proof['mime']);
header('Content-Disposition: inline');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');

if (is_resource($proof['proof'])) {
    fpassthru($proof['proof']);
} else {
    echo $proof['proof'];
}

exit;
