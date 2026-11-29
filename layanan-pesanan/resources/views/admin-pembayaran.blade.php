<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#7b2d25">
    <title>Konfirmasi QRIS · Warung Seblak Ngakak</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#fbf6ee] px-4 py-8 text-[#32251f]">
<main class="mx-auto max-w-5xl space-y-6">
    <header class="rounded-3xl border border-orange-100 bg-white p-6 shadow-sm">
        <p class="text-xs font-extrabold uppercase tracking-[.18em] text-[#a44b36]">Warung Seblak Ngakak · Admin</p>
        <h1 class="mt-2 text-2xl font-black">Pemeriksaan pembayaran QRIS</h1>
        <p class="mt-2 text-sm text-stone-600">Konfirmasi hanya setelah transaksi terlihat pada kanal resmi merchant. Screenshot pelanggan bukan bukti tunggal.</p>
    </header>
    <section id="loginPanel" class="rounded-3xl border border-orange-100 bg-white p-6 shadow-sm">
        <h2 class="text-lg font-bold">Masuk sebagai pemilik</h2>
        <form id="loginForm" class="mt-4 grid gap-3 sm:max-w-md">
            <label class="grid gap-1 text-sm font-semibold">Email<input id="adminEmail" class="rounded-xl border border-stone-300 px-3 py-2" type="email" autocomplete="username" required></label>
            <label class="grid gap-1 text-sm font-semibold">Kata sandi<input id="adminPassword" class="rounded-xl border border-stone-300 px-3 py-2" type="password" autocomplete="current-password" required></label>
            <button class="rounded-xl bg-[#8f1d18] px-4 py-3 font-bold text-white" type="submit">Masuk</button>
        </form>
    </section>
    <section id="reviewPanel" class="hidden rounded-3xl border border-orange-100 bg-white p-6 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3"><div><h2 class="text-lg font-bold">Menunggu pemeriksaan</h2><p id="adminIdentity" class="text-sm text-stone-600"></p></div><button id="adminLogout" class="rounded-xl border border-stone-300 px-4 py-2 font-semibold">Keluar</button></div>
        <p id="reviewMessage" class="mt-4 text-sm" role="status"></p>
        <div id="paymentOrders" class="mt-4 grid gap-4"></div>
    </section>
