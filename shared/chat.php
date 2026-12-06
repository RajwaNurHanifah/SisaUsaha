
<?php
if (!defined('SISAUSAHA_ENTRY')) {
    http_response_code(403);
    exit;
}

$targetRole = $role === 'Pembeli' ? 'Penjual' : 'Pembeli';

$contacts = rows(
    "SELECT id, name, role FROM users
     WHERE role = ? AND status = 'Aktif'
     AND id != ?
     ORDER BY name",
    [$targetRole, $id]
);

$contactId = (int)($_GET['with'] ?? 0);

$contact = q(
    "SELECT id, name, role FROM users
     WHERE id = ? AND role = ?
     AND status = 'Aktif'",
    [$contactId, $targetRole]
)->fetch();

$messages = [];

if ($contact) {
    q("UPDATE messages SET is_read = 1
       WHERE sender_id = ? AND receiver_id = ?",
       [$contactId, $id]);

    $messages = rows(
        "SELECT * FROM messages
         WHERE (sender_id = ? AND receiver_id = ?)
         OR (sender_id = ? AND receiver_id = ?)
         ORDER BY id ASC",
        [$id, $contactId, $contactId, $id]
    );
}

heading(
    'Pesan',
    'Berkomunikasi langsung dengan mitra SisaUsaha.'
);
?>

<div class="chat-container">

    <div class="chat-contacts">
        <h3>Percakapan</h3>

        <?php foreach ($contacts as $c): ?>

            <a class="chat-contact
                <?= $contactId == $c['id'] ? 'selected' : '' ?>"
                href="?page=chat&with=<?= h($c['id']) ?>">

                <div class="chat-avatar">
                    <?= h(strtoupper(substr($c['name'], 0, 1))) ?>
                </div>

                <div>
                    <strong><?= h($c['name']) ?></strong>
                    <small><?= h($c['role']) ?></small>
                </div>

            </a>

        <?php endforeach; ?>
    </div>

    <div class="chat-panel">

        <?php if ($contact): ?>

            <div class="chat-header">
                <div class="chat-avatar">
                    <?= h(strtoupper(substr($contact['name'], 0, 1))) ?>
                </div>

                <div>
                    <strong><?= h($contact['name']) ?></strong>
                    <small><?= h($contact['role']) ?></small>
                </div>
            </div>

            <div class="chat-messages" id="chatMessages">

                <?php if (!$messages): ?>
                    <p class="chat-empty">
                        Belum ada pesan. Mulai percakapan sekarang.
                    </p>
                <?php endif; ?>

                <?php foreach ($messages as $msg): ?>

                    <div class="chat-bubble
                        <?= $msg['sender_id'] == $id
                            ? 'sent' : 'received' ?>">

                        <?= nl2br(h($msg['message'])) ?>

                        <small>
                            <?= h(date('H:i', strtotime($msg['created_at']))) ?>
                        </small>

                    </div>

                <?php endforeach; ?>

            </div>

            <form method="POST"
                  action="?page=chat&with=<?= h($contactId) ?>"
                  class="chat-form">

                <?= csrf() ?>

                <input type="hidden"
                       name="action"
                       value="send_message">

                <input type="hidden"
                       name="receiver_id"
                       value="<?= h($contactId) ?>">

                <input type="text"
                       name="message"
                       placeholder="Tulis pesan..."
                       maxlength="2000"
                       autocomplete="off"
                       required>

                <button type="submit">Kirim ➤</button>

            </form>

        <?php else: ?>

            <div class="chat-empty">
                <h2>Pesan SisaUsaha</h2>
                <p>Pilih pengguna untuk memulai percakapan.</p>
            </div>

        <?php endif; ?>

    </div>
</div>

<script>
const chatBox = document.getElementById('chatMessages');

if (chatBox) {
    chatBox.scrollTop = chatBox.scrollHeight;
}
</script>
