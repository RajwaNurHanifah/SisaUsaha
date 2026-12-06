
<?php
if (!defined('SISAUSAHA_ENTRY')) {
    http_response_code(403);
    exit;
}

heading(
    $page === 'history'
        ? 'Riwayat transaksi'
        : ($role === 'Penjual' ? 'Pesanan masuk' : 'Pesanan Saya'),
    'Pantau pembayaran, konfirmasi dan pengambilan bahan.'
);

$os = rows(
    $orderBase . $orderWhere .
    ($page === 'history'
        ? " AND o.status='Selesai'"
        : " AND o.status<>'Selesai'") .
    ' ORDER BY o.id DESC',
    [$id]
);

$payments = [];
$paymentMethods = [];
$paymentLabels = [];

foreach ($os as $o) {

    $payments[$o['id']] = q(
        'SELECT status,bank,account_number,account_name,
        note,submitted_at,reviewed_at,
        proof IS NOT NULL AS has_proof
        FROM order_payments WHERE order_id=?',
        [$o['id']]
    )->fetch();

    $paymentMethods[$o['id']] = q(
        'SELECT payment_method FROM orders WHERE id=?',
        [$o['id']]
    )->fetchColumn();

    $method = $paymentMethods[$o['id']];
    $p = $payments[$o['id']];

    if ($method === 'COD') {
        $paymentLabels[$o['id']] =
            $o['status'] === 'Selesai'
                ? 'COD - Selesai'
                : 'Bayar di tempat';
    } else {
        $paymentLabels[$o['id']] =
            $p['status'] ??
            ($o['status'] === 'Menunggu konfirmasi'
                ? 'Belum dibayar'
                : 'Pesanan lama');
    }
}

stats([
    ['Jumlah pesanan', count($os)],
    ['Total nilai', rp(array_sum(array_column($os, 'total')))],
    ['Siap diambil', count(array_filter(
        $os,
        fn($o) => $o['status'] === 'Siap diambil'
    ))]
]);

echo '<section class="card">';
echo '<h2>Daftar pesanan</h2>';
echo '<p>Pantau pembayaran QRIS, Transfer Bank dan COD.</p>';

tablehead([
    'Pesanan',
    'Bahan',
    $role === 'Pembeli' ? 'Penjual' : 'Pembeli',
    'Jumlah',
    'Total',
    'Metode',
    'Pembayaran',
    'Status'
]);

foreach ($os as $o) {

    echo '<tr>';

    cells([
        '#SU-' . str_pad($o['id'], 3, '0', STR_PAD_LEFT),
        $o['name'],
        $role === 'Pembeli' ? $o['seller'] : $o['buyer'],
        ($o['quantity'] + 0) . ' ' . $o['unit'],
        rp($o['total']),
        $paymentMethods[$o['id']] ?: 'Belum dipilih',
        $paymentLabels[$o['id']],
        $o['status']
    ]);

    echo '</tr>';
}

tableend();

if (!$os) {
    echo '<p>Belum ada pesanan pada daftar ini.</p>';
}

echo '</section>';

// DETAIL SETIAP PESANAN

