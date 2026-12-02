<?php

namespace Database\Seeders;

use App\Models\OfficialDepartment;
use App\Models\Permission;
use App\Models\ReportCategory;
use App\Models\Role;
use App\Models\UmkmCategory;
use App\Models\UmkmProductCategory;
use Illuminate\Database\Seeder;

class AccessControlSeeder extends Seeder
{
    public function run(): void
    {
        $roleNames = [
            'admin_utama' => 'Admin Utama',
            'admin_umkm' => 'Admin UMKM',
            'sekdes' => 'Sekretaris Desa',
            'perangkat' => 'Perangkat Pemerintah Desa',
            'warga' => 'Warga',
        ];

        $permissions = [
            'accounts.manage' => 'Manajemen akun',
            'residents.verify' => 'Verifikasi warga',
            'officials.manage' => 'Manajemen perangkat',
            'roles.manage' => 'Manajemen role dan permission',
            'cms.manage' => 'Manajemen CMS',
            'reports.create' => 'Membuat laporan',
            'reports.view_all' => 'Melihat seluruh laporan',
            'reports.review' => 'Memeriksa laporan',
            'reports.dispatch' => 'Mendisposisikan laporan',
            'reports.archive' => 'Mengarsipkan laporan',
            'reports.respond' => 'Menanggapi laporan',
            'reports.categories.manage' => 'Mengatur kategori dan bidang laporan',
            'assignments.view_own' => 'Melihat penugasan sendiri',
            'assignments.accept' => 'Menerima penugasan',
            'assignments.submit_result' => 'Mengirim hasil penugasan',
            'umkm.manage' => 'Manajemen UMKM',
            'umkm.review' => 'Verifikasi UMKM',
            'umkm.products.moderate' => 'Moderasi produk UMKM',
            'umkm.own.manage' => 'Mengelola usaha milik sendiri',
            'products.own.manage' => 'Mengelola produk milik sendiri',
        ];

        $roleModels = [];
        foreach ($roleNames as $slug => $name) {
            $roleModels[$slug] = Role::query()->updateOrCreate(['slug' => $slug], ['name' => $name, 'is_system' => true]);
        }

        $permissionModels = [];
        foreach ($permissions as $slug => $name) {
            $permissionModels[$slug] = Permission::query()->updateOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'module' => explode('.', $slug)[0]],
            );
        }

        $rolePermissions = [
            'admin_utama' => ['accounts.manage', 'residents.verify', 'officials.manage', 'roles.manage', 'cms.manage', 'reports.create'],
            'admin_umkm' => ['umkm.manage', 'umkm.review', 'umkm.products.moderate', 'reports.create'],
            'sekdes' => ['reports.view_all', 'reports.review', 'reports.dispatch', 'reports.archive', 'reports.respond', 'reports.categories.manage'],
            'perangkat' => ['assignments.view_own', 'assignments.accept', 'assignments.submit_result'],
            'warga' => ['reports.create', 'reports.respond', 'umkm.own.manage', 'products.own.manage'],
        ];

        $rolePermissions['perangkat'][] = 'reports.create';

        foreach ($rolePermissions as $role => $grantedPermissions) {
            $roleModels[$role]->permissions()->sync(collect($grantedPermissions)->map(fn (string $slug): int => $permissionModels[$slug]->id)->all());
        }

        foreach ([
            'pemerintahan' => 'Pemerintahan',
            'pelayanan' => 'Pelayanan',
            'kesejahteraan' => 'Kesejahteraan',
            'pembangunan' => 'Pembangunan',
            'pemberdayaan' => 'Pemberdayaan masyarakat',
        ] as $slug => $name) {
            OfficialDepartment::query()->updateOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'is_active' => true, 'sort_order' => array_search($slug, ['pemerintahan', 'pelayanan', 'kesejahteraan', 'pembangunan', 'pemberdayaan'], true)],
            );
        }

        foreach ([
            'aspirasi' => ['Aspirasi', null],
            'pengaduan' => ['Pengaduan', null],
            'kesejahteraan' => ['Kesejahteraan', 'kesejahteraan'],
            'pembangunan' => ['Pembangunan', 'pembangunan'],
            'pelayanan' => ['Pelayanan', 'pelayanan'],
            'pemerintahan' => ['Pemerintahan', 'pemerintahan'],
            'umkm' => ['UMKM', 'pemberdayaan'],
        ] as $slug => [$name, $departmentSlug]) {
            ReportCategory::query()->updateOrCreate(['slug' => $slug], [
                'name' => $name,
                'default_department_slug' => $departmentSlug,
                'is_active' => true,
            ]);
        }

        foreach (['makanan' => 'Makanan', 'kerajinan' => 'Kerajinan', 'jasa' => 'Jasa', 'lainnya' => 'Lainnya'] as $slug => $name) {
            UmkmCategory::query()->updateOrCreate(['slug' => $slug], ['name' => $name, 'is_active' => true]);
        }

        foreach (['makanan' => 'Makanan dan Minuman', 'kerajinan' => 'Kerajinan', 'jasa' => 'Jasa', 'lainnya' => 'Lainnya'] as $slug => $name) {
            UmkmProductCategory::query()->updateOrCreate(['slug' => $slug], ['name' => $name, 'is_active' => true]);
        }
    }
}
