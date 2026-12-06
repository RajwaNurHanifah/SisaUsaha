
<?php

if (!defined('SISAUSAHA_ENTRY') || $role !== 'Pembeli') {
    http_response_code(403);
    exit;
}

heading(
    'Smart Material Matching',
    'Temukan rekomendasi bahan sisa sesuai kebutuhan usaha Anda.'
);

// ATURAN REKOMENDASI BERDASARKAN JENIS USAHA

$businessRules = [

    'kerajinan' => [
        'label' => 'Kerajinan Tangan',
        'keywords' => [
            'kain', 'perca', 'katun', 'kayu',
            'plastik', 'kardus', 'kertas',
            'botol', 'denim'
        ],
        'ideas' => 'Tas handmade, dompet, dekorasi dan aksesori.'
    ],

'fashion' => [
    'label' => 'Fashion dan Tekstil',
    'keywords' => [
        'kain', 'katun', 'perca',
        'denim', 'benang', 'tekstil',
        'kulit sintetis', 'kulit imitasi',
        'kulit sapi', 'kanvas', 'poliester'
    ],
    'exclude' => [
        'kulit nanas', 'kulit buah',
        'kulit pisang', 'kulit jeruk',
        'ampas kopi', 'minyak jelantah'
    ],
    'ideas' => 'Pakaian, tas, aksesori dan produk patchwork.'
],

    'pertanian' => [
        'label' => 'Pertanian dan Perkebunan',
        'keywords' => [
            'ampas', 'kopi', 'organik',
            'serbuk', 'sekam', 'kulit buah', 'kompos'
        ],
        'ideas' => 'Kompos dan bahan campuran media tanam setelah pengolahan yang sesuai.'
    ],

    'furnitur' => [
        'label' => 'Furnitur dan Dekorasi',
        'keywords' => [
            'kayu', 'papan', 'bambu',
            'triplek', 'rotan', 'kain'
        ],
        'ideas' => 'Rak, dekorasi dan produk furnitur daur ulang.'
    ],

    'kemasan' => [
        'label' => 'Kemasan Produk',
        'keywords' => [
            'kardus', 'kertas', 'karton',
            'kemasan', 'plastik'
        ],
        'ideas' => 'Kemasan nonpangan, kotak produk dan pelindung barang.'
    ],

    'daurulang' => [
        'label' => 'Pengolahan dan Daur Ulang',
        'keywords' => [
            'plastik', 'kertas', 'jelantah',
            'botol', 'kardus', 'logam', 'kaca'
        ],
        'ideas' => 'Produk daur ulang melalui proses pengolahan yang sesuai.'
    ]

];

$business = $_GET['business'] ?? '';
$product = trim($_GET['product'] ?? '');
$budget = max(0, (float)($_GET['budget'] ?? 0));
$quantity = max(0, (float)($_GET['quantity'] ?? 0));
$unit = $_GET['unit'] ?? 'kg';
$location = trim($_GET['location'] ?? ($u['location'] ?? ''));

$searched = isset($_GET['analyze']);

$results = [];
$matchingError = '';


// ANALISIS KEBUTUHAN PEMBELI

