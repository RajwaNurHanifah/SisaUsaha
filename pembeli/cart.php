<?php
if(!defined('SISAUSAHA_ENTRY')){http_response_code(403);exit;}
heading('Keranjang Belanja','Periksa bahan, jumlah dan total sebelum mengajukan pesanan.','search','+ Cari Bahan');
$cart=$_SESSION['carts'][$id]??[];$total=0;$valid=true;
if(!$cart){echo '<section class="card"><h2>Keranjang masih kosong</h2><p>Temukan bahan sisa untuk kebutuhan produksi Anda.</p><a class="btn" href="?page=search">Jelajahi bahan</a></section>';return;}
echo '<div class="split"><section class="card"><h2>Daftar bahan</h2>';
foreach($cart as $mid=>$qty){$m=q('SELECT m.*,u.name AS seller,u.status AS seller_status FROM materials m JOIN users u ON u.id=m.seller_id WHERE m.id=?',[$mid])->fetch();$ok=$m&&$m['status']==='Disetujui'&&$m['seller_status']==='Aktif'&&$qty<=$m['stock'];$valid=$valid&&$ok;$sub=$m?round($qty*$m['price'],2):0;$total+=$sub;echo '<article style="border-bottom:1px solid #e0e6dc;padding:16px 0"><h3>'.h($m['name']??'Bahan tidak tersedia').'</h3><p>'.h($m['seller']??'').' · '.($m?rp($m['price']).'/'.h($m['unit']):'').'</p>';if($m){echo '<p>Stok: '.h($m['stock']+0).' '.h($m['unit']).'</p>';formstart('cart_update');hidden('mid',$mid);echo '<div class="row"><input aria-label="Jumlah" type="number" name="quantity" min="0.01" step="0.01" max="'.h($m['stock']).'" value="'.h($qty).'" required style="max-width:120px"><button class="secondary">Perbarui</button></div></form>';}if(!$ok)echo '<p class="error">Bahan atau jumlah tidak tersedia.</p>';echo '<strong class="metric">'.rp($sub).'</strong>';formstart('cart_remove');hidden('mid',$mid);echo '<button class="secondary">Hapus</button></form></article>';}
echo '</section><section class="card" style="align-self:start"><h2>Ringkasan checkout</h2><p>'.count($cart).' jenis bahan</p><strong class="metric">'.rp($total).'</strong><p>Pilih metode pembayaran sebelum membuat pesanan.</p>';if($valid){echo '<p>Pastikan jumlah pesanan sudah sesuai.</p>'; }else echo '<p class="error">Perbaiki bahan yang tidak tersedia terlebih dahulu.</p>';echo '</section></div>';

?>
<?php if ($cart): ?>

<section class="card checkout-payment">

    <h2>Metode Pembayaran</h2>

    <p>Pilih metode pembayaran yang Anda inginkan.</p>

    <?php formstart('cart_checkout'); ?>

    <label class="payment-option">

        <input type="radio"
               name="payment_method"
               value="QRIS"
               required>

        <span class="payment-icon">▦</span>

        <span>
            <strong>QRIS</strong>
            <small>Simulasi pembayaran QRIS; tidak menggunakan uang sungguhan.</small>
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
            <small>Simulasi transfer bank; tidak menggunakan uang sungguhan.</small>
        </span>

    </label>

    <label class="payment-option">

        <input type="radio"
               name="payment_method"
               value="COD"
               required>

        <span class="payment-icon">💵</span>

        <span>
            <strong>COD / Bayar di Tempat</strong>
            <small>Bayar langsung saat mengambil bahan.</small>
        </span>

    </label>

    <div class="market-dock">
        <div class="dock-inner">

            <div class="dock-total">

                <small>
                    Total pembayaran · <?= count($cart) ?> jenis bahan
                </small>

                <strong><?= rp($total) ?></strong>

            </div>

            <button type="submit"
                    <?= !$valid ? 'disabled' : '' ?>>

                <?= $valid
                    ? 'Buat Pesanan'
                    : 'Periksa stok dahulu' ?>

            </button>

        </div>
    </div>

    </form>

</section>

<?php endif; ?>

