
<?php
if (!defined('SISAUSAHA_ENTRY')) {
    http_response_code(403);
    exit;
}

$method = $o['payment_method'] ?? '';
?>

<div class="payment-display">

    <?php if ($method === 'COD'): ?>

        <h3>💵 Bayar di Tempat</h3>

        <p>Bayar langsung kepada penjual saat mengambil bahan.</p>

        <strong class="metric">
            <?= rp($o['total']) ?>
        </strong>

        <p>
            <?= $o['status'] === 'Selesai'
                ? 'Pembayaran selesai'
                : 'Belum dibayar' ?>
        </p>

    <?php elseif ($method === 'QRIS'): ?>

        <h3>▦ Pembayaran QRIS</h3>

        <?php if ($paymentConfig['demo']): ?>

            <div class="qris-placeholder">
                <strong>QRIS</strong>
                <span>MODE SIMULASI</span>
            </div>

            <p>Gunakan bukti pembayaran contoh untuk pengujian.</p>

        <?php else: ?>

            <img class="qris-image"
                 src="<?= h($paymentConfig['qris']['image']) ?>"
                 alt="QRIS SisaUsaha">

        <?php endif; ?>

        <p>Total pembayaran:</p>

        <strong class="metric">
            <?= rp($o['total']) ?>
        </strong>

    <?php elseif ($method === 'Transfer Bank'): ?>

        <h3>🏦 Transfer Bank</h3>

        <div class="bank-information">

            <p><?= h($p['bank'] ?? '') ?></p>

            <strong class="bank-number">
                <?= h($p['account_number'] ?? '') ?>
            </strong>

            <p>Atas nama: <?= h($p['account_name'] ?? '') ?></p>

        </div>

        <p>Total pembayaran:</p>

        <strong class="metric">
            <?= rp($o['total']) ?>
        </strong>

        <?php if ($paymentConfig['demo']): ?>
            <p>Mode simulasi — jangan melakukan transfer sungguhan.</p>
        <?php endif; ?>

    <?php endif; ?>

    <?php if (
        $role === 'Pembeli' &&
        $p &&
        $method !== 'COD' &&
        $o['status'] === 'Menunggu konfirmasi' &&
        in_array($p['status'], [
            'Menunggu pembayaran',
            'Ditolak'
        ], true)
    ): ?>

        <?php
        formstart('payment_submit');
        hidden('oid', $oid);
        ?>

        <div class="field">

            <label>Unggah bukti pembayaran</label>

            <input type="file"
                   name="proof"
                   accept="image/jpeg,image/png,image/webp"
                   required>

        </div>

        <button type="submit">
            Konfirmasi Pembayaran
        </button>

        </form>

    <?php elseif (
        $p &&
        $p['status'] === 'Menunggu verifikasi'
    ): ?>

        <p class="notice">
            Pembayaran sedang diperiksa admin.
        </p>

    <?php elseif (
        $p &&
        $p['status'] === 'Disetujui'
    ): ?>

        <p class="notice">
            ✓ Pembayaran berhasil diverifikasi.
        </p>

    <?php endif; ?>

</div>
