# Status Pengerjaan Proyek

Tanggal audit: 29 November 2026
Repository: https://github.com/nazlaej/proyek-seblak
Branch kerja: wip/integrasi-kelompok

Label status dalam dokumen ini membedakan ketersediaan di GitHub dari implementasi lokal dan hasil yang benar-benar diperiksa.

## 1. Status Git dan batas clone

- Branch: wip/integrasi-kelompok.
- HEAD: caa76a0f081fad07c60e41116407f94adb7eac68.
- Pesan commit: chore: secure integration configuration examples.
- Branch lokal mengikuti origin/wip/integrasi-kelompok; selisih ahead/behind 0/0 saat audit.
- Tidak ada file staged atau terhapus.
- Saat ini ada 143 entri lokal: 35 modified dan 108 untracked. Rinciannya: root 4 untracked; Pesanan 18 modified/50 untracked; Dapur 5 modified/24 untracked; Pembukuan 12 modified/30 untracked.
- Dua dari 143 entri adalah dokumen onboarding dan status ini.

**Anggota yang melakukan clone hanya menerima commit yang sudah di-push. Mereka tidak otomatis mendapatkan 141 perubahan lokal yang ada sebelum kedua dokumen ini dibuat.** Perubahan lokal lain masih belum tersedia di GitHub.

## 2. Perbedaan isi GitHub dan working tree

| Area | SELESAI DAN TERSEDIA DI GITHUB | TERSEDIA DI WORKING TREE LOKAL |
|---|---|---|
| Root | Checkpoint pertama berisi compose.integration.yaml dan lima file contoh environment di tiga layanan. Riwayat branch juga memuat pekerjaan kelompok sebelumnya. | compose.keycloak.yaml, folder keycloak, dan dua dokumen onboarding/status. |
| Pesanan | Repository dan kode yang sudah committed sebelum checkpoint 1. | 18 modified/50 untracked, termasuk OIDC/status snapshot, external order, outbox/status, POS, migration tambahan, aset, test, serta tooling. |
| Dapur | Repository dan kode yang sudah committed sebelum checkpoint 1. | 5 modified/24 untracked, termasuk perubahan consumer, dashboard/auth lokal, migration role/detail order, test, dan aset. |
| Pembukuan | Repository dan kode yang sudah committed sebelum checkpoint 1. | 12 modified/30 untracked, termasuk CatatPenjualan/harga_satuan, migration nullable/status, dashboard/consumer, rekonsiliasi, autentikasi/pengeluaran, test, dan dokumentasi. |

Enam file checkpoint pertama yang benar-benar masuk commit:

- compose.integration.yaml
- layanan-pesanan/.env.example
- layanan-pesanan/.env.integration.example
- layanan-dapur/.env.integration.example
- layanan-pembukuan/.env.example
- layanan-pembukuan/.env.integration.example

Isi tabel GitHub menunjukkan file yang tersedia, bukan bahwa seluruh fungsinya telah lulus test atau berjalan end-to-end. Semua rincian pada kolom working tree belum dapat digunakan anggota lain sampai dikirim melalui proses Git yang disetujui.

## 3. Pekerjaan menurut area

### Pesanan

- SELESAI DAN TERSEDIA DI GITHUB — kode dasar repository, route POS/menu/pesanan, dan pekerjaan outbox yang sudah committed tersedia pada branch checkpoint.
- TERSEDIA DI WORKING TREE LOKAL — perubahan OIDC/status snapshot, external order idempotency, outbox/status event, POS, migration topping/pembayaran/riwayat, aset, serta test.
- BELUM SELESAI — verifikasi menyeluruh pasangan UI/API/migration/test dan alur order baru.
- PERLU VERIFIKASI — test suite Pesanan, login/role, RabbitMQ runtime, status snapshot, dan visual POS.

### Dapur

- SELESAI DAN TERSEDIA DI GITHUB — repository dan Compose dasar ada pada branch checkpoint; ini bukan bukti aplikasi berjalan.
- TERSEDIA DI WORKING TREE LOKAL — perubahan consumer/DLQ, dashboard/auth, migration role/detail, test, dan aset.
- BELUM SELESAI — integrasi route/login dan dependency dari WIP belum lengkap untuk clone checkpoint pertama.
- PERLU VERIFIKASI — app/Http/Controllers/DashboardController.php gagal PHP lint karena deklarasi PHP/class kedua mulai baris 11. Dependency Sanctum juga belum tercantum pada composer.json/lock monorepo. Tabel stok_toping tercatat di backup lama, tetapi migration aslinya tidak ditemukan dan keadaan live belum diketahui.

### Pembukuan

- SELESAI DAN TERSEDIA DI GITHUB — kode dasar service dan skema jurnal yang sudah committed pada branch.
- TERSEDIA DI WORKING TREE LOKAL — perubahan CatatPenjualan/harga_satuan, migration nullable dan status, dashboard, consumer, rekonsiliasi, auth/pengeluaran, test, dan dokumentasi.
- BELUM SELESAI — checkpoint 2 logika Pembukuan belum dinyatakan siap; pasangan migration/model/controller/test serta dependency status perlu ditinjau.
- PERLU VERIFIKASI — migration belum dijalankan pada database aktif, ledger migration live tidak diperiksa, integrasi dari Pesanan belum diuji end-to-end. Dependency Sanctum Dapur/Pembukuan belum konsisten pada manifest monorepo.

### Integrasi