if ($searched) {

    if (
        !isset($businessRules[$business]) ||
        $budget <= 0 ||
        $quantity <= 0 ||
        !in_array($unit, ['kg', 'liter', 'pcs', 'lembar'], true)
    ) {

        $matchingError =
            'Lengkapi jenis usaha, anggaran dan jumlah kebutuhan.';

    } else {

        $materials = rows(
            "SELECT m.*, u.name AS seller
             FROM materials m
             JOIN users u ON u.id = m.seller_id
             WHERE m.status = 'Disetujui'
             AND m.stock > 0
             AND u.status = 'Aktif'
             AND m.unit = ?",
            [$unit]
        );

        $rule = $businessRules[$business];

        foreach ($materials as $item) {

            $score = 0;
            $reasons = [];

            $text = strtolower(
                $item['name'] . ' ' .
                $item['category'] . ' ' .
                $item['description']
            );

            // 1. KESESUAIAN JENIS USAHA - 40 POIN

           // Hindari bahan yang tidak relevan
$excluded = false;

foreach ($rule['exclude'] ?? [] as $word) {

    if (stripos($text, $word) !== false) {
        $excluded = true;
        break;
    }
}

if ($excluded) {
    continue;
}
if ($business === 'fashion' && in_array($item['category'], ['Organik','Daur ulang','Kemasan'], true)) { continue; }
            $businessMatch = false;

            foreach ($rule['keywords'] as $keyword) {

                if (stripos($item['name'].' '.$item['category'], $keyword) !== false) {

                    $businessMatch = true;
                    break;
                }
            }

            if (!$businessMatch) {
                continue;
            }

            $score += 40;

            $reasons[] =
                'Sesuai dengan jenis usaha ' . $rule['label'];


            // 2. KESESUAIAN ANGGARAN - 25 POIN

            $estimatedTotal =
                round($item['price'] * $quantity, 2);

                // Hanya rekomendasikan bahan yang memenuhi kebutuhan
if (
    $estimatedTotal > $budget ||
    (float)$item['stock'] < $quantity
) {
    continue;
}

            if ($estimatedTotal <= $budget) {

                $score += 25;

                $reasons[] = 'Sesuai dengan anggaran Anda';

            } else {

                $reasons[] = 'Melebihi anggaran yang ditentukan';
            }


            // 3. KETERSEDIAAN STOK - 20 POIN

            if ($item['stock'] >= $quantity) {

                $score += 20;

                $reasons[] = 'Stok mencukupi kebutuhan';

            } else {

                $reasons[] = 'Stok belum mencukupi kebutuhan';
            }


            // 4. KESESUAIAN LOKASI - 15 POIN

            if (
                $location !== '' &&
                stripos($item['location'], $location) !== false
            ) {

                $score += 15;

                $reasons[] = 'Lokasi sesuai preferensi';

            } elseif ($location === '') {

                $reasons[] = 'Preferensi lokasi tidak ditentukan';

            } else {

                $reasons[] = 'Lokasi berbeda dari preferensi';
            }


            // KESESUAIAN KATA KUNCI PRODUK
            // Digunakan sebagai pembeda jika skor sama.

            $productMatch = 0;

            $words = preg_split(
                '/\s+/',
                strtolower($product),
                -1,
                PREG_SPLIT_NO_EMPTY
            );

            foreach ($words as $word) {

                if (
                    strlen($word) >= 3 &&
                    stripos($text, $word) !== false
                ) {
                    $productMatch++;
                }
            }


            // NORMALISASI SKOR JIKA LOKASI TIDAK DIISI

            $maximumScore = $location === '' ? 85 : 100;

            $item['match_score'] = round(
                ($score / $maximumScore) * 100
            );

            $item['reasons'] = $reasons;
            $item['estimated_total'] = $estimatedTotal;
            $item['ideas'] = $rule['ideas'];
            $item['product_match'] = $productMatch;

            $item['feasible'] =
                $estimatedTotal <= $budget &&
                $item['stock'] >= $quantity;

            $results[] = $item;
        }


        // URUTKAN REKOMENDASI TERBAIK

        usort($results, function ($a, $b) {

            return
                ($b['feasible'] <=> $a['feasible'])
                ?: ($b['match_score'] <=> $a['match_score'])
                ?: ($b['product_match'] <=> $a['product_match'])
                ?: ($a['estimated_total'] <=> $b['estimated_total']);
        });

        $results = array_slice($results, 0, 6);
    }
}

?>

<section class="matching-banner">

    <span>✦ SMART MATERIAL MATCHING</span>

    <h2>Temukan bahan yang cocok untuk usahamu.</h2>

    <p>
        Ceritakan kebutuhan usaha Anda.
        Sistem akan menganalisis dan merekomendasikan
        bahan sisa yang paling sesuai.
    </p>

</section>


<section class="card matching-filter">

    <h2>Analisis Kebutuhan Usaha</h2>

    <p>
        Lengkapi informasi berikut untuk mendapatkan
        rekomendasi bahan.
    </p>

    <form method="GET">

        <input type="hidden" name="page" value="matching">

        <div class="field">

            <label>Jenis usaha</label>

            <select name="business" required>

                <option value="">Pilih jenis usaha</option>

                <?php foreach ($businessRules as $key => $rule): ?>

                    <option value="<?= h($key) ?>"
                        <?= $business === $key ? 'selected' : '' ?>>

                        <?= h($rule['label']) ?>

                    </option>

                <?php endforeach; ?>

            </select>

        </div>

        <div class="field">

            <label>Produk yang ingin dibuat</label>

            <input type="text"
                   name="product"
                   value="<?= h($product) ?>"
                   placeholder="Contoh: Tas dan dompet handmade">

        </div>

        <div class="grid">

            <div class="field">

                <label>Total anggaran (Rp)</label>

                <input type="number"
                       name="budget"
                       min="1"
                       value="<?= $budget > 0 ? h($budget) : '' ?>"
                       placeholder="100000"
                       required>

            </div>

            <div class="field">

                <label>Jumlah kebutuhan</label>

                <input type="number"
                       name="quantity"
                       min="0.01"
                       step="0.01"
                       value="<?= $quantity > 0 ? h($quantity) : '' ?>"
                       placeholder="3"
                       required>

            </div>

            <div class="field">

                <label>Satuan</label>

                <select name="unit">

                    <?php foreach (['kg', 'liter', 'pcs', 'lembar'] as $s): ?>

                        <option value="<?= h($s) ?>"
                            <?= $unit === $s ? 'selected' : '' ?>>

                            <?= h($s) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

        </div>

        <div class="field">

            <label>Lokasi yang diutamakan</label>

            <input type="text"
                   name="location"
                   value="<?= h($location) ?>"
                   placeholder="Contoh: Pekanbaru atau Sukajadi">

        </div>

        <button type="submit"
                name="analyze"
                value="1">

            ✦ Analisis Kebutuhan Bahan

        </button>

        <a href="?page=matching"
           class="btn secondary">

            Reset

        </a>

    </form>