</main>
<script>
    let adminToken = null;
    let adminUser = null;
    const money = new Intl.NumberFormat('id-ID');
    const loginPanel = document.getElementById('loginPanel');
    const reviewPanel = document.getElementById('reviewPanel');
    const feedback = document.getElementById('reviewMessage');

    async function requestJson(url, options = {}) {
        const response = await fetch(url, { ...options, headers: { Accept: 'application/json', ...(options.body ? { 'Content-Type': 'application/json' } : {}), ...(adminToken ? { Authorization: `Bearer ${adminToken}` } : {}), ...(options.headers || {}) } });
        const body = await response.json().catch(() => ({}));
        if (!response.ok) {
            throw new Error(body.message || 'Permintaan gagal.');
        }
        return body;
    }

    function setFeedback(message, failed = false) {
        feedback.textContent = message;
        feedback.className = `mt-4 text-sm ${failed ? 'text-rose-700' : 'text-emerald-700'}`;
    }

    async function loadPayments() {
        const result = await requestJson('/api/v1/admin/pembayaran-qris');
        const body = document.getElementById('paymentOrders');
        body.replaceChildren();
        if (!result.data.length) {
            const empty = document.createElement('p');
            empty.className = 'rounded-2xl bg-stone-50 p-5 text-sm text-stone-600';
            empty.textContent = 'Tidak ada pembayaran yang menunggu pemeriksaan.';
            body.append(empty);
            return;
        }
        result.data.forEach((order) => {
            const card = document.createElement('article');
            card.className = 'rounded-2xl border border-orange-100 p-5';
            const heading = document.createElement('div');
            heading.className = 'flex flex-wrap justify-between gap-2';
            const title = document.createElement('h3');
            title.className = 'font-extrabold text-[#8f1d18]';
            title.textContent = `Pesanan #${order.id} · ${order.nama_pelanggan}`;
            const status = document.createElement('span');
            status.className = 'rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-900';
            status.textContent = 'Menunggu Konfirmasi Admin';
            heading.append(title, status);
            const details = document.createElement('p');
            details.className = 'mt-3 text-sm leading-6 text-stone-700';
            details.textContent = `Waktu: ${order.created_at ? new Date(order.created_at).toLocaleString('id-ID') : '—'} · Metode: ${order.metode_pembayaran} · Tagihan: Rp${money.format(Number(order.total_harga))}`;
            const instruction = document.createElement('p');
            instruction.className = 'mt-2 text-sm text-stone-600';
            instruction.textContent = 'Pastikan nominal dan transaksi masuk pada kanal merchant resmi sebelum mengonfirmasi.';
            const amountLabel = document.createElement('label');
            amountLabel.className = 'mt-4 grid gap-1 text-sm font-semibold sm:max-w-xs';
            amountLabel.textContent = 'Nominal yang ditemukan';
            const amount = document.createElement('input');
            amount.type = 'number'; amount.min = '1'; amount.step = '1'; amount.required = true;
            amount.value = String(Math.round(Number(order.total_harga)));
            amount.className = 'rounded-xl border border-stone-300 px-3 py-2';
            amountLabel.append(amount);
            const reviewLabel = document.createElement('label');
            reviewLabel.className = 'mt-3 grid gap-1 text-sm font-semibold';
            reviewLabel.textContent = 'Hasil pemeriksaan kanal merchant';
            const review = document.createElement('textarea');
            review.required = true; review.rows = 2; review.placeholder = 'Contoh: transaksi tertera di mutasi merchant';
            review.className = 'rounded-xl border border-stone-300 px-3 py-2';
            reviewLabel.append(review);
            const actions = document.createElement('div');
            actions.className = 'mt-4 flex flex-wrap gap-2';
            const confirm = document.createElement('button');
            confirm.type = 'button'; confirm.className = 'rounded-xl bg-emerald-700 px-4 py-2 font-bold text-white'; confirm.textContent = 'Konfirmasi Pembayaran';
            confirm.addEventListener('click', async () => {
                if (!amount.value || !review.value.trim()) { setFeedback('Isi nominal dan hasil pemeriksaan kanal merchant.', true); return; }
                confirm.disabled = true;
                try {
                    await requestJson(`/api/v1/admin/pembayaran-qris/${order.id}/konfirmasi`, { method: 'POST', body: JSON.stringify({ nominal_dikonfirmasi: Number(amount.value), hasil_pemeriksaan: review.value.trim() }) });
                    setFeedback(`Pembayaran pesanan #${order.id} dikonfirmasi.`); await loadPayments();
                } catch (error) { confirm.disabled = false; setFeedback(error.message, true); }
            });
            const reject = document.createElement('button');
            reject.type = 'button'; reject.className = 'rounded-xl border border-rose-300 px-4 py-2 font-bold text-rose-800'; reject.textContent = 'Tolak Pembayaran';
            reject.addEventListener('click', async () => {
                if (!review.value.trim()) { setFeedback('Catat hasil pemeriksaan sebelum menolak pembayaran.', true); return; }
                reject.disabled = true;
                try {
                    await requestJson(`/api/v1/admin/pembayaran-qris/${order.id}/tolak`, { method: 'POST', body: JSON.stringify({ hasil_pemeriksaan: review.value.trim() }) });
                    setFeedback(`Pembayaran pesanan #${order.id} ditolak.`); await loadPayments();
                } catch (error) { reject.disabled = false; setFeedback(error.message, true); }
            });
            actions.append(confirm, reject);
            card.append(heading, details, instruction, amountLabel, reviewLabel, actions);
            body.append(card);
        });
    }

    document.getElementById('loginForm').addEventListener('submit', async (event) => {
        event.preventDefault();
        const submit = event.currentTarget.querySelector('button[type="submit"]');
        submit.disabled = true;
        try {
            const result = await requestJson('/api/v1/kasir/login', { method: 'POST', body: JSON.stringify({ email: document.getElementById('adminEmail').value, password: document.getElementById('adminPassword').value }) });
            if (result.user?.role !== 'pemilik') { throw new Error('Halaman ini hanya tersedia bagi pemilik.'); }
            adminToken = result.access_token;
            adminUser = result.user;
            document.getElementById('adminPassword').value = '';
            document.getElementById('adminIdentity').textContent = `Masuk sebagai ${adminUser.name}`;
            loginPanel.classList.add('hidden'); reviewPanel.classList.remove('hidden');
            await loadPayments();
        } catch (error) { adminToken = null; setFeedback(error.message, true); }
        finally { submit.disabled = false; }
    });

    document.getElementById('adminLogout').addEventListener('click', async () => {
        try {
            if (adminToken) {
                await requestJson('/api/v1/kasir/logout', { method: 'POST' });
            }
        } catch (error) {
            setFeedback(`Logout server gagal: ${error.message}`, true);
            return;
        }

        adminToken = null;
        adminUser = null;
        reviewPanel.classList.add('hidden');
        loginPanel.classList.remove('hidden');
        document.getElementById('adminPassword').value = '';
    });
</script>
</body>
</html>