- SELESAI DAN TERSEDIA DI GITHUB — compose.integration.yaml menyiapkan dependency pengujian terisolasi; konfigurasi contoh checkpoint pertama memakai placeholder/interpolasi wajib.
- TERSEDIA DI WORKING TREE LOKAL — status snapshot/OIDC dan perubahan event yang belum di-commit.
- BELUM SELESAI — uji RabbitMQ end-to-end, autentikasi antarservice, retry/DLQ, dan pembuktian transaksi sampai antrean/jurnal.
- PERLU VERIFIKASI — Docker runtime, network eksternal, status consumer dan potensi consumer ganda. Compose Pesanan menjalankan RabbitMQ; Dapur dan Pembukuan memakai network eksternal Pesanan.

### Database dan migration

- SELESAI DAN TERSEDIA DI GITHUB — migration dasar yang sudah committed sebelum checkpoint pertama.
- TERSEDIA DI WORKING TREE LOKAL — migration tambahan Pesanan/Dapur/Pembukuan, termasuk migration nullable harga_satuan Pembukuan dan migration status/pembatalan.
- BELUM SELESAI — audit final urutan, kondisi skema, dan pasangan migration-kode-test sebelum dipakai anggota lain.
- PERLU VERIFIKASI — status database live dan migration ledger. Dapur memiliki dua migration unique order_id yang perlu ditinjau bersama; migration asli stok_toping belum tersedia. Pembukuan memiliki dua baseline jurnal kompatibilitas dan migration status lokal berbeda dari sumber pada null/default sumber pesanan. Jangan menjalankan migration pada database bersama tanpa backup serta persetujuan.

### Testing dan UI

- SELESAI DAN TERSEDIA DI GITHUB — file konfigurasi PHPUnit mengarahkan test ke SQLite in-memory.
- TERSEDIA DI WORKING TREE LOKAL — test tambahan dan perubahan test pada ketiga layanan.
- BELUM SELESAI — test suite Pesanan dan uji end-to-end semua service.
- PERLU VERIFIKASI — hasil terbaru Pesanan; Dapur setelah syntax error diperbaiki; tampilan browser semua halaman, login, HTTP 401/403, screenshot, consumer tunggal, serta hasil transaksi di database uji.
- Hasil terakhir Pembukuan yang tercatat: 15 test/58 assertion lulus pada SQLite in-memory. PHPUnit memberi peringatan cache hasil tidak dapat ditulis ke filesystem read-only; test tetap lulus.

## 4. Akun dan autentikasi

- Akun operasional terverifikasi: tidak ada.
- Akun untuk anggota baru: BELUM DIBUAT/ditetapkan.
- Username: BELUM DIKETAHUI.
- Password: BELUM DIKONFIGURASI; pemilik environment mengatur secara lokal.
- Command pembuatan akun tampak pada working tree lokal, tetapi belum tersedia di commit checkpoint pertama dan belum diverifikasi di clone baru.
- Route /login tidak ditemukan pada routes/web.php Dapur/Pembukuan checkout ini. Shared Auth belum siap digunakan. AUTH_SHARED_ENABLED tidak ditemukan di contoh environment; kondisi .env runtime PERLU VERIFIKASI. Jangan aktifkan.

README layanan berisi contoh SQL lama yang memakai password literal. Jangan menyalin atau menggunakan nilai tersebut.

## 5. Pembagian area kerja dan prioritas

| Area | Tugas berikutnya | Status |
|---|---|---|
| Pesanan | Audit dan lengkapi kode, migration topping/pembayaran/status, API, UI, test; verifikasi login dan outbox. | TERSEDIA DI WORKING TREE LOKAL; keseluruhan integrasi BELUM SELESAI. |
| Dapur | Perbaiki syntax DashboardController, selaraskan Sanctum/middleware/route, audit migration antrean dan stok_toping. | BELUM SELESAI; status database PERLU VERIFIKASI. |
| Pembukuan | Tinjau perubahan total/harga_satuan, dependency migration status, model/dashboard/consumer dan test. | TERSEDIA DI WORKING TREE LOKAL; checkpoint 2 BELUM SELESAI. |
| Integrasi | Pastikan satu consumer per queue; uji event, retry, DLQ, idempotency, dan status snapshot. | BELUM SELESAI; runtime PERLU VERIFIKASI. |
| Database | Backup, audit ledger/skema, dan uji migration hanya pada database baru terisolasi. | BELUM SELESAI; database live PERLU VERIFIKASI. |
| Testing | Jalankan lint dan test tiap service di SQLite in-memory, lalu browser dan E2E dengan data uji. | BELUM SELESAI; hanya hasil Pembukuan yang tercatat lulus. |

## 6. Urutan tindak lanjut

1. Pertahankan backup dan semua perubahan lokal; jangan reset, clean, atau hapus volume.
2. Perbaiki syntax Dapur dan selesaikan dependency serta route/auth sebelum mengklaim service siap.
3. Tinjau migration dan urutannya pada database terisolasi; jangan jalankan pada database bersama.
4. Siapkan environment lokal tanpa menyalin secret; validasi port dan network.
5. Jalankan test tiap service, lalu verifikasi browser, role 401/403, dan integrasi RabbitMQ dengan satu consumer per queue.
6. Ambil screenshot dan perbarui laporan hanya berdasarkan hasil nyata.
7. Audit perubahan Git, staging path eksplisit, dan minta review kelompok sebelum commit/push.


