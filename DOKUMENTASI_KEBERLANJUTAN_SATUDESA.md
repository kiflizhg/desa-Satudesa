# Dokumentasi Keberlanjutan satuDesa

Catatan ini membantu pengembang atau AI berikutnya melanjutkan website Desa Cipakat tanpa mengulang keputusan dan perubahan penting.

## Tujuan dan arah produk

- Nama aplikasi: satuDesa, portal informasi dan layanan Desa Cipakat.
- Bahasa antarmuka: Bahasa Indonesia, dengan sapaan Sunda yang hangat untuk warga.
- Referensi UI utama yang ditulis di `bangun.md`: `https://cibiruwetan.desa.id/`.
- Navbar publik tetap memiliki lima menu: Home, Profil Desa, Belanja Desa, Pelayanan, dan Aspirasi.
- Pertahankan login, registrasi, autentikasi, basis data, akun, dan alur admin yang sudah ada.
- Gunakan data yang benar dari profil desa. Jangan membuat angka statistik, batas wilayah, koordinat, atau identitas seseorang dari foto grup.

## Teknologi dan struktur utama

- Laravel 13, PHP 8.3, Blade, Tailwind CSS 4, Vite, dan JavaScript biasa.
- Halaman publik menggunakan `resources/views/layouts/app.blade.php` dan komponen `resources/views/components/site-header.blade.php`.
- Menu dan konten publik berada di `routes/web.php`, `HomeController`, `PublicContentController`, dan `resources/views/public/`.
- Autentikasi yang sudah ada menggunakan tampilan `resources/views/auth/`.
- Halaman dashboard menggunakan `resources/views/layouts/workspace.blade.php` dan tetap berada di dalam layout aplikasi utama.
- Jangan menambah dependensi ikon atau animasi tanpa kebutuhan; ikon proyek memakai SVG Blade dan efek memakai CSS/JavaScript yang sudah tersedia.

## Navigasi dan fitur

- `/` adalah beranda.
- `/profil-desa` berisi menu identitas, aparatur, statistik/geografis, galeri, sejarah, visi-misi, serta struktur organisasi.
- `/belanja-desa` mengarah ke katalog produk dengan kartu gaya marketplace dua kolom di ponsel, foto, kategori yang dapat digeser, harga, nama penjual, detail, dan kontak WhatsApp. Jika daftar produk kosong, halaman mengarahkan warga ke direktori UMKM.
- `/informasi/umkm` menampilkan direktori usaha warga; katalog produk berada di `/informasi/produk`.
- `/pelayanan` menampilkan langkah pilih layanan, lengkapi pengajuan, dan pantau status, selain persyaratan, estimasi, biaya, formulir, dan tautan pantau.
- `/aspirasi` berisi kategori, langkah kirim/tinjau/tindak lanjut, formulir aspirasi, serta tautan pantau status.
- Beranda memakai hero terpisah antara pengantar resmi dan foto kantor desa, dengan aksi utama yang jelas. Empat pintasan Profil, Belanja, Layanan, dan Aspirasi tampil dalam grid dua kolom yang mudah disentuh di ponsel dan empat kolom pada layar lebar; tidak ada titik navigasi carousel pada menu tersebut.
- Profil menampilkan kartu Kepala Desa di atas menu subhalaman profil; foto menggunakan foto berkas jika tersedia, atau foto dokumentasi bersama perangkat yang diberi keterangan sebagai dokumentasi, bukan potret perorangan.
- `/informasi/struktur` menampilkan kelompok perangkat desa. Kartu perangkat membuka detail melalui `/informasi/pemerintah/{id}`.
- Struktur organisasi dibuat sebagai baris kartu horizontal yang mendukung swipe dan scroll snap di ponsel. Foto dan nama tiap kartu dapat ditekan untuk membuka profil.
- Foto pelantikan di folder `prangkat` adalah foto beberapa orang sekaligus; jangan tetapkan sebagai potret pejabat tertentu tanpa verifikasi.

## Pengalaman mobile dan desain

- `x-welcome-greeting` tampil di layar kecil pada semua halaman yang memakai layout utama, termasuk autentikasi dan dashboard. Sapaan berubah menurut waktu Asia/Jakarta.
- `x-icon` menyediakan ikon SVG agar menu, kartu, dan tombol konsisten.
- `resources/css/app.css` berisi warna, panel, efek kedalaman 3D ringan, scroll horizontal, dan dukungan `prefers-reduced-motion`.
- `resources/js/app.js` menjalankan reveal saat elemen terlihat dan efek tilt ringan hanya pada perangkat dengan pointer halus serta tanpa preferensi reduced-motion. Menu mobile dan perilaku formulir yang sudah ada tetap dipertahankan.
- Kartu menu utama memakai ikon; kartu interaktif mendapat gerakan kedalaman yang ringan pada perangkat yang mendukung hover.
- Di halaman struktur, kelompok perangkat berupa baris kartu yang bisa digeser; foto/nama perangkat membuka detail, dan strip dokumentasi kegiatan membuka foto sumber.
- Statistik beranda membaca jumlah penduduk, kepala keluarga, dusun, serta luas dari `village_profiles`. Nilai kosong tampil sebagai `—`.
- Visual geografis menampilkan hierarki administrasi dari data profil. Tautan peta memakai alamat kantor desa yang disimpan; jangan menggambar peta batas desa fiktif.

