<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#8f1d18">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <title>Antrean Dapur · Warung Seblak Ngakak</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#fffaf1] text-[#2d211c] antialiased">
    <header class="border-b border-[#dce9dd] bg-gradient-to-r from-[#f2f7f1] via-[#eaf3eb] to-[#f5f8f3] text-[#294631] shadow-[0_8px_28px_rgba(55,89,63,0.08)]">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-4 py-5 sm:px-6 lg:px-8">
            <div class="flex min-w-0 items-center gap-3">
                <img src="{{ asset('images/brand/warung-seblak-ngakak.svg') }}" alt="Warung Seblak Ngakak" class="h-11 w-auto max-w-[min(14rem,45vw)] sm:h-12">
                <span class="h-10 w-px bg-[#d1e1d2]" aria-hidden="true"></span>
                <div class="min-w-0">
                    <p class="text-[10px] font-extrabold uppercase tracking-[0.18em] text-[#66816d]">Dapur · Operasional</p>
                    <h1 class="text-lg font-black tracking-tight text-[#294631] sm:text-xl">Antrean Pesanan</h1>
                    <p class="hidden text-xs text-[#718777] sm:block">Proses setiap pesanan secara berurutan.</p>
                </div>
            </div>
            <div class="flex items-center gap-3 text-sm text-[#607969]">
                <span class="relative flex size-2.5" aria-hidden="true"><span class="absolute inline-flex size-full animate-ping rounded-full bg-[#92bc99] opacity-60"></span><span class="relative inline-flex size-2.5 rounded-full bg-[#5b9167]"></span></span>
                <span id="connectionState" role="status">Menghubungkan…</span>
                <button id="refreshButton" type="button" class="rounded-xl border border-[#c9dacb] bg-white/70 px-3 py-2 font-semibold text-[#365943] transition hover:bg-white focus:outline-none focus:ring-2 focus:ring-[#8eb597]">Muat ulang</button>
                <button id="logoutButton" class="rounded-xl border border-[#c9dacb] bg-white/70 px-3 py-2 font-semibold text-[#365943] transition hover:bg-white">Keluar</button>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
        <section aria-label="Ringkasan antrean" class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <article class="rounded-3xl border border-orange-200 bg-white p-5 shadow-sm shadow-orange-950/5 sm:p-6">
                <p class="text-sm font-semibold text-orange-900">Menunggu</p><p id="waitingCount" class="mt-2 text-4xl font-bold tabular-nums text-[#8f1d18]">—</p>
            </article>
            <article class="rounded-3xl border border-amber-200 bg-white p-5 shadow-sm shadow-orange-950/5 sm:p-6">
                <p class="text-sm font-semibold text-amber-900">Sedang dimasak</p><p id="preparingCount" class="mt-2 text-4xl font-bold tabular-nums text-[#bd4b20]">—</p>
            </article>
            <article class="rounded-3xl border border-rose-200 bg-white p-5 shadow-sm shadow-orange-950/5 sm:p-6">
                <p class="text-sm font-semibold text-rose-900">Siap disajikan</p><p id="readyCount" class="mt-2 text-4xl font-bold tabular-nums text-rose-800">—</p>
            </article>
        </section>

        @if (auth()->user()?->role === 'pemilik')
            <section class="rounded-3xl border border-orange-100 bg-white p-5 shadow-sm shadow-orange-950/5 sm:p-6" aria-labelledby="timingSettingsTitle">
                <div class="mb-4"><h2 id="timingSettingsTitle" class="text-lg font-bold text-[#294631]">Batas waktu antrean</h2><p class="mt-1 text-sm text-stone-500">Menunggu dibatasi maksimal 15 menit. Batas status lain boleh dikosongkan; status pesanan tidak berubah otomatis.</p></div>
                <form id="timingSettingsForm" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach (['menunggu' => 'Menunggu', 'diterima' => 'Diterima', 'dimasak' => 'Dimasak', 'siap' => 'Siap'] as $status => $label)
                        <label class="grid gap-1 text-sm font-semibold text-stone-700">{{ $label }}{{ $status === 'menunggu' ? ' (maks. 15 menit)' : ' (menit)' }}<input data-timing-status="{{ $status }}" class="rounded-xl border border-stone-300 px-3 py-2" type="number" min="1" max="{{ $status === 'menunggu' ? 15 : 43200 }}" inputmode="numeric" @required($status === 'menunggu') placeholder="{{ $status === 'menunggu' ? '15 menit' : 'Tanpa batas' }}"></label>
                    @endforeach
                    <div class="flex flex-wrap items-center gap-3 sm:col-span-2 lg:col-span-4"><button id="saveTimingSettings" type="submit" class="rounded-xl bg-[#8f1d18] px-4 py-2.5 text-sm font-bold text-white">Simpan batas waktu</button><p id="timingSettingsMessage" class="text-sm text-stone-600" role="status"></p></div>
                </form>
            </section>
        @endif

        <section class="overflow-hidden rounded-3xl border border-orange-100 bg-white shadow-sm shadow-orange-950/5" aria-labelledby="ordersTitle">
            <div class="flex flex-wrap items-end justify-between gap-3 border-b border-orange-100 px-5 py-5 sm:px-6">
                <div><p class="text-xs font-bold uppercase tracking-[0.16em] text-[#bd4b20]">Layar dapur</p><h2 id="ordersTitle" class="mt-1 text-xl font-bold">Antrean aktif</h2><p class="mt-1 text-sm text-stone-500">Diperbarui otomatis setiap 8 detik</p></div>
                <p id="lastUpdated" class="rounded-full bg-[#fff5e5] px-3 py-1.5 text-xs font-medium text-stone-600">Belum diperbarui</p>
            </div>
            <div id="errorState" class="hidden border-b border-rose-200 bg-rose-50 px-5 py-3 text-sm text-rose-800" role="alert"></div>
            <div id="ordersBody" class="grid gap-4 p-4 sm:p-5 lg:grid-cols-3">
                <div class="col-span-full rounded-2xl bg-[#fffaf1] px-5 py-12 text-center text-stone-500" role="status">Memuat antrean…</div>
            </div>
            <section class="border-t border-orange-100 p-5" aria-labelledby="historyTitle"><h3 id="historyTitle" class="font-bold">Riwayat selesai dan dibatalkan</h3><div id="archiveBody" class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-3"></div><button id="loadHistoryButton" type="button" class="mt-4 hidden rounded-xl border border-orange-200 px-4 py-2 text-sm font-bold text-[#8f1d18] hover:bg-orange-50">Muat riwayat berikutnya</button></section>
        </section>
    </main>

    <script>
        const numberFormat = new Intl.NumberFormat('id-ID');
        const timeFormat = new Intl.DateTimeFormat('id-ID', { hour: '2-digit', minute: '2-digit' });
        const statusStyles = {
            menunggu: 'bg-orange-100 text-orange-900',
            diterima: 'bg-amber-100 text-amber-950',
            dimasak: 'bg-amber-100 text-amber-950',
            siap: 'bg-rose-100 text-rose-900',
        };
        const timerStyles = {
            normal: 'bg-emerald-50 text-emerald-800',
            warning: 'bg-amber-50 text-amber-900',
            overdue: 'bg-rose-50 text-rose-800',
            neutral: 'bg-stone-50 text-stone-600',
        };
        const pendingActions = new Map();
        const archivedOrders = new Map();
        let historyCursor = null;
        let historyHasMore = true;
        let refreshInFlight = false;
        let currentQueueOrders = [];
        let syncWarning = null;
        let statusTimeLimits = { menunggu: null, diterima: null, dimasak: null, siap: null };
let dapurToken = localStorage.getItem('dapur_token');

        async function apiFetch(path, options = {}) {
            const headers = {
                'Accept': 'application/json',
                ...(options.headers || {}),
            };
            if (dapurToken) {
                headers.Authorization = 'Bearer ' + dapurToken;
            }
            const response = await fetch(path, { ...options, headers });
            if (response.status === 401) {
                localStorage.removeItem('dapur_token');
                localStorage.removeItem('dapur_user');
                window.location.assign('{{ route('dapur.login') }}');
            }
            return response;
        }

        if (!dapurToken) {
            window.location.assign('{{ route('dapur.login') }}');
        }

        function parseQueueTimestamp(value) {
            if (!value) return null;
            const text = String(value).trim();
            const withTimezone = /(?:Z|[+-]\d{2}:?\d{2})$/i.test(text)
                ? text
                : `${text.replace(' ', 'T')}Z`;
            const timestamp = new Date(withTimezone).getTime();
            return Number.isFinite(timestamp) ? timestamp : null;
        }

        function queueStatusStartedAt(order, now = Date.now()) {
            const timestampValue = order.status === 'menunggu'
                ? order.created_at
                : ['diterima', 'dimasak', 'siap'].includes(order.status)
                    ? order.updated_at
                    : null;
            const timestamp = parseQueueTimestamp(timestampValue);

            return timestamp === null ? null : Math.min(timestamp, now);
        }

        function formatQueueDuration(startedAt, now = Date.now()) {
            const elapsedMinutes = Math.max(0, Math.floor((now - startedAt) / 60000));
            if (elapsedMinutes > 525600) return 'lebih dari 365 hari';

            const days = Math.floor(elapsedMinutes / 1440);
            const hours = Math.floor((elapsedMinutes % 1440) / 60);
            const minutes = elapsedMinutes % 60;
            if (days > 0) return `${days} hari${hours ? ` ${hours} jam` : ''}`;
            if (hours > 0) return `${hours} jam${minutes ? ` ${minutes} menit` : ''}`;

            return `${minutes} menit`;
        }

        function queueTimerTone(startedAt, limitMinutes, now = Date.now(), status = null) {
            if (!Number.isFinite(Number(limitMinutes)) || Number(limitMinutes) <= 0) return 'neutral';
            const elapsed = Math.max(0, now - startedAt);
            const limit = Number(limitMinutes) * 60000;
            if (status === 'menunggu') {
                if (elapsed > limit) return 'overdue';
                if (elapsed > Math.min(10, Number(limitMinutes) * 0.75) * 60000) return 'warning';
            } else {
                if (elapsed >= limit) return 'overdue';
                if (elapsed >= limit * 0.75) return 'warning';
            }

            return 'normal';
        }

        function formatSpiceLevel(value) {
            const level = Number(value);
            if (!Number.isInteger(level) || level < 0) return 'tidak tersedia';

            return level <= 5 ? `${level}/5` : `${level} (nilai lama di luar skala 1–5)`;
        }

        function updateQueueTimers() {
            document.querySelectorAll('[data-queue-timer]').forEach((timer) => {
                const startedAt = Number(timer.dataset.startedAt);
                if (!Number.isFinite(startedAt)) return;
                const now = Date.now();
                const status = timer.dataset.status;
                const label = status === 'menunggu' ? 'menunggu' : status === 'diterima' ? 'diterima' : status === 'dimasak' ? 'dimasak' : 'siap';
                const limit = statusTimeLimits[status];
                const tone = queueTimerTone(startedAt, limit, now, status);
                timer.className = `mt-2 inline-flex rounded-lg px-3 py-2 text-sm font-semibold tabular-nums ${timerStyles[tone]}`;
                timer.textContent = `Durasi ${label} ${formatQueueDuration(startedAt, now)}${status === 'menunggu' && tone === 'overdue' ? ' · Terlambat' : ''}`;
                timer.setAttribute('role', 'status');
            });
        }

        function applyTimingSettings(settings) {
            statusTimeLimits = { ...statusTimeLimits, ...(settings || {}) };
            document.querySelectorAll('[data-timing-status]').forEach((input) => {
                input.value = statusTimeLimits[input.dataset.timingStatus] ?? '';
            });
            updateQueueTimers();
        }

        function compareArrivalOrder(left, right) {
            const leftCreatedAt = left.created_at ? new Date(left.created_at).getTime() : Number.POSITIVE_INFINITY;
            const rightCreatedAt = right.created_at ? new Date(right.created_at).getTime() : Number.POSITIVE_INFINITY;
            const normalizedLeft = Number.isFinite(leftCreatedAt) ? leftCreatedAt : Number.POSITIVE_INFINITY;
            const normalizedRight = Number.isFinite(rightCreatedAt) ? rightCreatedAt : Number.POSITIVE_INFINITY;

            return normalizedLeft - normalizedRight || Number(left.order_id) - Number(right.order_id);
        }

        function renderOrders(orders) {
            const orderedOrders = [...orders].sort(compareArrivalOrder);
            currentQueueOrders = orderedOrders;
            const body = document.getElementById('ordersBody');
            const archive = document.getElementById('archiveBody');
            const loadHistoryButton = document.getElementById('loadHistoryButton');
            body.replaceChildren();
            archive.replaceChildren();

            const activeOrders = orderedOrders.filter((order) => !['selesai', 'dibatalkan'].includes(order.status));
            const columnCounts = {
                menunggu: activeOrders.filter((order) => order.status === 'menunggu').length,
                dimasak: activeOrders.filter((order) => ['diterima', 'dimasak'].includes(order.status)).length,
                siap: activeOrders.filter((order) => order.status === 'siap').length,
            };

            const columns = ['menunggu', 'dimasak', 'siap'].map((status) => {
                const column = document.createElement('section');
                column.className = 'min-h-48 rounded-2xl bg-[#fffaf1] p-3';
                const title = document.createElement('h3');
                title.className = 'mb-3 flex items-center justify-between gap-2 font-bold';
                const label = document.createElement('span');
                label.textContent = status === 'menunggu' ? 'MENUNGGU' : status === 'dimasak' ? 'SEDANG DIMASAK' : 'SIAP DISAJIKAN';
                const count = document.createElement('span');
                count.className = 'rounded-full bg-white px-2.5 py-1 text-xs tabular-nums text-stone-600';
                count.textContent = numberFormat.format(columnCounts[status]);
                count.setAttribute('aria-label', `${columnCounts[status]} pesanan`);
                title.append(label, count);
                column.append(title);
                body.append(column);
                return { status, column };
            });
            if (activeOrders.length === 0) {
                columns.forEach(({ column }) => {
                    const empty = document.createElement('p');
                    empty.className = 'px-2 py-8 text-center text-sm text-stone-500';
                    empty.textContent = 'Belum ada pesanan.';
                    column.append(empty);
                });
            }
            [...orderedOrders, ...archivedOrders.values()].filter((order) => ['menunggu', 'diterima', 'dimasak', 'siap', 'selesai', 'dibatalkan'].includes(order.status)).forEach((order) => {
                const card = document.createElement('article');
                card.className = 'rounded-2xl border border-orange-100 bg-white p-4 shadow-sm transition hover:border-orange-200 hover:shadow-md sm:p-5';
                const heading = document.createElement('div');
                heading.className = 'flex flex-wrap items-start justify-between gap-3';
                const identity = document.createElement('div');
                const number = document.createElement('p');
                number.className = 'text-lg font-extrabold text-[#8f1d18]';
                number.textContent = `Pesanan #${order.order_id}`;
                const customer = document.createElement('p');
                customer.className = 'mt-1 font-semibold text-stone-800';
                customer.textContent = order.nama_pelanggan || 'Pelanggan';
                identity.append(number, customer);
                heading.append(identity);

                const status = document.createElement('div');
                status.className = 'shrink-0';
                const badge = document.createElement('span');
                const normalizedStatus = (order.status || 'lainnya').toLowerCase();
                badge.className = `inline-flex rounded-full px-3 py-1 text-xs font-bold ${statusStyles[normalizedStatus] || 'bg-stone-100 text-stone-700'}`;
                badge.textContent = normalizedStatus.charAt(0).toUpperCase() + normalizedStatus.slice(1);
                status.append(badge);
                heading.append(status);
                card.append(heading);

                const items = document.createElement('p');
                items.className = 'mt-4 border-t border-orange-50 pt-3 text-sm leading-6 text-stone-600';
                const details = Array.isArray(order.detail_item) ? order.detail_item : [];
                items.textContent = details.length
                    ? details.map((item) => {
                        const toppings = (item.toppings || []).map((topping) => `${topping.nama_snapshot || topping.nama || 'Topping'} × ${topping.jumlah}`).join(', ');
                        const surcharge = Number(item.biaya_pedas || 0) > 0 ? ` · Tambahan pedas Rp${numberFormat.format(Number(item.biaya_pedas))}/menu` : '';
                        const toppingPrices = (item.toppings || []).map((topping) => `Rp${numberFormat.format(Number(topping.harga_satuan_snapshot || topping.harga || 0))}`).join(', ');
                        return `${item.nama_menu || item.nama || item.menu || 'Menu'} × ${numberFormat.format(item.jumlah || item.quantity || 1)} · Pedas ${formatSpiceLevel(item.level_pedas ?? 0)}${surcharge}${toppings ? ` · ${toppings}${toppingPrices ? ` (${toppingPrices})` : ''}` : ''}${item.catatan ? ` · Catatan: ${item.catatan}` : ''}`;
                    }).join(' | ')
                    : 'Rincian item tidak tersedia';
                card.append(items);
                if (order.level_pedas !== null && order.level_pedas !== undefined) {
                    const spice = document.createElement('p');
                    spice.className = 'mt-2 rounded-lg bg-amber-50 px-3 py-2 text-sm font-semibold text-amber-900';
                    spice.textContent = `Level pedas pesanan: ${formatSpiceLevel(order.level_pedas)}`;
                    card.append(spice);
                }
                if (order.catatan_pesanan) {
                    const note = document.createElement('p');
                    note.className = 'mt-2 whitespace-pre-wrap break-words rounded-lg bg-stone-50 px-3 py-2 text-sm text-stone-700';
                    note.textContent = `Catatan pelanggan: ${order.catatan_pesanan}`;
                    card.append(note);
                }
                details.forEach((item) => { if (item.foto_menu_url) { const photo = document.createElement('img'); photo.src = item.foto_menu_url; photo.alt = item.nama_menu || 'Foto menu'; photo.className = 'mt-3 h-28 w-full rounded-xl object-cover'; card.append(photo); } });

                const created = document.createElement('p');
                created.className = 'mt-3 text-xs font-medium tabular-nums text-stone-500';
                created.textContent = order.created_at ? `Masuk pukul ${timeFormat.format(new Date(order.created_at))}` : 'Waktu pesanan —';
                card.append(created);
                if (['menunggu', 'diterima', 'dimasak', 'siap'].includes(order.status)) {
                    const timer = document.createElement('p');
                    const startedAt = queueStatusStartedAt(order);
                    if (startedAt === null) {
                        timer.className = 'mt-2 inline-flex rounded-lg bg-stone-50 px-3 py-2 text-sm font-semibold text-stone-600';
                        timer.textContent = 'Durasi status belum tersedia';
                    } else {
                        timer.dataset.queueTimer = 'true';
                        timer.dataset.startedAt = String(startedAt);
                        timer.dataset.status = order.status;
                    }
                    card.append(timer);
                }
                if (['selesai', 'dibatalkan'].includes(order.status)) {
                    const changed = document.createElement('p');
                    changed.className = 'mt-2 text-xs text-stone-500';
                    const createdTime = new Date(order.created_at || 0).getTime();
                    const updatedTime = new Date(order.updated_at || 0).getTime();
                    changed.textContent = updatedTime > createdTime ? `Status ${normalizedStatus} tercatat pukul ${timeFormat.format(new Date(order.updated_at))}` : 'Waktu perubahan status tidak tersedia pada data riwayat lama.';
                    card.append(changed);
                    archive.append(card);
                    return;
                }
                const bucket = order.status === 'diterima' ? 'dimasak' : order.status;
                const target = columns.find((column) => column.status === bucket)?.column;
                if (target) {
                    const next = order.status === 'menunggu' ? 'diterima' : order.status === 'diterima' ? 'dimasak' : order.status === 'dimasak' ? 'siap' : null;
                    if (next) {
                        const pending = pendingActions.get(String(order.order_id));
                        const action = document.createElement('button');
                        action.type = 'button';
                        action.disabled = Boolean(pending);
                        action.className = 'mt-3 rounded-xl bg-[#8f1d18] px-4 py-2 text-sm font-bold text-white disabled:cursor-wait disabled:opacity-60';
                        action.textContent = pending ? 'Menunggu sinkronisasi…' : next === 'diterima' ? 'Terima Pesanan' : next === 'dimasak' ? 'Mulai Memasak' : 'Siap Disajikan';
                        action.addEventListener('click', async () => {
                            action.disabled = true;
                            action.textContent = 'Mengirim…';
                            document.getElementById('errorState').classList.add('hidden');
                            try {
                                const result = await apiFetch(`/api/antrian/${order.order_id}/status`, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': @json(csrf_token()) }, body: JSON.stringify({ status: next }) });
                                const resultBody = await result.json().catch(() => ({}));
                                if (!result.ok) {
                                    throw new Error(resultBody.message || 'Perubahan status gagal dikirim.');
                                }
                                pendingActions.set(String(order.order_id), { status: next, startedAt: Date.now() });
                                await refreshQueue();
                            } catch (error) {
                                action.disabled = false;
                                action.textContent = next === 'diterima' ? 'Terima Pesanan' : next === 'dimasak' ? 'Mulai Memasak' : 'Siap Disajikan';
                                document.getElementById('errorState').textContent = error.message || 'Perubahan status gagal dikirim.';
                                document.getElementById('errorState').classList.remove('hidden');
                            }
                        });
                        card.append(action);
                    }
                    target.append(card);
                }
            });
            if (archivedOrders.size === 0) {
                const emptyHistory = document.createElement('p');
                emptyHistory.className = 'text-sm text-stone-500';
                emptyHistory.textContent = 'Belum ada pesanan selesai atau dibatalkan.';
                archive.append(emptyHistory);
            }
            loadHistoryButton.classList.toggle('hidden', !historyHasMore);
            updateQueueTimers();
        }

        async function refreshQueue() {
            if (refreshInFlight) return;
            refreshInFlight = true;
            const connectionState = document.getElementById('connectionState');
            const errorState = document.getElementById('errorState');
            connectionState.textContent = 'Memuat…';

            try {
                const response = await apiFetch(@json(route('dapur.queue')), { headers: { Accept: 'application/json' } });
                if (!response.ok) {
                    if (response.status === 401 || response.status === 419) {
                        window.location.assign(@json(route('dapur.login')));
                        return;
                    }
                    throw new Error('Antrean belum dapat dimuat. Coba lagi sebentar.');
                }

                const data = await response.json();
                applyTimingSettings(data.batas_waktu_menit);
                await loadHistory(null, false);
                [...data.orders, ...archivedOrders.values()].forEach((order) => {
                    const pending = pendingActions.get(String(order.order_id));
                    const progress = { menunggu: 0, diterima: 1, dimasak: 2, siap: 3, selesai: 4 };
                    const currentProgress = progress[order.status] ?? -1;
                    const isTerminal = ['selesai', 'dibatalkan'].includes(order.status);
                    if (syncWarning?.orderId === String(order.order_id) && (currentProgress >= progress[syncWarning.status] || isTerminal)) {
                        syncWarning = null;
                    }
                    if (pending && (currentProgress >= progress[pending.status] || isTerminal)) {
                        pendingActions.delete(String(order.order_id));
                        syncWarning = null;
                    } else if (pending && Date.now() - pending.startedAt > 25000) {
                        pendingActions.delete(String(order.order_id));
                        syncWarning = {
                            orderId: String(order.order_id),
                            status: pending.status,
                            message: `Status pesanan #${order.order_id} belum tersinkronisasi. Muat ulang sebelum mencoba lagi.`,
                        };
                    }
                });
                document.getElementById('waitingCount').textContent = numberFormat.format(data.waiting);
                document.getElementById('preparingCount').textContent = numberFormat.format(data.preparing);
                document.getElementById('readyCount').textContent = numberFormat.format(data.ready);
                renderOrders(data.orders);
                document.getElementById('lastUpdated').textContent = `Pembaruan ${timeFormat.format(new Date(data.updated_at))}`;
                connectionState.textContent = 'Terhubung';
                if (syncWarning) {
                    errorState.textContent = syncWarning.message;
                    errorState.classList.remove('hidden');
                } else {
                    errorState.classList.add('hidden');
                }
            } catch (error) {
                connectionState.textContent = 'Koneksi bermasalah';
                errorState.textContent = error.message || 'Terjadi kesalahan saat memuat antrean.';
                errorState.classList.remove('hidden');
            } finally {
                refreshInFlight = false;
            }
        }

        async function loadHistory(cursor, append = true) {
            const url = new URL(@json(route('dapur.history')), window.location.origin);
            if (cursor) url.searchParams.set('cursor', cursor);
            const response = await apiFetch(url, { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('Riwayat pesanan belum dapat dimuat.');
            const data = await response.json();
            data.orders.forEach((order) => archivedOrders.set(String(order.order_id), order));
            historyCursor = data.next_cursor;
            historyHasMore = Boolean(historyCursor);
            document.getElementById('loadHistoryButton').classList.toggle('hidden', !historyHasMore);
            if (append) renderOrders(currentQueueOrders);
        }

        document.getElementById('refreshButton').addEventListener('click', refreshQueue);
        const timingSettingsForm = document.getElementById('timingSettingsForm');
        if (timingSettingsForm) {
            timingSettingsForm.addEventListener('submit', async (event) => {
                event.preventDefault();
                const message = document.getElementById('timingSettingsMessage');
                const submit = document.getElementById('saveTimingSettings');
                const batasWaktu = Object.fromEntries([...timingSettingsForm.querySelectorAll('[data-timing-status]')].map((input) => [
                    input.dataset.timingStatus,
                    input.value === '' ? null : Number(input.value),
                ]));
                submit.disabled = true;
                message.textContent = 'Menyimpan…';
                try {
                    const response = await apiFetch(@json(route('dapur.timing.update')), {
                        method: 'PUT',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': @json(csrf_token()) },
                        body: JSON.stringify({ batas_waktu_menit: batasWaktu }),
                    });
                    const result = await response.json().catch(() => ({}));
                    if (!response.ok) throw new Error(result.message || 'Batas waktu gagal disimpan.');
                    applyTimingSettings(result.batas_waktu_menit);
                    message.textContent = result.message || 'Batas waktu berhasil disimpan.';
                } catch (error) {
                    message.textContent = error.message || 'Batas waktu gagal disimpan.';
                } finally {
                    submit.disabled = false;
                }
            });
        }
        document.getElementById('loadHistoryButton').addEventListener('click', async () => {
            const button = document.getElementById('loadHistoryButton');
            button.disabled = true;
            try {
                await loadHistory(historyCursor);
            } catch (error) {
                document.getElementById('errorState').textContent = error.message;
                document.getElementById('errorState').classList.remove('hidden');
            } finally {
                button.disabled = false;
            }
        });
        document.getElementById('logoutButton').addEventListener('click', async () => {
            try {
                await apiFetch('{{ route('dapur.api.logout') }}', { method: 'POST' });
            } catch {}
            localStorage.removeItem('dapur_token');
            localStorage.removeItem('dapur_user');
            window.location.href = '{{ route('dapur.login') }}';
        });
        refreshQueue();
        window.setInterval(refreshQueue, 8000);
        window.setInterval(updateQueueTimers, 1000);
    </script>
</body>
</html>