foreach ($os as $o) {

    $oid = $o['id'];
    $p = $payments[$oid];

    $o['payment_method'] = $paymentMethods[$oid];
    $method = $o['payment_method'];

    echo '<section class="card payment-card">';

    echo '<div class="head">
        <div>
            <h2>#SU-' .
                h(str_pad($oid, 3, '0', STR_PAD_LEFT)) .
                ' · ' . h($o['name']) .
            '</h2>
            <p>' . h($o['status']) . '</p>
        </div>

        <span class="chip">' .
            h($paymentLabels[$oid]) .
        '</span>
    </div>';

    echo '<strong class="metric">' .
        h(rp($o['total'])) .
    '</strong>';

    // INFORMASI BUKTI PEMBAYARAN

    if ($p) {

        // Rekening lama tetap ditampilkan
        if (empty($method)) {

            echo '<div class="notice">
                <strong>' . h($p['bank']) . '</strong>
                <p>No. rekening: ' .
                    h($p['account_number']) .
                '<br>Atas nama: ' .
                    h($p['account_name']) .
                '</p>
            </div>';
        }

        // Bukti pembayaran digital baru hanya untuk pembeli
        // dan admin melalui halaman verifikasi admin.
        if (
            $p['has_proof'] &&
            ($role === 'Pembeli' || empty($method))
        ) {

            echo '<p>
                <a class="btn secondary"
                   target="_blank"
                   rel="noopener"
                   href="?page=proof&amp;oid=' . h($oid) . '">
                   Lihat bukti pembayaran
                </a>
            </p>';
        }

        if (!empty($p['note'])) {

            echo '<p>Catatan pembayaran: ' .
                h($p['note']) .
            '</p>';
        }
    }

    // PEMBAYARAN PEMBELI

    if ($role === 'Pembeli') {

        if (!empty($method)) {

            require __DIR__.'/payment-display.php';

        } elseif ($o['status'] === 'Menunggu konfirmasi') {

            // Pesanan lama yang belum memilih pembayaran

            if (!$p) {

                echo '<h3>Pilih Metode Pembayaran</h3>';

                formstart('payment_prepare');
                hidden('oid', $oid);

                echo '<div class="field">

                    <label class="payment-option">
                        <input type="radio"
                               name="payment_method"
                               value="QRIS"
                               required>
                        <span class="payment-icon">▦</span>
                        <span>
                            <strong>QRIS</strong>
                            <small>Pembayaran digital</small>
                        </span>
                    </label>

                    <label class="payment-option">
                        <input type="radio"
                               name="payment_method"
                               value="Transfer Bank"
                               required>
                        <span class="payment-icon">🏦</span>
                        <span>
                            <strong>Transfer Bank</strong>
                            <small>Transfer ke rekening SisaUsaha</small>
                        </span>
                    </label>

                    <label class="payment-option">
                        <input type="radio"
                               name="payment_method"
                               value="COD"
                               required>
                        <span class="payment-icon">💵</span>
                        <span>
                            <strong>Bayar di Tempat</strong>
                            <small>Bayar saat mengambil bahan</small>
                        </span>
                    </label>

                </div>';

                echo '<button type="submit">
                    Konfirmasi Metode Pembayaran
                </button></form>';

            } elseif (in_array(
                $p['status'],
                ['Menunggu pembayaran', 'Ditolak'],
                true
            )) {

                formstart('payment_submit');
                hidden('oid', $oid);

                echo '<div class="field">
                    <label>Unggah bukti pembayaran lama</label>

                    <input type="file"
                           name="proof"
                           accept="image/jpeg,image/png,image/webp"
                           required>
                </div>

                <button type="submit">
                    Kirim Bukti Pembayaran
                </button></form>';

            } else {

                echo '<p>
                    Bukti pembayaran sedang diperiksa penjual.
                </p>';
            }
        }
    }

    // PEMBAYARAN PENJUAL

    if ($role === 'Penjual') {

        if (!empty($method)) {

            echo '<p>Metode pembayaran: <strong>' .
                h($method) .
            '</strong></p>';

            if ($method === 'COD') {

                echo '<div class="notice">
                    Pembeli membayar langsung saat mengambil bahan.
                    Pastikan uang sudah diterima sebelum
                    menyelesaikan pesanan.
                </div>';

            } elseif ($o['status'] === 'Menunggu konfirmasi') {

                echo '<div class="notice">
                    Menunggu pembayaran atau verifikasi oleh admin.
                </div>';

            } elseif (($p['status'] ?? '') === 'Disetujui') {

                echo '<div class="notice">
                    Pembayaran sudah diverifikasi admin.
                </div>';
            }

        } elseif ($o['status'] === 'Menunggu konfirmasi') {

            // Verifikasi pembayaran lama oleh penjual

            if ($p && $p['status'] === 'Menunggu verifikasi') {

                echo '<div class="notice">
                    Cocokkan nominal dan mutasi rekening
                    sebelum menyetujui pembayaran lama.
                </div>';

                formstart('payment_review');
                hidden('oid', $oid);

                echo '<div class="field">
                    <label>Keputusan</label>';

                choices('decision', [
                    'Disetujui',
                    'Ditolak'
                ]);

                echo '</div>

                <div class="field">
                    <label>Catatan (wajib jika ditolak)</label>
                    <input name="note" maxlength="250">
                </div>

                <button type="submit">
                    Konfirmasi Keputusan
                </button></form>';

            } else {

                echo '<p>Menunggu pembayaran pembeli.</p>';
            }
        }
    }

    // PROSES PESANAN PENJUAL

    if (
        $role === 'Penjual' &&
        $page === 'orders' &&
        in_array(
            $o['status'],
            ['Diproses', 'Siap diambil'],
            true
        )
    ) {

        $next = $o['status'] === 'Diproses'
            ? 'Siap diambil'
            : 'Selesai';

        formstart('orderstatus');
        hidden('oid', $oid);
        hidden('status', $next);

        if (
            $method === 'COD' &&
            $next === 'Selesai'
        ) {

            echo '<button type="submit"
                onclick="return confirm(
                    \'Pastikan pembayaran COD sudah diterima.\'
                )">

                Terima Pembayaran & Selesaikan Pesanan

            </button></form>';

        } else {

            echo '<button type="submit">
                Tandai ' . h($next) .
            '</button></form>';
        }
    }

    // RATING DAN ULASAN PEMBELI

    if (
        $role === 'Pembeli' &&
        $o['status'] === 'Selesai'
    ) {

        require __DIR__.'/review-form.php';
    }

    echo '</section>';
}

// LAPORAN KENDALA PEMBELI

if ($role === 'Pembeli' && $page === 'orders') {

    echo '<section class="card">
        <h2>Laporkan kendala</h2>';

    formstart('report');

    field('title', 'Judul laporan');

    echo '<div class="field">

        <label>Deskripsi</label>

        <textarea name="description"
                  required></textarea>

    </div>

    <button type="submit">
        Kirim Laporan
    </button></form></section>';
}
?>
