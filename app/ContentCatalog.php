<?php

namespace App;

use App\Models\Agenda;
use App\Models\Article;
use App\Models\Development;
use App\Models\Gallery;
use App\Models\Institution;
use App\Models\Product;
use App\Models\Service;
use App\Models\User;
use App\Models\VillageOfficial;
use App\Models\VillageProfile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ContentCatalog
{
    /** @return array<string, array{label: string, model: class-string<Model>, fields: array<string, string>}> */
    public static function all(): array
    {
        return [
            'produk' => ['label' => 'Produk UMKM', 'model' => Product::class, 'fields' => ['umkm_id' => 'Usaha pemilik produk', 'title' => 'Nama produk', 'category' => 'Kategori', 'description' => 'Deskripsi produk', 'seller_name' => 'Nama penjual', 'phone' => 'Kontak penjual', 'address' => 'Alamat penjual', 'price' => 'Harga (Rp)', 'stock' => 'Stok', 'unit' => 'Satuan produk', 'image_path' => 'Foto produk', 'is_public' => 'Tampilkan ke publik']],
            'galeri' => ['label' => 'Galeri Desa', 'model' => Gallery::class, 'fields' => ['title' => 'Judul foto', 'description' => 'Keterangan foto', 'image_path' => 'Foto', 'is_public' => 'Tampilkan ke publik']],
            'berita' => ['label' => 'Berita & kegiatan', 'model' => Article::class, 'fields' => ['title' => 'Judul', 'type' => 'Jenis', 'excerpt' => 'Ringkasan', 'body' => 'Isi berita', 'published_at' => 'Waktu publikasi', 'image_path' => 'Dokumentasi']],
            'pengumuman' => ['label' => 'Pengumuman', 'model' => Article::class, 'fields' => ['title' => 'Judul', 'excerpt' => 'Ringkasan', 'body' => 'Isi pengumuman', 'published_at' => 'Waktu publikasi', 'image_path' => 'Dokumentasi']],
            'agenda' => ['label' => 'Agenda', 'model' => Agenda::class, 'fields' => ['title' => 'Judul', 'description' => 'Deskripsi', 'location' => 'Lokasi', 'starts_at' => 'Mulai', 'ends_at' => 'Selesai', 'is_public' => 'Tampilkan ke publik']],
            'pembangunan' => ['label' => 'Pembangunan', 'model' => Development::class, 'fields' => ['title' => 'Nama pembangunan', 'location' => 'Lokasi', 'description' => 'Deskripsi', 'budget' => 'Anggaran (Rp)', 'year' => 'Tahun', 'status' => 'Status', 'progress' => 'Progres (%)', 'image_path' => 'Dokumentasi', 'is_public' => 'Tampilkan ke publik']],
            'lembaga' => ['label' => 'Lembaga', 'model' => Institution::class, 'fields' => ['name' => 'Nama lembaga', 'description' => 'Profil', 'category' => 'Kategori lembaga', 'chairperson' => 'Ketua', 'members' => 'Pengurus (satu nama dan jabatan per baris)', 'programs' => 'Program kerja (satu per baris)', 'logo_path' => 'Logo', 'is_active' => 'Aktif']],
            'pelayanan' => ['label' => 'Jenis pelayanan', 'model' => Service::class, 'fields' => ['name' => 'Nama layanan', 'department_id' => 'Perangkat penanggung jawab', 'description' => 'Deskripsi', 'requirements' => 'Persyaratan (satu per baris)', 'processing_time' => 'Estimasi waktu', 'fee' => 'Biaya (Rp, isi 0 jika gratis)', 'fee_note' => 'Keterangan biaya', 'is_active' => 'Aktif']],
            'pemerintah' => ['label' => 'Pemerintah desa', 'model' => VillageOfficial::class, 'fields' => ['name' => 'Nama', 'position' => 'Jabatan', 'unit' => 'Unit struktur pemerintahan', 'duties' => 'Tugas singkat', 'availability' => 'Status layanan', 'availability_date' => 'Tanggal status layanan', 'sort_order' => 'Urutan', 'photo_path' => 'Foto', 'is_active' => 'Aktif']],
            'profil' => ['label' => 'Profil desa', 'model' => VillageProfile::class, 'fields' => ['name' => 'Nama desa', 'district' => 'Kecamatan', 'regency' => 'Kabupaten', 'province' => 'Provinsi', 'tagline' => 'Tagline', 'description' => 'Profil', 'history' => 'Sejarah desa', 'agriculture' => 'Potensi pertanian', 'greeting' => 'Sambutan kepala desa', 'boundaries' => 'Batas wilayah', 'office_hours' => 'Jam pelayanan', 'vision' => 'Visi', 'missions' => 'Misi (satu per baris)', 'address' => 'Alamat', 'phone' => 'Telepon', 'email' => 'Email', 'population' => 'Jumlah penduduk', 'family_count' => 'Kepala keluarga', 'hamlet_count' => 'Jumlah dusun', 'area_km2' => 'Luas (km²)']],
        ];
    }

    /** @return array{label: string, model: class-string<Model>, fields: array<string, string>} */
    public static function get(string $section): array
    {
        abort_unless(isset(self::all()[$section]), 404);

        return self::all()[$section];
    }

    public static function canManage(User $user, string $section): bool
    {
        if ($user->managesAccounts()) {
            return isset(self::all()[$section]);
        }
        if ($user->managesUmkm()) {
            return $section === 'produk';
        }
        if ($user->isInstitutionManager()) {
            return in_array($section, ['lembaga', 'berita', 'agenda']);
        }

        return $user->role === 'kaur_perencanaan' && $section === 'pembangunan';
    }

    public static function query(string $section, ?User $user = null): Builder
    {
        $query = self::get($section)['model']::query();
        if ($section === 'berita') {
            $query->whereIn('type', ['berita', 'kegiatan']);
        }
        if ($section === 'pengumuman') {
            $query->where('type', 'pengumuman');
        }
        if ($user?->isInstitutionManager()) {
            $section === 'lembaga' ? $query->whereKey($user->institution_id) : $query->where('institution_id', $user->institution_id);
        }

        return $query;
    }

    public static function inputType(string $field): string
    {
        return match ($field) {
            'history', 'agriculture', 'greeting', 'boundaries', 'duties', 'description', 'body', 'excerpt', 'vision', 'address', 'members', 'programs', 'requirements', 'missions' => 'textarea',
            'is_active', 'is_public' => 'checkbox',
            'published_at', 'starts_at', 'ends_at' => 'datetime-local',
            'image_path', 'photo_path', 'logo_path' => 'file',
            'price', 'fee', 'budget', 'year', 'progress', 'sort_order', 'population', 'family_count', 'hamlet_count', 'area_km2', 'stock' => 'number',
            'email' => 'email',
            'type', 'status', 'category', 'unit', 'availability', 'department_id' => 'select',
            'availability_date' => 'date',
            default => 'text',
        };
    }
}