## Aset gambar

Semua aset yang tersedia berada di `public/image/`. Nama folder perangkat yang ada saat ini adalah `prangkat` (ejaan tersebut memang ada pada disk), dan file bernomor berakhiran `.jpeg`.

| Aset | Penggunaan |
| --- | --- |
| `logo.jpeg` | Logo di navbar |
| `banner.jpg` | Hero beranda |
| `banner profil desa.jpg` | Hero Profil Desa |
| `banner layanan.jpg` | Halaman Pelayanan |
| `cs layanan desa.jpg` | Hero Aspirasi |
| `banner umkm.jpg` | Katalog UMKM |
| `benner daftar usaha.jpg` | Halaman pengajuan/kelola UMKM |
| `banner potensi.jpg` | Potensi Desa dan pembangunan |
| `gedung.jpg`, `umkm.jpg` | Galeri kegiatan desa |
| `prangkat/kepala desa.jpeg`, `prangkat/1.jpeg`–`prangkat/7.jpeg` | Galeri dokumentasi kegiatan/pelantikan perangkat |

Pertahankan nama file yang sudah ada. Jika aset baru diberikan dengan nama `perangkat 1.jpg`, periksa dulu apakah itu aset baru atau pengganti foto di `prangkat/1.jpeg`; jangan menimpa foto yang ada secara diam-diam.

## Basis data lokal

- `.env` lokal menggunakan `DB_CONNECTION=sqlite` dan `DB_DATABASE=database/database.sqlite` karena database MySQL `cipakatdesa` tidak tersedia di server lokal saat error diperbaiki.
- Database SQLite tersebut sudah berisi akun dan data desa. Semua migrasi proyek yang tertunda telah dijalankan; `migrate:status` menunjukkan status `Ran` untuk seluruh 19 migrasi.
- Migrasi `2026_09_22_145301_extend_village_workflows` mengubah role lama `operator` menjadi `sekretaris_desa` sesuai role yang dikenali kode sekarang.
- Salinan sebelum migrasi disimpan sebagai `database/database.sqlite.backup-2026-11-16` dan dikecualikan oleh aturan `database/.gitignore`.
- Jangan menjalankan `migrate:fresh`, menghapus database, atau mengganti koneksi tanpa audit dan cadangan baru. Database MySQL `desacipakat` dan `satudesa` yang ada di mesin ini menggunakan skema berbeda.
- Untuk server lain, siapkan database yang benar dan cadangan/import data yang sesuai sebelum menjalankan migrasi. Jangan menyalin `.env` lokal berisi konfigurasi mesin pengembang.

## Verifikasi yang sudah dilakukan

- `php artisan db:show --counts`: koneksi SQLite berhasil dan tabel inti beserta data terbaca.
- `php artisan migrate:status --database=sqlite`: seluruh 19 migrasi berstatus `Ran`.
- Permintaan HTTP lokal untuk beranda, profil, struktur, daftar aparatur, galeri, potensi, pelayanan, belanja, login, dan registrasi mendapat status 200.
- Setelah pembaruan halaman belanja, layanan, dan aspirasi, cache Blade berhasil dibuat dan beranda, profil, belanja, pelayanan, serta aspirasi merespons HTTP 200. Sapaan mobile dan konten utama yang diharapkan tampil pada semua halaman tersebut.
- Seluruh 18 aset gambar yang tersedia di `public/image/` mendapat respons HTTP 200.
- Build Vite berhasil setelah perubahan CSS dan JavaScript; ada peringatan opsional bahwa paket `fontaine` tidak terpasang, tetapi build selesai normal.
- Pengujian pada perangkat fisik belum dilakukan. Periksa lebar 320–430 px (iPhone/Android), desktop, serta gestur swipe struktur sebelum merilis.

## Panduan sebelum mengubah

1. Baca `bangun.md` dan `AGENTS.md`.
2. Periksa `.ai/rules/index.md` sebelum mengubah kode jika direktori `.ai/rules` sudah tersedia. Pada pengerjaan sebelumnya direktori itu tidak ada.
3. Ikuti pola komponen dan route yang sudah dipakai; pakai named route dan data Eloquent yang sudah tersedia.
4. Pertahankan aksesibilitas keyboard, label ikon, kontras teks, dan gerakan yang menghormati `prefers-reduced-motion`.
5. Jangan menambah data desa atau mengaitkan foto grup dengan profil individual tanpa sumber yang valid.
6. Setelah mengubah Blade/CSS/JavaScript, render halaman yang terdampak dan build aset bila CSS/JavaScript berubah. Untuk perubahan PHP, format file PHP dengan Pint.
