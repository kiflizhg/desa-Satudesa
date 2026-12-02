<?php

namespace App\Services;

use App\Models\OfficialDepartment;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OfficialDepartmentService
{
    /** @param array{name: string, description?: ?string, is_active?: bool} $data */
    public function create(User $admin, array $data): OfficialDepartment
    {
        $this->authorize($admin);

        return OfficialDepartment::query()->create([
            ...$data,
            'slug' => $this->uniqueSlug($data['name']),
            'is_active' => $data['is_active'] ?? true,
            'sort_order' => (int) OfficialDepartment::query()->max('sort_order') + 1,
        ]);
    }

    /** @param array{name: string, description?: ?string, is_active?: bool} $data */
    public function update(User $admin, OfficialDepartment $department, array $data): OfficialDepartment
    {
        $this->authorize($admin);
        $department->update([
            ...$data,
        ]);

        return $department->refresh();
    }

    public function delete(User $admin, OfficialDepartment $department): void
    {
        $this->authorize($admin);
        if ($department->officials()->exists() || $department->assignments()->exists()) {
            throw ValidationException::withMessages(['department' => 'Bidang yang telah dipakai akun perangkat atau disposisi tidak dapat dihapus. Nonaktifkan bidang tersebut.']);
        }

        $department->delete();
    }

    private function authorize(User $admin): void
    {
        if (! $admin->hasRole('admin_utama') || ! $admin->hasPermission('officials.manage')) {
            throw ValidationException::withMessages(['department' => 'Hanya Admin Utama yang dapat mengelola bidang perangkat.']);
        }
    }

    private function uniqueSlug(string $name, ?OfficialDepartment $department = null): string
    {
        $baseSlug = Str::slug($name);
        if ($baseSlug === '') {
            throw ValidationException::withMessages(['name' => 'Nama bidang harus memiliki huruf atau angka.']);
        }

        $slug = $baseSlug;
        for ($suffix = 2; OfficialDepartment::query()->where('slug', $slug)->when($department, fn ($query) => $query->where('id', '!=', $department->id))->exists(); $suffix++) {
            $slug = $baseSlug.'-'.$suffix;
        }

        return $slug;
    }
}
