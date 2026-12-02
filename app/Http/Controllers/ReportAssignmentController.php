<?php

namespace App\Http\Controllers;

use App\Http\Requests\SubmitReportResultRequest;
use App\Models\ReportAssignment;
use App\Services\ReportWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportAssignmentController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->hasPermission('assignments.view_own'), 403);

        return view('assignments.index', [
            'assignments' => ReportAssignment::query()->where('assigned_to', $request->user()->id)
                ->with(['report.category', 'department', 'dispatcher'])->latest('dispatched_at')->paginate(15),
        ]);
    }

    public function accept(Request $request, ReportAssignment $assignment, ReportWorkflowService $workflow): RedirectResponse
    {
        $workflow->acceptAssignment($request->user(), $assignment);

        return back()->with('success', 'Penugasan diterima.');
    }

    public function submitResult(SubmitReportResultRequest $request, ReportAssignment $assignment, ReportWorkflowService $workflow): RedirectResponse
    {
        $workflow->submitAssignmentResult($request->user(), $assignment, $request->validated('body'), $request->file('attachment'));

        return redirect()->route('reports.show', $assignment->report)->with('success', 'Hasil pekerjaan dikirim ke Sekdes untuk diperiksa.');
    }
}
