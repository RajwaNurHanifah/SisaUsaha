document.querySelectorAll('.role').forEach(b=>b.addEventListener('click',()=>{document.querySelectorAll('.role').forEach(x=>x.classList.toggle('active',x===b));document.getElementById('role').value=b.dataset.role;document.getElementById('loginbutton').textContent='Masuk sebagai '+b.dataset.role+' →';}));

// Live subtotal and quantity controls on the material detail page.
document.querySelectorAll('.dock-form').forEach(dock=>{
 const input=dock.querySelector('input[name="quantity"]'), total=dock.querySelector('[data-subtotal]');
 const price=Number(dock.dataset.price);
 const render=()=>{total.textContent='Rp'+new Intl.NumberFormat('id-ID',{maximumFractionDigits:0}).format(Math.max(0,Number(input.value)||0)*price);};
 dock.querySelectorAll('[data-step]').forEach(btn=>btn.addEventListener('click',()=>{const max=Number(input.max),min=Number(input.min);if(max<min)return;input.value=String(Math.round(Math.max(min,Math.min(max,(Number(input.value)||0)+Number(btn.dataset.step)))*100)/100);render();}));
 input.addEventListener('input',render);render();
});

/* ==================================
   V7 - CHAT DAN NOTIFIKASI SISAUSAHA
================================== */

(() => {
    let previousUnread = null;
    let previousMessages = null;
    let loading = false;

    function showNotification(message) {
        const toast = document.createElement('div');

        toast.className = 'message-toast';

        const title = document.createElement('strong');
        title.textContent = 'Pesan Baru';

        const text = document.createElement('p');
        text.textContent = message;

        const link = document.createElement('a');
        link.href = 'index.php?page=chat';
        link.textContent = 'Buka Pesan →';

        toast.append(title, text, link);
        document.body.appendChild(toast);

        setTimeout(() => {
            toast.remove();
        }, 5000);
    }

    function updateBadge(total) {

        const links = document.querySelectorAll(
            'a[href*="page=chat"]'
        );

        links.forEach(link => {

            if (link.closest(
                '.chat-container, .message-toast'
            )) return;

            let badge = link.querySelector(
                '.message-badge'
            );

            if (!badge) {
                badge = document.createElement('span');
                badge.className = 'message-badge';
                link.appendChild(badge);
            }

            badge.textContent = total > 99
                ? '99+' : total;

            badge.hidden = total === 0;
        });
    }

    function renderMessages(data) {

        const box = document.getElementById(
            'chatMessages'
        );

        if (!box) return;

        const currentMessages = JSON.stringify(
            data.messages
        );

        if (currentMessages === previousMessages) {
            return;
        }

        previousMessages = currentMessages;

        const nearBottom =
            box.scrollHeight -
            box.scrollTop -
            box.clientHeight < 100;

        box.replaceChildren();

        if (data.messages.length === 0) {

            const empty = document.createElement('p');

            empty.className = 'chat-empty';
            empty.textContent =
                'Belum ada pesan. Mulai percakapan sekarang.';

            box.appendChild(empty);
        }

        data.messages.forEach(msg => {

            const bubble = document.createElement('div');

            const isMine =
                Number(msg.sender_id) ===
                Number(data.user_id);

            bubble.className = 'chat-bubble ' +
                (isMine ? 'sent' : 'received');

            bubble.appendChild(
                document.createTextNode(msg.message)
            );

            const time = document.createElement('small');

            time.textContent =
                msg.created_at.substring(11, 16);

            bubble.appendChild(time);
            box.appendChild(bubble);
        });

        if (nearBottom) {
            box.scrollTop = box.scrollHeight;
        }
    }

    async function checkMessages() {

        if (loading || document.hidden) return;

        if (!document.querySelector(
            'a[href*="page=chat"], #chatMessages'
        )) return;

        loading = true;

        try {

            const params = new URLSearchParams(
                window.location.search
            );

            const contactId =
                params.get('page') === 'chat'
                ? params.get('with') || 0
                : 0;

            const response = await fetch(
                'index.php?api=chat&with=' +
                encodeURIComponent(contactId),
                {
                    cache: 'no-store',
                    credentials: 'same-origin'
                }
            );

            if (!response.ok) return;

            const data = await response.json();

            updateBadge(data.unread);

            if (
                previousUnread !== null &&
                data.unread > previousUnread
            ) {
                showNotification(
                    'Kamu menerima pesan baru dari mitra SisaUsaha.'
                );
            }

            previousUnread = data.unread;

            renderMessages(data);

        } catch (error) {
            console.log('Chat belum terhubung:', error);
        } finally {
            loading = false;
        }
    }

    function startChat() {
        checkMessages();
        setInterval(checkMessages, 3000);
    }

    if (document.readyState === 'loading') {
        document.addEventListener(
            'DOMContentLoaded', startChat
        );
    } else {
        startChat();
    }

    document.addEventListener(
        'visibilitychange', checkMessages
    );

})();

/* =====================================
   NOTIFIKASI TRANSAKSI SISAUSAHA
===================================== */

