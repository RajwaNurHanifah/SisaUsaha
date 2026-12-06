
<?php
if (!defined('SISAUSAHA_ENTRY')) {
    http_response_code(403);
    exit;
}

if (!in_array($a, [
    'payment_prepare',
    'payment_submit',
    'payment_review'
], true)) {
    return;
}

if ($a === 'payment_review') {
    if (!in_array($role, ['Admin', 'Penjual'], true)) {
        throw new Exception('Akses ditolak.');
    }
} elseif ($role !== 'Pembeli') {
    throw new Exception('Akses ditolak.');
}

$oid = (int)($_POST['oid'] ?? 0);

$db->beginTransaction();

$o = q(
    'SELECT o.*, m.seller_id
     FROM orders o
     JOIN materials m ON m.id = o.material_id
     WHERE o.id = ? FOR UPDATE',
    [$oid]
)->fetch();

if (!$o) {
    throw new Exception('Pesanan tidak ditemukan.');
}

if ($role === 'Pembeli' && (int)$o['buyer_id'] !== (int)$id) {
    throw new Exception('Akses ditolak.');
}

$legacy = empty($o['payment_method']);

if ($role === 'Penjual' &&
    (!$legacy || (int)$o['seller_id'] !== (int)$id)) {
    throw new Exception('Akses ditolak.');
}

if ($role === 'Admin' && $legacy) {
    throw new Exception('Pembayaran lama ditangani penjual.');
}

if ($o['status'] !== 'Menunggu konfirmasi') {
    throw new Exception('Status pesanan tidak valid.');
}

$p = q(
    'SELECT status FROM order_payments
     WHERE order_id = ? FOR UPDATE',
    [$oid]
)->fetch();

// Pesanan lama yang belum memiliki pembayaran
if ($a === 'payment_prepare') {

    if (!$legacy || $p) {
        throw new Exception('Pembayaran sudah tersedia.');
    }

    $method = $_POST['payment_method'] ?? '';

    if (!in_array($method, ['QRIS', 'Transfer Bank', 'COD'], true)) {
        throw new Exception('Pilih metode pembayaran.');
    }

    if ($method !== 'COD' && empty($paymentConfig['demo'])) {
        throw new Exception('Pembayaran digital belum aktif.');
    }

    q(
        'UPDATE orders SET payment_method=? WHERE id=?',
        [$method, $oid]
    );

    if ($method === 'COD') {

        q(
            "UPDATE orders SET status='Diproses' WHERE id=?",
            [$oid]
        );

    } else {

        q(
            'INSERT INTO order_payments
             (order_id, bank, account_number, account_name)
             VALUES (?,?,?,?)',
            [
                $oid,
                $method === 'QRIS'
                    ? 'QRIS Simulasi'
                    : $paymentConfig['bank']['name'],
                $method === 'QRIS'
                    ? 'SIMULASI QRIS'
                    : $paymentConfig['bank']['account_number'],
                $paymentConfig['bank']['account_name']
            ]
        );
    }
}

// Upload bukti pembayaran
if ($a === 'payment_submit') {

    if (!$p || !in_array($p['status'], [
        'Menunggu pembayaran',
        'Ditolak'
    ], true)) {
        throw new Exception('Pembayaran tidak dapat diubah.');
    }

    $f = $_FILES['proof'] ?? null;

    if (
        !$f ||
        $f['error'] !== UPLOAD_ERR_OK ||
        $f['size'] < 1 ||
        $f['size'] > 2 * 1024 * 1024 ||
        !is_uploaded_file($f['tmp_name'])
    ) {
        throw new Exception('Unggah gambar maksimal 2 MB.');
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))
        ->file($f['tmp_name']);

    if (
        !in_array($mime, [
            'image/jpeg',
            'image/png',
            'image/webp'
        ], true) ||
        !getimagesize($f['tmp_name'])
    ) {
        throw new Exception('Format gambar tidak valid.');
    }

    $proof = file_get_contents($f['tmp_name']);

    if ($proof === false) {
        throw new Exception('Bukti gagal dibaca.');
    }

    q(
        "UPDATE order_payments SET
            proof=?,
            mime=?,
            status='Menunggu verifikasi',
            note=NULL,
            submitted_at=NOW(),
            reviewed_at=NULL
         WHERE order_id=?",
        [$proof, $mime, $oid]
    );
}

// Verifikasi pembayaran
if ($a === 'payment_review') {

    if (!$p || $p['status'] !== 'Menunggu verifikasi') {
        throw new Exception('Tidak ada pembayaran yang perlu diverifikasi.');
    }

    $decision = $_POST['decision'] ?? '';
    $note = trim($_POST['note'] ?? '');

    if (
        !in_array($decision, ['Disetujui', 'Ditolak'], true) ||
        strlen($note) > 250 ||
        ($decision === 'Ditolak' && !$note)
    ) {
        throw new Exception('Keputusan atau catatan tidak valid.');
    }

    q(
        'UPDATE order_payments
         SET status=?, note=?, reviewed_at=NOW()
         WHERE order_id=?',
        [$decision, $note, $oid]
    );

    if ($decision === 'Disetujui') {

        q(
            "UPDATE orders
             SET status='Diproses'
             WHERE id=?",
            [$oid]
        );
    }
}

$db->commit();

go($role === 'Admin' ? 'payments' : 'orders');
