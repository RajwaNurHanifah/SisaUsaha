
<?php
if (!defined('SISAUSAHA_ENTRY') || $role !== 'Admin') {
    http_response_code(403);
    exit;
}

heading(
    'Pembayaran',
    'Kelola dan verifikasi pembayaran pembeli SisaUsaha.'
);

$list = rows(
    "SELECT
        p.order_id,
        p.status AS payment_status,
        p.note,
        p.submitted_at,
        p.proof IS NOT NULL AS has_proof,
        o.total,
        o.payment_method,
        o.status AS order_status,
        m.name AS material_name,
        b.name AS buyer_name,
        s.name AS seller_name
    FROM order_payments p
    JOIN orders o ON o.id = p.order_id
    JOIN materials m ON m.id = o.material_id
    JOIN users b ON b.id = o.buyer_id
    JOIN users s ON s.id = m.seller_id
    WHERE o.payment_method IN ('QRIS', 'Transfer Bank')
    ORDER BY
        CASE WHEN p.status = 'Menunggu verifikasi'
             THEN 0 ELSE 1 END,
        p.order_id DESC"
);

$pending = array_filter(
    $list,
    fn($p) => $p['payment_status'] === 'Menunggu verifikasi'
);

$approved = array_filter(
    $list,
    fn($p) => $p['payment_status'] === 'Disetujui'
);

$rejected = array_filter(
    $list,
    fn($p) => $p['payment_status'] === 'Ditolak'
);

stats([
    ['Menunggu verifikasi', count($pending)],
    ['Pembayaran disetujui', count($approved)],
    ['Pembayaran ditolak', count($rejected)],
    ['Total terverifikasi', rp(
        array_sum(array_column($approved, 'total'))
    )]
]);

?>

<section class="card">

    <h2>Daftar Pembayaran</h2>

    <p>
        Periksa bukti pembayaran sebelum
        menyetujui transaksi.
    </p>

    <?php if (!empty($paymentConfig['demo'])): ?>

        <div class="notice">
            MODE SIMULASI — tidak ada transaksi uang sungguhan.
        </div>

    <?php endif; ?>

    <?php
    tablehead([
        'Pesanan',
        'Pembeli',
        'Bahan',
        'Metode',
        'Total',
        'Status'
    ]);

    foreach ($list as $payment) {

        echo '<tr>';

        cells([
            '#SU-' . str_pad(
                $payment['order_id'], 3, '0', STR_PAD_LEFT
            ),
            $payment['buyer_name'],
            $payment['material_name'],
            $payment['payment_method'],
            rp($payment['total']),
            $payment['payment_status']
        ]);

        echo '</tr>';
    }

    tableend();
    ?>

    <?php if (!$list): ?>

        <p>Belum ada pembayaran digital.</p>

    <?php endif; ?>

</section>

<?php foreach ($list as $payment): ?>

    <section class="card admin-payment-card">

        <div class="head">

            <div>

                <h2>
                    #SU-<?= h(str_pad(
                        $payment['order_id'],
                        3,
                        '0',
                        STR_PAD_LEFT
                    )) ?>
                    · <?= h($payment['material_name']) ?>
                </h2>

                <p>
                    <?= h($payment['payment_method']) ?>
                </p>

            </div>

            <span class="chip">
                <?= h($payment['payment_status']) ?>
            </span>

        </div>

        <div class="payment-meta">

            <div>
                <small>Pembeli</small>
                <strong>
                    <?= h($payment['buyer_name']) ?>
                </strong>
            </div>

            <div>
                <small>Penjual</small>
                <strong>
                    <?= h($payment['seller_name']) ?>
                </strong>
            </div>

            <div>
                <small>Total pembayaran</small>
                <strong class="metric">
                    <?= rp($payment['total']) ?>
                </strong>
            </div>

        </div>

        <?php if ($payment['has_proof']): ?>

            <div class="proof-preview">

                <h3>Bukti Pembayaran</h3>

                <a target="_blank"
                   rel="noopener noreferrer"
                   href="?page=proof&oid=<?= (int)$payment['order_id'] ?>">

                    <img
                        src="?page=proof&oid=<?= (int)$payment['order_id'] ?>"
                        alt="Bukti pembayaran"
                        loading="lazy">

                </a>

                <p>Klik gambar untuk memperbesar.</p>

            </div>

        <?php endif; ?>

        <?php if (!empty($payment['note'])): ?>

            <p>
                Catatan:
                <?= h($payment['note']) ?>
            </p>

        <?php endif; ?>

        <?php if (
            $payment['payment_status'] === 'Menunggu verifikasi'
            && $payment['order_status'] === 'Menunggu konfirmasi'
            && $payment['has_proof']
        ): ?>

            <?php
            formstart('payment_review');
            hidden('oid', $payment['order_id']);
            ?>

            <div class="field">

                <label>Keputusan verifikasi</label>

                <select name="decision" required>

                    <option value="">
                        Pilih keputusan
                    </option>

                    <option value="Disetujui">
                        Setujui pembayaran
                    </option>

                    <option value="Ditolak">
                        Tolak pembayaran
                    </option>

                </select>

            </div>

            <div class="field">

                <label>Catatan admin</label>

                <textarea
                    name="note"
                    maxlength="250"
                    rows="3"
                    placeholder="Wajib diisi jika pembayaran ditolak."></textarea>

            </div>

            <button type="submit"
                    onclick="return confirm('Simpan keputusan verifikasi?')">

                Simpan Keputusan

            </button>

            </form>

        <?php elseif (
            $payment['payment_status'] === 'Disetujui'
        ): ?>

            <div class="notice">
                ✓ Pembayaran sudah diverifikasi.
            </div>

        <?php elseif (
            $payment['payment_status'] === 'Ditolak'
        ): ?>

            <p>
                Menunggu pembeli mengunggah ulang bukti pembayaran.
            </p>

        <?php else: ?>

            <p>Belum ada pembayaran yang dapat diverifikasi.</p>

        <?php endif; ?>

    </section>

<?php endforeach; ?>