(() => {

    function startNotifications() {

        const container = document.getElementById(
            'sisa-notifications'
        );

        if (!container) return;

        const role = container.dataset.role;

        let previousOrders = new Map();
        let initialized = false;
        let loading = false;

        function notify(title, message, page) {

            const toast = document.createElement('div');

            toast.className = 'transaction-toast';
            toast.setAttribute('role', 'status');

            const icon = document.createElement('div');

            icon.className = 'transaction-icon';
            icon.textContent = '🔔';

            const content = document.createElement('div');

            content.className = 'transaction-content';

            const heading = document.createElement('strong');
            heading.textContent = title;

            const text = document.createElement('p');
            text.textContent = message;

            const link = document.createElement('a');

            link.href = 'index.php?page=' + page;
            link.textContent = 'Lihat selengkapnya →';

            const close = document.createElement('button');

            close.type = 'button';
            close.className = 'transaction-close';
            close.textContent = '×';
            close.setAttribute('aria-label', 'Tutup notifikasi');

            close.addEventListener('click', () => {
                toast.remove();
            });

            content.append(heading, text, link);

            toast.append(icon, content, close);

            container.appendChild(toast);

            setTimeout(() => {
                toast.remove();
            }, 8000);
        }

        function compareOrders(orders) {

            const currentOrders = new Map();

            orders.forEach(order => {

                const key = String(order.id);

                currentOrders.set(key, order);

                const old = previousOrders.get(key);

                if (!initialized) return;

                const name = order.material_name;

                // Notifikasi pesanan baru

                if (!old) {

                    if (role === 'Penjual') {

                        notify(
                            'Pesanan Baru',
                            'Ada pesanan baru untuk ' + name + '.',
                            'orders'
                        );
                    }

                    if (
                        role === 'Admin' &&
                        order.payment_status ===
                            'Menunggu verifikasi'
                    ) {

                        notify(
                            'Pembayaran Baru',
                            'Bukti pembayaran ' + name +
                                ' perlu diperiksa.',
                            'payments'
                        );
                    }

                    return;
                }

                // Notifikasi pembayaran berubah

                if (
                    old.payment_status !==
                    order.payment_status
                ) {

                    if (
                        role === 'Pembeli' &&
                        order.payment_status === 'Disetujui'
                    ) {

                        notify(
                            'Pembayaran Berhasil',
                            'Pembayaran ' + name +
                                ' telah disetujui.',
                            'orders'
                        );
                    }

                    if (
                        role === 'Pembeli' &&
                        order.payment_status === 'Ditolak'
                    ) {

                        notify(
                            'Pembayaran Ditolak',
                            'Periksa catatan pembayaran ' + name +
                                ' dan unggah ulang bukti.',
                            'orders'
                        );
                    }

                    if (
                        role === 'Admin' &&
                        order.payment_status ===
                            'Menunggu verifikasi'
                    ) {

                        notify(
                            'Verifikasi Pembayaran',
                            'Ada bukti pembayaran baru untuk ' +
                                name + '.',
                            'payments'
                        );
                    }

                    if (
                        role === 'Penjual' &&
                        order.payment_status === 'Disetujui'
                    ) {

                        notify(
                            'Pembayaran Terverifikasi',
                            'Pesanan ' + name +
                                ' sudah dapat diproses.',
                            'orders'
                        );
                    }
                }

                // Notifikasi perubahan status pesanan

                if (
                    role === 'Pembeli' &&
                    old.status !== order.status
                ) {

                    if (
                        order.status === 'Diproses' &&
                        order.payment_status !== 'Disetujui'
                    ) {

                        notify(
                            'Pesanan Diproses',
                            'Penjual sedang menyiapkan ' + name + '.',
                            'orders'
                        );
                    }

                    if (order.status === 'Siap diambil') {

                        notify(
                            'Pesanan Siap Diambil',
                            name +
                                ' sudah siap di lokasi pengambilan.',
                            'orders'
                        );
                    }

                    if (order.status === 'Selesai') {

                        notify(
                            'Transaksi Selesai',
                            'Berikan rating dan ulasan untuk ' +
                                name + '.',
                            'history'
                        );
                    }
                }

            });

            previousOrders = currentOrders;
            initialized = true;
        }

        async function checkNotifications() {

            if (loading || document.hidden) return;

            loading = true;

            try {

                const response = await fetch(
                    'index.php?api=notifications',
                    {
                        cache: 'no-store',
                        credentials: 'same-origin'
                    }
                );

                if (!response.ok) return;

                const data = await response.json();

                if (
                    String(data.user_id) !==
                    container.dataset.user
                ) {
                    return;
                }

                if (Array.isArray(data.orders)) {
                    compareOrders(data.orders);
                }

            } catch (error) {

                console.log(
                    'Notifikasi belum terhubung:',
                    error
                );

            } finally {

                loading = false;
            }
        }

        checkNotifications();

        setInterval(checkNotifications, 5000);

        document.addEventListener(
            'visibilitychange',
            checkNotifications
        );
    }

    if (document.readyState === 'loading') {

        document.addEventListener(
            'DOMContentLoaded',
            startNotifications
        );

    } else {

        startNotifications();
    }

})();
