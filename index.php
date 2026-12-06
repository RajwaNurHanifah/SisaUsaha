<?php
define('SISAUSAHA_ENTRY', true);
require __DIR__.'/config.php';
require __DIR__.'/includes/migration.php';
require __DIR__.'/includes/helpers.php';
require __DIR__.'/includes/payment-config.php';
$page=$_GET['page']??'home'; $error=''; $u=isset($_SESSION['uid'])?q('SELECT * FROM users WHERE id=? AND status=\'Aktif\'',[$_SESSION['uid']])->fetch():false; $role=$u['role']??'';$id=$u['id']??0;
if($page==='proof'){require __DIR__.'/actions/proof.php';exit;}
// API chat dan notifikasi
if (($_GET['api'] ?? '') === 'chat') {
    require __DIR__.'/api/chat.php';
    exit;
}
// API notifikasi pembayaran dan pesanan
if (($_GET['api'] ?? '') === 'notifications') {
    require __DIR__.'/api/notifications.php';
    exit;
}
require __DIR__.'/actions/chat.php';
require __DIR__.'/actions/handle.php';
$menus=['Pembeli'=>['home'=>'Ringkasan','search'=>'Cari Bahan','cart'=>'Keranjang','orders'=>'Pesanan Saya','favorites'=>'Favorit','history'=>'Riwayat Transaksi','profile'=>'Profil Usaha'],'Penjual'=>['home'=>'Ringkasan','materials'=>'Bahan Saya','add'=>'Tambah Bahan','orders'=>'Pesanan','history'=>'Transaksi','profile'=>'Profil Usaha'],'Admin'=>['home'=>'Ringkasan','verify'=>'Verifikasi UMKM','moderation'=>'Moderasi Bahan','users'=>'Pengguna','reports'=>'Laporan & Sengketa','analytics'=>'Analitik']];
$routes=[
'Pembeli'=>['home'=>'pembeli/dashboard.php','search'=>'pembeli/marketplace.php','favorites'=>'pembeli/marketplace.php','detail'=>'pembeli/detail.php','cart'=>'pembeli/cart.php','orders'=>'shared/pesanan.php','history'=>'shared/pesanan.php','profile'=>'shared/profil.php'],
'Penjual'=>['home'=>'penjual/dashboard.php','materials'=>'penjual/bahan.php','add'=>'penjual/tambah-bahan.php','edit'=>'penjual/tambah-bahan.php','orders'=>'shared/pesanan.php','history'=>'shared/pesanan.php','profile'=>'shared/profil.php'],
'Admin'=>['home'=>'admin/dashboard.php','analytics'=>'admin/dashboard.php','verify'=>'admin/pengguna.php','users'=>'admin/pengguna.php','moderation'=>'admin/moderasi.php','reports'=>'admin/laporan.php']];
// Menu chat pembeli dan penjual
$menus['Pembeli']['chat'] = 'Pesan';
$menus['Penjual']['chat'] = 'Pesan';

$routes['Pembeli']['chat'] = 'shared/chat.php';
$routes['Penjual']['chat'] = 'shared/chat.php';

$menus['Admin']['payments'] = 'Pembayaran';
$routes['Admin']['payments'] = 'admin/pembayaran.php';
// Smart Material Matching
$menus['Pembeli'] = array_slice($menus['Pembeli'],0,2,true) + ['matching'=>'Smart Material Matching'] + array_slice($menus['Pembeli'],2,null,true);

$routes['Pembeli']['matching'] = 'pembeli/matching.php';
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>SisaUsaha</title><link rel="stylesheet" href="assets/css/style.css">
<!-- Leaflet Maps -->
<link rel="stylesheet"
      href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js">
</script>
</head><body>
<?php if(!$u){require __DIR__.'/auth/'.($page==='register'?'register':'login').'.php';}else{
if(!isset($routes[$role][$page]))$page='home';
require __DIR__.'/includes/sidebar.php';echo '<main>';
if($role==='Pembeli'&&!empty($_SESSION['cart_notice'])){echo '<div class="notice" role="status">'.h($_SESSION['cart_notice']).'</div>';unset($_SESSION['cart_notice']);}
if($error)echo '<div class="notice error">'.h($error).'</div>';
$available="SELECT * FROM materials WHERE status='Disetujui' AND stock>0 AND seller_id IN (SELECT id FROM users WHERE status='Aktif')";
$orderBase='SELECT o.*,m.name,m.unit,u.name AS buyer,s.name AS seller FROM orders o JOIN materials m ON m.id=o.material_id JOIN users u ON u.id=o.buyer_id JOIN users s ON s.id=m.seller_id';
$orderWhere=$role==='Pembeli'?' WHERE o.buyer_id=?':' WHERE m.seller_id=?';
if($page==='login')$page='home';require __DIR__.'/'.$routes[$role][$page];if($role==='Pembeli'&&in_array($page,['home','search','favorites'],true))require __DIR__.'/includes/cart-dock.php';echo '</main></div>';}
?><script src="assets/js/app.js"></script>
<?php if ($u): ?>

<div id="sisa-notifications"
     data-user="<?= (int)$id ?>"
     data-role="<?= h($role) ?>">
</div>

<?php endif; ?>
</body></html>
