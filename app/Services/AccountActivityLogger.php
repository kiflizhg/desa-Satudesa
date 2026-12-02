<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;

class AccountActivityLogger
{
    /** @param array{channel?: string, review_status?: string} $details */
    public function record(User $subject, string $action, ?User $actor = null, array $details = []): ActivityLog
    {
        return ActivityLog::query()->create([
            'actor_id' => $actor?->id,
            'action' => $action,
            'subject_type' => User::class,
            'subject_id' => $subject->id,
            'properties' => array_intersect_key($details, array_flip(['channel', 'review_status'])),
            'created_at' => now(),
        ]);
    }
}