</section>


<?php if ($matchingError): ?>

    <section class="card">
        <p><?= h($matchingError) ?></p>
    </section>

<?php elseif ($searched): ?>

    <div class="matching-heading">

        <h2>Hasil Rekomendasi</h2>

        <p>
            <?= count($results) ?> rekomendasi
            berdasarkan kebutuhan usaha Anda.
        </p>

    </div>


    <?php if (!$results): ?>

        <section class="card">

            <h3>Belum ada bahan yang cocok</h3>

            <p>
                Coba ubah jenis usaha atau satuan kebutuhan Anda.
            </p>

        </section>

    <?php endif; ?>


    <?php foreach ($results as $index => $item): ?>

        <section class="card smart-result">

            <div class="smart-product">

                <div class="smart-photo">

                    <?= materialPhoto($item) ?>

                </div>

                <div class="smart-info">

                    <?php if ($index === 0 && $item['feasible']): ?>

                        <span class="smart-best">
                            ✦ Rekomendasi Terbaik
                        </span>

                    <?php endif; ?>

                    <h2><?= h($item['name']) ?></h2>

                    <p><?= h($item['seller']) ?></p>

                    <span class="chip">
                        <?= h($item['category']) ?>
                    </span>

                    <h3 class="smart-price">

                        <?= rp($item['price']) ?>
                        / <?= h($item['unit']) ?>

                    </h3>

                    <p>
                        📍 <?= h($item['location']) ?>
                    </p>

                    <p>
                        Stok tersedia:
                        <?= h($item['stock'] + 0) ?>
                        <?= h($item['unit']) ?>
                    </p>

                    <strong>
                        Estimasi total:
                        <?= rp($item['estimated_total']) ?>
                    </strong>

                </div>

                <div class="smart-score">

                    <strong>
                        <?= (int)$item['match_score'] ?>%
                    </strong>

                    <span>Skor kecocokan</span>

                    <div class="smart-progress">

                        <div style="width:<?= (int)$item['match_score'] ?>%">
                        </div>

                    </div>

                    <small>

                        <?= $item['feasible']
                            ? 'Anggaran dan stok sesuai'
                            : 'Perlu penyesuaian kebutuhan' ?>

                    </small>

                </div>

            </div>


            <div class="smart-reasons">

                <h3>Alasan direkomendasikan</h3>

                <?php foreach ($item['reasons'] as $reason): ?>

                    <p>• <?= h($reason) ?></p>

                <?php endforeach; ?>

            </div>


            <div class="smart-ideas">

                <h3>💡 Ide Pemanfaatan</h3>

                <p><?= h($item['ideas']) ?></p>

                <small>
                    Pastikan kondisi dan karakteristik bahan
                    sesuai dengan produk yang ingin dibuat.
                </small>

            </div>


            <a class="btn"
               href="?page=detail&mid=<?= (int)$item['id'] ?>">

                Lihat Detail Bahan →

            </a>

        </section>

    <?php endforeach; ?>

    <p class="smart-disclaimer">
        Skor dihitung menggunakan metode weighted scoring,
        berdasarkan jenis usaha, anggaran, stok dan lokasi.
        Skor bukan jaminan kualitas atau keamanan bahan.
    </p>

<?php else: ?>

    <section class="card smart-empty">

        <div>✦</div>

        <h2>Rekomendasi khusus untuk Anda</h2>

        <p>
            Isi kebutuhan usaha di atas untuk memulai analisis.
        </p>

    </section>

<?php endif; ?>
