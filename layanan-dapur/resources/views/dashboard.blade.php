<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="refresh" content="20">
    <title>Antrean Dapur · Seblak Ngakak</title>
    <style>
        :root{font-family:Inter,ui-sans-serif,system-ui,sans-serif;color:#292524;background:#f7f4ee;font-synthesis:none}*{box-sizing:border-box}body{margin:0}.top{background:#292524;color:#fff;padding:24px clamp(16px,5vw,64px)}.top-inner{max-width:1280px;margin:auto;display:flex;align-items:center;justify-content:space-between;gap:20px}.eyebrow{color:#fdba74;font-size:.75rem;font-weight:750;letter-spacing:.14em;text-transform:uppercase}.top h1{margin:7px 0;font-size:clamp(1.5rem,3vw,2rem)}.top p{color:#d6d3d1;margin:0}.live{color:#fed7aa;font-size:.85rem}.wrap{max-width:1280px;margin:auto;padding:28px clamp(16px,5vw,64px)}.stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-bottom:22px}.stat,.panel{background:white;border:1px solid #e7e5e4;border-radius:16px;box-shadow:0 10px 28px #2925240b}.stat{padding:18px}.stat span{display:block;color:#78716c;font-size:.8rem}.stat strong{display:block;font-size:1.8rem;margin-top:6px}.panel{padding:20px}.panel-head{display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;margin-bottom:14px}.panel h2{font-size:1.1rem;margin:0}.filter{display:flex;gap:8px;align-items:center}.filter select,.filter button{font:inherit;border:1px solid #d6d3d1;border-radius:9px;padding:9px 12px;background:#fff;color:#292524}.filter button{background:#c2410c;color:#fff;border-color:#c2410c;font-weight:650;cursor:pointer}.queue{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,330px),1fr));gap:12px}.order{border:1px solid #e7e5e4;border-radius:13px;padding:16px;display:grid;gap:12px}.order-head{display:flex;justify-content:space-between;gap:10px;align-items:center}.order-id{font-size:1.1rem;font-weight:800}.badge{border-radius:999px;padding:5px 10px;background:#ffedd5;color:#9a3412;font-size:.78rem;font-weight:750}.badge.selesai{background:#dcfce7;color:#166534}.badge.dibatalkan{background:#fee2e2;color:#991b1b}.items{display:grid;gap:8px;margin:0;padding:0;list-style:none}.items li{display:flex;justify-content:space-between;gap:12px;border-bottom:1px dashed #e7e5e4;padding-bottom:7px}.time{color:#78716c;font-size:.84rem}.empty{padding:42px 18px;text-align:center;color:#78716c}.footer{margin-top:16px;color:#78716c;font-size:.84rem}@media(max-width:800px){.stats{grid-template-columns:repeat(2,minmax(0,1fr))}.top-inner{align-items:flex-start;flex-direction:column}}@media(max-width:420px){.stats{gap:8px}.stat{padding:13px}.stat strong{font-size:1.45rem}.panel{padding:13px}}
    </style>
</head>
<body>
    <header class="top">
        <div class="top-inner">
            <div><div class="eyebrow">Warung Seblak Ngakak · Operasional</div><h1>Antrean dapur</h1><p>Pesanan masuk dari layanan Pesanan, diperbarui otomatis setiap 20 detik.</p></div>
            <div class="live">● Monitor aktif · {{ now()->format('H:i') }}</div>
        </div>
    </header>
    <main class="wrap">
        <section class="stats" aria-label="Ringkasan antrean">
            <div class="stat"><span>Semua pesanan</span><strong>{{ $jumlahPerStatus->sum() }}</strong></div>
            <div class="stat"><span>Menunggu</span><strong>{{ $jumlahPerStatus->get('menunggu', 0) }}</strong></div>
            <div class="stat"><span>Sedang dimasak</span><strong>{{ $jumlahPerStatus->get('dimasak', 0) }}</strong></div>
            <div class="stat"><span>Siap disajikan</span><strong>{{ $jumlahPerStatus->get('siap', 0) }}</strong></div>
        </section>
        <section class="panel">
            <div class="panel-head">
                <div><h2>Pesanan aktif dan riwayat terbaru</h2><div class="footer">Informasi pelanggan disembunyikan pada layar dapur.</div></div>
                <form class="filter" method="get" action="{{ route('dapur.dashboard') }}">
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        @foreach(['semua' => 'Semua status', 'menunggu' => 'Menunggu', 'diterima' => 'Diterima', 'dimasak' => 'Dimasak', 'siap' => 'Siap', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'] as $value => $label)
                            <option value="{{ $value }}" @selected($statusDipilih === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <button type="submit">Terapkan</button>
                </form>
            </div>
            @if($orders->isEmpty())
                <div class="empty"><strong>Belum ada pesanan untuk filter ini.</strong><br>Pesanan akan tampil setelah event order.created diterima consumer Dapur.</div>
            @else
                <div class="queue">
                    @foreach($orders as $order)
                        <article class="order">
                            <div class="order-head"><span class="order-id">Pesanan #{{ $order->order_id }}</span><span class="badge {{ $order->status }}">{{ ucfirst($order->status) }}</span></div>
                            <ul class="items">
                                @forelse($order->detail_item ?? [] as $item)
                                    <li><span>{{ data_get($item, 'nama_menu', data_get($item, 'nama', 'Menu')) }}</span><strong>× {{ data_get($item, 'jumlah', 1) }}</strong></li>
                                @empty
                                    <li><span>Detail item tidak tersedia</span></li>
                                @endforelse
                            </ul>
                            <div class="time">Diterima {{ $order->created_at?->format('d M Y · H:i:s') ?? '—' }}</div>
                        </article>
                    @endforeach
                </div>
                <div class="footer">Menampilkan maksimal 30 pesanan per halaman. {{ $orders->links() }}</div>
            @endif
        </section>
    </main>
</body>
</html>
