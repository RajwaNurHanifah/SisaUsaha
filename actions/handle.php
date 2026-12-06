
<?php

if (!defined('SISAUSAHA_ENTRY')) {
    http_response_code(403);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !hash_equals(
            $_SESSION['csrf'],
            (string)($_POST['csrf'] ?? '')
        )
    ) {
        exit('Permintaan tidak valid.');
    }

    $a = $_POST['action'] ?? '';

    try {

        // =========================
        // LOGIN
        // =========================

        if ($a === 'login') {

            $account = q(
                "SELECT * FROM users
                 WHERE email=? AND role=?
                 AND status='Aktif'",
                [
                    $_POST['email'],
                    $_POST['role']
                ]
            )->fetch();

            if (
                !$account ||
                !password_verify(
                    $_POST['password'],
                    $account['password']
                )
            ) {
                throw new Exception(
                    'Email, kata sandi atau peran tidak sesuai.'
                );
            }

            session_regenerate_id(true);

            $_SESSION['uid'] = $account['id'];

            go();
        }


        // =========================
        // REGISTRASI
        // =========================

        if ($a === 'register') {

            $name = trim($_POST['name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            $r = $_POST['role'] ?? '';

            if (
                $u ||
                !$name ||
                !filter_var($email, FILTER_VALIDATE_EMAIL) ||
                strlen($password) < 8 ||
                !in_array($r, ['Pembeli', 'Penjual'], true)
            ) {
                throw new Exception(
                    'Lengkapi data dengan benar. Kata sandi minimal 8 karakter.'
                );
            }

            q(
                'INSERT INTO users
                (name,email,password,role,location)
                VALUES(?,?,?,?,?)',
                [
                    $name,
                    $email,
                    password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    ),
                    $r,
                    trim($_POST['location'] ?? '')
                ]
            );

            go('login');
        }


        // =========================
        // VALIDASI LOGIN
        // =========================

        if (!$u) {
            throw new Exception('Silakan masuk.');
        }

        if ($a === 'logout') {

            session_destroy();

            go();
        }


        // =========================
        // PEMBAYARAN
        // =========================

        if (in_array($a, [
            'payment_prepare',
            'payment_submit',
            'payment_review'
        ], true)) {

            require __DIR__.'/payment.php';
        }


        // =========================
        // FAVORIT
        // =========================

        if ($role === 'Pembeli' && $a === 'favorite') {

            $mid = (int)($_POST['mid'] ?? 0);

            if (val(
                'SELECT COUNT(*) FROM favorites
                 WHERE user_id=? AND material_id=?',
                [$id, $mid]
            )) {

                q(
                    'DELETE FROM favorites
                     WHERE user_id=? AND material_id=?',
                    [$id, $mid]
                );

            } else {

                q(
                    'INSERT INTO favorites VALUES(?,?)',
                    [$id, $mid]
                );
            }

            go('search');
        }


        // =========================
        // KERANJANG DAN CHECKOUT
        // =========================

        if (
            $role === 'Pembeli' &&
            in_array($a, [
                'cart_add',
                'cart_update',
                'cart_remove',
                'cart_checkout'
            ], true)
        ) {

            require __DIR__.'/cart.php';
        }


        // =========================
        // PEMBELIAN LANGSUNG
        // =========================

        if ($role === 'Pembeli' && $a === 'order') {

            $mid = (int)($_POST['mid'] ?? 0);
            $raw = $_POST['quantity'] ?? '';

            if (
                !is_numeric($raw) ||
                !is_finite((float)$raw) ||
                (float)$raw <= 0 ||
                round((float)$raw, 2) != (float)$raw
            ) {
                throw new Exception('Jumlah tidak valid.');
            }

            $qty = (float)$raw;

            $db->beginTransaction();

            $m = q(
                "SELECT * FROM materials
                 WHERE id=?
                 AND status='Disetujui'
                 FOR UPDATE",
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

            q(
                'UPDATE materials
                 SET stock=stock-?
                 WHERE id=?',
                [$qty, $mid]
            );

            q(
                'INSERT INTO orders (
                    buyer_id,
                    material_id,
                    quantity,
                    total,
                    normal_price_snapshot
                ) VALUES (?,?,?,?,?)',
                [
                    $id,
                    $mid,
                    $qty,
                    round($qty * $m['price'], 2),
                    $m['normal_price'] ?? null
                ]
            );

            $db->commit();

            go('orders');
        }


        // =========================
        // TAMBAH DAN EDIT BAHAN
        // =========================

        if (
            $role === 'Penjual' &&
            in_array(
                $a,
                ['material', 'editmaterial'],
                true
            )
        ) {

            $name = trim($_POST['name'] ?? '');
            $price = (float)($_POST['price'] ?? 0);
            $stock = (float)($_POST['stock'] ?? 0);

            if (
                !$name ||
                !is_numeric($_POST['price'] ?? '') ||
                !is_numeric($_POST['stock'] ?? '') ||
                !is_finite($price) ||
                !is_finite($stock) ||
                $price <= 0 ||
                $price > 9999999999.99 ||
                $stock < 0 ||
                !in_array(
                    $_POST['category'] ?? '',
                    $categories,
                    true
                ) ||
                !in_array(
                    $_POST['unit'] ?? '',
                    ['kg', 'liter', 'lembar', 'pcs'],
                    true
                )
            ) {
                throw new Exception(
                    'Isi nama, harga dan stok yang valid.'
                );
            }


            // DATA BAHAN SEBELUMNYA

            $mid = (int)($_POST['mid'] ?? 0);

            $existing = $a === 'editmaterial'
                ? q(
                    'SELECT * FROM materials
                     WHERE id=? AND seller_id=?',
                    [$mid, $id]
                )->fetch()
                : null;

            if ($a === 'editmaterial' && !$existing) {

                throw new Exception(
                    'Bahan tidak ditemukan.'
                );
            }


            // HARGA PEMBANDING

            $normalInput = trim((string)(
                $_POST['normal_price']
                ?? ($existing['normal_price'] ?? '')
            ));

            $normalPrice = null;

            if ($normalInput !== '') {

                if (
                    !is_numeric($normalInput) ||
                    !is_finite((float)$normalInput) ||
                    (float)$normalInput <= 0 ||
                    (float)$normalInput > 9999999999.99 ||
                    (float)$normalInput < $price
                ) {
                    throw new Exception(
                        'Harga bahan baru harus valid dan tidak lebih rendah dari harga jual.'
                    );
                }

                $normalPrice = (float)$normalInput;
            }


            // KOORDINAT LOKASI

            $latitude = $_POST['latitude']
                ?? ($existing['latitude'] ?? null);

            $longitude = $_POST['longitude']
                ?? ($existing['longitude'] ?? null);

            $latitude = $latitude === ''
                ? null : $latitude;

            $longitude = $longitude === ''
                ? null : $longitude;

            if (
                $latitude !== null ||
                $longitude !== null
            ) {

                if (
                    !is_numeric($latitude) ||
                    !is_numeric($longitude) ||
                    !is_finite((float)$latitude) ||
                    !is_finite((float)$longitude) ||
                    (float)$latitude < -90 ||
                    (float)$latitude > 90 ||
                    (float)$longitude < -180 ||
                    (float)$longitude > 180
                ) {
                    throw new Exception(
                        'Koordinat lokasi tidak valid.'
                    );
                }

                $latitude = (float)$latitude;
                $longitude = (float)$longitude;
            }


            // FOTO DAN STATUS BAHAN

            $photo = uploadPhoto('photo')
                ?: ($existing['photo'] ?? null);

            $status = isset($_POST['draft'])
                ? 'Draf'
                : 'Menunggu';


            // UPDATE BAHAN

            if ($existing) {

                q(
                    'UPDATE materials SET
                        name=?,
                        category=?,
                        description=?,
                        price=?,
                        stock=?,
                        unit=?,
                        location=?,
                        status=?,
                        photo=?,
                        latitude=?,
                        longitude=?,
                        normal_price=?
                    WHERE id=? AND seller_id=?',

                    [
                        $name,
                        $_POST['category'],
                        $_POST['description'],
                        $price,
                        $stock,
                        $_POST['unit'],
                        $_POST['location'],
                        $status,
                        $photo,
                        $latitude,
                        $longitude,
                        $normalPrice,
                        $mid,
                        $id
                    ]
                );

            } else {


                // INSERT BAHAN BARU

                q(
                    'INSERT INTO materials (
                        seller_id,
                        name,
                        category,
                        description,
                        price,
                        stock,
                        unit,
                        location,
                        status,
                        photo,
                        latitude,
                        longitude,
                        normal_price
                    ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)',

                    [
                        $id,
                        $name,
                        $_POST['category'],
                        $_POST['description'],
                        $price,
                        $stock,
                        $_POST['unit'],
                        $_POST['location'],
                        $status,
                        $photo,
                        $latitude,
                        $longitude,
                        $normalPrice
                    ]
                );
            }

            go('materials');
        }


        // =========================
        // STATUS PESANAN PENJUAL
        // =========================

        if (
            $role === 'Penjual' &&
            $a === 'orderstatus'
        ) {

            $db->beginTransaction();

            $oid = (int)($_POST['oid'] ?? 0);
            $next = $_POST['status'] ?? '';

            $o = q(
                'SELECT o.*
                 FROM orders o
                 JOIN materials m
                 ON m.id=o.material_id
                 WHERE o.id=? AND m.seller_id=?
                 FOR UPDATE',
                [$oid, $id]
            )->fetch();

            $allowed = [
                'Diproses' => 'Siap diambil',
                'Siap diambil' => 'Selesai'
            ];

            if (
                !$o ||
                ($allowed[$o['status']] ?? null) !== $next
            ) {
                throw new Exception(
                    'Urutan status tidak valid.'
                );
            }

            $p = q(
                'SELECT status FROM order_payments
                 WHERE order_id=?',
                [$oid]
            )->fetch();

            $method = $o['payment_method'] ?? '';

            if (in_array(
                $method,
                ['QRIS', 'Transfer Bank'],
                true
            )) {

                if (
                    !$p ||
                    $p['status'] !== 'Disetujui'
                ) {
                    throw new Exception(
                        'Pembayaran belum disetujui admin.'
                    );
                }

            } elseif (
                $method !== 'COD' &&
                $p &&
                $p['status'] !== 'Disetujui'
            ) {

                throw new Exception(
                    'Pembayaran belum disetujui.'
                );
            }

            q(
                'UPDATE orders SET status=?
                 WHERE id=?',
                [$next, $oid]
            );

            $db->commit();

            go('orders');
        }


        // =========================
        // MODERASI BAHAN ADMIN
        // =========================

        if (
            $role === 'Admin' &&
            $a === 'moderate'
        ) {

            if (!in_array(
                $_POST['status'] ?? '',
                ['Disetujui', 'Ditinjau', 'Ditolak'],
                true
            )) {

                throw new Exception(
                    'Status tidak valid.'
                );
            }

            q(
                "UPDATE materials SET status=?
                 WHERE id=? AND status<>'Draf'",
                [
                    $_POST['status'],
                    (int)$_POST['mid']
                ]
            );

            go('moderation');
        }


        // =========================
        // VERIFIKASI UMKM
        // =========================

        if (
            $role === 'Admin' &&
            $a === 'verify'
        ) {

            q(
                "UPDATE users SET verified=1
                 WHERE id=? AND role='Penjual'",
                [(int)$_POST['uid']]
            );

            go('verify');
        }


        // =========================
        // KELOLA PENGGUNA
        // =========================

        if (
            $role === 'Admin' &&
            $a === 'userstatus'
        ) {

            if (!in_array(
                $_POST['status'] ?? '',
                ['Aktif', 'Nonaktif'],
                true
            )) {

                throw new Exception(
                    'Status tidak valid.'
                );
            }

            q(
                "UPDATE users SET status=?
                 WHERE id=? AND role<>'Admin'",
                [
                    $_POST['status'],
                    (int)$_POST['uid']
                ]
            );

            go('users');
        }


        // =========================
        // STATUS LAPORAN
        // =========================

        if (
            $role === 'Admin' &&
            $a === 'reportstatus'
        ) {

            if (!in_array(
                $_POST['status'] ?? '',
                ['Ditinjau', 'Selesai'],
                true
            )) {

                throw new Exception(
                    'Status tidak valid.'
                );
            }

            q(
                'UPDATE reports SET status=?
                 WHERE id=?',
                [
                    $_POST['status'],
                    (int)$_POST['rid']
                ]
            );

            go('reports');
        }


        // =========================
        // UPDATE PROFIL
        // =========================

        if (
            $a === 'profile' &&
            $role !== 'Admin'
        ) {

            q(
                'UPDATE users
                 SET name=?,location=?
                 WHERE id=?',
                [
                    trim($_POST['name'] ?? ''),
                    trim($_POST['location'] ?? ''),
                    $id
                ]
            );

            go('profile');
        }


        // =========================
        // LAPORAN PEMBELI
        // =========================

        if (
            $a === 'report' &&
            $role === 'Pembeli'
        ) {

            q(
                'INSERT INTO reports
                 (user_id,title,description)
                 VALUES(?,?,?)',
                [
                    $id,
                    trim($_POST['title'] ?? ''),
                    trim($_POST['description'] ?? '')
                ]
            );

            go('orders');
        }


        // =========================
        // RATING DAN ULASAN
        // =========================

        if (
            $role === 'Pembeli' &&
            $a === 'review'
        ) {

            require __DIR__.'/review.php';
        }


        throw new Exception(
            'Aksi tidak tersedia.'
        );


    } catch (Throwable $e) {

        if ($db->inTransaction()) {

            $db->rollBack();
        }

        $error = $e instanceof PDOException
            ? 'Gagal menyimpan data. Periksa isian.'
            : $e->getMessage();
    }
}
