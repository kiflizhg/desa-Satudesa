<?php

namespace App\Services;

use App\Models\ReportCategory;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class ReportCategoryService
{
    /** @param array{name: string, default_department_slug?: ?string, is_active: bool} $data */
    public function update(User $secretary, ReportCategory $category, array $data): ReportCategory
    {
        if (! $secretary->hasRole('sekdes') || ! $secretary->hasPermission('reports.categories.manage')) {
            throw ValidationException::withMessages(['category' => 'Hanya Sekdes dengan izin pengaturan kategori yang dapat mengubah kategori laporan.']);
        }

        $category->update($data);

        return $category->refresh();
    }
}
