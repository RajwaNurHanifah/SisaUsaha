
<?php

if (!defined('SISAUSAHA_ENTRY')) {
    http_response_code(403);
    exit;
}

$paymentConfig = [

    'demo' => true,

    'bank' => [
        'name' => 'Bank Demo',
        'account_number' => 'SIMULASI',
        'account_name' => 'SisaUsaha'
    ],

    'qris' => [
        'name' => 'QRIS SisaUsaha',
        'image' => 'assets/img/qris.png'
    ],

    'cod' => [
        'name' => 'Bayar di Tempat',
        'description' => 'Bayar langsung saat mengambil bahan.'
    ]

];
