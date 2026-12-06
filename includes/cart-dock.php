<?php
if(!defined('SISAUSAHA_ENTRY')||$role!=='Pembeli'){http_response_code(403);exit;}
$miniCart=$_SESSION['carts'][$id]??[];
if(!$miniCart)return;
$miniTotal=0;$miniQty=0;
foreach($miniCart as $miniId=>$miniAmount){$miniMaterial=q('SELECT price FROM materials WHERE id=?',[$miniId])->fetch();if($miniMaterial)$miniTotal+=round($miniAmount*$miniMaterial['price'],2);$miniQty++;}
?>
<div class="market-dock"><div class="dock-inner"><div class="dock-total"><small>🛒 <?=h($miniQty)?> jenis bahan di keranjang</small><strong><?=rp($miniTotal)?></strong></div><a class="btn secondary" href="?page=cart">Lihat Keranjang</a><a class="btn" href="?page=cart">Checkout →</a></div></div>
