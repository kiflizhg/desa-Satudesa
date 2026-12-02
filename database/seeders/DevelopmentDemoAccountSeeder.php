<?php

namespace Database\Seeders;

use App\Models\OfficialDepartment;
use App\Models\ResidentProfile;
use App\Models\Role;
use App\Models\User;
use App\Models\VillageOfficial;
use Illuminate\Database\Seeder;
use RuntimeException;

class DevelopmentDemoAccountSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Akun demo hanya boleh dibuat pada lingkungan local atau testing.');
        }

        $admin = User::query()->whereHas('roles', fn ($query) => $query->where('slug', 'admin_utama'))->first();
        if ($admin === null) {
            throw new RuntimeException('Pastikan akun Admin Utama sudah dibuat sebelum membuat akun demo.');
        }

        $residentRoleId = Role::query()->where('slug', 'warga')->value('id');
        $demoPassword = 'CipakatDemo#2026';
        foreach (range(1, 10) as $number) {
            $email = sprintf('warga.demo%02d@cipakat.test', $number);
            $resident = User::withTrashed()->where('email', $email)->first();
            if ($resident === null) {
                $approved = $number <= 8;
                $resident = User::query()->create([
                    'name' => sprintf('Warga Demo %02d', $number),
                    'email' => $email,
                    'password' => $demoPassword,
                    'email_verified_at' => now(),
                    'account_status' => 'active',
                    'verification_status' => $approved ? 'approved' : 'pending',
                    'verification_reviewer_id' => $approved ? $admin->id : null,
                    'verification_decided_at' => $approved ? now() : null,
                ]);
                $resident->roles()->attach($residentRoleId, ['assigned_by' => $admin->id]);
                ResidentProfile::query()->create([
                    'user_id' => $resident->id,
                    'nik' => sprintf('999900000000%04d', $number),
                    'phone' => sprintf('080000000%03d', $number),
                    'address' => sprintf('Alamat contoh warga demo %02d, Desa Cipakat', $number),
                ]);
            }
        }

        foreach (OfficialDepartment::query()->where('is_active', true)->orderBy('sort_order')->get() as $department) {
            if (VillageOfficial::query()->where('department_id', $department->id)->exists()) {
                continue;
            }

            $email = 'perangkat.'.$department->slug.'@cipakat.test';
            if (User::withTrashed()->where('email', $email)->exists()) {
                continue;
            }

            $official = User::query()->create([
                'name' => 'Petugas '.$department->name,
                'email' => $email,
                'password' => $demoPassword,
                'email_verified_at' => now(),
                'account_status' => 'active',
                'verification_status' => 'not_required',
            ]);
            $official->roles()->attach(Role::query()->where('slug', 'perangkat')->value('id'), ['assigned_by' => $admin->id]);
            VillageOfficial::query()->create([
                'user_id' => $official->id,
                'department_id' => $department->id,
                'position' => 'Petugas '.$department->name,
                'is_public' => false,
            ]);
        }
    }
}
