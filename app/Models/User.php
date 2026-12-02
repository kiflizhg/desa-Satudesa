<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'avatar_path', 'account_status', 'verification_status', 'verification_note', 'verification_reviewer_id', 'verification_decided_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    public const ROLES = [
        'admin_utama' => 'Admin Utama',
        'admin_umkm' => 'Admin UMKM',
        'sekdes' => 'Sekretaris Desa',
        'perangkat' => 'Perangkat Pemerintah Desa',
        'warga' => 'Warga',
    ];

    public const SYSTEM_COORDINATION_ROLES = ['admin_utama', 'admin_umkm', 'sekdes', 'perangkat'];

    use HasFactory;
    use Notifiable;
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'verification_decided_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_role', 'user_id', 'role_id')->withPivot('assigned_by')->withTimestamps();
    }

    public function residentProfile(): HasOne
    {
        return $this->hasOne(ResidentProfile::class);
    }

    public function villageOfficial(): HasOne
    {
        return $this->hasOne(VillageOfficial::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class, 'reporter_id');
    }

    public function reportAssignments(): HasMany
    {
        return $this->hasMany(ReportAssignment::class, 'assigned_to');
    }

    public function hasRole(string $slug): bool
    {
        return $this->roles()->where('roles.slug', $slug)->exists();
    }

    public function getRoleAttribute(): string
    {
        if ($this->relationLoaded('roles')) {
            return $this->roles->sortBy('id')->first()?->slug ?? 'warga';
        }

        return $this->roles()->orderBy('roles.id')->value('roles.slug') ?? 'warga';
    }

    public function getDepartmentAttribute(): ?OfficialDepartment
    {
        return $this->villageOfficial?->department;
    }

    public function getDepartmentIdAttribute(): ?int
    {
        return $this->villageOfficial?->department_id;
    }

    public function managesAccounts(): bool
    {
        return $this->hasPermission('accounts.manage');
    }

    public function managesUmkm(): bool
    {
        return $this->hasPermission('umkm.manage');
    }

    public function isGovernment(): bool
    {
        return $this->hasRole('perangkat');
    }

    public function canUseSystemMessages(): bool
    {
        return ! $this->hasRole('warga')
            && collect(self::SYSTEM_COORDINATION_ROLES)->contains(fn (string $role): bool => $this->hasRole($role));
    }

    public function isInstitutionManager(): bool
    {
        return false;
    }

    public function hasPermission(string $slug): bool
    {
        return $this->roles()->whereHas('permissions', fn ($query) => $query->where('permissions.slug', $slug))->exists();
    }

    public function isActive(): bool
    {
        return $this->account_status === 'active';
    }

    public function isVerifiedResident(): bool
    {
        return $this->hasRole('warga') && $this->verification_status === 'approved' && $this->isActive();
    }
}
