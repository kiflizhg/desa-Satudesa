<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'new_email', 'new_password', 'status', 'reviewed_by', 'review_note', 'submitted_at', 'reviewed_at'])]
#[Hidden(['new_password'])]
class ResidentAccountRecovery extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return ['new_password' => 'encrypted', 'submitted_at' => 'datetime', 'reviewed_at' => 'datetime'];
    }

    public function resident(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
