# SatuDesa — Website Resmi Desa Cipakat

<p align="center">
  <img src="https://img.shields.io/badge/Platform-Web%20Application-blue?style=for-the-badge" alt="Platform">
  <img src="https://img.shields.io/badge/Framework-Laravel-red?style=for-the-badge&logo=laravel" alt="Laravel">
  <img src="https://img.shields.io/badge/Status-Development-orange?style=for-the-badge" alt="Development">
  <img src="https://img.shields.io/badge/License-MIT-green?style=for-the-badge" alt="License">
</p>

<p align="center">
  <strong>Digitalisasi Desa, Pelayanan Lebih Mudah, Informasi Lebih Terbuka.</strong>
</p>

<p align="center">
  Satu platform digital untuk mendukung keterbukaan informasi, pelayanan masyarakat, dan pengembangan potensi ekonomi Desa Cipakat.
</p>

---

## Tentang SatuDesa

**SatuDesa** merupakan pengembangan sistem informasi berbasis website yang dirancang untuk mendukung transformasi digital pemerintahan Desa Cipakat.

Platform ini menjadi pusat informasi desa sekaligus media digital yang menghubungkan pemerintah desa, masyarakat, dan pelaku UMKM dalam satu ekosistem.

Melalui SatuDesa, informasi mengenai profil desa, pelayanan masyarakat, aspirasi warga, serta potensi ekonomi lokal dapat diakses melalui satu platform yang terintegrasi.

## Fitur Utama

| Modul | Deskripsi |
|---|---|
| Beranda | Menampilkan informasi dan gambaran umum Desa Cipakat. |
| Profil Desa | Informasi profil, aparatur, statistik, dan galeri desa. |
| Belanja Desa | Media katalog digital untuk memperkenalkan produk dan layanan UMKM lokal. |
| Pelayanan | Pusat informasi layanan administrasi dan kebutuhan masyarakat. |
| Aspirasi | Media penyampaian aspirasi dan masukan masyarakat. |
| Pengelolaan Sistem | Pengelolaan informasi dan data melalui sistem administrasi. |

### Belanja Desa — Pemberdayaan UMKM

Salah satu bagian pengembangan SatuDesa adalah Belanja Desa, yaitu ruang digital untuk memperkenalkan potensi usaha masyarakat.

Melalui modul ini, pelaku UMKM dapat memiliki kesempatan untuk menampilkan:

- Profil dan identitas usaha.
- Katalog produk.
- Informasi jenis usaha.
- Informasi layanan dan jasa.
- Informasi produk unggulan lokal.

Tujuannya adalah memperluas jangkauan informasi produk lokal serta mendukung pertumbuhan ekonomi masyarakat desa.

## Teknologi yang Digunakan

Proyek ini dikembangkan menggunakan teknologi pengembangan aplikasi web modern.

| Teknologi | Kegunaan |
|---|---|
| Laravel | Backend dan pengelolaan aplikasi |
| PHP | Bahasa pemrograman backend |
| MySQL | Pengelolaan basis data |
| JavaScript | Interaksi pada sisi frontend |
| CSS | Pengaturan tampilan website |
| HTML | Struktur halaman website |
| Composer | Manajemen dependensi PHP |
| NPM | Manajemen dependensi frontend |
| Vite | Pengelolaan aset frontend |

## Struktur Modul Sistem

```text
SatuDesa/
│
├── app/                  # Logika aplikasi
├── bootstrap/            # Bootstrap aplikasi Laravel
├── config/               # Konfigurasi sistem
├── database/             # Migration dan seeder
├── docs/                 # Dokumentasi proyek
├── public/               # File publik dan aset
├── resources/            # View dan aset frontend
├── routes/               # Routing aplikasi
├── storage/              # Penyimpanan aplikasi
├── tests/                # Pengujian aplikasi
│
├── .env.example          # Contoh konfigurasi lingkungan
├── artisan               # Laravel command line
├── composer.json         # Dependensi PHP
├── package.json          # Dependensi frontend
└── README.md             # Dokumentasi proyek
```

## Instalasi dan Menjalankan Proyek

Ikuti langkah berikut untuk menjalankan SatuDesa di lingkungan pengembangan lokal.

### 1. Clone Repository

```bash
git clone https://github.com/kiflizhg/website-desa-satu-desa.git
```

### 2. Masuk ke Direktori Proyek

```bash
cd website-desa-satu-desa
```

### 3. Instal Dependensi PHP

```bash
composer install
```

### 4. Instal Dependensi Frontend

```bash
npm install
```

### 5. Konfigurasi Environment

Salin file `.env.example` menjadi `.env`.

```bash
cp .env.example .env
```

Pada Windows CMD:

```cmd
copy .env.example .env
```

Sesuaikan konfigurasi database pada file `.env`.

```env
APP_NAME=SatuDesa
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=desa_cipakat
DB_USERNAME=root
DB_PASSWORD=
```

### 6. Generate Application Key

```bash
php artisan key:generate
```

### 7. Jalankan Migrasi Database

```bash
php artisan migrate
```

### 8. Jalankan Aplikasi

Terminal pertama:

```bash
php artisan serve
```

Terminal kedua:

```bash
npm run dev
```

Akses aplikasi melalui:

```text
http://127.0.0.1:8000
```

> Catatan: Sesuaikan konfigurasi database dan langkah instalasi tambahan dengan kondisi aktual proyek. Jika proyek memerlukan data awal, jalankan seeder sesuai dokumentasi sistem.

## Tujuan Pengembangan

SatuDesa dikembangkan dengan beberapa tujuan utama:

1. Meningkatkan akses masyarakat terhadap informasi desa.
2. Mendukung digitalisasi pelayanan pemerintahan desa.
3. Mendorong keterbukaan informasi dan transparansi.
4. Memperkenalkan produk dan potensi UMKM lokal.
5. Menyediakan media komunikasi antara masyarakat dan pemerintah desa.
6. Membangun ekosistem digital desa yang terintegrasi.

## Roadmap Pengembangan

- [x] Inisialisasi proyek berbasis Laravel.
- [x] Pengembangan struktur awal sistem.
- [ ] Penyempurnaan antarmuka website responsif.
- [ ] Pengembangan modul profil desa.
- [ ] Pengembangan modul Belanja Desa dan UMKM.
- [ ] Pengembangan pelayanan masyarakat.
- [ ] Pengembangan aspirasi masyarakat.
- [ ] Pengujian sistem dan penyempurnaan keamanan.
- [ ] Persiapan implementasi dan publikasi.

*Roadmap merupakan gambaran tahapan pengembangan dan dapat berubah sesuai kebutuhan sistem.*

## Kontribusi

Pengembangan SatuDesa terbuka terhadap masukan, saran, dan ide yang dapat membantu meningkatkan kualitas sistem.

Jika menemukan kesalahan atau memiliki usulan pengembangan, silakan buat laporan melalui GitHub Issues pada repository ini.

## Lisensi

Informasi lisensi proyek akan mengikuti ketentuan yang ditetapkan oleh pengelola SatuDesa.

---

<p align="center">
  <strong>SATUDESA — DESA CIPAKAT</strong>
  <br>
  <sub>Membangun Desa Melalui Transformasi Digital.</sub>
  <br><br>
  <a href="https://github.com/kiflizhg/website-desa-satu-desa">GitHub Repository</a>
</p>
