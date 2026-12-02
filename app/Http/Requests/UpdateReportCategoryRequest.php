<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateReportCategoryRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasRole('sekdes') === true
            && $this->user()?->hasPermission('reports.categories.manage') === true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'default_department_slug' => [
                'nullable',
                Rule::exists('official_departments', 'slug')->where('is_active', true),
            ],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
