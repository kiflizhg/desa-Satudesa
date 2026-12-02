<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['reference_number', 'reporter_id', 'category_id', 'public_service_id', 'source_role', 'title', 'description', 'status', 'priority', 'current_assignment_id', 'submitted_at', 'followed_up_at', 'completed_at'])]
class Report extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'followed_up_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public const STATUSES = ['pending_review', 'verified', 'in_progress', 'assigned', 'awaiting_secretary_review', 'revision_requested', 'completed', 'rejected', 'archived'];

    public const STATUS_LABELS = [
        'pending_review' => 'Menunggu pemeriksaan',
        'verified' => 'Diverifikasi',
        'in_progress' => 'Diproses',
        'assigned' => 'Diteruskan ke perangkat',
        'awaiting_secretary_review' => 'Menunggu pemeriksaan Sekdes',
        'revision_requested' => 'Perlu perbaikan',
        'completed' => 'Selesai',
        'rejected' => 'Ditolak',
        'archived' => 'Diarsipkan',
    ];

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ReportCategory::class, 'category_id');
    }

    public function publicService(): BelongsTo
    {
        return $this->belongsTo(PublicService::class, 'public_service_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(ReportAssignment::class);
    }

    public function currentAssignment(): BelongsTo
    {
        return $this->belongsTo(ReportAssignment::class, 'current_assignment_id');
    }

    public function responses(): HasMany
    {
        return $this->hasMany(ReportResponse::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ReportAttachment::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(ReportStatusHistory::class);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->hasRole('sekdes') && $user->hasPermission('reports.view_all')) {
            return $query;
        }

        if ($user->hasRole('perangkat')) {
            return $query->where(fn (Builder $visibleQuery) => $visibleQuery->where('reporter_id', $user->id)
                ->orWhereHas('currentAssignment', fn (Builder $assignmentQuery) => $assignmentQuery->where('assigned_to', $user->id)));
        }

        if ($user->hasRole('admin_umkm') && $user->hasPermission('umkm.manage')) {
            return $query->where(fn (Builder $visibleQuery) => $visibleQuery->where('reporter_id', $user->id)
                ->orWhereHas('category', fn (Builder $categoryQuery) => $categoryQuery->where('slug', 'umkm')));
        }

        return $query->where('reporter_id', $user->id);
    }
}
