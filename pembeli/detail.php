<?php
if (!defined('SISAUSAHA_ENTRY')) {http_response_code(403); exit;}
$m=q("SELECT m.*,u.name AS seller FROM materials m JOIN users u ON u.id=m.seller_id WHERE m.id=? AND m.status='Disetujui' AND u.status='Aktif'",[(int)($_GET['mid']??0)])->fetch();
if(!$m){echo '<p>Bahan tidak tersedia.</p><a href="?page=search">← Kembali</a>';return;}
$remaining=max(0,round($m['stock']-($_SESSION['carts'][$id][$m['id']]??0),2));
heading($m['name'],$m['description']);
?>
<a href="?page=search" class="back-market">← Kembali ke marketplace</a>
<section class="card detail-market"><div><?=materialPhoto($m)?></div><div><span class="chip"><?=h($m['category'])?></span><h2 style="margin-top:16px"><?=h($m['name'])?></h2><strong class="metric"><?=rp($m['price'])?> / <?=h($m['unit'])?></strong><p><?=h($m['description'])?></p><hr><h3>Informasi bahan</h3><p>Jumlah tersedia: <?=h($m['stock']+0)?> <?=h($m['unit'])?></p><p>Lokasi: <?=h($m['location'])?></p><p>Penjual: <?=h($m['seller'])?></p><?php formstart('favorite');hidden('mid',$m['id']);?><button class="secondary">♡ Tambah / hapus favorit</button></form></div></section>
<a class="btn secondary"
   href="?page=chat&with=<?= h($m['seller_id']) ?>">
    💬 Hubungi Penjual
</a>
<div class="market-dock detail-dock"><div class="dock-inner">
<?php formstart('cart_add');hidden('mid',$m['id']);hidden('return_page','detail'); ?>
<div class="dock-form" data-price="<?=h($m['price'])?>"><div class="dock-total"><small>Subtotal bahan</small><strong data-subtotal><?=rp($m['price']*min(1,$remaining))?></strong></div><div class="qty-control"><button type="button" data-step="-1" aria-label="Kurangi jumlah" <?=$remaining<=0?'disabled':''?>>−</button><input aria-label="Jumlah pesanan" type="number" name="quantity" min="0.01" max="<?=h($remaining)?>" step="0.01" value="<?=h(min(1,$remaining))?>" required <?=$remaining<=0?'disabled':''?>><button type="button" data-step="1" aria-label="Tambah jumlah" <?=$remaining<=0?'disabled':''?>>+</button></div><button class="add-cart" <?=$remaining<=0?'disabled':''?>><?=$remaining<=0?'Stok habis / di keranjang':'+ Keranjang'?></button><a class="btn secondary dock-cart-link" href="?page=cart">🛒 Keranjang (<?=count($_SESSION['carts'][$id]??[])?>)</a></div></form>
</div></div>
<?php if (
    isset($m['latitude'], $m['longitude'])
    && is_numeric($m['latitude'])
    && is_numeric($m['longitude'])
): ?>

<div class="location-picker">

    <h3>📍 Lokasi Pengambilan Bahan</h3>

    <p><?= h($m['location'] ?? 'Lokasi penjual') ?></p>

    <div id="buyerMap"></div>

    <a class="btn secondary"
       target="_blank"
       rel="noopener noreferrer"
       href="https://www.google.com/maps/dir/?api=1&destination=<?= (float)$m['latitude'] ?>,<?= (float)$m['longitude'] ?>">
        Lihat Rute Pengambilan
    </a>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    if (typeof L === 'undefined') { document.getElementById('buyerMap').textContent = 'Peta tidak dapat dimuat.'; return; }
    const lat = <?= (float)$m['latitude'] ?>;
    const lng = <?= (float)$m['longitude'] ?>;

    const map = L.map('buyerMap')
        .setView([lat, lng], 15);

    L.tileLayer(
        'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
        {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        }
    ).addTo(map);

    L.marker([lat, lng])
        .addTo(map)
        .bindPopup('Lokasi pengambilan bahan')
        .openPopup();

});
</script>

<?php else: ?>

<div class="location-picker">
    <h3>📍 Lokasi Pengambilan</h3>
    <p>Penjual belum menambahkan titik lokasi.</p>
</div>


<?php endif; ?>

<?php

$reviewList = rows(
    "SELECT r.*, u.name
     FROM reviews r
     JOIN users u ON u.id = r.buyer_id
     WHERE r.material_id = ?
     ORDER BY r.created_at DESC",
    [$m['id']]
);

$reviewStats = q(
    "SELECT AVG(rating) AS average,
            COUNT(*) AS total
     FROM reviews
     WHERE material_id = ?",
    [$m['id']]
)->fetch();

$average = (float)($reviewStats['average'] ?? 0);
$totalReview = (int)($reviewStats['total'] ?? 0);

?>

<section class="review-section">

    <h2>Penilaian & Ulasan Pembeli</h2>

    <div class="review-summary">

        <div class="review-score">
            <?= number_format($average, 1) ?>
        </div>

        <div>

            <div class="review-stars">
                <?= str_repeat('★', (int)round($average)) ?>
                <?= str_repeat('☆', 5 - (int)round($average)) ?>
            </div>

            <small>
                <?= $totalReview ?> ulasan pembeli
            </small>

        </div>

    </div>

    <?php if (!$reviewList): ?>

        <p>Belum ada ulasan untuk bahan ini.</p>

    <?php endif; ?>

    <?php foreach ($reviewList as $review): ?>

        <div class="review-item">

            <div class="review-user">

                <div class="review-avatar">
                    <?= h(mb_strtoupper(
                        mb_substr($review['name'], 0, 1)
                    )) ?>
                </div>

                <div>

                    <strong>
                        <?= h($review['name']) ?>
                    </strong>

                    <div class="review-date">
                        <?= date(
                            'd-m-Y',
                            strtotime($review['created_at'])
                        ) ?>
                        · Pembelian terverifikasi
                    </div>

                </div>

            </div>

            <div class="review-stars">
                <?= str_repeat('★', (int)$review['rating']) ?>
                <?= str_repeat('☆', 5 - (int)$review['rating']) ?>
            </div>

            <p><?= nl2br(h($review['comment'])) ?></p>

        </div>

    <?php endforeach; ?>

</section>
<?php if (
    isset($m['normal_price']) &&
    (float)$m['normal_price'] > (float)$m['price']
): ?>

    <?php

    $saving = (float)$m['normal_price'] - (float)$m['price'];

    $percentage = round(
        ($saving / (float)$m['normal_price']) * 100
    );

    ?>

    <section class="saving-product">

        <h3>♻ Lebih Hemat dengan SisaUsaha</h3>

        <p>
            Harga bahan baru:
            <del><?= rp($m['normal_price']) ?></del>
            / <?= h($m['unit']) ?>
        </p>

        <p>
            Harga SisaUsaha:
            <strong><?= rp($m['price']) ?></strong>
            / <?= h($m['unit']) ?>
        </p>

        <div class="saving-product-value">

            <strong>
                Hemat <?= $percentage ?>%
            </strong>

            <span>
                <?= rp($saving) ?>
                per <?= h($m['unit']) ?>
            </span>

        </div>

        <small>
            Berdasarkan harga pembanding yang diberikan penjual.
        </small>

    </section>

<?php endif; ?>