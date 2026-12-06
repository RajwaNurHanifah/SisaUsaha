
<?php
if (!defined('SISAUSAHA_ENTRY')) {
    http_response_code(403);
    exit;
}

if (
    $role !== 'Pembeli' ||
    ($o['status'] ?? '') !== 'Selesai'
) {
    return;
}

$review = q(
    "SELECT * FROM reviews
     WHERE order_id = ? AND buyer_id = ?",
    [$o['id'], $id]
)->fetch();
?>

<?php if ($review): ?>

    <div class="review-completed">
        <span class="review-stars">
            <?= str_repeat('★', (int)$review['rating']) ?>
            <?= str_repeat('☆', 5 - (int)$review['rating']) ?>
        </span>

        <small>Sudah diulas</small>
    </div>

<?php else: ?>

    <details class="review-form">

        <summary class="review-button">
            ★ Berikan Ulasan
        </summary>

        <?php
        formstart('review');
        hidden('oid', $o['id']);
        ?>

        <h3>Bagaimana kualitas bahannya?</h3>

        <p>Berikan penilaian terhadap bahan yang Anda terima.</p>

        <div class="star-rating">

            <?php for ($star = 5; $star >= 1; $star--): ?>

                <input type="radio"
                       name="rating"
                       id="star-<?= (int)$o['id'] ?>-<?= $star ?>"
                       value="<?= $star ?>"
                       required>

                <label
                    for="star-<?= (int)$o['id'] ?>-<?= $star ?>"
                    title="<?= $star ?> bintang">
                    ★
                </label>

            <?php endfor; ?>

        </div>

        <label>Ulasan Anda</label>

        <textarea
            name="comment"
            placeholder="Ceritakan pengalaman Anda membeli bahan ini..."
            rows="4"
            maxlength="1000"
            required></textarea>

        <button type="submit">
            Kirim Ulasan
        </button>

        </form>

    </details>

<?php endif; ?>
