<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateReportCategoryRequest;
use App\Models\OfficialDepartment;
use App\Models\ReportCategory;
use App\Services\ReportCategoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ReportCategoryController extends Controller
{
    public function index(): View
    {
        abort_unless(auth()->user()->hasRole('sekdes') && auth()->user()->hasPermission('reports.categories.manage'), 403);

        return view('reports.categories', [
            'categories' => ReportCategory::query()->orderBy('sort_order')->orderBy('name')->get(),
            'departments' => OfficialDepartment::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function update(UpdateReportCategoryRequest $request, ReportCategory $category, ReportCategoryService $service): RedirectResponse
    {
        $service->update($request->user(), $category, $request->validated());

        return back()->with('success', 'Kategori dan bidang tujuan bawaan diperbarui. Sekdes tetap memilih penerima saat membuat disposisi.');
    }
}
