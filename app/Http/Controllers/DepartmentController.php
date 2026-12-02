<?php

namespace App\Http\Controllers;

use App\Http\Requests\ManageOfficialDepartmentRequest;
use App\Models\OfficialDepartment;
use App\Services\OfficialDepartmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->hasRole('admin_utama') && $request->user()->hasPermission('officials.manage'), 403);

        return view('admin.departments', [
            'departments' => OfficialDepartment::query()->withCount(['officials', 'assignments'])
                ->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function store(ManageOfficialDepartmentRequest $request, OfficialDepartmentService $service): RedirectResponse
    {
        $service->create($request->user(), $request->validated());

        return back()->with('success', 'Bidang berhasil ditambahkan.');
    }

    public function update(ManageOfficialDepartmentRequest $request, OfficialDepartment $department, OfficialDepartmentService $service): RedirectResponse
    {
        $service->update($request->user(), $department, $request->validated());

        return back()->with('success', 'Bidang berhasil diperbarui.');
    }

    public function destroy(Request $request, OfficialDepartment $department, OfficialDepartmentService $service): RedirectResponse
    {
        $service->delete($request->user(), $department);

        return back()->with('success', 'Bidang berhasil dihapus.');
    }
}
