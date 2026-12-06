
<?php

if (!defined('SISAUSAHA_ENTRY') || $role !== 'Pembeli') {
    http_response_code(403);
    exit;
}

$cart = $_SESSION['carts'][$id] ?? [];
$mid = (int)($_POST['mid'] ?? 0);


// HAPUS BAHAN DARI KERANJANG

if ($a === 'cart_remove') {

    unset($cart[$mid]);

    $_SESSION['carts'][$id] = $cart;

    go('cart');
}


// TAMBAH DAN UPDATE KERANJANG

if ($a === 'cart_add' || $a === 'cart_update') {

    $raw = $_POST['quantity'] ?? '';

    if (
        !is_numeric($raw) ||
        !is_finite((float)$raw) ||
        (float)$raw <= 0 ||
        round((float)$raw, 2) != (float)$raw
    ) {
        throw new Exception(
            'Masukkan jumlah positif dengan maksimal dua angka desimal.'
        );
    }

    $qty = round(
        (float)$raw +
        ($a === 'cart_add' ? ($cart[$mid] ?? 0) : 0),
        2
    );

    $m = q(
        "SELECT * FROM materials
         WHERE id=?
         AND status='Disetujui' AND seller_id IN (SELECT id FROM users WHERE status='Aktif')",
        [$mid]
    )->fetch();

    if (
        !$m ||
        $qty > $m['stock'] ||
        $qty * $m['price'] > 9999999999.99
    ) {
        throw new Exception(
            'Jumlah melebihi stok atau batas transaksi.'
        );
    }

    $cart[$mid] = $qty;

    $_SESSION['carts'][$id] = $cart;

    if ($a === 'cart_add') {

        $return = $_POST['return_page'] ?? 'cart';

        $_SESSION['cart_notice'] =
            'Bahan berhasil ditambahkan ke keranjang.';

        if ($return === 'detail') {

            header(
                'Location: index.php?page=detail&mid=' . $mid
            );

            exit;
        }

        if (in_array(
            $return,
            ['home', 'search', 'favorites'],
            true
        )) {

            $params = ['page' => $return];

            if ($return === 'search') {

                foreach (['q', 'cat'] as $key) {

                    if (
                        isset($_POST['return_' . $key]) &&
                        is_string($_POST['return_' . $key])
                    ) {

                        $params[$key] = substr(
                            $_POST['return_' . $key],
                            0,
                            150
                        );
                    }
                }
            }

            header(
                'Location: index.php?' .
                http_build_query($params)
            );

            exit;
        }
    }

    go('cart');
}


// CHECKOUT KERANJANG

if ($a === 'cart_checkout') {

    if (!$cart) {
        throw new Exception('Keranjang kosong.');
    }

    $method = $_POST['payment_method'] ?? '';

    if (!in_array(
        $method,
        ['QRIS', 'Transfer Bank', 'COD'],
        true
    )) {
        throw new Exception(
            'Pilih metode pembayaran terlebih dahulu.'
        );
    }

    // Pembayaran digital masih mode simulasi

    if (
        $method !== 'COD' &&
        empty($paymentConfig['demo'])
    ) {
        throw new Exception(
            'Pembayaran digital belum tersedia.'
        );
    }

    ksort($cart);

    $db->beginTransaction();

    foreach ($cart as $mid => $qty) {

        $m = q(
            "SELECT * FROM materials
             WHERE id=?
             AND status='Disetujui' AND seller_id IN (SELECT id FROM users WHERE status='Aktif')
             FOR UPDATE",
            [$mid]
        )->fetch();

        if (
            !$m ||
            !is_numeric($qty) ||
            !is_finite((float)$qty) ||
            $qty <= 0 ||
            $qty > $m['stock'] ||
            $qty * $m['price'] > 9999999999.99
        ) {
            throw new Exception(
                'Stok atau status bahan berubah.
                 Periksa kembali keranjang.'
            );
        }

        $total = round($qty * $m['price'], 2);

        $status = $method === 'COD'
            ? 'Diproses'
            : 'Menunggu konfirmasi';


        // KURANGI STOK

        q(
            'UPDATE materials
             SET stock=stock-?
             WHERE id=?',
            [$qty, $mid]
        );


        // SIMPAN PESANAN DAN HARGA PEMBANDING

        q(
            'INSERT INTO orders (
                buyer_id,
                material_id,
                quantity,
                total,
                payment_method,
                status,
                normal_price_snapshot
            ) VALUES (?,?,?,?,?,?,?)',

            [
                $id,
                $mid,
                $qty,
                $total,
                $method,
                $status,
                $m['normal_price'] ?? null
            ]
        );


        // AMBIL ID PESANAN YANG BARU DIBUAT

        $orderId = (int)$db->lastInsertId();


        // BUAT PEMBAYARAN DIGITAL OTOMATIS

        if (
            $method === 'QRIS' ||
            $method === 'Transfer Bank'
        ) {

            $bank = $method === 'QRIS'
                ? 'QRIS Simulasi'
                : $paymentConfig['bank']['name'];

            $accountNumber = $method === 'QRIS'
                ? 'SIMULASI QRIS'
                : $paymentConfig['bank']['account_number'];

            q(
                'INSERT INTO order_payments (
                    order_id,
                    bank,
                    account_number,
                    account_name,
                    status
                ) VALUES (?,?,?,?,?)',

                [
                    $orderId,
                    $bank,
                    $accountNumber,
                    $paymentConfig['bank']['account_name'],
                    'Menunggu pembayaran'
                ]
            );
        }

    }

    // SIMPAN SELURUH TRANSAKSI

    $db->commit();


    // KOSONGKAN KERANJANG

    unset($_SESSION['carts'][$id]);

    $_SESSION['cart_notice'] =
        'Pesanan berhasil dibuat menggunakan ' . $method;

    go('orders');
}
