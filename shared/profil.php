<?php
if (!defined('SISAUSAHA_ENTRY')) {http_response_code(403); exit;}
heading('Profil Usaha','Kelola informasi akun dan lokasi usaha Anda.');echo '<section class="card">';formstart('profile');field('name','Nama usaha','text',$u['name']);field('location','Lokasi','text',$u['location']);echo '<p>Email: '.h($u['email']).'</p><button>Simpan perubahan</button></form></section>';
