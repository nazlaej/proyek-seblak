# Panduan Onboarding Kelompok

Tanggal audit: 29 November 2026
Repository: https://github.com/nazlaej/proyek-seblak
Branch kerja: wip/integrasi-kelompok
HEAD audit: caa76a0f081fad07c60e41116407f94adb7eac68

## Peringatan tentang isi clone

**Clone hanya mendapatkan commit yang sudah di-push.** Pada saat audit, commit terakhir di GitHub adalah checkpoint pertama, caa76a0. Ada 141 perubahan lokal sebelum dokumen onboarding dan status ini dibuat; perubahan tersebut tidak otomatis ikut saat anggota kelompok melakukan clone. Setelah dua dokumen ini dibuat, working tree memiliki 143 entri lokal. Jangan menganggap fitur pada bagian working tree lokal sudah tersedia bagi anggota yang clone.

| Area | SELESAI DAN TERSEDIA DI GITHUB | TERSEDIA DI WORKING TREE LOKAL |
|---|---|---|
| Root | compose.integration.yaml dan riwayat kerja kelompok sebelumnya. | compose.keycloak.yaml, folder keycloak, dan dua dokumen onboarding/status ini. |
| Pesanan | Kode repository yang sudah ada pada riwayat branch; checkpoint pertama menambahkan contoh konfigurasi yang diamankan. | 18 modified dan 50 untracked, termasuk bagian integrasi OIDC/status, external order, perubahan POS, migration, aset, test, serta tooling. |
| Dapur | Kode repository yang sudah ada pada riwayat branch dan Compose layanan. | 5 modified dan 24 untracked, termasuk perubahan consumer, dashboard/auth lokal, migration, test, dan aset. |
| Pembukuan | Kode repository yang sudah ada pada riwayat branch dan Compose layanan. | 12 modified dan 30 untracked, termasuk perubahan CatatPenjualan, migration nullable/status, dashboard/consumer, rekonsiliasi, test, dan dokumentasi. |

Status runtime yang belum dibuktikan diberi label PERLU VERIFIKASI. Pekerjaan yang belum ada atau belum diselesaikan diberi label BELUM SELESAI. Label ketersediaan pada tabel di atas tidak menyatakan bahwa fitur sudah lulus pengujian.

Enam file checkpoint pertama yang sudah berada di GitHub:

- compose.integration.yaml
- layanan-pesanan/.env.example
- layanan-pesanan/.env.integration.example
- layanan-dapur/.env.integration.example
- layanan-pembukuan/.env.example
- layanan-pembukuan/.env.integration.example

Keberadaan kode di GitHub tidak dengan sendirinya membuktikan fitur berjalan atau sudah diuji.

## 1. Perangkat lunak yang diperlukan

- Git.
- Docker Desktop atau Docker Engine dengan Docker Compose v2.
- PHP minimal 8.3 dan Composer bila dependensi dipasang dari host. Container Sail menggunakan image PHP 8.5.
- Node.js dan npm bila perlu membangun aset frontend Vite.
- Koneksi internet untuk mengunduh image dan paket.

Versi Laravel yang terkunci berbeda: Pesanan 13.37, Dapur 13.38, Pembukuan 13.35. Gunakan composer.lock di masing-masing service, jangan menyatukan dependensinya.

## 2. Clone repository

Di terminal Bash:

    git clone https://github.com/nazlaej/proyek-seblak.git
    cd proyek-seblak
    git switch --track origin/wip/integrasi-kelompok
    git status --short --branch

Jika branch remote sudah ter-track oleh clone, gunakan git switch wip/integrasi-kelompok. Pastikan branch yang aktif benar sebelum mengubah file.

Perubahan lokal yang belum di-commit tidak berada di GitHub. Minta pemilik WIP meninjau dan mengirimkannya secara terpisah; jangan menyalin seluruh working tree tanpa audit.

## 3. Konfigurasi environment lokal

Setiap service memiliki .env.example. Dari folder masing-masing service, buat .env hanya jika belum ada:

    test -f .env || cp .env.example .env

