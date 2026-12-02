# Rancangan Rebuild SATUDESA

Status: rancangan tahap awal berdasarkan brief rebuild dan audit proyek pada 24 November 2026. Dokumen ini bukan bukti bahwa rebuild telah selesai. Reset database dan penggantian migration lama belum dijalankan.

## 1. Kondisi proyek yang diperiksa

- Laravel 13.32.0, PHP 8.3.30, MySQL 8.4 lokal, Tailwind CSS 4 dan Vite 8.
- Tabel aktif mencakup pengguna, konten publik, submissions, unit kerja, UMKM/produk, pesanan, notifikasi, dan pesan.
- 29 migration tercatat sudah berjalan pada database `satudesa_cipakat`.
- UI lama berupa Blade dan aset publik tetap dipakai: halaman publik, autentikasi, dashboard Admin, dashboard Admin UMKM, dashboard perangkat, submissions, CMS/konten, akun, pelayanan warga, marketplace, profil, notifikasi, pesan, dan pesanan.
- Backup database awal tersimpan di `storage/app/private/backups/satudesa_cipakat_pre_rebuild_2026-11-24.sql` (150.879 byte; SHA-256 `36BDC8717E2D2D06C2456F31C6129D95DE492E076F285BA180BE60D64A6ABDD4`). Backup telah dibuat dengan transaksi konsisten; belum diuji melalui restore.
- Folder checkout ini tidak memiliki metadata Git. Perubahan tidak dapat dilihat sebagai diff Git atau dipulihkan dengan `git checkout`.

## 2. Perbedaan yang ditemukan

1. Peran masih disimpan sebagai satu nilai `users.role`, bukan relasi role dan permission yang dapat dikelola.
2. Logika lama memberi Kasi Kesejahteraan akses verifikasi UMKM. Koreksi tahap awal telah membatasi `managesUmkm()` dan notifikasi pendaftaran hanya ke `admin_umkm`.
3. Beberapa jenis laporan dibuat dengan `assigned_role` perangkat/Kasi, sehingga laporan dapat melewati Sekdes. Model status dan controller juga menyimpan transisi serta disposisi di beberapa tempat.
4. `submissions` mencampur aspirasi, aduan, pelayanan, laporan admin, laporan perangkat, dan laporan UMKM dalam satu model lama tanpa penugasan terpisah yang menyimpan pengirim disposisi dan riwayat tindak lanjut.
5. Data CMS sudah memiliki katalog konten dan pengaturan, tetapi belum menjadi pengelola halaman dinamis menyeluruh seperti hero, navbar, footer, dan bagian halaman.
6. Registrasi usaha sudah dimiliki warga, namun kontrol pemilik, proses revisi data, moderasi produk, dan pemisahan Admin UMKM perlu dipetakan ulang sebagai alur khusus.

## 3. Batas akses target

| Peran | Hak utama | Batas penting |
| --- | --- | --- |
| Admin Utama | Akun warga/perangkat, role-permission, CMS dan konten desa, laporan yang dikirim | Tidak mengelola UMKM atau produk |
| Admin UMKM | Pendaftaran, usaha, kategori dan moderasi produk, laporan UMKM yang dibuat | Tidak memiliki hak CMS atau manajemen akun umum |
| Sekdes | Menerima dan memvalidasi semua sumber laporan, disposisi, komunikasi, monitoring, arsip, tanggapan warga | Permission konten tambahan diberikan terpisah oleh Admin Utama |
| Perangkat | Tugas yang ditugaskan kepadanya, tanggapan, bukti dan riwayat tugas | Tidak menerima laporan warga secara langsung, tidak mendistribusikan, tidak mengubah status akhir laporan warga |
| Warga | Profil, pengajuan milik sendiri, layanan, status/tanggapan, UMKM dan produk milik sendiri | Semua akses data pribadi dibatasi berdasarkan kepemilikan |

## 4. Model data target

Daftar ini adalah kelompok tabel logis; nama akhir ditentukan saat implementasi skema. Tabel framework untuk cache/queue/session tetap digunakan sesuai driver.

- **Identitas dan akses:** `users`, `roles`, `permissions`, `role_permissions`, `user_roles`, `resident_profiles`, `official_departments`, `village_officials`.
- **Koordinasi laporan:** `report_categories`, `reports`, `report_assignments`, `report_responses`, `report_attachments`, `report_status_histories`. Laporan menyimpan pengirim/sumber, kategori, nomor unik, status, prioritas, serta timestamp domain. Satu penugasan menyimpan Sekdes pengirim disposisi dan perangkat penerima. Penyerahan hasil perangkat tidak menutup laporan warga.
- **Notifikasi dan audit:** tabel notifikasi Laravel dan `activity_logs` untuk aksi administratif/status yang perlu ditelusuri.
- **CMS dan media:** `cms_pages`, `cms_sections`, `site_settings`, `media`; konten editorial terstruktur untuk berita, pengumuman, agenda, galeri, profil, lembaga, layanan publik, dan pembangunan. Hindari menyalin tabel editorial yang sudah memenuhi kebutuhan tanpa alasan migrasi.
- **UMKM:** pendaftaran, usaha, kategori usaha, kategori produk, produk, moderasi dan laporan terkait UMKM; setiap usaha dan produk memiliki rantai kepemilikan yang dapat diverifikasi.

