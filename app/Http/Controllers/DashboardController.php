<?php

namespace App\Http\Controllers;

use App\Models\CmsPage;
use App\Models\PublicService;
use App\Models\Report;
use App\Models\ReportAssignment;
use App\Models\UmkmBusiness;
use App\Models\UmkmProduct;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user()->load('roles', 'villageOfficial.department');
        $role = $user->roles->first()?->slug ?? 'warga';

        return match ($role) {
            'admin_utama' => $this->adminDashboard($user),
            'admin_umkm' => $this->umkmDashboard($user),
            'sekdes' => $this->secretaryDashboard($user),
            'perangkat' => $this->deviceDashboard($user),
            default => $this->residentDashboard($user),
        };
    }

    private function adminDashboard(User $user): View
    {
        $residents = User::query()->whereHas('roles', fn ($query) => $query->where('roles.slug', 'warga'));

        return view('admin.dashboard', [
            'user' => $user,
            'residentCount' => (clone $residents)->count(),
            'pendingResidents' => (clone $residents)->where('verification_status', 'pending')->count(),
            'rejectedResidents' => (clone $residents)->where('verification_status', 'rejected')->count(),
            'cmsPageCount' => CmsPage::query()->where('is_published', true)->count(),
            'reportCount' => Report::query()->where('reporter_id', $user->id)->count(),
            'recentReports' => Report::query()->where('reporter_id', $user->id)->latest('submitted_at')->limit(5)->get(),
        ]);
    }

    private function umkmDashboard(User $user): View
    {
        $businesses = UmkmBusiness::query();
        $reports = Report::query()->where('reporter_id', $user->id);

        return view('admin.umkm-dashboard', [
            'user' => $user,
            'pendingBusinesses' => (clone $businesses)->whereIn('status', ['pending_review', 'revision_requested'])->count(),
            'approvedBusinesses' => (clone $businesses)->where('status', 'approved')->count(),
            'products' => UmkmProduct::query()->count(),
            'reports' => (clone $reports)->count(),
            'recentReports' => (clone $reports)->latest('submitted_at')->limit(6)->get(),
        ]);
    }

    private function secretaryDashboard(User $user): View
    {
        $reports = Report::query()->visibleTo($user);
        $queue = (clone $reports)->whereIn('status', ['pending_review', 'verified', 'revision_requested', 'awaiting_secretary_review'])
            ->with(['reporter', 'category', 'publicService.department', 'currentAssignment.assignee', 'currentAssignment.department'])
            ->latest('submitted_at')->limit(12)->get();
        $serviceQueue = (clone $reports)->whereNotNull('public_service_id')->whereIn('status', ['assigned', 'in_progress', 'awaiting_secretary_review'])
            ->with(['reporter', 'category', 'publicService.department', 'currentAssignment.assignee', 'currentAssignment.department'])
            ->latest('submitted_at')->limit(8)->get();
        $sourceCounts = (clone $reports)->selectRaw('source_role, COUNT(*) AS total')->groupBy('source_role')->pluck('total', 'source_role');

        return view('device-dashboard', [
            'user' => $user,
            'role' => 'sekdes',
            'department' => null,
            'total' => (clone $reports)->count(),
            'processing' => (clone $reports)->whereIn('status', ['assigned', 'in_progress'])->count(),
            'completed' => (clone $reports)->where('status', 'completed')->count(),
            'needsReview' => (clone $reports)->whereIn('status', ['pending_review', 'awaiting_secretary_review'])->count(),
            'needsAssignment' => (clone $reports)->whereIn('status', ['verified', 'revision_requested'])->count(),
            'unread' => $user->unreadNotifications()->count(),
            'services' => PublicService::query()->where('is_active', true)->with('department')->orderBy('name')->limit(6)->get(),
            'reports' => $queue,
            'serviceQueue' => $serviceQueue,
            'sourceCounts' => $sourceCounts,
            'sourceRoles' => array_intersect_key(User::ROLES, array_flip(['admin_utama', 'admin_umkm', 'perangkat', 'warga'])),
            'assignments' => collect(),
        ]);
    }

    private function deviceDashboard(User $user): View
    {
        $assignments = ReportAssignment::query()->where('assigned_to', $user->id);

        return view('device-dashboard', [
            'user' => $user,
            'role' => 'perangkat',
            'department' => $user->villageOfficial?->department,
            'total' => (clone $assignments)->count(),
            'processing' => (clone $assignments)->whereIn('status', ['assigned', 'in_progress'])->count(),
            'completed' => (clone $assignments)->where('status', 'awaiting_secretary_review')->count(),
            'unread' => $user->unreadNotifications()->count(),
            'services' => collect(),
            'reports' => collect(),
            'assignments' => (clone $assignments)->with(['report.category', 'report.reporter', 'department', 'dispatcher'])->latest('dispatched_at')->limit(12)->get(),
            'categories' => collect(),
        ]);
    }

    private function residentDashboard(User $user): View
    {
        $reports = Report::query()->where('reporter_id', $user->id);

        return view('dashboard', [
            'user' => $user,
            'total' => (clone $reports)->count(),
            'processing' => (clone $reports)->whereNotIn('status', ['completed', 'rejected'])->count(),
            'completed' => (clone $reports)->where('status', 'completed')->count(),
            'unread' => $user->unreadNotifications()->count(),
            'reports' => (clone $reports)->with('category')->latest('submitted_at')->limit(8)->get(),
            'modules' => [],
        ]);
    }
}
