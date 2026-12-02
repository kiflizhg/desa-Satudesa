<?php

namespace App\Http\Controllers;

use App\Http\Requests\DispatchReportRequest;
use App\Http\Requests\StoreReportRequest;
use App\Http\Requests\StoreReportResponseRequest;
use App\Models\PublicService;
use App\Models\Report;
use App\Models\ReportAttachment;
use App\Models\ReportCategory;
use App\Models\User;
use App\Services\ReportWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Report::class);
        $visibleReports = Report::query()->visibleTo($request->user());
        $reports = (clone $visibleReports)
            ->with(['category', 'publicService', 'reporter', 'currentAssignment.assignee', 'currentAssignment.department'])
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')->toString()))
            ->when($request->filled('category'), fn ($query) => $query->whereHas('category', fn ($categoryQuery) => $categoryQuery->where('slug', $request->string('category')->toString())))
            ->when($request->filled('source_role') && $request->user()->hasRole('sekdes'), fn ($query) => $query->where('source_role', $request->string('source_role')->toString()))
            ->latest('submitted_at')->paginate(15)->withQueryString();

        return view('reports.index', [
            'reports' => $reports,
            'categories' => ReportCategory::query()->where('is_active', true)->orderBy('name')->get(),
            'reportCounts' => [
                'total' => (clone $visibleReports)->count(),
                'pending' => (clone $visibleReports)->where('status', 'pending_review')->count(),
                'processing' => (clone $visibleReports)->whereIn('status', ['verified', 'in_progress', 'assigned', 'awaiting_secretary_review', 'revision_requested'])->count(),
                'completed' => (clone $visibleReports)->where('status', 'completed')->count(),
            ],
            'sourceCounts' => (clone $visibleReports)->selectRaw('source_role, COUNT(*) AS total')->groupBy('source_role')->pluck('total', 'source_role'),
            'sourceRoles' => array_intersect_key(User::ROLES, array_flip(['admin_utama', 'admin_umkm', 'perangkat', 'warga'])),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Report::class);

        $categories = ReportCategory::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();
        $preferredCategory = match ($request->user()->role) {
            'admin_umkm' => 'umkm',
            'admin_utama' => 'pemerintahan',
            'perangkat' => $request->user()->villageOfficial?->department?->slug,
            'warga' => 'pengaduan',
            default => null,
        };
        $requestedCategory = $request->string('category')->toString() ?: match ($request->string('type')->toString()) {
            'aspirasi' => 'aspirasi',
            'pengaduan' => 'pengaduan',
            default => '',
        };
        $selectedCategory = $categories->firstWhere('slug', $requestedCategory)
            ?? $categories->firstWhere('slug', $preferredCategory);
        $services = PublicService::query()->where('is_active', true)->whereHas('department', fn ($query) => $query->where('is_active', true))->with('department')->orderBy('name')->get();
        $requestedServiceId = $request->integer('service') ?: $request->integer('service_id');
        $service = $requestedServiceId > 0
            ? $services->firstWhere('id', $requestedServiceId)
            : null;

        return view('reports.create', [
            'categories' => $categories,
            'selectedCategory' => $selectedCategory,
            'service' => $service,
            'services' => $services,
            'sourceLabel' => match ($request->user()->role) {
                'admin_utama' => 'Admin Desa',
                'admin_umkm' => 'Admin UMKM',
                'perangkat' => 'Perangkat Desa',
                default => 'Warga',
            },
        ]);
    }

    public function store(StoreReportRequest $request, ReportWorkflowService $workflow): RedirectResponse
    {
        $category = ReportCategory::query()->findOrFail($request->integer('category_id'));
        $service = $request->filled('service_id')
            ? PublicService::query()->where('is_active', true)->with('department')->findOrFail($request->integer('service_id'))
            : null;
        $report = $workflow->createReport($request->user(), $category, $request->safe()->only(['title', 'description', 'priority']), $request->file('attachment'), $service);

        $successMessage = $service !== null
            ? 'Permohonan dikirim langsung ke bidang '.$service->department->name.'. Petugas akan mengirim hasilnya kepada Sekdes untuk ditinjau.'
            : 'Laporan dikirim ke Sekdes untuk diperiksa.';

        return redirect()->route('reports.show', $report)->with('success', $successMessage);
    }

    public function show(Request $request, Report $report): View
    {
        Gate::authorize('view', $report);
        $report->load(['reporter', 'category', 'publicService.department', 'currentAssignment.assignee', 'assignments.dispatcher', 'assignments.assignee.villageOfficial.department', 'assignments.responses.author', 'responses.author', 'attachments', 'statusHistories.actor']);
        $responses = $report->responses->filter(fn ($response): bool => $response->visibility === 'public'
            || ($request->user()->hasRole('sekdes') && $request->user()->hasPermission('reports.view_all'))
            || $response->author_id === $request->user()->id
            || ($request->user()->hasRole('perangkat')
                && $report->current_assignment_id === $response->assignment_id
                && $report->currentAssignment?->assigned_to === $request->user()->id));
        $devices = $request->user()->hasRole('sekdes')
            ? User::query()->whereHas('roles', fn ($query) => $query->where('roles.slug', 'perangkat'))
                ->where('account_status', 'active')->with('villageOfficial.department')->get()
                ->filter(fn (User $user): bool => $user->villageOfficial?->department?->is_active === true)
            : collect();

        return view('reports.show', ['report' => $report, 'responses' => $responses, 'devices' => $devices]);
    }

    public function respond(StoreReportResponseRequest $request, Report $report, ReportWorkflowService $workflow): RedirectResponse
    {
        $workflow->addResponse($request->user(), $report, $request->validated('body'), $request->validated('visibility'));

        return back()->with('success', 'Tanggapan tersimpan.');
    }

    public function transition(Request $request, Report $report, ReportWorkflowService $workflow): RedirectResponse
    {
        $request->string('status')->toString() === 'archived'
            ? Gate::authorize('archive', $report)
            : Gate::authorize('update', $report);
        $data = $request->validate(['status' => ['required', 'string', Rule::in(Report::STATUSES)], 'note' => ['nullable', 'string', 'max:3000']]);
        $workflow->transitionStatus($request->user(), $report, $data['status'], $data['note'] ?? null);

        return back()->with('success', 'Status laporan diperbarui.');
    }

    public function dispatch(DispatchReportRequest $request, Report $report, ReportWorkflowService $workflow): RedirectResponse
    {
        Gate::authorize('dispatch', $report);
        $device = User::query()->findOrFail($request->integer('assigned_to'));
        $workflow->dispatch($request->user(), $report, $device, $request->validated('dispatch_note'));

        return back()->with('success', 'Disposisi dikirim kepada perangkat.');
    }

    public function attachment(Request $request, ReportAttachment $attachment): StreamedResponse
    {
        Gate::authorize('view', $attachment->report);
        abort_unless(Storage::disk($attachment->disk)->exists($attachment->path), 404);

        return Storage::disk($attachment->disk)->download($attachment->path, $attachment->original_name);
    }
}
