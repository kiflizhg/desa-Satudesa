<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['report_id', 'dispatched_by', 'assigned_to', 'department_id', 'dispatch_note', 'is_automatic', 'status', 'dispatched_at', 'accepted_at', 'result_submitted_at', 'closed_at'])]
class ReportAssignment extends Model
{
    protected function casts(): array
    {
        return [
            'dispatched_at' => 'datetime',
            'accepted_at' => 'datetime',
            'result_submitted_at' => 'datetime',
            'closed_at' => 'datetime',
            'is_automatic' => 'boolean',
        ];
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }

    public function dispatcher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dispatched_by');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(OfficialDepartment::class, 'department_id');
    }

    public function responses(): HasMany
    {
        return $this->hasMany(ReportResponse::class, 'assignment_id');
    }
}
