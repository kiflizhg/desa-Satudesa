<?php

namespace App\Services;

use App\Models\OfficialDepartment;
use App\Models\Role;
use App\Models\User;
use App\Notifications\PortalNotice;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AccountManagementService
{
    public function verifyResident(User $admin, User $resident, string $status, ?string $note = null): User
    {
        if (! $admin->hasRole('admin_utama') || ! $admin->hasPermission('residents.verify') || ! $resident->hasRole('warga')) {
            throw ValidationException::withMessages(['user' => 'Akun ini tidak dapat diverifikasi oleh pengguna ini.']);
        }

        return DB::transaction(function () use ($admin, $resident, $status, $note): User {
            $locked = User::query()->lockForUpdate()->findOrFail($resident->id);
            if ($locked->verification_status !== 'pending' || ! in_array($status, ['approved', 'rejected'], true)) {
                throw ValidationException::withMessages(['status' => 'Pendaftaran warga sudah diputuskan atau status tidak valid.']);
            }

            $locked->update([
                'verification_status' => $status,
                'verification_note' => $note,
                'verification_reviewer_id' => $admin->id,
                'verification_decided_at' => now(),
            ]);
            $locked->notify(new PortalNotice(
                $status === 'approved' ? 'Akun warga Anda telah disetujui.' : 'Pendaftaran warga ditolak. '.($note ?? ''),
                route('accounts.status'),
            ));

            return $locked->fresh();
        });
    }

    /** @param array{name: string, email: string, password: string, department_id: int, position: string} $data */
    public function createOfficial(User $admin, array $data): User
    {
        if (! $admin->hasRole('admin_utama') || ! $admin->hasPermission('officials.manage')) {
            throw ValidationException::withMessages(['account' => 'Hanya Admin Utama yang dapat membuat akun perangkat.']);
        }

        return DB::transaction(function () use ($admin, $data): User {
            $department = OfficialDepartment::query()->whereKey($data['department_id'])->where('is_active', true)->firstOrFail();
            $user = User::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'account_status' => 'active',
                'verification_status' => 'not_required',
            ]);
            $user->roles()->attach(Role::query()->where('slug', 'perangkat')->value('id'), ['assigned_by' => $admin->id]);
            $user->villageOfficial()->create([
                'department_id' => $department->id,
                'position' => $data['position'],
                'is_public' => false,
            ]);

            return $user;
        });
    }

    /** @param array{name: string, email: string, password: string} $data */
    public function createUmkmAdmin(User $admin, array $data): User
    {
        if (! $admin->hasRole('admin_utama') || ! $admin->hasPermission('officials.manage')) {
            throw ValidationException::withMessages(['account' => 'Hanya Admin Utama yang dapat membuat akun Admin UMKM.']);
        }

        return DB::transaction(function () use ($admin, $data): User {
            $user = User::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'account_status' => 'active',
                'verification_status' => 'not_required',
            ]);
            $user->roles()->attach(Role::query()->where('slug', 'admin_umkm')->value('id'), ['assigned_by' => $admin->id]);

            return $user;
        });
    }

    public function setAccountStatus(User $admin, User $target, string $status): User
    {
        if (! $admin->hasRole('admin_utama') || ! $admin->hasPermission('accounts.manage') || $target->id === $admin->id || ! in_array($status, ['active', 'disabled'], true)) {
            throw ValidationException::withMessages(['account' => 'Perubahan status akun tidak diizinkan.']);
        }

        $target->update(['account_status' => $status]);

        return $target->fresh();
    }

    public function deleteOwnResidentAccount(User $resident): void
    {
        if (! $resident->hasRole('warga')) {
            throw ValidationException::withMessages(['account' => 'Hanya akun warga yang dapat dihapus melalui pengaturan akun.']);
        }

        $resident->delete();
    }

    public function deleteResidentWithInvalidData(User $admin, User $resident, string $reason): void
    {
        if (! $admin->hasRole('admin_utama') || ! $admin->hasPermission('accounts.manage') || ! $resident->hasRole('warga') || $admin->is($resident)) {
            throw ValidationException::withMessages(['account' => 'Anda tidak diizinkan menghapus akun ini.']);
        }

        $profile = $resident->residentProfile;
        $isInvalid = match ($reason) {
            'invalid_nik' => $profile === null || preg_match('/^\d{16}$/', $profile->nik) !== 1,
            'missing_address' => $profile === null || blank($profile->address),
            default => false,
        };

        if (! $isInvalid) {
            throw ValidationException::withMessages(['reason' => 'Akun hanya dapat dihapus jika NIK tidak terdiri dari 16 angka atau alamat belum diisi.']);
        }

        $resident->delete();
    }
}