Semua relasi penting memakai foreign key, indeks pada kolom pencarian/status/pemilik, unique constraint untuk slug/nomor, timestamps, dan soft delete hanya untuk konten atau akun yang perlu pemulihan. Seeder hanya berisi role, permission, dan kategori generik yang disepakati; tidak mengisi angka/profil resmi Desa Cipakat secara rekaan.

## 5. Alur laporan yang harus ditegakkan

1. Warga, Admin Utama, Admin UMKM, atau perangkat membuat laporan; sistem memberi nomor dan status awal.
2. Semua laporan masuk ke antrean Sekdes. Pembuatan laporan tidak memilih atau memberi notifikasi ke perangkat.
3. Sekdes memeriksa, mengklasifikasikan, menanggapi, dan memutuskan apakah perlu disposisi.
4. Hanya Sekdes membuat `report_assignment`, memilih perangkat/bidang, mencatat instruksi, dan waktu pengiriman.
5. Perangkat hanya dapat membuka assignment miliknya, menambah response/bukti, lalu menyerahkan hasil ke Sekdes.
6. Sekdes meminta perbaikan atau mengesahkan penyelesaian, memberi kabar kepada warga, lalu mengarsipkan laporan.
7. Transisi status dijalankan oleh service domain di dalam transaksi dan dicatat ke riwayat. Controller mengurus HTTP, Form Request memvalidasi input, Policy memeriksa akses objek.

## 6. Tahap implementasi aman

1. **Audit dan inventaris:** selesai untuk versi/dependensi, migration aktif, tabel, routes, controller, view, dan aset. Langkah selanjutnya perlu meninjau seluruh permission per route dan UI masing-masing peran.
2. **Pemisahan domain:** bangun schema/model/policy/service baru dalam perubahan yang dapat diperiksa. Jaga Blade, CSS, JS, aset, warna, tipografi, dan layout yang masih dipakai.
3. **Penggantian alur:** sambungkan login/approval, CMS, laporan/disposisi, UMKM, dashboard, notifikasi, dan audit ke model baru. Migrasi data hanya jika sumber dan pemetaan nilainya tervalidasi.
4. **Verifikasi:** uji matrix akses lima peran, alur laporan semua sumber, status/assignment, kepemilikan UMKM, CMS/media, dan dashboard. Jalankan build frontend dan uji desktop/mobile.
5. **Cutover:** hanya setelah backup baru berhasil diperiksa dan target database dipastikan bukan produksi; siapkan prosedur restore dan jalankan migration/seeder pada database target yang disetujui.
6. **Pensiunkan skema lama:** hapus migration/model/route lama setelah semua endpoint dan view tidak lagi merujuk kepadanya serta cutover dan pengujian lulus.

### Gerbang data

Tidak ada `migrate:fresh`, `db:wipe`, `DROP DATABASE`, penghapusan migration, atau pengosongan tabel yang dilakukan sebelum pemilik mengonfirmasi database target dan menyetujui reset. Label `APP_ENV=local` dan host loopback tidak membuktikan database tidak berisi salinan data produksi.

## 7. Menjalankan dan memverifikasi proyek

Perintah berikut adalah panduan tahap implementasi. `migrate:fresh` menghapus semua tabel dan hanya boleh digunakan terhadap database lokal disposable yang sudah dikonfirmasi.

```powershell
composer install
npm install
npm run build
php artisan migrate:status
php artisan test --compact
```

Setelah cutover di database disposable yang telah dikonfirmasi:

```powershell
php artisan migrate:fresh --seed --no-interaction
php artisan route:list
php artisan test --compact
npm run build
```

Untuk penggunaan lokal, salin `.env.example` menjadi `.env`, isi koneksi database lokal sesuai lingkungan, lalu jalankan `php artisan key:generate`. Jangan menyalin kredensial atau data backup ke repositori. Akun awal dan kredensialnya harus disediakan melalui proses bootstrap yang aman; seeder tidak membuat akun administrator dengan password bawaan.

## 8. Status implementasi saat ini

- Koreksi akses UMKM eksklusif Admin UMKM sudah diterapkan dan diuji pada dua feature test terkait.
- Pembuatan laporan baru dari warga, Admin, Admin UMKM, dan perangkat kini diarahkan ke Sekdes; perangkat baru dapat melihat laporan setelah Sekdes meneruskannya. Feature test khusus dua jalur ini lulus.
- Belum ada reset atau migrasi database baru.
- Penugasan masih memakai kolom lama `assigned_role` dan `department_id`; tabel assignment terpisah, handoff hasil perangkat, transisi service layer, dan status domain baru belum dibangun.
- Suite penuh saat ini gagal: 57 tes, 33 lulus, 20 gagal, dan 4 error. Kegagalan mencakup ekspektasi lama yang mengarahkan laporan ke petugas langsung serta beberapa masalah autentikasi/konten yang perlu dipilah pada tahap berikutnya.
- Rancangan di atas perlu diterapkan bertahap; sistem belum memenuhi seluruh target dan belum siap disebut selesai.
