
<?php
if (!defined('SISAUSAHA_ENTRY')) {
    http_response_code(403);
    exit;
}

$editing = $page === 'edit';

$m = $editing
    ? q(
        'SELECT * FROM materials WHERE id=? AND seller_id=?',
        [(int)($_GET['mid'] ?? 0), $id]
    )->fetch()
    : [];

if ($editing && !$m) {
    echo '<p>Bahan tidak ditemukan.</p>';
    return;
}

heading(
    $editing ? 'Edit bahan' : 'Tambah bahan sisa',
    'Lengkapi informasi agar calon pembeli memahami bahan yang Anda tawarkan.'
);
?>

<section class="card">

    <h2>Informasi bahan</h2>

    <?php
    formstart($editing ? 'editmaterial' : 'material');

    if ($editing) {
        hidden('mid', $m['id']);
    }

    field(
        'name',
        'Nama bahan',
        'text',
        $m['name'] ?? ''
    );
    ?>

    <div class="field">
        <label>Kategori</label>

        <select name="category">

            <?php foreach ($categories as $c): ?>

                <option
                    <?= ($m['category'] ?? '') === $c
                        ? 'selected' : '' ?>>

                    <?= h($c) ?>

                </option>

            <?php endforeach; ?>

        </select>
    </div>

    <div class="field">

        <label>Deskripsi</label>

        <textarea name="description"
                  required
                  rows="4"><?= h($m['description'] ?? '') ?></textarea>

    </div>

    <div class="grid">


<?php
field(
    'price',
    'Harga jual bahan sisa (Rp)',
    'number',
    $m['price'] ?? ''
);
?>

<div class="field">

    <label>Harga bahan baru per satuan (Rp)</label>

    <input type="number"
           name="normal_price"
           min="0.01"
           step="0.01"
           value="<?= h($m['normal_price'] ?? '') ?>"
           placeholder="Contoh: 50000">

    <small style="color:#6b7a70;">
        Opsional. Digunakan untuk menghitung
        penghematan biaya pembeli.
    </small>

</div>

<?php
field(
    'stock',
    'Stok',
    'number',
    $m['stock'] ?? ''
);
?>


        <div>
            <label>Satuan</label>

            <select name="unit">

                <?php foreach (['kg', 'liter', 'lembar', 'pcs'] as $unit): ?>

                    <option
                        <?= ($m['unit'] ?? '') === $unit
                            ? 'selected' : '' ?>>

                        <?= h($unit) ?>

                    </option>

                <?php endforeach; ?>

            </select>
        </div>

    </div>

    <?php
    field(
        'location',
        'Alamat pengambilan',
        'text',
        $m['location'] ?? ''
    );
    ?>

    <!-- PETA LOKASI -->

    <div class="location-picker">

        <h3>📍 Lokasi Pengambilan</h3>

        <p>
            Pilih titik lokasi pada peta atau gunakan lokasi Anda saat ini.
        </p>

        <div id="sellerMap"
             style="height:350px;width:100%;border-radius:12px;">
        </div>

        <button type="button"
                class="btn secondary"
                id="useMyLocation">

            📍 Gunakan Lokasi Saya

        </button>

        <div class="grid">

            <div class="field">

                <label>Latitude</label>

                <input type="text"
                       name="latitude"
                       id="latitude"
                       value="<?= h($m['latitude'] ?? '') ?>"
                       placeholder="Pilih titik pada peta"
                       readonly>

            </div>

            <div class="field">

                <label>Longitude</label>

                <input type="text"
                       name="longitude"
                       id="longitude"
                       value="<?= h($m['longitude'] ?? '') ?>"
                       placeholder="Pilih titik pada peta"
                       readonly>

            </div>

        </div>

    </div>

    <!-- FOTO BAHAN -->

    <div class="field">

        <label>
            Foto bahan (JPG, PNG, WebP · maksimal 5 MB)
        </label>

        <?php
        if ($editing) {
            echo materialPhoto($m);
        }
        ?>

        <input type="file"
               name="photo"
               accept="image/jpeg,image/png,image/webp">

    </div>

    <p>
        Perubahan bahan akan ditinjau kembali oleh admin.
    </p>

    <button type="submit">
        Simpan Bahan
    </button>

    <button type="submit"
            name="draft"
            value="1"
            class="secondary">

        Simpan Draft

    </button>

    </form>

</section>

<script>
document.addEventListener('DOMContentLoaded', function () {

    if (typeof L === 'undefined') {
        document.getElementById('sellerMap').textContent =
            'Peta gagal dimuat. Periksa koneksi internet.';
        return;
    }

    const latitudeInput =
        document.getElementById('latitude');

    const longitudeInput =
        document.getElementById('longitude');

    const oldLat = parseFloat(latitudeInput.value);
    const oldLng = parseFloat(longitudeInput.value);

    const hasLocation =
        Number.isFinite(oldLat) &&
        Number.isFinite(oldLng) &&
        Math.abs(oldLat) <= 90 &&
        Math.abs(oldLng) <= 180;

    const map = L.map('sellerMap').setView(
        hasLocation
            ? [oldLat, oldLng]
            : [0.5071, 101.4478],
        hasLocation ? 16 : 13
    );

    L.tileLayer(
        'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
        {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        }
    ).addTo(map);

    let marker;

    function setLocation(lat, lng) {

        if (marker) {

            marker.setLatLng([lat, lng]);

        } else {

            marker = L.marker(
                [lat, lng],
                { draggable: true }
            ).addTo(map);

            marker.on('dragend', function () {

                const position = marker.getLatLng();

                setLocation(
                    position.lat,
                    position.lng
                );

            });
        }

        latitudeInput.value = lat.toFixed(8);
        longitudeInput.value = lng.toFixed(8);

        marker.bindPopup(
            'Lokasi pengambilan bahan'
        ).openPopup();
    }

    // Tampilkan lokasi sebelumnya saat edit bahan
    if (hasLocation) {
        setLocation(oldLat, oldLng);
    }

    // Pilih lokasi dengan klik peta
    map.on('click', function (e) {

        setLocation(
            e.latlng.lat,
            e.latlng.lng
        );

    });

    // Gunakan GPS perangkat
    document.getElementById('useMyLocation')
        .addEventListener('click', function () {

        if (!navigator.geolocation) {

            alert('Browser tidak mendukung lokasi.');
            return;
        }

        navigator.geolocation.getCurrentPosition(

            function (position) {

                const lat = position.coords.latitude;
                const lng = position.coords.longitude;

                map.setView([lat, lng], 16);

                setLocation(lat, lng);
            },

            function () {

                alert(
                    'Lokasi tidak dapat diakses. Silakan pilih lokasi secara manual pada peta.'
                );
            },

            {
                enableHighAccuracy: true,
                timeout: 10000
            }

        );

    });

});
</script>