Jangan menimpa .env yang sudah ada. Atur nilai lokal sendiri dan jangan mengirim .env ke GitHub.

Variabel inti yang perlu disesuaikan:

| Kelompok | Variabel |
|---|---|
| Aplikasi | APP_KEY, APP_URL, APP_PORT, VITE_PORT |
| MySQL dalam Compose | DB_CONNECTION, DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD, FORWARD_DB_PORT |
| RabbitMQ | RABBITMQ_HOST, RABBITMQ_PORT, RABBITMQ_USER, RABBITMQ_PASSWORD, RABBITMQ_VHOST |
| Pesanan/OIDC | OIDC_ISSUER, OIDC_JWKS_URL, OIDC_AUDIENCE, OIDC_ALLOWED_CLIENTS |
| Pesanan eksternal | EXTERNAL_ORDER_WHATSAPP_SECRET, EXTERNAL_ORDER_GOFOOD_SECRET |
| Snapshot Pembukuan | PESANAN_OIDC_TOKEN_URL, PESANAN_OIDC_CLIENT_ID, PESANAN_OIDC_CLIENT_SECRET, PESANAN_OIDC_SCOPE, PESANAN_OIDC_CONNECT_TIMEOUT, PESANAN_OIDC_TIMEOUT, PESANAN_SNAPSHOT_PAGE_SIZE, dan PESANAN_SNAPSHOT_URL |

Daftar lengkap variabel aplikasi berada di .env.example dan config tiap service. Sebagian variabel RabbitMQ tidak tercantum pada .env.example. Nilai rahasia tidak dicantumkan di panduan ini; isi hanya pada environment lokal yang memang memerlukannya. DB_HOST di dalam container adalah mysql. Kredensial MySQL pada .env harus sesuai dengan interpolasi Compose untuk service tersebut.

Port dari .env.example dan Compose:

| Service | APP_PORT | FORWARD_DB_PORT | VITE_PORT |
|---|---:|---:|---:|
| Pesanan | 8082 | 3309 | 5175 |
| Dapur | 8083 | 3310 | 5176 |
| Pembukuan | 8084 | 3311 | 5177 |

Buat APP_KEY lokal sesudah dependensi terpasang dan container dapat menjalankan Artisan:

    ./vendor/bin/sail artisan key:generate

## 4. Instalasi dan menjalankan dari komputer baru

Lakukan langkah berikut di setiap folder service, satu per satu:

1. Pastikan langkah clone dan branch sudah benar.
2. Buat .env dari .env.example hanya bila .env belum ada.
3. Isi variabel lokal yang diperlukan, terutama APP_PORT, FORWARD_DB_PORT, DB_PASSWORD, dan koneksi RabbitMQ.
4. Pasang dependency sesuai lockfile:

       composer install --no-interaction --prefer-dist

5. Pastikan network eksternal yang diperlukan tersedia. Pesanan dan Pembukuan memakai seblak-oauth-internal; Dapur dan Pembukuan memakai network yang dibuat Compose Pesanan, bernama layanan-pesanan_sail.

   Buat network OAuth hanya bila belum tersedia:

       docker network inspect seblak-oauth-internal >/dev/null 2>&1 || docker network create seblak-oauth-internal

6. Jalankan Compose dari folder layanan, sesuai urutan Pesanan, Dapur, Pembukuan:

       ./vendor/bin/sail up -d

   Pesanan harus lebih dulu agar RabbitMQ dan network layanan-pesanan_sail tersedia bagi Dapur dan Pembukuan.

7. Setelah meninjau migration dan memastikan database benar-benar baru serta terisolasi, jalankan migration:

       ./vendor/bin/sail artisan migrate

   Jangan jalankan migration pada database berisi data sebelum backup dan pemeriksaan skema/ledger. Jangan gunakan migrate:fresh atau menghapus volume. Migration stok_toping Dapur belum ditemukan; jangan merekonstruksinya berdasarkan dugaan.

