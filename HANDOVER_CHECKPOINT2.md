# Handover Checkpoint 2 — Layanan Pesanan

Pemeriksaan ini mengacu pada kode, konfigurasi dan snapshot runtime tanggal 28 November 2026. Audit tidak membuat akun/transaksi, menjalankan migration, atau mengubah konfigurasi/database.

## Gambaran proyek

| Layanan | Repository | Fungsi |
|---|---|---|
| Pesanan | /home/nazla/layanan-pesanan | POS/Kasir, katalog, validasi dan penyimpanan order, penerbitan event. |
| Dapur | /home/nazla/layanan-dapur | Menerima event melalui RabbitMQ dan mengelola antrean/status dapur. |
| Pembukuan | /home/nazla/layanan-pembukuan | Menerima event dan mencatat jurnal penjualan/dashboard. |

Pesanan menyimpan order, item, dan outbox. RabbitMQ mendistribusikan order.created ke queue Dapur dan Pembukuan. Kode telah diperiksa; transaksi end-to-end baru belum diuji.

## URL dan pemeriksaan halaman

| Halaman | URL | Hasil GET, 28 Nov |
|---|---|---|
| POS/Kasir | http://localhost:8082/kasir | HTTP 200 |
| Login Dapur | http://localhost:8083/login | HTTP 200 |
| Antrean Dapur | http://localhost:8083/ | HTTP 302 |
| Login Pembukuan | http://localhost:8084/login | HTTP 200 |
| Dashboard Pembukuan | http://localhost:8084/ | HTTP 200; perlu ditinjau karena test guest Pembukuan mengharapkan redirect. |

Pemeriksaan menggunakan GET/curl, bukan browser visual. Tidak ada screenshot. Respons HTTP tidak membuktikan kualitas UI atau data setelah login.

## Menjalankan dan memeriksa

Urutan Compose yang dirancang: Pesanan (menyediakan RabbitMQ/network), Dapur, lalu Pembukuan. Dari masing-masing folder jalankan preflight sebelum up:

    cd /home/nazla/layanan-pesanan
    docker compose config --quiet
    docker compose up -d

    cd /home/nazla/layanan-dapur
    docker compose config --quiet
    docker compose up -d

    cd /home/nazla/layanan-pembukuan
    docker compose config --quiet
    docker compose up -d

Kendala saat audit: preflight gagal pada ketiga repository karena MYSQL_ROOT_PASSWORD wajib tidak tersedia di environment lokal. Jangan menjalankan up sebelum pemilik environment menyiapkan konfigurasi lokal yang valid. Jangan menampilkan rahasia atau menimpa .env. Tidak ada container yang dijalankan/dihentikan dalam audit.

Port HTTP default: 8082/8083/8084; port DB default: 3309/3310/3311. RabbitMQ Pesanan memakai 5672 dan management 15672. Dapur dan Pembukuan memakai external network layanan-pesanan_sail. Snapshot runtime menunjukkan container berjalan, tetapi ini tidak menjamin Compose dapat membuat ulang container.

Pemeriksaan dasar setelah konfigurasi valid:

    docker ps --format 'table {{.Names}}\t{{.Status}}\t{{.Ports}}'
    curl -i http://localhost:8082/up
    curl -i http://localhost:8083/up
    curl -i http://localhost:8084/up

Jangan jalankan consumer manual jika yang dikelola Supervisor/Compose telah aktif.

## Konfigurasi, role, dan akun

- Role Pesanan pada kode: kasir dan pemilik.
- Autentikasi service lokal menggunakan Sanctum.
- AUTH_SHARED_ENABLED disetel false secara eksplisit di Compose dan default config; nilai environment container aktif belum diverifikasi. Shared Auth harus tetap nonaktif.
- Tidak ada username lokal yang berhasil diverifikasi. Email kasir@seblakngakak.local dari catatan awal tidak ditemukan sebagai akun terkonfirmasi. Jangan menebak password. README menyebut perintah php artisan kasir:buat; pembuatan akun perlu keputusan terpisah.
- Placeholder email E2E berakhiran example.invalid bukan bukti akun tersedia. Jangan jalankan fixture pada database kerja biasa.
- Compose memerlukan MYSQL_ROOT_PASSWORD; siapkan secara lokal tanpa menambahkan rahasia ke Git.

## Status

### Selesai pada level kode/diperiksa
- POS, katalog, checkout, order/item, outbox/publisher dan route autentikasi tersedia dalam kode.
- RabbitMQ dikonfigurasi dengan exchange topic seblak.events dan routing key order.created.
- Pada snapshot, health endpoint ketiga layanan HTTP 200; katalog Pesanan merespons dengan 57 menu.
- RabbitMQ menunjukkan binding order.created, satu consumer di queue Dapur dan Pembukuan; queue utama kosong saat snapshot.

### Test otomatis
- Pesanan PHPUnit: 51 test/319 assertion lulus.
- Test Node katalog dan checkout tertunda: 2 file lulus.
- Dapur: 56 test/231 assertion lulus; Node timing 1 file lulus.
- Pembukuan full suite: 52 test, 48 lulus, 3 gagal, 1 error, 243 assertion. Rincian ada di handover Pembukuan.
- Test memakai SQLite in-memory, bukan database live.

### Belum dibuktikan
Login/token/role runtime; transaksi sampai ke dua consumer; duplikasi/retry/DLQ; tampilan visual dan screenshot; keberhasilan Compose preflight; status database live dan Shared Auth pada container. Hasil test bukan bukti E2E.

## Migration dan Shared Auth

Pesanan memiliki migration nested belum terlacak: database/migrations/auth/2026_11_23_133346_create_shared_auth_schema.php. File membuat tabel auth melalui koneksi auth, berada di folder nested yang tidak ditemukan pemindaian migration standar, dan down() menolak rollback. Backup 24 November tidak menunjukkan tabel/catatan migration itu; status live belum diverifikasi. Jangan jalankan atau aktifkan Shared Auth sebelum koneksi, database dan prosedur forward-only ditinjau.

Jangan menjalankan migration sebagai bagian dari startup. Tinjau README dan target database terlebih dahulu.

## Pekerjaan lanjutan

1. Siapkan environment lokal, lalu pastikan Compose preflight lolos.
2. Tinjau UI tiga layanan di browser dan ambil screenshot setelah akun sah tersedia.
3. Uji login, token, role, 401 dan 403 tanpa mencatat rahasia.
4. Tinjau kegagalan test Pembukuan.
5. Dengan persetujuan/data terisolasi, uji satu transaksi POS dan cocokkan order, event, antrean dan jurnal.
6. Uji idempotensi, error, retry/DLQ; verifikasi migration lama/baru dan status database.
7. Susun laporan Checkpoint 2 dengan pemisahan kode, test, runtime dan hal belum terverifikasi.

## Catatan Git

Branch main, commit terakhir 1060c37. Banyak file tracked berubah dan untracked sudah ada sebelum handover, termasuk kode, migration, konfigurasi dan test. Dokumen ini masih baru/untracked. Periksa git status --short dan pertahankan pekerjaan lokal. Tidak ada staging, commit atau push.

