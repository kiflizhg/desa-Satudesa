<?php

namespace App\Policies;

use App\Models\Report;
use App\Models\User;

class ReportPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return ($user->hasRole('sekdes') && $user->hasPermission('reports.view_all'))
            || ($user->hasRole('admin_umkm') && $user->hasPermission('umkm.manage'))
            || $user->hasPermission('reports.create')
            || $user->hasPermission('assignments.view_own');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Report $report): bool
    {
        return $report->reporter_id === $user->id
            || ($user->hasRole('sekdes') && $user->hasPermission('reports.view_all'))
            || ($user->hasRole('admin_umkm') && $user->hasPermission('umkm.manage') && $report->category()->where('slug', 'umkm')->exists())
            || ($user->hasRole('perangkat') && $report->currentAssignment()->where('assigned_to', $user->id)->exists());
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasPermission('reports.create')
            && (! $user->hasRole('warga') || $user->isVerifiedResident());
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Report $report): bool
    {
        return $user->hasRole('sekdes') && $user->hasPermission('reports.review');
    }

    public function archive(User $user, Report $report): bool
    {
        return $user->hasRole('sekdes') && $user->hasPermission('reports.archive') && $report->status === 'completed';
    }

    public function dispatch(User $user, Report $report): bool
    {
        return $user->hasRole('sekdes')
            && $user->hasPermission('reports.dispatch')
            && in_array($report->status, ['verified', 'revision_requested', 'in_progress'], true);
    }

    public function respond(User $user, Report $report): bool
    {
        return $report->reporter_id === $user->id
            || ($user->hasRole('sekdes') && $user->hasPermission('reports.respond'))
            || ($user->hasRole('admin_umkm') && $user->hasPermission('umkm.manage') && $report->category()->where('slug', 'umkm')->exists())
            || ($user->hasRole('perangkat') && $report->currentAssignment()->where('assigned_to', $user->id)->whereIn('status', ['assigned', 'in_progress', 'awaiting_secretary_review'])->exists());
    }
}