Keycloak opsional. compose.keycloak.yaml memakai network eksternal seblak-oauth-internal serta variabel lokal KEYCLOAK_BOOTSTRAP_ADMIN_USERNAME dan KEYCLOAK_BOOTSTRAP_ADMIN_PASSWORD. Status Keycloak belum diuji runtime.

Root compose.integration.yaml menjalankan dependency pengujian, bukan aplikasi Laravel: tiga MySQL terisolasi dan RabbitMQ. Port host-nya MySQL 13308–13310, AMQP 5674, Management UI 15674. File itu meminta MYSQL_PESANAN_ROOT_PASSWORD, MYSQL_PESANAN_PASSWORD, MYSQL_DAPUR_ROOT_PASSWORD, MYSQL_DAPUR_PASSWORD, MYSQL_PEMBUKUAN_ROOT_PASSWORD, MYSQL_PEMBUKUAN_PASSWORD, dan RABBITMQ_IT_PASSWORD dari konfigurasi lokal aman.

## 5. Memeriksa service dan menguji

Dari folder service:

    ./vendor/bin/sail ps
    docker compose ps
    ./vendor/bin/sail logs -f laravel.test
    ./vendor/bin/sail artisan test

phpunit.xml ketiga service mengarahkan test ke APP_ENV testing, SQLite :memory:, dan DB_URL kosong. Hasil terakhir yang tercatat untuk Pembukuan adalah 15 test dan 58 assertion lulus. Dapur saat ini gagal PHP lint pada DashboardController; suite perlu dijalankan ulang setelah perbaikan. Hasil test Pesanan pada checkout ini PERLU VERIFIKASI. Jangan menganggap perintah test membuktikan integrasi RabbitMQ end-to-end.

## 6. Service, URL, akun, dan akses

| Service | Fungsi dan dependency | URL dari konfigurasi contoh | Status halaman |
|---|---|---|---|
| Pesanan | POS/menu/order; MySQL; publisher RabbitMQ dan outbox. | http://localhost:8082/kasir | Route /kasir ada; visual dan runtime PERLU VERIFIKASI. |
| Dapur | Antrean pesanan; MySQL; queue RabbitMQ dapur.orders. | http://localhost:8083/ | Route / ada; DashboardController gagal PHP lint, jadi belum dinyatakan bisa dibuka. |
| Pembukuan | Jurnal penjualan; MySQL; queue pembukuan.orders. | http://localhost:8084/ dan /dashboard/jurnal | Route ada; runtime/visual PERLU VERIFIKASI. |

AMQP Pesanan dipetakan ke port 5672 dan RabbitMQ Management ke 15672. Dapur dan Pembukuan tidak menjalankan broker sendiri; keduanya memakai network Pesanan. Consumer tersedia sebagai command, bukan service Compose. Jangan menjalankan consumer ganda untuk queue yang sama.

### Status akun

| Status | Temuan |
|---|---|
| Akun yang sudah terverifikasi | Tidak ada akun operasional yang dapat diverifikasi dari konfigurasi contoh atau audit statis. |
| Akun yang belum dibuat | Tidak ada bukti bahwa akun demo operasional sudah dibuat untuk anggota baru; akun BELUM DIBUAT/ditetapkan. |
| Username | BELUM DIKETAHUI. Alamat email generik di factory/test bukan akun nyata. |
| Password | BELUM DIKONFIGURASI. Pemilik environment harus menetapkan sendiri; jangan menaruh password di Git. |

Command kasir:buat, dapur:user, dan pembukuan:user ditemukan pada working tree lokal. Command tersebut belum tersedia di checkpoint pertama yang di-clone dan belum diverifikasi pada branch bersama. Saat perubahan terkait sudah disetujui dan tersedia, cek php artisan list dan php artisan help untuk melihat cara penggunaannya. Jangan membuat akun di database bersama tanpa persetujuan kelompok.

Shared Auth belum siap digunakan. AUTH_SHARED_ENABLED tidak ditemukan pada contoh environment; nilai runtime dari .env tidak diperiksa dan berstatus PERLU VERIFIKASI. Jangan aktifkan sebelum migration, koneksi auth, role, dan alur service siap diuji.


